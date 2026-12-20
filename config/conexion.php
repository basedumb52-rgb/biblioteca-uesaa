<?php
/* =====================================================
   CONEXIÓN A LA BASE DE DATOS
   Los datos NO se escriben aquí: se leen de variables de entorno
   (así la contraseña nunca queda guardada en GitHub).
   Variables: DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME, DB_SSL (1 = cifrada)
===================================================== */

return [
    "servidor" => getenv("DB_HOST") ?: "127.0.0.1",
    "puerto"   => (int)(getenv("DB_PORT") ?: 3306),
    "usuario"  => getenv("DB_USER") ?: "root",
    "password" => getenv("DB_PASS") ?: "",
    "base"     => getenv("DB_NAME") ?: "biblioteca",
    "ssl"      => getenv("DB_SSL") === "1",
];
