<?php
/* =====================================================
   AYUDA PARA PERSONAS NUEVAS
   - Recuadro «¿Para qué sirve esta pantalla?» (se pone solo)
   - Descripción corta de cada opción del menú
   - Significado de cada estado (al pasar el cursor)
   - Textos de la página «Ayuda»
===================================================== */

/* Palabras que se usan en toda la página, explicadas sin tecnicismos. */
const AYUDA_GLOSARIO = [
    "Libro"      => "La obra en sí (título, autor, categoría). Un libro puede tener varias copias físicas.",
    "Ejemplar"   => "Una copia física de un libro, con su propio código. Es lo que realmente se presta.",
    "Ubicación"  => "El lugar exacto donde está guardado un ejemplar: sección y estante dentro de una sede.",
    "Sede"       => "Cada edificio o biblioteca física donde hay libros.",
    "Proveedor"  => "Quien vende libros a la biblioteca. Un donador es quien los regala.",
    "Préstamo"   => "Un ejemplar que sale con un lector y debe devolverse antes de la fecha límite.",
    "Reserva"    => "Apartar un libro para recogerlo después. El personal debe aceptarla.",
    "Rol"        => "El tipo de cuenta: define qué puede hacer cada persona en la página.",
    "Ciclo"      => "Cada semestre: de enero a junio y de julio a diciembre.",
    "Bitácora"   => "El historial de todo lo que se hace en la página: quién, qué y cuándo.",
];

/* Qué significa cada estado que aparece en las etiquetas de colores. */
const AYUDA_ESTADOS = [
    // Ejemplares
    "Disponible"        => "Está en la biblioteca y se puede prestar o reservar.",
    "Prestado"          => "Alguien lo tiene en préstamo. Vuelve a estar disponible cuando lo devuelva.",
    "Reservado"         => "Está apartado para un lector que lo recogerá pronto.",
    "Fuera de servicio" => "Este ejemplar no se presta (dañado, perdido o retirado).",
    // Préstamos
    "En curso"          => "El libro está con el lector y todavía está dentro del plazo.",
    "Vencido"           => "Pasó la fecha límite y el libro aún no se devuelve.",
    "Devuelto"          => "El libro ya se regresó.",
    "Devuelto a tiempo" => "El libro se regresó antes o el mismo día de la fecha límite.",
    "Devuelto tarde"    => "El libro se regresó después de la fecha límite. Tres así en un ciclo bloquean nuevos préstamos y reservas.",
    "Cancelado"         => "El préstamo se anuló y ya no cuenta.",
    // Reservas
    "Por revisar"       => "El lector la pidió y el personal todavía debe aceptarla o rechazarla.",
    "En revisión"       => "Tu reserva ya la recibió el personal, pero aún no la han aceptado ni rechazado.",
    "Aceptada"          => "Se aprobó. Pasa a la biblioteca antes de que venza para recoger el libro.",
    "Vencida"           => "No se recogió a tiempo y ya no sirve.",
    "Atendida"          => "El libro ya se entregó y la reserva se convirtió en préstamo.",
    "Entregada"         => "El libro ya se te entregó; ahora aparece en Mis préstamos.",
    "Rechazada"         => "El personal no aprobó la solicitud.",
    "Cancelada"         => "La reserva se anuló y ya no cuenta.",
    // Cuentas y otros
    "Activo"            => "Puede usar la página con normalidad.",
    "Inactivo"          => "Está desactivado: no puede iniciar sesión.",
    "Activa"            => "Está en uso y aparece en las listas para elegir.",
    "Inactiva"          => "Está oculta: no aparece al elegir, pero se conserva el historial.",
    "Pendiente"         => "Espera a que alguien del personal la atienda.",
    "Aprobada"          => "Se aceptó; la persona ya puede usar su cuenta.",
    "Descartada"        => "Se cerró sin necesidad de hacer nada más.",
    "Correcto"          => "La acción se realizó bien.",
    "Fallido"           => "La acción se intentó pero no se pudo completar.",
    "Recoger reserva"   => "Hoy toca entregar al lector el libro que reservó.",
    "Devolver"          => "Hoy vence este préstamo: hay que devolver el libro.",
];

/* Descripción corta de cada opción del menú (se ve al pasar el cursor). */
const AYUDA_MENU = [
    "resumen"        => "Vista general con lo más importante y accesos rápidos.",
    "libros"         => "Buscar libros del catálogo, y agregarlos o corregirlos.",
    "autores"        => "Las personas que escribieron los libros.",
    "categorias"     => "Temas para ordenar los libros (novela, ciencia, historia…).",
    "proveedores"    => "Quien vende o dona libros a la biblioteca.",
    "ejemplares"     => "Las copias físicas de cada libro y si están disponibles.",
    "ubicaciones"    => "Sección y estante donde se guarda cada ejemplar.",
    "sedes"          => "Los edificios o bibliotecas donde hay libros.",
    "prestamos"      => "Entregar libros a los lectores, registrar devoluciones y ver el historial.",
    "reservas"       => "Aceptar o rechazar los libros que los lectores apartan.",
    "usuarios"       => "Las personas con cuenta en la página.",
    "solicitudes"    => "Personas que pidieron crear una cuenta y esperan aprobación.",
    "recuperaciones" => "Personas que olvidaron su contraseña y piden una temporal.",
    "roles"          => "Los tipos de cuenta (administrador, bibliotecario, usuario).",
    "bitacora"       => "Historial de todo lo que pasa en la página.",
    "perfil"         => "Tus datos y cambiar tu contraseña.",
    "reservar"       => "Elegir un libro disponible y apartarlo.",
    "calendario"     => "Tus fechas de devolución y reservas en un calendario.",
    "ayuda"          => "Primeros pasos, preguntas frecuentes y significado de las palabras.",
];

/* -----------------------------------------------------
   Recuadro de cada pantalla
   clave = nombre del archivo sin .php.
   "usuario" / "bibliotecario" cambian el texto para ese rol.
----------------------------------------------------- */
function ayuda_catalogo(): array
{
    return [
        "index" => [
            "que"   => "Es tu pantalla de inicio: muestra números y movimientos recientes para saber qué atender primero.",
            "pasos" => ["Mira las tarjetas de arriba: son los totales del momento.", "Usa el menú de la izquierda para entrar a cada sección.", "Si algo tiene un círculo con número en el menú, hay pendientes por atender."],
            "usuario" => [
                "que"   => "Aquí ves de un vistazo los libros que tienes prestados, tus reservas y cuándo debes devolver.",
                "pasos" => ["Para pedir un libro entra a «Reservar un libro».", "Revisa la fecha límite de cada préstamo para no devolver tarde.", "Si una reserva está «En revisión», solo espera: el personal la aceptará o rechazará."],
            ],
        ],
        "libros" => [
            "que"   => "Lista de todos los libros del catálogo. Cada libro puede tener varias copias (ejemplares).",
            "pasos" => ["Escribe un título, autor o ISBN en el buscador y pulsa «Buscar».", "Haz clic en un libro para ver o corregir sus datos.", "Para agregar uno nuevo usa el botón dorado «Nuevo libro»."],
            "bibliotecario" => ["que" => "Lista de los libros del catálogo. Aquí solo se consultan.", "pasos" => ["Escribe un título, autor o ISBN y pulsa «Buscar».", "Para saber si hay copias libres, entra a «Ejemplares».", "Si falta un libro o hay un error, avisa al administrador."]],
        ],
        "libro_form" => [
            "que"   => "Formulario para registrar un libro nuevo o corregir uno existente.",
            "pasos" => ["Llena primero los campos con * (son obligatorios).", "Lee la letra pequeña debajo de cada campo: dice cómo escribirlo.", "Pulsa «Guardar». Después podrás agregar sus copias en «Ejemplares»."],
        ],
        "autores" => [
            "que"   => "Lista de las personas que escribieron los libros.",
            "pasos" => ["Busca por nombre, apellido o nacionalidad.", "Haz clic en un autor para corregirlo.", "No se puede eliminar un autor que ya tiene libros."],
        ],
        "autor_form" => [
            "que"   => "Formulario para agregar un autor nuevo o corregir uno existente.",
            "pasos" => ["Escribe el nombre (obligatorio) y, si lo sabes, apellido y nacionalidad.", "Pulsa «Guardar»; luego podrás elegirlo al registrar un libro."],
        ],
        "categorias" => [
            "que"   => "Las categorías son temas que ordenan los libros (por ejemplo: novela, ciencia, historia). Pueden tener subcategorías.",
            "pasos" => ["Crea una categoría con «Nueva categoría».", "Si es un subtema, elige su «Categoría padre».", "Una categoría con libros no se puede eliminar."],
        ],
        "categoria_form" => [
            "que"   => "Formulario para crear o corregir una categoría.",
            "pasos" => ["Escribe el nombre del tema.", "Si es parte de otro tema más grande, elige la «Categoría padre».", "Desmarca «Categoría activa» solo si ya no quieres usarla."],
        ],
        "proveedores" => [
            "que"   => "Lista de quienes venden libros a la biblioteca (proveedores) o los regalan (donadores).",
            "pasos" => ["Busca por nombre.", "Haz clic en un registro para ver o corregir sus datos de contacto.", "Úsalo al registrar de dónde llegó cada ejemplar."],
        ],
        "proveedor_form" => [
            "que"   => "Formulario para registrar un proveedor o donador.",
            "pasos" => ["Escribe el nombre y elige si es proveedor o donador.", "El correo debe estar completo (nombre@dominio.com).", "El teléfono lleva exactamente 10 números, sin espacios ni guiones."],
        ],
        "ejemplares" => [
            "que"   => "Cada fila es una copia física de un libro. Aquí ves si está disponible, prestada o reservada.",
            "pasos" => ["Busca por título o por el código del ejemplar.", "El color de la etiqueta indica su estado; pasa el cursor para ver qué significa.", "Verde = se puede prestar."],
            "bibliotecario" => ["que" => "Cada fila es una copia física de un libro. Sirve para saber si se puede prestar.", "pasos" => ["Busca por título o por el código del ejemplar.", "Solo los de estado «Disponible» se pueden prestar.", "Para entregar uno ve a «Préstamos» → «Nuevo préstamo»."]],
        ],
        "ejemplar_form" => [
            "que"   => "Formulario para registrar una copia física nueva de un libro o corregirla.",
            "pasos" => ["Elige el libro al que pertenece la copia.", "Indica en qué ubicación se guardará y de dónde llegó (proveedor o donador).", "Guarda y esa copia ya podrá prestarse."],
        ],
        "ubicaciones" => [
            "que"   => "Lugares exactos de la biblioteca donde se guardan los ejemplares (sección y estante).",
            "pasos" => ["Filtra por sede si hay varias.", "Crea una ubicación con «Nueva ubicación».", "Una ubicación con ejemplares no se puede eliminar."],
        ],
        "ubicacion_form" => [
            "que"   => "Formulario para crear o corregir una ubicación.",
            "pasos" => ["Elige la sede donde está.", "Escribe la sección y el estante (por ejemplo: «Literatura» y «B-3»).", "Pulsa «Guardar»."],
        ],
        "sedes" => [
            "que"   => "Las sedes son los edificios o bibliotecas donde se guardan libros.",
            "pasos" => ["Crea una sede con «Nueva sede».", "Dentro de cada sede se definen sus ubicaciones.", "Una sede con ubicaciones no se puede eliminar."],
        ],
        "sede_form" => [
            "que"   => "Formulario para crear o corregir una sede.",
            "pasos" => ["Escribe el nombre (obligatorio), un código corto y la dirección.", "Pulsa «Guardar»; después agrega sus ubicaciones."],
        ],
        "prestamos" => [
            "que"   => "Historial de libros prestados. Desde aquí se registran devoluciones y renovaciones.",
            "pasos" => ["Para prestar un libro pulsa «Nuevo préstamo».", "Cuando el lector regrese el libro, pulsa «Devolver» en su fila.", "Usa los filtros para ver solo los vencidos o los devueltos tarde."],
            "usuario" => ["que" => "Los libros que has pedido prestados y cuándo debes devolverlos.", "pasos" => ["Fíjate en la «Fecha límite» de cada libro.", "Para devolver un libro llévalo a la biblioteca: el personal lo registra.", "«Devuelto tarde» cuenta como retraso: 3 en un ciclo bloquean tus reservas y préstamos."]],
        ],
        "prestamo_form" => [
            "que"   => "Aquí se entrega un libro a un lector.",
            "pasos" => ["Elige al lector (solo aparecen cuentas con rol Usuario).", "Elige el ejemplar disponible.", "Revisa la fecha límite y pulsa «Guardar»."],
        ],
        "reservas" => [
            "que"   => "Los lectores piden reservar libros desde su cuenta; aquí se revisan esas peticiones.",
            "pasos" => ["Las que dicen «Por revisar» esperan tu decisión: pulsa «Aceptar» o «Rechazar».", "Cuando el lector llegue por el libro, pulsa «Entregar» y se vuelve préstamo.", "Una reserva aceptada dura 3 días; si no se recoge, vence sola."],
            "usuario" => ["que" => "Las reservas que has pedido y en qué estado están.", "pasos" => ["«En revisión»: el personal aún no responde.", "«Aceptada»: ya puedes pasar por el libro antes de que venza.", "Puedes cancelar una reserva que ya no quieras."]],
        ],
        "usuarios" => [
            "que"   => "Todas las personas que tienen cuenta en la página y el tipo de cuenta (rol) de cada una.",
            "pasos" => ["Busca por nombre, correo o matrícula.", "Haz clic en una persona para corregir sus datos o desactivarla.", "Para crear una cuenta usa «Nuevo usuario»."],
            "bibliotecario" => ["que" => "Las personas lectoras que tienen cuenta.", "pasos" => ["Busca por nombre, correo o matrícula.", "Puedes dar de alta o corregir lectores.", "Para que alguien pueda pedir préstamos su cuenta debe estar «Activa»."]],
        ],
        "usuario_form" => [
            "que"   => "Formulario para crear o corregir una cuenta.",
            "pasos" => ["Llena nombre, correo, matrícula (solo números) y rol.", "La contraseña debe tener mínimo 8 caracteres con mayúscula, minúscula, número y símbolo; se escribe dos veces.", "Al editar, deja la contraseña vacía si no quieres cambiarla."],
        ],
        "solicitudes" => [
            "que"   => "Personas que se registraron desde la pantalla de inicio de sesión y todavía no pueden entrar.",
            "pasos" => ["Revisa los datos de la persona.", "«Aprobar» crea su cuenta de lector y ya puede entrar.", "«Rechazar» la descarta; puedes escribir el motivo."],
        ],
        "recuperaciones" => [
            "que"   => "Personas que olvidaron su contraseña y pidieron ayuda.",
            "pasos" => ["Pulsa «Generar temporal» en su fila (o «Descartar» si ya no hace falta).", "Se muestra una sola vez: anótala y dísela a la persona.", "Ella entra con esa clave y la cambia en «Mi perfil»."],
        ],
        "roles" => [
            "que"   => "Un rol es el tipo de cuenta. Los roles base (Administrador, Bibliotecario y Usuario) tienen permisos distintos.",
            "pasos" => ["Los roles base no se pueden eliminar.", "Un rol con personas asignadas tampoco."],
        ],
        "rol_form" => [
            "que"   => "Formulario para crear o corregir un rol.",
            "pasos" => ["Escribe el nombre del rol y una descripción corta.", "Pulsa «Guardar»."],
        ],
        "bitacora" => [
            "que"   => "Historial de todo lo que se hace en la página: quién entró, qué creó, editó o eliminó y cuándo. No se puede modificar.",
            "pasos" => ["Filtra por texto, sección, resultado o fechas.", "«Fallido» significa que la acción se intentó pero no se completó.", "Las contraseñas nunca se guardan aquí."],
        ],
        "perfil" => [
            "que"   => "Aquí ves y cambias tus propios datos y tu contraseña.",
            "pasos" => ["Corrige tu nombre o correo y pulsa «Guardar datos».", "Para cambiar la contraseña escribe la actual y la nueva dos veces.", "La matrícula solo la cambia el personal de la biblioteca."],
        ],
        "reservar" => [
            "que"   => "Elige un libro disponible y pide apartarlo para recogerlo en la biblioteca.",
            "pasos" => ["Busca el libro por título o autor.", "Pulsa «Reservar» en el que quieras.", "El personal revisará tu petición; verás su estado en «Mis reservas»."],
        ],
        "calendario" => [
            "que"   => "Un calendario con tus fechas importantes: cuándo devolver libros y cuándo vencen tus reservas.",
            "pasos" => ["Los días marcados tienen algo pendiente.", "Usa las flechas ← → para cambiar de mes y «Hoy» para volver al actual.", "Devuelve a tiempo: tres retrasos en un ciclo bloquean tus reservas y préstamos."],
        ],
    ];
}

/** Elementos de ayuda de la pantalla actual (según el archivo y el rol). */
function ayuda_de_pantalla(): ?array
{
    $clave = basename($_SERVER["SCRIPT_NAME"] ?? "", ".php");
    $cat   = ayuda_catalogo()[$clave] ?? null;
    if (!$cat) {
        return null;
    }
    $rol = panel_rol();
    if (isset($cat[$rol]) && is_array($cat[$rol])) {
        $cat = $cat[$rol] + $cat;
    }
    $cat["clave"] = $clave . "-" . $rol;
    return $cat;
}

/** Imprime el icono de ayuda de la pantalla. */
function ayuda_pantalla(): void
{
    echo ayuda_html();
}

/** HTML del icono «?» con la ayuda de esta pantalla ("" si no hay). */
function ayuda_html(): string
{
    $a = ayuda_de_pantalla();
    if (!$a) {
        return "";
    }
    $o = '<details class="guia" data-guia="' . h($a["clave"]) . '">'
       . '<summary title="¿Para qué sirve esta pantalla?" aria-label="¿Para qué sirve esta pantalla?">' . icono("help") . '</summary>'
       . '<div class="guia-cuerpo"><h3>¿Para qué sirve esta pantalla?</h3><p>' . h($a["que"]) . '</p>';
    if (!empty($a["pasos"])) {
        $o .= '<ol>';
        foreach ($a["pasos"] as $p) {
            $o .= '<li>' . h($p) . '</li>';
        }
        $o .= '</ol>';
    }
    $o .= '<p class="guia-mas"><a href="ayuda.php">' . icono("help") . ' Ver la guía completa y el significado de las palabras</a></p>'
       . '</div></details>';
    return $o;
}
