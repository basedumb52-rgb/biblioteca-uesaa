<?php
/* Administración · Usuarios (listado, búsqueda, activar/desactivar). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

/* Activar / desactivar */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id = post_int("id");
    if ($id && post_txt("accion") === "eliminar") {
        if (!es_admin()) {
            flash("error", "Solo un administrador puede eliminar usuarios.");
        } else {
            eliminar_protegido("usuario", $id);
        }
    } elseif ($id && post_txt("accion") === "alternar") {
        if ($id === (int)$usr["Id_usuario"]) {
            flash("error", "No puedes desactivar tu propia cuenta.");
        } elseif (!es_admin() && !es_lector($id)) {
            flash("error", "Solo puedes activar o desactivar cuentas de lectores.");
        } else {
            accion_segura(
                fn() => db_ejecutar("UPDATE Usuario SET Activo = 1 - Activo WHERE Id_usuario = ?", [$id]),
                "Usuario actualizado."
            );
        }
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q      = get_txt("q");
$rol    = get_int("rol");
$estado = in_array(get_txt("estado", 10), ["activos", "inactivos"], true) ? get_txt("estado", 10) : "";
$por    = 15;

$desde = " FROM Usuario u
           JOIN Rol r  ON r.Id_rol  = u.Id_rol
           JOIN Sede s ON s.Id_sede = u.Id_sede
           WHERE 1 = 1";
$params = [];

foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (CONCAT_WS(' ', u.Nombre, u.Apellidos) LIKE ? ESCAPE '!' OR u.Correo LIKE ? ESCAPE '!' OR u.Matricula LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra), like($palabra));
}
if (!es_admin()) {
    $desde .= " AND LOWER(r.Nombre) = 'usuario'";   // el bibliotecario solo ve lectores
}
if ($rol && es_admin()) {
    $desde .= " AND u.Id_rol = ?";
    $params[] = $rol;
}
if ($estado === "activos")   { $desde .= " AND u.Activo = 1"; }
if ($estado === "inactivos") { $desde .= " AND u.Activo = 0"; }

$total    = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag      = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$usuarios = db_todos(
    "SELECT u.Id_usuario, u.Nombre, u.Apellidos, u.Correo, u.Matricula, u.Activo, u.Fecha_registro,
            r.Nombre AS rol, s.Nombre AS sede"
    . $desde . " ORDER BY u.Nombre, u.Apellidos, u.Id_usuario LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);
$roles = db_todos("SELECT Id_rol, Nombre FROM Rol WHERE Activo = 1 ORDER BY Nivel_acceso DESC");

admin_cabecera($usr, "usuarios", "Usuarios");
admin_titulo(es_admin() ? "Accesos" : "Lectores", es_admin() ? "Usuarios" : "Lectores", '<a class="btn" href="usuario_form.php">' . icono("plus") . (es_admin() ? " Nuevo usuario" : " Nuevo lector") . '</a>');
?>

<form class="barra" method="get" action="usuarios.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Nombre, correo o matrícula…" aria-label="Buscar">
    <?php if (es_admin()): ?>
    <select name="rol" aria-label="Rol">
        <option value="">Todos los roles</option>
        <?php foreach ($roles as $r): ?>
            <option value="<?= (int)$r["Id_rol"] ?>"<?= sel($rol, $r["Id_rol"]) ?>><?= h($r["Nombre"]) ?></option>
        <?php endforeach; ?>
    </select>
    <?php endif; ?>
    <select name="estado" aria-label="Estado">
        <option value="">Activos e inactivos</option>
        <option value="activos"<?= sel($estado, "activos") ?>>Solo activos</option>
        <option value="inactivos"<?= sel($estado, "inactivos") ?>>Solo inactivos</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($q !== "" || $rol || $estado): ?><a class="limpiar" href="usuarios.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> usuario<?= $total === 1 ? "" : "s" ?></p>

<section class="panel-adm">
<?php if (!$usuarios): ?>
    <p class="tenue">No hay usuarios con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Nombre</th><th>Correo</th><th>Matrícula</th><th>Rol</th><th>Sede</th><th>Registro</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($usuarios as $u): $yo = (int)$u["Id_usuario"] === (int)$usr["Id_usuario"]; ?>
            <tr class="<?= $u["Activo"] ? "" : "apagado" ?>">
                <td><a href="usuario_form.php?id=<?= (int)$u["Id_usuario"] ?>"><b><?= h(nombre_usuario($u)) ?></b></a><?= $yo ? " <small>(tú)</small>" : "" ?></td>
                <td><?= h($u["Correo"] ?: "—") ?></td>
                <td class="num"><?= h($u["Matricula"] ?: "—") ?></td>
                <td><?= h($u["rol"]) ?></td>
                <td><?= h($u["sede"]) ?></td>
                <td class="num"><?= h(fecha_corta($u["Fecha_registro"])) ?></td>
                <td><?= $u["Activo"] ? etq("ok", "Activo") : etq("loan", "Inactivo") ?></td>
                <td><div class="acciones">
                    <a class="btn sec peq" href="usuario_form.php?id=<?= (int)$u["Id_usuario"] ?>"><?= icono("pencil") ?> Editar</a>
                    <?php if (!$yo): ?>
                    <form method="post" data-confirmar="<?= $u["Activo"] ? "¿Desactivar a este usuario? Ya no podrá iniciar sesión." : "¿Activar a este usuario?" ?>">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="alternar">
                        <input type="hidden" name="id" value="<?= (int)$u["Id_usuario"] ?>">
                        <button class="btn peq <?= $u["Activo"] ? "peligro" : "ok" ?>" type="submit"><?= icono($u["Activo"] ? "power" : "check") ?> <?= $u["Activo"] ? "Desactivar" : "Activar" ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if (es_admin()): ?><?= boton_eliminar("usuario", (int)$u["Id_usuario"], nombre_usuario($u)) ?><?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("usuarios.php", $total, $pag, $por) ?>

<?php admin_pie();
