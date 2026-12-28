<?php
// =====================================================
// AsisNota: grados y secciones — SOLO director
// Agregar, editar y eliminar grados.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';
solo_director();

// Buscar un grado SOLO si es de esta escuela
function buscar_grado(PDO $conexion, $id): ?array
{
    $c = $conexion->prepare('SELECT * FROM grados WHERE id = ? AND escuela_id = ?');
    $c->execute([$id, $_SESSION['escuela_id']]);
    return $c->fetch() ?: null;
}

$errores  = [];
$editando = isset($_GET['editar']) ? buscar_grado($conexion, $_GET['editar']) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';

    // A) Eliminar (solo si no tiene alumnos ni clases)
    if ($accion === 'eliminar') {
        try {
            $borrar = $conexion->prepare('DELETE FROM grados WHERE id = ? AND escuela_id = ?');
            $borrar->execute([$_POST['id'] ?? 0, $_SESSION['escuela_id']]);
            guardar_mensaje('exito', 'Grado eliminado.');
        } catch (PDOException $ex) {
            if (!esta_en_uso($ex)) { throw $ex; }
            guardar_mensaje('error', 'No se puede eliminar: el grado ya tiene alumnos o clases.');
        }
        redirigir('grados.php');
    }

    // B) Agregar o editar: los mismos datos y las mismas revisiones
    if ($accion === 'agregar' || $accion === 'editar') {
        $nombre  = trim($_POST['nombre'] ?? '');
        $seccion = mb_strtoupper(trim($_POST['seccion'] ?? ''));
        if ($seccion === '') { $seccion = 'A'; }

        if ($nombre === '' || mb_strlen($nombre) > 50) { $errores[] = 'El nombre del grado es obligatorio (máximo 50 letras).'; }
        if (mb_strlen($seccion) > 5) { $errores[] = 'La sección puede tener máximo 5 letras.'; }

        if ($accion === 'editar') {
            $editando = buscar_grado($conexion, $_POST['id'] ?? 0);
            if (!$editando) { redirigir('grados.php'); }
        }

        if (count($errores) === 0) {
            try {
                if ($accion === 'agregar') {
                    $guardar = $conexion->prepare('INSERT INTO grados (escuela_id, nombre, seccion) VALUES (?, ?, ?)');
                    $guardar->execute([$_SESSION['escuela_id'], $nombre, $seccion]);
                    guardar_mensaje('exito', "Grado \"$nombre $seccion\" agregado.");
                } else {
                    $guardar = $conexion->prepare('UPDATE grados SET nombre = ?, seccion = ? WHERE id = ? AND escuela_id = ?');
                    $guardar->execute([$nombre, $seccion, $editando['id'], $_SESSION['escuela_id']]);
                    guardar_mensaje('exito', "Grado \"$nombre $seccion\" actualizado.");
                }
                redirigir('grados.php');
            } catch (PDOException $ex) {
                if (!es_duplicado($ex)) { throw $ex; }
                $errores[] = "Ya existe el grado \"$nombre $seccion\".";
            }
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

// Valores del formulario: lo que escribió (si hubo error) o los datos guardados
$form = $_POST ?: ($editando ?? []);

$titulo = 'Grados';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Grados</h1>

<?php if (count($errores) > 0): ?>
    <div class="error"><ul><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="tabla-scroll">
<table class="tabla">
    <tr><th>Grado</th><th>Sección</th><th>Alumnos activos</th><th>Clases</th><th>Acciones</th></tr>
    <?php foreach ($grados as $g): ?>
        <tr<?= $editando && $editando['id'] == $g['id'] ? ' class="editando"' : '' ?>>
            <td><?= e($g['nombre']) ?></td>
            <td><?= e($g['seccion']) ?></td>
            <td><a href="alumnos.php?grado=<?= e($g['id']) ?>"><?= e($g['alumnos']) ?></a></td>
            <td><?= e($g['clases']) ?></td>
            <td class="acciones">
                <a href="grados.php?editar=<?= e($g['id']) ?>">Editar</a>
                <?= boton_eliminar((int) $g['id'], '¿Eliminar el grado ' . $g['nombre'] . ' ' . $g['seccion'] . '?') ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($grados) === 0): ?>
        <tr><td colspan="5">Todavía no hay grados.</td></tr>
    <?php endif; ?>
</table>
</div>

<h2><?= $editando ? 'Editar grado' : 'Agregar grado' ?></h2>
<form method="post" action="grados.php" class="formulario">
    <?= csrf_campo() ?>
    <?php if ($editando): ?>
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="id" value="<?= e($editando['id']) ?>">
    <?php else: ?>
        <input type="hidden" name="accion" value="agregar">
    <?php endif; ?>
    <label>Nombre (ej. Primero Básico)
        <input type="text" name="nombre" maxlength="50" required value="<?= e($form['nombre'] ?? '') ?>">
    </label>
    <label>Sección (si la dejas vacía, será A)
        <input type="text" name="seccion" maxlength="5" value="<?= e($form['seccion'] ?? '') ?>">
    </label>
    <button type="submit"><?= $editando ? 'Guardar cambios' : 'Agregar grado' ?></button>
    <?php if ($editando): ?><a href="grados.php" class="cancelar">Cancelar</a><?php endif; ?>
</form>

<?php require_once __DIR__ . '/../includes/pie.php';
