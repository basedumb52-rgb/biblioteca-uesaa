<?php
/* Administración · Categorías (dos niveles: categoría y subcategoría). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id     = post_int("id");
    $accion = post_txt("accion");
    if (!$id || !db_valor("SELECT COUNT(*) FROM Categoria WHERE Id_categoria = ?", [$id])) {
        flash("error", "Esa categoría no existe.");
    } elseif ($accion === "alternar") {
        accion_segura(fn() => db_ejecutar("UPDATE Categoria SET Activo = 1 - Activo WHERE Id_categoria = ?", [$id]), "Categoría actualizada.");
    } elseif ($accion === "eliminar") {
        $hijas  = (int)db_valor("SELECT COUNT(*) FROM Categoria WHERE Id_categoria_padre = ?", [$id]);
        $libros = (int)db_valor("SELECT COUNT(*) FROM Libro WHERE Id_categoria = ?", [$id]);
        if ($hijas > 0 || $libros > 0) {
            flash("error", "No se puede eliminar: tiene $hijas subcategoría(s) y $libros libro(s). Desactívala en su lugar.");
        } else {
            accion_segura(fn() => db_ejecutar("DELETE FROM Categoria WHERE Id_categoria = ?", [$id]), "Categoría eliminada.");
        }
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q      = get_txt("q");
$tipo   = in_array(get_txt("tipo", 12), ["principales", "sub"], true) ? get_txt("tipo", 12) : "";
$estado = in_array(get_txt("estado", 10), ["activos", "inactivos"], true) ? get_txt("estado", 10) : "";
$por    = 20;

$desde  = " FROM Categoria c LEFT JOIN Categoria p ON p.Id_categoria = c.Id_categoria_padre WHERE 1 = 1";
$params = [];
foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (c.Nombre LIKE ? ESCAPE '!' OR c.Descripcion LIKE ? ESCAPE '!' OR p.Nombre LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra), like($palabra));
}
if ($tipo === "principales") { $desde .= " AND c.Id_categoria_padre IS NULL"; }
if ($tipo === "sub")         { $desde .= " AND c.Id_categoria_padre IS NOT NULL"; }
if ($estado === "activos")   { $desde .= " AND c.Activo = 1"; }
if ($estado === "inactivos") { $desde .= " AND c.Activo = 0"; }

$total = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$cats  = db_todos(
    "SELECT c.Id_categoria, c.Nombre, c.Descripcion, c.Id_categoria_padre, c.Activo, p.Nombre AS padre,
            (SELECT COUNT(*) FROM Categoria h WHERE h.Id_categoria_padre = c.Id_categoria) AS hijas,
            (SELECT COUNT(*) FROM Libro l WHERE l.Id_categoria = c.Id_categoria) AS libros"
    . $desde . " ORDER BY COALESCE(p.Nombre, c.Nombre), c.Id_categoria_padre IS NOT NULL, c.Nombre LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);

admin_cabecera($usr, "categorias", "Categorías");
admin_titulo("Catálogo", "Categorías", '<a class="btn" href="categoria_form.php">' . icono("plus") . ' Nueva categoría</a>');
?>

<form class="barra" method="get" action="categorias.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Nombre, descripción o categoría padre…" aria-label="Buscar">
    <select name="tipo" aria-label="Tipo">
        <option value="">Principales y subcategorías</option>
        <option value="principales"<?= sel($tipo, "principales") ?>>Solo principales</option>
        <option value="sub"<?= sel($tipo, "sub") ?>>Solo subcategorías</option>
    </select>
    <select name="estado" aria-label="Estado">
        <option value="">Activas e inactivas</option>
        <option value="activos"<?= sel($estado, "activos") ?>>Solo activas</option>
        <option value="inactivos"<?= sel($estado, "inactivos") ?>>Solo inactivas</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($q !== "" || $tipo || $estado): ?><a class="limpiar" href="categorias.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> categoría<?= $total === 1 ? "" : "s" ?></p>

<section class="panel-adm">
<?php if (!$cats): ?>
    <p class="tenue">No hay categorías con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Nombre</th><th>Categoría padre</th><th class="der">Subcategorías</th><th class="der">Libros</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($cats as $c): $libre = (int)$c["hijas"] === 0 && (int)$c["libros"] === 0; ?>
            <tr class="<?= $c["Activo"] ? "" : "apagado" ?>">
                <td><?= $c["Id_categoria_padre"] ? "↳ " : "" ?><a href="categoria_form.php?id=<?= (int)$c["Id_categoria"] ?>"><b><?= h($c["Nombre"]) ?></b></a></td>
                <td><?= h($c["padre"] ?: "—") ?></td>
                <td class="der"><?= (int)$c["hijas"] ?></td>
                <td class="der"><?= (int)$c["libros"] ?></td>
                <td><?= $c["Activo"] ? etq("ok", "Activa") : etq("loan", "Inactiva") ?></td>
                <td><div class="acciones">
                    <a class="btn sec peq" href="categoria_form.php?id=<?= (int)$c["Id_categoria"] ?>"><?= icono("pencil") ?> Editar</a>
                    <form method="post" data-confirmar="<?= $c["Activo"] ? "¿Desactivar esta categoría?" : "¿Activar esta categoría?" ?>">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="alternar">
                        <input type="hidden" name="id" value="<?= (int)$c["Id_categoria"] ?>">
                        <button class="btn peq <?= $c["Activo"] ? "peligro" : "ok" ?>" type="submit"><?= icono($c["Activo"] ? "power" : "check") ?> <?= $c["Activo"] ? "Desactivar" : "Activar" ?></button>
                    </form>
                    <?= boton_eliminar("categoria", (int)$c["Id_categoria"], (string)($c["Nombre"])) ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("categorias.php", $total, $pag, $por) ?>

<?php admin_pie();
