<?php

session_start();

$regalo = $_POST['regalo'] ?? '';

$_SESSION['regalos'][] = $regalo;

header('Location: lista_regalos.php');
exit;