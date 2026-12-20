<?php
/* Administración · Proveedor o donador (alta y edición). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

const TIPOS_PROVEEDOR = ["Proveedor", "Donador"];

$id   = get_int("id");
$prov = null;
if ($id) {
    $prov = db_uno("SELECT * FROM Proveedor_Donador WHERE Id_proveedor_donador = ?", [$id]);
    if (!$prov) {
        flash("error", "Ese registro no existe.");
        redirigir("proveedores.php");
    }
}
$d = ["Tipo" => "Proveedor", "Nombre" => "", "Telefono" => "", "Correo" => "", "Direccion" => "",
      "Fecha_adquisicion" => "", "Cantidad" => "", "Observaciones" => "", "Activo" => 1];
if ($prov) {
    foreach ($d as $k => $_) {
        $d[$k] = $prov[$k] ?? "";
    }
}
$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $d["Tipo"]              = post_txt("Tipo", 50);
    $d["Nombre"]            = post_txt("Nombre", 150);
    $d["Telefono"]          = preg_replace("/\D/", "", post_txt("Telefono", 30));
    $d["Correo"]            = post_txt("Correo", 150);
    $d["Direccion"]         = post_txt("Direccion", 255);
    $d["Fecha_adquisicion"] = post_txt("Fecha_adquisicion", 10);
    $d["Cantidad"]          = post_txt("Cantidad", 9);
    $d["Observaciones"]     = post_txt("Observaciones", 2000);
    $d["Activo"]            = isset($_POST["Activo"]) ? 1 : 0;

    if (!in_array($d["Tipo"], TIPOS_PROVEEDOR, true)) {
        $errores[] = "Elige si es proveedor o donador.";
    }
    if ($d["Nombre"] === "") {
        $errores[] = "El nombre es obligatorio.";
    }
    if ($d["Correo"] !== "" && (!filter_var($d["Correo"], FILTER_VALIDATE_EMAIL)
            || !preg_match('/^[^@\s]+@[^@\s.]+(\.[^@\s.]+)*\.[A-Za-z]{2,}$/', $d["Correo"]))) {
        $errores[] = "El correo debe estar completo, con @ y terminación después del punto (ej. nombre@empresa.com).";
    }
    if ($d["Telefono"] !== "" && !preg_match('/^[0-9]{10}$/', $d["Telefono"])) {
        $errores[] = "El teléfono debe tener exactamente 10 números, sin espacios ni guiones.";
    }
    if ($d["Fecha_adquisicion"] !== "" && !fecha_ok($d["Fecha_adquisicion"])) {
        $errores[] = "La fecha de adquisición no es válida.";
    }
    if ($d["Cantidad"] !== "" && !ctype_digit($d["Cantidad"])) {
        $errores[] = "La cantidad debe ser un número entero, sin signo.";
    }

    if (!$errores) {
        $nul = fn($v) => $v === "" ? null : $v;
        $v = [$d["Tipo"], $d["Nombre"], $nul($d["Telefono"]), $nul($d["Correo"]), $nul($d["Direccion"]),
              $nul($d["Fecha_adquisicion"]), $d["Cantidad"] === "" ? null : (int)$d["Cantidad"], $nul($d["Observaciones"]), (int)$d["Activo"]];
        try {
            if ($id) {
                db_ejecutar("UPDATE Proveedor_Donador SET Tipo = ?, Nombre = ?, Telefono = ?, Correo = ?, Direccion = ?,
                             Fecha_adquisicion = ?, Cantidad = ?, Observaciones = ?, Activo = ? WHERE Id_proveedor_donador = ?",
                    array_merge($v, [$id]));
            } else {
                db_ejecutar("INSERT INTO Proveedor_Donador (Tipo, Nombre, Telefono, Correo, Direccion, Fecha_adquisicion, Cantidad, Observaciones, Activo)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", $v);
            }
            flash("ok", $id ? "Registro actualizado." : "Registro creado.");
            redirigir("proveedores.php");
        } catch (mysqli_sql_exception $e) {
            $errores[] = "No se pudo guardar: " . $e->getMessage();
        }
    }
}

admin_cabecera($usr, "proveedores", $id ? "Editar registro" : "Nuevo registro");
admin_titulo($id ? "Registro #" . $id : "Catálogo", $id ? "Editar proveedor o donador" : "Nuevo proveedor o donador", '<a class="btn sec" href="proveedores.php">' . icono("arrow-left") . ' Volver a proveedores</a>');
?>

<?php if ($errores): ?>
    <ul class="lista-err"><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="form-adm" method="post" action="<?= $id ? "proveedor_form.php?id=" . $id : "proveedor_form.php" ?>" autocomplete="off"<?= $id ? ' data-actualizar="1"' : "" ?>>
    <?= campo_csrf() ?>
    <h2>Datos generales</h2>
    <label class="campo">Tipo *
        <select name="Tipo" required>
            <?php foreach (TIPOS_PROVEEDOR as $t): ?><option value="<?= h($t) ?>"<?= sel($d["Tipo"], $t) ?>><?= h($t) ?></option><?php endforeach; ?>
        </select>
        <small>Elige si es proveedor o donador.</small>
    </label>
    <label class="campo">Nombre *
        <input type="text" name="Nombre" value="<?= h($d["Nombre"]) ?>" maxlength="150" required autofocus>
        <small>Persona, empresa o institución.</small>
    </label>
    <label class="campo">Correo
        <input type="email" name="Correo" value="<?= h($d["Correo"]) ?>" maxlength="150" pattern="[^@\s]+@[^@\s.]+(\.[^@\s.]+)*\.[A-Za-z]{2,}" title="Escribe el correo completo, con @ y terminación (ej. ventas@empresa.com)">
        <small>Correo de contacto. Opcional. Debe llevar @ y terminación con punto. Ej.: ventas@empresa.com</small>
    </label>
    <label class="campo">Teléfono
        <input type="text" name="Telefono" value="<?= h($d["Telefono"]) ?>" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" data-solo="numeros" title="10 números, sin espacios ni guiones">
        <small>Solo números, 10 dígitos con lada, sin espacios ni guiones. Ej.: 5551234567</small>
    </label>
    <label class="campo ancho">Dirección
        <input type="text" name="Direccion" value="<?= h($d["Direccion"]) ?>" maxlength="255">
        <small>Calle, número y colonia.</small>
    </label>

    <h2>Adquisición</h2>
    <label class="campo">Fecha de adquisición
        <input type="date" name="Fecha_adquisicion" value="<?= h($d["Fecha_adquisicion"]) ?>">
        <small>Opcional. Escríbela como DD-MM-AAAA (ej. 25-12-2026) o elige en el calendario.</small>
    </label>
    <label class="campo">Cantidad de libros
        <input type="number" name="Cantidad" value="<?= h($d["Cantidad"]) ?>" min="0" step="1">
        <small>Número de ejemplares o piezas recibidas.</small>
    </label>
    <label class="campo ancho">Observaciones
        <textarea name="Observaciones" maxlength="2000" style="min-height:90px"><?= h($d["Observaciones"]) ?></textarea>
        <small>Notas internas. Opcional.</small>
    </label>
    <label class="check ancho"><input type="checkbox" name="Activo" value="1"<?= $d["Activo"] ? " checked" : "" ?>> Registro activo</label>

    <div class="form-pie">
        <button class="btn" type="submit"><?= $id ? "Guardar cambios" : "Crear registro" ?></button>
        <a class="btn sec" href="proveedores.php"><?= icono("x") ?> Cancelar</a>
    </div>
</form>

<?php admin_pie();
