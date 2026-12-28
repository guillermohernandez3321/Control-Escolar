<?php
// =====================================================
// AsisNota: iniciar la sesión de forma segura
// Lo usan login.php, salir.php y seguridad.php.
// =====================================================

if (session_status() === PHP_SESSION_NONE) {
    // La "credencial" (cookie) de sesión:
    // - httponly: JavaScript no la puede leer (protege si alguien mete código en la página)
    // - samesite Lax: otras páginas de internet no la pueden usar para enviar formularios
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
