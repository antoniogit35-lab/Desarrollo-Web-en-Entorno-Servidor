<?php
/**
 * funciones.php
 *
 * Funciones comunes de la aplicación del Club de Taekwondo Nonote:
 * cabecera, menú, pie de página, mensajes y escape de datos.
 */

/**
 * Escapa un texto antes de mostrarlo en HTML (evita XSS).
 */

require_once __DIR__ . '/auth.php';

function escapar($texto) {
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/**
 * Muestra la cabecera común y el menú.
 *
 * @param string $titulo Título de la pestaña.
 * @param string $raiz   Ruta relativa hasta la raíz del proyecto:
 *                       '' desde index.php, '../' desde las páginas de php/.
 */
function mostrarCabecera($titulo, $raiz = '../') {
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapar($titulo) ?> | Club de Taekwondo Nonote</title>

    <!-- Hoja de estilos común -->
    <link rel="stylesheet" href="<?= $raiz ?>css/estilos.css">
</head>
<body>

    <header class="cabecera">
        <h1>Club de Taekwondo Nonote</h1>
        <p>Taekwondo, disciplina y superación</p>
    </header>

    <nav class="menu">
        <ul>
            <li><a href="<?= $raiz ?>index.php"<?= claseActiva('index.php') ?>>Inicio</a></li>
            <li><a href="<?= $raiz ?>php/servicios.php"<?= claseActiva('servicios.php') ?>>Servicios</a></li>
            <li><a href="<?= $raiz ?>php/testimonios.php"<?= claseActiva('testimonios.php') ?>>Testimonios</a></li>

            <?php if (esAdmin()): ?>
                <li><a href="<?= $raiz ?>php/socios.php"<?= claseActiva('socios.php') ?>>Socios</a></li>
                <li><a href="<?= $raiz ?>php/citas.php"<?= claseActiva('citas.php') ?>>Citas</a></li>
                <li><a href="<?= $raiz ?>php/noticias.php"<?= claseActiva('noticias.php') ?>>Noticias</a></li>
            <?php elseif (esCliente()): ?>
                <li><a href="<?= $raiz ?>php/mis_datos.php"<?= claseActiva('mis_datos.php') ?>>Mis datos personales</a></li>
                <li><a href="<?= $raiz ?>php/mis_citas.php"<?= claseActiva('mis_citas.php') ?>>Mis citas</a></li>
                <li><a href="<?= $raiz ?>php/noticias.php"<?= claseActiva('noticias.php') ?>>Noticias</a></li>
            <?php endif; ?>

            <?php if (estaLogueado()): ?>
                <li class="menu-sesion"><a href="<?= $raiz ?>php/cerrar.php">Cerrar sesión de <?= escapar($_SESSION['nombre']) ?></a></li>
            <?php else: ?>
                <li class="menu-sesion"><a href="<?= $raiz ?>php/acceder.php"<?= claseActiva('acceder.php') ?>>Acceder</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <main class="contenido">
<?php
}

/**
 * Muestra el pie de página común y cierra el HTML.
 */
function mostrarPie($raiz = '../') {
?>
    </main>

    <footer class="pie">
        <p>&copy; <?= date('Y') ?> Club de Taekwondo Nonote</p>
        <p>Proyecto de Desarrollo Web en Entorno Servidor</p>
    </footer>

    <!-- Validaciones del lado cliente -->
    <script src="<?= $raiz ?>js/validaciones.js"></script>

</body>
</html>
<?php
}

/**
 * Muestra un mensaje al usuario.
 *
 * @param string $mensaje Texto del mensaje.
 * @param string $tipo    correcto, error o info.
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

/**
 * Nombre del mes en español.
 */
function nombreMes(int $mes): string {
    $meses = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];
    return $meses[$mes] ?? '';
}

/** Comprueba que un texto sea una fecha real con formato AAAA-MM-DD. */
function esFechaValida(string $fecha): bool {
    $d = DateTime::createFromFormat('Y-m-d', $fecha);
    return $d !== false && $d->format('Y-m-d') === $fecha;
}

/** Comprueba que un texto sea una hora real con formato HH:MM. */
function esHoraValida(string $hora): bool {
    $d = DateTime::createFromFormat('H:i', $hora);
    return $d !== false && $d->format('H:i') === $hora;
}

/** Convierte 2026-12-02 en 02/12/2026. */
function formatearFecha(string $fecha): string {
    return date('d/m/Y', strtotime($fecha));
}

/** Convierte 10:00:00 en 10:00. */
function formatearHora(string $hora): string {
    return substr($hora, 0, 5);
}

/** Devuelve ' class="activo"' si el enlace corresponde a la página actual. */
function claseActiva(string $archivo): string {
    return basename($_SERVER['PHP_SELF']) === $archivo ? ' class="activo"' : '';
}