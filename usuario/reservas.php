<?php
/* Panel del lector: mis reservas (consulta y cancelación de las propias). */
const PANEL_ROL = "usuario";
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();
$yo  = (int)$usr["Id_usuario"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id = post_int("id");
    if ($id && post_txt("accion") === "cancelar") {
        try {
            $n = db_ejecutar(
                "UPDATE Reserva SET Estado = 'Cancelada' WHERE Id_reserva = ? AND Id_usuario = ? AND Estado IN ('Activa','Pendiente','Vigente')",
                [$id, $yo]
            );
            $n ? flash("ok", "Reserva cancelada.") : flash("error", "Esa reserva no existe o ya no está activa.");
        } catch (mysqli_sql_exception $e) {
            flash("error", "No se pudo cancelar: " . $e->getMessage());
        }
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$estado = in_array(get_txt("estado", 10), ["activa", "todas"], true) ? get_txt("estado", 10) : "activa";
$por    = 15;

$est = "CASE WHEN r.Estado IN ('Activa','Pendiente','Vigente')
              THEN (CASE WHEN r.Fecha_limite IS NOT NULL AND r.Fecha_limite < CURRENT_TIMESTAMP THEN 'vencida'
                         WHEN r.Estado = 'Pendiente' THEN 'pendiente' ELSE 'activa' END)
              WHEN r.Estado = 'Atendida' THEN 'atendida'
              WHEN r.Estado = 'Rechazada' THEN 'rechazada'
              ELSE 'cancelada' END";
$desde  = " FROM Reserva r
            JOIN Ejemplar ej ON ej.Id_ejemplar = r.Id_ejemplar
            JOIN Libro l     ON l.Id_libro     = ej.Id_libro
            WHERE r.Id_usuario = ?";
$params = [$yo];
if ($estado === "activa") { $desde .= " AND ($est) IN ('activa','pendiente')"; }

$total = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$filas = db_todos(
    "SELECT r.Id_reserva, r.Fecha_reserva, r.Fecha_limite, l.Titulo, ej.Codigo_inventario, ($est) AS situacion"
    . $desde . " ORDER BY r.Fecha_reserva DESC, r.Id_reserva DESC LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);
$etiquetas = ["pendiente" => ["loan", "En revisión"], "rechazada" => ["loan", "Rechazada"], "activa" => ["res", "Aceptada"], "vencida" => ["loan", "Vencida"], "atendida" => ["ok", "Entregada"], "cancelada" => ["loan", "Cancelada"]];

admin_cabecera($usr, "reservas", "Mis reservas");
admin_titulo("Mi actividad", "Mis reservas", '<a class="btn" href="reservar.php">' . icono("plus") . ' Reservar un libro</a>');
?>

<form class="barra" method="get" action="reservas.php">
    <select name="estado" aria-label="Estado">
        <option value="activa"<?= sel($estado, "activa") ?>>Solo vigentes</option>
        <option value="todas"<?= sel($estado, "todas") ?>>Todas</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
</form>

<p class="total-cab"><?= numero($total) ?> reserva<?= $total === 1 ? "" : "s" ?></p>

<section class="panel-adm">
<?php if (!$filas): ?>
    <p class="tenue">No hay reservas para mostrar.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Libro</th><th>Reservado</th><th>Recógelo antes del</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($filas as $r): [$cl, $tx] = $etiquetas[$r["situacion"]] ?? ["res", $r["situacion"]]; ?>
            <tr>
                <td><?= h($r["Titulo"]) ?><small><?= h($r["Codigo_inventario"] ?: "sin código") ?></small></td>
                <td class="num"><?= h(fecha_corta($r["Fecha_reserva"])) ?></td>
                <td class="num"><?= h(fecha_corta($r["Fecha_limite"])) ?></td>
                <td><?= etq($cl, $tx) ?></td>
                <td><div class="acciones">
                <?php if (in_array($r["situacion"], ["activa", "pendiente"], true)): ?>
                    <form method="post" data-confirmar="¿Cancelar esta reserva?">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="cancelar">
                        <input type="hidden" name="id" value="<?= (int)$r["Id_reserva"] ?>">
                        <button class="btn peq peligro" type="submit"><?= icono("x") ?> Cancelar</button>
                    </form>
                <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("reservas.php", $total, $pag, $por) ?>

<?php admin_pie();
