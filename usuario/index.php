<?php
/* Panel del lector: resumen de mis préstamos y reservas. */
const PANEL_ROL = "usuario";
require_once __DIR__ . "/../includes/admin.php";
require_once __DIR__ . "/../includes/calendario.php";
$usr = admin_iniciar();
$yo  = (int)$usr["Id_usuario"];

$prestamos = db_todos(
    "SELECT p.Id_prestamo, p.Fecha_prestamo, p.Fecha_limite, l.Titulo, ej.Codigo_inventario
     FROM Prestamo p
     JOIN Ejemplar ej ON ej.Id_ejemplar = p.Id_ejemplar
     JOIN Libro l     ON l.Id_libro     = ej.Id_libro
     WHERE p.Id_usuario = ? AND p.Fecha_devolucion IS NULL AND (p.Estado IS NULL OR p.Estado NOT IN ('Devuelto','Cancelado'))
     ORDER BY p.Fecha_limite IS NULL, p.Fecha_limite ASC",
    [$yo]
);
$reservas = db_todos(
    "SELECT r.Id_reserva, r.Fecha_reserva, r.Fecha_limite, l.Titulo, ej.Codigo_inventario
     FROM Reserva r
     JOIN Ejemplar ej ON ej.Id_ejemplar = r.Id_ejemplar
     JOIN Libro l     ON l.Id_libro     = ej.Id_libro
     WHERE r.Id_usuario = ? AND r.Estado IN ('Activa','Pendiente','Vigente') AND (r.Fecha_limite IS NULL OR r.Fecha_limite >= CURRENT_TIMESTAMP)
     ORDER BY r.Fecha_limite ASC",
    [$yo]
);
$vencidos = 0;
foreach ($prestamos as $p) {
    if ($p["Fecha_limite"] && strtotime($p["Fecha_limite"]) < time()) { $vencidos++; }
}

$hoy   = (string)db_valor("SELECT CURDATE()");
$datos = calendario_datos($yo);

admin_cabecera($usr, "resumen", "Resumen");
?>
        <div class="encabezado">
            <div>
                <small>Hola, <?= h($usr["Nombre"]) ?></small>
                <div class="titulo-fila"><h1>Mi biblioteca</h1><?= ayuda_html() ?></div>
            </div>
            <div class="acciones-cab"><a class="btn" href="reservar.php"><?= icono("bookmark") ?> Reservar un libro</a></div>
        </div>

        <?php if ($vencidos): ?>
            <div class="alerta" role="alert">Tienes <?= $vencidos ?> préstamo<?= $vencidos === 1 ? "" : "s" ?> vencido<?= $vencidos === 1 ? "" : "s" ?>. Devuélve<?= $vencidos === 1 ? "lo" : "los" ?> en la biblioteca lo antes posible.</div>
        <?php endif; ?>

        <div class="kpis">
            <div class="kpi k-oro"><i class="kpi-ico"><?= icono("repeat") ?></i><b><?= count($prestamos) ?></b><span>Préstamos en curso</span></div>
            <div class="kpi <?= $vencidos ? "k-rojo" : "k-verde" ?>"><b><?= $vencidos ?></b><span>Vencidos</span></div>
            <div class="kpi k-azul"><i class="kpi-ico"><?= icono("bookmark") ?></i><b><?= count($reservas) ?></b><span>Reservas vigentes</span></div>
        </div>

        <?= calendario_html($datos, calendario_mes($hoy), $hoy, "calendario.php") ?>

        <section class="panel-adm">
            <h2>Libros que tengo prestados</h2>
            <?php if (!$prestamos): ?>
                <p class="tenue">No tienes libros prestados.</p>
            <?php else: ?>
            <div class="tabla"><table>
                <thead><tr><th>Libro</th><th>Prestado</th><th>Devolver antes del</th><th>Estado</th></tr></thead>
                <tbody>
                <?php foreach ($prestamos as $p): $venc = $p["Fecha_limite"] && strtotime($p["Fecha_limite"]) < time(); ?>
                    <tr>
                        <td><?= h($p["Titulo"]) ?><small><?= h($p["Codigo_inventario"] ?: "sin código") ?></small></td>
                        <td class="num"><?= h(fecha_corta($p["Fecha_prestamo"])) ?></td>
                        <td class="num"><?= h(fecha_corta($p["Fecha_limite"])) ?></td>
                        <td><?= $venc ? etq("loan", "Vencido") : etq("res", "En curso") ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <?php endif; ?>
        </section>

        <section class="panel-adm">
            <h2>Mis reservas vigentes</h2>
            <?php if (!$reservas): ?>
                <p class="tenue">No tienes reservas vigentes. <a href="reservar.php">Reserva un libro</a>.</p>
            <?php else: ?>
            <div class="tabla"><table>
                <thead><tr><th>Libro</th><th>Reservado</th><th>Recógelo antes del</th></tr></thead>
                <tbody>
                <?php foreach ($reservas as $r): ?>
                    <tr>
                        <td><?= h($r["Titulo"]) ?><small><?= h($r["Codigo_inventario"] ?: "sin código") ?></small></td>
                        <td class="num"><?= h(fecha_corta($r["Fecha_reserva"])) ?></td>
                        <td class="num"><?= h(fecha_corta($r["Fecha_limite"])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <p class="nota-pie"><a href="reservas.php">Gestionar mis reservas →</a></p>
            <?php endif; ?>
        </section>

<?php admin_pie();
