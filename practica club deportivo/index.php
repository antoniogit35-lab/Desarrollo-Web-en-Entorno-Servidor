<?php
/**
 * index.php
 * 
 * Página principal del Club de Taekwondo Nonote.
 * 
 * Muestra las tres últimas noticias publicadas,
 * un testimonio aleatorio y una zona de contacto.
 */

// Incluimos la conexión a la base de datos.
require_once 'php/conexion.php';

// Incluimos las funciones comunes: cabecera, menú, pie, etc.
require_once 'php/funciones.php';

// Mostramos la cabecera común.
mostrarCabecera('Inicio');

// ============================================================
// ÚLTIMAS NOTICIAS
// ============================================================
// Seleccionamos las 3 últimas noticias cuya fecha de publicación
// sea anterior o igual a la fecha actual.
// Es decir, solo noticias que ya se hayan publicado.

$consultaNoticias = $db->prepare("
    SELECT id, titulo, contenido, imagen, fecha_publicacion
    FROM noticia
    WHERE fecha_publicacion <= CURDATE()
    ORDER BY fecha_publicacion DESC
    LIMIT 3
");

$consultaNoticias->execute();
$resultadoNoticias = $consultaNoticias->get_result();
?>

<!-- Sección de últimas noticias -->
<section>
    <h2>Últimas noticias</h2>

    <?php if ($resultadoNoticias->num_rows === 0): ?>
        <p class="mensaje mensaje-info">
            Todavía no hay noticias publicadas.
        </p>
    <?php else: ?>

        <?php while ($noticia = $resultadoNoticias->fetch_assoc()): ?>
            <article class="tarjeta">
                <h3><?= escapar($noticia['titulo']) ?></h3>

                <img 
                    src="<?= escapar($noticia['imagen']) ?>" 
                    alt="Imagen de la noticia <?= escapar($noticia['titulo']) ?>"
                    class="imagen-miniatura"
                >

                <p>
                    <!-- Mostramos solo los primeros 150 caracteres -->
                    <?= escapar(mb_substr($noticia['contenido'], 0, 150)) ?>...
                </p>

                <p>
                    <small>
                        Publicada el <?= escapar($noticia['fecha_publicacion']) ?>
                    </small>
                </p>

                <p>
                    <a href="php/noticias.php?accion=ver&id=<?= (int) $noticia['id'] ?>">
                        Ver noticia completa
                    </a>
                </p>
            </article>
        <?php endwhile; ?>

    <?php endif; ?>
</section>

<?php
// Liberamos el resultado y cerramos la consulta.
$resultadoNoticias->free();
$consultaNoticias->close();

// ============================================================
// TESTIMONIO ALEATORIO
// ============================================================
// Seleccionamos un testimonio aleatorio junto con el nombre
// del socio que lo ha escrito.

$consultaTestimonio = $db->prepare("
    SELECT t.contenido, t.fecha, s.nombre
    FROM testimonio t
    INNER JOIN socio s ON t.autor = s.id
    ORDER BY RAND()
    LIMIT 1
");

$consultaTestimonio->execute();
$resultadoTestimonio = $consultaTestimonio->get_result();
$testimonio = $resultadoTestimonio->fetch_assoc();
?>

<!-- Sección de testimonio aleatorio -->
<section>
    <h2>Testimonio destacado</h2>

    <?php if ($testimonio): ?>
        <article class="tarjeta">
            <p>“<?= escapar($testimonio['contenido']) ?>”</p>

            <p>
                <strong><?= escapar($testimonio['nombre']) ?></strong><br>
                <small><?= escapar($testimonio['fecha']) ?></small>
            </p>
        </article>
    <?php else: ?>
        <p class="mensaje mensaje-info">
            Todavía no hay testimonios disponibles.
        </p>
    <?php endif; ?>
</section>

<?php
// Liberamos el resultado y cerramos la consulta.
$resultadoTestimonio->free();
$consultaTestimonio->close();

// ============================================================
// ZONA DE CONTACTO
// ============================================================
// Esta zona no se gestionará en la base de datos,
// pero debe estar presente en la página principal.
?>

<!-- Sección de contacto -->
<section>
    <h2>Contacto</h2>

    <p>
        Si quieres recibir más información sobre nuestras clases,
        entrenamientos o exámenes de cinturón, ponte en contacto con nosotros.
    </p>

    <form method="post" action="#">
        <label for="nombre">Nombre</label>
        <input 
            type="text" 
            id="nombre" 
            name="nombre" 
            required
        >

        <label for="telefono">Teléfono</label>
        <input 
            type="tel" 
            id="telefono" 
            name="telefono" 
            required
        >

        <label for="mensaje">Mensaje</label>
        <textarea 
            id="mensaje" 
            name="mensaje" 
            rows="4" 
            required
        ></textarea>

        <button type="submit">Enviar solicitud</button>
    </form>
</section>

<?php
// Mostramos el pie de página común.
mostrarPie();