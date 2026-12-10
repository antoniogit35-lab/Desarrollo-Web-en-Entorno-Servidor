<?php
/**
 * servicios.php
 *
 * Gestión de servicios: listar, buscar por nombre, insertar y
 * modificar. No se pueden borrar servicios.
 * Las consultas están en consultas.php.
 */

require_once 'conexion.php';
require_once 'consultas.php';
require_once 'funciones.php';

$mensaje = '';
$tipoMensaje = 'info';

/** Recoge y limpia los datos del formulario de servicio. */
function recogerDatosServicio(): array {
    return [
        'descripcion' => trim($_POST['descripcion'] ?? ''),
        'duracion'    => (int) ($_POST['duracion'] ?? 0),
        'precio'      => (float) ($_POST['precio'] ?? 0),
    ];
}

/** Comprueba que los datos sean válidos. */
function datosServicioValidos(array $d): bool {
    return $d['descripcion'] !== '' && $d['duracion'] > 0 && $d['precio'] > 0;
}

// ============================================================
// INSERTAR O MODIFICAR (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && esAdmin()) {

    $accion = $_POST['accion'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);
    $datos  = recogerDatosServicio();

    if (!in_array($accion, ['insertar', 'modificar'], true)) {
        $mensaje = 'Acción no válida.';
        $tipoMensaje = 'error';

    } elseif (!datosServicioValidos($datos)) {
        $mensaje = 'Debes rellenar correctamente todos los campos.';
        $tipoMensaje = 'error';

    } elseif ($accion === 'modificar' && $id <= 0) {
        $mensaje = 'Servicio no válido.';
        $tipoMensaje = 'error';

    } else {
        try {
            if ($accion === 'insertar') {
                insertarServicio($db, $datos);
                $mensaje = 'Servicio insertado correctamente.';
            } else {
                modificarServicio($db, $id, $datos);
                $mensaje = 'Servicio modificado correctamente.';
            }
            $tipoMensaje = 'correcto';

        } catch (mysqli_sql_exception $error) {
            $mensaje = 'No se ha podido guardar el servicio.';
            $tipoMensaje = 'error';
            error_log('Error en servicios: ' . $error->getMessage());
        }
    }
}

// ============================================================
// DATOS PARA MOSTRAR
// ============================================================
$textoBusqueda = trim($_GET['busqueda'] ?? '');
$servicios = listarServicios($db, $textoBusqueda);

$servicioEditar = null;
if (esAdmin() && ($_GET['accion'] ?? '') === 'editar') {
    $idEditar = (int) ($_GET['id'] ?? 0);
    if ($idEditar > 0) {
        $servicioEditar = obtenerServicio($db, $idEditar);
    }
}

mostrarCabecera('Servicios');
?>

<h2><?= esAdmin() ? 'Gestión de servicios' : 'Servicios' ?></h2>

<?php
if ($mensaje !== '') {
    mostrarMensaje($mensaje, $tipoMensaje);
}
?>

<!-- Búsqueda (solo por nombre) -->
<form method="get" action="servicios.php">
    <label for="busqueda">Buscar servicio por nombre</label>
    <input type="text" id="busqueda" name="busqueda" value="<?= escapar($textoBusqueda) ?>">
    <button type="submit">Buscar</button>
</form>

<!-- Listado -->
<section>
    <h3>Listado de servicios</h3>

    <?php if (empty($servicios)): ?>
        <p class="mensaje mensaje-info">No se han encontrado servicios.</p>
    <?php else: ?>
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Descripción</th>
                        <th>Duración (minutos)</th>
                        <th>Precio</th>
                        <?php if (esAdmin()): ?><th>Acciones</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($servicios as $servicio): ?>
                        <tr>
                            <td><?= escapar($servicio['descripcion']) ?></td>
                            <td><?= (int) $servicio['duracion'] ?></td>
                            <td><?= number_format((float) $servicio['precio'], 2, ',', '.') ?> €</td>
                            <td>
                                <?php if (esAdmin()): ?>
                                <td><a href="servicios.php?accion=editar&id=<?= (int) $servicio['id'] ?>">Modificar</a></td>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- Formulario de inserción / modificación -->
<?php if (esAdmin()): ?>
    <section>
        <h3><?= $servicioEditar ? 'Modificar servicio' : 'Insertar nuevo servicio' ?></h3>

        <form method="post" action="servicios.php" data-validar="servicio">

            <input type="hidden" name="accion" value="<?= $servicioEditar ? 'modificar' : 'insertar' ?>">

            <?php if ($servicioEditar): ?>
                <input type="hidden" name="id" value="<?= (int) $servicioEditar['id'] ?>">
            <?php endif; ?>

            <label for="descripcion">Descripción</label>
            <input type="text" id="descripcion" name="descripcion"
                value="<?= $servicioEditar ? escapar($servicioEditar['descripcion']) : '' ?>" required>

            <label for="duracion">Duración (minutos)</label>
            <input type="number" id="duracion" name="duracion"
                value="<?= $servicioEditar ? (int) $servicioEditar['duracion'] : '' ?>" required>

            <label for="precio">Precio (€)</label>
            <input type="number" id="precio" name="precio" step="0.01"
                value="<?= $servicioEditar ? escapar($servicioEditar['precio']) : '' ?>" required>

            <button type="submit"><?= $servicioEditar ? 'Guardar cambios' : 'Insertar servicio' ?></button>
        </form>
    </section>
<?php endif; ?>

<?php
mostrarPie();