<?php
// =====================================================
// AsisNota: página de prueba de la conexión
// Solo sirve para comprobar que PHP se conecta a MySQL.
// =====================================================

// 1. Traer el archivo de conexión (crea la variable $conexion)
require_once __DIR__ . '/../config/conexion.php';

// 2. Preguntarle a MySQL su versión
$version = $conexion->query('SELECT VERSION()')->fetchColumn();

// 3. Traer la lista de alumnos
$alumnos = $conexion->query('SELECT codigo_carnet, nombre, apellido FROM alumnos')->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>AsisNota - Prueba de conexión</title>
</head>
<body>
    <h1>✅ Conexión exitosa</h1>
    <p>PHP se conectó a MySQL versión <strong><?= htmlspecialchars($version) ?></strong>.</p>

    <h2>Alumnos en la base de datos</h2>
    <ul>
        <?php foreach ($alumnos as $alumno): ?>
            <li>
                <?= htmlspecialchars($alumno['codigo_carnet']) ?> —
                <?= htmlspecialchars($alumno['nombre'] . ' ' . $alumno['apellido']) ?>
            </li>
        <?php endforeach; ?>
    </ul>
</body>
</html>