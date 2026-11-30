<?php
// =====================================================
// AsisNota: página principal (solo para usuarios que iniciaron sesión)
// Muestra cosas distintas al director y al maestro.
// =====================================================

// 1. Protección: solo entra quien inició sesión
require_once __DIR__ . '/../includes/seguridad.php';

// 2. Conexión a la base de datos
require_once __DIR__ . '/../config/conexion.php';

// 3. Si es maestro, buscar SUS clases (solo de su escuela)
$clases = [];
if (!es_director()) {
    $consulta = $conexion->prepare(
        'SELECT c.nombre AS clase, g.nombre AS grado, g.seccion
         FROM clases c
         JOIN grados g ON g.id = c.grado_id
         WHERE c.maestro_id = ? AND g.escuela_id = ?
         ORDER BY g.nombre, g.seccion, c.nombre'
    );
    $consulta->execute([$_SESSION['usuario_id'], $_SESSION['escuela_id']]);
    $clases = $consulta->fetchAll();
}

// 4. Parte de arriba (título de la pestaña, CSS y barra azul)
$titulo = 'Inicio';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Bienvenido(a), <?= htmlspecialchars($_SESSION['nombre']) ?></h1>
<p>Tu rol es: <strong><?= htmlspecialchars($_SESSION['rol']) ?></strong></p>

<?php if (es_director()): ?>

    <h2>Panel del director</h2>
    <p>Desde aquí podrás administrar tu escuela (próximamente):</p>
    <ul>
        <li><a href="escuela.php">Configuración de la escuela</a></li>
        <li>Períodos</li>
        <li>Maestros</li>
        <li>Grados</li>
        <li>Clases</li>
        <li>Alumnos</li>
    </ul>

<?php else: ?>

    <h2>Mis clases</h2>
    <?php if (count($clases) === 0): ?>
        <p>Todavía no tienes clases asignadas.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($clases as $c): ?>
                <li>
                    <?= htmlspecialchars($c['clase']) ?> —
                    <?= htmlspecialchars($c['grado'] . ' ' . $c['seccion']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

<?php endif; ?>

<?php
// 5. Parte de abajo (cierra la página)
require_once __DIR__ . '/../includes/pie.php';


