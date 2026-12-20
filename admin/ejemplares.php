<?php
/* Administración · Ejemplares (listado, búsqueda, activar/desactivar). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

/* Activar / desactivar */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id = post_int("id");
    if ($id && post_txt("accion") === "eliminar" && permitido_admin("Eliminar ejemplares")) {
        eliminar_protegido("ejemplar", $id);
    } elseif ($id && post_txt("accion") === "alternar" && permitido_admin("Sacar ejemplares de servicio")) {
        accion_segura(
            fn() => db_ejecutar("UPDATE Ejemplar SET Activo = 1 - Activo WHERE Id_ejemplar = ?", [$id]),
            "Ejemplar actualizado."
        );
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q      = get_txt("q");
$libro  = get_int("libro");
$estado = in_array(get_txt("estado", 12), ["disponible", "prestado", "reservado", "inactivo"], true) ? get_txt("estado", 12) : "";
$por    = 20;

$disp = "CASE WHEN ej.Activo = 0 THEN 'inactivo'
              WHEN ej.Id_ejemplar IN (" . SQL_PRESTADOS . ") THEN 'prestado'
              WHEN ej.Id_ejemplar IN (" . SQL_RESERVADOS . ") THEN 'reservado'
              ELSE 'disponible' END";

$desde = " FROM Ejemplar ej
           JOIN Libro l     ON l.Id_libro = ej.Id_libro
           JOIN Ubicacion u ON u.Id_ubicacion = ej.Id_ubicacion
           JOIN Sede s      ON s.Id_sede = u.Id_sede
           WHERE 1 = 1";
$params = [];

foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (ej.Codigo_inventario LIKE ? ESCAPE '!' OR l.Titulo LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra));
}
if ($libro) {
    $desde .= " AND ej.Id_libro = ?";
    $params[] = $libro;
}
if ($estado !== "") {
    $desde .= " AND ($disp) = ?";
    $params[] = $estado;
}

$total = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag   = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$filas = db_todos(
    "SELECT ej.Id_ejemplar, ej.Codigo_inventario, ej.Estado AS condicion, ej.Activo, ej.Id_libro,
            l.Titulo, u.Seccion, u.Estante, s.Nombre AS sede, ($disp) AS disponibilidad"
    . $desde . " ORDER BY l.Titulo, ej.Codigo_inventario, ej.Id_ejemplar LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);

$titulo_libro = $libro ? db_valor("SELECT Titulo FROM Libro WHERE Id_libro = ?", [$libro]) : null;

$etiquetas = [
    "disponible" => ["ok",   "Disponible"],
    "prestado"   => ["loan", "Prestado"],
    "reservado"  => ["res",  "Reservado"],
    "inactivo"   => ["loan", "Fuera de servicio"],
];

admin_cabecera($usr, "ejemplares", "Ejemplares");
admin_titulo(
    $titulo_libro ? "Libro: " . $titulo_libro : "Inventario",
    "Ejemplares",
    es_admin() ? '<a class="btn" href="ejemplar_form.php' . ($libro ? "?libro=" . $libro : "") . '">' . icono("plus") . ' Nuevo ejemplar</a>' : ""
);
?>

<form class="barra" method="get" action="ejemplares.php">
    <?php if ($libro): ?><input type="hidden" name="libro" value="<?= $libro ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Código de inventario o título…" aria-label="Buscar">
    <select name="estado" aria-label="Disponibilidad">
        <option value="">Toda disponibilidad</option>
        <?php foreach ($etiquetas as $k => [$_, $t]): ?>
            <option value="<?= $k ?>"<?= sel($estado, $k) ?>><?= h($t) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($q !== "" || $estado || $libro): ?><a class="limpiar" href="ejemplares.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> ejemplar<?= $total === 1 ? "" : "es" ?></p>

<section class="panel-adm">
<?php if (!$filas): ?>
    <p class="tenue">No hay ejemplares con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Código</th><th>Libro</th><th>Ubicación</th><th>Condición</th><th>Disponibilidad</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($filas as $e): [$cl, $tx] = $etiquetas[$e["disponibilidad"]] ?? ["res", $e["disponibilidad"]]; ?>
            <tr class="<?= $e["Activo"] ? "" : "apagado" ?>">
                <td class="num"><b><?= h($e["Codigo_inventario"] ?: "Sin código") ?></b></td>
                <td><?php if (es_admin()): ?><a href="libro_form.php?id=<?= (int)$e["Id_libro"] ?>"><?= h($e["Titulo"]) ?></a><?php else: ?><?= h($e["Titulo"]) ?><?php endif; ?></td>
                <td>Sección <?= h($e["Seccion"]) ?> · Estante <?= h($e["Estante"]) ?><small><?= h($e["sede"]) ?></small></td>
                <td><?= h($e["condicion"] ?: "—") ?></td>
                <td><?= etq($cl, $tx) ?></td>
                <td><div class="acciones">
                <?php if (es_admin()): ?>
                    <a class="btn sec peq" href="ejemplar_form.php?id=<?= (int)$e["Id_ejemplar"] ?>"><?= icono("pencil") ?> Editar</a>
                    <form method="post" data-confirmar="<?= $e["Activo"] ? "¿Sacar este ejemplar de servicio?" : "¿Volver a poner este ejemplar en servicio?" ?>">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="alternar">
                        <input type="hidden" name="id" value="<?= (int)$e["Id_ejemplar"] ?>">
                        <button class="btn peq <?= $e["Activo"] ? "peligro" : "ok" ?>" type="submit"><?= icono($e["Activo"] ? "power" : "check") ?> <?= $e["Activo"] ? "Desactivar" : "Activar" ?></button>
                    </form>
                    <?= boton_eliminar("ejemplar", (int)$e["Id_ejemplar"], (string)($e["Codigo_inventario"] ?: "")) ?>
                <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("ejemplares.php", $total, $pag, $por) ?>

<?php admin_pie();
