<?php
/**
 * socios.php
 *
 * Gestión de socios: listar, buscar por nombre o teléfono,
 * insertar y modificar. Las consultas están en consultas.php.
 */

require_once 'conexion.php';
require_once 'consultas.php';
require_once 'funciones.php';

requerirRol(['admin']);

$mensaje = '';
$tipoMensaje = 'info';

/** Recoge y limpia los datos del formulario de socio. */
function recogerDatosSocio(): array {
    return [
        'nombre'   => trim($_POST['nombre'] ?? ''),
        'dni'      => strtoupper(trim($_POST['dni'] ?? '')),
        'edad'     => (int) ($_POST['edad'] ?? 0),
        'usuario'  => trim($_POST['usuario'] ?? ''),
        'password' => trim($_POST['password'] ?? ''),
        'telefono' => trim($_POST['telefono'] ?? ''),
        'email'    => trim($_POST['email'] ?? ''),
        'foto'     => trim($_POST['foto'] ?? ''),
    ];
}

/** Comprueba que no falte ningún dato obligatorio. */
function datosSocioCompletos(array $d, bool $exigirPassword): bool {
    return $d['nombre'] !== ''
        && preg_match('/^\d{8}[A-Z]$/', $d['dni'])
        && $d['edad'] > 0
        && $d['usuario'] !== ''
        && ($d['password'] !== '' || !$exigirPassword)
        && $d['telefono'] !== ''
        && filter_var($d['email'], FILTER_VALIDATE_EMAIL)
        && $d['foto'] !== '';
}

// ============================================================
// INSERTAR O MODIFICAR (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = $_POST['accion'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);
    $datos  = recogerDatosSocio();

    if (!in_array($accion, ['insertar', 'modificar'], true)) {
        $mensaje = 'Acción no válida.';
        $tipoMensaje = 'error';

    } elseif (!datosSocioCompletos($datos, $accion === 'insertar')) {
        $mensaje = 'Debes rellenar correctamente todos los campos.';
        $tipoMensaje = 'error';

    } elseif ($accion === 'modificar' && $id <= 0) {
        $mensaje = 'Socio no válido.';
        $tipoMensaje = 'error';

    } else {
        try {
            if ($accion === 'insertar') {
                $datos['password'] = password_hash($datos['password'], PASSWORD_DEFAULT);
                insertarSocio($db, $datos);
                $mensaje = 'Socio insertado correctamente.';
            } else {
                if ($datos['password'] === '') {
                    $actual = obtenerSocio($db, $id);
                    $datos['password'] = $actual['password'];
                } else {
                    $datos['password'] = password_hash($datos['password'], PASSWORD_DEFAULT);
                }
                modificarSocio($db, $id, $datos);
                $mensaje = 'Socio modificado correctamente.';
            }

        } catch (mysqli_sql_exception $error) {
            // 1062 = usuario duplicado (restricción UNIQUE)
            $mensaje = ($error->getCode() === 1062)
                ? 'El usuario introducido ya existe.'
                : 'No se ha podido guardar el socio.';
            $tipoMensaje = 'error';
            error_log('Error en socios: ' . $error->getMessage());
        }
    }
}

// ============================================================
// DATOS PARA MOSTRAR
// ============================================================
$textoBusqueda = trim($_GET['busqueda'] ?? '');
$socios = listarSocios($db, $textoBusqueda);

// Si se pulsó "Modificar", cargamos ese socio en el formulario.
$socioEditar = null;
if (($_GET['accion'] ?? '') === 'editar') {
    $idEditar = (int) ($_GET['id'] ?? 0);
    if ($idEditar > 0) {
        $socioEditar = obtenerSocio($db, $idEditar);
    }
}

mostrarCabecera('Socios');
?>

<h2>Gestión de socios</h2>

<?php
if ($mensaje !== '') {
    mostrarMensaje($mensaje, $tipoMensaje);
}
?>

<!-- Búsqueda -->
<form method="get" action="socios.php">
    <label for="busqueda">Buscar socio por nombre o teléfono</label>
    <input type="text" id="busqueda" name="busqueda" value="<?= escapar($textoBusqueda) ?>">
    <button type="submit">Buscar</button>
</form>

<!-- Listado -->
<section>
    <h3>Listado de socios</h3>

    <?php if (empty($socios)): ?>
        <p class="mensaje mensaje-info">No se han encontrado socios.</p>
    <?php else: ?>
        <div class="tabla-scroll">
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
                    <?php foreach ($socios as $socio): ?>
                        <tr>
                            <td>
                                <!-- ../ porque estamos dentro de php/ -->
                                <img
                                    src="../<?= escapar($socio['foto']) ?>"
                                    alt="Foto de <?= escapar($socio['nombre']) ?>"
                                    class="imagen-miniatura"
                                >
                            </td>
                            <td><?= escapar($socio['nombre']) ?></td>
                            <td><?= escapar($socio['dni']) ?></td>
                            <td><?= (int) $socio['edad'] ?></td>
                            <td><?= escapar($socio['usuario']) ?></td>
                            <td><?= escapar($socio['telefono']) ?></td>
                            <td><?= escapar($socio['email']) ?></td>
                            <td>
                                <a href="socios.php?accion=editar&id=<?= (int) $socio['id'] ?>">Modificar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- Formulario de inserción / modificación -->
<section>
    <h3><?= $socioEditar ? 'Modificar socio' : 'Insertar nuevo socio' ?></h3>

    <form method="post" action="socios.php" data-validar="socio">

        <input type="hidden" name="accion" value="<?= $socioEditar ? 'modificar' : 'insertar' ?>">

        <?php if ($socioEditar): ?>
            <input type="hidden" name="id" value="<?= (int) $socioEditar['id'] ?>">
        <?php endif; ?>

        <label for="nombre">Nombre</label>
        <input type="text" id="nombre" name="nombre"
               value="<?= $socioEditar ? escapar($socioEditar['nombre']) : '' ?>" required>

        <label for="dni">DNI</label>
        <input type="text" id="dni" name="dni"
            value="<?= $socioEditar ? escapar($socioEditar['dni']) : '' ?>" required>

        <label for="edad">Edad</label>
        <input type="number" id="edad" name="edad"
               value="<?= $socioEditar ? (int) $socioEditar['edad'] : '' ?>" required>

        <label for="usuario">Usuario</label>
        <input type="text" id="usuario" name="usuario"
               value="<?= $socioEditar ? escapar($socioEditar['usuario']) : '' ?>" required>

        <label for="password">Contraseña<?= $socioEditar ? ' (déjala vacía para no cambiarla)' : '' ?></label>
        <input type="password" id="password" name="password" 
                <?= $socioEditar ? '' : 'required' ?>>

        <label for="telefono">Teléfono</label>
        <input type="text" id="telefono" name="telefono"
               value="<?= $socioEditar ? escapar($socioEditar['telefono']) : '' ?>" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email"
            value="<?= $socioEditar ? escapar($socioEditar['email']) : '' ?>" required>

        <label for="foto">Ruta de la foto (ej: img/socios/antonio.jpg)</label>
        <input type="text" id="foto" name="foto"
               value="<?= $socioEditar ? escapar($socioEditar['foto']) : '' ?>" required>

        <button type="submit"><?= $socioEditar ? 'Guardar cambios' : 'Insertar socio' ?></button>
    </form>
</section>

<?php
mostrarPie();