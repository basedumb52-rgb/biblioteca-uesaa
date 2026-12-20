<?php
/* Panel del lector: reservar un libro disponible. */
const PANEL_ROL = "usuario";
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();
$yo  = (int)$usr["Id_usuario"];

const MAX_RESERVAS = 3;   // reservas vigentes por lector
const DIAS_RESERVA = 3;   // días para recoger el libro

const RESERVA_VIGENTE = "Estado IN ('Activa','Pendiente','Vigente') AND (Fecha_limite IS NULL OR Fecha_limite >= CURRENT_TIMESTAMP)";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $libro = post_int("libro");
    try {
        $msg = db_transaccion(function () use ($yo, $libro) {
            if (!$libro) {
                return "Elige un libro.";
            }
            if (devoluciones_tardias($yo) >= MAX_TARDIAS) {
                $c = ciclo_actual();
                return "Acumulaste " . MAX_TARDIAS . " devoluciones tardías en el ciclo " . $c["nombre"] . ". Podrás reservar de nuevo a partir del " . $c["vuelve"] . ".";
            }
            if ((int)db_valor("SELECT COUNT(*) FROM Reserva WHERE Id_usuario = ? AND " . RESERVA_VIGENTE, [$yo]) >= MAX_RESERVAS) {
                return "Ya tienes " . MAX_RESERVAS . " reservas vigentes. Cancela alguna o recoge un libro para reservar otro.";
            }
            if ((int)db_valor(
                "SELECT COUNT(*) FROM Prestamo WHERE Id_usuario = ? AND Fecha_devolucion IS NULL
                 AND (Estado IS NULL OR Estado NOT IN ('Devuelto','Cancelado')) AND Fecha_limite < CURRENT_TIMESTAMP", [$yo]) > 0) {
                return "Tienes préstamos vencidos. Devuélvelos antes de reservar otro libro.";
            }
            if ((int)db_valor(
                "SELECT COUNT(*) FROM Reserva r JOIN Ejemplar e ON e.Id_ejemplar = r.Id_ejemplar
                 WHERE r.Id_usuario = ? AND e.Id_libro = ? AND r.Estado IN ('Activa','Pendiente','Vigente')
                 AND (r.Fecha_limite IS NULL OR r.Fecha_limite >= CURRENT_TIMESTAMP)", [$yo, $libro]) > 0) {
                return "Ya tienes una reserva vigente de ese libro.";
            }
            $ej = db_valor(
                "SELECT ej.Id_ejemplar FROM Ejemplar ej JOIN Libro l ON l.Id_libro = ej.Id_libro
                 WHERE ej.Id_libro = ? AND l.Activo = 1 AND " . SQL_EJEMPLAR_LIBRE . " ORDER BY ej.Id_ejemplar LIMIT 1", [$libro]);
            if (!$ej) {
                return "Ese libro ya no tiene ejemplares disponibles.";
            }
            db_ejecutar(
                "INSERT INTO Reserva (Id_usuario, Id_ejemplar, Fecha_limite, Estado, Observaciones)
                 VALUES (?, ?, DATE_ADD(CURDATE(), INTERVAL " . DIAS_RESERVA . " DAY) + INTERVAL '23:59:59' HOUR_SECOND, 'Pendiente', 'Solicitada por el lector')",
                [$yo, (int)$ej]
            );
            return null;
        });
        if ($msg === null) {
            flash("ok", "¡Solicitud enviada! El personal de la biblioteca la revisará y la aceptará o rechazará. Consulta el estado en «Mis reservas».");
            redirigir("reservas.php");
        }
        flash("error", $msg);
    } catch (mysqli_sql_exception $e) {
        flash("error", "No se pudo reservar: " . $e->getMessage());
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q   = get_txt("q");
$por = 12;
$desde  = " FROM Libro l
            JOIN Ejemplar ej ON ej.Id_libro = l.Id_libro
            LEFT JOIN Autor a ON a.Id_autor = l.Id_autor
            WHERE l.Activo = 1 AND " . SQL_EJEMPLAR_LIBRE;
$params = [];
foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (l.Titulo LIKE ? ESCAPE '!' OR CONCAT_WS(' ', a.Nombre, a.Apellido) LIKE ? ESCAPE '!' OR l.ISBN LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra), like($palabra));
}
$total = (int)db_valor("SELECT COUNT(DISTINCT l.Id_libro)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$libros = db_todos(
    "SELECT l.Id_libro, l.Titulo, CONCAT_WS(' ', a.Nombre, a.Apellido) AS autor, COUNT(ej.Id_ejemplar) AS libres"
    . $desde . " GROUP BY l.Id_libro, l.Titulo, a.Nombre, a.Apellido ORDER BY l.Titulo LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);
$vigentes = (int)db_valor("SELECT COUNT(*) FROM Reserva WHERE Id_usuario = ? AND " . RESERVA_VIGENTE, [$yo]);

admin_cabecera($usr, "reservar", "Reservar un libro");
admin_titulo("Biblioteca", "Reservar un libro", '<a class="btn sec" href="reservas.php">' . icono("bookmark") . ' Mis reservas</a>');
?>

<div class="nota">Puedes tener hasta <?= MAX_RESERVAS ?> reservas vigentes (ahora: <?= $vigentes ?>). Tras reservar, tienes <?= DIAS_RESERVA ?> días para recoger el libro en la biblioteca.</div>

<form class="barra" method="get" action="reservar.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Título, autor o ISBN…" aria-label="Buscar">
    <button class="btn sec" type="submit"><?= icono("search") ?> Buscar</button>
    <?php if ($q !== ""): ?><a class="limpiar" href="reservar.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> libro<?= $total === 1 ? "" : "s" ?> con ejemplares disponibles</p>

<section class="panel-adm">
<?php if (!$libros): ?>
    <p class="tenue">No hay libros disponibles con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Libro</th><th>Autor</th><th class="der">Disponibles</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($libros as $l): ?>
            <tr>
                <td><b><?= h($l["Titulo"]) ?></b></td>
                <td><?= h($l["autor"] ?: "—") ?></td>
                <td class="der"><?= (int)$l["libres"] ?></td>
                <td><div class="acciones">
                    <form method="post" data-confirmar="<?= h("¿Reservar «" . $l["Titulo"] . "»?") ?>">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="libro" value="<?= (int)$l["Id_libro"] ?>">
                        <button class="btn peq ok" type="submit"><?= icono("bookmark") ?> Reservar</button>
                    </form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("reservar.php", $total, $pag, $por) ?>

<?php admin_pie();
