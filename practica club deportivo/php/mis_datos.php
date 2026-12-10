<?php
require_once 'conexion.php';
require_once 'consultas.php';
require_once 'funciones.php';

requerirRol(['cliente']);

$idCliente = (int) $_SESSION['id'];
$mensaje = '';
$tipoMensaje = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $telefono = trim($_POST['telefono'] ?? '');
    $foto     = trim($_POST['foto'] ?? '');
    $password = $_POST['password'] ?? '';

    $telefonoOk = preg_match('/^(?:\+34 ?)?[6-9]\d{2}(?: ?\d{3}){2}$/', $telefono);
    $fotoOk     = preg_match('/^img\/[\w\-\/]+\.(?:jpe?g|png|webp)$/i', $foto);
    $passwordOk = $password === '' || preg_match('/^[A-Za-z][A-Za-z0-9_]{7,15}$/', $password);

    if (!$telefonoOk || !$fotoOk || !$passwordOk) {
        $mensaje = 'Revisa los datos: teléfono, foto o contraseña no son válidos.';
        $tipoMensaje = 'error';
    } else {
        try {
            $hash = $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : null;
            modificarDatosCliente($db, $idCliente, $telefono, $foto, $hash);
            $mensaje = 'Datos actualizados correctamente.';
            $tipoMensaje = 'correcto';
        } catch (mysqli_sql_exception $error) {
            $mensaje = 'No se han podido guardar los cambios.';
            $tipoMensaje = 'error';
            error_log('Error en mis datos: ' . $error->getMessage());
        }
    }
}

$socio = obtenerSocio($db, $idCliente);

mostrarCabecera('Mis datos personales');
?>

<h2>Mis datos personales</h2>

<?php if ($mensaje !== '') mostrarMensaje($mensaje, $tipoMensaje); ?>

<section>
    <h3>Datos del club</h3>
    <article class="tarjeta">
        <img src="../<?= escapar($socio['foto']) ?>" alt="Mi foto" class="imagen-miniatura">
        <p><strong>Nombre:</strong> <?= escapar($socio['nombre']) ?></p>
        <p><strong>DNI:</strong> <?= escapar($socio['dni']) ?></p>
        <p><strong>Edad:</strong> <?= (int) $socio['edad'] ?></p>
        <p><strong>Usuario:</strong> <?= escapar($socio['usuario']) ?></p>
        <p><strong>Email:</strong> <?= escapar($socio['email']) ?></p>
        <p><strong>Socio desde:</strong> <?= escapar(formatearFecha($socio['fecha_alta'])) ?></p>
    </article>
</section>

<section>
    <h3>Modificar mis datos</h3>
    <form method="post" action="mis_datos.php" data-validar="misdatos">
        <label for="telefono">Teléfono</label>
        <input type="text" id="telefono" name="telefono" value="<?= escapar($socio['telefono']) ?>" required>

        <label for="foto">Ruta de la foto</label>
        <input type="text" id="foto" name="foto" value="<?= escapar($socio['foto']) ?>" required>

        <label for="password">Nueva contraseña (déjala vacía para no cambiarla)</label>
        <input type="password" id="password" name="password">

        <button type="submit">Guardar cambios</button>
    </form>
</section>

<?php mostrarPie();