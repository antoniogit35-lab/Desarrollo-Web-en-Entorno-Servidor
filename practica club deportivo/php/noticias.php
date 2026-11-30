<?php
/**
 * noticias.php
 * 
 * Gestión de noticias del Club de Taekwondo Nonote.
 * 
 * Permite:
 * - Insertar noticias nuevas.
 * - Listar noticias paginadas de 4 en 4.
 * - Ver una noticia completa.
 * 
 * No permite borrar ni modificar noticias.
 */

// Incluimos la conexión a la base de datos.
require_once 'conexion.php';

// Incluimos las funciones comunes.
require_once 'funciones.php';

// Variable para mensajes al usuario.
$mensaje = '';
$tipoMensaje = 'info';

// ============================================================
// INSERTAR NUEVA NOTICIA
// ============================================================
if (isset($_POST['accion']) && $_POST['accion'] === 'insertar') {

    // Recogemos los datos del formulario.
    $titulo = trim($_POST['titulo'] ?? '');
    $contenido = trim($_POST['contenido'] ?? '');
    $imagen = trim($_POST['imagen'] ?? '');
    $fechaPublicacion = trim($_POST['fecha_publicacion'] ?? '');

    // Comprobamos que los campos no estén vacíos.
    if (
        $titulo === '' ||
        $contenido === '' ||
        $imagen === '' ||
        $fechaPublicacion === ''
    ) {
        $mensaje = 'Debes rellenar todos los campos obligatorios.';
        $tipoMensaje = 'error';

    } else {

        try {
            // Consulta preparada para insertar una noticia.
            $consulta = $db->prepare("
                INSERT INTO noticia
                (titulo, contenido, imagen, fecha_publicacion)
                VALUES (?, ?, ?, ?)
            ");

            // s = string, s = string, s = string, s = string (fecha)
            $consulta->bind_param(
                'ssss',
                $titulo,
                $contenido,
                $imagen,
                $fechaPublicacion
            );

            // Ejecutamos la consulta.
            $consulta->execute();

            $mensaje = 'Noticia insertada correctamente.';
            $tipoMensaje = 'correcto';

            // Cerramos la consulta.
            $consulta->close();

        } catch (mysqli_sql_exception $error) {

            $mensaje = 'No se ha podido insertar la noticia.';
            $tipoMensaje = 'error';

            error_log('Error al insertar noticia: ' . $error->getMessage());
        }
    }
}

// ============================================================
// VER NOTICIA COMPLETA
// ============================================================
// Si se recibe un id por GET, mostramos la noticia completa.

$noticiaCompleta = null;

if (isset($_GET['accion']) && $_GET['accion'] === 'ver') {

    $idVer = (int) ($_GET['id'] ?? 0);

    if ($idVer > 0) {

        $consultaVer = $db->prepare("
            SELECT id, titulo, contenido, imagen, fecha_publicacion
            FROM noticia
            WHERE id = ?
        ");

        $consultaVer->bind_param('i', $idVer);
        $consultaVer->execute();

        $resultadoVer = $consultaVer->get_result();
        $noticiaCompleta = $resultadoVer->fetch_assoc();

        $resultadoVer->free();
        $consultaVer->close();
    }
}

// ============================================================
// LISTADO PAGINADO DE NOTICIAS
// ============================================================
// Mostramos 4 noticias por página.
// Calculamos el número total de páginas y la página actual.

$noticiasPorPagina = 4;

// Página actual, por defecto 1.
$paginaActual = (int) ($_GET['pagina'] ?? 1);

if ($paginaActual < 1) {
    $paginaActual = 1;
}

// Contamos el total de noticias para calcular páginas.
$consultaTotal = $db->prepare("
    SELECT COUNT(*) AS total
    FROM noticia
");

$consultaTotal->execute();
$resultadoTotal = $consultaTotal->get_result();
$filaTotal = $resultadoTotal->fetch_assoc();

$totalNoticias = (int) $filaTotal['total'];
$totalPaginas = (int) ceil($totalNoticias / $noticiasPorPagina);

// Si la página actual supera el total, la ajustamos.
if ($paginaActual > $totalPaginas && $totalPaginas > 0) {
    $paginaActual = $totalPaginas;
}

// Calculamos el desplazamiento para la consulta.
$offset = ($paginaActual - 1) * $noticiasPorPagina;

// Consulta preparada para obtener las noticias de la página actual.
$consultaListado = $db->prepare("
    SELECT id, titulo, contenido, imagen, fecha_publicacion
    FROM noticia
    ORDER BY fecha_publicacion DESC
    LIMIT ? OFFSET ?
");

// Vinculamos los parámetros.
$consultaListado->bind_param('ii', $noticiasPorPagina, $offset);

// Ejecutamos la consulta.
$consultaListado->execute();
$resultadoNoticias = $consultaListado->get_result();

// Mostramos la cabecera común.
mostrarCabecera('Noticias');
?>

<h2>Noticias</h2>

<?php
// Mostramos el mensaje si existe.
if ($mensaje !== '') {
    mostrarMensaje($mensaje, $tipoMensaje);
}
?>

<?php if ($noticiaCompleta): ?>
    <!-- Vista de una noticia completa -->
    <section>
        <article class="tarjeta">
            <h3><?= escapar($noticiaCompleta['titulo']) ?></h3>

            <img 
                src="<?= escapar($noticiaCompleta['imagen']) ?>" 
                alt="Imagen de la noticia <?= escapar($noticiaCompleta['titulo']) ?>"
                class="imagen-miniatura"
            >

            <p>
                <?= escapar($noticiaCompleta['contenido']) ?>
            </p>

            <p>
                <small>
                    Publicada el <?= escapar($noticiaCompleta['fecha_publicacion']) ?>
                </small>
            </p>

            <p>
                <a href="noticias.php">Volver al listado</a>
            </p>
        </article>
    </section>

<?php else: ?>
    <!-- Listado paginado de noticias -->
    <section>
        <h3>Listado de noticias</h3>

        <?php if ($resultadoNoticias->num_rows === 0): ?>
            <p class="mensaje mensaje-info">
                No hay noticias disponibles.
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
                        <a href="noticias.php?accion=ver&id=<?= (int) $noticia['id'] ?>">
                            Ver noticia completa
                        </a>
                    </p>
                </article>
            <?php endwhile; ?>

        <?php endif; ?>
    </section>

    <!-- Paginación -->
    <section>
        <p>
            Página <?= $paginaActual ?> de <?= $totalPaginas ?>
        </p>

        <?php if ($paginaActual > 1): ?>
            <a href="noticias.php?pagina=<?= $paginaActual - 1 ?>">
                Anterior
            </a>
        <?php endif; ?>

        <?php if ($paginaActual < $totalPaginas): ?>
            <a href="noticias.php?pagina=<?= $paginaActual + 1 ?>">
                Siguiente
            </a>
        <?php endif; ?>
    </section>

<?php endif; ?>

<?php
// Liberamos el resultado y cerramos la consulta.
$resultadoNoticias->free();
$consultaListado->close();
$consultaTotal->close();

// ============================================================
// FORMULARIO PARA INSERTAR NOTICIA
// ============================================================
// Solo se muestra si no estamos viendo una noticia completa.
?>

<?php if (!$noticiaCompleta): ?>
    <!-- Formulario de noticia -->
    <section>
        <h3>Insertar nueva noticia</h3>

        <form method="post" action="noticias.php">

            <!-- Campo oculto para saber qué acción realizar -->
            <input 
                type="hidden" 
                name="accion" 
                value="insertar"
            >

            <label for="titulo">Título</label>
            <input 
                type="text" 
                id="titulo" 
                name="titulo" 
                required
            >

            <label for="contenido">Contenido</label>
            <textarea 
                id="contenido" 
                name="contenido" 
                rows="5" 
                required
            ></textarea>

            <label for="imagen">Ruta de la imagen</label>
            <input 
                type="text" 
                id="imagen" 
                name="imagen" 
                required
            >

            <label for="fecha_publicacion">Fecha de publicación</label>
            <input 
                type="date" 
                id="fecha_publicacion" 
                name="fecha_publicacion" 
                required
            >

            <button type="submit">Insertar noticia</button>
        </form>
    </section>
<?php endif; ?>

<?php
// Mostramos el pie de página común.
mostrarPie();