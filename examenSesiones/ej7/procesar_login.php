<?php
session_start();

$usuario = $_POST['usuario'] ?? '';
$clave = $_POST['clave'] ?? '';

if ($usuario === 'elfo' && $clave === 'navidad2026') {
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = 25;
    $_SESSION['nombre'] = 'Nicolás';
    $_SESSION['rol'] = 'elfo';
    $_SESSION['ultimo_acceso'] = time();

    header('Location: taller.php');
    exit;
}

header('Location: ../login.php?error=1');
exit;