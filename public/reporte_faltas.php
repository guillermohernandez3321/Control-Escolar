<?php
// =====================================================
// AsisNota: reporte de faltas a la ENTRADA de la escuela
// Muestra los alumnos activos que NO registraron entrada en una fecha.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';

// 1. Fecha elegida (si no es válida, la de hoy según MySQL,
//    para que coincida con la fecha que guardó la asistencia)
$hoy   = $conexion->query('SELECT CURDATE()')->fetchColumn();
$fecha = $_GET['fecha'] ?? $hoy;
if (!fecha_valida($fecha)) {
    $fecha = $hoy;
}

// 2. Alumnos SIN entrada ese día: LEFT JOIN + "IS NULL"
//    (LEFT JOIN trae a todos los alumnos; los que no tienen entrada quedan con NULL)
$consulta = $conexion->prepare(
    'SELECT a.codigo_carnet, a.nombre, a.apellido, g.nombre AS grado, g.seccion
     FROM alumnos a
     JOIN grados g ON g.id = a.grado_id
     LEFT JOIN asistencia_entrada ae ON ae.alumno_id = a.id AND ae.fecha = ?
     WHERE g.escuela_id = ? AND a.activo = 1 AND ae.id IS NULL
     ORDER BY g.nombre, g.seccion, a.apellido, a.nombre'
);
$consulta->execute([$fecha, $_SESSION['escuela_id']]);
$faltas = $consulta->fetchAll();

// 3. Total de alumnos activos (para comparar)
$total = $conexion->prepare(
    'SELECT COUNT(*) FROM alumnos a JOIN grados g ON g.id = a.grado_id
     WHERE g.escuela_id = ? AND a.activo = 1'
);
$total->execute([$_SESSION['escuela_id']]);
$total = (int) $total->fetchColumn();

$titulo = 'Faltas';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Reporte de faltas</h1>

<form method="get" class="filtro">
    <label>Fecha:
        <input type="date" name="fecha" value="<?= e($fecha) ?>" onchange="this.form.submit()">
    </label>
    <noscript><button type="submit">Ver</button></noscript>
</form>

<p><strong><?= count($faltas) ?></strong> de <?= $total ?> alumnos activos <strong>no</strong> registraron entrada el <?= e($fecha) ?>.</p>

<div class="tabla-scroll">
<table class="tabla">
    <tr><th>Grado</th><th>Carnet</th><th>Alumno</th></tr>
    <?php foreach ($faltas as $x): ?>
        <tr>
            <td><?= e($x['grado'] . ' ' . $x['seccion']) ?></td>
            <td><?= e($x['codigo_carnet']) ?></td>
            <td><?= e($x['apellido'] . ', ' . $x['nombre']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($faltas) === 0): ?>
        <tr><td colspan="3">¡Nadie faltó ese día! 🎉</td></tr>
    <?php endif; ?>
</table>
</div>

<?php require_once __DIR__ . '/../includes/pie.php';
