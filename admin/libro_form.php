<?php
/* Administración · Libro (alta y edición). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();

$id    = get_int("id");
$libro = null;
if ($id) {
    $libro = db_uno("SELECT * FROM Libro WHERE Id_libro = ?", [$id]);
    if (!$libro) {
        flash("error", "Ese libro no existe.");
        redirigir("libros.php");
    }
}

/* Valores del formulario */
$d = [
    "Titulo" => "", "ISBN" => "", "Fecha_publicacion" => "", "Numero_paginas" => "", "Descripcion" => "",
    "Imagen_libro" => "", "Idioma" => "Español", "Costo_adquisicion" => "", "Editorial" => "",
    "Pais_editorial" => "", "Estado" => "Disponible", "Observaciones" => "", "Activo" => 1,
    "Id_autor" => "", "Id_proveedor_donador" => "", "Id_categoria" => "",
];
if ($libro) {
    foreach ($d as $k => $_) {
        $d[$k] = $libro[$k] ?? "";
    }
}
$autor_nombre = $autor_apellido = "";
$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigir_post_csrf();

    foreach (["Titulo" => 255, "ISBN" => 30, "Idioma" => 50, "Editorial" => 150, "Pais_editorial" => 100, "Estado" => 50, "Imagen_libro" => 255] as $k => $max) {
        $d[$k] = post_txt($k, $max);
    }
    $d["Descripcion"]       = post_txt("Descripcion", 5000);
    $d["Observaciones"]     = post_txt("Observaciones", 2000);
    $d["Fecha_publicacion"] = post_txt("Fecha_publicacion", 10);
    $d["Numero_paginas"]    = post_txt("paginas_libro", 6);
    $d["Costo_adquisicion"] = str_replace(",", ".", post_txt("Costo_adquisicion", 12));
    $d["Id_autor"]              = post_int("Id_autor") ?: "";
    $d["Id_proveedor_donador"]  = post_int("Id_proveedor_donador") ?: "";
    $d["Id_categoria"]          = post_int("Id_categoria") ?: "";
    $d["Activo"]            = isset($_POST["Activo"]) ? 1 : 0;
    $autor_nombre   = post_txt("autor_nombre", 150);
    $autor_apellido = post_txt("autor_apellido", 150);

    if ($d["Titulo"] === "") {
        $errores[] = "El título es obligatorio.";
    }
    if ($d["ISBN"] !== "" && !preg_match('/^[0-9-]+$/', $d["ISBN"])) {
        $errores[] = "El ISBN solo puede llevar números y guiones (por ejemplo 978-607-15-1234-5).";
    }
    if ($d["Fecha_publicacion"] !== "" && !fecha_ok($d["Fecha_publicacion"])) {
        $errores[] = "La fecha de publicación no es válida.";
    }
    if ($d["Numero_paginas"] !== "" && !ctype_digit($d["Numero_paginas"])) {
        $errores[] = "El número de páginas debe ser un entero.";
    }
    if ($d["Costo_adquisicion"] !== "" && (!is_numeric($d["Costo_adquisicion"]) || (float)$d["Costo_adquisicion"] < 0)) {
        $errores[] = "El costo debe ser un número positivo.";
    }
    if (!$d["Id_categoria"] || !db_valor("SELECT COUNT(*) FROM Categoria WHERE Id_categoria = ?", [$d["Id_categoria"]])) {
        $errores[] = "Elige una categoría.";
    }
    if ($d["Id_autor"] && !db_valor("SELECT COUNT(*) FROM Autor WHERE Id_autor = ?", [$d["Id_autor"]])) {
        $errores[] = "El autor elegido no existe.";
    }
    if ($d["Id_proveedor_donador"] && !db_valor("SELECT COUNT(*) FROM Proveedor_Donador WHERE Id_proveedor_donador = ?", [$d["Id_proveedor_donador"]])) {
        $errores[] = "El proveedor elegido no existe.";
    }

    if (!$errores) {
        $nul = fn($v) => ($v === "" || $v === null) ? null : $v;
        try {
            db_transaccion(function () use (&$d, $id, $autor_nombre, $autor_apellido, $nul) {
                // Autor nuevo (tiene prioridad sobre el elegido en la lista)
                if ($autor_nombre !== "" || $autor_apellido !== "") {
                    $existe = db_valor(
                        "SELECT Id_autor FROM Autor WHERE Nombre <=> ? AND Apellido <=> ? LIMIT 1",
                        [$nul($autor_nombre), $nul($autor_apellido)]
                    );
                    if (!$existe) {
                        db_ejecutar("INSERT INTO Autor (Nombre, Apellido) VALUES (?, ?)", [$nul($autor_nombre), $nul($autor_apellido)]);
                        $existe = db_ultimo_id();
                    }
                    $d["Id_autor"] = (int)$existe;
                }

                $valores = [
                    $d["Titulo"], $nul($d["ISBN"]), $nul($d["Fecha_publicacion"]), $nul($d["Numero_paginas"]),
                    $nul($d["Descripcion"]), $nul($d["Imagen_libro"]), $nul($d["Idioma"]), $nul($d["Costo_adquisicion"]),
                    $nul($d["Editorial"]), $nul($d["Pais_editorial"]), $nul($d["Estado"]), $nul($d["Observaciones"]),
                    (int)$d["Activo"], $nul($d["Id_autor"] === "" ? null : (int)$d["Id_autor"]),
                    $nul($d["Id_proveedor_donador"] === "" ? null : (int)$d["Id_proveedor_donador"]), (int)$d["Id_categoria"],
                ];

                if ($id) {
                    db_ejecutar(
                        "UPDATE Libro SET Titulo = ?, ISBN = ?, Fecha_publicacion = ?, Numero_paginas = ?, Descripcion = ?,
                                Imagen_libro = ?, Idioma = ?, Costo_adquisicion = ?, Editorial = ?, Pais_editorial = ?,
                                Estado = ?, Observaciones = ?, Activo = ?, Id_autor = ?, Id_proveedor_donador = ?, Id_categoria = ?
                         WHERE Id_libro = ?",
                        array_merge($valores, [$id])
                    );
                } else {
                    db_ejecutar(
                        "INSERT INTO Libro (Titulo, ISBN, Fecha_publicacion, Numero_paginas, Descripcion, Imagen_libro, Idioma,
                                Costo_adquisicion, Editorial, Pais_editorial, Estado, Observaciones, Activo, Id_autor,
                                Id_proveedor_donador, Id_categoria, Fecha_registro)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE())",
                        $valores
                    );
                }
            });
            flash("ok", $id ? "Libro actualizado." : "Libro agregado al catálogo.");
            redirigir("libros.php");
        } catch (mysqli_sql_exception $e) {
            $errores[] = "No se pudo guardar: " . $e->getMessage();
        }
    }
}

/* Listas para los selectores */
$autores = db_todos("SELECT Id_autor, Nombre, Apellido FROM Autor ORDER BY Apellido, Nombre");
$provs   = db_todos("SELECT Id_proveedor_donador, Nombre, Tipo FROM Proveedor_Donador WHERE Activo = 1 OR Id_proveedor_donador = ? ORDER BY Nombre", [(int)$d["Id_proveedor_donador"]]);
$cats    = db_todos("SELECT Id_categoria, Nombre, Id_categoria_padre FROM Categoria WHERE Activo = 1 OR Id_categoria = ? ORDER BY Nombre", [(int)$d["Id_categoria"]]);
$idiomas = array_column(idiomas(), "Idioma");

$padres = [];
$hijas  = [];
foreach ($cats as $c) {
    if ($c["Id_categoria_padre"] === null) {
        $padres[(int)$c["Id_categoria"]] = $c["Nombre"];
    } else {
        $hijas[(int)$c["Id_categoria_padre"]][] = $c;
    }
}

admin_cabecera($usr, "libros", $id ? "Editar libro" : "Nuevo libro");
admin_titulo($id ? "Libro #" . $id : "Catálogo", $id ? "Editar libro" : "Nuevo libro", '<a class="btn sec" href="libros.php">' . icono("arrow-left") . ' Volver a libros</a>');
?>

<?php if ($errores): ?>
    <ul class="lista-err"><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="form-adm" method="post" action="<?= $id ? "libro_form.php?id=" . $id : "libro_form.php" ?>" autocomplete="off"<?= $id ? ' data-actualizar="1"' : "" ?>>
    <?= campo_csrf() ?>

    <h2>Datos del libro</h2>
    <label class="campo ancho">Título *
        <input type="text" name="Titulo" value="<?= h($d["Titulo"]) ?>" maxlength="255" required autofocus>
        <small>Tal como aparece en la portada del libro.</small>
    </label>
    <label class="campo">ISBN
        <input type="text" name="ISBN" value="<?= h($d["ISBN"]) ?>" maxlength="30" inputmode="numeric" pattern="[0-9\-]*" data-solo="numguion" placeholder="978-607-15-1234-5" title="Solo números y guiones" autocomplete="off">
        <small>Solo números y guiones, p. ej. 978-607-15-1234-5.</small>
    </label>
    <label class="campo">Editorial
        <input type="text" name="Editorial" value="<?= h($d["Editorial"]) ?>" maxlength="150">
        <small>Casa editorial. Ej.: Fondo de Cultura Económica.</small>
    </label>
    <label class="campo">Fecha de publicación
        <input type="date" name="Fecha_publicacion" value="<?= h($d["Fecha_publicacion"]) ?>">
        <small>Opcional. Escríbela como DD-MM-AAAA (ej. 25-12-2026) o elige en el calendario.</small>
    </label>
    <label class="campo">País de la editorial
        <input type="text" name="Pais_editorial" value="<?= h($d["Pais_editorial"]) ?>" maxlength="100">
        <small>País donde se publicó.</small>
    </label>
    <label class="campo">Total de páginas
        <input type="text" name="paginas_libro" id="paginas_libro" value="<?= h($d["Numero_paginas"]) ?>" maxlength="5" inputmode="numeric" pattern="[0-9]{1,5}" data-solo="numeros" autocomplete="off" title="Solo números enteros">
        <small>Solo números enteros. Ej.: 320.</small>
    </label>
    <label class="campo">Idioma
        <input type="text" name="Idioma" value="<?= h($d["Idioma"]) ?>" maxlength="50" list="lista-idiomas">
        <datalist id="lista-idiomas"><?php foreach ($idiomas as $i): ?><option value="<?= h($i) ?>"><?php endforeach; ?></datalist>
        <small>Idioma principal del libro. Ej.: Español.</small>
    </label>
    <label class="campo ancho">Descripción
        <textarea name="Descripcion" maxlength="5000"><?= h($d["Descripcion"]) ?></textarea>
        <small>Esta descripción se muestra en el detalle del libro y se puede buscar desde el catálogo.</small>
    </label>

    <h2>Clasificación</h2>
    <label class="campo ancho">Categoría *
        <select name="Id_categoria" required>
            <option value="">— Elige una categoría —</option>
            <?php foreach ($padres as $pid => $pnombre):
                $subs = $hijas[$pid] ?? []; ?>
                <?php if ($subs): ?>
                    <optgroup label="<?= h($pnombre) ?>">
                        <?php foreach ($subs as $s): ?>
                            <option value="<?= (int)$s["Id_categoria"] ?>"<?= sel($d["Id_categoria"], $s["Id_categoria"]) ?>><?= h($s["Nombre"]) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php else: ?>
                    <option value="<?= $pid ?>"<?= sel($d["Id_categoria"], $pid) ?>><?= h($pnombre) ?></option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
        <small>Categoría del libro (elige la más específica).</small>
    </label>

    <h2>Autor</h2>
    <div class="campo">
        <label for="Id_autor" style="display:contents">Autor registrado</label>
        <input class="filtro-lista" type="search" data-filtrar="Id_autor" placeholder="Escribe para filtrar la lista…" aria-label="Filtrar autores">
        <select name="Id_autor" id="Id_autor">
            <option value="">— Sin autor —</option>
            <?php foreach ($autores as $a):
                $nombre = trim(($a["Apellido"] ?? "") . ($a["Apellido"] && $a["Nombre"] ? ", " : "") . ($a["Nombre"] ?? "")); ?>
                <option value="<?= (int)$a["Id_autor"] ?>"<?= sel($d["Id_autor"], $a["Id_autor"]) ?>><?= h($nombre ?: "Autor #" . $a["Id_autor"]) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <span>¿El autor no está en la lista? Agrégalo</span>
        <input type="text" name="autor_nombre" value="<?= h($autor_nombre) ?>" placeholder="Nombre" maxlength="150" style="margin-bottom:8px">
        <input type="text" name="autor_apellido" value="<?= h($autor_apellido) ?>" placeholder="Apellido" maxlength="150">
        <small>Si llenas esto, se usa en lugar del autor elegido.</small>
    </div>

    <h2>Adquisición y estado</h2>
    <label class="campo">Costo de adquisición
        <input type="text" inputmode="decimal" name="Costo_adquisicion" value="<?= h($d["Costo_adquisicion"]) ?>" placeholder="0.00">
        <small>En pesos, con punto decimal. Ej.: 249.90</small>
    </label>
    <label class="campo">Proveedor / donador
        <select name="Id_proveedor_donador">
            <option value="">— Ninguno —</option>
            <?php foreach ($provs as $p): ?>
                <option value="<?= (int)$p["Id_proveedor_donador"] ?>"<?= sel($d["Id_proveedor_donador"], $p["Id_proveedor_donador"]) ?>><?= h($p["Nombre"]) ?><?= $p["Tipo"] ? " (" . h($p["Tipo"]) . ")" : "" ?></option>
            <?php endforeach; ?>
        </select>
        <small>Opcional. Quién lo vendió o donó.</small>
    </label>
    <label class="campo">Estado del libro
        <input type="text" name="Estado" value="<?= h($d["Estado"]) ?>" maxlength="50">
        <small>Condición del libro. Ej.: Disponible.</small>
    </label>
    <label class="campo">Imagen de portada (ruta o URL)
        <input type="text" name="Imagen_libro" value="<?= h($d["Imagen_libro"]) ?>" maxlength="255" placeholder="Opcional">
        <small>Opcional. Dirección web (URL) de la portada, o la ruta de la imagen.</small>
    </label>
    <label class="campo ancho">Observaciones
        <textarea name="Observaciones" maxlength="2000" style="min-height:80px"><?= h($d["Observaciones"]) ?></textarea>
        <small>Notas internas sobre este libro. Opcional.</small>
    </label>
    <label class="check ancho"><input type="checkbox" name="Activo" value="1"<?= $d["Activo"] ? " checked" : "" ?>> Visible en el catálogo público</label>

    <div class="form-pie">
        <button class="btn" type="submit"><?= $id ? "Guardar cambios" : "Agregar libro" ?></button>
        <a class="btn sec" href="libros.php"><?= icono("x") ?> Cancelar</a>
        <?php if ($id): ?><a class="btn sec" href="ejemplares.php?libro=<?= $id ?>" style="margin-left:auto">Ver ejemplares</a><?php endif; ?>
    </div>
</form>

<?php admin_pie();
