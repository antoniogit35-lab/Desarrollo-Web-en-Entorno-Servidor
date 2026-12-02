<?php

session_start();

$decoracionesPermitidas = ["arbol", "luces", "estrella"];
$decoracionRecibida = $_GET['decoracion'] ?? null;

if (in_array($decoracionRecibida, $decoracionesPermitidas, true)) {
    $_SESSION['decoracion'] = $decoracionRecibida;
}

$decoracion = $_SESSION['decoracion'] ?? 'arbol';

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Decoración Preferida</title>
</head>
<body>
    <p>Tu decoración favorita: <?= htmlspecialchars($decoracion, ENT_QUOTES, 'UTF-8'); ?></p>
    <a href="?decoracion=arbol">Árbol</a>
    <a href="?decoracion=luces">Luces</a>
    <a href="?decoracion=estrella">Estrella</a>
</body>
</html>