<?php
/* Administración · Bitácora: quién hizo qué y cuándo en la página (solo lectura). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();
bitacora_asegurar_tabla();

$q      = get_txt("q");
$modulo = get_txt("modulo", 80);
$res    = in_array(get_txt("resultado", 10), ["Correcto", "Fallido"], true) ? get_txt("resultado", 10) : "";
$desde_f = fecha_ok(get_txt("desde", 10)) ? get_txt("desde", 10) : "";
$hasta_f = fecha_ok(get_txt("hasta", 10)) ? get_txt("hasta", 10) : "";
$por    = 25;

$fallo  = "(b.Detalle LIKE '" . BITACORA_FALLO . "%')";
$desde  = " FROM bitacora b LEFT JOIN Usuario u ON u.Id_usuario = b.Id_usuario LEFT JOIN Rol r ON r.Id_rol = u.Id_rol WHERE 1 = 1";
$params = [];
foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (b.Usuario_nombre LIKE ? ESCAPE '!' OR b.Accion LIKE ? ESCAPE '!' OR b.Tabla LIKE ? ESCAPE '!' OR b.Detalle LIKE ? ESCAPE '!' OR b.Ip LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra), like($palabra), like($palabra), like($palabra));
}
if ($modulo !== "") { $desde .= " AND b.Tabla = ?"; $params[] = $modulo; }
if ($res === "Fallido")  { $desde .= " AND $fallo"; }
if ($res === "Correcto") { $desde .= " AND (b.Detalle IS NULL OR NOT $fallo)"; }
if ($desde_f !== "") { $desde .= " AND b.Fecha >= ?"; $params[] = $desde_f . " 00:00:00"; }
if ($hasta_f !== "") { $desde .= " AND b.Fecha < DATE_ADD(?, INTERVAL 1 DAY)"; $params[] = $hasta_f; }

$total = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$filas = db_todos(
    "SELECT b.Id_bitacora, b.Fecha, b.Usuario_nombre, r.Nombre AS rol, b.Tabla, b.Accion, b.Id_registro, b.Detalle, b.Ip" . $desde
    . " ORDER BY b.Fecha DESC, b.Id_bitacora DESC LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);
$modulos = array_column(db_todos("SELECT DISTINCT Tabla FROM bitacora ORDER BY Tabla"), "Tabla");

admin_cabecera($usr, "bitacora", "Bitácora");
admin_titulo("Sistema", "Bitácora");
?>

<p class="tenue" style="margin:-4px 0 14px">Registro de las acciones hechas en la página: altas, cambios, eliminaciones, préstamos, reservas y accesos. Es solo de consulta y no guarda contraseñas.</p>

<form class="barra" method="get" action="bitacora.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Usuario, acción, detalle o IP…" aria-label="Buscar">
    <select name="modulo" aria-label="Módulo">
        <option value="">Todos los módulos</option>
        <?php foreach ($modulos as $m): ?><option value="<?= h($m) ?>"<?= sel($modulo, $m) ?>><?= h($m) ?></option><?php endforeach; ?>
    </select>
    <select name="resultado" aria-label="Resultado">
        <option value="">Todos los resultados</option>
        <option value="Correcto"<?= sel($res, "Correcto") ?>>Correctos</option>
        <option value="Fallido"<?= sel($res, "Fallido") ?>>Fallidos</option>
    </select>
    <label class="mini">Desde <input type="date" name="desde" value="<?= h($desde_f) ?>"></label>
    <label class="mini">Hasta <input type="date" name="hasta" value="<?= h($hasta_f) ?>"></label>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($q !== "" || $modulo !== "" || $res !== "" || $desde_f !== "" || $hasta_f !== ""): ?><a class="limpiar" href="bitacora.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> registro<?= $total === 1 ? "" : "s" ?></p>

<section class="panel-adm">
<?php if (!$filas): ?>
    <p class="tenue">Todavía no hay registros con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Fecha y hora</th><th>Usuario</th><th>Módulo</th><th>Acción</th><th>Detalle</th><th>Resultado</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($filas as $f):
            $fallido = str_starts_with((string)$f["Detalle"], BITACORA_FALLO);
            $texto   = $fallido ? substr((string)$f["Detalle"], strlen(BITACORA_FALLO)) : (string)$f["Detalle"]; ?>
            <tr>
                <td class="num"><?= h(date("d-m-Y H:i:s", strtotime($f["Fecha"]))) ?></td>
                <td><?= $f["Usuario_nombre"] ? h($f["Usuario_nombre"]) . ($f["rol"] ? "<small>" . h($f["rol"]) . "</small>" : "") : '<span class="tenue">Visitante</span>' ?></td>
                <td><?= h($f["Tabla"]) ?></td>
                <td><?= h($f["Accion"]) ?></td>
                <td><?= h($texto) ?><?= $f["Id_registro"] ? "<small>n.º " . (int)$f["Id_registro"] . "</small>" : "" ?></td>
                <td><?= etq($fallido ? "loan" : "ok", $fallido ? "Fallido" : "Correcto") ?></td>
                <td class="num"><?= h($f["Ip"] ?? "") ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("bitacora.php", $total, $pag, $por) ?>

<?php admin_pie();
