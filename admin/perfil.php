<?php
/* Mi perfil: datos y cambio de contraseña (lo usan el administrador, el bibliotecario y el lector). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();
$yo  = (int)$usr["Id_usuario"];

$actual = db_uno("SELECT Nombre, Apellidos, Matricula, Correo FROM Usuario WHERE Id_usuario = ?", [$yo]);
$d = ["Nombre" => $actual["Nombre"] ?? "", "Apellidos" => $actual["Apellidos"] ?? "", "Correo" => $actual["Correo"] ?? ""];
$errores = [];
$errores_clave = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $accion = post_txt("accion");

    if ($accion === "datos") {
        $d["Nombre"]    = post_txt("Nombre", 100);
        $d["Apellidos"] = post_txt("Apellidos", 150);
        $d["Correo"]    = post_txt("Correo", 150);
        if ($d["Nombre"] === "") {
            $errores[] = "El nombre es obligatorio.";
        }
        if ($d["Correo"] === "" && empty($actual["Matricula"])) {
            $errores[] = "Necesitas un correo para poder iniciar sesión.";
        }
        if ($d["Correo"] !== "" && !correo_valido($d["Correo"])) {
            $errores[] = "El correo no es válido.";
        }
        if ($d["Correo"] !== "" && db_valor("SELECT COUNT(*) FROM Usuario WHERE Correo = ? AND Id_usuario <> ?", [$d["Correo"], $yo])) {
            $errores[] = "Ese correo ya lo usa otra cuenta.";
        }
        if (!$errores) {
            $nul = fn($v) => $v === "" ? null : $v;
            accion_segura(
                fn() => db_ejecutar("UPDATE Usuario SET Nombre = ?, Apellidos = ?, Correo = ? WHERE Id_usuario = ?",
                    [$d["Nombre"], $nul($d["Apellidos"]), $nul($d["Correo"]), $yo]),
                "Tus datos se actualizaron."
            );
            redirigir("perfil.php");
        }
    } elseif ($accion === "clave") {
        $vieja = (string)($_POST["Actual"] ?? "");
        $nueva = (string)($_POST["Nueva"] ?? "");
        $conf  = (string)($_POST["Confirmar"] ?? "");
        $hash  = (string)db_valor("SELECT Password_hash FROM Usuario WHERE Id_usuario = ?", [$yo]);

        if (!password_verify($vieja, $hash)) {
            $errores_clave[] = "La contraseña actual no es correcta.";
        }
        if ($m = clave_error($nueva)) {
            $errores_clave[] = $m;
        }
        if ($nueva !== $conf) {
            $errores_clave[] = "La confirmación no coincide con la nueva contraseña.";
        }
        if (!$errores_clave) {
            accion_segura(
                fn() => db_ejecutar("UPDATE Usuario SET Password_hash = ? WHERE Id_usuario = ?", [password_hash($nueva, PASSWORD_DEFAULT), $yo]),
                "Tu contraseña se cambió."
            );
            redirigir("perfil.php");
        }
    }
}

admin_cabecera($usr, "perfil", "Mi perfil");
admin_titulo("Cuenta", "Mi perfil");
?>

<?php if ($errores): ?>
    <ul class="lista-err"><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="form-adm form-corto" method="post" action="perfil.php" autocomplete="off" data-confirmar="¿Guardar los cambios de tu perfil?">
    <?= campo_csrf() ?>
    <input type="hidden" name="accion" value="datos">
    <h2>Mis datos</h2>
    <label class="campo">Nombre *
        <input type="text" name="Nombre" value="<?= h($d["Nombre"]) ?>" maxlength="100" required>
    </label>
    <label class="campo">Apellidos
        <input type="text" name="Apellidos" value="<?= h($d["Apellidos"]) ?>" maxlength="150">
    </label>
    <label class="campo">Correo
        <input type="email" name="Correo" value="<?= h($d["Correo"]) ?>" maxlength="150" pattern="[^@\s]+@[^@\s.]+(\.[^@\s.]+)*\.[A-Za-z]{2,}" title="Escribe el correo completo, con @ y terminación (ej. nombre@correo.com)">
    </label>
    <label class="campo">Matrícula
        <input type="text" value="<?= h($actual["Matricula"] ?? "") ?>" disabled>
        <small>La matrícula la asigna la biblioteca; si es incorrecta, pídeles que la corrijan.</small>
    </label>
    <div class="form-pie"><button class="btn" type="submit"><?= icono("save") ?> Guardar datos</button></div>
</form>

<?php if ($errores_clave): ?>
    <ul class="lista-err"><?php foreach ($errores_clave as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="form-adm form-corto" method="post" action="perfil.php" autocomplete="off" data-confirmar="¿Cambiar tu contraseña?">
    <?= campo_csrf() ?>
    <input type="hidden" name="accion" value="clave">
    <h2>Cambiar contraseña</h2>
    <label class="campo ancho">Contraseña actual
        <input type="password" name="Actual" autocomplete="current-password" required>
    </label>
    <label class="campo">Nueva contraseña
        <input type="password" name="Nueva" id="Nueva" minlength="8" pattern="(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}" title="<?= h(AYUDA_CLAVE) ?>" autocomplete="new-password" required>
        <small><?= h(AYUDA_CLAVE) ?></small>
    </label>
    <label class="campo">Confirmar nueva contraseña
        <input type="password" name="Confirmar" data-igual="Nueva" minlength="8" autocomplete="new-password" required>
    </label>
    <div class="form-pie"><button class="btn" type="submit"><?= icono("key") ?> Cambiar contraseña</button></div>
</form>

<?php admin_pie();
