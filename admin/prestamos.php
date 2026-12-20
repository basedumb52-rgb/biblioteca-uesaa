<?php
/* Administración · Préstamos (listado, devolución, renovación, cancelación). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

/* Acciones sobre un préstamo */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();
    $id     = post_int("id");
    $accion = post_txt("accion");

    $sentencias = [
        "devolver" => ["UPDATE Prestamo SET Fecha_devolucion = NOW(), Estado = 'Devuelto' WHERE Id_prestamo = ? AND " . PRESTAMO_ABIERTO_SQL, "Devolución registrada."],
        "cancelar" => ["UPDATE Prestamo SET Estado = 'Cancelado' WHERE Id_prestamo = ? AND " . PRESTAMO_ABIERTO_SQL, "Préstamo cancelado."],
        "renovar"  => ["UPDATE Prestamo SET Fecha_limite = DATE_ADD(GREATEST(COALESCE(Fecha_limite, NOW()), NOW()), INTERVAL 7 DAY) WHERE Id_prestamo = ? AND " . PRESTAMO_ABIERTO_SQL, "Préstamo renovado 7 días."],
    ];

    if ($accion === "cancelar" && !permitido_admin("Cancelar préstamos")) {
        $id = 0;
    }
    if ($id && isset($sentencias[$accion])) {
        [$sql, $ok] = $sentencias[$accion];
        try {
            if (db_ejecutar($sql, [$id]) > 0) {
                flash("ok", $ok);
            } else {
                flash("error", "Ese préstamo ya no está abierto.");
            }
        } catch (mysqli_sql_exception $e) {
            flash("error", "No se pudo completar la acción: " . $e->getMessage());
        }
    }
    redirigir($_SERVER["REQUEST_URI"]);
}

$q      = get_txt("q");
$validos = ["abiertos", "curso", "vencido", "devuelto", "tarde", "cancelado", "todos"];
$estado = in_array(get_txt("estado", 10), $validos, true) ? get_txt("estado", 10) : "todos";
$por    = 15;

$est = "CASE WHEN p.Estado = 'Cancelado' THEN 'cancelado'
              WHEN (p.Fecha_devolucion IS NOT NULL OR p.Estado = 'Devuelto') AND p.Fecha_limite IS NOT NULL AND p.Fecha_devolucion > p.Fecha_limite THEN 'tarde'
              WHEN p.Fecha_devolucion IS NOT NULL OR p.Estado = 'Devuelto' THEN 'devuelto'
              WHEN p.Fecha_limite IS NOT NULL AND p.Fecha_limite < CURRENT_TIMESTAMP THEN 'vencido'
              ELSE 'curso' END";

$desde = " FROM Prestamo p
           JOIN Usuario u   ON u.Id_usuario   = p.Id_usuario
           JOIN Ejemplar ej ON ej.Id_ejemplar = p.Id_ejemplar
           JOIN Libro l     ON l.Id_libro     = ej.Id_libro
           WHERE 1 = 1";
$params = [];

foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $palabra) {
    $desde .= " AND (CONCAT_WS(' ', u.Nombre, u.Apellidos) LIKE ? ESCAPE '!' OR u.Matricula LIKE ? ESCAPE '!'
                  OR l.Titulo LIKE ? ESCAPE '!' OR ej.Codigo_inventario LIKE ? ESCAPE '!')";
    array_push($params, like($palabra), like($palabra), like($palabra), like($palabra));
}
if ($estado === "abiertos") {
    $desde .= " AND ($est) IN ('curso','vencido')";
} elseif ($estado !== "todos") {
    $desde .= $estado === "devuelto" ? " AND ($est) IN ('devuelto','tarde')" : " AND ($est) = ?";
    if ($estado !== "devuelto") { $params[] = $estado; }
}

$total     = (int)db_valor("SELECT COUNT(*)" . $desde, $params);
$pag       = min(get_int("pag", 1), max(1, (int)ceil($total / $por)));
$prestamos = db_todos(
    "SELECT p.Id_prestamo, p.Fecha_prestamo, p.Fecha_limite, p.Fecha_devolucion,
            CONCAT_WS(' ', u.Nombre, u.Apellidos) AS usuario, u.Matricula,
            l.Titulo, ej.Codigo_inventario, ($est) AS situacion"
    . $desde . " ORDER BY p.Fecha_prestamo DESC, p.Id_prestamo DESC LIMIT ? OFFSET ?",
    array_merge($params, [$por, ($pag - 1) * $por])
);

$etiquetas = [
    "curso"     => ["res",  "En curso"],
    "vencido"   => ["loan", "Vencido"],
    "devuelto"  => ["ok",   "Devuelto a tiempo"],
    "tarde"     => ["loan", "Devuelto tarde"],
    "cancelado" => ["loan", "Cancelado"],
];

admin_cabecera($usr, "prestamos", "Préstamos");
admin_titulo("Circulación", "Préstamos", '<a class="btn" href="prestamo_form.php">' . icono("plus") . ' Nuevo préstamo</a>');
?>

<form class="barra" method="get" action="prestamos.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Usuario, matrícula, libro o código…" aria-label="Buscar">
    <select name="estado" aria-label="Estado">
        <option value="todos"<?= sel($estado, "todos") ?>>Todos (incluye devueltos)</option>
        <option value="abiertos"<?= sel($estado, "abiertos") ?>>Pendientes de devolución</option>
        <option value="vencido"<?= sel($estado, "vencido") ?>>Solo vencidos</option>
        <option value="curso"<?= sel($estado, "curso") ?>>Solo en curso</option>
        <option value="devuelto"<?= sel($estado, "devuelto") ?>>Devueltos (a tiempo o tarde)</option>
        <option value="tarde"<?= sel($estado, "tarde") ?>>Devueltos tarde</option>
        <option value="cancelado"<?= sel($estado, "cancelado") ?>>Cancelados</option>
    </select>
    <button class="btn sec" type="submit"><?= icono("filter") ?> Filtrar</button>
    <?php if ($q !== "" || $estado !== "todos"): ?><a class="limpiar" href="prestamos.php">Limpiar</a><?php endif; ?>
</form>

<p class="total-cab"><?= numero($total) ?> préstamo<?= $total === 1 ? "" : "s" ?></p>

<section class="panel-adm">
<?php if (!$prestamos): ?>
    <p class="tenue">No hay préstamos con esos criterios.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr><th>Libro</th><th>Usuario</th><th>Préstamo</th><th>Límite</th><th>Devolución</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($prestamos as $p):
            [$cl, $tx] = $etiquetas[$p["situacion"]] ?? ["res", $p["situacion"]];
            $abierto = in_array($p["situacion"], ["curso", "vencido"], true); ?>
            <tr>
                <td><?= h($p["Titulo"]) ?><small><?= h($p["Codigo_inventario"] ?: "sin código") ?></small></td>
                <td><?= h($p["usuario"]) ?><?= $p["Matricula"] ? "<small>" . h($p["Matricula"]) . "</small>" : "" ?></td>
                <td class="num"><?= h(fecha_corta($p["Fecha_prestamo"])) ?></td>
                <td class="num"><?= h(fecha_corta($p["Fecha_limite"])) ?></td>
                <td class="num"><?= h(fecha_corta($p["Fecha_devolucion"])) ?></td>
                <td><?= etq($cl, $tx) ?></td>
                <td><div class="acciones">
                <?php if ($abierto):
                    foreach ([
                        ["devolver", "Devolver", "ok",       "¿Registrar la devolución de este libro?"],
                        ["renovar",  "Renovar",  "sec",      "¿Renovar el préstamo 7 días más?"],
                        ["cancelar", "Cancelar", "peligro",  "¿Cancelar este préstamo?"],
                    ] as [$acc, $txt, $clase, $conf]):
                    if ($acc === "cancelar" && !es_admin()) { continue; } ?>
                    <form method="post" data-confirmar="<?= h($conf) ?>">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="<?= $acc ?>">
                        <input type="hidden" name="id" value="<?= (int)$p["Id_prestamo"] ?>">
                        <button class="btn peq <?= $clase ?>" type="submit"><?= icono(["devolver" => "undo", "renovar" => "refresh", "cancelar" => "x"][$acc] ?? "check") ?> <?= $txt ?></button>
                    </form>
                <?php endforeach; endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>

<?= paginacion_html("prestamos.php", $total, $pag, $por) ?>

<?php admin_pie();
