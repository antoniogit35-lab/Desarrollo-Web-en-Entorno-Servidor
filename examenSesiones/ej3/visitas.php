<?php

session_start();

$_SESSION['visitas'] = ($_SESSION['visitas'] ?? 0) +1;

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contador de visitas</title>
</head>
<body>
    <p>Has visitado esta página <?= htmlspecialchars($_SESSION['visitas'], ENT_QUOTES, 'UTF-8'); ?> veces</p>
</body>
</html>