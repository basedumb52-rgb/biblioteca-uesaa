<?php
/* Administración · Proveedores y donadores: listado, activar/desactivar y eliminar. */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

const TIPOS_PROVEEDOR = ["Proveedor", "Donador"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id     = post_int("id");
    $accion = post_txt("accion");
    if (!$id || !db_valor("SELECT COUNT(*) FROM Proveedor_Donador WHERE Id_proveedor_donador = ?", [$id])) {
        flash("error", "Ese registro no existe.");
    } elseif ($accion === "alternar") {
        accion_segura(fn() => db_ejecutar("UPDATE Proveedor_Donador SET Activo = 1 - Activo WHERE Id_proveedor_donador = ?", [$id]), "Registro actualizado.");
    } elseif ($accion === "eliminar") {
        $libros = (int)db_valor("SELECT COUNT(*) FROM Libro WHERE Id_proveedor_donador = ?", [$id]);
        if ($libros > 0) {
            flash("error", "No se puede eliminar: tiene $libros libro(s) asociados. Desactívalo en su lugar.");
        } else {
            accion_segura(fn() => db_ejecutar("DELETE FROM Proveedor_Donador WHERE Id_proveedor_donador = ?", [$id]), "Registro eliminado.");
        }
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q      = get_txt("q");
$tipo   = in_array(get_txt("tipo", 20), TIPOS_PROVEEDOR, true) ? get_txt("tipo", 20) : "";
$estado = in_array(get_txt("estado", 10), ["activos", "inactivos"], true) ? get_txt("estado", 10) : "";
$por    = 20;

$desde  = " FROM Proveedor_Donador p WHERE 1 = 1";
$params = [];
foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (p.Nombre LIKE ? ESCAPE '!' OR p.Correo LIKE ? ESCAPE '!' OR p.Telefono LIKE ? ESCAPE '!' OR p.Direccion LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra), like($palabra), like($palabra));
}
if ($tipo)                   { $desde .= " AND p.Tipo = ?"; $params[] = $tipo; }
if ($estado === "activos")   { $desde .= " AND p.Activo = 1"; }
if ($estado === "inactivos") { $desde .= " AND p.Activo = 0"; }

$total = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$provs = db_todos(
    "SELECT p.Id_proveedor_donador, p.Tipo, p.Nombre, p.Telefono, p.Correo, p.Fecha_adquisicion, p.Cantidad, p.Activo,
            (SELECT COUNT(*) FROM Libro l WHERE l.Id_proveedor_donador = p.Id_proveedor_donador) AS libros"
    . $desde . " ORDER BY p.Nombre, p.Id_proveedor_donador LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);

admin_cabecera($usr, "proveedores", "Proveedores y donadores");
admin_titulo("Catálogo", "Proveedores y donadores", '<a class="btn" href="proveedor_form.php">' . icono("plus") . ' Nuevo registro</a>');
?>

<form class="barra" method="get" action="proveedores.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Nombre, correo, teléfono o dirección…" aria-label="Buscar">
    <select name="tipo" aria-label="Tipo">
        <option value="">Proveedores y donadores</option>
        <?php foreach (TIPOS_PROVEEDOR as $t): ?><option value="<?= h($t) ?>"<?= sel($tipo, $t) ?>><?= h($t) ?>es</option><?php endforeach; ?>
    </select>
    <select name="estado" aria-label="Estado">
        <option value="">Activos e inactivos</option>
        <option value="activos"<?= sel($estado, "activos") ?>>Solo activos</option>
        <option value="inactivos"<?= sel($estado, "inactivos") ?>>Solo inactivos</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($q !== "" || $tipo || $estado): ?><a class="limpiar" href="proveedores.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> registro<?= $total === 1 ? "" : "s" ?></p>

<section class="panel-adm">
<?php if (!$provs): ?>
    <p class="tenue">No hay registros con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Nombre</th><th>Tipo</th><th>Contacto</th><th>Adquisición</th><th class="der">Cantidad</th><th class="der">Libros</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($provs as $p): $libre = (int)$p["libros"] === 0; ?>
            <tr class="<?= $p["Activo"] ? "" : "apagado" ?>">
                <td><a href="proveedor_form.php?id=<?= (int)$p["Id_proveedor_donador"] ?>"><b><?= h($p["Nombre"] ?: "—") ?></b></a></td>
                <td><?= h($p["Tipo"] ?: "—") ?></td>
                <td><?= h(trim(($p["Correo"] ?: "") . " " . ($p["Telefono"] ? "· " . $p["Telefono"] : ""), " ·") ?: "—") ?></td>
                <td class="num"><?= h($p["Fecha_adquisicion"] ?: "—") ?></td>
                <td class="der"><?= $p["Cantidad"] !== null ? (int)$p["Cantidad"] : "—" ?></td>
                <td class="der"><?= (int)$p["libros"] ?></td>
                <td><?= $p["Activo"] ? etq("ok", "Activo") : etq("loan", "Inactivo") ?></td>
                <td><div class="acciones">
                    <a class="btn sec peq" href="proveedor_form.php?id=<?= (int)$p["Id_proveedor_donador"] ?>"><?= icono("pencil") ?> Editar</a>
                    <form method="post" data-confirmar="<?= $p["Activo"] ? "¿Desactivar este registro?" : "¿Activar este registro?" ?>">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="alternar">
                        <input type="hidden" name="id" value="<?= (int)$p["Id_proveedor_donador"] ?>">
                        <button class="btn peq <?= $p["Activo"] ? "peligro" : "ok" ?>" type="submit"><?= icono($p["Activo"] ? "power" : "check") ?> <?= $p["Activo"] ? "Desactivar" : "Activar" ?></button>
                    </form>
                    <?= boton_eliminar("proveedor", (int)$p["Id_proveedor_donador"], (string)($p["Nombre"])) ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("proveedores.php", $total, $pag, $por) ?>

<?php admin_pie();
