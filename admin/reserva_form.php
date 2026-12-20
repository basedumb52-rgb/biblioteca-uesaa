<?php
/* Las reservas las crean los usuarios desde su panel; el personal solo las acepta o rechaza. */
require_once __DIR__ . "/../includes/admin.php";
admin_iniciar();
flash("error", "Las reservas las crean los usuarios. Aquí solo se aceptan o rechazan.");
redirigir("reservas.php");
