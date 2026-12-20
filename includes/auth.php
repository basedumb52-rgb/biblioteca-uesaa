<?php
/* =====================================================
   SESIONES, LOGIN Y ROLES
   - Usuarios y roles: tablas Usuario y Rol.
   - RUTAS_ROL dice a qué pantalla manda cada rol.
===================================================== */

require_once __DIR__ . "/funciones.php";
require_once __DIR__ . "/bitacora.php";

/* Pantalla de inicio de cada rol (ruta desde la raíz del proyecto). */
const RUTAS_ROL = [
    "administrador" => "admin/index.php",
    "bibliotecario" => "bibliotecario/index.php",
    "usuario"       => "usuario/index.php",
];

/* Hash de relleno: se verifica cuando el usuario no existe, para que
   el tiempo de respuesta no revele si la cuenta existe. */
const HASH_FALSO = '$2y$10$sk3NHKMuejKTLRZD/ejxE.CH9jx6Bd1i.qxxf/pD0vXaWdqM3Syzy';

const MAX_FALLOS     = 5;     // intentos fallidos permitidos
const BLOQUEO_SEG    = 300;   // espera tras superarlos (5 min)

/* -----------------------------------------------------
   Sesión
----------------------------------------------------- */

function sesion_iniciar(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }
    session_name("BIBLIOTECA_UESAA");
    session_set_cookie_params([
        "lifetime" => 0,
        "path"     => "/",
        "httponly" => true,
        "samesite" => "Lax",
        "secure"   => !empty($_SERVER["HTTPS"]) || ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https",
    ]);
    session_start();
}

/** "../" por cada carpeta que separa el script actual de la raíz del proyecto. */
function base_url(): string
{
    $raiz = str_replace("\\", "/", (string)realpath(__DIR__ . "/.."));
    $dir  = str_replace("\\", "/", dirname((string)realpath($_SERVER["SCRIPT_FILENAME"] ?? "")));
    $sub  = trim(substr($dir, strlen($raiz)), "/");
    return $sub === "" ? "" : str_repeat("../", substr_count($sub, "/") + 1);
}

/* -----------------------------------------------------
   Roles
----------------------------------------------------- */

/** "Administrador" -> "administrador" (sin acentos ni mayúsculas). */
function rol_clave(?string $nombre): string
{
    $n = mb_strtolower(trim($nombre ?? ""));
    return strtr($n, ["á" => "a", "é" => "e", "í" => "i", "ó" => "o", "ú" => "u", "ü" => "u"]);
}

/** Pantalla de inicio según el rol del usuario (clave "rol" o "Rol"). */
function ruta_por_rol(array $u): string
{
    $clave = rol_clave($u["rol"] ?? "");
    return RUTAS_ROL[$clave] ?? "index.php";
}

/* -----------------------------------------------------
   Usuario en sesión
----------------------------------------------------- */

/** Usuario con sesión iniciada (revalidado contra la BD) o null. */
function usuario_actual(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }

    // Sin cookie de sesión no hay nada que leer (no crea sesión al visitante anónimo)
    session_name("BIBLIOTECA_UESAA");
    if (!isset($_COOKIE[session_name()])) {
        return $cache = null;
    }

    sesion_iniciar();
    $id = (int)($_SESSION["uid"] ?? 0);
    if ($id <= 0) {
        return $cache = null;
    }

    $u = db_uno(
        "SELECT u.Id_usuario, u.Nombre, u.Apellidos, u.Correo, u.Matricula,
                r.Id_rol, r.Nombre AS rol, r.Nivel_acceso
         FROM Usuario u
         JOIN Rol r ON r.Id_rol = u.Id_rol
         WHERE u.Id_usuario = ? AND u.Activo = 1 AND r.Activo = 1",
        [$id]
    );
    if (!$u) {
        unset($_SESSION["uid"]);   // cuenta desactivada o eliminada
    }
    return $cache = $u;
}

/** Nombre corto para mostrar. */
function nombre_usuario(array $u): string
{
    return trim(($u["Nombre"] ?? "") . " " . ($u["Apellidos"] ?? ""));
}

/**
 * Exige sesión y uno de los roles indicados (claves: "administrador", …).
 * Sin sesión -> login. Con otro rol -> 403.
 */
function requiere_rol(string ...$claves): array
{
    $u = usuario_actual();
    if (!$u) {
        header("Location: " . base_url() . "login.php");
        exit;
    }
    if (!in_array(rol_clave($u["rol"]), $claves, true)) {
        http_response_code(403);
        bitacora_registrar("Seguridad", "Acceso denegado", "Intentó abrir " . basename((string)($_SERVER["SCRIPT_NAME"] ?? "")) . " con el rol " . $u["rol"], "Fallido");
        $destino = base_url() . ruta_por_rol($u);
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Acceso denegado</title>'
           . '<link rel="stylesheet" href="' . h(base_url()) . 'assets/estilo.css"></head><body>'
           . '<main class="solo"><div class="vacio"><b>⛔</b><h2>Acceso denegado</h2>'
           . '<p>Tu rol (' . h($u["rol"]) . ') no tiene permiso para ver esta pantalla.</p>'
           . '<a href="' . h($destino) . '">Ir a mi pantalla</a></div></main></body></html>';
        exit;
    }
    return $u;
}

/* -----------------------------------------------------
   CSRF
----------------------------------------------------- */

function csrf_token(): string
{
    sesion_iniciar();
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function csrf_valido($token): bool
{
    sesion_iniciar();
    return is_string($token) && !empty($_SESSION["csrf"]) && hash_equals($_SESSION["csrf"], $token);
}

/* -----------------------------------------------------
   Límite de intentos fallidos (por sesión)
----------------------------------------------------- */

/** true si está bloqueado; $espera = segundos restantes. */
function login_bloqueado(?int &$espera = null): bool
{
    sesion_iniciar();
    $hasta = (int)($_SESSION["bloqueo_hasta"] ?? 0);
    if ($hasta > time()) {
        $espera = $hasta - time();
        return true;
    }
    if ($hasta) {
        unset($_SESSION["bloqueo_hasta"], $_SESSION["fallos"]);
    }
    return false;
}

function login_fallo(): void
{
    sesion_iniciar();
    $_SESSION["fallos"] = (int)($_SESSION["fallos"] ?? 0) + 1;
    if ($_SESSION["fallos"] >= MAX_FALLOS) {
        $_SESSION["bloqueo_hasta"] = time() + BLOQUEO_SEG;
    }
}
