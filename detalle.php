<?php
/* Detalle del libro. Con ?modal=1 devuelve solo el contenido (para la ventana emergente). */
require_once __DIR__ . "/includes/funciones.php";

$libro = libro_detalle(get_int("id"));
$es_modal = get_int("modal") === 1;

if (!$libro) {
    http_response_code(404);
}

ob_start();
if (!$libro): ?>
    <div class="vacio"><b>?</b><h2>Libro no encontrado</h2><p>Puede que ya no forme parte del catálogo.</p><a href="index.php">Volver al catálogo</a></div>
<?php else:
    $autor = nombre_autor($libro["autor_nombre"], $libro["autor_apellido"]);
    $relacionados = buscar_libros(["sub" => (int)$libro["sub_id"], "excluir" => $libro["Id_libro"]], "disponibles", 6);
?>
    <article class="detalle">
        <div class="detalle-cab">
            <?= portada($libro, true) ?>
            <div>
                <small class="ruta">
                    <a href="index.php?cat=<?= (int)$libro["padre_id"] ?>"><?= h($libro["padre"]) ?></a> ›
                    <a href="index.php?cat=<?= (int)$libro["padre_id"] ?>&amp;sub=<?= (int)$libro["sub_id"] ?>"><?= h($libro["subcategoria"]) ?></a>
                </small>
                <h2><?= h($libro["Titulo"]) ?></h2>
                <p class="autor">
                    <?php if ($libro["Id_autor"]): ?>
                        <a href="index.php?autor=<?= (int)$libro["Id_autor"] ?>"><?= h($autor) ?></a>
                    <?php else: ?><?= h($autor) ?><?php endif; ?>
                    <?= $libro["autor_nacionalidad"] ? "<span> · " . h($libro["autor_nacionalidad"]) . "</span>" : "" ?>
                </p>
                <div class="disp-grande <?= $libro["disponibles"] ? "si" : "no" ?>">
                    <b><?= $libro["disponibles"] ?></b> de <?= $libro["total"] ?> ejemplares disponibles
                </div>
            </div>
        </div>

        <dl class="datos">
            <div><dt>ISBN</dt><dd><?= h($libro["ISBN"] ?: "—") ?></dd></div>
            <div><dt>Editorial</dt><dd><?= h($libro["Editorial"] ?: "—") ?></dd></div>
            <div><dt>Publicación</dt><dd><?= h(fecha_publicacion($libro["Fecha_publicacion"])) ?></dd></div>
            <div><dt>Páginas</dt><dd><?= $libro["Numero_paginas"] ? numero((int)$libro["Numero_paginas"]) : "—" ?></dd></div>
            <div><dt>Idioma</dt><dd><?= h($libro["Idioma"] ?: "—") ?></dd></div>
            <div><dt>País</dt><dd><?= h($libro["Pais_editorial"] ?: "—") ?></dd></div>
        </dl>

        <?php if ($libro["Descripcion"]): ?>
            <p class="desc"><?= nl2br(h($libro["Descripcion"])) ?></p>
        <?php endif; ?>

        <h3>Dónde encontrarlo</h3>
        <div class="ejemplares">
            <?php foreach ($libro["ejemplares"] as $e): ?>
                <div class="ej <?= $e["disponibilidad"] ?>">
                    <span class="ej-cod"><?= h($e["Codigo_inventario"] ?: "Sin código") ?></span>
                    <span class="ej-ubi">Sección <b><?= h($e["Seccion"]) ?></b> · Estante <b><?= h($e["Estante"]) ?></b></span>
                    <span class="ej-est"><?= ["disponible" => "Disponible", "prestado" => "Prestado", "reservado" => "Reservado", "inactivo" => "Fuera de servicio"][$e["disponibilidad"]] ?></span>
                </div>
            <?php endforeach; ?>
            <?php if (!$libro["ejemplares"]): ?><p class="tenue">Sin ejemplares registrados.</p><?php endif; ?>
        </div>

        <?php if ($relacionados): ?>
            <h3>Más en <?= h($libro["subcategoria"]) ?></h3>
            <div class="relacionados">
                <?php foreach ($relacionados as $r): ?>
                    <a href="detalle.php?id=<?= (int)$r["Id_libro"] ?>" data-modal="<?= (int)$r["Id_libro"] ?>">
                        <?= portada($r) ?>
                        <span><?= h($r["Titulo"]) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
<?php endif;
$contenido = ob_get_clean();

if ($es_modal) {
    echo $contenido;
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($libro["Titulo"] ?? "Libro no encontrado") ?> · Biblioteca UESAA</title>
<link rel="icon" type="image/svg+xml" href="assets/logo.svg">
<link rel="stylesheet" href="assets/estilo.css">
</head>
<body class="pagina-detalle">
<header class="top">
    <a class="marca" href="index.php">
        <span class="logo"><img src="assets/logo.svg" alt="Biblioteca UESAA"></span>
        <span><b>Biblioteca UESAA</b><small>Catálogo en línea</small></span>
    </a>
    <a class="volver" href="index.php">← Volver al catálogo</a>
</header>
<main class="solo"><?= $contenido ?></main>
<script src="assets/app.js"></script>
</body>
</html>
