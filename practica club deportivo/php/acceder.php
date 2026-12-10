<?php
require_once 'conexion.php';
require_once 'consultas.php';
require_once 'funciones.php';

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $clave   = $_POST['clave'] ?? '';

    if (iniciarSesion($db, $usuario, $clave)) {
        header('Location: ../index.php');
        exit;
    }
    $mensaje = 'Usuario o contraseña incorrectos.';
}

mostrarCabecera('Acceder');
?>

<h2>Acceder</h2>

<?php if ($mensaje !== '') mostrarMensaje($mensaje, 'error'); ?>

<form method="post" action="acceder.php" class="form-acceso">
    <label for="usuario">Usuario</label>
    <input type="text" id="usuario" name="usuario" required>

    <label for="clave">Contraseña</label>
    <input type="password" id="clave" name="clave" required>

    <button type="submit">Entrar</button>
</form>

<?php mostrarPie();