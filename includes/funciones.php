<?php
/* =====================================================
   FUNCIONES GENERALES DEL CATÁLOGO
===================================================== */

require_once __DIR__ . "/db.php";

/* -----------------------------------------------------
   Utilidades de texto
----------------------------------------------------- */

/** Patrón (HTML y PHP) de un correo completo: algo@dominio.terminación */
const PATRON_CORREO = '[^@\s]+@[^@\s.]+(\.[^@\s.]+)*\.[A-Za-z]{2,}';

function correo_valido(string $c): bool
{
    return filter_var($c, FILTER_VALIDATE_EMAIL) !== false && preg_match('/^' . PATRON_CORREO . '$/', $c) === 1;
}

/** Texto de la regla de contraseña, para ayudas y avisos. */
const AYUDA_CLAVE = "Mínimo 8 caracteres, con letras (al menos una mayúscula y una minúscula), números y un símbolo (ej. ! # $ % &).";

/** Devuelve el motivo si la contraseña no cumple la regla, o null si es válida. */
function clave_error(string $c): ?string
{
    if (mb_strlen($c) < 8 || !preg_match('/[A-Z]/', $c) || !preg_match('/[a-z]/', $c)
        || !preg_match('/[0-9]/', $c) || !preg_match('/[^A-Za-z0-9]/', $c)) {
        return "La contraseña no es segura. " . AYUDA_CLAVE;
    }
    return null;
}

function h($texto): string
{
    return htmlspecialchars((string)($texto ?? ""), ENT_QUOTES, "UTF-8");
}

/** Nombre completo del autor o texto por defecto. */
function nombre_autor(?string $nombre, ?string $apellido, string $vacio = "Autor no registrado"): string
{
    $completo = trim(($nombre ?? "") . " " . ($apellido ?? ""));
    return $completo !== "" ? $completo : $vacio;
}

/** Escapa los comodines de LIKE (se usa ESCAPE '!'). */
function like(string $texto): string
{
    return "%" . strtr($texto, ["!" => "!!", "%" => "!%", "_" => "!_"]) . "%";
}

/** Entero positivo desde $_GET. */
function get_int(string $clave, int $defecto = 0): int
{
    $v = filter_input(INPUT_GET, $clave, FILTER_VALIDATE_INT);
    return ($v !== false && $v !== null && $v > 0) ? $v : $defecto;
}

/** Texto limpio desde $_GET. */
function get_txt(string $clave, int $max = 120): string
{
    $v = $_GET[$clave] ?? "";
    if (!is_string($v)) {
        return "";
    }
    $v = trim(preg_replace('/\s+/u', ' ', $v));
    return mb_substr($v, 0, $max);
}

/** Fecha de publicación: solo el año si es 1 de enero. */
function fecha_publicacion(?string $fecha): string
{
    if (!$fecha) {
        return "—";
    }
    $t = strtotime($fecha);
    if (!$t) {
        return "—";
    }
    return date("m-d", $t) === "01-01" ? date("Y", $t) : date("d/m/Y", $t);
}

function anio(?string $fecha): string
{
    return $fecha ? substr($fecha, 0, 4) : "";
}

function fecha_corta(?string $fecha): string
{
    if (!$fecha) {
        return "—";
    }
    $t = strtotime($fecha);
    return $t ? date("d/m/Y", $t) : "—";
}

function numero(int $n): string
{
    return number_format($n, 0, ".", ",");
}

/* -----------------------------------------------------
   Portadas generadas (no hay imágenes de los libros)
----------------------------------------------------- */

function siglas(string $titulo): string
{
    $vacias = ["de", "del", "la", "las", "el", "los", "en", "y", "e", "a", "al", "para", "por", "con", "un", "una",
               "the", "of", "and", "an", "to", "for", "in", "on"];
    $palabras = preg_split('/[\s\.\,\:\;\-\(\)\/]+/u', mb_strtolower($titulo), -1, PREG_SPLIT_NO_EMPTY);
    $letras = "";

    foreach ($palabras as $p) {
        if (in_array($p, $vacias, true)) {
            continue;
        }
        if (ctype_digit($p)) {
            if ($letras === "") {
                return mb_substr($p, 0, 4);
            }
            continue;
        }
        $letras .= mb_strtoupper(mb_substr($p, 0, 1));
        if (mb_strlen($letras) >= 3) {
            break;
        }
    }

    return $letras !== "" ? $letras : mb_strtoupper(mb_substr($titulo, 0, 2));
}

/** Tema de color según la categoría padre. */
function tema_categoria(?string $padre): string
{
    $p = mb_strtolower($padre ?? "");
    if (str_contains($p, "admin")) {
        return "admin";
    }
    if (str_contains($p, "sistema") || str_contains($p, "ingenier")) {
        return "sist";
    }
    if (str_contains($p, "lectura") || str_contains($p, "general")) {
        return "lect";
    }
    return "otro";
}

function portada(array $libro, bool $grande = false): string
{
    $clase  = $grande ? "big-cover" : "cover";
    $tema   = tema_categoria($libro["padre"] ?? null);
    $tono   = ((int)$libro["Id_libro"]) % 3 + 1;
    $titulo = $libro["Titulo"] ?? "";

    if (!empty($libro["Imagen_libro"])) {
        return '<div class="' . $clase . ' con-imagen"><img src="' . h($libro["Imagen_libro"]) . '" alt="Portada de ' . h($titulo) . '" loading="lazy"></div>';
    }

    return '<div class="' . $clase . ' cv-' . $tema . '-' . $tono . '" aria-hidden="true">'
         . h(siglas($titulo))
         . '<small>' . h($libro["subcategoria"] ?? "") . '</small></div>';
}

/* -----------------------------------------------------
   Disponibilidad
----------------------------------------------------- */

/* Ejemplares prestados: préstamo sin fecha de devolución. */
const SQL_PRESTADOS = "SELECT Id_ejemplar FROM Prestamo
                       WHERE Fecha_devolucion IS NULL
                         AND (Estado IS NULL OR Estado NOT IN ('Devuelto','Cancelado'))";

/* Ejemplares reservados: reserva activa y vigente. */
const SQL_RESERVADOS = "SELECT Id_ejemplar FROM Reserva
                        WHERE Estado IN ('Activa','Pendiente','Vigente')
                          AND (Fecha_limite IS NULL OR Fecha_limite >= CURRENT_TIMESTAMP)";

/* Resumen de ejemplares por libro. */
function sql_resumen_ejemplares(): string
{
    return "SELECT ej.Id_libro,
                   COUNT(*) AS total,
                   SUM(CASE WHEN ej.Activo = 1
                             AND ej.Id_ejemplar NOT IN (" . SQL_PRESTADOS . ")
                             AND ej.Id_ejemplar NOT IN (" . SQL_RESERVADOS . ")
                            THEN 1 ELSE 0 END) AS disponibles,
                   GROUP_CONCAT(DISTINCT CONCAT('Sección ', u.Seccion, ' · Estante ', u.Estante)) AS ubicaciones
            FROM Ejemplar ej
            JOIN Ubicacion u ON u.Id_ubicacion = ej.Id_ubicacion
            GROUP BY ej.Id_libro";
}

function badge_disponibilidad(int $total, int $disponibles, bool $detalle = true): string
{
    if ($total === 0) {
        return '<span class="badge none">● Sin ejemplares</span>';
    }
    if ($disponibles > 0) {
        $txt = $detalle ? "Disponible · {$disponibles} de {$total}" : "Disponible";
        return '<span class="badge ok">● ' . $txt . '</span>';
    }
    return '<span class="badge loan">● No disponible</span>';
}

function badge_ejemplar(string $estado): string
{
    $mapa = [
        "disponible" => ["ok",   "Disponible"],
        "prestado"   => ["loan", "Prestado"],
        "reservado"  => ["res",  "Reservado"],
        "inactivo"   => ["none", "Fuera de servicio"],
    ];
    [$clase, $txt] = $mapa[$estado] ?? ["none", ucfirst($estado)];
    return '<span class="badge ' . $clase . '">● ' . $txt . '</span>';
}

/** Primera ubicación y cuántas más hay. */
function ubicacion_corta(?string $ubicaciones): string
{
    if (!$ubicaciones) {
        return "Ubicación no registrada";
    }
    $lista = array_values(array_unique(explode(",", $ubicaciones)));
    sort($lista, SORT_NATURAL);
    $txt = $lista[0];
    if (count($lista) > 1) {
        $txt .= " (+" . (count($lista) - 1) . " más)";
    }
    return $txt;
}

/* -----------------------------------------------------
   Búsqueda de libros con filtros
----------------------------------------------------- */

const ORDENES = [
    "categoria"   => "Por categoría",
    "titulo_asc"  => "Título (A-Z)",
    "titulo_desc" => "Título (Z-A)",
    "reciente"    => "Publicación más reciente",
    "antiguo"     => "Publicación más antigua",
    "nuevos"      => "Agregados recientemente",
    "disponibles" => "Más ejemplares disponibles",
];

const CAMPOS_BUSQUEDA = [
    "todo"      => "Todo",
    "titulo"    => "Título",
    "autor"     => "Autor",
    "isbn"      => "ISBN",
    "editorial" => "Editorial",
    "descripcion" => "Descripción",
    "codigo"    => "Código de inventario",
];

/**
 * Arma FROM + WHERE según los filtros.
 * Filtros: q, campo, cat, sub, autor, idioma, disp, desde, hasta, excluir
 */
function sql_filtros(array $f, array &$params): string
{
    $sql = " FROM Libro l
             JOIN Categoria c       ON c.Id_categoria = l.Id_categoria
             LEFT JOIN Categoria p  ON p.Id_categoria = c.Id_categoria_padre
             LEFT JOIN Autor a      ON a.Id_autor = l.Id_autor
             LEFT JOIN (" . sql_resumen_ejemplares() . ") e ON e.Id_libro = l.Id_libro
             WHERE l.Activo = 1";

    // Texto libre: cada palabra debe aparecer en alguno de los campos
    if (!empty($f["q"])) {
        $palabras = array_slice(preg_split('/\s+/u', $f["q"], -1, PREG_SPLIT_NO_EMPTY), 0, 8);
        $campo = $f["campo"] ?? "todo";

        $columnas = [
            "titulo"    => ["l.Titulo"],
            "autor"     => ["a.Nombre", "a.Apellido", "CONCAT_WS(' ', a.Nombre, a.Apellido)"],
            "isbn"      => ["l.ISBN"],
            "editorial" => ["l.Editorial"],
            "descripcion" => ["l.Descripcion"],
        ];
        $columnas["todo"] = array_merge(
            $columnas["titulo"], $columnas["autor"], $columnas["isbn"], $columnas["editorial"],
            ["l.Descripcion", "c.Nombre", "p.Nombre", "l.Idioma"]
        );

        foreach ($palabras as $palabra) {
            $partes = [];
            $valor = like($palabra);

            if ($campo === "codigo" || $campo === "todo") {
                $partes[] = "EXISTS (SELECT 1 FROM Ejemplar x WHERE x.Id_libro = l.Id_libro AND x.Codigo_inventario LIKE ? ESCAPE '!')";
                $params[] = $valor;
            }
            foreach ($columnas[$campo] ?? [] as $col) {
                $partes[] = "$col LIKE ? ESCAPE '!'";
                $params[] = $valor;
            }
            if ($partes) {
                $sql .= " AND (" . implode(" OR ", $partes) . ")";
            }
        }
    }

    if (!empty($f["cat"])) {
        $sql .= " AND (c.Id_categoria_padre = ? OR c.Id_categoria = ?)";
        $params[] = (int)$f["cat"];
        $params[] = (int)$f["cat"];
    }
    if (!empty($f["sub"])) {
        $sql .= " AND l.Id_categoria = ?";
        $params[] = (int)$f["sub"];
    }
    if (!empty($f["autor"])) {
        $sql .= " AND l.Id_autor = ?";
        $params[] = (int)$f["autor"];
    }
    if (!empty($f["idioma"])) {
        $sql .= " AND l.Idioma = ?";
        $params[] = $f["idioma"];
    }
    if (!empty($f["disp"])) {
        $sql .= " AND COALESCE(e.disponibles, 0) > 0";
    }
    if (!empty($f["desde"])) {
        $sql .= " AND l.Fecha_publicacion >= ?";
        $params[] = sprintf("%04d-01-01", (int)$f["desde"]);
    }
    if (!empty($f["hasta"])) {
        $sql .= " AND l.Fecha_publicacion <= ?";
        $params[] = sprintf("%04d-12-31", (int)$f["hasta"]);
    }
    if (!empty($f["seccion"])) {
        $sql .= " AND EXISTS (SELECT 1 FROM Ejemplar x JOIN Ubicacion ux ON ux.Id_ubicacion = x.Id_ubicacion
                              WHERE x.Id_libro = l.Id_libro AND ux.Seccion = ?" . (!empty($f["estante"]) ? " AND ux.Estante = ?" : "") . ")";
        $params[] = $f["seccion"];
        if (!empty($f["estante"])) {
            $params[] = $f["estante"];
        }
    }
    if (!empty($f["excluir"])) {
        $sql .= " AND l.Id_libro <> ?";
        $params[] = (int)$f["excluir"];
    }

    return $sql;
}

function contar_libros(array $f): int
{
    $params = [];
    $sql = "SELECT COUNT(*)" . sql_filtros($f, $params);
    return (int)db_valor($sql, $params);
}

function buscar_libros(array $f, string $orden = "categoria", int $limite = 24, int $desde = 0): array
{
    $params = [];

    $ordenes = [
        "categoria"   => "COALESCE(p.Nombre, c.Nombre), c.Nombre, l.Titulo, l.Id_libro",
        "titulo_asc"  => "l.Titulo, l.Id_libro",
        "titulo_desc" => "l.Titulo DESC, l.Id_libro DESC",
        "reciente"    => "l.Fecha_publicacion IS NULL, l.Fecha_publicacion DESC, l.Titulo",
        "antiguo"     => "l.Fecha_publicacion IS NULL, l.Fecha_publicacion ASC, l.Titulo",
        "nuevos"      => "l.Fecha_registro IS NULL, l.Fecha_registro DESC, l.Id_libro DESC",
        "disponibles" => "COALESCE(e.disponibles, 0) DESC, l.Titulo",
    ];
    $order_by = $ordenes[$orden] ?? $ordenes["categoria"];

    $sql = "SELECT l.Id_libro, l.Titulo, l.ISBN, l.Fecha_publicacion, l.Editorial, l.Idioma, l.Imagen_libro,
                   l.Id_autor, a.Nombre AS autor_nombre, a.Apellido AS autor_apellido,
                   c.Id_categoria AS sub_id, c.Nombre AS subcategoria,
                   COALESCE(p.Id_categoria, c.Id_categoria) AS padre_id,
                   COALESCE(p.Nombre, c.Nombre) AS padre,
                   COALESCE(e.total, 0) AS total,
                   COALESCE(e.disponibles, 0) AS disponibles,
                   e.ubicaciones"
         . sql_filtros($f, $params)
         . " ORDER BY $order_by LIMIT ? OFFSET ?";

    $params[] = $limite;
    $params[] = $desde;

    return db_todos($sql, $params);
}

/* -----------------------------------------------------
   Catálogos auxiliares
----------------------------------------------------- */

function categorias_padre(): array
{
    return db_todos(
        "SELECT p.Id_categoria, p.Nombre, p.Descripcion,
                (SELECT COUNT(*) FROM Libro l JOIN Categoria c ON c.Id_categoria = l.Id_categoria
                  WHERE l.Activo = 1 AND (c.Id_categoria_padre = p.Id_categoria OR c.Id_categoria = p.Id_categoria)) AS libros
         FROM Categoria p
         WHERE p.Id_categoria_padre IS NULL AND p.Activo = 1
         ORDER BY p.Nombre"
    );
}

function subcategorias(?int $padre = null): array
{
    $sql = "SELECT c.Id_categoria, c.Nombre, c.Descripcion, c.Id_categoria_padre,
                   COUNT(l.Id_libro) AS libros
            FROM Categoria c
            LEFT JOIN Libro l ON l.Id_categoria = c.Id_categoria AND l.Activo = 1
            WHERE c.Id_categoria_padre IS NOT NULL AND c.Activo = 1";
    $params = [];
    if ($padre) {
        $sql .= " AND c.Id_categoria_padre = ?";
        $params[] = $padre;
    }
    $sql .= " GROUP BY c.Id_categoria, c.Nombre, c.Descripcion, c.Id_categoria_padre
              ORDER BY c.Nombre";
    return db_todos($sql, $params);
}

function idiomas(): array
{
    return db_todos(
        "SELECT MIN(Idioma) AS Idioma, COUNT(*) AS libros
         FROM Libro
         WHERE Activo = 1 AND Idioma IS NOT NULL AND Idioma <> ''
         GROUP BY Idioma
         ORDER BY libros DESC"
    );
}

/** Textos de apoyo para las tarjetas de categoría. */
function descripcion_padre(string $nombre, ?string $desc): string
{
    if ($desc) {
        return $desc;
    }
    switch (tema_categoria($nombre)) {
        case "admin": return "Gestión, economía, finanzas, mercadotecnia y organizaciones.";
        case "sist":  return "Matemáticas, circuitos, sistemas, telecomunicaciones y ciencias.";
        case "lect":  return "Pedagogía, historia, idiomas y obras de interés general.";
    }
    return "Material bibliográfico del acervo.";
}

function icono_padre(string $nombre): string
{
    return ["admin" => "▥", "sist" => "⚙", "lect" => "▤"][tema_categoria($nombre)] ?? "▣";
}

function color_padre(string $nombre): string
{
    return ["admin" => "wine", "sist" => "green", "lect" => "gold"][tema_categoria($nombre)] ?? "green";
}

/* -----------------------------------------------------
   URLs que conservan los filtros actuales
----------------------------------------------------- */

function url_con(string $base, array $cambios = [], string $ancla = ""): string
{
    $actual = $_GET;
    foreach ($cambios as $k => $v) {
        if ($v === null || $v === "" || $v === 0) {
            unset($actual[$k]);
        } else {
            $actual[$k] = $v;
        }
    }
    if (!array_key_exists("pag", $cambios)) {
        unset($actual["pag"]);
    }
    $actual = array_filter($actual, fn($v) => $v !== "" && $v !== null);
    $qs = http_build_query($actual);
    return $base . ($qs ? "?$qs" : "") . ($ancla ? "#$ancla" : "");
}

/** Lee los filtros estándar desde $_GET. */
function filtros_get(): array
{
    $f = [
        "q"      => get_txt("q"),
        "campo"  => array_key_exists(get_txt("campo"), CAMPOS_BUSQUEDA) ? get_txt("campo") : "todo",
        "cat"    => get_int("cat"),
        "sub"    => get_int("sub"),
        "autor"  => get_int("autor"),
        "idioma" => get_txt("idioma", 50),
        "disp"   => get_int("disp") ? 1 : 0,
        "desde"  => get_int("desde"),
        "hasta"  => get_int("hasta"),
        "seccion" => get_txt("seccion", 50),
        "estante" => get_txt("estante", 50),
    ];
    if ($f["sub"]) {
        $padre = db_valor("SELECT Id_categoria_padre FROM Categoria WHERE Id_categoria = ?", [$f["sub"]]);
        if ($padre === null || ($f["cat"] && (int)$padre !== $f["cat"])) {
            $f["sub"] = 0;
            unset($_GET["sub"]);
        } else {
            $f["cat"] = (int)$padre;
            $_GET["cat"] = $f["cat"];
        }
    }
    return $f;
}

/** Datos completos de un libro y sus ejemplares. */
function libro_detalle(int $id): ?array
{
    $libro = db_uno(
        "SELECT l.*,
                a.Nombre AS autor_nombre, a.Apellido AS autor_apellido, a.Nacionalidad AS autor_nacionalidad,
                c.Id_categoria AS sub_id, c.Nombre AS subcategoria,
                COALESCE(p.Id_categoria, c.Id_categoria) AS padre_id,
                COALESCE(p.Nombre, c.Nombre) AS padre
         FROM Libro l
         JOIN Categoria c      ON c.Id_categoria = l.Id_categoria
         LEFT JOIN Categoria p ON p.Id_categoria = c.Id_categoria_padre
         LEFT JOIN Autor a     ON a.Id_autor = l.Id_autor
         WHERE l.Id_libro = ? AND l.Activo = 1",
        [$id]
    );
    if (!$libro) {
        return null;
    }
    $libro["ejemplares"] = db_todos(
        "SELECT ej.Id_ejemplar, ej.Codigo_inventario, ej.Estado AS condicion, ej.Fecha_registro,
                u.Edificio, u.Seccion, u.Estante, s.Nombre AS sede,
                CASE
                    WHEN ej.Activo = 0 THEN 'inactivo'
                    WHEN ej.Id_ejemplar IN (" . SQL_PRESTADOS . ") THEN 'prestado'
                    WHEN ej.Id_ejemplar IN (" . SQL_RESERVADOS . ") THEN 'reservado'
                    ELSE 'disponible'
                END AS disponibilidad
         FROM Ejemplar ej
         JOIN Ubicacion u ON u.Id_ubicacion = ej.Id_ubicacion
         JOIN Sede s      ON s.Id_sede = u.Id_sede
         WHERE ej.Id_libro = ?
         ORDER BY u.Seccion, u.Estante, ej.Codigo_inventario, ej.Id_ejemplar",
        [$id]
    );
    $libro["total"] = count($libro["ejemplares"]);
    $libro["disponibles"] = count(array_filter($libro["ejemplares"], fn($e) => $e["disponibilidad"] === "disponible"));
    $libro["Id_libro"] = (int)$libro["Id_libro"];
    return $libro;
}

/** Totales generales del acervo. */
function resumen_acervo(): array
{
    return db_uno(
        "SELECT
            (SELECT COUNT(*) FROM Libro WHERE Activo = 1) AS libros,
            (SELECT COUNT(*) FROM Ejemplar WHERE Activo = 1) AS ejemplares,
            (SELECT COUNT(*) FROM Ejemplar ej WHERE ej.Activo = 1
                AND ej.Id_ejemplar NOT IN (" . SQL_PRESTADOS . ")
                AND ej.Id_ejemplar NOT IN (" . SQL_RESERVADOS . ")) AS disponibles,
            (SELECT COUNT(DISTINCT Id_autor) FROM Libro WHERE Activo = 1 AND Id_autor IS NOT NULL) AS autores,
            (SELECT COUNT(*) FROM Categoria WHERE Id_categoria_padre IS NOT NULL AND Activo = 1) AS subcategorias"
    ) ?? [];
}

/* Iconos de línea (SVG en línea, heredan el color del texto). */
const ICONOS = [
    'clipboard' => '<rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4V3h6v1"/><path d="M9 10h6M9 14h6M9 18h3"/>',
    'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
    'book' => '<path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H20v17H6.5A2.5 2.5 0 0 0 4 21.5z"/><path d="M4 21.5V4.5"/>',
    'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M18 14.3c2.2.7 3.5 2.6 3.5 5.7"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
    'feather' => '<path d="M20.2 3.8a6 6 0 0 0-8.5 0L5 10.5V19h8.5l6.7-6.7a6 6 0 0 0 0-8.5z"/><path d="M16 8 3 21"/><path d="M17.5 15H9"/>',
    'tag' => '<path d="M3 12V3h9l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
    'truck' => '<path d="M2 6h12v10H2z"/><path d="M14 9h4l4 4v3h-8"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/>',
    'copy' => '<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>',
    'map-pin' => '<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
    'building' => '<path d="M4 21V4a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v17"/><path d="M15 9h4a1 1 0 0 1 1 1v11"/><path d="M2 21h20"/><path d="M8 7h3M8 11h3M8 15h3"/>',
    'repeat' => '<path d="M17 2l4 4-4 4"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/>',
    'bookmark' => '<path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z"/>',
    'shield' => '<path d="M12 3l8 3v6c0 5-3.4 8.4-8 9-4.6-.6-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
    'calendar' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/>',
    'user-plus' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M19 8v6M16 11h6"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'pencil' => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
    'trash' => '<path d="M4 7h16M10 11v6M14 11v6"/><path d="M6 7l1 13h10l1-13"/><path d="M9 7V4h6v3"/>',
    'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
    'filter' => '<path d="M3 5h18l-7 8v6l-4 2v-8z"/>',
    'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    'save' => '<path d="M5 3h11l4 4v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M8 3v5h7V3M8 21v-7h8v7"/>',
    'key' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/>',
    'log-out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
    'log-in' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5M15 12H3"/>',
    'arrow-left' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
    'chevron-left' => '<path d="M15 5l-7 7 7 7"/>',
    'chevron-right' => '<path d="M9 5l7 7-7 7"/>',
    'external' => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
    'power' => '<path d="M12 3v9"/><path d="M6.3 6.3a8 8 0 1 0 11.4 0"/>',
    'undo' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
    'refresh' => '<path d="M20 11a8 8 0 0 0-14.5-4M4 4v4h4"/><path d="M4 13a8 8 0 0 0 14.5 4M20 20v-4h-4"/>',
    'gauge' => '<path d="M4 18a9 9 0 1 1 16 0"/><path d="M12 14l4-5"/>',
    'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 .9-1 1.7"/><path d="M12 17.5v.1"/>',
    'alert' => '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17.5v.1"/>',
    'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'layout' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>',
    'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
];

function icono(string $nombre): string
{
    return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">' . (ICONOS[$nombre] ?? '') . '</svg>';
}
