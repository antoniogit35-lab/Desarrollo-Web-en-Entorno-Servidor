<?php
session_start();
require_once "conexion.php";

$db = conectar();
$stmt = $db->prepare("SELECT * FROM usuarios WHERE login = ?");
$stmt->execute([$_POST["username"]]);
$u = $stmt->fetch(PDO::FETCH_ASSOC);

if ($u && password_verify($_POST["password"], $u["password"])) {
    $_SESSION["id"] = $u["id"];
    $_SESSION["nombre"] = $u["login"];
    $_SESSION["tipo"] = $u["tipo"];
} else {
    $_SESSION["error"] = "Usuario o contraseña incorrectos";
}
header("Location:" . $_POST["origen"]);
?>