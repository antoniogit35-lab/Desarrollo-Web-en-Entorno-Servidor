<?php

session_start();

$visitante = $_SESSION['visitante'] ?? 'invitado';

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feliz Navidad</title>
</head>
<body>
    <p> ¡¡Feliz Navidad, <?= htmlspecialchars($visitante, ENT_QUOTES, 'UTF-8'); ?>!!</p>
</body>
</html>