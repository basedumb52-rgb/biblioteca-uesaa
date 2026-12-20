<?php
/* Administración · Libros (listado, búsqueda, activar/desactivar). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

/* Activar / desactivar */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id = post_int("id");
    if ($id && post_txt("accion") === "eliminar" && permitido_admin("Eliminar libros")) {
        eliminar_protegido("libro", $id);
    } elseif ($id && post_txt("accion") === "alternar" && permitido_admin("Activar o desactivar libros")) {
        accion_segura(
            fn() => db_ejecutar("UPDATE Libro SET Activo = 1 - Activo WHERE Id_libro = ?", [$id]),
            "Libro actualizado."
        );
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q      = get_txt("q");
$estado = in_array(get_txt("estado", 10), ["activos", "inactivos"], true) ? get_txt("estado", 10) : "";
$cat    = get_int("cat");
$por    = 15;

$desde = " FROM Libro l
           JOIN Categoria c       ON c.Id_categoria = l.Id_categoria
           LEFT JOIN Categoria p  ON p.Id_categoria = c.Id_categoria_padre
           LEFT JOIN Autor a      ON a.Id_autor = l.Id_autor
           WHERE 1 = 1";
$params = [];

foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (l.Titulo LIKE ? ESCAPE '!' OR l.ISBN LIKE ? ESCAPE '!'
                  OR l.Editorial LIKE ? ESCAPE '!' OR CONCAT_WS(' ', a.Nombre, a.Apellido) LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra), like($palabra), like($palabra));
}
if ($estado === "activos")   { $desde .= " AND l.Activo = 1"; }
if ($estado === "inactivos") { $desde .= " AND l.Activo = 0"; }
if ($cat) {
    $desde .= " AND (c.Id_categoria = ? OR c.Id_categoria_padre = ?)";
    array_push($params, $cat, $cat);
}

$total  = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag    = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$libros = db_todos(
    "SELECT l.Id_libro, l.Titulo, l.ISBN, l.Activo,
            CONCAT_WS(' ', a.Nombre, a.Apellido) AS autor,
            c.Nombre AS subcategoria,
            (SELECT COUNT(*) FROM Ejemplar e WHERE e.Id_libro = l.Id_libro) AS ejemplares"
    . $desde . " ORDER BY l.Titulo, l.Id_libro LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);

$padres = categorias_padre();

admin_cabecera($usr, "libros", "Libros");
admin_titulo("Catálogo", "Libros", es_admin() ? '<a class="btn" href="libro_form.php">' . icono("plus") . ' Nuevo libro</a>' : "");
?>

<form class="barra" method="get" action="libros.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Título, autor, ISBN o editorial…" aria-label="Buscar">
    <select name="cat" aria-label="Categoría">
        <option value="">Todas las categorías</option>
        <?php foreach ($padres as $p): ?>
            <option value="<?= (int)$p["Id_categoria"] ?>"<?= sel($cat, $p["Id_categoria"]) ?>><?= h($p["Nombre"]) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="estado" aria-label="Estado">
        <option value="">Activos e inactivos</option>
        <option value="activos"<?= sel($estado, "activos") ?>>Solo activos</option>
        <option value="inactivos"<?= sel($estado, "inactivos") ?>>Solo inactivos</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($q !== "" || $cat || $estado): ?><a class="limpiar" href="libros.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> libro<?= $total === 1 ? "" : "s" ?></p>

<section class="panel-adm">
<?php if (!$libros): ?>
    <p class="tenue">No hay libros con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Título</th><th>Autor</th><th>Categoría</th><th>ISBN</th><th class="der">Ejemplares</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($libros as $l): ?>
            <tr class="<?= $l["Activo"] ? "" : "apagado" ?>">
                <td><?php if (es_admin()): ?><a href="libro_form.php?id=<?= (int)$l["Id_libro"] ?>"><b><?= h($l["Titulo"]) ?></b></a><?php else: ?><b><?= h($l["Titulo"]) ?></b><?php endif; ?></td>
                <td><?= h($l["autor"] ?: "—") ?></td>
                <td><?= h($l["subcategoria"]) ?></td>
                <td class="num"><?= h($l["ISBN"] ?: "—") ?></td>
                <td class="der"><a href="ejemplares.php?libro=<?= (int)$l["Id_libro"] ?>"><?= (int)$l["ejemplares"] ?></a></td>
                <td><?= $l["Activo"] ? etq("ok", "Activo") : etq("loan", "Inactivo") ?></td>
                <td><div class="acciones">
                <?php if (es_admin()): ?>
                    <a class="btn sec peq" href="libro_form.php?id=<?= (int)$l["Id_libro"] ?>"><?= icono("pencil") ?> Editar</a>
                    <form method="post" data-confirmar="<?= $l["Activo"] ? "¿Desactivar este libro? Dejará de verse en el catálogo público." : "¿Activar este libro?" ?>">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="alternar">
                        <input type="hidden" name="id" value="<?= (int)$l["Id_libro"] ?>">
                        <button class="btn peq <?= $l["Activo"] ? "peligro" : "ok" ?>" type="submit"><?= icono($l["Activo"] ? "power" : "check") ?> <?= $l["Activo"] ? "Desactivar" : "Activar" ?></button>
                    </form>
                    <?= boton_eliminar("libro", (int)$l["Id_libro"], (string)$l["Titulo"]) ?>
                <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("libros.php", $total, $pag, $por) ?>

<?php admin_pie();
