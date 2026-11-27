<?php
// =====================================================
// AsisNota: protección de páginas y permisos por rol
// Se incluye al inicio de cada página que necesita sesión.
// =====================================================

// 1. Recuperar la sesión (solo si todavía no se inició)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Si no hay usuario en la sesión, mandarlo al login
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

// 3. ¿El usuario que inició sesión es director?
//    Devuelve true (sí) o false (no).
function es_director(): bool
{
    return ($_SESSION['rol'] ?? '') === 'director';
}

// 4. Para páginas que SOLO puede abrir el director.
//    Si no es director, lo regresa a la página de inicio.
function solo_director(): void
{
    if (!es_director()) {
        header('Location: inicio.php');
        exit;
    }
}