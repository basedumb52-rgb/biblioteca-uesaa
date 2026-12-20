<?php
/* Administración · Ubicación (alta y edición). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

$id  = get_int("id");
$ubi = null;
if ($id) {
    $ubi = db_uno("SELECT * FROM Ubicacion WHERE Id_ubicacion = ?", [$id]);
    if (!$ubi) {
        flash("error", "Esa ubicación no existe.");
        redirigir("ubicaciones.php");
    }
}

$d = ["Id_sede" => get_int("sede") ?: "", "Edificio" => "", "Seccion" => "", "Estante" => "", "Descripcion" => "", "Activo" => 1];
if ($ubi) {
    foreach ($d as $k => $_) {
        $d[$k] = $ubi[$k] ?? "";
    }
} elseif (!$d["Id_sede"]) {
    $d["Id_sede"] = db_valor("SELECT Id_sede FROM Sede WHERE Activo = 1 ORDER BY Id_sede LIMIT 1") ?: "";
}
$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $d["Id_sede"]     = post_int("Id_sede") ?: "";
    $d["Edificio"]    = post_txt("Edificio", 100);
    $d["Seccion"]     = post_txt("Seccion", 50);
    $d["Estante"]     = post_txt("Estante", 50);
    $d["Descripcion"] = post_txt("Descripcion", 2000);
    $d["Activo"]      = isset($_POST["Activo"]) ? 1 : 0;

    if (!$d["Id_sede"] || !db_valor("SELECT COUNT(*) FROM Sede WHERE Id_sede = ?", [$d["Id_sede"]])) {
        $errores[] = "Elige una sede.";
    }
    if ($d["Seccion"] === "") {
        $errores[] = "La sección es obligatoria.";
    }
    if ($d["Estante"] === "") {
        $errores[] = "El estante es obligatorio.";
    }
    if (!$errores && db_valor(
        "SELECT COUNT(*) FROM Ubicacion WHERE Id_sede = ? AND Edificio <=> ? AND Seccion = ? AND Estante = ? AND Id_ubicacion <> ?",
        [(int)$d["Id_sede"], $d["Edificio"] === "" ? null : $d["Edificio"], $d["Seccion"], $d["Estante"], $id]
    )) {
        $errores[] = "Ya existe esa misma ubicación (sede, edificio, sección y estante).";
    }

    if (!$errores) {
        $nul = fn($v) => $v === "" ? null : $v;
        try {
            if ($id) {
                db_ejecutar(
                    "UPDATE Ubicacion SET Id_sede = ?, Edificio = ?, Seccion = ?, Estante = ?, Descripcion = ?, Activo = ? WHERE Id_ubicacion = ?",
                    [(int)$d["Id_sede"], $nul($d["Edificio"]), $d["Seccion"], $d["Estante"], $nul($d["Descripcion"]), (int)$d["Activo"], $id]
                );
            } else {
                db_ejecutar(
                    "INSERT INTO Ubicacion (Id_sede, Edificio, Seccion, Estante, Descripcion, Activo) VALUES (?, ?, ?, ?, ?, ?)",
                    [(int)$d["Id_sede"], $nul($d["Edificio"]), $d["Seccion"], $d["Estante"], $nul($d["Descripcion"]), (int)$d["Activo"]]
                );
            }
            flash("ok", $id ? "Ubicación actualizada." : "Ubicación creada.");
            redirigir("ubicaciones.php" . ($d["Id_sede"] ? "?sede=" . (int)$d["Id_sede"] : ""));
        } catch (mysqli_sql_exception $e) {
            $errores[] = "No se pudo guardar: " . $e->getMessage();
        }
    }
}

$sedes = db_todos("SELECT Id_sede, Nombre FROM Sede WHERE Activo = 1 OR Id_sede = ? ORDER BY Nombre", [(int)$d["Id_sede"]]);

admin_cabecera($usr, "ubicaciones", $id ? "Editar ubicación" : "Nueva ubicación");
admin_titulo($id ? "Ubicación #" . $id : "Inventario", $id ? "Editar ubicación" : "Nueva ubicación", '<a class="btn sec" href="ubicaciones.php">' . icono("arrow-left") . ' Volver a ubicaciones</a>');
?>

<?php if ($errores): ?>
    <ul class="lista-err"><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="form-adm" method="post" action="<?= $id ? "ubicacion_form.php?id=" . $id : "ubicacion_form.php" ?>" autocomplete="off"<?= $id ? ' data-actualizar="1"' : "" ?>>
    <?= campo_csrf() ?>

    <h2>Dónde está</h2>
    <label class="campo ancho">Sede *
        <select name="Id_sede" required>
            <option value="">— Elige una sede —</option>
            <?php foreach ($sedes as $s): ?>
                <option value="<?= (int)$s["Id_sede"] ?>"<?= sel($d["Id_sede"], $s["Id_sede"]) ?>><?= h($s["Nombre"]) ?></option>
            <?php endforeach; ?>
        </select>
        <small>Sede a la que pertenece.</small>
    </label>
    <label class="campo">Edificio
        <input type="text" name="Edificio" value="<?= h($d["Edificio"]) ?>" maxlength="100">
        <small>Edificio o área. Ej.: Biblioteca central.</small>
    </label>
    <label class="campo">Sección *
        <input type="text" name="Seccion" value="<?= h($d["Seccion"]) ?>" maxlength="50" required autofocus>
        <small>Sección o pasillo. Ej.: A.</small>
    </label>
    <label class="campo">Estante *
        <input type="text" name="Estante" value="<?= h($d["Estante"]) ?>" maxlength="50" required>
        <small>Número o letra del estante. Ej.: 3.</small>
    </label>
    <label class="campo ancho">Descripción
        <textarea name="Descripcion" maxlength="2000" style="min-height:80px"><?= h($d["Descripcion"]) ?></textarea>
        <small>Referencia para encontrarla. Ej.: junto a la ventana.</small>
    </label>
    <label class="check ancho"><input type="checkbox" name="Activo" value="1"<?= $d["Activo"] ? " checked" : "" ?>> Ubicación activa</label>

    <div class="form-pie">
        <button class="btn" type="submit"><?= $id ? "Guardar cambios" : "Crear ubicación" ?></button>
        <a class="btn sec" href="ubicaciones.php"><?= icono("x") ?> Cancelar</a>
    </div>
</form>

<?php admin_pie();
