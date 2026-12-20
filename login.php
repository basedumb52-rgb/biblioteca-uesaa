<?php
/* Inicio de sesión. Entra con correo o matrícula y manda a cada rol a su pantalla. */
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/solicitudes.php";

$usr = usuario_actual();
if ($usr) {
    header("Location: " . ruta_por_rol($usr));
    exit;
}

$error = "";
$ident = "";
$aviso = isset($_GET["salio"]) ? "Cerraste sesión correctamente." : "";
if (isset($_GET["solicitud"])) {
    $aviso = "Solicitud enviada. Podrás iniciar sesión cuando un administrador o bibliotecario la apruebe.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    sesion_iniciar();
    $ident = mb_substr(trim((string)($_POST["ident"] ?? "")), 0, 150);
    $clave = (string)($_POST["clave"] ?? "");

    if (!csrf_valido($_POST["csrf"] ?? "")) {
        $error = "La página expiró. Vuelve a intentarlo.";
    } elseif (login_bloqueado($espera)) {
        $error = "Demasiados intentos. Espera " . ceil($espera / 60) . " min e inténtalo de nuevo.";
        bitacora_registrar("Sesión", "Inicio bloqueado", "Demasiados intentos fallidos desde esta conexión", "Fallido");
    } elseif ($ident === "" || $clave === "") {
        $error = "Escribe tu correo o matrícula y tu contraseña.";
    } else {
        $u = db_uno(
            "SELECT u.Id_usuario, u.Password_hash, r.Nombre AS rol
             FROM Usuario u
             JOIN Rol r ON r.Id_rol = u.Id_rol
             WHERE (u.Correo = ? OR u.Matricula = ?) AND u.Activo = 1 AND r.Activo = 1
             LIMIT 1",
            [$ident, $ident]
        );

        $hash = $u["Password_hash"] ?? "";
        $coincide = password_verify($clave, $hash ?: HASH_FALSO);

        if ($u && $hash && $coincide) {
            session_regenerate_id(true);
            unset($_SESSION["fallos"], $_SESSION["bloqueo_hasta"]);
            $_SESSION["uid"] = (int)$u["Id_usuario"];
            bitacora_registrar("Sesión", "Inicio de sesión", "Entró como " . $u["rol"], "Correcto", (int)$u["Id_usuario"]);
            header("Location: " . ruta_por_rol($u));
            exit;
        }

        /* ¿Tiene una solicitud de cuenta aún sin aprobar? (solo se dice si la contraseña es la suya) */
        $sol = solicitud_de($ident);
        if ($sol && password_verify($clave, $sol["Password_hash"])) {
            if ($sol["Estado"] === "Pendiente") {
                $error = "Tu solicitud de cuenta sigue pendiente de aprobación. Intenta de nuevo cuando el personal la revise.";
            } elseif ($sol["Estado"] === "Rechazada") {
                $error = "Tu solicitud de cuenta fue rechazada." . ($sol["Motivo"] ? " Motivo: " . rtrim($sol["Motivo"], ". ") . "." : "") . " Puedes enviar una nueva.";
            }
        }
        if (!$error) {
            login_fallo();
            bitacora_registrar("Sesión", "Inicio de sesión fallido", "Intento con «" . mb_substr($ident, 0, 80) . "»", "Fallido");
            $error = "Correo, matrícula o contraseña incorrectos.";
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
    <title>Iniciar sesión · Biblioteca UESAA</title>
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

            <h1>Iniciar sesión</h1>
            <p class="acceso-sub">Ingresa con tu correo o matrícula.</p>

            <?php if ($error): ?><div class="alerta" role="alert"><?= h($error) ?></div><?php endif; ?>
            <?php if ($aviso && !$error): ?><div class="alerta ok" role="status"><?= h($aviso) ?></div><?php endif; ?>

            <form method="post" action="login.php" autocomplete="on" novalidate>
                <input type="hidden" name="csrf" value="<?= h($token) ?>">

                <label class="campo">Correo o matrícula
                    <input type="text" name="ident" value="<?= h($ident) ?>" autocomplete="username" autofocus required>
                </label>

                <label class="campo">Contraseña
                    <span class="campo-clave">
                        <input type="password" name="clave" id="clave" autocomplete="current-password" required>
                        <button type="button" id="verClave" aria-label="Mostrar contraseña">Mostrar</button>
                    </span>
                </label>

                <p class="acceso-olvido"><a href="recuperar.php">¿Olvidaste tu contraseña?</a></p>

                <button class="acceso-btn" type="submit"><?= icono("log-in") ?> Entrar</button>
            </form>

            <p class="acceso-alt">¿Aún no tienes cuenta? <a href="registro.php">Crear cuenta</a></p>
            <a class="acceso-volver" href="index.php">← Volver al catálogo</a>
        </section>
    </main>

    <script>
        (function() {
            var b = document.getElementById("verClave"),
                c = document.getElementById("clave");
            if (!b || !c) return;
            b.addEventListener("click", function() {
                var ver = c.type === "password";
                c.type = ver ? "text" : "password";
                b.textContent = ver ? "Ocultar" : "Mostrar";
                b.setAttribute("aria-label", ver ? "Ocultar contraseña" : "Mostrar contraseña");
            });
        })();
    </script>
</body>

</html>