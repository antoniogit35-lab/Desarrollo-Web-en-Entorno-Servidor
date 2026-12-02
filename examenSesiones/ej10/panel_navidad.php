<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login.php');
    exit;
}

$_SESSION['accesos'] = ($_SESSION['accesos'] ?? 0) + 1;

$decoracionesPermitidas = ["arbol", "luces", "estrella"];
$decoracionRecibida = $_GET['decoracion'] ?? null;

if (in_array($decoracionRecibida, $decoracionesPermitidas, true)) {
    $_SESSION['decoracion'] = $decoracionRecibida;
}

$decoracion = $_SESSION['decoracion'] ?? 'arbol';
$nombre = $_SESSION['nombre'] ?? 'Invitado';
$totalRegalos = count($_SESSION['regalos'] ?? []);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel navideño</title>
</head>
<body>
    <h1>Panel navideño</h1>
    <p>Nombre: <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></p>
    <p>Número de Accesos: <?= (int) $_SESSION['accesos'] ?></p>
    <p>Decoración: <?= htmlspecialchars($decoracion, ENT_QUOTES, 'UTF-8') ?></p>
    <p>Regalos guardados: <?= $totalRegalos ?></p>

    <a href="?decoracion=arbol">Árbol</a> |
    <a href="?decoracion=luces">Luces</a> |
    <a href="?decoracion=estrella">Estrella</a> |
    <a href="../ej8/logout.php">Cerrar sesión</a>
</body>
</html>