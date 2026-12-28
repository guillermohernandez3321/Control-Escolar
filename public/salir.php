<?php
// =====================================================
// AsisNota: cerrar sesión
// Borra los datos de la sesión y regresa al login.
// =====================================================

// 1. Recuperar la sesión actual
require_once __DIR__ . '/../includes/sesion.php';

// 2. Vaciar los datos guardados (usuario_id, nombre, rol...)
$_SESSION = [];

// 3. Borrar la "credencial" (cookie) de sesión del navegador
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// 4. Destruir la sesión en el servidor
session_destroy();

// 5. Regresar al login
header('Location: login.php');
exit;
