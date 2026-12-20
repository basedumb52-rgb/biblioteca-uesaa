<?php
/* Panel del administrador: resumen general del sistema. */
require_once __DIR__ . "/../includes/admin.php";

$usr = admin_iniciar();

$res = resumen_acervo();

$activos = "Fecha_devolucion IS NULL AND (Estado IS NULL OR Estado NOT IN ('Devuelto','Cancelado'))";

$total_usuarios = (int)db_valor("SELECT COUNT(*) FROM Usuario WHERE Activo = 1");
$prestamos_act  = (int)db_valor("SELECT COUNT(*) FROM Prestamo WHERE $activos");
$vencidos       = (int)db_valor("SELECT COUNT(*) FROM Prestamo WHERE $activos AND Fecha_limite < CURRENT_TIMESTAMP");
$reservas_act   = (int)db_valor("SELECT COUNT(*) FROM (" . SQL_RESERVADOS . ") t");

$por_rol = db_todos(
    "SELECT r.Nombre, COUNT(u.Id_usuario) AS n
     FROM Rol r
     LEFT JOIN Usuario u ON u.Id_rol = r.Id_rol AND u.Activo = 1
     WHERE r.Activo = 1
     GROUP BY r.Id_rol, r.Nombre, r.Nivel_acceso
     ORDER BY r.Nivel_acceso DESC"
);

$prestamos = db_todos(
    "SELECT p.Id_prestamo, p.Fecha_prestamo, p.Fecha_limite, p.Fecha_devolucion, p.Estado,
            CONCAT_WS(' ', u.Nombre, u.Apellidos) AS usuario, l.Titulo, ej.Codigo_inventario
     FROM Prestamo p
     JOIN Usuario u   ON u.Id_usuario   = p.Id_usuario
     JOIN Ejemplar ej ON ej.Id_ejemplar = p.Id_ejemplar
     JOIN Libro l     ON l.Id_libro     = ej.Id_libro
     ORDER BY p.Fecha_prestamo DESC, p.Id_prestamo DESC
     LIMIT 8"
);

$usuarios = db_todos(
    "SELECT u.Nombre, u.Apellidos, u.Correo, u.Matricula, u.Activo, u.Fecha_registro, r.Nombre AS rol
     FROM Usuario u
     JOIN Rol r ON r.Id_rol = u.Id_rol
     ORDER BY u.Fecha_registro DESC, u.Id_usuario DESC
     LIMIT 8"
);

function estado_prestamo(array $p): array
{
    if ($p["Fecha_devolucion"] || in_array($p["Estado"], ["Devuelto", "Cancelado"], true)) {
        return ["ok", $p["Estado"] === "Cancelado" ? "Cancelado" : "Devuelto"];
    }
    if ($p["Fecha_limite"] && strtotime($p["Fecha_limite"]) < time()) {
        return ["loan", "Vencido"];
    }
    return ["res", "En curso"];
}

admin_cabecera($usr, "resumen", "Resumen");
?>
        <div class="encabezado">
            <div>
                <small>Hola, <?= h($usr["Nombre"]) ?></small>
                <div class="titulo-fila"><h1>Resumen del sistema</h1><?= ayuda_html() ?></div>
            </div>
        </div>

        <div class="kpis">
            <div class="kpi k-oro"><i class="kpi-ico"><?= icono("book") ?></i><b><?= numero((int)$res["libros"]) ?></b><span>Libros activos</span></div>
            <div class="kpi k-verde"><i class="kpi-ico"><?= icono("copy") ?></i><b><?= numero((int)$res["disponibles"]) ?> <em>de <?= numero((int)$res["ejemplares"]) ?></em></b><span>Ejemplares disponibles</span></div>
            <div class="kpi k-azul"><i class="kpi-ico"><?= icono("users") ?></i><b><?= numero($total_usuarios) ?></b><span>Usuarios activos</span></div>
            <div class="kpi k-oro"><i class="kpi-ico"><?= icono("repeat") ?></i><b><?= numero($prestamos_act) ?></b><span>Préstamos en curso</span></div>
            <div class="kpi <?= $vencidos ? "k-rojo" : "k-verde" ?>"><b><?= numero($vencidos) ?></b><span>Préstamos vencidos</span></div>
            <div class="kpi k-azul"><i class="kpi-ico"><?= icono("bookmark") ?></i><b><?= numero($reservas_act) ?></b><span>Reservas vigentes</span></div>
            <a class="kpi k-oro" href="solicitudes.php" style="text-decoration:none;color:inherit"><i class="kpi-ico"><?= icono("user-plus") ?></i><b><?= numero(solicitudes_pendientes()) ?></b><span>Solicitudes de cuenta por revisar</span></a>
        </div>

        <div class="paneles">
            <section class="panel-adm">
                <h2>Usuarios por rol</h2>
                <ul class="roles">
                    <?php foreach ($por_rol as $r): ?>
                        <li><span><?= h($r["Nombre"]) ?></span><b><?= (int)$r["n"] ?></b></li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="panel-adm ancho">
                <h2>Últimos préstamos</h2>
                <?php if (!$prestamos): ?>
                    <p class="tenue">Aún no hay préstamos registrados.</p>
                <?php else: ?>
                <div class="tabla"><table>
                    <thead><tr><th>Libro</th><th>Usuario</th><th>Fecha</th><th>Límite</th><th>Estado</th></tr></thead>
                    <tbody>
                    <?php foreach ($prestamos as $p): [$cl, $tx] = estado_prestamo($p); ?>
                        <tr>
                            <td><?= h($p["Titulo"]) ?><small><?= h($p["Codigo_inventario"]) ?></small></td>
                            <td><?= h($p["usuario"]) ?></td>
                            <td><?= h(fecha_corta($p["Fecha_prestamo"])) ?></td>
                            <td><?= h(fecha_corta($p["Fecha_limite"])) ?></td>
                            <td><?= etq($cl, $tx) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
                <?php endif; ?>
            </section>
        </div>

        <section class="panel-adm">
            <h2>Usuarios recientes</h2>
            <?php if (!$usuarios): ?>
                <p class="tenue">Aún no hay usuarios registrados.</p>
            <?php else: ?>
            <div class="tabla"><table>
                <thead><tr><th>Nombre</th><th>Correo</th><th>Matrícula</th><th>Rol</th><th>Registro</th><th>Estado</th></tr></thead>
                <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= h(nombre_usuario($u)) ?></td>
                        <td><?= h($u["Correo"] ?: "—") ?></td>
                        <td><?= h($u["Matricula"] ?: "—") ?></td>
                        <td><?= h($u["rol"]) ?></td>
                        <td><?= h(fecha_corta($u["Fecha_registro"])) ?></td>
                        <td><?= $u["Activo"] ? etq("ok", "Activo") : etq("loan", "Inactivo") ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <?php endif; ?>
        </section>

<?php admin_pie();
