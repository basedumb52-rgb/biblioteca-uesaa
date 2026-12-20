<?php
/* =====================================================
   MODELO A · NOCTURNO
   Catálogo oscuro con barra lateral de categorías y
   detalle del libro en una ventana emergente.
===================================================== */
require_once __DIR__ . "/includes/auth.php";   // incluye funciones.php
$usr = usuario_actual();

$f       = filtros_get();
$orden   = array_key_exists(get_txt("orden"), ORDENES) ? get_txt("orden") : "categoria";
$por_pag = 24;

$total   = contar_libros($f);
$paginas = max(1, (int)ceil($total / $por_pag));
$pagina  = min(get_int("pag", 1), $paginas);
$libros  = buscar_libros($f, $orden, $por_pag, ($pagina - 1) * $por_pag);

$padres  = categorias_padre();
$subs    = subcategorias();
$idiomas = idiomas();
$res     = resumen_acervo();

$hijas = [];
foreach ($subs as $s) {
    $hijas[(int)$s["Id_categoria_padre"]][] = $s;
}

$titulo = "Todo el acervo";
foreach ($padres as $p) {
    if ((int)$p["Id_categoria"] === $f["cat"]) {
        $titulo = $p["Nombre"];
    }
}
foreach ($subs as $s) {
    if ((int)$s["Id_categoria"] === $f["sub"]) {
        $titulo .= " · " . $s["Nombre"];
    }
}
if ($f["autor"]) {
    $a = db_uno("SELECT Nombre, Apellido FROM Autor WHERE Id_autor = ?", [$f["autor"]]);
    if ($a) {
        $titulo = "Obras de " . nombre_autor($a["Nombre"], $a["Apellido"]);
    }
}
if ($f["q"] !== "") {
    $titulo = "Resultados para “" . $f["q"] . "”";
}

$placeholders = [
    "todo"        => "Título, autor, ISBN, editorial, descripción o código…",
    "titulo"      => "Escribe el título del libro…",
    "autor"       => "Escribe el nombre o apellido del autor…",
    "isbn"        => "Escribe el ISBN, por ejemplo 978…",
    "editorial"   => "Escribe el nombre de la editorial…",
    "descripcion" => "Escribe palabras que aparezcan en la descripción…",
    "codigo"      => "Escribe el código de inventario del ejemplar…",
];

$hay_filtros = $f["q"] !== "" || $f["cat"] || $f["autor"] || $f["idioma"] !== "" || $f["disp"] || $f["desde"] || $f["hasta"];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($titulo) ?> · Biblioteca UESAA</title>
<link rel="icon" type="image/svg+xml" href="assets/logo.svg">
<link rel="stylesheet" href="assets/estilo.css?v=<?= filemtime(__DIR__ . "/assets/estilo.css") ?>">
</head>
<body>

<header class="top">
    <button class="menu-btn" type="button" id="abrirMenu" aria-label="Abrir categorías">☰</button>
    <a class="marca" href="index.php">
        <span class="logo"><img src="assets/logo.svg" alt="Biblioteca UESAA"></span>
        <span><b>Biblioteca UESAA</b><small>Catálogo en línea</small></span>
    </a>
    <div class="top-der">
        <a class="volver" href="#contenido">Ver catálogo ↓</a>
        <?php if ($usr): ?>
            <a class="btn-acceso" href="<?= h(ruta_por_rol($usr)) ?>">Mi panel</a>
        <?php else: ?>
            <a class="btn-acceso" href="login.php"><?= icono("log-in") ?> Iniciar sesión</a>
        <?php endif; ?>
    </div>
</header>

<!-- Información inicial + buscador -->
<section class="hero" id="inicio">
    <div class="hero-fondo" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="hero-in">
        <small class="hero-sup">Universidad Mexiquense del Bicentenario</small>
        <h1>Encuentra tu próximo libro</h1>
        <p>Consulta el acervo de la Biblioteca UESAA: busca por título, autor, ISBN, editorial, descripción o código de inventario y revisa en qué sección y estante se encuentra.</p>

        <form class="buscar" action="index.php#contenido" method="get" role="search">
            <input type="search" name="q" value="<?= h($f["q"]) ?>" placeholder="<?= h($placeholders[$f["campo"]] ?? $placeholders["todo"]) ?>" aria-label="Buscar" id="buscarTexto">
            <select name="campo" aria-label="Buscar en" id="buscarCampo">
                <?php foreach (CAMPOS_BUSQUEDA as $k => $t): ?>
                    <option value="<?= $k ?>" data-ph="<?= h($placeholders[$k] ?? "") ?>"<?= $f["campo"] === $k ? " selected" : "" ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Buscar</button>
        </form>

        <div class="mini-stats hero-stats">
            <div><b data-cuenta="<?= (int)$res["libros"] ?>"><?= numero((int)$res["libros"]) ?></b><span>libros</span></div>
            <div><b data-cuenta="<?= (int)$res["ejemplares"] ?>"><?= numero((int)$res["ejemplares"]) ?></b><span>ejemplares</span></div>
            <div><b data-cuenta="<?= (int)$res["disponibles"] ?>"><?= numero((int)$res["disponibles"]) ?></b><span>disponibles</span></div>
            <div><b data-cuenta="<?= (int)$res["autores"] ?>"><?= numero((int)$res["autores"]) ?></b><span>autores</span></div>
        </div>

        <a class="hero-scroll" href="#contenido">Desliza para explorar <span>↓</span></a>
    </div>
</section>

<!-- Todo lo demás: categorías, filtros y resultados -->
<div class="layout">

    <aside class="lateral" id="lateral">
        <div class="lateral-cab">
            <b>Explorar</b>
            <button type="button" id="cerrarMenu" aria-label="Cerrar">✕</button>
        </div>

        <nav class="arbol" aria-label="Categorías">
            <a href="<?= h(url_con("index.php", ["cat" => null, "sub" => null])) ?>" class="raiz<?= !$f["cat"] ? " on" : "" ?>">
                <span>Todo el acervo</span><em><?= numero((int)$res["libros"]) ?></em>
            </a>
            <?php foreach ($padres as $p):
                $pid = (int)$p["Id_categoria"]; ?>
                <details<?= $f["cat"] === $pid ? " open" : "" ?>>
                    <summary class="<?= tema_categoria($p["Nombre"]) ?>">
                        <i></i><span><?= h($p["Nombre"]) ?></span><em><?= numero((int)$p["libros"]) ?></em>
                    </summary>
                    <a href="<?= h(url_con("index.php", ["cat" => $pid, "sub" => null])) ?>" class="<?= $f["cat"] === $pid && !$f["sub"] ? "on" : "" ?>">
                        <span>Ver todo</span>
                    </a>
                    <?php foreach ($hijas[$pid] ?? [] as $s): ?>
                        <a href="<?= h(url_con("index.php", ["cat" => $pid, "sub" => (int)$s["Id_categoria"]])) ?>" class="<?= $f["sub"] === (int)$s["Id_categoria"] ? "on" : "" ?>">
                            <span><?= h($s["Nombre"]) ?></span><em><?= (int)$s["libros"] ?></em>
                        </a>
                    <?php endforeach; ?>
                </details>
            <?php endforeach; ?>
        </nav>

        <form class="filtros" method="get" action="index.php#contenido" id="filtros">
            <?php foreach (["q", "campo", "cat", "sub", "autor"] as $k):
                if (!empty($f[$k]) && !($k === "campo" && $f[$k] === "todo")): ?>
                <input type="hidden" name="<?= $k ?>" value="<?= h($f[$k]) ?>">
            <?php endif; endforeach; ?>

            <label>Ordenar
                <select name="orden" data-auto>
                    <?php foreach (ORDENES as $k => $t): ?>
                        <option value="<?= $k ?>"<?= $orden === $k ? " selected" : "" ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Idioma
                <select name="idioma" data-auto>
                    <option value="">Todos</option>
                    <?php foreach ($idiomas as $i): ?>
                        <option value="<?= h($i["Idioma"]) ?>"<?= mb_strtolower($f["idioma"]) === mb_strtolower($i["Idioma"]) ? " selected" : "" ?>><?= h($i["Idioma"]) ?> (<?= (int)$i["libros"] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="anios">
                <label>Desde<input type="number" name="desde" min="1800" max="2100" value="<?= $f["desde"] ?: "" ?>" placeholder="Año"></label>
                <label>Hasta<input type="number" name="hasta" min="1800" max="2100" value="<?= $f["hasta"] ?: "" ?>" placeholder="Año"></label>
            </div>
            <label class="switch">
                <input type="checkbox" name="disp" value="1" data-auto<?= $f["disp"] ? " checked" : "" ?>>
                <span></span> Solo disponibles
            </label>
            <button type="submit">Aplicar filtros</button>
            <?php if ($hay_filtros): ?><a class="limpiar" href="index.php">Limpiar todo</a><?php endif; ?>
        </form>

    </aside>
    <div class="velo" id="velo"></div>

    <main class="principal" id="contenido">
        <div class="encabezado">
            <div>
                <small><?= $total ? "Mostrando " . numero(($pagina - 1) * $por_pag + 1) . "–" . numero(min($pagina * $por_pag, $total)) . " de " . numero($total) : "Sin resultados" ?></small>
                <h1><?= h($titulo) ?></h1>
            </div>
            <?php if ($f["disp"] || $f["idioma"] || $f["desde"] || $f["hasta"]): ?>
            <div class="etiquetas">
                <?php if ($f["disp"]): ?><a href="<?= h(url_con("index.php", ["disp" => null])) ?>">Disponibles ✕</a><?php endif; ?>
                <?php if ($f["idioma"]): ?><a href="<?= h(url_con("index.php", ["idioma" => null])) ?>"><?= h($f["idioma"]) ?> ✕</a><?php endif; ?>
                <?php if ($f["desde"] || $f["hasta"]): ?><a href="<?= h(url_con("index.php", ["desde" => null, "hasta" => null])) ?>"><?= ($f["desde"] ?: "…") . "–" . ($f["hasta"] ?: "…") ?> ✕</a><?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!$libros): ?>
            <div class="vacio">
                <b>∅</b>
                <h2>No hay libros con esos criterios</h2>
                <p>Prueba con menos palabras o quita algún filtro.</p>
                <a href="index.php">Ver todo el acervo</a>
            </div>
        <?php else: ?>
            <div class="rejilla">
                <?php foreach ($libros as $l):
                    $autor = nombre_autor($l["autor_nombre"], $l["autor_apellido"]);
                    $hay = (int)$l["disponibles"] > 0; ?>
                    <a class="ficha" href="detalle.php?id=<?= (int)$l["Id_libro"] ?>" data-modal="<?= (int)$l["Id_libro"] ?>">
                        <?= portada($l) ?>
                        <div class="ficha-info">
                            <span class="punto <?= (int)$l["total"] === 0 ? "gris" : ($hay ? "si" : "no") ?>">
                                <?= (int)$l["total"] === 0 ? "Sin ejemplares" : ($hay ? $l["disponibles"] . " de " . $l["total"] . " disponibles" : "No disponible") ?>
                            </span>
                            <h3><?= h($l["Titulo"]) ?></h3>
                            <p><?= h($autor) ?></p>
                            <small><?= h($l["subcategoria"]) ?><?= anio($l["Fecha_publicacion"]) ? " · " . anio($l["Fecha_publicacion"]) : "" ?></small>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($paginas > 1):
                $ini = max(1, $pagina - 2);
                $fin = min($paginas, $pagina + 2); ?>
            <nav class="paginas" aria-label="Páginas">
                <?php if ($pagina > 1): ?><a href="<?= h(url_con("index.php", ["pag" => $pagina - 1], "contenido")) ?>">← Anterior</a><?php endif; ?>
                <?php if ($ini > 1): ?><a href="<?= h(url_con("index.php", ["pag" => 1], "contenido")) ?>">1</a><?php if ($ini > 2): ?><span>…</span><?php endif; ?><?php endif; ?>
                <?php for ($i = $ini; $i <= $fin; $i++): ?>
                    <?php if ($i === $pagina): ?><span class="on"><?= $i ?></span><?php else: ?><a href="<?= h(url_con("index.php", ["pag" => $i], "contenido")) ?>"><?= $i ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ($fin < $paginas): ?><?php if ($fin < $paginas - 1): ?><span>…</span><?php endif; ?><a href="<?= h(url_con("index.php", ["pag" => $paginas], "contenido")) ?>"><?= $paginas ?></a><?php endif; ?>
                <?php if ($pagina < $paginas): ?><a href="<?= h(url_con("index.php", ["pag" => $pagina + 1], "contenido")) ?>">Siguiente →</a><?php endif; ?>
            </nav>
            <?php endif; ?>
        <?php endif; ?>

        <footer class="pie">Biblioteca UESAA · Universidad Mexiquense del Bicentenario · Consulta pública</footer>
    </main>
</div>

<dialog class="modal" id="modal" aria-label="Detalle del libro">
    <button class="modal-cerrar" type="button" id="cerrarModal" aria-label="Cerrar">✕</button>
    <div id="modalCuerpo"></div>
</dialog>

<script src="assets/app.js?v=<?= filemtime(__DIR__ . "/assets/app.js") ?>"></script>
</body>
</html>
