<?php
/* Administración · Autores: listado, búsqueda y eliminación. */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id = post_int("id");
    if (!$id || !db_valor("SELECT COUNT(*) FROM Autor WHERE Id_autor = ?", [$id])) {
        flash("error", "Ese autor no existe.");
    } elseif (post_txt("accion") === "eliminar") {
        $libros = (int)db_valor("SELECT COUNT(*) FROM Libro WHERE Id_autor = ?", [$id]);
        if ($libros > 0) {
            flash("error", "No se puede eliminar: tiene $libros libro(s) asociados.");
        } else {
            accion_segura(fn() => db_ejecutar("DELETE FROM Autor WHERE Id_autor = ?", [$id]), "Autor eliminado.");
        }
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q   = get_txt("q");
$por = 20;
$desde  = " FROM Autor a WHERE 1 = 1";
$params = [];
foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (a.Nombre LIKE ? ESCAPE '!' OR a.Apellido LIKE ? ESCAPE '!' OR a.Nacionalidad LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra), like($palabra));
}
$total = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$autores = db_todos(
    "SELECT a.Id_autor, a.Nombre, a.Apellido, a.Nacionalidad,
            (SELECT COUNT(*) FROM Libro l WHERE l.Id_autor = a.Id_autor) AS libros"
    . $desde . " ORDER BY a.Apellido, a.Nombre, a.Id_autor LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);

admin_cabecera($usr, "autores", "Autores");
admin_titulo("Catálogo", "Autores", '<a class="btn" href="autor_form.php">' . icono("plus") . ' Nuevo autor</a>');
?>

<form class="barra" method="get" action="autores.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Nombre, apellido o nacionalidad…" aria-label="Buscar">
    <button class="btn sec" type="submit"><?= icono("search") ?> Buscar</button>
    <?php if ($q !== ""): ?><a class="limpiar" href="autores.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> autor<?= $total === 1 ? "" : "es" ?></p>

<section class="panel-adm">
<?php if (!$autores): ?>
    <p class="tenue">No hay autores con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Apellido</th><th>Nombre</th><th>Nacionalidad</th><th class="der">Libros</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($autores as $a): ?>
            <tr>
                <td><a href="autor_form.php?id=<?= (int)$a["Id_autor"] ?>"><b><?= h($a["Apellido"] ?: "—") ?></b></a></td>
                <td><?= h($a["Nombre"] ?: "—") ?></td>
                <td><?= h($a["Nacionalidad"] ?: "—") ?></td>
                <td class="der"><a href="libros.php?q=<?= urlencode(trim($a["Nombre"] . " " . $a["Apellido"])) ?>"><?= (int)$a["libros"] ?></a></td>
                <td><div class="acciones">
                    <a class="btn sec peq" href="autor_form.php?id=<?= (int)$a["Id_autor"] ?>"><?= icono("pencil") ?> Editar</a>
                    <?= boton_eliminar("autor", (int)$a["Id_autor"], (string)(trim($a["Nombre"] . " " . $a["Apellido"]))) ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("autores.php", $total, $pag, $por) ?>

<?php admin_pie();
