<?php

session_start();

$regalos = $_SESSION['regalos'] ?? [];

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lista de regalos</title>
</head>
<body>
    <?php if (empty($regalos)): ?>
        <p>Lista vacía</p>
    <?php else: ?>
        <ul>
            <?php foreach ($regalos as $regalo): ?>
                <li><?= htmlspecialchars($regalo, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</body>
</html>