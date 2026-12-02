<?php
/**
 * conexion.php
 * 
 * Establece la conexión con la base de datos club_deportivo.
 * Este archivo será incluido desde las demás páginas PHP.
 */

// Evita que se muestren errores de PHP al usuario final.
// Los errores se guardarán en el log del servidor.
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Activa el modo estricto de MySQLi:
// convierte los errores de MySQL en excepciones PHP.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Datos de conexión locales.
    // Ajusta el usuario y la contraseña si tu XAMPP usa otros.
    $servidor = 'localhost';
    $usuario = 'root';
    $password = '';
    $baseDatos = 'club_deportivo';
    $puerto = 3307;

    // Creamos la conexión mediante MySQLi orientado a objetos.
    $db = new mysqli(
        $servidor,
        $usuario,
        $password,
        $baseDatos,
        $puerto
    );

    // Establecemos el juego de caracteres para admitir tildes,
    // eñes y otros caracteres especiales correctamente.
    $db->set_charset('utf8mb4');

} catch (mysqli_sql_exception $error) {

    // Si falla la conexión, mostramos un mensaje genérico.
    // No mostramos detalles técnicos al usuario por seguridad.
    http_response_code(500);

    echo '<h1>Error de conexión</h1>';
    echo '<p>No se ha podido conectar con la base de datos.</p>';
    echo '<p>Comprueba que MySQL esté iniciado y que la base de datos 
          <strong>club_deportivo</strong> esté importada.</p>';

    // Detalle técnico solo en el log del servidor.
    error_log('Error de conexión MySQL: ' . $error->getMessage());

    exit;
}