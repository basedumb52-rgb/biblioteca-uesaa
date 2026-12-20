<?php
/* Administración · Reservas: el personal solo acepta o rechaza las solicitudes de los usuarios y entrega las aceptadas. */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

const RESERVA_ACTIVA = "Estado IN ('Activa','Vigente')";

/* Acciones sobre una reserva */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id     = post_int("id");
    $accion = post_txt("accion");

    try {
        if ($id && $accion === "aceptar") {
            // Solo se aceptan solicitudes pendientes y todavía vigentes.
            $res = db_transaccion(function () use ($id) {
                $r = db_uno("SELECT Id_usuario FROM Reserva WHERE Id_reserva = ? AND Estado = 'Pendiente' AND (Fecha_limite IS NULL OR Fecha_limite >= CURRENT_TIMESTAMP)", [$id]);
                if (!$r) {
                    return "Esa solicitud ya no está pendiente.";
                }
                if ($m = bloqueo_por_retrasos((int)$r["Id_usuario"])) {
                    return $m;
                }
                db_ejecutar("UPDATE Reserva SET Estado = 'Activa', Fecha_limite = DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL '23:59:59' HOUR_SECOND WHERE Id_reserva = ?", [$id]);
                return true;
            });
            $res === true ? flash("ok", "Reserva aceptada: el usuario tiene 3 días para recoger el libro.") : flash("error", $res);
        } elseif ($id && $accion === "rechazar") {
            $n = db_ejecutar("UPDATE Reserva SET Estado = 'Rechazada' WHERE Id_reserva = ? AND Estado = 'Pendiente'", [$id]);
            $n ? flash("ok", "Reserva rechazada.") : flash("error", "Esa solicitud ya no está pendiente.");
        } elseif ($id && $accion === "atender") {
            // La reserva se convierte en préstamo (7 días) y queda como "Atendida".
            $resultado = db_transaccion(function () use ($id) {
                $r = db_uno("SELECT Id_usuario, Id_ejemplar FROM Reserva WHERE Id_reserva = ? AND " . RESERVA_ACTIVA, [$id]);
                if (!$r) {
                    return "Esa reserva ya no está activa.";
                }
                if ($m = bloqueo_por_retrasos((int)$r["Id_usuario"])) {
                    return $m;
                }
                if ($m = bloqueo_por_prestamo_abierto((int)$r["Id_usuario"])) {
                    return $m;
                }
                $prestado = db_valor("SELECT COUNT(*) FROM Prestamo WHERE Id_ejemplar = ? AND " . PRESTAMO_ABIERTO_SQL, [(int)$r["Id_ejemplar"]]);
                if ($prestado) {
                    return "El ejemplar sigue prestado; no se puede entregar todavía.";
                }
                if (!db_valor("SELECT COUNT(*) FROM Ejemplar WHERE Id_ejemplar = ? AND Activo = 1", [(int)$r["Id_ejemplar"]])) {
                    return "El ejemplar está fuera de servicio.";
                }
                db_ejecutar(
                    "INSERT INTO Prestamo (Id_usuario, Id_ejemplar, Fecha_limite, Estado, Observaciones)
                     VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 7 DAY), 'Activo', ?)",
                    [(int)$r["Id_usuario"], (int)$r["Id_ejemplar"], "Originado en la reserva #" . $id]
                );
                db_ejecutar("UPDATE Reserva SET Estado = 'Atendida' WHERE Id_reserva = ?", [$id]);
                return true;
            });
            $resultado === true
                ? flash("ok", "Reserva atendida: se registró el préstamo por 7 días.")
                : flash("error", $resultado);
        }
    } catch (mysqli_sql_exception $e) {
        flash("error", "No se pudo completar la acción: " . $e->getMessage());
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q       = get_txt("q");
$validos = ["pendiente", "activa", "vencida", "atendida", "rechazada", "cancelada", "todas"];
$estado  = in_array(get_txt("estado", 10), $validos, true) ? get_txt("estado", 10) : "pendiente";
$por     = 15;

$est = "CASE WHEN r.Estado IN ('Activa','Pendiente','Vigente')
              THEN (CASE WHEN r.Fecha_limite IS NOT NULL AND r.Fecha_limite < CURRENT_TIMESTAMP THEN 'vencida'
                         WHEN r.Estado = 'Pendiente' THEN 'pendiente' ELSE 'activa' END)
              WHEN r.Estado = 'Atendida' THEN 'atendida'
              WHEN r.Estado = 'Rechazada' THEN 'rechazada'
              ELSE 'cancelada' END";

$desde = " FROM Reserva r
           JOIN Usuario u   ON u.Id_usuario   = r.Id_usuario
           JOIN Ejemplar ej ON ej.Id_ejemplar = r.Id_ejemplar
           JOIN Libro l     ON l.Id_libro     = ej.Id_libro
           WHERE 1 = 1";
$params = [];

foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (CONCAT_WS(' ', u.Nombre, u.Apellidos) LIKE ? ESCAPE '!' OR u.Matricula LIKE ? ESCAPE '!'
                  OR l.Titulo LIKE ? ESCAPE '!' OR ej.Codigo_inventario LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra), like($palabra), like($palabra));
}
if ($estado !== "todas") {
    $desde .= " AND ($est) = ?";
    $params[] = $estado;
}

$total    = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag      = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$reservas = db_todos(
    "SELECT r.Id_reserva, r.Fecha_reserva, r.Fecha_limite,
            CONCAT_WS(' ', u.Nombre, u.Apellidos) AS usuario, u.Matricula,
            l.Titulo, ej.Codigo_inventario, ($est) AS situacion"
    . $desde . " ORDER BY r.Fecha_reserva DESC, r.Id_reserva DESC LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);

$etiquetas = [
    "pendiente" => ["loan", "Por revisar"],
    "activa"    => ["res",  "Aceptada"],
    "vencida"   => ["loan", "Vencida"],
    "atendida"  => ["ok",   "Atendida"],
    "rechazada" => ["loan", "Rechazada"],
    "cancelada" => ["loan", "Cancelada"],
];

admin_cabecera($usr, "reservas", "Reservas");
admin_titulo("Circulación", "Reservas");
?>

<form class="barra" method="get" action="reservas.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Usuario, matrícula, libro o código…" aria-label="Buscar">
    <select name="estado" aria-label="Estado">
        <option value="pendiente"<?= sel($estado, "pendiente") ?>>Por revisar</option>
        <option value="activa"<?= sel($estado, "activa") ?>>Aceptadas</option>
        <option value="vencida"<?= sel($estado, "vencida") ?>>Vencidas</option>
        <option value="atendida"<?= sel($estado, "atendida") ?>>Atendidas</option>
        <option value="rechazada"<?= sel($estado, "rechazada") ?>>Rechazadas</option>
        <option value="cancelada"<?= sel($estado, "cancelada") ?>>Canceladas por el usuario</option>
        <option value="todas"<?= sel($estado, "todas") ?>>Todas</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($q !== "" || $estado !== "pendiente"): ?><a class="limpiar" href="reservas.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> reserva<?= $total === 1 ? "" : "s" ?></p>

<section class="panel-adm">
<?php if (!$reservas): ?>
    <p class="tenue">No hay reservas con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Libro</th><th>Usuario</th><th>Reservada</th><th>Vence</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($reservas as $r):
            [$cl, $tx] = $etiquetas[$r["situacion"]] ?? ["res", $r["situacion"]]; ?>
            <tr>
                <td><?= h($r["Titulo"]) ?><small><?= h($r["Codigo_inventario"] ?: "sin código") ?></small></td>
                <td><?= h($r["usuario"]) ?><?= $r["Matricula"] ? "<small>" . h($r["Matricula"]) . "</small>" : "" ?></td>
                <td class="num"><?= h(fecha_corta($r["Fecha_reserva"])) ?></td>
                <td class="num"><?= h(fecha_corta($r["Fecha_limite"])) ?></td>
                <td><?= etq($cl, $tx) ?></td>
                <td><div class="acciones">
                <?php $botones = $r["situacion"] === "pendiente"
                        ? [["aceptar", "Aceptar", "ok", "¿Aceptar esta reserva? El usuario tendrá 3 días para recoger el libro."],
                           ["rechazar", "Rechazar", "peligro", "¿Rechazar esta solicitud de reserva?"]]
                        : (in_array($r["situacion"], ["activa", "vencida"], true)
                            ? [["atender", "Entregar", "ok", "¿Entregar el libro? Se registrará un préstamo por 7 días."]] : []);
                    foreach ($botones as [$acc, $txt, $clase, $conf]): ?>
                    <form method="post" data-confirmar="<?= h($conf) ?>">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="<?= $acc ?>">
                        <input type="hidden" name="id" value="<?= (int)$r["Id_reserva"] ?>">
                        <button class="btn peq <?= $clase ?>" type="submit"><?= $txt ?></button>
                    </form>
                <?php endforeach; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("reservas.php", $total, $pag, $por) ?>

<?php admin_pie();
