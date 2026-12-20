<?php
/* Bitácora: registro de las acciones que se hacen en la página (solo la consulta el administrador).
   Nunca guarda contraseñas ni datos de formularios: solo quién, cuándo, en qué módulo y el mensaje del resultado. */
require_once __DIR__ . "/db.php";

const BITACORA_DDL = "CREATE TABLE IF NOT EXISTS bitacora (
    Id_bitacora    bigint(20) NOT NULL AUTO_INCREMENT,
    Fecha          datetime NOT NULL DEFAULT current_timestamp(),
    Id_usuario     int(11) DEFAULT NULL,
    Usuario_nombre varchar(150) DEFAULT NULL,
    Accion         varchar(40) NOT NULL,
    Tabla          varchar(40) NOT NULL,
    Id_registro    int(11) DEFAULT NULL,
    Detalle        text DEFAULT NULL,
    Ip             varchar(45) DEFAULT NULL,
    PRIMARY KEY (Id_bitacora),
    KEY idx_bitacora_fecha (Fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

/** Los registros que fallaron llevan este inicio en el detalle (la tabla no tiene columna de resultado). */
const BITACORA_FALLO = "Falló: ";

function bitacora_asegurar_tabla(): void
{
    static $hecho = false;
    if (!$hecho) {
        db_ejecutar(BITACORA_DDL);   // no toca la tabla si ya existe
        $hecho = true;
    }
}

/** Anota una acción en la tabla `bitacora`. Nunca interrumpe la página si algo falla. $id_usuario: quién la hizo (si no es el de la sesión). */
function bitacora_registrar(string $modulo, string $accion, string $detalle = "", string $resultado = "Correcto", ?int $id_usuario = null, ?int $id_registro = null): void
{
    try {
        bitacora_asegurar_tabla();
        $u = null;
        if ($id_usuario) {
            $u = db_uno("SELECT Id_usuario, Nombre, Apellidos FROM Usuario WHERE Id_usuario = ?", [$id_usuario]);
        } elseif (function_exists("usuario_actual")) {
            $u = usuario_actual();
        }
        $texto = ($resultado === "Fallido" ? BITACORA_FALLO : "") . $detalle;
        db_ejecutar(
            "INSERT INTO bitacora (Id_usuario, Usuario_nombre, Accion, Tabla, Id_registro, Detalle, Ip) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [
                $u ? (int)$u["Id_usuario"] : null,
                $u ? mb_substr(trim($u["Nombre"] . " " . ($u["Apellidos"] ?? "")), 0, 150) : null,
                mb_substr($accion, 0, 40), mb_substr($modulo, 0, 40),
                $id_registro ?: null,
                $texto !== "" ? mb_substr($texto, 0, 700) : null,
                mb_substr((string)($_SERVER["REMOTE_ADDR"] ?? ""), 0, 45) ?: null,
            ]
        );
    } catch (Throwable $e) {
        // la bitácora nunca debe tumbar la página
    }
}

const BITACORA_MODULOS = [
    "autor" => "Autores", "autores" => "Autores", "categoria" => "Categorías", "categorias" => "Categorías",
    "proveedor" => "Proveedores y donadores", "proveedores" => "Proveedores y donadores",
    "ejemplar" => "Ejemplares", "ejemplares" => "Ejemplares", "ubicacion" => "Ubicaciones", "ubicaciones" => "Ubicaciones",
    "sede" => "Sedes", "sedes" => "Sedes", "libro" => "Libros", "libros" => "Libros",
    "prestamo" => "Préstamos", "prestamos" => "Préstamos", "reserva" => "Reservas", "reservas" => "Reservas", "reservar" => "Reservas",
    "usuario" => "Usuarios", "usuarios" => "Usuarios", "rol" => "Roles", "roles" => "Roles",
    "solicitudes" => "Solicitudes de cuenta", "recuperaciones" => "Contraseñas olvidadas", "perfil" => "Mi perfil",
];
const BITACORA_ACCIONES = [
    "eliminar" => "Eliminar", "devolver" => "Devolución", "renovar" => "Renovación", "cancelar" => "Cancelación",
    "aceptar" => "Aceptar reserva", "rechazar" => "Rechazar", "atender" => "Entrega de reserva", "aprobar" => "Aprobar cuenta",
    "clave" => "Cambio de contraseña", "datos" => "Actualizar datos", "generar" => "Contraseña temporal", "descartar" => "Descartar",
];

/** Datos legibles del formulario (nunca contraseñas ni tokens) para completar el detalle del registro. */
function bitacora_datos_formulario(array $p): string
{
    $partes = [];
    try {
        $nombre = trim(($p["Nombre"] ?? "") . " " . ($p["Apellidos"] ?? ""));
        if ($nombre !== "" && is_string($p["Nombre"] ?? null)) { $partes[] = $nombre; }
        foreach (["Titulo" => "Título", "Codigo_inventario" => "Código", "Correo" => "Correo", "Seccion" => "Sección", "Estante" => "Estante", "Edificio" => "Edificio"] as $campo => $rotulo) {
            if (!empty($p[$campo]) && is_string($p[$campo])) { $partes[] = $rotulo . ": " . mb_substr(trim($p[$campo]), 0, 80); }
        }
        if (!empty($p["Id_rol"]) && ctype_digit((string)$p["Id_rol"])) {
            $r = db_valor("SELECT Nombre FROM Rol WHERE Id_rol = ?", [(int)$p["Id_rol"]]);
            if ($r) { $partes[] = "Rol: " . $r; }
        }
        if (!empty($p["Id_usuario"]) && ctype_digit((string)$p["Id_usuario"])) {
            $r = db_valor("SELECT CONCAT_WS(' ', Nombre, Apellidos) FROM Usuario WHERE Id_usuario = ?", [(int)$p["Id_usuario"]]);
            if ($r) { $partes[] = "Usuario: " . $r; }
        }
        if (!empty($p["Id_ejemplar"]) && ctype_digit((string)$p["Id_ejemplar"])) {
            $r = db_uno("SELECT l.Titulo, ej.Codigo_inventario FROM Ejemplar ej JOIN Libro l ON l.Id_libro = ej.Id_libro WHERE ej.Id_ejemplar = ?", [(int)$p["Id_ejemplar"]]);
            if ($r) { $partes[] = "Libro: " . $r["Titulo"] . ($r["Codigo_inventario"] ? " (" . $r["Codigo_inventario"] . ")" : ""); }
        }
    } catch (Throwable $e) {
    }
    return implode(" · ", $partes);
}

/** Se llama al validar el token de cualquier formulario: al terminar la petición anota qué pasó. */
function bitacora_vigilar_peticion(): void
{
    static $armado = false;
    if ($armado) {
        return;
    }
    $armado = true;
    $antes   = isset($_SESSION["flash"]) ? count($_SESSION["flash"]) : 0;
    $script  = basename((string)($_SERVER["SCRIPT_NAME"] ?? ""), ".php");
    $accion  = (string)($_POST["accion"] ?? "");
    $id      = (int)($_POST["id"] ?? ($_GET["id"] ?? 0));
    $editando = isset($_GET["id"]);
    $datos   = $_POST;
    unset($datos["Password"], $datos["Password2"], $datos["Actual"], $datos["Nueva"], $datos["Confirmar"], $datos["Clave"], $datos["Clave2"], $datos["csrf"]);

    register_shutdown_function(function () use ($antes, $script, $accion, $id, $editando, $datos) {
        $modulo = BITACORA_MODULOS[preg_replace('/_form$/', "", $script)] ?? BITACORA_MODULOS[$script] ?? ucfirst(str_replace("_", " ", $script));
        if ($accion !== "") {
            $verbo = BITACORA_ACCIONES[$accion] ?? ucfirst($accion);
        } elseif (str_ends_with($script, "_form")) {
            $verbo = $editando ? "Edición" : "Alta";
        } else {
            $verbo = $script === "reservar" ? "Solicitud de reserva" : "Acción";
        }
        $nuevos  = array_slice($_SESSION["flash"] ?? [], $antes);
        $extra   = bitacora_datos_formulario($datos);
        $creado  = ($verbo === "Alta" && !$id) ? (int)db_ultimo_id() : 0;

        if (!$nuevos) {
            // Se envió el formulario pero no se guardó (datos con errores): también queda anotado.
            $redirige = false;
            foreach (headers_list() as $h) { if (stripos($h, "Location:") === 0) { $redirige = true; } }
            if (!$redirige) {
                bitacora_registrar($modulo, $verbo, "No se guardó: el formulario tenía datos con errores" . ($extra !== "" ? " · " . $extra : ""), "Fallido", null, $id ?: null);
            }
            return;
        }
        foreach ($nuevos as [$tipo, $texto]) {
            $texto = preg_replace('/\s*Entrégasela ahora:.*$/u', "", (string)$texto);   // nunca guardar la contraseña temporal
            $texto = trim($texto);
            $detalle = $texto . ($extra !== "" && mb_stripos($texto, mb_substr($extra, 0, 20)) === false ? " · " . $extra : "");
            bitacora_registrar($modulo, $verbo, $detalle, $tipo === "ok" ? "Correcto" : "Fallido", null, ($id ?: $creado) ?: null);
        }
    });
}
