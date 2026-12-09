<?php
session_start();
require_once "conexion.php";

if (isset($_SESSION["tipo"]) && $_SESSION["tipo"] == "admin" && isset($_POST["id"])) {
    $db = conectar();
    $s = $db->prepare("DELETE FROM usuarios WHERE id = ? AND tipo <> 'admin'");
    $s->execute([$_POST["id"]]);
}
header("Location:usuarios.php");
?>