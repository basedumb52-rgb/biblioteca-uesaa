<?php
/* Cierra la sesión. Solo acepta POST con token CSRF (botón "Salir"). */
require_once __DIR__ . "/includes/auth.php";

if ($_SERVER["REQUEST_METHOD"] === "POST" && csrf_valido($_POST["csrf"] ?? "")) {
    bitacora_registrar("Sesión", "Cierre de sesión", "");
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $p = session_get_cookie_params();
        setcookie(session_name(), "", [
            "expires"  => time() - 42000,
            "path"     => $p["path"],
            "domain"   => $p["domain"],
            "secure"   => $p["secure"],
            "httponly" => $p["httponly"],
            "samesite" => "Lax",
        ]);
    }
    session_destroy();
    header("Location: login.php?salio=1");
    exit;
}

header("Location: index.php");
exit;
