<?php
/* =====================================================
   FUNCIONES DE CONSULTA
   Todas usan sentencias preparadas.
===================================================== */

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/** Conexión a la base (se abre la primera vez que se pide). */
function conexion(): mysqli
{
    static $conexion = null;
    if ($conexion) {
        return $conexion;
    }

    $c = require __DIR__ . "/../config/conexion.php";

    try {
        $conexion = mysqli_init();
        $conexion->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
        $flags = 0;
        if (!empty($c["ssl"])) {   // bases en la nube (TiDB, etc.) exigen conexión cifrada
            $conexion->ssl_set(null, null, is_file("/etc/ssl/certs/ca-certificates.crt") ? "/etc/ssl/certs/ca-certificates.crt" : null, null, null);
            $flags = MYSQLI_CLIENT_SSL;
        }
        $conexion->real_connect($c["servidor"], $c["usuario"], $c["password"], $c["base"], (int)$c["puerto"], null, $flags);
        $conexion->set_charset("utf8mb4");
    } catch (mysqli_sql_exception $e) {
        http_response_code(500);
        if (PHP_SAPI === "cli") {
            fwrite(STDERR, "No se pudo conectar a la base de datos: " . $e->getMessage() . "\n");
            exit(1);
        }
        $error_conexion = getenv("APP_DEBUG") ? $e->getMessage() : "(activa APP_DEBUG=1 para ver el detalle)";
        require __DIR__ . "/../config/error_conexion.php";
        exit;
    }

    return $conexion;
}

function _enlazar(mysqli_stmt $stmt, array $params): void
{
    if (!$params) {
        return;
    }
    $tipos = "";
    foreach ($params as $p) {
        $tipos .= is_int($p) ? "i" : (is_float($p) ? "d" : "s");
    }
    $stmt->bind_param($tipos, ...$params);
}

/** Ejecuta una consulta y devuelve todas las filas como arreglos asociativos. */
function db_todos(string $sql, array $params = []): array
{
    $stmt = conexion()->prepare($sql);
    _enlazar($stmt, $params);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $filas = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    return $filas;
}

/** Devuelve solo la primera fila (o null). */
function db_uno(string $sql, array $params = []): ?array
{
    $filas = db_todos($sql, $params);
    return $filas[0] ?? null;
}

/** Devuelve el primer valor de la primera fila (o null). */
function db_valor(string $sql, array $params = [])
{
    $fila = db_uno($sql, $params);
    return $fila ? reset($fila) : null;
}

/** INSERT / UPDATE / DELETE. Devuelve las filas afectadas. */
function db_ejecutar(string $sql, array $params = []): int
{
    $stmt = conexion()->prepare($sql);
    _enlazar($stmt, $params);
    $stmt->execute();
    $filas = $stmt->affected_rows;
    $stmt->close();

    return $filas;
}

/** Id generado por el último INSERT. */
function db_ultimo_id(): int
{
    return (int)conexion()->insert_id;
}

/** Ejecuta $fn dentro de una transacción (si lanza algo, se revierte todo). */
function db_transaccion(callable $fn)
{
    $c = conexion();
    $c->begin_transaction();
    try {
        $r = $fn();
        $c->commit();
        return $r;
    } catch (Throwable $e) {
        $c->rollback();
        throw $e;
    }
}
