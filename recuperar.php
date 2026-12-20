<?php
/* Olvidé mi contraseña: deja una petición para que el personal genere una contraseña temporal. */
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/solicitudes.php";

$usr = usuario_actual();
if ($usr) {
    header("Location: " . ruta_por_rol($usr));
    exit;
}

$error = "";
$enviado = false;
$ident = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    sesion_iniciar();
    $ident = mb_substr(trim((string)($_POST["ident"] ?? "")), 0, 150);
    $peticiones = array_filter($_SESSION["recup_t"] ?? [], fn($t) => $t > time() - 3600);

    if (!csrf_valido($_POST["csrf"] ?? "")) {
        $error = "La página expiró. Vuelve a intentarlo.";
    } elseif (trim((string)($_POST["sitio_web"] ?? "")) !== "") {
        $enviado = true;                       /* robot: se finge éxito */
    } elseif ($ident === "") {
        $error = "Escribe tu correo o tu matrícula.";
    } elseif (count($peticiones) >= 5) {
        $error = "Hiciste demasiadas peticiones. Inténtalo de nuevo en una hora.";
    } else {
        recuperaciones_asegurar_tabla();
        $peticiones[] = time();
        $_SESSION["recup_t"] = $peticiones;
        $u = db_uno("SELECT Id_usuario FROM Usuario WHERE (Correo = ? OR Matricula = ?) AND Activo = 1 LIMIT 1", [$ident, $ident]);
        if ($u && !(int)db_valor("SELECT COUNT(*) FROM Recuperacion_clave WHERE Id_usuario = ? AND Estado = 'Pendiente'", [(int)$u["Id_usuario"]])) {
            db_ejecutar("INSERT INTO Recuperacion_clave (Id_usuario) VALUES (?)", [(int)$u["Id_usuario"]]);
            bitacora_registrar("Contraseñas olvidadas", "Petición enviada", "Pidió restablecer su contraseña", "Correcto", (int)$u["Id_usuario"]);
        } elseif (!$u) {
            bitacora_registrar("Contraseñas olvidadas", "Petición sin cuenta", "Pidió restablecer una contraseña con «" . mb_substr($ident, 0, 80) . "», que no corresponde a ninguna cuenta activa", "Fallido");
        }
        /* Mismo mensaje exista o no la cuenta, para no revelar quién está registrado. */
        $enviado = true;
    }
}

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña · Biblioteca UESAA</title>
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

            <h1>Recuperar contraseña</h1>

            <?php if ($enviado): ?>
                <div class="alerta ok" role="status">Si la cuenta existe, el personal de la biblioteca recibió tu petición.</div>
                <p class="acceso-sub">Te darán una contraseña temporal (acércate a la biblioteca o contáctalos). Con ella inicia sesión y cámbiala desde <b>Mi perfil</b>.</p>
                <a class="acceso-btn" href="login.php" style="text-decoration:none"><?= icono("log-in") ?> Ir a iniciar sesión</a>
            <?php else: ?>
                <p class="acceso-sub">Escribe tu correo o matrícula. El personal generará una contraseña temporal para ti.</p>

                <?php if ($error): ?><div class="alerta" role="alert"><?= h($error) ?></div><?php endif; ?>

                <form method="post" action="recuperar.php" novalidate>
                    <input type="hidden" name="csrf" value="<?= h($token) ?>">
                    <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></div>
                    <label class="campo">Correo o matrícula
                        <input type="text" name="ident" value="<?= h($ident) ?>" autocomplete="username" autofocus required>
                    </label>
                    <button class="acceso-btn" type="submit"><?= icono("key") ?> Pedir contraseña temporal</button>
                </form>
                <p class="acceso-alt"><a href="login.php">← Volver a iniciar sesión</a></p>
            <?php endif; ?>
        </section>
    </main>
</body>

</html>
