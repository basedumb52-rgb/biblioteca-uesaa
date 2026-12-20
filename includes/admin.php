<?php
/* =====================================================
   BASE DEL PANEL DE ADMINISTRACIÓN
   Cabecera / menú / pie comunes y pequeñas ayudas.
===================================================== */

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/solicitudes.php";
require_once __DIR__ . "/ayuda.php";

const ADMIN_MENU = [
    "resumen"     => ["Resumen",                 "index.php",       ""],
    "libros"      => ["Libros",                  "libros.php",      "Catálogo"],
    "autores"     => ["Autores",                 "autores.php",     "Catálogo"],
    "categorias"  => ["Categorías",              "categorias.php",  "Catálogo"],
    "proveedores" => ["Proveedores y donadores", "proveedores.php", "Catálogo"],
    "ejemplares"  => ["Ejemplares",              "ejemplares.php",  "Inventario"],
    "ubicaciones" => ["Ubicaciones",             "ubicaciones.php", "Inventario"],
    "sedes"       => ["Sedes",                   "sedes.php",       "Inventario"],
    "prestamos"   => ["Préstamos",               "prestamos.php",   "Circulación"],
    "reservas"    => ["Reservas",                "reservas.php",    "Circulación"],
    "usuarios"    => ["Usuarios",                "usuarios.php",    "Accesos"],
    "solicitudes" => ["Solicitudes de cuenta",   "solicitudes.php", "Accesos"],
    "recuperaciones" => ["Contraseñas olvidadas", "recuperaciones.php", "Accesos"],
    "roles"       => ["Roles",                   "roles.php",       "Accesos"],
    "bitacora"    => ["Bitácora",                "bitacora.php",    "Sistema"],
    "perfil"      => ["Mi perfil",               "perfil.php",      "Cuenta"],
    "ayuda"       => ["Ayuda",                   "ayuda.php",       "Cuenta"],
];

/* Menú del bibliotecario: solo circulación y consulta. */
const BIBLIO_MENU = [
    "resumen"    => ["Resumen",    "index.php",      ""],
    "libros"     => ["Libros",     "libros.php",     "Catálogo"],
    "ejemplares" => ["Ejemplares", "ejemplares.php", "Catálogo"],
    "prestamos"  => ["Préstamos",  "prestamos.php",  "Circulación"],
    "reservas"   => ["Reservas",   "reservas.php",   "Circulación"],
    "usuarios"   => ["Lectores",   "usuarios.php",   "Lectores"],
    "solicitudes" => ["Solicitudes de cuenta", "solicitudes.php", "Lectores"],
    "recuperaciones" => ["Contraseñas olvidadas", "recuperaciones.php", "Lectores"],
    "perfil"     => ["Mi perfil",  "perfil.php",     "Cuenta"],
    "ayuda"      => ["Ayuda",      "ayuda.php",      "Cuenta"],
];

/* Menú del lector (rol "Usuario"): solo su propia actividad. */
const USUARIO_MENU = [
    "resumen"    => ["Resumen",           "index.php",      ""],
    "reservar"   => ["Reservar un libro", "reservar.php",   "Biblioteca"],
    "calendario" => ["Mi calendario",     "calendario.php", "Mi actividad"],
    "prestamos"  => ["Mis préstamos",     "prestamos.php",  "Mi actividad"],
    "reservas"   => ["Mis reservas",      "reservas.php",   "Mi actividad"],
    "perfil"     => ["Mi perfil",         "perfil.php",     "Cuenta"],
    "ayuda"      => ["Ayuda",             "ayuda.php",      "Cuenta"],
];

/* Icono de cada entrada del menú. */
const ICONOS_MENU = [
    "resumen" => "home", "libros" => "book", "autores" => "feather", "categorias" => "tag",
    "proveedores" => "truck", "ejemplares" => "copy", "ubicaciones" => "map-pin", "sedes" => "building",
    "prestamos" => "repeat", "reservas" => "bookmark", "usuarios" => "users", "roles" => "shield", "solicitudes" => "user-plus", "recuperaciones" => "key", "bitacora" => "clipboard",
    "reservar" => "plus", "calendario" => "calendar", "perfil" => "user", "ayuda" => "help",
];

/** Menú y rótulos del panel en uso. */
function panel_menu(): array
{
    return match (panel_rol()) {
        "bibliotecario" => BIBLIO_MENU,
        "usuario"       => USUARIO_MENU,
        default         => ADMIN_MENU,
    };
}

/** [título corto, subtítulo] del panel en uso. */
function panel_textos(): array
{
    return match (panel_rol()) {
        "bibliotecario" => ["Bibliotecario", "Panel de bibliotecario"],
        "usuario"       => ["Mi biblioteca", "Mi cuenta de lector"],
        default         => ["Administración", "Panel de administración"],
    };
}

/** Panel en uso: "administrador" (admin/) o "bibliotecario" (bibliotecario/, que define PANEL_ROL). */
function panel_rol(): string
{
    return defined("PANEL_ROL") ? PANEL_ROL : "administrador";
}

function es_admin(): bool
{
    return panel_rol() === "administrador";
}

/** Exige sesión del rol del panel actual y devuelve el usuario. */
function admin_iniciar(): array
{
    return requiere_rol(panel_rol());
}

/** Para acciones que el bibliotecario no tiene: lo deja en un aviso y devuelve false. */
function permitido_admin(string $que = "Esta acción"): bool
{
    if (es_admin()) {
        return true;
    }
    flash("error", "$que solo está disponible para administradores.");
    return false;
}

/** ¿Este usuario es un lector (rol "Usuario")? El bibliotecario solo gestiona lectores. */
function es_lector(int $id): bool
{
    return (bool)db_valor(
        "SELECT COUNT(*) FROM Usuario u JOIN Rol r ON r.Id_rol = u.Id_rol WHERE u.Id_usuario = ? AND LOWER(r.Nombre) = 'usuario'",
        [$id]
    );
}

/* -----------------------------------------------------
   Mensajes (se muestran en la siguiente pantalla)
----------------------------------------------------- */

function flash(string $tipo, string $texto): void
{
    sesion_iniciar();
    $_SESSION["flash"][] = [$tipo, $texto];
}

function flash_html(): string
{
    sesion_iniciar();
    $mensajes = $_SESSION["flash"] ?? [];
    unset($_SESSION["flash"]);
    $html = "";
    foreach ($mensajes as [$tipo, $texto]) {
        $html .= '<div class="alerta' . ($tipo === "ok" ? " ok" : "") . '" role="alert" data-flash>' . icono($tipo === "ok" ? "check" : "alert") . ' <span>' . h($texto) . '</span></div>';
    }
    return $html;
}

/** Ejecuta una acción de base de datos y deja un mensaje de éxito o de error. */
function accion_segura(callable $fn, string $ok): bool
{
    try {
        $fn();
        flash("ok", $ok);
        return true;
    } catch (mysqli_sql_exception $e) {
        flash("error", "No se pudo completar la acción: " . $e->getMessage());
        return false;
    }
}

/* -----------------------------------------------------
   Formularios
----------------------------------------------------------- */

function redirigir(string $url): void
{
    header("Location: " . $url);
    exit;
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

/** Corta la petición POST si el token no es válido. */
function exigir_post_csrf(): void
{
    if (!csrf_valido($_POST["csrf"] ?? "")) {
        http_response_code(400);
        echo "Petición no válida (token vencido). Regresa y vuelve a intentarlo.";
        exit;
    }
    bitacora_vigilar_peticion();
}

function post_txt(string $clave, int $max = 255): string
{
    $v = $_POST[$clave] ?? "";
    if (!is_string($v)) {
        return "";
    }
    return mb_substr(trim($v), 0, $max);
}

function post_int(string $clave): int
{
    $v = filter_var($_POST[$clave] ?? null, FILTER_VALIDATE_INT);
    return ($v !== false && $v > 0) ? $v : 0;
}

/** "2026-11-20" válida -> misma cadena; si no, null. */
function fecha_ok(?string $f): ?string
{
    if (!$f || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $f, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        return null;
    }
    return $f;
}

function sel($actual, $valor): string
{
    return (string)$actual === (string)$valor ? " selected" : "";
}

/** Paginación con el mismo estilo del catálogo. */
function paginacion_html(string $pagina_php, int $total, int $pag, int $por): string
{
    $paginas = max(1, (int)ceil($total / $por));
    if ($paginas <= 1) {
        return "";
    }
    $ini = max(1, $pag - 2);
    $fin = min($paginas, $pag + 2);
    $a = fn(int $n, string $txt) => '<a href="' . h(url_con($pagina_php, ["pag" => $n])) . '">' . $txt . '</a>';

    $o = '<nav class="paginas" aria-label="Páginas">';
    if ($pag > 1)       { $o .= $a($pag - 1, "← Anterior"); }
    if ($ini > 1)       { $o .= $a(1, "1") . ($ini > 2 ? "<span>…</span>" : ""); }
    for ($i = $ini; $i <= $fin; $i++) {
        $o .= $i === $pag ? '<span class="on">' . $i . '</span>' : $a($i, (string)$i);
    }
    if ($fin < $paginas) { $o .= ($fin < $paginas - 1 ? "<span>…</span>" : "") . $a($paginas, (string)$paginas); }
    if ($pag < $paginas) { $o .= $a($pag + 1, "Siguiente →"); }
    return $o . "</nav>";
}

/** Etiqueta de color. */
function etq(string $clase, string $texto): string
{
    $tip = AYUDA_ESTADOS[$texto] ?? "";
    return '<span class="etq ' . $clase . '"' . ($tip !== "" ? ' title="' . h($tip) . '"' : '') . '>' . h($texto) . '</span>';
}

/* -----------------------------------------------------
   Diseño común
----------------------------------------------------- */

function admin_cabecera(array $usr, string $activa, string $titulo): void
{
    $base  = base_url();
    $css   = filemtime(__DIR__ . "/../assets/estilo.css");
    $token = csrf_token();
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($titulo) ?> · <?= h(panel_textos()[0]) ?> · Biblioteca UESAA</title>
<link rel="icon" type="image/svg+xml" href="<?= $base ?>assets/logo.svg">
<link rel="stylesheet" href="<?= $base ?>assets/estilo.css?v=<?= $css ?>">
</head>
<body>

<header class="top">
    <button class="menu-btn" type="button" id="abrirMenu" aria-label="Abrir menú">☰</button>
    <a class="marca" href="<?= $base ?>index.php">
        <span class="logo"><img src="<?= $base ?>assets/logo.svg" alt="Biblioteca UESAA"></span>
        <span><b>Biblioteca UESAA</b><small><?= h(panel_textos()[1]) ?></small></span>
    </a>
    <div class="top-der">
        <a class="usuario-chip" href="perfil.php" title="Mi perfil"><i><?= h(mb_strtoupper(mb_substr($usr["Nombre"], 0, 1))) ?></i>
            <span><b><?= h(nombre_usuario($usr)) ?></b><small><?= h($usr["rol"]) ?></small></span>
        </a>
        <form method="post" action="<?= $base ?>logout.php">
            <input type="hidden" name="csrf" value="<?= h($token) ?>">
            <button class="btn-salir" type="submit"><?= icono("log-out") ?> Salir</button>
        </form>
    </div>
</header>

<div class="layout">
    <aside class="lateral" id="lateral">
        <div class="lateral-cab">
            <b><?= h(panel_textos()[0]) ?></b>
            <button type="button" id="cerrarMenu" aria-label="Cerrar">✕</button>
        </div>
        <nav class="arbol" aria-label="Secciones">
            <?php $grupo_ant = ""; foreach (panel_menu() as $clave => [$texto, $archivo, $grupo]): ?>
                <?php if ($grupo !== "" && $grupo !== $grupo_ant): $grupo_ant = $grupo; ?><p class="grupo"><?= h($grupo) ?></p><?php endif; ?>
                <a href="<?= h($archivo) ?>" title="<?= h(AYUDA_MENU[$clave] ?? "") ?>" class="<?= $clave === "resumen" ? "raiz " : "" ?><?= $clave === $activa ? "on" : "" ?>"><?= icono(ICONOS_MENU[$clave] ?? "book") ?><span><?= h($texto) ?></span><?php if (in_array($clave, ["solicitudes", "recuperaciones"], true) && ($n_sol = $clave === "solicitudes" ? solicitudes_pendientes() : recuperaciones_pendientes()) > 0): ?><em class="insignia"><?= $n_sol ?></em><?php endif; ?></a>
            <?php endforeach; ?>
            <a href="<?= $base ?>index.php" class="enlace-pub"><?= icono("external") ?><span>Ver catálogo público</span></a>
        </nav>
    </aside>
    <div class="velo" id="velo"></div>

    <main class="principal" id="contenido">
        <?= flash_html() ?>
        <?php if (defined("PANEL_ROL") && PANEL_ROL === "usuario" && devoluciones_tardias((int)$usr["Id_usuario"]) >= MAX_TARDIAS):
            $ciclo = ciclo_actual(); ?>
        <div class="alerta aviso-ciclo" role="alert"><?= icono("alert") ?> <span><strong>Tus reservas y préstamos están bloqueados.</strong> Acumulaste <?= MAX_TARDIAS ?> devoluciones tardías en el ciclo <?= h($ciclo["nombre"]) ?>. Podrás reservar y pedir libros de nuevo a partir del <?= h($ciclo["vuelve"]) ?>, cuando reinicie el ciclo.</span></div>
        <?php endif; ?>
<?php
}

function admin_pie(): void
{
    $base = base_url();
    ?>
        <footer class="pie">Biblioteca UESAA · <?= h(panel_textos()[1]) ?></footer>
    </main>
</div>

<script src="<?= $base ?>assets/app.js?v=<?= filemtime(__DIR__ . "/../assets/app.js") ?>"></script>
<script src="<?= $base ?>assets/admin.js?v=<?= filemtime(__DIR__ . "/../assets/admin.js") ?>"></script>
</body>
</html>
<?php
}

/** Encabezado de página con botón de acción opcional. */
function admin_titulo(string $sup, string $titulo, string $acciones = ""): void
{
    $migas = '<nav class="migas" aria-label="Ubicación"><a href="index.php">' . icono("home") . ' Inicio</a>'
           . ($sup !== "" ? '<span>›</span><span>' . h($sup) . '</span>' : '') . '</nav>';
    echo '<div class="encabezado"><div>' . $migas . '<div class="titulo-fila"><h1>' . h($titulo) . '</h1>' . ayuda_html() . '</div></div>'
       . ($acciones !== "" ? '<div class="acciones-cab">' . $acciones . '</div>' : '')
       . '</div>';
}

/* -----------------------------------------------------
   Ayudas para préstamos y reservas
----------------------------------------------------- */

/** Condición SQL: ejemplar en servicio y sin préstamo ni reserva vigente. */
const SQL_EJEMPLAR_LIBRE = "ej.Activo = 1
    AND ej.Id_ejemplar NOT IN (" . SQL_PRESTADOS . ")
    AND ej.Id_ejemplar NOT IN (" . SQL_RESERVADOS . ")";

/** ¿Se puede prestar / reservar este ejemplar ahora mismo? */
function ejemplar_libre(int $id): bool
{
    return (bool)db_valor("SELECT COUNT(*) FROM Ejemplar ej WHERE ej.Id_ejemplar = ? AND " . SQL_EJEMPLAR_LIBRE, [$id]);
}

/** Ejemplares libres con su libro, para los selectores. */
function ejemplares_libres(): array
{
    return db_todos(
        "SELECT ej.Id_ejemplar, ej.Codigo_inventario, l.Titulo
         FROM Ejemplar ej JOIN Libro l ON l.Id_libro = ej.Id_libro
         WHERE l.Activo = 1 AND " . SQL_EJEMPLAR_LIBRE . "
         ORDER BY l.Titulo, ej.Codigo_inventario"
    );
}

/** Usuarios activos para los selectores. Con $solo_lectores solo salen los de rol "Usuario". */
function usuarios_activos(bool $solo_lectores = false): array
{
    return db_todos(
        "SELECT u.Id_usuario, u.Nombre, u.Apellidos, u.Matricula, u.Correo, r.Nombre AS rol
         FROM Usuario u JOIN Rol r ON r.Id_rol = u.Id_rol
         WHERE u.Activo = 1" . ($solo_lectores ? " AND LOWER(r.Nombre) = 'usuario'" : "") . "
         ORDER BY u.Nombre, u.Apellidos"
    );
}

function etiqueta_usuario(array $u): string
{
    $id = $u["Matricula"] ?: ($u["Correo"] ?: "");
    return nombre_usuario($u) . ($id !== "" ? " — " . $id : "") . " (" . $u["rol"] . ")";
}

function etiqueta_ejemplar(array $e): string
{
    return $e["Titulo"] . " · " . ($e["Codigo_inventario"] ?: "sin código") . " (#" . $e["Id_ejemplar"] . ")";
}

/** Máximo de devoluciones tardías por ciclo de 6 meses (ene–jun y jul–dic). */
const MAX_TARDIAS = 3;

/** Inicio y fin (exclusivo) del ciclo semestral en curso: ene–jun o jul–dic. */
function ciclo_actual(): array
{
    $hoy = (string)db_valor("SELECT CURDATE()");
    $y   = (int)substr($hoy, 0, 4);
    $m   = (int)substr($hoy, 5, 2);
    return $m <= 6
        ? ["inicio" => "$y-01-01", "fin" => "$y-07-01", "nombre" => "enero–junio $y", "vuelve" => "01-07-$y"]
        : ["inicio" => "$y-07-01", "fin" => ($y + 1) . "-01-01", "nombre" => "julio–diciembre $y", "vuelve" => "01-01-" . ($y + 1)];
}

/** Devoluciones tardías del usuario dentro del ciclo semestral en curso. */
function devoluciones_tardias(int $id_usuario): int
{
    $c = ciclo_actual();
    return (int)db_valor(
        "SELECT COUNT(*) FROM Prestamo
         WHERE Id_usuario = ? AND Fecha_devolucion IS NOT NULL AND Fecha_limite IS NOT NULL
           AND Fecha_devolucion > Fecha_limite AND (Estado IS NULL OR Estado <> 'Cancelado')
           AND Fecha_devolucion >= ? AND Fecha_devolucion < ?",
        [$id_usuario, $c["inicio"], $c["fin"]]
    );
}

/** Mensaje si el usuario está suspendido por devoluciones tardías (null si puede). */
function bloqueo_por_retrasos(int $id_usuario): ?string
{
    $n = devoluciones_tardias($id_usuario);
    if ($n < MAX_TARDIAS) {
        return null;
    }
    $c = ciclo_actual();
    return "Este usuario acumuló $n devoluciones tardías en el ciclo " . $c["nombre"]
        . " y no puede reservar ni pedir préstamos hasta el " . $c["vuelve"] . ".";
}

/** Mensaje si el usuario tiene un préstamo vencido sin devolver (null si no). Con préstamos en curso sí puede pedir más. */
function bloqueo_por_prestamo_abierto(int $id_usuario): ?string
{
    return db_valor("SELECT COUNT(*) FROM Prestamo WHERE Id_usuario = ? AND " . PRESTAMO_ABIERTO_SQL . " AND Fecha_limite IS NOT NULL AND Fecha_limite < CURRENT_TIMESTAMP", [$id_usuario])
        ? "Este usuario tiene un préstamo vencido sin devolver. Debe entregarlo antes de que se le registre otro."
        : null;
}

/** Préstamo sin devolver ni cancelar (para usar en WHERE sobre la tabla Prestamo). */
const PRESTAMO_ABIERTO_SQL = "Fecha_devolucion IS NULL AND (Estado IS NULL OR Estado NOT IN ('Devuelto','Cancelado'))";

/* -----------------------------------------------------
   Pestañas: tablas agrupadas dentro de una sección del menú
----------------------------------------------------- */

/** Roles que el sistema necesita para el login y la redirección (no se pueden borrar ni renombrar). */
function es_rol_base(?string $nombre): bool
{
    return in_array(rol_clave($nombre), array_keys(RUTAS_ROL), true);
}

/* -----------------------------------------------------
   ELIMINAR CON PROTECCIÓN
   Un dato no se puede eliminar mientras otros datos
   dependan de él (vínculos). El botón avisa por qué y
   el servidor lo vuelve a comprobar.
----------------------------------------------------- */

/* tabla, llave, artículo, [[tabla vinculada, columna, texto]] */
const ENTIDADES_BORRABLES = [
    "autor"     => ["Autor", "Id_autor", "este autor", [["Libro", "Id_autor", "libro(s)"]]],
    "categoria" => ["Categoria", "Id_categoria", "esta categoría", [["Categoria", "Id_categoria_padre", "subcategoría(s)"], ["Libro", "Id_categoria", "libro(s)"]]],
    "proveedor" => ["Proveedor_Donador", "Id_proveedor_donador", "este registro", [["Libro", "Id_proveedor_donador", "libro(s)"]]],
    "ubicacion" => ["Ubicacion", "Id_ubicacion", "esta ubicación", [["Ejemplar", "Id_ubicacion", "ejemplar(es)"]]],
    "sede"      => ["Sede", "Id_sede", "esta sede", [["Ubicacion", "Id_sede", "ubicación(es)"], ["Usuario", "Id_sede", "usuario(s)"]]],
    "rol"       => ["Rol", "Id_rol", "este rol", [["Usuario", "Id_rol", "usuario(s)"]]],
    "libro"     => ["Libro", "Id_libro", "este libro", [["Ejemplar", "Id_libro", "ejemplar(es)"]]],
    "ejemplar"  => ["Ejemplar", "Id_ejemplar", "este ejemplar", [["Prestamo", "Id_ejemplar", "préstamo(s)"], ["Reserva", "Id_ejemplar", "reserva(s)"]]],
    "usuario"   => ["Usuario", "Id_usuario", "este usuario", [["Prestamo", "Id_usuario", "préstamo(s)"], ["Reserva", "Id_usuario", "reserva(s)"]]],
];

/** Texto que explica por qué NO se puede eliminar; "" si está libre. */
function bloqueo_eliminar(string $entidad, int $id): string
{
    [$tabla, $pk, $art, $vinculos] = ENTIDADES_BORRABLES[$entidad];
    $partes = [];
    foreach ($vinculos as [$tv, $col, $txt]) {
        $n = (int)db_valor("SELECT COUNT(*) FROM $tv WHERE $col = ?", [$id]);
        if ($n > 0) {
            $partes[] = "$n $txt";
        }
    }
    if ($partes) {
        $que = ucfirst($art) . (str_starts_with($art, "esta") ? " está vinculada a " : " está vinculado a ") . implode(" y ", $partes) . ".";
        return "No se puede eliminar. " . $que . " Quita o reasigna esos datos primero"
             . (in_array($entidad, ["usuario", "libro", "ejemplar"], true) ? ", o desactívalo para que deje de usarse." : ".");
    }
    if ($entidad === "rol") {
        $n = (string)db_valor("SELECT Nombre FROM Rol WHERE Id_rol = ?", [$id]);
        if (function_exists("es_rol_base") && es_rol_base($n)) {
            return "No se puede eliminar. «$n» es un rol del sistema.";
        }
    }
    if ($entidad === "usuario" && function_exists("usuario_actual")) {
        $yo = usuario_actual();
        if ($yo && (int)$yo["Id_usuario"] === $id) {
            return "No se puede eliminar. Es tu propia cuenta.";
        }
    }
    return "";
}

/** Botón «Eliminar»: confirma si está libre; si tiene vínculos, explica por qué no se puede. */
function boton_eliminar(string $entidad, int $id, string $nombre = ""): string
{
    $art = ENTIDADES_BORRABLES[$entidad][2];
    $b   = bloqueo_eliminar($entidad, $id);
    $ref = $nombre !== "" ? "«" . $nombre . "»" : $art;
    $attr = $b !== ""
        ? 'data-bloqueado="' . h($b) . '"'
        : 'data-confirmar="' . h("¿Eliminar definitivamente $ref? Esta acción no se puede deshacer.") . '"';
    return '<form method="post" ' . $attr . '>' . campo_csrf()
         . '<input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="' . $id . '">'
         . '<button class="btn peq peligro' . ($b !== "" ? " bloqueado" : "") . '" type="submit">' . icono("trash") . ' Eliminar</button></form>';
}

/** Elimina en el servidor si no hay vínculos (usado por libros, ejemplares y usuarios). */
function eliminar_protegido(string $entidad, int $id): void
{
    [$tabla, $pk, $art] = ENTIDADES_BORRABLES[$entidad];
    if (!$id || !db_valor("SELECT COUNT(*) FROM $tabla WHERE $pk = ?", [$id])) {
        flash("error", ucfirst($art) . " ya no existe.");
        return;
    }
    $b = bloqueo_eliminar($entidad, $id);
    if ($b !== "") {
        flash("error", $b);
        return;
    }
    accion_segura(function () use ($entidad, $tabla, $pk, $id) {
        if ($entidad === "usuario") {
            db_ejecutar("DELETE FROM Recuperacion_clave WHERE Id_usuario = ?", [$id]);
        }
        db_ejecutar("DELETE FROM $tabla WHERE $pk = ?", [$id]);
    }, ucfirst(str_replace(["este ", "esta "], "", $art)) . " eliminado.");
}
