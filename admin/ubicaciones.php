<?php
/* Administración · Ubicaciones : listado, activar/desactivar y eliminar. */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

/* Acciones */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id     = post_int("id");
    $accion = post_txt("accion");

    if (!$id || !db_valor("SELECT COUNT(*) FROM Ubicacion WHERE Id_ubicacion = ?", [$id])) {
        flash("error", "Esa ubicación no existe.");
    } elseif ($accion === "alternar") {
        accion_segura(fn() => db_ejecutar("UPDATE Ubicacion SET Activo = 1 - Activo WHERE Id_ubicacion = ?", [$id]), "Ubicación actualizada.");
    } elseif ($accion === "eliminar") {
        $ejemplares = (int)db_valor("SELECT COUNT(*) FROM Ejemplar WHERE Id_ubicacion = ?", [$id]);
        if ($ejemplares > 0) {
            flash("error", "No se puede eliminar: hay $ejemplares ejemplar(es) en esta ubicación. Muévelos o desactívala.");
        } else {
            accion_segura(fn() => db_ejecutar("DELETE FROM Ubicacion WHERE Id_ubicacion = ?", [$id]), "Ubicación eliminada.");
        }
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q      = get_txt("q");
$sede   = get_int("sede");
$estado = in_array(get_txt("estado", 10), ["activos", "inactivos"], true) ? get_txt("estado", 10) : "";
$por    = 20;

$desde  = " FROM Ubicacion u JOIN Sede s ON s.Id_sede = u.Id_sede WHERE 1 = 1";
$params = [];
foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (u.Seccion LIKE ? ESCAPE '!' OR u.Estante LIKE ? ESCAPE '!' OR u.Edificio LIKE ? ESCAPE '!' OR u.Descripcion LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra), like($palabra), like($palabra));
}
if ($sede) {
    $desde .= " AND u.Id_sede = ?";
    $params[] = $sede;
}
if ($estado === "activos")   { $desde .= " AND u.Activo = 1"; }
if ($estado === "inactivos") { $desde .= " AND u.Activo = 0"; }

$total = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$ubis  = db_todos(
    "SELECT u.Id_ubicacion, u.Edificio, u.Seccion, u.Estante, u.Descripcion, u.Activo, s.Nombre AS sede,
            (SELECT COUNT(*) FROM Ejemplar e WHERE e.Id_ubicacion = u.Id_ubicacion) AS ejemplares"
    . $desde . " ORDER BY s.Nombre, u.Seccion, u.Estante, u.Id_ubicacion LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);
$sedes = db_todos("SELECT Id_sede, Nombre FROM Sede ORDER BY Nombre");

admin_cabecera($usr, "ubicaciones", "Ubicaciones");
admin_titulo("Inventario", "Ubicaciones", '<a class="btn" href="ubicacion_form.php' . ($sede ? "?sede=" . $sede : "") . '">' . icono("plus") . ' Nueva ubicación</a>');
?>

<form class="barra" method="get" action="ubicaciones.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Sección, estante o edificio…" aria-label="Buscar">
    <select name="sede" aria-label="Sede">
        <option value="">Todas las sedes</option>
        <?php foreach ($sedes as $s): ?>
            <option value="<?= (int)$s["Id_sede"] ?>"<?= sel($sede, $s["Id_sede"]) ?>><?= h($s["Nombre"]) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="estado" aria-label="Estado">
        <option value="">Activas e inactivas</option>
        <option value="activos"<?= sel($estado, "activos") ?>>Solo activas</option>
        <option value="inactivos"<?= sel($estado, "inactivos") ?>>Solo inactivas</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($q !== "" || $sede || $estado): ?><a class="limpiar" href="ubicaciones.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> ubicación<?= $total === 1 ? "" : "es" ?></p>

<section class="panel-adm">
<?php if (!$ubis): ?>
    <p class="tenue">No hay ubicaciones con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Sede</th><th>Edificio</th><th>Sección</th><th>Estante</th><th class="der">Ejemplares</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($ubis as $u): ?>
            <tr class="<?= $u["Activo"] ? "" : "apagado" ?>">
                <td><?= h($u["sede"]) ?></td>
                <td><?= h($u["Edificio"] ?: "—") ?></td>
                <td><a href="ubicacion_form.php?id=<?= (int)$u["Id_ubicacion"] ?>"><b><?= h($u["Seccion"]) ?></b></a></td>
                <td><b><?= h($u["Estante"]) ?></b></td>
                <td class="der"><?= (int)$u["ejemplares"] ?></td>
                <td><?= $u["Activo"] ? etq("ok", "Activa") : etq("loan", "Inactiva") ?></td>
                <td><div class="acciones">
                    <a class="btn sec peq" href="ubicacion_form.php?id=<?= (int)$u["Id_ubicacion"] ?>"><?= icono("pencil") ?> Editar</a>
                    <form method="post" data-confirmar="<?= $u["Activo"] ? "¿Desactivar esta ubicación?" : "¿Activar esta ubicación?" ?>">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="alternar">
                        <input type="hidden" name="id" value="<?= (int)$u["Id_ubicacion"] ?>">
                        <button class="btn peq <?= $u["Activo"] ? "peligro" : "ok" ?>" type="submit"><?= icono($u["Activo"] ? "power" : "check") ?> <?= $u["Activo"] ? "Desactivar" : "Activar" ?></button>
                    </form>
                    <?= boton_eliminar("ubicacion", (int)$u["Id_ubicacion"], (string)(trim($u["Seccion"] . " " . $u["Estante"]))) ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("ubicaciones.php", $total, $pag, $por) ?>

<?php admin_pie();
