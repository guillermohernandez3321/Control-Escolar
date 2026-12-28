<?php
// =====================================================
// AsisNota: clases — SOLO director
// Crear clases (grado + maestro) y cambiar el maestro de una clase.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';
solo_director();

// Grados de la escuela (para la lista desplegable)
$consulta = $conexion->prepare('SELECT id, nombre, seccion FROM grados WHERE escuela_id = ? ORDER BY nombre, seccion');
$consulta->execute([$_SESSION['escuela_id']]);
$grados = $consulta->fetchAll();

// Maestros ACTIVOS de la escuela (para la lista desplegable)
$consulta = $conexion->prepare(
    'SELECT id, nombre, apellido FROM usuarios
     WHERE escuela_id = ? AND rol = "maestro" AND activo = 1
     ORDER BY apellido, nombre'
);
$consulta->execute([$_SESSION['escuela_id']]);
$maestros = $consulta->fetchAll();

// ¿Ese id está en la lista? (así nadie puede mandar un grado o maestro de otra escuela)
function esta_en(array $lista, $id): bool
{
    foreach ($lista as $fila) {
        if ((string) $fila['id'] === (string) $id) { return true; }
    }
    return false;
}

// Buscar una clase SOLO si es de esta escuela
function buscar_clase(PDO $conexion, $id): ?array
{
    $c = $conexion->prepare(
        'SELECT c.* FROM clases c JOIN grados g ON g.id = c.grado_id
         WHERE c.id = ? AND g.escuela_id = ?'
    );
    $c->execute([$id, $_SESSION['escuela_id']]);
    return $c->fetch() ?: null;
}

$errores  = [];
$editando = isset($_GET['editar']) ? buscar_clase($conexion, $_GET['editar']) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';

    // Eliminar (solo si no tiene notas ni asistencia)
    if ($accion === 'eliminar') {
        $clase = buscar_clase($conexion, $_POST['id'] ?? 0);
        if ($clase) {
            try {
                $conexion->prepare('DELETE FROM clases WHERE id = ?')->execute([$clase['id']]);
                guardar_mensaje('exito', 'Clase eliminada.');
            } catch (PDOException $ex) {
                if (!esta_en_uso($ex)) { throw $ex; }
                guardar_mensaje('error', 'No se puede eliminar: la clase ya tiene notas o asistencia.');
            }
        }
        redirigir('clases.php');
    }

    // Editar el nombre y el grado de una clase
    if ($accion === 'editar') {
        $editando = buscar_clase($conexion, $_POST['id'] ?? 0);
        if (!$editando) { redirigir('clases.php'); }

        $grado_id = $_POST['grado_id'] ?? '';
        $nombre   = trim($_POST['nombre'] ?? '');
        if (!esta_en($grados, $grado_id)) { $errores[] = 'Elige un grado.'; }
        if ($nombre === '' || mb_strlen($nombre) > 100) { $errores[] = 'El nombre de la clase es obligatorio (máximo 100 letras).'; }

        // Cambiar de grado solo si la clase todavía no tiene notas ni asistencia
        if ((string) $grado_id !== (string) $editando['grado_id']) {
            $uso = $conexion->prepare(
                'SELECT (SELECT COUNT(*) FROM notas WHERE clase_id = ?) + (SELECT COUNT(*) FROM asistencia_clase WHERE clase_id = ?)'
            );
            $uso->execute([$editando['id'], $editando['id']]);
            if ((int) $uso->fetchColumn() > 0) {
                $errores[] = 'No se puede cambiar el grado: la clase ya tiene notas o asistencia. Solo puedes cambiarle el nombre.';
            }
        }

        if (count($errores) === 0) {
            try {
                $guardar = $conexion->prepare('UPDATE clases SET grado_id = ?, nombre = ? WHERE id = ?');
                $guardar->execute([$grado_id, $nombre, $editando['id']]);
                guardar_mensaje('exito', "Clase \"$nombre\" actualizada.");
                redirigir('clases.php');
            } catch (PDOException $ex) {
                if (!es_duplicado($ex)) { throw $ex; }
                $errores[] = "Ese grado ya tiene una clase llamada \"$nombre\".";
            }
        }
    }

    // El maestro puede quedar vacío (sin asignar)
    $maestro_id = $_POST['maestro_id'] ?? '';
    if ($maestro_id === '') {
        $maestro_id = null;
    } elseif (in_array($accion, ['asignar', 'agregar'], true) && !esta_en($maestros, $maestro_id)) {
        $errores[] = 'Elige un maestro activo de tu escuela.';
    }

    // A) Cambiar el maestro de una clase existente
    if ($accion === 'asignar' && count($errores) === 0) {
        $cambiar = $conexion->prepare(
            'UPDATE clases c JOIN grados g ON g.id = c.grado_id
             SET c.maestro_id = ?
             WHERE c.id = ? AND g.escuela_id = ?'
        );
        $cambiar->execute([$maestro_id, $_POST['id'] ?? 0, $_SESSION['escuela_id']]);
        guardar_mensaje('exito', 'Maestro de la clase actualizado.');
        redirigir('clases.php');
    }

    // B) Crear una clase nueva
    if ($accion === 'agregar') {
        $grado_id = $_POST['grado_id'] ?? '';
        $nombre   = trim($_POST['nombre'] ?? '');

        if (!esta_en($grados, $grado_id)) { $errores[] = 'Elige un grado.'; }
        if ($nombre === '' || mb_strlen($nombre) > 100) { $errores[] = 'El nombre de la clase es obligatorio (máximo 100 letras).'; }

        if (count($errores) === 0) {
            try {
                $guardar = $conexion->prepare('INSERT INTO clases (grado_id, maestro_id, nombre) VALUES (?, ?, ?)');
                $guardar->execute([$grado_id, $maestro_id, $nombre]);
                guardar_mensaje('exito', "Clase \"$nombre\" creada.");
                redirigir('clases.php');
            } catch (PDOException $ex) {
                if (!es_duplicado($ex)) { throw $ex; }
                $errores[] = "Ese grado ya tiene una clase llamada \"$nombre\".";
            }
        }
    }
}

// Lista de clases con su grado y maestro
$consulta = $conexion->prepare(
    'SELECT c.id, c.nombre, c.maestro_id, g.nombre AS grado, g.seccion,
            u.nombre AS m_nombre, u.apellido AS m_apellido, u.activo AS m_activo
     FROM clases c
     JOIN grados g ON g.id = c.grado_id
     LEFT JOIN usuarios u ON u.id = c.maestro_id
     WHERE g.escuela_id = ?
     ORDER BY g.nombre, g.seccion, c.nombre'
);
$consulta->execute([$_SESSION['escuela_id']]);
$clases = $consulta->fetchAll();

$titulo = 'Clases';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Clases</h1>

<?php if (count($errores) > 0): ?>
    <div class="error"><ul><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="tabla-scroll">
<table class="tabla">
    <tr><th>Grado</th><th>Clase</th><th>Maestro</th><th>Acciones</th></tr>
    <?php foreach ($clases as $c): ?>
        <tr<?= $editando && $editando['id'] == $c['id'] ? ' class="editando"' : '' ?>>
            <td><?= e($c['grado'] . ' ' . $c['seccion']) ?></td>
            <td><?= e($c['nombre']) ?></td>
            <td>
                <form method="post" class="en-linea">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="asignar">
                    <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                    <select name="maestro_id">
                        <option value="">— Sin maestro —</option>
                        <?php foreach ($maestros as $m): ?>
                            <option value="<?= e($m['id']) ?>"<?= (string) $m['id'] === (string) $c['maestro_id'] ? ' selected' : '' ?>>
                                <?= e($m['nombre'] . ' ' . $m['apellido']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Cambiar</button>
                </form>
                <?php if ($c['maestro_id'] !== null && !$c['m_activo']): ?>
                    <small class="nota-chica">(<?= e($c['m_nombre'] . ' ' . $c['m_apellido']) ?> está inactivo)</small>
                <?php endif; ?>
            </td>
            <td class="acciones">
                <a href="clases.php?editar=<?= e($c['id']) ?>">Editar</a>
                <?= boton_eliminar((int) $c['id'], '¿Eliminar la clase ' . $c['nombre'] . ' de ' . $c['grado'] . ' ' . $c['seccion'] . '?') ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($clases) === 0): ?>
        <tr><td colspan="4">Todavía no hay clases.</td></tr>
    <?php endif; ?>
</table>
</div>

<?php $form = $_POST ?: ($editando ?? []); ?>
<h2><?= $editando ? 'Editar clase' : 'Crear clase' ?></h2>
<?php if (count($grados) === 0): ?>
    <p class="aviso">Primero crea al menos un <a href="grados.php">grado</a>.</p>
<?php else: ?>
<form method="post" action="clases.php" class="formulario">
    <?= csrf_campo() ?>
    <?php if ($editando): ?>
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="id" value="<?= e($editando['id']) ?>">
    <?php else: ?>
        <input type="hidden" name="accion" value="agregar">
    <?php endif; ?>
    <label>Grado
        <select name="grado_id" required>
            <option value="">— Elige —</option>
            <?php foreach ($grados as $g): ?>
                <option value="<?= e($g['id']) ?>"<?= (string) ($form['grado_id'] ?? '') === (string) $g['id'] ? ' selected' : '' ?>>
                    <?= e($g['nombre'] . ' ' . $g['seccion']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Nombre de la clase (ej. Matemáticas)
        <input type="text" name="nombre" maxlength="100" required value="<?= e($form['nombre'] ?? '') ?>">
    </label>
    <?php if (!$editando): ?>
    <label>Maestro
        <select name="maestro_id">
            <option value="">— Sin maestro —</option>
            <?php foreach ($maestros as $m): ?>
                <option value="<?= e($m['id']) ?>"><?= e($m['nombre'] . ' ' . $m['apellido']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php else: ?>
        <p class="nota-chica">El maestro se cambia en la tabla de arriba.</p>
    <?php endif; ?>
    <button type="submit"><?= $editando ? 'Guardar cambios' : 'Crear clase' ?></button>
    <?php if ($editando): ?><a href="clases.php" class="cancelar">Cancelar</a><?php endif; ?>
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/pie.php';
