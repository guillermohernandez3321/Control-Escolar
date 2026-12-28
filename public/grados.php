<?php
// =====================================================
// AsisNota: grados y secciones — SOLO director
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';
solo_director();

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $nombre  = trim($_POST['nombre'] ?? '');
    $seccion = mb_strtoupper(trim($_POST['seccion'] ?? ''));
    if ($seccion === '') { $seccion = 'A'; }

    if ($nombre === '' || mb_strlen($nombre) > 50) { $errores[] = 'El nombre del grado es obligatorio (máximo 50 letras).'; }
    if (mb_strlen($seccion) > 5) { $errores[] = 'La sección puede tener máximo 5 letras.'; }

    if (count($errores) === 0) {
        try {
            $guardar = $conexion->prepare('INSERT INTO grados (escuela_id, nombre, seccion) VALUES (?, ?, ?)');
            $guardar->execute([$_SESSION['escuela_id'], $nombre, $seccion]);
            guardar_mensaje('exito', "Grado \"$nombre $seccion\" agregado.");
            redirigir('grados.php');
        } catch (PDOException $ex) {
            if (!es_duplicado($ex)) { throw $ex; }
            $errores[] = "Ya existe el grado \"$nombre $seccion\".";
        }
    }
}

// Lista de grados con cuántos alumnos y clases tiene cada uno
$consulta = $conexion->prepare(
    'SELECT g.id, g.nombre, g.seccion,
            (SELECT COUNT(*) FROM alumnos a WHERE a.grado_id = g.id AND a.activo = 1) AS alumnos,
            (SELECT COUNT(*) FROM clases c WHERE c.grado_id = g.id) AS clases
     FROM grados g
     WHERE g.escuela_id = ?
     ORDER BY g.nombre, g.seccion'
);
$consulta->execute([$_SESSION['escuela_id']]);
$grados = $consulta->fetchAll();

$titulo = 'Grados';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Grados</h1>

<?php if (count($errores) > 0): ?>
    <div class="error"><ul><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="tabla-scroll">
<table class="tabla">
    <tr><th>Grado</th><th>Sección</th><th>Alumnos activos</th><th>Clases</th></tr>
    <?php foreach ($grados as $g): ?>
        <tr>
            <td><?= e($g['nombre']) ?></td>
            <td><?= e($g['seccion']) ?></td>
            <td><a href="alumnos.php?grado=<?= e($g['id']) ?>"><?= e($g['alumnos']) ?></a></td>
            <td><?= e($g['clases']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($grados) === 0): ?>
        <tr><td colspan="4">Todavía no hay grados.</td></tr>
    <?php endif; ?>
</table>
</div>

<h2>Agregar grado</h2>
<form method="post" class="formulario">
    <?= csrf_campo() ?>
    <label>Nombre (ej. Primero Básico)
        <input type="text" name="nombre" maxlength="50" required value="<?= e($_POST['nombre'] ?? '') ?>">
    </label>
    <label>Sección (si la dejas vacía, será A)
        <input type="text" name="seccion" maxlength="5" value="<?= e($_POST['seccion'] ?? '') ?>">
    </label>
    <button type="submit">Agregar grado</button>
</form>

<?php require_once __DIR__ . '/../includes/pie.php';
