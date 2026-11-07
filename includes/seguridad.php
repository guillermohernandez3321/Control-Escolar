<?php
// =====================================================
// AsisNota: protección de páginas
// Se incluye al inicio de cada página que necesita sesión.
// Si nadie inició sesión, lo manda al login.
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