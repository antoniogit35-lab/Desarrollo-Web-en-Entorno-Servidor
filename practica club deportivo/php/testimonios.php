<?php
/**
 * testimonios.php
 * 
 * Gestión de testimonios del Club de Taekwondo Nonote.
 * 
 * Permite:
 * - Listar todos los testimonios ordenados por fecha.
 * - Insertar nuevos testimonios.
 * 
 * No permite buscar, editar ni borrar testimonios.
 */

// Incluimos la conexión a la base de datos.
require_once 'conexion.php';

// Incluimos las funciones comunes.
require_once 'funciones.php';

// Variable para mensajes al usuario.
$mensaje = '';
$tipoMensaje = 'info';

// ============================================================
// INSERTAR NUEVO TESTIMONIO
// ============================================================
if (isset($_POST['accion']) && $_POST['accion'] === 'insertar') {

    // Recogemos los datos del formulario.
    $autor = (int) ($_POST['autor'] ?? 0);
    $contenido = trim($_POST['contenido'] ?? '');
    $fecha = trim($_POST['fecha'] ?? '');

    // Comprobamos que los campos sean válidos.
    if ($autor <= 0 || $contenido === '' || $fecha === '') {
        $mensaje = 'Debes rellenar correctamente todos los campos.';
        $tipoMensaje = 'error';

    } else {

        try {
            // Consulta preparada para insertar un testimonio.
            $consulta = $db->prepare("
                INSERT INTO testimonio
                (autor, contenido, fecha)
                VALUES (?, ?, ?)
            ");

            // i = integer, s = string, s = string (fecha)
            $consulta->bind_param(
                'iss',
                $autor,
                $contenido,
                $fecha
            );

            // Ejecutamos la consulta.
            $consulta->execute();

            $mensaje = 'Testimonio insertado correctamente.';
            $tipoMensaje = 'correcto';

            // Cerramos la consulta.
            $consulta->close();

        } catch (mysqli_sql_exception $error) {

            $mensaje = 'No se ha podido insertar el testimonio.';
            $tipoMensaje = 'error';

            error_log('Error al insertar testimonio: ' . $error->getMessage());
        }
    }
}

// ============================================================
// LISTAR TESTIMONIOS
// ============================================================
// Se muestran todos los testimonios ordenados por fecha,
// de más reciente a más antiguo.

$consultaListado = $db->prepare("
    SELECT t.id, t.contenido, t.fecha, s.nombre
    FROM testimonio t
    INNER JOIN socio s ON t.autor = s.id
    ORDER BY t.fecha DESC
");

// Ejecutamos la consulta.
$consultaListado->execute();
$resultadoTestimonios = $consultaListado->get_result();

// ============================================================
// OBTENER SOCIOS PARA EL FORMULARIO
// ============================================================
// Necesitamos la lista de socios para poder elegir
// el autor del testimonio en el formulario.

$consultaSocios = $db->prepare("
    SELECT id, nombre
    FROM socio
    ORDER BY nombre ASC
");

// Ejecutamos la consulta.
$consultaSocios->execute();
$resultadoSocios = $consultaSocios->get_result();

// Mostramos la cabecera común.
mostrarCabecera('Testimonios');
?>

<h2>Testimonios</h2>

<?php
// Mostramos el mensaje si existe.
if ($mensaje !== '') {
    mostrarMensaje($mensaje, $tipoMensaje);
}
?>

<!-- Listado de testimonios -->
<section>
    <h3>Listado de testimonios</h3>

    <?php if ($resultadoTestimonios->num_rows === 0): ?>
        <p class="mensaje mensaje-info">
            Todavía no hay testimonios.
        </p>
    <?php else: ?>

        <?php while ($testimonio = $resultadoTestimonios->fetch_assoc()): ?>
            <article class="tarjeta">
                <p>“<?= escapar($testimonio['contenido']) ?>”</p>

                <p>
                    <strong><?= escapar($testimonio['nombre']) ?></strong><br>
                    <small><?= escapar($testimonio['fecha']) ?></small>
                </p>
            </article>
        <?php endwhile; ?>

    <?php endif; ?>
</section>

<?php
// Liberamos el resultado y cerramos la consulta.
$resultadoTestimonios->free();
$consultaListado->close();

// ============================================================
// FORMULARIO PARA INSERTAR TESTIMONIO
// ============================================================
?>

<!-- Formulario de testimonio -->
<section>
    <h3>Insertar nuevo testimonio</h3>

    <form method="post" action="testimonios.php">

        <!-- Campo oculto para saber qué acción realizar -->
        <input 
            type="hidden" 
            name="accion" 
            value="insertar"
        >

        <label for="autor">Autor</label>
        <select id="autor" name="autor" required>
            <option value="">Selecciona un socio</option>

            <?php while ($socio = $resultadoSocios->fetch_assoc()): ?>
                <option value="<?= (int) $socio['id'] ?>">
                    <?= escapar($socio['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label for="contenido">Testimonio</label>
        <textarea 
            id="contenido" 
            name="contenido" 
            rows="4" 
            required
        ></textarea>

        <label for="fecha">Fecha</label>
        <input 
            type="date" 
            id="fecha" 
            name="fecha" 
            required
        >

        <button type="submit">Insertar testimonio</button>
    </form>
</section>

<?php
// Liberamos el resultado y cerramos la consulta.
$resultadoSocios->free();
$consultaSocios->close();

// Mostramos el pie de página común.
mostrarPie();