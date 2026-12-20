<?php
/* Administración · Ejemplar (alta y edición). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

$id       = get_int("id");
$ejemplar = null;
if ($id) {
    $ejemplar = db_uno("SELECT * FROM Ejemplar WHERE Id_ejemplar = ?", [$id]);
    if (!$ejemplar) {
        flash("error", "Ese ejemplar no existe.");
        redirigir("ejemplares.php");
    }
}

$d = [
    "Id_libro" => get_int("libro") ?: "", "Id_ubicacion" => "", "Codigo_inventario" => "",
    "Estado" => "Buen estado", "Observaciones" => "", "Activo" => 1,
];
if ($ejemplar) {
    foreach ($d as $k => $_) {
        $d[$k] = $ejemplar[$k] ?? "";
    }
}
$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $d["Id_libro"]          = post_int("Id_libro") ?: "";
    $d["Id_ubicacion"]      = post_int("Id_ubicacion") ?: "";
    $d["Codigo_inventario"] = post_txt("Codigo_inventario", 50);
    $d["Estado"]            = post_txt("Estado", 50);
    $d["Observaciones"]     = post_txt("Observaciones", 2000);
    $d["Activo"]            = isset($_POST["Activo"]) ? 1 : 0;

    if (!$d["Id_libro"] || !db_valor("SELECT COUNT(*) FROM Libro WHERE Id_libro = ?", [$d["Id_libro"]])) {
        $errores[] = "Elige el libro al que pertenece.";
    }
    if (!$d["Id_ubicacion"] || !db_valor("SELECT COUNT(*) FROM Ubicacion WHERE Id_ubicacion = ?", [$d["Id_ubicacion"]])) {
        $errores[] = "Elige la ubicación.";
    }

    if (!$errores) {
        $nul = fn($v) => $v === "" ? null : $v;
        try {
            if ($id) {
                db_ejecutar(
                    "UPDATE Ejemplar SET Id_libro = ?, Id_ubicacion = ?, Codigo_inventario = ?, Estado = ?, Observaciones = ?, Activo = ?
                     WHERE Id_ejemplar = ?",
                    [(int)$d["Id_libro"], (int)$d["Id_ubicacion"], $nul($d["Codigo_inventario"]), $nul($d["Estado"]), $nul($d["Observaciones"]), (int)$d["Activo"], $id]
                );
            } else {
                db_ejecutar(
                    "INSERT INTO Ejemplar (Id_libro, Id_ubicacion, Codigo_inventario, Estado, Observaciones, Activo, Fecha_registro)
                     VALUES (?, ?, ?, ?, ?, ?, CURDATE())",
                    [(int)$d["Id_libro"], (int)$d["Id_ubicacion"], $nul($d["Codigo_inventario"]), $nul($d["Estado"]), $nul($d["Observaciones"]), (int)$d["Activo"]]
                );
            }
            flash("ok", $id ? "Ejemplar actualizado." : "Ejemplar agregado.");
            redirigir("ejemplares.php?libro=" . (int)$d["Id_libro"]);
        } catch (mysqli_sql_exception $e) {
            $errores[] = "No se pudo guardar: " . $e->getMessage();
        }
    }
}

$libros = db_todos("SELECT Id_libro, Titulo FROM Libro WHERE Activo = 1 OR Id_libro = ? ORDER BY Titulo", [(int)$d["Id_libro"]]);
$ubis   = db_todos(
    "SELECT u.Id_ubicacion, u.Edificio, u.Seccion, u.Estante, s.Nombre AS sede
     FROM Ubicacion u JOIN Sede s ON s.Id_sede = u.Id_sede
     WHERE u.Activo = 1 OR u.Id_ubicacion = ?
     ORDER BY s.Nombre, u.Seccion, u.Estante",
    [(int)$d["Id_ubicacion"]]
);
$estados = ["Buen estado", "Regular", "Dañado"];
if ($d["Estado"] !== "" && !in_array($d["Estado"], $estados, true)) {
    $estados[] = $d["Estado"];
}

admin_cabecera($usr, "ejemplares", $id ? "Editar ejemplar" : "Nuevo ejemplar");
admin_titulo($id ? "Ejemplar #" . $id : "Inventario", $id ? "Editar ejemplar" : "Nuevo ejemplar", '<a class="btn sec" href="ejemplares.php' . ($d["Id_libro"] ? "?libro=" . (int)$d["Id_libro"] : "") . '">' . icono("arrow-left") . ' Volver a ejemplares</a>');
?>

<?php if ($errores): ?>
    <ul class="lista-err"><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="form-adm" method="post" action="<?= $id ? "ejemplar_form.php?id=" . $id : "ejemplar_form.php" ?>" autocomplete="off"<?= $id ? ' data-actualizar="1"' : "" ?>>
    <?= campo_csrf() ?>

    <h2>Libro y ubicación</h2>
    <div class="campo ancho">
        <label for="Id_libro" style="display:contents">Libro *</label>
        <input class="filtro-lista" type="search" data-filtrar="Id_libro" placeholder="Escribe para filtrar la lista…" aria-label="Filtrar libros">
        <select name="Id_libro" id="Id_libro" required>
            <option value="">— Elige un libro —</option>
            <?php foreach ($libros as $l): ?>
                <option value="<?= (int)$l["Id_libro"] ?>"<?= sel($d["Id_libro"], $l["Id_libro"]) ?>><?= h($l["Titulo"]) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <label class="campo ancho">Ubicación *
        <select name="Id_ubicacion" required>
            <option value="">— Elige la ubicación —</option>
            <?php foreach ($ubis as $u): ?>
                <option value="<?= (int)$u["Id_ubicacion"] ?>"<?= sel($d["Id_ubicacion"], $u["Id_ubicacion"]) ?>><?= h($u["sede"] . ($u["Edificio"] ? " · " . $u["Edificio"] : "") . " · Sección " . $u["Seccion"] . " · Estante " . $u["Estante"]) ?></option>
            <?php endforeach; ?>
        </select>
        <small>Lugar físico donde se guarda el ejemplar.</small>
    </label>

    <h2>Ejemplar</h2>
    <label class="campo">Código de inventario
        <input type="text" name="Codigo_inventario" value="<?= h($d["Codigo_inventario"]) ?>" maxlength="50">
        <small>Código único de la etiqueta del ejemplar. Ej.: LIB-00123.</small>
    </label>
    <label class="campo">Condición
        <select name="Estado">
            <?php foreach ($estados as $e): ?>
                <option value="<?= h($e) ?>"<?= sel($d["Estado"], $e) ?>><?= h($e) ?></option>
            <?php endforeach; ?>
        </select>
        <small>Elige la condición física actual del ejemplar.</small>
    </label>
    <label class="campo ancho">Observaciones
        <textarea name="Observaciones" maxlength="2000" style="min-height:80px"><?= h($d["Observaciones"]) ?></textarea>
        <small>Notas internas. Opcional.</small>
    </label>
    <label class="check ancho"><input type="checkbox" name="Activo" value="1"<?= $d["Activo"] ? " checked" : "" ?>> En servicio (se puede prestar)</label>

    <div class="form-pie">
        <button class="btn" type="submit"><?= $id ? "Guardar cambios" : "Agregar ejemplar" ?></button>
        <a class="btn sec" href="ejemplares.php"><?= icono("x") ?> Cancelar</a>
    </div>
</form>

<?php admin_pie();
