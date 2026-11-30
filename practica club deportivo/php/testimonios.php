<?php
/**
 * testimonios.php
 *
 * Listar testimonios (del más reciente al más antiguo) e insertar
 * nuevos. No se pueden buscar, editar ni borrar.
 * Las consultas están en consultas.php.
 */

require_once 'conexion.php';
require_once 'consultas.php';
require_once 'funciones.php';

$mensaje = '';
$tipoMensaje = 'info';
$hoy = date('Y-m-d');

// ============================================================
// INSERTAR (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'insertar') {

    $autor     = (int) ($_POST['autor'] ?? 0);
    $contenido = trim($_POST['contenido'] ?? '');
    $fecha     = trim($_POST['fecha'] ?? '');

    if ($autor <= 0 || $contenido === '' || !esFechaValida($fecha)) {
        $mensaje = 'Debes rellenar correctamente todos los campos.';
        $tipoMensaje = 'error';

    } elseif ($fecha > $hoy) {
        $mensaje = 'La fecha del testimonio no puede ser futura.';
        $tipoMensaje = 'error';

    } else {
        try {
            insertarTestimonio($db, $autor, $contenido, $fecha);
            $mensaje = 'Testimonio insertado correctamente.';
            $tipoMensaje = 'correcto';

        } catch (mysqli_sql_exception $error) {
            $mensaje = 'No se ha podido insertar el testimonio.';
            $tipoMensaje = 'error';
            error_log('Error en testimonios: ' . $error->getMessage());
        }
    }
}

// ============================================================
// DATOS PARA MOSTRAR
// ============================================================
$testimonios = listarTestimonios($db);
$socios = listarSociosSelect($db);

mostrarCabecera('Testimonios');
?>

<h2>Testimonios</h2>

<?php
if ($mensaje !== '') {
    mostrarMensaje($mensaje, $tipoMensaje);
}
?>

<!-- Listado -->
<section>
    <h3>Listado de testimonios</h3>

    <?php if (empty($testimonios)): ?>
        <p class="mensaje mensaje-info">Todavía no hay testimonios.</p>
    <?php else: ?>
        <?php foreach ($testimonios as $testimonio): ?>
            <article class="tarjeta">
                <p>“<?= escapar($testimonio['contenido']) ?>”</p>
                <p>
                    <strong><?= escapar($testimonio['nombre']) ?></strong><br>
                    <small><?= escapar(formatearFecha($testimonio['fecha'])) ?></small>
                </p>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- Formulario -->
<section>
    <h3>Insertar nuevo testimonio</h3>

    <form method="post" action="testimonios.php" data-validar="testimonio">

        <input type="hidden" name="accion" value="insertar">

        <label for="autor">Autor</label>
        <select id="autor" name="autor" required>
            <option value="">Selecciona un socio</option>
            <?php foreach ($socios as $socio): ?>
                <option value="<?= (int) $socio['id'] ?>"><?= escapar($socio['nombre']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="contenido">Testimonio</label>
        <textarea id="contenido" name="contenido" rows="4" required></textarea>

        <label for="fecha">Fecha</label>
        <input type="date" id="fecha" name="fecha" max="<?= $hoy ?>" value="<?= $hoy ?>" required>

        <button type="submit">Insertar testimonio</button>
    </form>
</section>

<?php
mostrarPie();