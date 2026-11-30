<?php
/**
 * servicios.php
 * 
 * Gestión de servicios del Club de Taekwondo Nonote.
 * 
 * Permite:
 * - Listar todos los servicios.
 * - Buscar servicios por nombre.
 * - Insertar nuevos servicios.
 * - Modificar servicios existentes.
 * 
 * No permite borrar servicios.
 */

// Incluimos la conexión a la base de datos.
require_once 'conexion.php';

// Incluimos las funciones comunes.
require_once 'funciones.php';

// Variable para mensajes al usuario.
$mensaje = '';
$tipoMensaje = 'info';

// ============================================================
// INSERTAR NUEVO SERVICIO
// ============================================================
if (isset($_POST['accion']) && $_POST['accion'] === 'insertar') {

    // Recogemos los datos del formulario.
    $descripcion = trim($_POST['descripcion'] ?? '');
    $duracion = (int) ($_POST['duracion'] ?? 0);
    $precio = (float) ($_POST['precio'] ?? 0);

    // Comprobamos que los campos no estén vacíos.
    if ($descripcion === '' || $duracion <= 0 || $precio <= 0) {
        $mensaje = 'Debes rellenar correctamente todos los campos.';
        $tipoMensaje = 'error';

    } else {

        try {
            // Consulta preparada para insertar un servicio.
            $consulta = $db->prepare("
                INSERT INTO servicio
                (descripcion, duracion, precio)
                VALUES (?, ?, ?)
            ");

            // s = string, i = integer, d = decimal
            $consulta->bind_param(
                'sid',
                $descripcion,
                $duracion,
                $precio
            );

            // Ejecutamos la consulta.
            $consulta->execute();

            $mensaje = 'Servicio insertado correctamente.';
            $tipoMensaje = 'correcto';

            // Cerramos la consulta.
            $consulta->close();

        } catch (mysqli_sql_exception $error) {

            $mensaje = 'No se ha podido insertar el servicio.';
            $tipoMensaje = 'error';

            error_log('Error al insertar servicio: ' . $error->getMessage());
        }
    }
}

// ============================================================
// MODIFICAR SERVICIO EXISTENTE
// ============================================================
if (isset($_POST['accion']) && $_POST['accion'] === 'modificar') {

    // Recogemos los datos del formulario.
    $id = (int) ($_POST['id'] ?? 0);
    $descripcion = trim($_POST['descripcion'] ?? '');
    $duracion = (int) ($_POST['duracion'] ?? 0);
    $precio = (float) ($_POST['precio'] ?? 0);

    // Comprobamos que el id sea válido.
    if ($id <= 0) {
        $mensaje = 'Servicio no válido.';
        $tipoMensaje = 'error';

    } elseif ($descripcion === '' || $duracion <= 0 || $precio <= 0) {
        $mensaje = 'Debes rellenar correctamente todos los campos.';
        $tipoMensaje = 'error';

    } else {

        try {
            // Consulta preparada para modificar un servicio.
            $consulta = $db->prepare("
                UPDATE servicio
                SET descripcion = ?,
                    duracion = ?,
                    precio = ?
                WHERE id = ?
            ");

            // Vinculamos los parámetros.
            $consulta->bind_param(
                'sidi',
                $descripcion,
                $duracion,
                $precio,
                $id
            );

            // Ejecutamos la consulta.
            $consulta->execute();

            $mensaje = 'Servicio modificado correctamente.';
            $tipoMensaje = 'correcto';

            // Cerramos la consulta.
            $consulta->close();

        } catch (mysqli_sql_exception $error) {

            $mensaje = 'No se ha podido modificar el servicio.';
            $tipoMensaje = 'error';

            error_log('Error al modificar servicio: ' . $error->getMessage());
        }
    }
}

// ============================================================
// BUSCAR SERVICIOS
// ============================================================
// La búsqueda se realiza únicamente por el nombre (descripción).

$textoBusqueda = trim($_GET['busqueda'] ?? '');

if ($textoBusqueda !== '') {

    // Preparamos el patrón para búsqueda parcial.
    $patron = '%' . $textoBusqueda . '%';

    $consultaListado = $db->prepare("
        SELECT id, descripcion, duracion, precio
        FROM servicio
        WHERE descripcion LIKE ?
        ORDER BY descripcion ASC
    ");

    $consultaListado->bind_param('s', $patron);

} else {

    $consultaListado = $db->prepare("
        SELECT id, descripcion, duracion, precio
        FROM servicio
        ORDER BY descripcion ASC
    ");
}

// Ejecutamos la consulta.
$consultaListado->execute();
$resultadoServicios = $consultaListado->get_result();

// Mostramos la cabecera común.
mostrarCabecera('Servicios');
?>

<h2>Gestión de servicios</h2>

<?php
// Mostramos el mensaje si existe.
if ($mensaje !== '') {
    mostrarMensaje($mensaje, $tipoMensaje);
}
?>

<!-- Formulario de búsqueda -->
<form method="get" action="servicios.php">
    <label for="busqueda">Buscar servicio por nombre</label>
    <input 
        type="text" 
        id="busqueda" 
        name="busqueda" 
        value="<?= escapar($textoBusqueda) ?>"
    >

    <button type="submit">Buscar</button>
</form>

<!-- Listado de servicios -->
<section>
    <h3>Listado de servicios</h3>

    <?php if ($resultadoServicios->num_rows === 0): ?>
        <p class="mensaje mensaje-info">
            No se han encontrado servicios.
        </p>
    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th>Descripción</th>
                    <th>Duración (minutos)</th>
                    <th>Precio (€)</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>
                <?php while ($servicio = $resultadoServicios->fetch_assoc()): ?>
                    <tr>
                        <td><?= escapar($servicio['descripcion']) ?></td>
                        <td><?= (int) $servicio['duracion'] ?></td>
                        <td><?= number_format($servicio['precio'], 2, ',', '.') ?> €</td>

                        <td>
                            <a href="servicios.php?accion=editar&id=<?= (int) $servicio['id'] ?>">
                                Modificar
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

    <?php endif; ?>
</section>

<?php
// Liberamos el resultado y cerramos la consulta.
$resultadoServicios->free();
$consultaListado->close();

// ============================================================
// FORMULARIO PARA INSERTAR O MODIFICAR
// ============================================================
// Si venimos de pulsar "Modificar", cargamos los datos
// del servicio seleccionado.

$servicioEditar = null;

if (isset($_GET['accion']) && $_GET['accion'] === 'editar') {

    $idEditar = (int) ($_GET['id'] ?? 0);

    if ($idEditar > 0) {

        $consultaEditar = $db->prepare("
            SELECT id, descripcion, duracion, precio
            FROM servicio
            WHERE id = ?
        ");

        $consultaEditar->bind_param('i', $idEditar);
        $consultaEditar->execute();

        $resultadoEditar = $consultaEditar->get_result();
        $servicioEditar = $resultadoEditar->fetch_assoc();

        $resultadoEditar->free();
        $consultaEditar->close();
    }
}
?>

<!-- Formulario de servicio -->
<section>
    <h3>
        <?= $servicioEditar ? 'Modificar servicio' : 'Insertar nuevo servicio' ?>
    </h3>

    <form method="post" action="servicios.php">

        <!-- Campo oculto para saber qué acción realizar -->
        <input 
            type="hidden" 
            name="accion" 
            value="<?= $servicioEditar ? 'modificar' : 'insertar' ?>"
        >

        <!-- Si estamos editando, enviamos también el id -->
        <?php if ($servicioEditar): ?>
            <input 
                type="hidden" 
                name="id" 
                value="<?= (int) $servicioEditar['id'] ?>"
            >
        <?php endif; ?>

        <label for="descripcion">Descripción</label>
        <input 
            type="text" 
            id="descripcion" 
            name="descripcion"
            value="<?= $servicioEditar ? escapar($servicioEditar['descripcion']) : '' ?>"
            required
        >

        <label for="duracion">Duración (minutos)</label>
        <input 
            type="number" 
            id="duracion" 
            name="duracion"
            value="<?= $servicioEditar ? (int) $servicioEditar['duracion'] : '' ?>"
            required
        >

        <label for="precio">Precio (€)</label>
        <input 
            type="number" 
            id="precio" 
            name="precio"
            step="0.01"
            value="<?= $servicioEditar ? $servicioEditar['precio'] : '' ?>"
            required
        >

        <button type="submit">
            <?= $servicioEditar ? 'Guardar cambios' : 'Insertar servicio' ?>
        </button>
    </form>
</section>

<?php
// Mostramos el pie de página común.
mostrarPie();