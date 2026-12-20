<?php
/* =====================================================
   CREA (o actualiza) UN ADMINISTRADOR
   Solo se puede ejecutar desde la terminal, nunca desde el navegador.

   Uso (en la terminal de Laragon, dentro de la carpeta del proyecto):
     php herramientas/crear_admin.php correo@ejemplo.com "Nombre" "Apellidos"

   Te pedirá la contraseña (mínimo 8 caracteres).
   Si el correo ya existe, se le pone rol Administrador y la nueva contraseña.
===================================================== */

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}

require_once __DIR__ . "/../includes/db.php";

$correo    = trim($argv[1] ?? "");
$nombre    = trim($argv[2] ?? "Administrador");
$apellidos = trim($argv[3] ?? "");

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Uso: php herramientas/crear_admin.php correo@ejemplo.com \"Nombre\" \"Apellidos\"\n");
    exit(1);
}

echo "Contraseña para $correo (mínimo 8 caracteres): ";
$clave = rtrim((string)fgets(STDIN), "\r\n");
if (mb_strlen($clave) < 8) {
    fwrite(STDERR, "La contraseña es muy corta.\n");
    exit(1);
}

$id_rol = db_valor("SELECT Id_rol FROM Rol WHERE Nombre = 'Administrador' AND Activo = 1 LIMIT 1");
if (!$id_rol) {
    fwrite(STDERR, "No existe el rol Administrador en la tabla Rol.\n");
    exit(1);
}
$id_sede = db_valor("SELECT Id_sede FROM Sede WHERE Activo = 1 ORDER BY Id_sede LIMIT 1");
if (!$id_sede) {
    fwrite(STDERR, "No hay ninguna sede activa en la tabla Sede.\n");
    exit(1);
}

$hash   = password_hash($clave, PASSWORD_DEFAULT);
$existe = db_valor("SELECT Id_usuario FROM Usuario WHERE Correo = ?", [$correo]);

if ($existe) {
    db_ejecutar(
        "UPDATE Usuario SET Password_hash = ?, Id_rol = ?, Activo = 1 WHERE Id_usuario = ?",
        [$hash, (int)$id_rol, (int)$existe]
    );
    echo "Listo: el usuario $correo ahora es Administrador y tiene la contraseña nueva.\n";
} else {
    db_ejecutar(
        "INSERT INTO Usuario (Nombre, Apellidos, Correo, Password_hash, Activo, Id_rol, Id_sede)
         VALUES (?, ?, ?, ?, 1, ?, ?)",
        [$nombre, $apellidos, $correo, $hash, (int)$id_rol, (int)$id_sede]
    );
    echo "Listo: administrador $correo creado.\n";
}
