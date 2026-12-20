<?php
/* =====================================================
   CALENDARIO DEL LECTOR
   Muestra, mes a mes, cuándo vence cada préstamo, hasta
   cuándo se puede recoger cada reserva y los días de
   atraso de lo que aún no se ha devuelto.
===================================================== */

const MESES_ES = ["", "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];
const DIAS_ES  = ["Lun", "Mar", "Mié", "Jue", "Vie", "Sáb", "Dom"];

/** Préstamos sin devolver y reservas vigentes del usuario, con sus fechas ("Y-m-d"). */
function calendario_datos(int $usuario): array
{
    $prestamos = db_todos(
        "SELECT p.Id_prestamo, DATE(p.Fecha_limite) AS fecha, l.Titulo
         FROM Prestamo p
         JOIN Ejemplar ej ON ej.Id_ejemplar = p.Id_ejemplar
         JOIN Libro l     ON l.Id_libro     = ej.Id_libro
         WHERE p.Id_usuario = ? AND p.Fecha_limite IS NOT NULL AND p.Fecha_devolucion IS NULL
           AND (p.Estado IS NULL OR p.Estado NOT IN ('Devuelto','Cancelado'))
         ORDER BY p.Fecha_limite",
        [$usuario]
    );
    $reservas = db_todos(
        "SELECT r.Id_reserva, DATE(r.Fecha_limite) AS fecha, l.Titulo
         FROM Reserva r
         JOIN Ejemplar ej ON ej.Id_ejemplar = r.Id_ejemplar
         JOIN Libro l     ON l.Id_libro     = ej.Id_libro
         WHERE r.Id_usuario = ? AND r.Fecha_limite IS NOT NULL AND r.Estado IN ('Activa','Pendiente','Vigente')
           AND r.Fecha_limite >= CURRENT_TIMESTAMP
         ORDER BY r.Fecha_limite",
        [$usuario]
    );
    return ["prestamos" => $prestamos, "reservas" => $reservas];
}

/** Mes pedido en la URL ("Y-m"), o el actual si no es válido. */
function calendario_mes(string $hoy): string
{
    $m = get_txt("mes", 7);
    if (preg_match('/^(\d{4})-(\d{2})$/', $m, $x) && (int)$x[2] >= 1 && (int)$x[2] <= 12 && (int)$x[1] >= 2000 && (int)$x[1] <= 2100) {
        return $m;
    }
    return substr($hoy, 0, 7);
}

/** Dibuja el calendario de un mes. $pagina es el archivo al que apuntan "anterior/siguiente". */
function calendario_html(array $datos, string $mes, string $hoy, string $pagina): string
{
    [$anio, $nmes] = array_map("intval", explode("-", $mes));
    $primero = new DateTimeImmutable(sprintf("%04d-%02d-01", $anio, $nmes));
    $dias_mes = (int)$primero->format("t");
    $offset   = (int)$primero->format("N") - 1;               // lunes = 0
    $ant = $primero->modify("-1 month")->format("Y-m");
    $sig = $primero->modify("+1 month")->format("Y-m");

    // fecha => eventos
    $ev = [];
    $atraso = [];                                              // fecha => true (días de atraso)
    $hoy_dt = new DateTimeImmutable($hoy);
    foreach ($datos["reservas"] as $r) {
        $ev[$r["fecha"]][] = ["res", "Recoger reserva: " . $r["Titulo"]];
    }
    foreach ($datos["prestamos"] as $p) {
        $f = new DateTimeImmutable($p["fecha"]);
        if ($f < $hoy_dt) {
            $ev[$p["fecha"]][] = ["ven", "Venció: " . $p["Titulo"]];
            for ($d = $f->modify("+1 day"); $d <= $hoy_dt; $d = $d->modify("+1 day")) {
                $atraso[$d->format("Y-m-d")] = true;
            }
        } else {
            $ev[$p["fecha"]][] = ["dev", "Devolver: " . $p["Titulo"]];
        }
    }

    $o  = '<section class="cal" aria-label="Calendario de ' . h(MESES_ES[$nmes] . " " . $anio) . '">';
    $o .= '<div class="cal-cab"><a class="btn sec peq" href="' . h($pagina) . '?mes=' . $ant . '" aria-label="Mes anterior">←</a>'
        . '<h2>' . h(MESES_ES[$nmes]) . ' ' . $anio . '</h2>'
        . '<a class="btn sec peq" href="' . h($pagina) . '?mes=' . $sig . '" aria-label="Mes siguiente">→</a>'
        . ($mes !== substr($hoy, 0, 7) ? '<a class="limpiar" href="' . h($pagina) . '">Hoy</a>' : '') . '</div>';
    $o .= '<div class="cal-grid" role="grid">';
    foreach (DIAS_ES as $d) {
        $o .= '<div class="cal-sem" role="columnheader">' . $d . '</div>';
    }
    for ($i = 0; $i < $offset; $i++) {
        $o .= '<div class="cal-dia vacio"></div>';
    }
    for ($n = 1; $n <= $dias_mes; $n++) {
        $f = sprintf("%04d-%02d-%02d", $anio, $nmes, $n);
        $lista = $ev[$f] ?? [];
        $clases = "cal-dia" . ($f === $hoy ? " hoy" : "") . (isset($atraso[$f]) ? " atraso" : "") . ($lista ? " con-ev" : "");
        $tit = implode("\n", array_column($lista, 1));
        if (isset($atraso[$f])) {
            $tit .= ($tit !== "" ? "\n" : "") . "Libro sin devolver";
        }
        $o .= '<div class="' . $clases . '"' . ($tit !== "" ? ' title="' . h($tit) . '"' : '') . ' role="gridcell">'
            . '<span class="n">' . $n . '</span>';
        foreach (array_slice($lista, 0, 3) as [$tipo, $texto]) {
            $o .= '<span class="pt ' . $tipo . '">' . ($tipo === "res" ? "Reserva" : ($tipo === "dev" ? "Devolver" : "Vencido")) . '</span>';
        }
        if (count($lista) > 3) {
            $o .= '<span class="mas">+' . (count($lista) - 3) . '</span>';
        }
        $o .= '</div>';
    }
    $o .= '</div>';
    $o .= '<ul class="cal-leyenda"><li><i class="pt res"></i> Último día para recoger una reserva</li>'
        . '<li><i class="pt dev"></i> Día de devolución</li>'
        . '<li><i class="pt ven"></i> Venció y no se ha devuelto</li>'
        . '<li><i class="sombra"></i> Días de atraso hasta hoy</li></ul>';
    return $o . '</section>';
}

/** Lista de fechas pendientes (próximas y con atraso), ordenadas. */
function calendario_pendientes(array $datos, string $hoy): array
{
    $hoy_dt = new DateTimeImmutable($hoy);
    $filas = [];
    foreach ($datos["prestamos"] as $p) {
        $f = new DateTimeImmutable($p["fecha"]);
        $dif = (int)$hoy_dt->diff($f)->format("%r%a");         // negativo = atraso
        $filas[] = ["fecha" => $p["fecha"], "tipo" => $dif < 0 ? "ven" : "dev", "titulo" => $p["Titulo"], "dif" => $dif];
    }
    foreach ($datos["reservas"] as $r) {
        $f = new DateTimeImmutable($r["fecha"]);
        $filas[] = ["fecha" => $r["fecha"], "tipo" => "res", "titulo" => $r["Titulo"], "dif" => (int)$hoy_dt->diff($f)->format("%r%a")];
    }
    usort($filas, fn($a, $b) => strcmp($a["fecha"], $b["fecha"]));
    return $filas;
}

/** Texto "en 3 días", "hoy", "con 5 días de atraso". */
function calendario_texto_dif(string $tipo, int $dif): string
{
    if ($tipo === "ven") {
        return "Con " . abs($dif) . " día" . (abs($dif) === 1 ? "" : "s") . " de atraso";
    }
    return $dif === 0 ? "Hoy" : ($dif === 1 ? "Mañana" : "En $dif días");
}
