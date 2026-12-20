<?php
/* Administración · Usuario (alta y edición, rol y contraseña). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

$id      = get_int("id");
$usuario = null;
if ($id) {
    $usuario = db_uno("SELECT * FROM Usuario WHERE Id_usuario = ?", [$id]);
    if (!$usuario) {
        flash("error", "Ese usuario no existe.");
        redirigir("usuarios.php");
    }
}
$soy_yo = $id && $id === (int)$usr["Id_usuario"];

/* El bibliotecario solo gestiona lectores: no abre cuentas de personal ni cambia roles. */
if (!es_admin() && $id && !es_lector($id)) {
    flash("error", "Solo puedes editar cuentas de lectores.");
    redirigir("usuarios.php");
}
$rol_lector = es_admin() ? 0 : (int)db_valor("SELECT Id_rol FROM Rol WHERE LOWER(Nombre) = 'usuario' AND Activo = 1 ORDER BY Id_rol LIMIT 1");

$d = ["Nombre" => "", "Apellidos" => "", "Matricula" => "", "Correo" => "", "Id_rol" => "", "Id_sede" => "", "Activo" => 1];
if ($usuario) {
    foreach ($d as $k => $_) {
        $d[$k] = $usuario[$k] ?? "";
    }
} else {
    // Por defecto: rol "Usuario" y la primera sede
    $d["Id_rol"]  = db_valor("SELECT Id_rol FROM Rol WHERE Nombre = 'Usuario' AND Activo = 1 LIMIT 1") ?: "";
    $d["Id_sede"] = db_valor("SELECT Id_sede FROM Sede WHERE Activo = 1 ORDER BY Id_sede LIMIT 1") ?: "";
}
$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $d["Nombre"]    = post_txt("Nombre", 100);
    $d["Apellidos"] = post_txt("Apellidos", 150);
    $d["Matricula"] = post_txt("Matricula", 30);
    $d["Correo"]    = post_txt("Correo", 150);
    $d["Id_rol"]    = post_int("Id_rol") ?: "";
    $d["Id_sede"]   = post_int("Id_sede") ?: "";
    $d["Activo"]    = isset($_POST["Activo"]) ? 1 : 0;
    $clave          = (string)($_POST["Password"] ?? "");
    $clave2         = (string)($_POST["Password2"] ?? "");

    if (!es_admin()) {
        $d["Id_rol"] = $rol_lector ?: "";   // siempre rol "Usuario"
    }
    // Para no quedarte fuera: tu propia cuenta conserva rol y estado
    if ($soy_yo) {
        $d["Id_rol"] = (int)$usuario["Id_rol"];
        $d["Activo"] = 1;
    }

    if ($d["Nombre"] === "") {
        $errores[] = "El nombre es obligatorio.";
    }
    if ($d["Correo"] === "" && $d["Matricula"] === "") {
        $errores[] = "Escribe al menos el correo o la matrícula (con ellos inicia sesión).";
    }
    if ($d["Correo"] !== "" && !correo_valido($d["Correo"])) {
        $errores[] = "El correo debe estar completo, con @ y terminación después del punto (ej. nombre@correo.com).";
    }
    if ($d["Matricula"] !== "" && !ctype_digit($d["Matricula"])) {
        $errores[] = "La matrícula solo puede llevar números.";
    }
    if (!$d["Id_rol"] || !db_valor("SELECT COUNT(*) FROM Rol WHERE Id_rol = ?", [$d["Id_rol"]])) {
        $errores[] = "Elige un rol.";
    }
    if (!$d["Id_sede"] || !db_valor("SELECT COUNT(*) FROM Sede WHERE Id_sede = ?", [$d["Id_sede"]])) {
        $errores[] = "Elige una sede.";
    }
    if (!$id && $clave === "") {
        $errores[] = "Escribe una contraseña para el nuevo usuario.";
    }
    if ($clave !== "" && ($m = clave_error($clave))) {
        $errores[] = $m;
    } elseif ($clave !== "" && $clave !== $clave2) {
        $errores[] = "Las contraseñas no coinciden. Escríbela igual en los dos campos.";
    }
    if ($d["Correo"] !== "" && db_valor("SELECT COUNT(*) FROM Usuario WHERE Correo = ? AND Id_usuario <> ?", [$d["Correo"], $id])) {
        $errores[] = "Ya existe otro usuario con ese correo.";
    }
    if ($d["Matricula"] !== "" && db_valor("SELECT COUNT(*) FROM Usuario WHERE Matricula = ? AND Id_usuario <> ?", [$d["Matricula"], $id])) {
        $errores[] = "Ya existe otro usuario con esa matrícula.";
    }

    if (!$errores) {
        $nul = fn($v) => $v === "" ? null : $v;
        try {
            if ($id) {
                $sql = "UPDATE Usuario SET Nombre = ?, Apellidos = ?, Matricula = ?, Correo = ?, Id_rol = ?, Id_sede = ?, Activo = ?";
                $par = [$d["Nombre"], $nul($d["Apellidos"]), $nul($d["Matricula"]), $nul($d["Correo"]), (int)$d["Id_rol"], (int)$d["Id_sede"], (int)$d["Activo"]];
                if ($clave !== "") {
                    $sql .= ", Password_hash = ?";
                    $par[] = password_hash($clave, PASSWORD_DEFAULT);
                }
                db_ejecutar($sql . " WHERE Id_usuario = ?", array_merge($par, [$id]));
            } else {
                db_ejecutar(
                    "INSERT INTO Usuario (Nombre, Apellidos, Matricula, Correo, Password_hash, Activo, Id_rol, Id_sede)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    [$d["Nombre"], $nul($d["Apellidos"]), $nul($d["Matricula"]), $nul($d["Correo"]),
                     password_hash($clave, PASSWORD_DEFAULT), (int)$d["Activo"], (int)$d["Id_rol"], (int)$d["Id_sede"]]
                );
            }
            flash("ok", $id ? "Usuario actualizado." : "Usuario creado.");
            redirigir("usuarios.php");
        } catch (mysqli_sql_exception $e) {
            $errores[] = "No se pudo guardar: " . $e->getMessage();
        }
    }
}

$roles = es_admin()
    ? db_todos("SELECT Id_rol, Nombre, Descripcion FROM Rol WHERE Activo = 1 OR Id_rol = ? ORDER BY Nivel_acceso DESC", [(int)$d["Id_rol"]])
    : [];
$sedes = db_todos("SELECT Id_sede, Nombre FROM Sede WHERE Activo = 1 OR Id_sede = ? ORDER BY Nombre", [(int)$d["Id_sede"]]);

admin_cabecera($usr, "usuarios", $id ? "Editar usuario" : "Nuevo usuario");
admin_titulo($id ? "Usuario #" . $id : (es_admin() ? "Accesos" : "Lectores"), $id ? "Editar usuario" : (es_admin() ? "Nuevo usuario" : "Nuevo lector"), '<a class="btn sec" href="usuarios.php">' . icono("arrow-left") . ' Volver a ' . (es_admin() ? "usuarios" : "lectores") . '</a>');
?>

<?php if ($errores): ?>
    <ul class="lista-err"><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
<?php if ($soy_yo): ?>
    <div class="nota">Es tu cuenta: puedes cambiar tus datos y tu contraseña, pero no tu rol ni desactivarla.</div>
<?php endif; ?>

<form class="form-adm" method="post" action="<?= $id ? "usuario_form.php?id=" . $id : "usuario_form.php" ?>" autocomplete="off"<?= $id ? ' data-actualizar="1"' : "" ?>>
    <?= campo_csrf() ?>

    <h2>Datos personales</h2>
    <label class="campo">Nombre *
        <input type="text" name="Nombre" value="<?= h($d["Nombre"]) ?>" maxlength="100" required autofocus>
        <small>Nombre(s) de la persona.</small>
    </label>
    <label class="campo">Apellidos
        <input type="text" name="Apellidos" value="<?= h($d["Apellidos"]) ?>" maxlength="150">
        <small>Ambos apellidos, si los tiene.</small>
    </label>
    <label class="campo">Correo
        <input type="email" name="Correo" value="<?= h($d["Correo"]) ?>" maxlength="150" autocomplete="off" pattern="[^@\s]+@[^@\s.]+(\.[^@\s.]+)*\.[A-Za-z]{2,}" title="Escribe el correo completo, con @ y terminación (ej. nombre@correo.com)">
        <small>Con este correo inicia sesión. Debe llevar @ y terminación con punto. Ej.: nombre@correo.com</small>
    </label>
    <label class="campo">Matrícula
        <input type="text" name="Matricula" value="<?= h($d["Matricula"]) ?>" maxlength="30" inputmode="numeric" pattern="[0-9]*" data-solo="numeros" autocomplete="off" title="Solo números">
        <small>Opcional. Solo números. También sirve para iniciar sesión.</small>
    </label>

    <h2>Acceso</h2>
    <?php if (es_admin()): ?>
    <label class="campo">Rol *
        <select name="Id_rol" required<?= $soy_yo ? " disabled" : "" ?>>
            <?php foreach ($roles as $r): ?>
                <option value="<?= (int)$r["Id_rol"] ?>"<?= sel($d["Id_rol"], $r["Id_rol"]) ?>><?= h($r["Nombre"]) ?><?= $r["Descripcion"] ? " — " . h($r["Descripcion"]) : "" ?></option>
            <?php endforeach; ?>
        </select>
        <small>Define qué panel y opciones verá la persona.</small>
    </label>
    <?php else: ?>
    <div class="campo">Rol<b>Usuario (lector)</b></div>
    <?php endif; ?>
    <label class="campo">Sede *
        <select name="Id_sede" required>
            <?php foreach ($sedes as $s): ?>
                <option value="<?= (int)$s["Id_sede"] ?>"<?= sel($d["Id_sede"], $s["Id_sede"]) ?>><?= h($s["Nombre"]) ?></option>
            <?php endforeach; ?>
        </select>
        <small>Sede a la que pertenece.</small>
    </label>
    <label class="campo"><?= $id ? "Nueva contraseña" : "Contraseña *" ?>
        <input type="password" name="Password" id="Password" minlength="8" pattern="(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}" title="<?= h(AYUDA_CLAVE) ?>" autocomplete="new-password"<?= $id ? "" : " required" ?>>
        <small><?= $id ? "Déjala vacía para conservar la actual. " : "" ?><?= h(AYUDA_CLAVE) ?></small>
    </label>
    <label class="campo"><?= $id ? "Confirmar nueva contraseña" : "Confirmar contraseña *" ?>
        <input type="password" name="Password2" data-igual="Password" autocomplete="new-password"<?= $id ? "" : " required" ?>>
        <small>Escríbela otra vez igual para confirmarla.</small>
    </label>
    <?php if (!$soy_yo): ?>
        <label class="check ancho"><input type="checkbox" name="Activo" value="1"<?= $d["Activo"] ? " checked" : "" ?>> Cuenta activa (puede iniciar sesión)</label>
    <?php endif; ?>

    <div class="form-pie">
        <button class="btn" type="submit"><?= $id ? "Guardar cambios" : "Crear usuario" ?></button>
        <a class="btn sec" href="usuarios.php"><?= icono("x") ?> Cancelar</a>
    </div>
</form>

<?php admin_pie();
