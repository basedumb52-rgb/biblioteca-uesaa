<?php
/* Administración · Sedes : listado, activar/desactivar y eliminar. */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

/* Acciones */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id     = post_int("id");
    $accion = post_txt("accion");

    if (!$id || !db_valor("SELECT COUNT(*) FROM Sede WHERE Id_sede = ?", [$id])) {
        flash("error", "Esa sede no existe.");
    } elseif ($accion === "alternar") {
        accion_segura(fn() => db_ejecutar("UPDATE Sede SET Activo = 1 - Activo WHERE Id_sede = ?", [$id]), "Sede actualizada.");
    } elseif ($accion === "eliminar") {
        $ubis = (int)db_valor("SELECT COUNT(*) FROM Ubicacion WHERE Id_sede = ?", [$id]);
        $usus = (int)db_valor("SELECT COUNT(*) FROM Usuario WHERE Id_sede = ?", [$id]);
        if ($ubis > 0 || $usus > 0) {
            flash("error", "No se puede eliminar: tiene $ubis ubicación(es) y $usus usuario(s). Desactívala en su lugar.");
        } else {
            accion_segura(fn() => db_ejecutar("DELETE FROM Sede WHERE Id_sede = ?", [$id]), "Sede eliminada.");
        }
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q      = get_txt("q");
$estado = in_array(get_txt("estado", 10), ["activos", "inactivos"], true) ? get_txt("estado", 10) : "";
$por    = 15;

$desde  = " FROM Sede s WHERE 1 = 1";
$params = [];
foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (s.Nombre LIKE ? ESCAPE '!' OR s.Codigo LIKE ? ESCAPE '!' OR s.Direccion LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra), like($palabra));
}
if ($estado === "activos")   { $desde .= " AND s.Activo = 1"; }
if ($estado === "inactivos") { $desde .= " AND s.Activo = 0"; }

$total = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$sedes = db_todos(
    "SELECT s.Id_sede, s.Nombre, s.Codigo, s.Direccion, s.Activo,
            (SELECT COUNT(*) FROM Ubicacion u WHERE u.Id_sede = s.Id_sede) AS ubicaciones,
            (SELECT COUNT(*) FROM Usuario us  WHERE us.Id_sede = s.Id_sede) AS usuarios"
    . $desde . " ORDER BY s.Nombre, s.Id_sede LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);

admin_cabecera($usr, "sedes", "Sedes");
admin_titulo("Inventario", "Sedes", '<a class="btn" href="sede_form.php">' . icono("plus") . ' Nueva sede</a>');
?>

<form class="barra" method="get" action="sedes.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Nombre, código o dirección…" aria-label="Buscar">
    <select name="estado" aria-label="Estado">
        <option value="">Activas e inactivas</option>
        <option value="activos"<?= sel($estado, "activos") ?>>Solo activas</option>
        <option value="inactivos"<?= sel($estado, "inactivos") ?>>Solo inactivas</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($q !== "" || $estado): ?><a class="limpiar" href="sedes.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> sede<?= $total === 1 ? "" : "s" ?></p>

<section class="panel-adm">
<?php if (!$sedes): ?>
    <p class="tenue">No hay sedes con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Sede</th><th>Código</th><th>Dirección</th><th class="der">Ubicaciones</th><th class="der">Usuarios</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($sedes as $s): $libre = (int)$s["ubicaciones"] === 0 && (int)$s["usuarios"] === 0; ?>
            <tr class="<?= $s["Activo"] ? "" : "apagado" ?>">
                <td><a href="sede_form.php?id=<?= (int)$s["Id_sede"] ?>"><b><?= h($s["Nombre"]) ?></b></a></td>
                <td class="num"><?= h($s["Codigo"] ?: "—") ?></td>
                <td><?= h($s["Direccion"] ?: "—") ?></td>
                <td class="der"><a href="ubicaciones.php?sede=<?= (int)$s["Id_sede"] ?>"><?= (int)$s["ubicaciones"] ?></a></td>
                <td class="der"><?= (int)$s["usuarios"] ?></td>
                <td><?= $s["Activo"] ? etq("ok", "Activa") : etq("loan", "Inactiva") ?></td>
                <td><div class="acciones">
                    <a class="btn sec peq" href="sede_form.php?id=<?= (int)$s["Id_sede"] ?>"><?= icono("pencil") ?> Editar</a>
                    <form method="post" data-confirmar="<?= $s["Activo"] ? "¿Desactivar esta sede?" : "¿Activar esta sede?" ?>">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="alternar">
                        <input type="hidden" name="id" value="<?= (int)$s["Id_sede"] ?>">
                        <button class="btn peq <?= $s["Activo"] ? "peligro" : "ok" ?>" type="submit"><?= icono($s["Activo"] ? "power" : "check") ?> <?= $s["Activo"] ? "Desactivar" : "Activar" ?></button>
                    </form>
                    <?= boton_eliminar("sede", (int)$s["Id_sede"], (string)($s["Nombre"])) ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("sedes.php", $total, $pag, $por) ?>

<?php admin_pie();
