<?php
/**
 * socios.php
 * 
 * Gestión de socios del Club de Taekwondo Nonote.
 * 
 * Permite:
 * - Listar todos los socios.
 * - Buscar socios por nombre o teléfono.
 * - Insertar nuevos socios.
 * - Modificar los datos de un socio existente.
 */

// Incluimos la conexión a la base de datos.
require_once 'conexion.php';

// Incluimos las funciones comunes.
require_once 'funciones.php';

// Variable para almacenar mensajes al usuario.
$mensaje = '';
$tipoMensaje = 'info';

// ============================================================
// INSERTAR NUEVO SOCIO
// ============================================================
if (isset($_POST['accion']) && $_POST['accion'] === 'insertar') {

    // Recogemos los datos del formulario.
    $nombre = trim($_POST['nombre'] ?? '');
    $edad = (int) ($_POST['edad'] ?? 0);
    $usuario = trim($_POST['usuario'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $foto = trim($_POST['foto'] ?? '');

    // Comprobamos que los campos obligatorios no estén vacíos.
    if (
        $nombre === '' ||
        $usuario === '' ||
        $password === '' ||
        $telefono === '' ||
        $foto === ''
    ) {
        $mensaje = 'Debes rellenar todos los campos obligatorios.';
        $tipoMensaje = 'error';

    } else {

        try {
            // Consulta preparada para insertar un nuevo socio.
            $consulta = $db->prepare("
                INSERT INTO socio
                (nombre, edad, usuario, password, telefono, foto)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            // Vinculamos los parámetros.
            // s = string, i = integer
            $consulta->bind_param(
                'sissss',
                $nombre,
                $edad,
                $usuario,
                $password,
                $telefono,
                $foto
            );

            // Ejecutamos la consulta.
            $consulta->execute();

            $mensaje = 'Socio insertado correctamente.';
            $tipoMensaje = 'correcto';

            // Cerramos la consulta.
            $consulta->close();

        } catch (mysqli_sql_exception $error) {

            // Si el usuario ya existe, MySQL lanza un error
            // por la restricción UNIQUE.
            if ($error->getCode() === 1062) {
                $mensaje = 'El usuario introducido ya existe.';
            } else {
                $mensaje = 'No se ha podido insertar el socio.';
            }

            $tipoMensaje = 'error';

            // Guardamos el error técnico en el log.
            error_log('Error al insertar socio: ' . $error->getMessage());
        }
    }
}

// ============================================================
// MODIFICAR SOCIO EXISTENTE
// ============================================================
if (isset($_POST['accion']) && $_POST['accion'] === 'modificar') {

    // Recogemos los datos del formulario.
    $id = (int) ($_POST['id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $edad = (int) ($_POST['edad'] ?? 0);
    $usuario = trim($_POST['usuario'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $foto = trim($_POST['foto'] ?? '');

    // Comprobamos que el id sea válido.
    if ($id <= 0) {
        $mensaje = 'Socio no válido.';
        $tipoMensaje = 'error';

    } elseif (
        $nombre === '' ||
        $usuario === '' ||
        $password === '' ||
        $telefono === '' ||
        $foto === ''
    ) {
        $mensaje = 'Debes rellenar todos los campos obligatorios.';
        $tipoMensaje = 'error';

    } else {

        try {
            // Consulta preparada para modificar un socio.
            $consulta = $db->prepare("
                UPDATE socio
                SET nombre = ?,
                    edad = ?,
                    usuario = ?,
                    password = ?,
                    telefono = ?,
                    foto = ?
                WHERE id = ?
            ");

            // Vinculamos los parámetros.
            $consulta->bind_param(
                'sissssi',
                $nombre,
                $edad,
                $usuario,
                $password,
                $telefono,
                $foto,
                $id
            );

            // Ejecutamos la consulta.
            $consulta->execute();

            $mensaje = 'Socio modificado correctamente.';
            $tipoMensaje = 'correcto';

            // Cerramos la consulta.
            $consulta->close();

        } catch (mysqli_sql_exception $error) {

            if ($error->getCode() === 1062) {
                $mensaje = 'El usuario introducido ya existe.';
            } else {
                $mensaje = 'No se ha podido modificar el socio.';
            }

            $tipoMensaje = 'error';

            error_log('Error al modificar socio: ' . $error->getMessage());
        }
    }
}

// ============================================================
// BUSCAR SOCIOS
// ============================================================
// La búsqueda puede ser por nombre o por teléfono.
// Si no hay búsqueda, se muestran todos los socios.

$textoBusqueda = trim($_GET['busqueda'] ?? '');

if ($textoBusqueda !== '') {

    // Preparamos el patrón para buscar coincidencias parciales.
    $patron = '%' . $textoBusqueda . '%';

    $consultaListado = $db->prepare("
        SELECT id, nombre, edad, usuario, password, telefono, foto
        FROM socio
        WHERE nombre LIKE ? OR telefono LIKE ?
        ORDER BY nombre ASC
    ");

    $consultaListado->bind_param('ss', $patron, $patron);

} else {

    $consultaListado = $db->prepare("
        SELECT id, nombre, edad, usuario, password, telefono, foto
        FROM socio
        ORDER BY nombre ASC
    ");
}

// Ejecutamos la consulta.
$consultaListado->execute();
$resultadoSocios = $consultaListado->get_result();

// Mostramos la cabecera común.
mostrarCabecera('Socios');
?>

<h2>Gestión de socios</h2>

<?php
// Mostramos el mensaje si existe.
if ($mensaje !== '') {
    mostrarMensaje($mensaje, $tipoMensaje);
}
?>

<!-- Formulario de búsqueda -->
<form method="get" action="socios.php">
    <label for="busqueda">Buscar socio por nombre o teléfono</label>
    <input 
        type="text" 
        id="busqueda" 
        name="busqueda" 
        value="<?= escapar($textoBusqueda) ?>"
    >

    <button type="submit">Buscar</button>
</form>

<!-- Listado de socios -->
<section>
    <h3>Listado de socios</h3>

    <?php if ($resultadoSocios->num_rows === 0): ?>
        <p class="mensaje mensaje-info">
            No se han encontrado socios.
        </p>
    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nombre</th>
                    <th>Edad</th>
                    <th>Usuario</th>
                    <th>Teléfono</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>
                <?php while ($socio = $resultadoSocios->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <img 
                                src="<?= escapar($socio['foto']) ?>" 
                                alt="Foto de <?= escapar($socio['nombre']) ?>"
                                class="imagen-miniatura"
                            >
                        </td>

                        <td><?= escapar($socio['nombre']) ?></td>
                        <td><?= (int) $socio['edad'] ?></td>
                        <td><?= escapar($socio['usuario']) ?></td>
                        <td><?= escapar($socio['telefono']) ?></td>

                        <td>
                            <a href="socios.php?accion=editar&id=<?= (int) $socio['id'] ?>">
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
$resultadoSocios->free();
$consultaListado->close();

// ============================================================
// FORMULARIO PARA INSERTAR O MODIFICAR
// ============================================================
// Si venimos de pulsar "Modificar", cargamos los datos
// del socio seleccionado para editarlos.

$socioEditar = null;

if (isset($_GET['accion']) && $_GET['accion'] === 'editar') {

    $idEditar = (int) ($_GET['id'] ?? 0);

    if ($idEditar > 0) {

        $consultaEditar = $db->prepare("
            SELECT id, nombre, edad, usuario, password, telefono, foto
            FROM socio
            WHERE id = ?
        ");

        $consultaEditar->bind_param('i', $idEditar);
        $consultaEditar->execute();

        $resultadoEditar = $consultaEditar->get_result();
        $socioEditar = $resultadoEditar->fetch_assoc();

        $resultadoEditar->free();
        $consultaEditar->close();
    }
}
?>

<!-- Formulario de socio -->
<section>
    <h3>
        <?= $socioEditar ? 'Modificar socio' : 'Insertar nuevo socio' ?>
    </h3>

    <form 
        method="post" 
        action="socios.php"
    >

        <!-- Campo oculto para saber qué acción realizar -->
        <input 
            type="hidden" 
            name="accion" 
            value="<?= $socioEditar ? 'modificar' : 'insertar' ?>"
        >

        <!-- Si estamos editando, enviamos también el id -->
        <?php if ($socioEditar): ?>
            <input 
                type="hidden" 
                name="id" 
                value="<?= (int) $socioEditar['id'] ?>"
            >
        <?php endif; ?>

        <label for="nombre">Nombre</label>
        <input 
            type="text" 
            id="nombre" 
            name="nombre"
            value="<?= $socioEditar ? escapar($socioEditar['nombre']) : '' ?>"
            required
        >

        <label for="edad">Edad</label>
        <input 
            type="number" 
            id="edad" 
            name="edad"
            value="<?= $socioEditar ? (int) $socioEditar['edad'] : '' ?>"
            required
        >

        <label for="usuario">Usuario</label>
        <input 
            type="text" 
            id="usuario" 
            name="usuario"
            value="<?= $socioEditar ? escapar($socioEditar['usuario']) : '' ?>"
            required
        >

        <label for="password">Contraseña</label>
        <input 
            type="password" 
            id="password" 
            name="password"
            value="<?= $socioEditar ? escapar($socioEditar['password']) : '' ?>"
            required
        >

        <label for="telefono">Teléfono</label>
        <input 
            type="text" 
            id="telefono" 
            name="telefono"
            value="<?= $socioEditar ? escapar($socioEditar['telefono']) : '' ?>"
            required
        >

        <label for="foto">Ruta de la foto</label>
        <input 
            type="text" 
            id="foto" 
            name="foto"
            value="<?= $socioEditar ? escapar($socioEditar['foto']) : '' ?>"
            required
        >

        <button type="submit">
            <?= $socioEditar ? 'Guardar cambios' : 'Insertar socio' ?>
        </button>
    </form>
</section>

<?php
// Mostramos el pie de página común.
mostrarPie();