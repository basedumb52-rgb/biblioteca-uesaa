<?php
/* Crear cuenta. Solo genera una SOLICITUD: la cuenta de rol "Usuario" se crea cuando alguien del personal la aprueba. */
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/solicitudes.php";

$usr = usuario_actual();
if ($usr) {
    header("Location: " . ruta_por_rol($usr));
    exit;
}

$errores = [];
$d = ["Nombre" => "", "Apellidos" => "", "Correo" => "", "Matricula" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    sesion_iniciar();
    foreach ($d as $k => $_) {
        $d[$k] = mb_substr(trim((string)($_POST[$k] ?? "")), 0, $k === "Correo" ? 150 : 100);
    }
    $clave  = (string)($_POST["Clave"] ?? "");
    $clave2 = (string)($_POST["Clave2"] ?? "");

    if (!csrf_valido($_POST["csrf"] ?? "")) {
        $errores[] = "La página expiró. Vuelve a intentarlo.";
    } elseif (trim((string)($_POST["sitio_web"] ?? "")) !== "") {
        /* campo trampa para robots: se finge éxito */
        header("Location: login.php?solicitud=1");
        exit;
    } else {
        solicitudes_asegurar_tabla();
        if ($d["Nombre"] === "") {
            $errores[] = "Escribe tu nombre.";
        }
        if (!correo_valido($d["Correo"])) {
            $errores[] = "Escribe un correo completo, con @ y terminación después del punto (ej. nombre@correo.com).";
        }
        if ($d["Matricula"] !== "" && !ctype_digit($d["Matricula"])) {
            $errores[] = "La matrícula solo puede llevar números.";
        }
        if ($m = clave_error($clave)) {
            $errores[] = $m;
        } elseif ($clave !== $clave2) {
            $errores[] = "Las contraseñas no coinciden.";
        }
        if (!$errores) {
            $dup = "SELECT COUNT(*) FROM Usuario WHERE Correo = ?" . ($d["Matricula"] !== "" ? " OR Matricula = ?" : "");
            if ((int)db_valor($dup, $d["Matricula"] !== "" ? [$d["Correo"], $d["Matricula"]] : [$d["Correo"]])) {
                $errores[] = "Ya existe una cuenta con ese correo o matrícula. Inicia sesión.";
            } elseif ((int)db_valor(
                "SELECT COUNT(*) FROM Solicitud_cuenta WHERE Estado = 'Pendiente' AND (Correo = ?" . ($d["Matricula"] !== "" ? " OR Matricula = ?" : "") . ")",
                $d["Matricula"] !== "" ? [$d["Correo"], $d["Matricula"]] : [$d["Correo"]]
            )) {
                $errores[] = "Ya enviaste una solicitud con esos datos; está pendiente de revisión.";
            }
        }
        if (!$errores) {
            db_ejecutar(
                "INSERT INTO Solicitud_cuenta (Nombre, Apellidos, Matricula, Correo, Password_hash) VALUES (?, ?, ?, ?, ?)",
                [$d["Nombre"], $d["Apellidos"] !== "" ? $d["Apellidos"] : null, $d["Matricula"] !== "" ? $d["Matricula"] : null,
                 $d["Correo"], password_hash($clave, PASSWORD_DEFAULT)]
            );
            bitacora_registrar("Solicitudes de cuenta", "Solicitud enviada", "Pidió cuenta con el correo " . $d["Correo"]);
            header("Location: login.php?solicitud=1");
            exit;
        }
    }
}

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta · Biblioteca UESAA</title>
    <link rel="icon" type="image/svg+xml" href="assets/logo.svg">
    <link rel="stylesheet" href="assets/estilo.css?v=<?= filemtime(__DIR__ . "/assets/estilo.css") ?>">
</head>

<body>
    <main class="acceso">
        <div class="hero-fondo" aria-hidden="true"><i></i><i></i><i></i></div>

        <section class="acceso-caja">
            <a class="acceso-marca" href="index.php">
                <span class="logo"><img src="assets/logo.svg" alt="Biblioteca UESAA"></span>
                <span><b>Biblioteca UESAA</b><small>Catálogo en línea</small></span>
            </a>

            <h1>Crear cuenta</h1>
            <p class="acceso-sub">Tu solicitud será revisada por el personal de la biblioteca. Podrás iniciar sesión cuando sea aprobada.</p>

            <?php foreach ($errores as $e): ?><div class="alerta" role="alert"><?= h($e) ?></div><?php endforeach; ?>

            <form method="post" action="registro.php" autocomplete="on" novalidate>
                <input type="hidden" name="csrf" value="<?= h($token) ?>">
                <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></div>

                <label class="campo">Nombre *
                    <input type="text" name="Nombre" value="<?= h($d["Nombre"]) ?>" maxlength="100" autocomplete="given-name" autofocus required>
                </label>
                <label class="campo">Apellidos
                    <input type="text" name="Apellidos" value="<?= h($d["Apellidos"]) ?>" maxlength="100" autocomplete="family-name">
                </label>
                <label class="campo">Correo *
                    <input type="email" name="Correo" value="<?= h($d["Correo"]) ?>" maxlength="150" autocomplete="email" pattern="[^@\s]+@[^@\s.]+(\.[^@\s.]+)*\.[A-Za-z]{2,}" title="Escribe el correo completo, con @ y terminación (ej. nombre@correo.com)" required>
                </label>
                <label class="campo">Matrícula
                    <input type="text" name="Matricula" value="<?= h($d["Matricula"]) ?>" maxlength="40" inputmode="numeric" pattern="[0-9]*" data-solo="numeros" autocomplete="off" title="Solo números">
                </label>
                <label class="campo">Contraseña * <small><?= h(AYUDA_CLAVE) ?></small>
                    <input type="password" name="Clave" id="Clave" autocomplete="new-password" minlength="8" pattern="(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}" title="<?= h(AYUDA_CLAVE) ?>" required>
                </label>
                <label class="campo">Repite la contraseña *
                    <input type="password" name="Clave2" data-igual="Clave" autocomplete="new-password" minlength="8" required>
                </label>

                <button class="acceso-btn" type="submit"><?= icono("user-plus") ?> Enviar solicitud</button>
            </form>

            <p class="acceso-alt">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
            <a class="acceso-volver" href="index.php">← Volver al catálogo</a>
        </section>
    </main>
<script>
(function () {
    var m = document.querySelector('[data-solo="numeros"]');
    if (m) { m.addEventListener("input", function () { m.value = m.value.replace(/\D/g, ""); }); }
    var c = document.querySelector("[data-igual]");
    var o = c && c.form.querySelector('[name="' + c.getAttribute("data-igual") + '"]');
    if (c && o) {
        var rev = function () { c.setCustomValidity(c.value !== o.value ? "Las contraseñas no coinciden." : ""); };
        c.addEventListener("input", rev); o.addEventListener("input", rev);
    }
})();
</script>
</body>

</html>
