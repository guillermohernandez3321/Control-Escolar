<?php
// =====================================================
// AsisNota: períodos (bimestres, trimestres…) — SOLO director
// Lista los períodos de la escuela y permite agregar nuevos.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';
solo_director();

$escuela = datos_escuela($conexion);
$errores = [];

// 1. ¿Presionó "Agregar período"?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $anio   = entero($_POST['anio'] ?? '', 2000, 2100);
    $numero = entero($_POST['numero'] ?? '', 1, (int) $escuela['cantidad_periodos']);
    $nombre = trim($_POST['nombre'] ?? '');
    $inicio = $_POST['fecha_inicio'] ?? '';
    $fin    = $_POST['fecha_fin'] ?? '';

    if ($anio === null)   { $errores[] = 'El año debe estar entre 2000 y 2100.'; }
    if ($numero === null) { $errores[] = 'El número debe estar entre 1 y ' . $escuela['cantidad_periodos'] . ' (la cantidad de períodos de tu escuela).'; }
    if ($nombre === '' || mb_strlen($nombre) > 50) { $errores[] = 'El nombre es obligatorio (máximo 50 letras).'; }
    if (!fecha_valida($inicio) || !fecha_valida($fin)) {
        $errores[] = 'Las fechas no son válidas.';
    } elseif ($fin < $inicio) {
        $errores[] = 'La fecha de fin no puede ser antes que la de inicio.';
    }

    if (count($errores) === 0) {
        try {
            $guardar = $conexion->prepare(
                'INSERT INTO periodos (escuela_id, anio, numero, nombre, fecha_inicio, fecha_fin)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $guardar->execute([$_SESSION['escuela_id'], $anio, $numero, $nombre, $inicio, $fin]);
            guardar_mensaje('exito', "Período \"$nombre\" agregado.");
            redirigir('periodos.php');
        } catch (PDOException $ex) {
            if (!es_duplicado($ex)) { throw $ex; }
            $errores[] = "Ya existe el período número $numero del año $anio.";
        }
    }
}

// 2. Lista de períodos de la escuela
$consulta = $conexion->prepare(
    'SELECT * FROM periodos WHERE escuela_id = ? ORDER BY anio DESC, numero'
);
$consulta->execute([$_SESSION['escuela_id']]);
$periodos = $consulta->fetchAll();

$titulo = 'Períodos';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Períodos</h1>
<p>Tu escuela usa <strong><?= e($escuela['cantidad_periodos']) ?></strong> períodos por año
   (se cambia en <a href="escuela.php">Configuración</a>).</p>

<?php if (count($errores) > 0): ?>
    <div class="error"><ul><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="tabla-scroll">
<table class="tabla">
    <tr><th>Año</th><th>N.º</th><th>Nombre</th><th>Inicio</th><th>Fin</th></tr>
    <?php foreach ($periodos as $p): ?>
        <tr>
            <td><?= e($p['anio']) ?></td>
            <td><?= e($p['numero']) ?></td>
            <td><?= e($p['nombre']) ?></td>
            <td><?= e($p['fecha_inicio']) ?></td>
            <td><?= e($p['fecha_fin']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($periodos) === 0): ?>
        <tr><td colspan="5">Todavía no hay períodos.</td></tr>
    <?php endif; ?>
</table>
</div>

<h2>Agregar período</h2>
<form method="post" class="formulario">
    <?= csrf_campo() ?>
    <label>Año
        <input type="number" name="anio" min="2000" max="2100" required value="<?= e($_POST['anio'] ?? date('Y')) ?>">
    </label>
    <label>Número (1 a <?= e($escuela['cantidad_periodos']) ?>)
        <input type="number" name="numero" min="1" max="<?= e($escuela['cantidad_periodos']) ?>" required value="<?= e($_POST['numero'] ?? '') ?>">
    </label>
    <label>Nombre (ej. Primer bimestre)
        <input type="text" name="nombre" maxlength="50" required value="<?= e($_POST['nombre'] ?? '') ?>">
    </label>
    <label>Fecha de inicio
        <input type="date" name="fecha_inicio" required value="<?= e($_POST['fecha_inicio'] ?? '') ?>">
    </label>
    <label>Fecha de fin
        <input type="date" name="fecha_fin" required value="<?= e($_POST['fecha_fin'] ?? '') ?>">
    </label>
    <button type="submit">Agregar período</button>
</form>

<?php require_once __DIR__ . '/../includes/pie.php';
