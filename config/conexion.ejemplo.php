<?php
// =====================================================
// AsisNota: conexión a la base de datos MySQL
// Este archivo se incluye en las páginas que necesitan usar la base de datos.
// =====================================================

// 1. Datos de conexión (cámbialos según tu computadora)
$servidor   = 'localhost';   // dónde está MySQL (tu propia computadora)
$puerto     = '3306';        // puerto de MySQL (el normal es 3306)
$base_datos = 'asisnota';    // nombre de la base de datos
$usuario    = 'root';        // usuario de MySQL
$contrasena = 'TU CONTRASEÑA AQUI';  // la misma contraseña que usas en Workbench

// 2. Intentar conectarse
try {
    $conexion = new PDO(
        "mysql:host=$servidor;port=$puerto;dbname=$base_datos;charset=utf8mb4",
        $usuario,
        $contrasena,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // si hay un error, avisar
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // resultados con nombre de columna
            PDO::ATTR_EMULATE_PREPARES   => false,                  // más seguro
        ]
    );
} catch (PDOException $e) {
    // 3. Si falla: guardar el detalle técnico en el registro de errores de PHP
    //    y mostrar al usuario un mensaje sencillo (sin datos que ayuden a un atacante)
    error_log('AsisNota - error de conexión: ' . $e->getMessage());
    die('No se pudo conectar con la base de datos. Revisa que MySQL esté encendido.');
}