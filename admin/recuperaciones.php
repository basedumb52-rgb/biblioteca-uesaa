<?php
/* Contraseñas olvidadas: el personal genera una contraseña temporal para quien la pidió. */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();
recuperaciones_asegurar_tabla();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id  = post_int("id");
    $acc = post_txt("accion");
    $r = $id ? db_uno(
        "SELECT r.Id_recuperacion, r.Id_usuario, u.Nombre, u.Activo FROM Recuperacion_clave r
         JOIN Usuario u ON u.Id_usuario = r.Id_usuario WHERE r.Id_recuperacion = ? AND r.Estado = 'Pendiente'",
        [$id]
    ) : null;

    if (!$r) {
        flash("error", "Esa petición ya fue atendida o no existe.");
    } elseif (!es_admin() && !es_lector((int)$r["Id_usuario"])) {
        flash("error", "Solo puedes restablecer la contraseña de lectores.");
    } elseif ($acc === "generar") {
        $temporal = clave_temporal();
        $ok = accion_segura(function () use ($r, $temporal, $usr, $id) {
            db_transaccion(function () use ($r, $temporal, $usr, $id) {
                db_ejecutar("UPDATE Usuario SET Password_hash = ? WHERE Id_usuario = ?", [password_hash($temporal, PASSWORD_DEFAULT), (int)$r["Id_usuario"]]);
                db_ejecutar("UPDATE Recuperacion_clave SET Estado = 'Atendida', Fecha_atencion = NOW(), Id_revisor = ? WHERE Id_recuperacion = ?", [(int)$usr["Id_usuario"], $id]);
            });
        }, "Contraseña temporal de " . $r["Nombre"] . " generada. Entrégasela ahora: " . $temporal . " (no se vuelve a mostrar).");
    } elseif ($acc === "descartar") {
        accion_segura(
            fn() => db_ejecutar("UPDATE Recuperacion_clave SET Estado = 'Descartada', Fecha_atencion = NOW(), Id_revisor = ? WHERE Id_recuperacion = ?", [(int)$usr["Id_usuario"], $id]),
            "Petición descartada."
        );
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$estado = in_array(get_txt("estado", 10), ["Pendiente", "Atendida", "Descartada", "todas"], true) ? get_txt("estado", 10) : "Pendiente";
$por    = 15;
$desde  = " FROM Recuperacion_clave r JOIN Usuario u ON u.Id_usuario = r.Id_usuario JOIN Rol ro ON ro.Id_rol = u.Id_rol
            LEFT JOIN Usuario rv ON rv.Id_usuario = r.Id_revisor WHERE 1 = 1";
$params = [];
if ($estado !== "todas") {
    $desde .= " AND r.Estado = ?";
    $params[] = $estado;
}
$total = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$filas = db_todos(
    "SELECT r.Id_recuperacion, r.Id_usuario, r.Estado, r.Fecha_solicitud, r.Fecha_atencion,
            CONCAT_WS(' ', u.Nombre, u.Apellidos) AS nombre, u.Correo, u.Matricula, ro.Nombre AS rol, rv.Nombre AS revisor"
    . $desde . " ORDER BY (r.Estado = 'Pendiente') DESC, r.Fecha_solicitud DESC, r.Id_recuperacion DESC LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);
$pend = recuperaciones_pendientes();

admin_cabecera($usr, "recuperaciones", "Contraseñas olvidadas");
admin_titulo(es_admin() ? "Accesos" : "Lectores", "Contraseñas olvidadas");
?>

<p class="tenue" style="margin:0 0 14px">Quien pulsa «¿Olvidaste tu contraseña?» en el inicio de sesión aparece aquí. Genera una contraseña temporal, entrégasela en persona y pídele que la cambie desde <b>Mi perfil</b>.</p>

<form class="barra" method="get" action="recuperaciones.php">
    <select name="estado" aria-label="Estado">
        <option value="Pendiente"<?= sel($estado, "Pendiente") ?>>Pendientes<?= $pend ? " ($pend)" : "" ?></option>
        <option value="Atendida"<?= sel($estado, "Atendida") ?>>Atendidas</option>
        <option value="Descartada"<?= sel($estado, "Descartada") ?>>Descartadas</option>
        <option value="todas"<?= sel($estado, "todas") ?>>Todas</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($estado !== "Pendiente"): ?><a class="limpiar" href="recuperaciones.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> petición<?= $total === 1 ? "" : "es" ?></p>

<section class="panel-adm">
<?php if (!$filas): ?>
    <p class="tenue"><?= $estado === "Pendiente" ? "No hay peticiones pendientes." : "No hay peticiones con ese estado." ?></p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Usuario</th><th>Rol</th><th>Pidió</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($filas as $f): $pen = $f["Estado"] === "Pendiente"; $puede = es_admin() || strtolower($f["rol"]) === "usuario"; ?>
            <tr>
                <td><b><?= h($f["nombre"]) ?></b><small><?= h(implode(" · ", array_filter([$f["Correo"], $f["Matricula"]]))) ?></small></td>
                <td><?= h($f["rol"]) ?></td>
                <td class="num"><?= h(fecha_corta($f["Fecha_solicitud"])) ?></td>
                <td>
                    <?= $pen ? etq("loan", "Pendiente") : ($f["Estado"] === "Atendida" ? etq("ok", "Atendida") : etq("loan", "Descartada")) ?>
                    <?php if (!$pen): ?><small><?= h(($f["revisor"] ? "por " . $f["revisor"] . " · " : "") . fecha_corta($f["Fecha_atencion"])) ?></small><?php endif; ?>
                </td>
                <td><div class="acciones">
                <?php if ($pen && $puede): ?>
                    <form method="post" data-confirmar="¿Generar una contraseña temporal para <?= h($f["nombre"]) ?>? Su contraseña actual dejará de servir.">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="generar">
                        <input type="hidden" name="id" value="<?= (int)$f["Id_recuperacion"] ?>">
                        <button class="btn peq ok" type="submit"><?= icono("key") ?> Generar temporal</button>
                    </form>
                    <form method="post" data-confirmar="¿Descartar esta petición?">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="descartar">
                        <input type="hidden" name="id" value="<?= (int)$f["Id_recuperacion"] ?>">
                        <button class="btn peq sec" type="submit"><?= icono("x") ?> Descartar</button>
                    </form>
                <?php elseif ($pen): ?>
                    <small>Solo un administrador puede restablecer esta cuenta.</small>
                <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("recuperaciones.php", $total, $pag, $por) ?>

<?php admin_pie();
