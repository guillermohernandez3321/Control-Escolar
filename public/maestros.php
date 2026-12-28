<?php
// =====================================================
// AsisNota: maestros — SOLO director
// Agregar maestros (contraseña encriptada) y activarlos/desactivarlos.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';
solo_director();

$errores = [];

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

    // B) Agregar un maestro nuevo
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
    <tr><th>Nombre</th><th>Correo</th><th>Clases</th><th>Estado</th><th>Acción</th></tr>
    <?php foreach ($maestros as $m): ?>
        <tr<?= $m['activo'] ? '' : ' class="inactivo"' ?>>
            <td><?= e($m['nombre'] . ' ' . $m['apellido']) ?></td>
            <td><?= e($m['correo']) ?></td>
            <td><?= e($m['clases']) ?></td>
            <td><?= $m['activo'] ? 'Activo' : 'Inactivo' ?></td>
            <td>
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

<h2>Agregar maestro</h2>
<form method="post" class="formulario">
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="agregar">
    <label>Nombre
        <input type="text" name="nombre" maxlength="100" required value="<?= e($_POST['nombre'] ?? '') ?>">
    </label>
    <label>Apellido
        <input type="text" name="apellido" maxlength="100" required value="<?= e($_POST['apellido'] ?? '') ?>">
    </label>
    <label>Correo (con este inicia sesión)
        <input type="email" name="correo" maxlength="150" required value="<?= e($_POST['correo'] ?? '') ?>">
    </label>
    <label>Contraseña inicial (mínimo 8 caracteres)
        <input type="password" name="contrasena" minlength="8" required>
    </label>
    <button type="submit">Agregar maestro</button>
</form>

<?php require_once __DIR__ . '/../includes/pie.php';
