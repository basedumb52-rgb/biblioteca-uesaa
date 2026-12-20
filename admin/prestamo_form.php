<?php
/* Administración · Nuevo préstamo. */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

$hoy     = (string)db_valor("SELECT CURDATE()");
$default = (string)db_valor("SELECT DATE_ADD(CURDATE(), INTERVAL 7 DAY)");

$d = [
    "Id_usuario" => get_int("usuario") ?: "", "Id_ejemplar" => get_int("ejemplar") ?: "",
    "Fecha_limite" => $default, "Observaciones" => "",
];
$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $d["Id_usuario"]    = post_int("Id_usuario") ?: "";
    $d["Id_ejemplar"]   = post_int("Id_ejemplar") ?: "";
    $d["Fecha_limite"]  = post_txt("Fecha_limite", 10);
    $d["Observaciones"] = post_txt("Observaciones", 1000);

    if (!$d["Id_usuario"] || !db_valor("SELECT COUNT(*) FROM Usuario WHERE Id_usuario = ? AND Activo = 1", [$d["Id_usuario"]])) {
        $errores[] = "Elige un usuario activo.";
    }
    if ($d["Id_usuario"] && !$errores) {
        if (!es_lector((int)$d["Id_usuario"])) {
            $errores[] = "Los préstamos solo se registran a usuarios (rol Usuario).";
        } elseif ($m = bloqueo_por_retrasos((int)$d["Id_usuario"])) {
            $errores[] = $m;
        } elseif ($m = bloqueo_por_prestamo_abierto((int)$d["Id_usuario"])) {
            $errores[] = $m;
        }
    }
    if (!$d["Id_ejemplar"]) {
        $errores[] = "Elige el ejemplar que se presta.";
    }
    if (!fecha_ok($d["Fecha_limite"])) {
        $errores[] = "La fecha límite no es válida.";
    } elseif ($d["Fecha_limite"] < $hoy) {
        $errores[] = "La fecha límite no puede ser anterior a hoy.";
    }

    if (!$errores) {
        try {
            $creado = db_transaccion(function () use ($d) {
                if (!ejemplar_libre((int)$d["Id_ejemplar"])) {
                    return false;   // lo prestaron, reservaron o sacaron de servicio mientras tanto
                }
                db_ejecutar(
                    "INSERT INTO Prestamo (Id_usuario, Id_ejemplar, Fecha_limite, Estado, Observaciones)
                     VALUES (?, ?, ?, 'Activo', ?)",
                    [(int)$d["Id_usuario"], (int)$d["Id_ejemplar"], $d["Fecha_limite"] . " 23:59:59", $d["Observaciones"] === "" ? null : $d["Observaciones"]]
                );
                return true;
            });
            if ($creado) {
                flash("ok", "Préstamo registrado.");
                redirigir("prestamos.php");
            }
            $errores[] = "Ese ejemplar ya no está disponible (está prestado, reservado o fuera de servicio).";
        } catch (mysqli_sql_exception $e) {
            $errores[] = "No se pudo guardar: " . $e->getMessage();
        }
    }
}

$usuarios   = usuarios_activos(true);
$ejemplares = ejemplares_libres();

admin_cabecera($usr, "prestamos", "Nuevo préstamo");
admin_titulo("Circulación", "Nuevo préstamo", '<a class="btn sec" href="prestamos.php">' . icono("arrow-left") . ' Volver a préstamos</a>');
?>

<?php if ($errores): ?>
    <ul class="lista-err"><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="form-adm" method="post" action="prestamo_form.php" autocomplete="off">
    <?= campo_csrf() ?>

    <h2>¿Quién se lo lleva?</h2>
    <div class="campo ancho">
        <label for="Id_usuario" style="display:contents">Usuario *</label>
        <input class="filtro-lista" type="search" data-filtrar="Id_usuario" placeholder="Filtra por nombre, matrícula o correo…" aria-label="Filtrar usuarios">
        <select name="Id_usuario" id="Id_usuario" required>
            <option value="">— Elige un usuario —</option>
            <?php foreach ($usuarios as $u): ?>
                <option value="<?= (int)$u["Id_usuario"] ?>"<?= sel($d["Id_usuario"], $u["Id_usuario"]) ?>><?= h(etiqueta_usuario($u)) ?></option>
            <?php endforeach; ?>
        </select>
        <small>Solo aparecen usuarios (rol Usuario). Puede tener varios préstamos a la vez, pero no si tiene uno vencido sin devolver; tampoco con 3 devoluciones tardías en el ciclo enero–junio / julio–diciembre, no podrá recibir otro.</small>
    </div>

    <h2>¿Qué ejemplar?</h2>
    <div class="campo ancho">
        <label for="Id_ejemplar" style="display:contents">Ejemplar disponible *</label>
        <input class="filtro-lista" type="search" data-filtrar="Id_ejemplar" placeholder="Filtra por título o código de inventario…" aria-label="Filtrar ejemplares">
        <select name="Id_ejemplar" id="Id_ejemplar" required>
            <option value="">— Elige un ejemplar —</option>
            <?php foreach ($ejemplares as $e): ?>
                <option value="<?= (int)$e["Id_ejemplar"] ?>"<?= sel($d["Id_ejemplar"], $e["Id_ejemplar"]) ?>><?= h(etiqueta_ejemplar($e)) ?></option>
            <?php endforeach; ?>
        </select>
        <small>Solo aparecen los ejemplares en servicio, sin préstamo ni reserva vigente.</small>
    </div>

    <h2>Condiciones</h2>
    <label class="campo">Fecha límite de devolución *
        <input type="date" name="Fecha_limite" value="<?= h($d["Fecha_limite"]) ?>" min="<?= h($hoy) ?>" required>
        <small>Último día para devolver el libro (no puede ser anterior a hoy). Escríbela como DD-MM-AAAA (ej. 25-12-2026) o elige en el calendario.</small>
    </label>
    <label class="campo ancho">Observaciones
        <textarea name="Observaciones" maxlength="1000" style="min-height:80px"><?= h($d["Observaciones"]) ?></textarea>
        <small>Notas internas. Opcional.</small>
    </label>

    <div class="form-pie">
        <button class="btn" type="submit"><?= icono("check") ?> Registrar préstamo</button>
        <a class="btn sec" href="prestamos.php"><?= icono("x") ?> Cancelar</a>
    </div>
</form>

<?php admin_pie();
