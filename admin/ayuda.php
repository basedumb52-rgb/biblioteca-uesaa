<?php
/* Ayuda: primeros pasos, preguntas frecuentes y significado de las palabras (los tres roles). */
require_once __DIR__ . "/../includes/admin.php";
$usr = admin_iniciar();
$rol = panel_rol();

$inicio = match ($rol) {
    "usuario" => [
        ["Entra con tu cuenta", "Usa tu correo o tu matrícula y tu contraseña. Si aún no tienes cuenta, pídela en «Crear cuenta»: el personal la aprobará."],
        ["Busca y reserva un libro", "En «Reservar un libro» busca por título o autor y pulsa «Reservar» en el que quieras."],
        ["Espera la respuesta", "En «Mis reservas» verás «En revisión» hasta que el personal la acepte o rechace."],
        ["Recógelo en la biblioteca", "Cuando esté «Aceptada», pasa por él antes de que venza (3 días)."],
        ["Devuélvelo a tiempo", "Mira la fecha límite en «Mis préstamos» o en «Mi calendario»."],
    ],
    "bibliotecario" => [
        ["Revisa las reservas", "En «Reservas», acepta o rechaza lo que piden los lectores."],
        ["Atiende las cuentas nuevas", "En «Solicitudes de cuenta» aprueba o rechaza a quien quiere registrarse. Un número junto al menú indica cuántas esperan."],
        ["Entrega un libro", "«Préstamos» → «Nuevo préstamo»: elige al lector y el ejemplar disponible."],
        ["Registra la devolución", "En «Préstamos» pulsa «Devolver» en la fila del libro cuando regrese."],
        ["Ayuda con contraseñas", "En «Contraseñas olvidadas» genera una temporal y entrégala a la persona."],
    ],
    default => [
        ["Crea la estructura", "Primero registra las «Sedes» y sus «Ubicaciones» (dónde se guardan los libros)."],
        ["Registra el catálogo", "Agrega «Autores», «Categorías» y luego los «Libros»."],
        ["Agrega las copias", "En «Ejemplares» registra cada copia física con su ubicación y de dónde llegó."],
        ["Da de alta al personal y lectores", "En «Usuarios» crea cuentas y asigna el rol; los lectores también pueden pedirla ellos mismos."],
        ["Opera el día a día", "Atiende «Reservas», «Préstamos» y «Solicitudes de cuenta». Revisa la «Bitácora» cuando necesites saber qué pasó."],
    ],
};

$preguntas = match ($rol) {
    "usuario" => [
        ["¿Por qué no puedo reservar?", "Puede ser porque tienes un préstamo vencido sin devolver, o porque acumulaste 3 devoluciones tardías en el ciclo (semestre). Arriba verás un aviso rojo con la fecha en que podrás volver a reservar."],
        ["¿Cuántos libros puedo tener?", "Puedes tener varios, mientras ninguno esté vencido."],
        ["Olvidé mi contraseña", "En la pantalla de inicio pulsa «¿Olvidaste tu contraseña?». El personal te dará una temporal; cámbiala en «Mi perfil»."],
        ["Mi reserva dice «Vencida»", "No se recogió en los 3 días siguientes a su aceptación. Puedes hacer otra."],
        ["¿Cómo cambio mis datos?", "En «Mi perfil». La matrícula solo la corrige el personal."],
    ],
    "bibliotecario" => [
        ["No puedo prestar a una persona", "No aparece si no tiene rol «Usuario», está inactiva, tiene un préstamo vencido sin devolver o acumuló 3 devoluciones tardías en el ciclo."],
        ["¿Puedo crear una reserva?", "No: las reservas las piden los lectores; tú las aceptas o rechazas."],
        ["No puedo eliminar un registro", "Si está en uso (por ejemplo un autor con libros) el botón avisa por qué. Primero hay que quitar lo que lo une."],
        ["Equivoqué una devolución", "Avisa al administrador; todo queda en la bitácora."],
    ],
    default => [
        ["No puedo eliminar algo", "Se bloquea mientras otro dato dependa de él (ej. un autor con libros). El aviso dice qué lo está usando."],
        ["¿Cómo sé quién hizo un cambio?", "En «Bitácora» se guarda quién, qué y cuándo, incluso intentos fallidos."],
        ["¿Qué hace cada rol?", "Administrador: todo. Bibliotecario: circulación y lectores. Usuario: solo su propia actividad."],
        ["Una persona no puede entrar", "Revisa que su cuenta esté «Activa» y que no haya una petición de contraseña olvidada pendiente."],
        ["¿Qué es el ciclo?", "Cada semestre (enero–junio, julio–diciembre). Con 3 devoluciones tardías el lector queda bloqueado hasta el siguiente ciclo."],
    ],
};

admin_cabecera($usr, "ayuda", "Ayuda");
admin_titulo("Cuenta", "Ayuda");
?>

<section class="panel-adm">
    <h2>Primeros pasos</h2>
    <p class="ayuda-sub">Si es tu primera vez, sigue este orden.</p>
    <ol class="pasos-ayuda">
    <?php foreach ($inicio as [$t, $d]): ?>
        <li><b><?= h($t) ?></b><span><?= h($d) ?></span></li>
    <?php endforeach; ?>
    </ol>
</section>

<section class="panel-adm">
    <h2>Cómo moverte por la página</h2>
    <ul class="ayuda-lista">
        <li><b>Menú de la izquierda:</b> son las secciones. Pasa el cursor sobre una para ver qué hace.</li>
        <li><b>Botón dorado:</b> es la acción principal de cada pantalla (por ejemplo «Nuevo…»).</li>
        <li><b>Recuadro «¿Para qué sirve esta pantalla?»:</b> aparece arriba en cada sección. Puedes cerrarlo y volverlo a abrir cuando quieras.</li>
        <li><b>Etiquetas de colores:</b> muestran el estado. Pasa el cursor sobre ellas para leer qué significan.</li>
        <li><b>Botón «⋯»:</b> en las listas esconde las acciones menos usadas.</li>
        <li><b>Mensajes de confirmación:</b> antes de eliminar o cambiar algo importante la página te pregunta si estás seguro.</li>
        <li><b>Campos con *:</b> son obligatorios. La letra pequeña debajo de cada campo explica cómo llenarlo.</li>
    </ul>
</section>

<section class="panel-adm">
    <h2>Preguntas frecuentes</h2>
    <?php foreach ($preguntas as [$p, $r]): ?>
        <details class="faq"><summary><?= h($p) ?></summary><p><?= h($r) ?></p></details>
    <?php endforeach; ?>
</section>

<section class="panel-adm">
    <h2>Significado de las palabras</h2>
    <div class="tabla"><table>
        <thead><tr><th>Palabra</th><th>Qué es</th></tr></thead>
        <tbody>
        <?php foreach (AYUDA_GLOSARIO as $pal => $def): if ($rol === "usuario" && in_array($pal, ["Rol", "Bitácora", "Sede", "Ubicación", "Proveedor"], true)) continue; ?>
            <tr><td><b><?= h($pal) ?></b></td><td><?= h($def) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<section class="panel-adm">
    <h2>Significado de los estados</h2>
    <div class="tabla"><table>
        <thead><tr><th>Estado</th><th>Qué significa</th></tr></thead>
        <tbody>
        <?php
        $clases = ["Disponible" => "ok", "Devuelto" => "ok", "Devuelto a tiempo" => "ok", "Atendida" => "ok", "Entregada" => "ok", "Activo" => "ok", "Activa" => "ok", "Aprobada" => "ok", "Correcto" => "ok", "Devolver" => "ok", "En curso" => "res", "Reservado" => "res", "Aceptada" => "res", "Recoger reserva" => "res"];
        $ocultos_usuario = ["Fuera de servicio", "Disponible", "Prestado", "Reservado", "Por revisar", "Inactivo", "Activo", "Activa", "Inactiva", "Pendiente", "Aprobada", "Descartada", "Correcto", "Fallido", "Devuelto"];
        foreach (AYUDA_ESTADOS as $e => $def):
            if ($rol === "usuario" && in_array($e, $ocultos_usuario, true)) continue; ?>
            <tr><td><?= etq($clases[$e] ?? "loan", $e) ?></td><td><?= h($def) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<?php admin_pie();
