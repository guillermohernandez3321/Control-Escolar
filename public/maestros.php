<?php
// =====================================================
// AsisNota: maestros — SOLO director
// Agregar maestros (contraseña encriptada) y activarlos/desactivarlos.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';
solo_director();

// Buscar un maestro SOLO si es de esta escuela
function buscar_maestro(PDO $conexion, $id): ?array
{
    $c = $conexion->prepare('SELECT id, nombre, apellido, correo FROM usuarios WHERE id = ? AND escuela_id = ? AND rol = "maestro"');
    $c->execute([$id, $_SESSION['escuela_id']]);
    return $c->fetch() ?: null;
}

$errores       = [];
$editando      = isset($_GET['editar']) ? buscar_maestro($conexion, $_GET['editar']) : null;
$restableciendo = isset($_GET['restablecer']) ? buscar_maestro($conexion, $_GET['restablecer']) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';

    // A) Activar o desactivar un maestro (solo de SU escuela)
    if ($accion === 'cambiar_estado') {
        $cambiar = $conexion->prepare(
            'UPDATE usuarios SET activo = 1 - activo
             WHERE id = ? AND escuela_id = ? AND rol = "maestro"'
        );
        $cambiar->execute([$_POST['id'] ?? 0, $_SESSION['escuela_id']]);
        guardar_mensaje('exito', 'Estado del maestro actualizado.');
        redirigir('maestros.php');
    }

    // R) Restablecer la contraseña de un maestro que la olvidó (solo de SU escuela)
    if ($accion === 'restablecer') {
        $restableciendo = buscar_maestro($conexion, $_POST['id'] ?? 0);
        if (!$restableciendo) { redirigir('maestros.php'); }

        $nueva     = $_POST['nueva'] ?? '';
        $confirmar = $_POST['confirmar'] ?? '';
        if (strlen($nueva) < 8)  { $errores[] = 'La contraseña nueva debe tener al menos 8 caracteres.'; }
        if ($nueva !== $confirmar) { $errores[] = 'La contraseña y la confirmación no son iguales.'; }

        if (count($errores) === 0) {
            $guardar = $conexion->prepare('UPDATE usuarios SET contrasena = ? WHERE id = ?');
            $guardar->execute([password_hash($nueva, PASSWORD_DEFAULT), $restableciendo['id']]);
            guardar_mensaje('exito', "Contraseña de {$restableciendo['nombre']} {$restableciendo['apellido']} restablecida. Dásela en persona y pídele que la cambie en \"Mi perfil\".");
            redirigir('maestros.php');
        }
    }

    // B) Editar nombre, apellido y correo (la contraseña no se toca aquí)
    if ($accion === 'editar') {
        $editando = buscar_maestro($conexion, $_POST['id'] ?? 0);
        if (!$editando) { redirigir('maestros.php'); }

        $nombre   = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $correo   = trim($_POST['correo'] ?? '');
        if ($nombre === '' || $apellido === '') { $errores[] = 'Nombre y apellido son obligatorios.'; }
        if (mb_strlen($nombre) > 100 || mb_strlen($apellido) > 100) { $errores[] = 'Nombre o apellido demasiado largos.'; }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 150) { $errores[] = 'El correo no es válido.'; }

        if (count($errores) === 0) {
            try {
                $guardar = $conexion->prepare('UPDATE usuarios SET nombre = ?, apellido = ?, correo = ? WHERE id = ?');
                $guardar->execute([$nombre, $apellido, $correo, $editando['id']]);
                guardar_mensaje('exito', "Datos de $nombre $apellido actualizados.");
                redirigir('maestros.php');
            } catch (PDOException $ex) {
                if (!es_duplicado($ex)) { throw $ex; }
                $errores[] = 'Ya existe otro usuario con ese correo.';
            }
        }
    }

    // C) Agregar un maestro nuevo
    if ($accion === 'agregar') {
        $nombre     = trim($_POST['nombre'] ?? '');
        $apellido   = trim($_POST['apellido'] ?? '');
        $correo     = trim($_POST['correo'] ?? '');
        $contrasena = $_POST['contrasena'] ?? '';

        if ($nombre === '' || $apellido === '') { $errores[] = 'Nombre y apellido son obligatorios.'; }
        if (mb_strlen($nombre) > 100 || mb_strlen($apellido) > 100) { $errores[] = 'Nombre o apellido demasiado largos.'; }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 150) { $errores[] = 'El correo no es válido.'; }
        if (strlen($contrasena) < 8) { $errores[] = 'La contraseña debe tener al menos 8 caracteres.'; }

        if (count($errores) === 0) {
            try {
                $guardar = $conexion->prepare(
                    'INSERT INTO usuarios (escuela_id, nombre, apellido, correo, contrasena, rol)
                     VALUES (?, ?, ?, ?, ?, "maestro")'
                );
                $guardar->execute([$_SESSION['escuela_id'], $nombre, $apellido, $correo,
                                   password_hash($contrasena, PASSWORD_DEFAULT)]);
                guardar_mensaje('exito', "Maestro(a) $nombre $apellido agregado(a).");
                redirigir('maestros.php');
            } catch (PDOException $ex) {
                if (!es_duplicado($ex)) { throw $ex; }
                $errores[] = 'Ya existe un usuario con ese correo.';
            }
        }
    }
}

// Lista de maestros con cuántas clases dan
$consulta = $conexion->prepare(
    'SELECT u.id, u.nombre, u.apellido, u.correo, u.activo,
            (SELECT COUNT(*) FROM clases c WHERE c.maestro_id = u.id) AS clases
     FROM usuarios u
     WHERE u.escuela_id = ? AND u.rol = "maestro"
     ORDER BY u.activo DESC, u.apellido, u.nombre'
);
$consulta->execute([$_SESSION['escuela_id']]);
$maestros = $consulta->fetchAll();

$titulo = 'Maestros';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Maestros</h1>

<?php if (count($errores) > 0): ?>
    <div class="error"><ul><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="tabla-scroll">
<table class="tabla">
    <tr><th>Nombre</th><th>Correo</th><th>Clases</th><th>Estado</th><th>Acciones</th></tr>
    <?php foreach ($maestros as $m): ?>
        <tr class="<?= $m['activo'] ? '' : 'inactivo' ?><?= ($editando && $editando['id'] == $m['id']) || ($restableciendo && $restableciendo['id'] == $m['id']) ? ' editando' : '' ?>">
            <td><?= e($m['nombre'] . ' ' . $m['apellido']) ?></td>
            <td><?= e($m['correo']) ?></td>
            <td><?= e($m['clases']) ?></td>
            <td><?= $m['activo'] ? 'Activo' : 'Inactivo' ?></td>
            <td class="acciones">
                <a href="maestros.php?editar=<?= e($m['id']) ?>">Editar</a>
                <a href="maestros.php?restablecer=<?= e($m['id']) ?>">Contraseña</a>
                <form method="post" class="en-linea">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="cambiar_estado">
                    <input type="hidden" name="id" value="<?= e($m['id']) ?>">
                    <button type="submit"><?= $m['activo'] ? 'Desactivar' : 'Activar' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($maestros) === 0): ?>
        <tr><td colspan="5">Todavía no hay maestros.</td></tr>
    <?php endif; ?>
</table>
</div>

<?php if ($restableciendo): ?>
<h2>Restablecer contraseña de <?= e($restableciendo['nombre'] . ' ' . $restableciendo['apellido']) ?></h2>
<p class="nota-chica">Úsalo cuando un maestro olvidó su contraseña. Después dásela en persona y pídele que la cambie en "Mi perfil".</p>
<form method="post" action="maestros.php" class="formulario">
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="restablecer">
    <input type="hidden" name="id" value="<?= e($restableciendo['id']) ?>">
    <label>Contraseña nueva (mínimo 8 caracteres)
        <input type="password" name="nueva" minlength="8" required autocomplete="new-password">
    </label>
    <label>Repite la contraseña nueva
        <input type="password" name="confirmar" minlength="8" required autocomplete="new-password">
    </label>
    <button type="submit">Restablecer contraseña</button>
    <a href="maestros.php" class="cancelar">Cancelar</a>
</form>
<?php else: ?>
<?php $form = (($_POST['accion'] ?? '') === 'restablecer') ? [] : ($_POST ?: ($editando ?? [])); ?>
<h2><?= $editando ? 'Editar maestro' : 'Agregar maestro' ?></h2>
<form method="post" action="maestros.php" class="formulario">
    <?= csrf_campo() ?>
    <?php if ($editando): ?>
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="id" value="<?= e($editando['id']) ?>">
    <?php else: ?>
        <input type="hidden" name="accion" value="agregar">
    <?php endif; ?>
    <label>Nombre
        <input type="text" name="nombre" maxlength="100" required value="<?= e($form['nombre'] ?? '') ?>">
    </label>
    <label>Apellido
        <input type="text" name="apellido" maxlength="100" required value="<?= e($form['apellido'] ?? '') ?>">
    </label>
    <label>Correo (con este inicia sesión)
        <input type="email" name="correo" maxlength="150" required value="<?= e($form['correo'] ?? '') ?>">
    </label>
    <?php if (!$editando): ?>
    <label>Contraseña inicial (mínimo 8 caracteres)
        <input type="password" name="contrasena" minlength="8" required>
    </label>
    <?php endif; ?>
    <button type="submit"><?= $editando ? 'Guardar cambios' : 'Agregar maestro' ?></button>
    <?php if ($editando): ?><a href="maestros.php" class="cancelar">Cancelar</a><?php endif; ?>
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/pie.php';
