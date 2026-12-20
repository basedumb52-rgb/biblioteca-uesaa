<?php
/* Administración · Sede (alta y edición). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

$id   = get_int("id");
$sede = null;
if ($id) {
    $sede = db_uno("SELECT * FROM Sede WHERE Id_sede = ?", [$id]);
    if (!$sede) {
        flash("error", "Esa sede no existe.");
        redirigir("sedes.php");
    }
}

$d = ["Nombre" => "", "Codigo" => "", "Direccion" => "", "Descripcion" => "", "Activo" => 1];
if ($sede) {
    foreach ($d as $k => $_) {
        $d[$k] = $sede[$k] ?? "";
    }
}
$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $d["Nombre"]      = post_txt("Nombre", 150);
    $d["Codigo"]      = post_txt("Codigo", 30);
    $d["Direccion"]   = post_txt("Direccion", 255);
    $d["Descripcion"] = post_txt("Descripcion", 2000);
    $d["Activo"]      = isset($_POST["Activo"]) ? 1 : 0;

    if ($d["Nombre"] === "") {
        $errores[] = "El nombre es obligatorio.";
    } elseif (db_valor("SELECT COUNT(*) FROM Sede WHERE Nombre = ? AND Id_sede <> ?", [$d["Nombre"], $id])) {
        $errores[] = "Ya existe otra sede con ese nombre.";
    }
    if ($d["Codigo"] !== "" && db_valor("SELECT COUNT(*) FROM Sede WHERE Codigo = ? AND Id_sede <> ?", [$d["Codigo"], $id])) {
        $errores[] = "Ya existe otra sede con ese código.";
    }

    if (!$errores) {
        $nul = fn($v) => $v === "" ? null : $v;
        try {
            if ($id) {
                db_ejecutar(
                    "UPDATE Sede SET Nombre = ?, Codigo = ?, Direccion = ?, Descripcion = ?, Activo = ? WHERE Id_sede = ?",
                    [$d["Nombre"], $nul($d["Codigo"]), $nul($d["Direccion"]), $nul($d["Descripcion"]), (int)$d["Activo"], $id]
                );
            } else {
                db_ejecutar(
                    "INSERT INTO Sede (Nombre, Codigo, Direccion, Descripcion, Activo) VALUES (?, ?, ?, ?, ?)",
                    [$d["Nombre"], $nul($d["Codigo"]), $nul($d["Direccion"]), $nul($d["Descripcion"]), (int)$d["Activo"]]
                );
            }
            flash("ok", $id ? "Sede actualizada." : "Sede creada.");
            redirigir("sedes.php");
        } catch (mysqli_sql_exception $e) {
            $errores[] = "No se pudo guardar: " . $e->getMessage();
        }
    }
}

admin_cabecera($usr, "sedes", $id ? "Editar sede" : "Nueva sede");
admin_titulo($id ? "Sede #" . $id : "Inventario", $id ? "Editar sede" : "Nueva sede", '<a class="btn sec" href="sedes.php">' . icono("arrow-left") . ' Volver a sedes</a>');
?>

<?php if ($errores): ?>
    <ul class="lista-err"><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="form-adm" method="post" action="<?= $id ? "sede_form.php?id=" . $id : "sede_form.php" ?>" autocomplete="off"<?= $id ? ' data-actualizar="1"' : "" ?>>
    <?= campo_csrf() ?>

    <h2>Datos de la sede</h2>
    <label class="campo">Nombre *
        <input type="text" name="Nombre" value="<?= h($d["Nombre"]) ?>" maxlength="150" required autofocus>
        <small>Nombre con el que se identifica la sede. Ej.: Campus Norte.</small>
    </label>
    <label class="campo">Código
        <input type="text" name="Codigo" value="<?= h($d["Codigo"]) ?>" maxlength="30" placeholder="Ej. SP01">
        <small>Abreviatura corta y única. Ej.: CEN.</small>
    </label>
    <label class="campo ancho">Dirección
        <input type="text" name="Direccion" value="<?= h($d["Direccion"]) ?>" maxlength="255">
        <small>Calle, número y colonia.</small>
    </label>
    <label class="campo ancho">Descripción
        <textarea name="Descripcion" maxlength="2000" style="min-height:90px"><?= h($d["Descripcion"]) ?></textarea>
        <small>Texto breve. Opcional.</small>
    </label>
    <label class="check ancho"><input type="checkbox" name="Activo" value="1"<?= $d["Activo"] ? " checked" : "" ?>> Sede activa</label>

    <div class="form-pie">
        <button class="btn" type="submit"><?= $id ? "Guardar cambios" : "Crear sede" ?></button>
        <a class="btn sec" href="sedes.php"><?= icono("x") ?> Cancelar</a>
        <?php if ($id): ?><a class="btn sec" href="ubicaciones.php?sede=<?= $id ?>" style="margin-left:auto">Ver ubicaciones</a><?php endif; ?>
    </div>
</form>

<?php admin_pie();
