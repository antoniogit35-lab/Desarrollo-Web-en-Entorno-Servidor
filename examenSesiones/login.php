<?php

    $hayError = $_GET['error'] ?? '';

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesion</title>
</head>
<body>
    Iniciar Sesion

    <?php if($hayError) :?>
        <p> Error Login </p>
    <?php endif ?>

    <form action="procesar_login.php" method="post">
        <label for="">Usuario</label>
        <input type="text" name="usuario" required>
        <label for="">Contraseña</label>
        <input type="password" name="contraseña" required>
        <button type = "submit">Enviar</button>
    </form>
</body>
</html>