<?php
require 'php/conexion.php';
$hash = password_hash('Nonote2026', PASSWORD_DEFAULT);
$db->query("UPDATE socio SET password = '$hash'");
echo 'Hecho';