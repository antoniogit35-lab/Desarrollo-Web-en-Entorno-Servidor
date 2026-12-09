<?php
session_start();
require_once "conexion.php";
$db = conectar();
$mensaje = "";

function login_existe($db, $login, $excluir_id = 0) {
    $s = $db->prepare("SELECT COUNT(*) FROM usuarios WHERE login = ? AND id <> ?");
    $s->execute([$login, $excluir_id]);
    return $s->fetchColumn() > 0;
}

// REGISTRO (sin sesión)
if (!isset($_SESSION["id"]) && isset($_POST["registrar"])) {
    $login = trim($_POST["login"]);
    $nombre = trim($_POST["nombre_completo"]);
    $pass = $_POST["password"];
    $tipo = $_POST["tipo"];

    if ($login === "" || $nombre === "" || $pass === "") {
        $mensaje = "Rellena todos los campos";
    } else if (!in_array($tipo, ["socio", "normal"])) {   // nunca admin
        $mensaje = "Tipo de usuario no válido";
    } else if (login_existe($db, $login)) {
        $mensaje = "Ese login ya existe";
    } else {
        $s = $db->prepare("INSERT INTO usuarios (login, nombre_completo, password, tipo) VALUES (?,?,?,?)");
        $s->execute([$login, $nombre, password_hash($pass, PASSWORD_DEFAULT), $tipo]);
        $mensaje = "Registro correcto, ya puedes iniciar sesión";
    }
}

// MODIFICAR (normal / socio)
if (isset($_SESSION["id"]) && $_SESSION["tipo"] != "admin" && isset($_POST["modificar"])) {
    $login = trim($_POST["login"]);
    $nombre = trim($_POST["nombre_completo"]);

    if ($login === "" || $nombre === "") {
        $mensaje = "Login y nombre no pueden estar vacíos";
    } else if (login_existe($db, $login, $_SESSION["id"])) {
        $mensaje = "Ese login ya está en uso";
    } else {
        if ($_POST["password"] !== "") {   // si se deja vacío, se mantiene la actual
            $s = $db->prepare("UPDATE usuarios SET login=?, nombre_completo=?, password=? WHERE id=?");
            $s->execute([$login, $nombre, password_hash($_POST["password"], PASSWORD_DEFAULT), $_SESSION["id"]]);
        } else {
            $s = $db->prepare("UPDATE usuarios SET login=?, nombre_completo=? WHERE id=?");
            $s->execute([$login, $nombre, $_SESSION["id"]]);
        }
        $_SESSION["nombre"] = $login;
        $mensaje = "Datos actualizados";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
<?php require_once "header.php"; ?>
<main>
    <h2>Usuarios</h2>
    <?php if ($mensaje) echo "<p><strong>" . htmlspecialchars($mensaje) . "</strong></p>"; ?>

    <?php if (!isset($_SESSION["id"])): ?>
        <h3>Registro</h3>
        <form method="POST">
            <label>Login:</label>
            <input type="text" name="login" required><br><br>
            <label>Nombre completo:</label>
            <input type="text" name="nombre_completo" required><br><br>
            <label>Contraseña:</label>
            <input type="password" name="password" required><br><br>
            <label>Tipo:</label>
            <select name="tipo">
                <option value="normal">Normal</option>
                <option value="socio">Socio</option>
            </select><br><br>
            <button type="submit" name="registrar">Registrarse</button>
        </form>

    <?php elseif ($_SESSION["tipo"] == "admin"): ?>
        <h3>Lista de usuarios</h3>
        <table border="1" cellpadding="5">
            <tr><th>ID</th><th>Login</th><th>Nombre</th><th>Tipo</th><th>Acción</th></tr>
            <?php
            foreach ($db->query("SELECT id, login, nombre_completo, tipo FROM usuarios") as $u) {
                echo "<tr><td>{$u['id']}</td>
                      <td>" . htmlspecialchars($u['login']) . "</td>
                      <td>" . htmlspecialchars($u['nombre_completo']) . "</td>
                      <td>{$u['tipo']}</td><td>";
                if ($u['tipo'] != 'admin') {
                    echo "<form method='POST' action='borrar_usuario.php' onsubmit=\"return confirm('¿Borrar usuario?');\">
                            <input type='hidden' name='id' value='{$u['id']}'>
                            <button type='submit'>Borrar</button>
                          </form>";
                }
                echo "</td></tr>";
            }
            ?>
        </table>

    <?php else:
        $s = $db->prepare("SELECT login, nombre_completo, tipo FROM usuarios WHERE id = ?");
        $s->execute([$_SESSION["id"]]);
        $yo = $s->fetch(PDO::FETCH_ASSOC);
    ?>
        <h3>Mis datos</h3>
        <form method="POST">
            <label>Login:</label>
            <input type="text" name="login" value="<?= htmlspecialchars($yo['login']) ?>" required><br><br>
            <label>Nombre completo:</label>
            <input type="text" name="nombre_completo" value="<?= htmlspecialchars($yo['nombre_completo']) ?>" required><br><br>
            <label>Nueva contraseña (vacío = no cambiar):</label>
            <input type="password" name="password"><br><br>
            <label>Tipo:</label>
            <input type="text" value="<?= $yo['tipo'] ?>" disabled><br><br>
            <button type="submit" name="modificar">Guardar cambios</button>
        </form>
    <?php endif; ?>
</main>
<footer><?php require_once "footer.php"; ?></footer>
</body>
</html>