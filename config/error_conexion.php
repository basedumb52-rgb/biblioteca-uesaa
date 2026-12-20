<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sin conexión</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:system-ui,Arial,sans-serif;background:#f4f1ec;color:#222}
.box{max-width:560px;margin:20px;padding:32px;background:#fff;border-radius:14px;box-shadow:0 10px 30px #0001}
h1{margin:0 0 10px;color:#7a102e;font-size:24px}code{background:#f1ebe2;padding:2px 6px;border-radius:5px}
small{display:block;margin-top:16px;color:#888;word-break:break-word}</style></head>
<body><div class="box"><h1>No se pudo conectar a la base de datos</h1>
<p>Verifica que MariaDB esté encendido y que los datos de <code>config/conexion.php</code> sean correctos (servidor, puerto, usuario, contraseña y base <code>biblioteca</code>).</p>
<small>Detalle: <?= htmlspecialchars($error_conexion ?? "desconocido", ENT_QUOTES, "UTF-8") ?></small></div></body></html>
