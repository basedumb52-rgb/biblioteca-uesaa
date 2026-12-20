<?php
/* Panel de bibliotecario: resumen de la circulación del día. */
const PANEL_ROL = "bibliotecario";
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

$res    = resumen_acervo();
$abierto = "Fecha_devolucion IS NULL AND (Estado IS NULL OR Estado NOT IN ('Devuelto','Cancelado'))";

$prestamos_act = (int)db_valor("SELECT COUNT(*) FROM Prestamo WHERE $abierto");
$vencidos_n    = (int)db_valor("SELECT COUNT(*) FROM Prestamo WHERE $abierto AND Fecha_limite < CURRENT_TIMESTAMP");
$reservas_act  = (int)db_valor("SELECT COUNT(*) FROM Reserva WHERE Estado IN ('Activa','Pendiente','Vigente') AND (Fecha_limite IS NULL OR Fecha_limite >= CURRENT_TIMESTAMP)");

$vencidos = db_todos(
    "SELECT p.Id_prestamo, p.Fecha_limite, CONCAT_WS(' ', u.Nombre, u.Apellidos) AS usuario, u.Matricula,
            l.Titulo, ej.Codigo_inventario
     FROM Prestamo p
     JOIN Usuario u   ON u.Id_usuario   = p.Id_usuario
     JOIN Ejemplar ej ON ej.Id_ejemplar = p.Id_ejemplar
     JOIN Libro l     ON l.Id_libro     = ej.Id_libro
     WHERE p.Fecha_devolucion IS NULL AND (p.Estado IS NULL OR p.Estado NOT IN ('Devuelto','Cancelado'))
       AND p.Fecha_limite < CURRENT_TIMESTAMP
     ORDER BY p.Fecha_limite ASC LIMIT 8"
);
$reservas = db_todos(
    "SELECT r.Id_reserva, r.Fecha_reserva, r.Fecha_limite, CONCAT_WS(' ', u.Nombre, u.Apellidos) AS usuario, u.Matricula,
            l.Titulo, ej.Codigo_inventario
     FROM Reserva r
     JOIN Usuario u   ON u.Id_usuario   = r.Id_usuario
     JOIN Ejemplar ej ON ej.Id_ejemplar = r.Id_ejemplar
     JOIN Libro l     ON l.Id_libro     = ej.Id_libro
     WHERE r.Estado IN ('Activa','Pendiente','Vigente') AND (r.Fecha_limite IS NULL OR r.Fecha_limite >= CURRENT_TIMESTAMP)
     ORDER BY r.Fecha_reserva ASC LIMIT 8"
);

admin_cabecera($usr, "resumen", "Resumen");
?>
        <div class="encabezado">
            <div>
                <small>Hola, <?= h($usr["Nombre"]) ?></small>
                <div class="titulo-fila"><h1>Resumen de circulación</h1><?= ayuda_html() ?></div>
            </div>
            <div class="acciones-cab">
                <a class="btn" href="prestamo_form.php"><?= icono("plus") ?> Nuevo préstamo</a>
                <a class="btn sec" href="reservas.php"><?= icono("check") ?> Revisar reservas</a>
            </div>
        </div>

        <div class="kpis">
            <div class="kpi k-verde"><i class="kpi-ico"><?= icono("copy") ?></i><b><?= numero((int)$res["disponibles"]) ?> <em>de <?= numero((int)$res["ejemplares"]) ?></em></b><span>Ejemplares disponibles</span></div>
            <div class="kpi k-oro"><i class="kpi-ico"><?= icono("repeat") ?></i><b><?= numero($prestamos_act) ?></b><span>Préstamos en curso</span></div>
            <div class="kpi <?= $vencidos_n ? "k-rojo" : "k-verde" ?>"><b><?= numero($vencidos_n) ?></b><span>Préstamos vencidos</span></div>
            <div class="kpi k-azul"><i class="kpi-ico"><?= icono("bookmark") ?></i><b><?= numero($reservas_act) ?></b><span>Reservas por atender</span></div>
            <a class="kpi k-oro" href="solicitudes.php" style="text-decoration:none;color:inherit"><i class="kpi-ico"><?= icono("user-plus") ?></i><b><?= numero(solicitudes_pendientes()) ?></b><span>Solicitudes de cuenta por revisar</span></a>
        </div>

        <section class="panel-adm">
            <h2>Préstamos vencidos</h2>
            <?php if (!$vencidos): ?>
                <p class="tenue">No hay préstamos vencidos.</p>
            <?php else: ?>
            <div class="tabla"><table>
                <thead><tr><th>Libro</th><th>Usuario</th><th>Venció</th></tr></thead>
                <tbody>
                <?php foreach ($vencidos as $p): ?>
                    <tr>
                        <td><?= h($p["Titulo"]) ?><small><?= h($p["Codigo_inventario"] ?: "sin código") ?></small></td>
                        <td><?= h($p["usuario"]) ?><?= $p["Matricula"] ? "<small>" . h($p["Matricula"]) . "</small>" : "" ?></td>
                        <td class="num"><?= h(fecha_corta($p["Fecha_limite"])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <p class="nota-pie"><a href="prestamos.php?estado=vencido">Ver y gestionar los vencidos →</a></p>
            <?php endif; ?>
        </section>

        <section class="panel-adm">
            <h2>Reservas por atender</h2>
            <?php if (!$reservas): ?>
                <p class="tenue">No hay reservas vigentes.</p>
            <?php else: ?>
            <div class="tabla"><table>
                <thead><tr><th>Libro</th><th>Usuario</th><th>Reservada</th><th>Vigente hasta</th></tr></thead>
                <tbody>
                <?php foreach ($reservas as $r): ?>
                    <tr>
                        <td><?= h($r["Titulo"]) ?><small><?= h($r["Codigo_inventario"] ?: "sin código") ?></small></td>
                        <td><?= h($r["usuario"]) ?><?= $r["Matricula"] ? "<small>" . h($r["Matricula"]) . "</small>" : "" ?></td>
                        <td class="num"><?= h(fecha_corta($r["Fecha_reserva"])) ?></td>
                        <td class="num"><?= h(fecha_corta($r["Fecha_limite"])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <p class="nota-pie"><a href="reservas.php">Ver y entregar reservas →</a></p>
            <?php endif; ?>
        </section>

<?php admin_pie();
