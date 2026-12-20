<?php
/* Administración · Roles : listado, activar/desactivar y eliminar. */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

/* Acciones */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id     = post_int("id");
    $accion = post_txt("accion");
    $rol    = $id ? db_uno("SELECT Id_rol, Nombre FROM Rol WHERE Id_rol = ?", [$id]) : null;

    if (!$rol) {
        flash("error", "Ese rol no existe.");
    } elseif (es_rol_base($rol["Nombre"])) {
        flash("error", "El rol «" . $rol["Nombre"] . "» lo usa el sistema para el inicio de sesión: no se puede desactivar ni eliminar.");
    } elseif ($accion === "alternar") {
        accion_segura(fn() => db_ejecutar("UPDATE Rol SET Activo = 1 - Activo WHERE Id_rol = ?", [$id]), "Rol actualizado.");
    } elseif ($accion === "eliminar") {
        $en_uso = (int)db_valor("SELECT COUNT(*) FROM Usuario WHERE Id_rol = ?", [$id]);
        if ($en_uso > 0) {
            flash("error", "No se puede eliminar: $en_uso usuario(s) tienen este rol.");
        } else {
            accion_segura(fn() => db_ejecutar("DELETE FROM Rol WHERE Id_rol = ?", [$id]), "Rol eliminado.");
        }
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q      = get_txt("q");
$estado = in_array(get_txt("estado", 10), ["activos", "inactivos"], true) ? get_txt("estado", 10) : "";
$por    = 15;

$desde  = " FROM Rol r WHERE 1 = 1";
$params = [];
foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (r.Nombre LIKE ? ESCAPE '!' OR r.Descripcion LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra));
}
if ($estado === "activos")   { $desde .= " AND r.Activo = 1"; }
if ($estado === "inactivos") { $desde .= " AND r.Activo = 0"; }

$total = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$roles = db_todos(
    "SELECT r.Id_rol, r.Nombre, r.Descripcion, r.Nivel_acceso, r.Activo,
            (SELECT COUNT(*) FROM Usuario u WHERE u.Id_rol = r.Id_rol) AS usuarios"
    . $desde . " ORDER BY r.Nivel_acceso DESC, r.Nombre LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);

admin_cabecera($usr, "roles", "Roles");
admin_titulo("Accesos", "Roles", '<a class="btn" href="rol_form.php">' . icono("plus") . ' Nuevo rol</a>');
?>

<form class="barra" method="get" action="roles.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Nombre o descripción…" aria-label="Buscar">
    <select name="estado" aria-label="Estado">
        <option value="">Activos e inactivos</option>
        <option value="activos"<?= sel($estado, "activos") ?>>Solo activos</option>
        <option value="inactivos"<?= sel($estado, "inactivos") ?>>Solo inactivos</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($q !== "" || $estado): ?><a class="limpiar" href="roles.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> rol<?= $total === 1 ? "" : "es" ?></p>

<section class="panel-adm">
<?php if (!$roles): ?>
    <p class="tenue">No hay roles con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Rol</th><th>Descripción</th><th class="der">Nivel</th><th class="der">Usuarios</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($roles as $r): $base = es_rol_base($r["Nombre"]); ?>
            <tr class="<?= $r["Activo"] ? "" : "apagado" ?>">
                <td><a href="rol_form.php?id=<?= (int)$r["Id_rol"] ?>"><b><?= h($r["Nombre"]) ?></b></a><?= $base ? "<small>Rol del sistema</small>" : "" ?></td>
                <td><?= h($r["Descripcion"] ?: "—") ?></td>
                <td class="der"><?= $r["Nivel_acceso"] !== null ? (int)$r["Nivel_acceso"] : "—" ?></td>
                <td class="der"><a href="usuarios.php?rol=<?= (int)$r["Id_rol"] ?>"><?= (int)$r["usuarios"] ?></a></td>
                <td><?= $r["Activo"] ? etq("ok", "Activo") : etq("loan", "Inactivo") ?></td>
                <td><div class="acciones">
                    <a class="btn sec peq" href="rol_form.php?id=<?= (int)$r["Id_rol"] ?>"><?= icono("pencil") ?> Editar</a>
                    <?php if (!$base): ?>
                    <form method="post" data-confirmar="<?= $r["Activo"] ? "¿Desactivar este rol?" : "¿Activar este rol?" ?>">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="alternar">
                        <input type="hidden" name="id" value="<?= (int)$r["Id_rol"] ?>">
                        <button class="btn peq <?= $r["Activo"] ? "peligro" : "ok" ?>" type="submit"><?= icono($r["Activo"] ? "power" : "check") ?> <?= $r["Activo"] ? "Desactivar" : "Activar" ?></button>
                    </form>
                    <?= boton_eliminar("rol", (int)$r["Id_rol"], (string)($r["Nombre"])) ?>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("roles.php", $total, $pag, $por) ?>

<?php admin_pie();
