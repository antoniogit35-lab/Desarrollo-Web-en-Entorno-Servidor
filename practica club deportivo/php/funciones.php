<?php
/**
 * funciones.php
 * 
 * Contiene funciones comunes utilizadas por todas las páginas
 * de la aplicación del Club de Taekwondo Nonote.
 * 
 * Incluye la cabecera, el menú de navegación, el pie de página
 * y una función para escapar datos antes de mostrarlos en HTML.
 */

/**
 * Escapa un texto antes de mostrarlo en HTML.
 * 
 * Evita que un usuario pueda introducir código HTML o JavaScript
 * que se ejecute en la página (ataque XSS).
 * 
 * @param string $texto Texto que se desea mostrar.
 * @return string Texto seguro para HTML.
 */
function escapar($texto) {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

/**
 * Muestra la cabecera común de todas las páginas.
 * 
 * Incluye el título de la página, los estilos y el menú principal.
 * 
 * @param string $titulo Título que aparecerá en la pestaña del navegador.
 * @return void
 */
function mostrarCabecera($titulo) {
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapar($titulo) ?> | Club de Taekwondo Nonote</title>

    <!-- Hoja de estilos común -->
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>

    <!-- Cabecera principal -->
    <header class="cabecera">
        <h1>Club de Taekwondo Nonote</h1>
        <p>Taekwondo, disciplina y superación</p>
    </header>

    <!-- Menú de navegación -->
    <nav class="menu">
        <ul>
            <li><a href="../index.php">Inicio</a></li>
            <li><a href="socios.php">Socios</a></li>
            <li><a href="servicios.php">Servicios</a></li>
            <li><a href="citas.php">Citas</a></li>
            <li><a href="testimonios.php">Testimonios</a></li>
            <li><a href="noticias.php">Noticias</a></li>
        </ul>
    </nav>

    <!-- Contenido principal de cada página -->
    <main class="contenido">
<?php
}

/**
 * Muestra el pie de página común y cierra el HTML.
 * 
 * @return void
 */
function mostrarPie() {
?>
    </main>

    <!-- Pie de página -->
    <footer class="pie">
        <p>&copy; <?= date('Y') ?> Club de Taekwondo Nonote</p>
        <p>Proyecto de Desarrollo Web en Entorno Servidor</p>
    </footer>

</body>
</html>
<?php
}

/**
 * Muestra un mensaje informativo al usuario.
 * 
 * Se utilizará, por ejemplo, tras insertar, modificar o borrar datos.
 * 
 * @param string $mensaje Texto del mensaje.
 * @param string $tipo Tipo de mensaje: correcto, error o info.
 * @return void
 */
function mostrarMensaje($mensaje, $tipo = 'info') {
    $clase = 'mensaje';

    if ($tipo === 'correcto') {
        $clase .= ' mensaje-correcto';
    } elseif ($tipo === 'error') {
        $clase .= ' mensaje-error';
    }

    echo '<p class="' . $clase . '">' . escapar($mensaje) . '</p>';
}