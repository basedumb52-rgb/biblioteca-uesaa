<?php
/* Panel del lector: mis préstamos (solo consulta). */
const PANEL_ROL = "usuario";
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();
$yo  = (int)$usr["Id_usuario"];

$estado = in_array(get_txt("estado", 10), ["abiertos", "devueltos", "todos"], true) ? get_txt("estado", 10) : "abiertos";
$por    = 15;

$est = "CASE WHEN p.Estado = 'Cancelado' THEN 'cancelado'
              WHEN p.Fecha_devolucion IS NOT NULL OR p.Estado = 'Devuelto' THEN 'devuelto'
              WHEN p.Fecha_limite IS NOT NULL AND p.Fecha_limite < CURRENT_TIMESTAMP THEN 'vencido'
              ELSE 'curso' END";
$desde  = " FROM Prestamo p
            JOIN Ejemplar ej ON ej.Id_ejemplar = p.Id_ejemplar
            JOIN Libro l     ON l.Id_libro     = ej.Id_libro
            WHERE p.Id_usuario = ?";
$params = [$yo];
if ($estado === "abiertos")  { $desde .= " AND ($est) IN ('curso','vencido')"; }
if ($estado === "devueltos") { $desde .= " AND ($est) = 'devuelto'"; }

$total = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$filas = db_todos(
    "SELECT p.Fecha_prestamo, p.Fecha_limite, p.Fecha_devolucion, l.Titulo, ej.Codigo_inventario, ($est) AS situacion"
    . $desde . " ORDER BY p.Fecha_prestamo DESC, p.Id_prestamo DESC LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);
$etiquetas = ["curso" => ["res", "En curso"], "vencido" => ["loan", "Vencido"], "devuelto" => ["ok", "Devuelto"], "cancelado" => ["loan", "Cancelado"]];

admin_cabecera($usr, "prestamos", "Mis préstamos");
admin_titulo("Mi actividad", "Mis préstamos");
?>

<form class="barra" method="get" action="prestamos.php">
    <select name="estado" aria-label="Estado">
        <option value="abiertos"<?= sel($estado, "abiertos") ?>>Pendientes de devolver</option>
        <option value="devueltos"<?= sel($estado, "devueltos") ?>>Devueltos</option>
        <option value="todos"<?= sel($estado, "todos") ?>>Todos</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
</form>

<p class="total-cab"><?= numero($total) ?> préstamo<?= $total === 1 ? "" : "s" ?></p>

<section class="panel-adm">
<?php if (!$filas): ?>
    <p class="tenue">No hay préstamos para mostrar.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Libro</th><th>Prestado</th><th>Límite</th><th>Devuelto</th><th>Estado</th></tr></thead>
        <tbody>
        <?php foreach ($filas as $p): [$cl, $tx] = $etiquetas[$p["situacion"]] ?? ["res", $p["situacion"]]; ?>
            <tr>
                <td><?= h($p["Titulo"]) ?><small><?= h($p["Codigo_inventario"] ?: "sin código") ?></small></td>
                <td class="num"><?= h(fecha_corta($p["Fecha_prestamo"])) ?></td>
                <td class="num"><?= h(fecha_corta($p["Fecha_limite"])) ?></td>
                <td class="num"><?= h(fecha_corta($p["Fecha_devolucion"])) ?></td>
                <td><?= etq($cl, $tx) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("prestamos.php", $total, $pag, $por) ?>

<?php admin_pie();
