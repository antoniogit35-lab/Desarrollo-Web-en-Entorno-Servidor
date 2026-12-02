<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login.php');
    exit;
}

$tiempoMaximo = 600;
$ultimoAcceso = $_SESSION['ultimo_acceso'] ?? 0;

if (time() - $ultimoAcceso > $tiempoMaximo) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), 
            '', 
            time() - 42000,
            $p['path'], 
            $p['domain'], 
            $p['secure'], 
            $p['httponly']);
    }
    session_destroy();
    header('Location: ../login.php?expirada=1');
    exit;
}

$_SESSION['ultimo_acceso'] = time();