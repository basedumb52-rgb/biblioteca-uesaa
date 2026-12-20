<?php
/* Panel del lector: calendario de devoluciones, reservas y atrasos. */
const PANEL_ROL = "usuario";
require_once __DIR__ . "/../includes/admin.php";
require_once __DIR__ . "/../includes/calendario.php";
$usr = admin_iniciar();

$hoy   = (string)db_valor("SELECT CURDATE()");
$mes   = calendario_mes($hoy);
$datos = calendario_datos((int)$usr["Id_usuario"]);
$pend  = calendario_pendientes($datos, $hoy);

admin_cabecera($usr, "calendario", "Mi calendario");
admin_titulo("Mi actividad", "Mi calendario", '<a class="btn" href="reservar.php">' . icono("plus") . ' Reservar un libro</a>');

echo calendario_html($datos, $mes, $hoy, "calendario.php");
?>

<section class="panel-adm">
    <h2>Fechas pendientes</h2>
    <?php if (!$pend): ?>
        <p class="tenue">No tienes préstamos ni reservas pendientes.</p>
    <?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Fecha</th><th>Qué pasa</th><th>Libro</th><th>Cuándo</th></tr></thead>
        <tbody>
        <?php foreach ($pend as $p): ?>
            <tr>
                <td class="num"><?= h(fecha_corta($p["fecha"])) ?></td>
                <td><?= $p["tipo"] === "res" ? etq("res", "Recoger reserva") : ($p["tipo"] === "dev" ? etq("ok", "Devolver") : etq("loan", "Vencido")) ?></td>
                <td><?= h($p["titulo"]) ?></td>
                <td><?= h(calendario_texto_dif($p["tipo"], $p["dif"])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</section>

<?php admin_pie();
