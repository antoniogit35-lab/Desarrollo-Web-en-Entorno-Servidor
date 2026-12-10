<?php
/**
 * noticias.php
 *
 * Insertar noticias, listarlas paginadas de 4 en 4 y ver una
 * noticia completa. No se modifican ni se borran.
 * Las consultas están en consultas.php.
 */

require_once 'conexion.php';
require_once 'consultas.php';
require_once 'funciones.php';

requerirRol(['admin', 'cliente']);

const NOTICIAS_POR_PAGINA = 4;

$mensaje = '';
$tipoMensaje = 'info';

// ============================================================
// INSERTAR (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'insertar' && esAdmin()) {

    $datos = [
        'titulo'            => trim($_POST['titulo'] ?? ''),
        'contenido'         => trim($_POST['contenido'] ?? ''),
        'imagen'            => trim($_POST['imagen'] ?? ''),
        'fecha_publicacion' => trim($_POST['fecha_publicacion'] ?? ''),
    ];

    if (
        $datos['titulo'] === '' ||
        $datos['contenido'] === '' ||
        $datos['imagen'] === '' ||
        !esFechaValida($datos['fecha_publicacion'])
    ) {
        $mensaje = 'Debes rellenar correctamente todos los campos.';
        $tipoMensaje = 'error';

    } else {
        try {
            insertarNoticia($db, $datos);
            $mensaje = 'Noticia insertada correctamente.';
            $tipoMensaje = 'correcto';

        } catch (mysqli_sql_exception $error) {
            $mensaje = 'No se ha podido insertar la noticia.';
            $tipoMensaje = 'error';
            error_log('Error en noticias: ' . $error->getMessage());
        }
    }
}

// ============================================================
// NOTICIA COMPLETA (si se pidió)
// ============================================================
$noticiaCompleta = null;

if (($_GET['accion'] ?? '') === 'ver') {
    $idVer = (int) ($_GET['id'] ?? 0);
    $noticiaCompleta = $idVer > 0 ? obtenerNoticia($db, $idVer) : null;

    if ($noticiaCompleta === null) {
        $mensaje = 'La noticia solicitada no existe.';
        $tipoMensaje = 'error';
    }
}

// ============================================================
// LISTADO PAGINADO
// ============================================================
$totalNoticias = contarNoticias($db);
$totalPaginas  = max(1, (int) ceil($totalNoticias / NOTICIAS_POR_PAGINA));

$paginaActual = (int) ($_GET['pagina'] ?? 1);
$paginaActual = min(max($paginaActual, 1), $totalPaginas);

$noticias = listarNoticiasPagina(
    $db,
    NOTICIAS_POR_PAGINA,
    ($paginaActual - 1) * NOTICIAS_POR_PAGINA
);

mostrarCabecera('Noticias');
?>

<h2>Noticias</h2>

<?php
if ($mensaje !== '') {
    mostrarMensaje($mensaje, $tipoMensaje);
}
?>

<?php if ($noticiaCompleta): ?>

    <!-- Noticia completa -->
    <section>
        <article class="tarjeta">
            <h3><?= escapar($noticiaCompleta['titulo']) ?></h3>

            <!-- ../ porque estamos dentro de php/ -->
            <img
                src="../<?= escapar($noticiaCompleta['imagen']) ?>"
                alt="Imagen de la noticia <?= escapar($noticiaCompleta['titulo']) ?>"
                class="imagen-miniatura"
            >

            <p><?= nl2br(escapar($noticiaCompleta['contenido'])) ?></p>

            <p>
                <small>Publicada el <?= escapar(formatearFecha($noticiaCompleta['fecha_publicacion'])) ?></small>
            </p>

            <p><a href="noticias.php">Volver al listado</a></p>
        </article>
    </section>

<?php else: ?>

    <!-- Listado paginado -->
    <section>
        <h3>Listado de noticias</h3>

        <?php if (empty($noticias)): ?>
            <p class="mensaje mensaje-info">No hay noticias disponibles.</p>
        <?php else: ?>
            <?php foreach ($noticias as $noticia): ?>
                <article class="tarjeta">
                    <h3><?= escapar($noticia['titulo']) ?></h3>

                    <img
                        src="../<?= escapar($noticia['imagen']) ?>"
                        alt="Imagen de la noticia <?= escapar($noticia['titulo']) ?>"
                        class="imagen-miniatura"
                    >

                    <p><?= escapar(mb_substr($noticia['contenido'], 0, 150)) ?>...</p>

                    <p>
                        <small>Publicada el <?= escapar(formatearFecha($noticia['fecha_publicacion'])) ?></small>
                    </p>

                    <p>
                        <a href="noticias.php?accion=ver&id=<?= (int) $noticia['id'] ?>">
                            Ver noticia completa
                        </a>
                    </p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- Paginación -->
    <section>
        <p>Página <?= $paginaActual ?> de <?= $totalPaginas ?></p>

        <?php if ($paginaActual > 1): ?>
            <a href="noticias.php?pagina=<?= $paginaActual - 1 ?>">&laquo; Anterior</a>
        <?php endif; ?>

        <?php if ($paginaActual < $totalPaginas): ?>
            <a href="noticias.php?pagina=<?= $paginaActual + 1 ?>">Siguiente &raquo;</a>
        <?php endif; ?>
    </section>

    <!-- Formulario de nueva noticia -->
    <?php if (esAdmin()): ?>
        <section>
            <h3>Insertar nueva noticia</h3>

            <form method="post" action="noticias.php" data-validar="noticia">

                <input type="hidden" name="accion" value="insertar">

                <label for="titulo">Título</label>
                <input type="text" id="titulo" name="titulo" required>

                <label for="contenido">Contenido</label>
                <textarea id="contenido" name="contenido" rows="5" required></textarea>

                <label for="imagen">Ruta de la imagen (ej: img/noticias/examen.jpg)</label>
                <input type="text" id="imagen" name="imagen" required>

                <label for="fecha_publicacion">Fecha de publicación</label>
                <input type="date" id="fecha_publicacion" name="fecha_publicacion" required>

                <button type="submit">Insertar noticia</button>
            </form>
        </section>
    <?php endif; ?>

<?php endif; ?>

<?php
mostrarPie();