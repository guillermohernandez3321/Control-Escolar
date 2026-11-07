<?php
// =====================================================
// AsisNota: parte de arriba de las páginas internas
// Antes de incluirlo, la página debe definir $titulo.
// =====================================================
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AsisNota - <?= htmlspecialchars($titulo ?? '') ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <strong>AsisNota</strong>
        <a href="salir.php">Cerrar sesión</a>
    </header>

    <main>