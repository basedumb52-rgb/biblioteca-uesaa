<?php
/* =====================================================
   SOLICITUDES DE CUENTA
   Quien se registra desde el login queda como solicitud
   "Pendiente"; no existe en Usuario (y por tanto no puede
   entrar) hasta que un administrador o bibliotecario la
   aprueba. Siempre se crea con el rol "Usuario".
===================================================== */

require_once __DIR__ . "/db.php";

const SQL_TABLA_SOLICITUD = "CREATE TABLE IF NOT EXISTS Solicitud_cuenta (
    Id_solicitud   INT AUTO_INCREMENT PRIMARY KEY,
    Nombre         VARCHAR(100) NOT NULL,
    Apellidos      VARCHAR(120) NULL,
    Matricula      VARCHAR(40)  NULL,
    Correo         VARCHAR(150) NOT NULL,
    Password_hash  VARCHAR(255) NOT NULL,
    Estado         VARCHAR(12)  NOT NULL DEFAULT 'Pendiente',
    Motivo         VARCHAR(255) NULL,
    Fecha_solicitud DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Fecha_revision DATETIME     NULL,
    Id_revisor     INT          NULL,
    Id_usuario     INT          NULL,
    INDEX idx_solicitud_estado (Estado),
    INDEX idx_solicitud_correo (Correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

/** Crea la tabla la primera vez que se necesita (no hace falta importar nada). */
function solicitudes_asegurar_tabla(): void
{
    static $listo = false;
    if ($listo) {
        return;
    }
    try {
        db_valor("SELECT 1 FROM Solicitud_cuenta LIMIT 1");
    } catch (Throwable $e) {
        db_ejecutar(SQL_TABLA_SOLICITUD);
    }
    $listo = true;
}

function solicitudes_pendientes(): int
{
    try {
        solicitudes_asegurar_tabla();
        return (int)db_valor("SELECT COUNT(*) FROM Solicitud_cuenta WHERE Estado = 'Pendiente'");
    } catch (Throwable $e) {
        return 0;
    }
}

/** Última solicitud hecha con ese correo o matrícula (para avisar en el login). */
function solicitud_de(string $ident): ?array
{
    try {
        solicitudes_asegurar_tabla();
        return db_uno(
            "SELECT Estado, Motivo, Password_hash FROM Solicitud_cuenta
             WHERE Correo = ? OR Matricula = ? ORDER BY Id_solicitud DESC LIMIT 1",
            [$ident, $ident]
        );
    } catch (Throwable $e) {
        return null;
    }
}


/* -----------------------------------------------------
   RECUPERAR CONTRASEÑA
   La persona pide el restablecimiento; el personal le
   genera una contraseña temporal desde el panel.
----------------------------------------------------- */

const SQL_TABLA_RECUPERACION = "CREATE TABLE IF NOT EXISTS Recuperacion_clave (
    Id_recuperacion INT AUTO_INCREMENT PRIMARY KEY,
    Id_usuario      INT NOT NULL,
    Estado          VARCHAR(12) NOT NULL DEFAULT 'Pendiente',
    Fecha_solicitud DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Fecha_atencion  DATETIME NULL,
    Id_revisor      INT NULL,
    INDEX idx_recup_estado (Estado),
    INDEX idx_recup_usuario (Id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

function recuperaciones_asegurar_tabla(): void
{
    static $listo = false;
    if ($listo) {
        return;
    }
    try {
        db_valor("SELECT 1 FROM Recuperacion_clave LIMIT 1");
    } catch (Throwable $e) {
        db_ejecutar(SQL_TABLA_RECUPERACION);
    }
    $listo = true;
}

function recuperaciones_pendientes(): int
{
    try {
        recuperaciones_asegurar_tabla();
        return (int)db_valor("SELECT COUNT(*) FROM Recuperacion_clave WHERE Estado = 'Pendiente'");
    } catch (Throwable $e) {
        return 0;
    }
}

/** Contraseña temporal legible (sin caracteres que se confunden). */
function clave_temporal(int $largo = 10): string
{
    $abc = "abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789";
    $out = "";
    for ($i = 0; $i < $largo; $i++) {
        $out .= $abc[random_int(0, strlen($abc) - 1)];
    }
    return $out;
}
