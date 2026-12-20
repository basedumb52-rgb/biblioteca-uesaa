<?php
/* Solicitudes de cuenta: el personal aprueba (se crea el usuario con rol "Usuario") o rechaza. */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();
solicitudes_asegurar_tabla();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id  = post_int("id");
    $acc = post_txt("accion");
    $sol = $id ? db_uno("SELECT * FROM Solicitud_cuenta WHERE Id_solicitud = ? AND Estado = 'Pendiente'", [$id]) : null;

    if (!$sol) {
        flash("error", "Esa solicitud ya fue revisada o no existe.");
    } elseif ($acc === "aprobar") {
        $rol = (int)db_valor("SELECT Id_rol FROM Rol WHERE Nombre = 'Usuario' AND Activo = 1 LIMIT 1");
        $dupCond = "Correo = ?" . ($sol["Matricula"] ? " OR Matricula = ?" : "");
        $dupPar  = $sol["Matricula"] ? [$sol["Correo"], $sol["Matricula"]] : [$sol["Correo"]];
        if (!$rol) {
            flash("error", "No existe un rol activo llamado «Usuario».");
        } elseif ((int)db_valor("SELECT COUNT(*) FROM Usuario WHERE $dupCond", $dupPar)) {
            flash("error", "Ya existe un usuario con ese correo o matrícula; revisa la solicitud y recházala si es duplicada.");
        } else {
            $sede = db_valor("SELECT Id_sede FROM Sede WHERE Activo = 1 ORDER BY Id_sede LIMIT 1");
            accion_segura(function () use ($sol, $rol, $sede, $usr, $id) {
                db_transaccion(function () use ($sol, $rol, $sede, $usr, $id) {
                    db_ejecutar(
                        "INSERT INTO Usuario (Nombre, Apellidos, Matricula, Correo, Password_hash, Activo, Id_rol, Id_sede)
                         VALUES (?, ?, ?, ?, ?, 1, ?, ?)",
                        [$sol["Nombre"], $sol["Apellidos"], $sol["Matricula"], $sol["Correo"], $sol["Password_hash"], $rol, $sede ?: null]
                    );
                    $nuevo = db_ultimo_id();
                    db_ejecutar(
                        "UPDATE Solicitud_cuenta SET Estado = 'Aprobada', Fecha_revision = NOW(), Id_revisor = ?, Id_usuario = ? WHERE Id_solicitud = ?",
                        [(int)$usr["Id_usuario"], $nuevo, $id]
                    );
                });
            }, "Cuenta aprobada: " . $sol["Nombre"] . " ya puede iniciar sesión.");
        }
    } elseif ($acc === "rechazar") {
        $motivo = post_txt("motivo", 255);
        accion_segura(
            fn() => db_ejecutar(
                "UPDATE Solicitud_cuenta SET Estado = 'Rechazada', Motivo = ?, Fecha_revision = NOW(), Id_revisor = ? WHERE Id_solicitud = ?",
                [$motivo !== "" ? $motivo : null, (int)$usr["Id_usuario"], $id]
            ),
            "Solicitud de " . $sol["Nombre"] . " rechazada."
        );
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q      = get_txt("q");
$estado = in_array(get_txt("estado", 10), ["Pendiente", "Aprobada", "Rechazada", "todas"], true) ? get_txt("estado", 10) : "Pendiente";
$por    = 15;

$desde  = " FROM Solicitud_cuenta s LEFT JOIN Usuario rv ON rv.Id_usuario = s.Id_revisor WHERE 1 = 1";
$params = [];
foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (s.Nombre LIKE ? ESCAPE '!' OR s.Apellidos LIKE ? ESCAPE '!' OR s.Correo LIKE ? ESCAPE '!' OR s.Matricula LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra), like($palabra), like($palabra));
}
if ($estado !== "todas") {
    $desde .= " AND s.Estado = ?";
    $params[] = $estado;
}

$total = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$filas = db_todos(
    "SELECT s.Id_solicitud, s.Nombre, s.Apellidos, s.Matricula, s.Correo, s.Estado, s.Motivo, s.Fecha_solicitud, s.Fecha_revision,
            rv.Nombre AS revisor"
    . $desde . " ORDER BY (s.Estado = 'Pendiente') DESC, s.Fecha_solicitud DESC, s.Id_solicitud DESC LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);
$pend = solicitudes_pendientes();

admin_cabecera($usr, "solicitudes", "Solicitudes de cuenta");
admin_titulo(es_admin() ? "Accesos" : "Lectores", "Solicitudes de cuenta");
?>

<p class="tenue" style="margin:0 0 14px">Las personas que se registran desde el inicio de sesión no pueden entrar hasta que apruebes su solicitud. Al aprobarla se crea una cuenta con rol <b>Usuario</b>.</p>

<form class="barra" method="get" action="solicitudes.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Nombre, correo o matrícula…" aria-label="Buscar">
    <select name="estado" aria-label="Estado">
        <option value="Pendiente"<?= sel($estado, "Pendiente") ?>>Pendientes<?= $pend ? " ($pend)" : "" ?></option>
        <option value="Aprobada"<?= sel($estado, "Aprobada") ?>>Aprobadas</option>
        <option value="Rechazada"<?= sel($estado, "Rechazada") ?>>Rechazadas</option>
        <option value="todas"<?= sel($estado, "todas") ?>>Todas</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($q !== "" || $estado !== "Pendiente"): ?><a class="limpiar" href="solicitudes.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> solicitud<?= $total === 1 ? "" : "es" ?></p>

<section class="panel-adm">
<?php if (!$filas): ?>
    <p class="tenue"><?= $estado === "Pendiente" && $q === "" ? "No hay solicitudes pendientes." : "No hay solicitudes con esos criterios." ?></p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Solicitante</th><th>Correo</th><th>Enviada</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($filas as $f): $pen = $f["Estado"] === "Pendiente"; ?>
            <tr>
                <td><b><?= h(trim($f["Nombre"] . " " . $f["Apellidos"])) ?></b><?php if ($f["Matricula"]): ?><small>Matrícula <?= h($f["Matricula"]) ?></small><?php endif; ?></td>
                <td><?= h($f["Correo"]) ?></td>
                <td class="num"><?= h(fecha_corta($f["Fecha_solicitud"])) ?></td>
                <td>
                    <?= $pen ? etq("loan", "Pendiente") : ($f["Estado"] === "Aprobada" ? etq("ok", "Aprobada") : etq("loan", "Rechazada")) ?>
                    <?php if (!$pen): ?><small><?= h(($f["revisor"] ? "por " . $f["revisor"] . " · " : "") . fecha_corta($f["Fecha_revision"])) ?><?= $f["Motivo"] ? " · " . h($f["Motivo"]) : "" ?></small><?php endif; ?>
                </td>
                <td><div class="acciones">
                <?php if ($pen): ?>
                    <form method="post" data-confirmar="¿Aprobar la cuenta de <?= h($f["Nombre"]) ?>? Podrá iniciar sesión con rol Usuario.">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="aprobar">
                        <input type="hidden" name="id" value="<?= (int)$f["Id_solicitud"] ?>">
                        <button class="btn peq ok" type="submit"><?= icono("check") ?> Aprobar</button>
                    </form>
                    <form method="post" class="sol-motivo" data-confirmar="¿Rechazar la solicitud de <?= h($f["Nombre"]) ?>?">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="rechazar">
                        <input type="hidden" name="id" value="<?= (int)$f["Id_solicitud"] ?>">
                        <input type="text" name="motivo" maxlength="255" placeholder="Motivo (opcional)" aria-label="Motivo del rechazo">
                        <button class="btn peq peligro" type="submit"><?= icono("x") ?> Rechazar</button>
                    </form>
                <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("solicitudes.php", $total, $pag, $por) ?>

<?php admin_pie();
