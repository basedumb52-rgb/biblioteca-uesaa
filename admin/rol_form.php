<?php
/* Administración · Rol (alta y edición). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

$id  = get_int("id");
$rol = null;
if ($id) {
    $rol = db_uno("SELECT * FROM Rol WHERE Id_rol = ?", [$id]);
    if (!$rol) {
        flash("error", "Ese rol no existe.");
        redirigir("roles.php");
    }
}
$base = $rol && es_rol_base($rol["Nombre"]);

$d = ["Nombre" => "", "Descripcion" => "", "Nivel_acceso" => "", "Activo" => 1];
if ($rol) {
    foreach ($d as $k => $_) {
        $d[$k] = $rol[$k] ?? "";
    }
}
$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $d["Nombre"]       = $base ? $rol["Nombre"] : post_txt("Nombre", 50);   // los roles del sistema conservan su nombre
    $d["Descripcion"]  = post_txt("Descripcion", 1000);
    $d["Nivel_acceso"] = post_txt("Nivel_acceso", 3);
    $d["Activo"]       = $base ? 1 : (isset($_POST["Activo"]) ? 1 : 0);

    if ($d["Nombre"] === "") {
        $errores[] = "El nombre es obligatorio.";
    } elseif (db_valor("SELECT COUNT(*) FROM Rol WHERE Nombre = ? AND Id_rol <> ?", [$d["Nombre"], $id])) {
        $errores[] = "Ya existe otro rol con ese nombre.";
    } elseif (!$base && es_rol_base($d["Nombre"])) {
        $errores[] = "Ese nombre está reservado para un rol del sistema.";
    }
    if ($d["Nivel_acceso"] !== "" && !ctype_digit($d["Nivel_acceso"])) {
        $errores[] = "El nivel de acceso debe ser un número entero (0 o más).";
    }

    if (!$errores) {
        $nul = fn($v) => $v === "" ? null : $v;
        try {
            if ($id) {
                db_ejecutar(
                    "UPDATE Rol SET Nombre = ?, Descripcion = ?, Nivel_acceso = ?, Activo = ? WHERE Id_rol = ?",
                    [$d["Nombre"], $nul($d["Descripcion"]), $nul($d["Nivel_acceso"]), (int)$d["Activo"], $id]
                );
            } else {
                db_ejecutar(
                    "INSERT INTO Rol (Nombre, Descripcion, Nivel_acceso, Activo) VALUES (?, ?, ?, ?)",
                    [$d["Nombre"], $nul($d["Descripcion"]), $nul($d["Nivel_acceso"]), (int)$d["Activo"]]
                );
            }
            flash("ok", $id ? "Rol actualizado." : "Rol creado.");
            redirigir("roles.php");
        } catch (mysqli_sql_exception $e) {
            $errores[] = "No se pudo guardar: " . $e->getMessage();
        }
    }
}

admin_cabecera($usr, "roles", $id ? "Editar rol" : "Nuevo rol");
admin_titulo($id ? "Rol #" . $id : "Accesos", $id ? "Editar rol" : "Nuevo rol", '<a class="btn sec" href="roles.php">' . icono("arrow-left") . ' Volver a roles</a>');
?>

<?php if ($errores): ?>
    <ul class="lista-err"><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
<?php if ($base): ?>
    <div class="nota">Es un rol del sistema: el inicio de sesión lo usa para decidir a qué pantalla manda a cada persona. Puedes cambiar su descripción, pero no su nombre ni desactivarlo.</div>
<?php elseif (!$id): ?>
    <div class="nota">Un rol nuevo se puede asignar a usuarios, pero por ahora el sistema solo tiene pantallas propias para Administrador, Bibliotecario y Usuario.</div>
<?php endif; ?>

<form class="form-adm" method="post" action="<?= $id ? "rol_form.php?id=" . $id : "rol_form.php" ?>" autocomplete="off"<?= $id ? ' data-actualizar="1"' : "" ?>>
    <?= campo_csrf() ?>

    <h2>Datos del rol</h2>
    <label class="campo">Nombre *
        <input type="text" name="Nombre" value="<?= h($d["Nombre"]) ?>" maxlength="50" required<?= $base ? " readonly" : " autofocus" ?>>
        <small>Nombre corto del rol. Ej.: Auxiliar.</small>
    </label>
    <label class="campo">Nivel de acceso
        <input type="number" name="Nivel_acceso" value="<?= h($d["Nivel_acceso"]) ?>" min="0" max="99">
        <small>Mayor número = más permisos (Administrador 3, Bibliotecario 2, Usuario 1).</small>
    </label>
    <label class="campo ancho">Descripción
        <textarea name="Descripcion" maxlength="1000" style="min-height:90px"><?= h($d["Descripcion"]) ?></textarea>
        <small>Para qué sirve este rol. Opcional.</small>
    </label>
    <?php if (!$base): ?>
        <label class="check ancho"><input type="checkbox" name="Activo" value="1"<?= $d["Activo"] ? " checked" : "" ?>> Rol activo (se puede asignar)</label>
    <?php endif; ?>

    <div class="form-pie">
        <button class="btn" type="submit"><?= $id ? "Guardar cambios" : "Crear rol" ?></button>
        <a class="btn sec" href="roles.php"><?= icono("x") ?> Cancelar</a>
    </div>
</form>

<?php admin_pie();
