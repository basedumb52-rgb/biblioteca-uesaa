<?php
/* Administración · Autor (alta y edición). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

$id    = get_int("id");
$autor = null;
if ($id) {
    $autor = db_uno("SELECT * FROM Autor WHERE Id_autor = ?", [$id]);
    if (!$autor) {
        flash("error", "Ese autor no existe.");
        redirigir("autores.php");
    }
}
$d = ["Nombre" => "", "Apellido" => "", "Nacionalidad" => ""];
if ($autor) {
    foreach ($d as $k => $_) {
        $d[$k] = $autor[$k] ?? "";
    }
}
$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $d["Nombre"]       = post_txt("Nombre", 150);
    $d["Apellido"]     = post_txt("Apellido", 150);
    $d["Nacionalidad"] = post_txt("Nacionalidad", 100);

    if ($d["Nombre"] === "" && $d["Apellido"] === "") {
        $errores[] = "Escribe al menos el nombre o el apellido.";
    } elseif (db_valor("SELECT COUNT(*) FROM Autor WHERE Nombre <=> ? AND Apellido <=> ? AND Id_autor <> ?",
        [$d["Nombre"] ?: null, $d["Apellido"] ?: null, $id])) {
        $errores[] = "Ya existe un autor con ese nombre y apellido.";
    }
    if (!$errores) {
        $nul = fn($v) => $v === "" ? null : $v;
        try {
            if ($id) {
                db_ejecutar("UPDATE Autor SET Nombre = ?, Apellido = ?, Nacionalidad = ? WHERE Id_autor = ?",
                    [$nul($d["Nombre"]), $nul($d["Apellido"]), $nul($d["Nacionalidad"]), $id]);
            } else {
                db_ejecutar("INSERT INTO Autor (Nombre, Apellido, Nacionalidad) VALUES (?, ?, ?)",
                    [$nul($d["Nombre"]), $nul($d["Apellido"]), $nul($d["Nacionalidad"])]);
            }
            flash("ok", $id ? "Autor actualizado." : "Autor creado.");
            redirigir("autores.php");
        } catch (mysqli_sql_exception $e) {
            $errores[] = "No se pudo guardar: " . $e->getMessage();
        }
    }
}

admin_cabecera($usr, "autores", $id ? "Editar autor" : "Nuevo autor");
admin_titulo($id ? "Autor #" . $id : "Catálogo", $id ? "Editar autor" : "Nuevo autor", '<a class="btn sec" href="autores.php">' . icono("arrow-left") . ' Volver a autores</a>');
?>

<?php if ($errores): ?>
    <ul class="lista-err"><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="form-adm" method="post" action="<?= $id ? "autor_form.php?id=" . $id : "autor_form.php" ?>" autocomplete="off"<?= $id ? ' data-actualizar="1"' : "" ?>>
    <?= campo_csrf() ?>
    <h2>Datos del autor</h2>
    <label class="campo">Nombre
        <input type="text" name="Nombre" value="<?= h($d["Nombre"]) ?>" maxlength="150" autofocus>
        <small>Solo el nombre de pila, sin apellidos.</small>
    </label>
    <label class="campo">Apellido
        <input type="text" name="Apellido" value="<?= h($d["Apellido"]) ?>" maxlength="150">
        <small>Apellido(s) del autor.</small>
    </label>
    <label class="campo ancho">Nacionalidad
        <input type="text" name="Nacionalidad" value="<?= h($d["Nacionalidad"]) ?>" maxlength="100">
        <small>País de origen del autor. Ej.: México.</small>
    </label>
    <div class="form-pie">
        <button class="btn" type="submit"><?= $id ? "Guardar cambios" : "Crear autor" ?></button>
        <a class="btn sec" href="autores.php"><?= icono("x") ?> Cancelar</a>
    </div>
</form>

<?php admin_pie();
