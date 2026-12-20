<?php
/* Administración · Categoría (alta y edición). Máximo dos niveles: principal y subcategoría. */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

$id  = get_int("id");
$cat = null;
if ($id) {
    $cat = db_uno("SELECT * FROM Categoria WHERE Id_categoria = ?", [$id]);
    if (!$cat) {
        flash("error", "Esa categoría no existe.");
        redirigir("categorias.php");
    }
}
$tiene_hijas = $id ? (int)db_valor("SELECT COUNT(*) FROM Categoria WHERE Id_categoria_padre = ?", [$id]) > 0 : false;

$d = ["Nombre" => "", "Descripcion" => "", "Id_categoria_padre" => get_int("padre") ?: "", "Activo" => 1];
if ($cat) {
    foreach ($d as $k => $_) {
        $d[$k] = $cat[$k] ?? "";
    }
}
$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $d["Nombre"]      = post_txt("Nombre", 100);
    $d["Descripcion"] = post_txt("Descripcion", 2000);
    $d["Activo"]      = isset($_POST["Activo"]) ? 1 : 0;
    $d["Id_categoria_padre"] = $tiene_hijas ? "" : (post_int("Id_categoria_padre") ?: "");

    if ($d["Nombre"] === "") {
        $errores[] = "El nombre es obligatorio.";
    }
    $nivel = 1;
    if ($d["Id_categoria_padre"]) {
        $padre = db_uno("SELECT Id_categoria, Id_categoria_padre FROM Categoria WHERE Id_categoria = ?", [(int)$d["Id_categoria_padre"]]);
        if (!$padre || (int)$d["Id_categoria_padre"] === $id) {
            $errores[] = "La categoría padre no es válida.";
        } elseif ($padre["Id_categoria_padre"]) {
            $errores[] = "Solo se permiten dos niveles: elige una categoría principal como padre.";
        } else {
            $nivel = 2;
        }
    }
    if (!$errores && db_valor("SELECT COUNT(*) FROM Categoria WHERE Nombre = ? AND Id_categoria_padre <=> ? AND Id_categoria <> ?",
        [$d["Nombre"], $d["Id_categoria_padre"] ?: null, $id])) {
        $errores[] = "Ya existe una categoría con ese nombre en ese mismo nivel.";
    }

    if (!$errores) {
        $padre_id = $d["Id_categoria_padre"] ? (int)$d["Id_categoria_padre"] : null;
        $desc     = $d["Descripcion"] === "" ? null : $d["Descripcion"];
        try {
            if ($id) {
                db_ejecutar("UPDATE Categoria SET Nombre = ?, Descripcion = ?, Id_categoria_padre = ?, Nivel = ?, Activo = ? WHERE Id_categoria = ?",
                    [$d["Nombre"], $desc, $padre_id, $nivel, (int)$d["Activo"], $id]);
            } else {
                db_ejecutar("INSERT INTO Categoria (Nombre, Descripcion, Id_categoria_padre, Nivel, Activo) VALUES (?, ?, ?, ?, ?)",
                    [$d["Nombre"], $desc, $padre_id, $nivel, (int)$d["Activo"]]);
            }
            flash("ok", $id ? "Categoría actualizada." : "Categoría creada.");
            redirigir("categorias.php");
        } catch (mysqli_sql_exception $e) {
            $errores[] = "No se pudo guardar: " . $e->getMessage();
        }
    }
}

$padres = db_todos("SELECT Id_categoria, Nombre FROM Categoria WHERE Id_categoria_padre IS NULL AND Id_categoria <> ? ORDER BY Nombre", [$id]);

admin_cabecera($usr, "categorias", $id ? "Editar categoría" : "Nueva categoría");
admin_titulo($id ? "Categoría #" . $id : "Catálogo", $id ? "Editar categoría" : "Nueva categoría", '<a class="btn sec" href="categorias.php">' . icono("arrow-left") . ' Volver a categorías</a>');
?>

<?php if ($errores): ?>
    <ul class="lista-err"><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="form-adm" method="post" action="<?= $id ? "categoria_form.php?id=" . $id : "categoria_form.php" ?>" autocomplete="off"<?= $id ? ' data-actualizar="1"' : "" ?>>
    <?= campo_csrf() ?>
    <h2>Datos de la categoría</h2>
    <label class="campo">Nombre *
        <input type="text" name="Nombre" value="<?= h($d["Nombre"]) ?>" maxlength="100" required autofocus>
        <small>Nombre de la categoría. Ej.: Novela.</small>
    </label>
    <label class="campo">Categoría padre
        <select name="Id_categoria_padre"<?= $tiene_hijas ? " disabled" : "" ?>>
            <option value="">— Ninguna (categoría principal) —</option>
            <?php foreach ($padres as $p): ?>
                <option value="<?= (int)$p["Id_categoria"] ?>"<?= sel($d["Id_categoria_padre"], $p["Id_categoria"]) ?>><?= h($p["Nombre"]) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($tiene_hijas): ?><small class="nota">Tiene subcategorías, por eso debe seguir siendo principal.</small><?php else: ?><small>Elige una categoría principal para crear una subcategoría, o déjala en «Ninguna» para que sea principal.</small><?php endif; ?>
    </label>
    <label class="campo ancho">Descripción
        <textarea name="Descripcion" maxlength="2000" style="min-height:90px"><?= h($d["Descripcion"]) ?></textarea>
        <small>Qué tipo de libros incluye. Opcional.</small>
    </label>
    <label class="check ancho"><input type="checkbox" name="Activo" value="1"<?= $d["Activo"] ? " checked" : "" ?>> <span>Categoría activa<small class="ayuda-check">Si la desmarcas, deja de ofrecerse al registrar libros nuevos.</small></span></label>
    <div class="form-pie">
        <button class="btn" type="submit"><?= $id ? "Guardar cambios" : "Crear categoría" ?></button>
        <a class="btn sec" href="categorias.php"><?= icono("x") ?> Cancelar</a>
    </div>
</form>

<?php admin_pie();
