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

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';

    // El maestro puede quedar vacío (sin asignar)
    $maestro_id = $_POST['maestro_id'] ?? '';
    if ($maestro_id === '') {
        $maestro_id = null;
    } elseif (!esta_en($maestros, $maestro_id)) {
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
    <tr><th>Grado</th><th>Clase</th><th>Maestro</th></tr>
    <?php foreach ($clases as $c): ?>
        <tr>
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
        </tr>
    <?php endforeach; ?>
    <?php if (count($clases) === 0): ?>
        <tr><td colspan="3">Todavía no hay clases.</td></tr>
    <?php endif; ?>
</table>
</div>

<h2>Crear clase</h2>
<?php if (count($grados) === 0): ?>
    <p class="aviso">Primero crea al menos un <a href="grados.php">grado</a>.</p>
<?php else: ?>
<form method="post" class="formulario">
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="agregar">
    <label>Grado
        <select name="grado_id" required>
            <option value="">— Elige —</option>
            <?php foreach ($grados as $g): ?>
                <option value="<?= e($g['id']) ?>"<?= (string) ($_POST['grado_id'] ?? '') === (string) $g['id'] ? ' selected' : '' ?>>
                    <?= e($g['nombre'] . ' ' . $g['seccion']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Nombre de la clase (ej. Matemáticas)
        <input type="text" name="nombre" maxlength="100" required value="<?= e($_POST['nombre'] ?? '') ?>">
    </label>
    <label>Maestro
        <select name="maestro_id">
            <option value="">— Sin maestro —</option>
            <?php foreach ($maestros as $m): ?>
                <option value="<?= e($m['id']) ?>"><?= e($m['nombre'] . ' ' . $m['apellido']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Crear clase</button>
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/pie.php';
