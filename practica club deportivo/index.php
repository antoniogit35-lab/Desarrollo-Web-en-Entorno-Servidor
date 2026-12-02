<?php
/**
 * index.php
 *
 * Página principal: últimas 3 noticias ya publicadas, un testimonio
 * aleatorio y la zona de contacto.
 * Las consultas están en php/consultas.php.
 */

require_once 'php/conexion.php';
require_once 'php/consultas.php';
require_once 'php/funciones.php';

// Datos de la página.
$noticias    = ultimasNoticias($db, 3);
$testimonio  = testimonioAleatorio($db);

// Estamos en la raíz, por eso la ruta a la raíz es ''.
mostrarCabecera('Inicio', '');
?>

<!-- Últimas noticias -->
<section>
    <h2>Últimas noticias</h2>

    <?php if (empty($noticias)): ?>
        <p class="mensaje mensaje-info">Todavía no hay noticias publicadas.</p>
    <?php else: ?>
        <?php foreach ($noticias as $noticia): ?>
            <article class="tarjeta">
                <h3><?= escapar($noticia['titulo']) ?></h3>

                <!-- Desde la raíz, la ruta guardada en la BD sirve tal cual -->
                <img
                    src="<?= escapar($noticia['imagen']) ?>"
                    alt="Imagen de la noticia <?= escapar($noticia['titulo']) ?>"
                    class="imagen-miniatura"
                >

                <p><?= escapar(mb_substr($noticia['contenido'], 0, 150)) ?>...</p>

                <p>
                    <small>Publicada el <?= escapar(formatearFecha($noticia['fecha_publicacion'])) ?></small>
                </p>

                <p>
                    <a href="php/noticias.php?accion=ver&id=<?= (int) $noticia['id'] ?>">
                        Ver noticia completa
                    </a>
                </p>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- Testimonio aleatorio -->
<section>
    <h2>Testimonio destacado</h2>

    <?php if ($testimonio): ?>
        <article class="tarjeta">
            <p>“<?= escapar($testimonio['contenido']) ?>”</p>
            <p>
                <strong><?= escapar($testimonio['nombre']) ?></strong><br>
                <small><?= escapar(formatearFecha($testimonio['fecha'])) ?></small>
            </p>
        </article>
    <?php else: ?>
        <p class="mensaje mensaje-info">Todavía no hay testimonios disponibles.</p>
    <?php endif; ?>
</section>

<!-- Zona de contacto (no se gestiona en la base de datos) -->
<section>
    <h2>Contacto</h2>

    <p>
        Si quieres recibir más información sobre nuestras clases,
        entrenamientos o exámenes de cinturón, ponte en contacto con nosotros.
    </p>

    <form method="post" action="#" data-validar="contacto">
        <label for="nombre">Nombre</label>
        <input type="text" id="nombre" name="nombre" required>

        <label for="telefono">Teléfono</label>
        <input type="tel" id="telefono" name="telefono" required>

        <label for="mensaje">Mensaje</label>
        <textarea id="mensaje" name="mensaje" rows="4" required></textarea>

        <button type="submit">Enviar solicitud</button>
    </form>
</section>

<?php
mostrarPie('');