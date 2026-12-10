<?php
session_start();

const ADMIN_ID = 0;
const ADMIN_NOMBRE = 'Administrador';
const ADMIN_USUARIO = 'admin';
const ADMIN_HASH = '$2y$10$Ql32U8ZWPE8eJOA4Gobr8.1ZeW8OpK5PVzHlIArolfpKdbzAjnpWm';

function estaLogueado(): bool { return isset($_SESSION['rol']); }
function esAdmin(): bool   { return ($_SESSION['rol'] ?? '') === 'admin'; }
function esCliente(): bool { return ($_SESSION['rol'] ?? '') === 'cliente'; }

/** Redirige si el rol no coincide. $roles: ['admin'], ['cliente'], ['admin','cliente'] */
function requerirRol(array $roles, string $raiz = '../'): void {
    if (!estaLogueado()) {
        header('Location: ' . $raiz . 'php/acceder.php?error=acceso');
        exit;
    }
    if (!in_array($_SESSION['rol'], $roles, true)) {
        header('Location: ' . $raiz . 'index.php?error=permiso');
        exit;
    }
}

function iniciarSesion(mysqli $db, string $usuario, string $clave): bool {
    if ($usuario === ADMIN_USUARIO) {
        if (!password_verify($clave, ADMIN_HASH)) return false;
        session_regenerate_id(true);
        $_SESSION = ['rol' => 'admin', 'id' => ADMIN_ID, 'nombre' => ADMIN_NOMBRE];
        return true;
    }
    $socio = obtenerFila($db, "SELECT id, nombre, password FROM socio WHERE usuario = ?", 's', [$usuario]);
    if (!$socio || !password_verify($clave, $socio['password'])) return false;
    session_regenerate_id(true);
    $_SESSION = ['rol' => 'cliente', 'id' => (int)$socio['id'], 'nombre' => $socio['nombre']];
    return true;
}