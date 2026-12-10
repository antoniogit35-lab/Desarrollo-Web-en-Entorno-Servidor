<?php
require_once 'conexion.php';
require_once 'consultas.php';
require_once 'funciones.php';

$mensaje = '';
$tipoMensaje = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && esCliente() && ($_POST['accion'] ?? '') === 'insertar') {

    $contenido = trim($_POST['contenido'] ?? '');
    $longitud = mb_strlen($contenido);

    if ($longitud < 10 || $longitud > 500) {
        $mensaje = 'El testimonio debe tener entre 10 y 500 caracteres.';
        $tipoMensaje = 'error';
    } else {
        try {
            insertarTestimonio($db, (int) $_SESSION['id'], $contenido, date('Y-m-d'));
            $mensaje = 'Gracias, tu testimonio se ha publicado.';
            $tipoMensaje = 'correcto';
        } catch (mysqli_sql_exception $error) {
            $mensaje = 'No se ha podido enviar el testimonio.';
            $tipoMensaje = 'error';
            error_log('Error en testimonios: ' . $error->getMessage());
        }
    }
}

$testimonios = listarTestimonios($db);

mostrarCabecera('Testimonios');
?>

<h2>Testimonios</h2>

<?php if ($mensaje !== '') mostrarMensaje($mensaje, $tipoMensaje); ?>

<section>
    <h3>Opiniones de nuestros socios</h3>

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

<?php if (esCliente()): ?>
<section>
    <h3>Escribe tu testimonio</h3>
    <p><small>Se publicará con tu nombre: <?= escapar($_SESSION['nombre']) ?>.</small></p>

    <form method="post" action="testimonios.php" data-validar="testimonio">
        <input type="hidden" name="accion" value="insertar">

        <label for="contenido">Testimonio</label>
        <textarea id="contenido" name="contenido" rows="4" required></textarea>

        <button type="submit">Enviar testimonio</button>
    </form>
</section>
<?php endif; ?>

<?php mostrarPie();