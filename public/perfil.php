<?php
// =====================================================
// AsisNota: Mi perfil
// Cualquier usuario (director o maestro) puede cambiar SU contraseña.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';

// 1. Datos del usuario que inició sesión
$consulta = $conexion->prepare(
    'SELECT u.nombre, u.apellido, u.correo, u.rol, u.contrasena, e.nombre AS escuela
     FROM usuarios u JOIN escuela e ON e.id = u.escuela_id
     WHERE u.id = ?'
);
$consulta->execute([$_SESSION['usuario_id']]);
$yo = $consulta->fetch();

$errores = [];

// 2. ¿Presionó "Cambiar contraseña"?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $actual    = $_POST['actual'] ?? '';
    $nueva     = $_POST['nueva'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';

    // 2a. Revisar
    if (!password_verify($actual, $yo['contrasena'])) {
        $errores[] = 'La contraseña actual no es correcta.';
    }
    if (strlen($nueva) < 8) {
        $errores[] = 'La contraseña nueva debe tener al menos 8 caracteres.';
    }
    if ($nueva !== $confirmar) {
        $errores[] = 'La contraseña nueva y la confirmación no son iguales.';
    }
    if ($nueva !== '' && $nueva === $actual) {
        $errores[] = 'La contraseña nueva debe ser diferente de la actual.';
    }

    // 2b. Guardar la nueva contraseña ENCRIPTADA
    if (count($errores) === 0) {
        $guardar = $conexion->prepare('UPDATE usuarios SET contrasena = ? WHERE id = ?');
        $guardar->execute([password_hash($nueva, PASSWORD_DEFAULT), $_SESSION['usuario_id']]);

        // Credencial de sesión nueva (por seguridad, después de cambiar la contraseña)
        session_regenerate_id(true);

        guardar_mensaje('exito', 'Tu contraseña se cambió correctamente.');
        redirigir('perfil.php');
    }
}

$titulo = 'Mi perfil';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Mi perfil</h1>

<table class="tabla">
    <tr><th>Nombre</th><td><?= e($yo['nombre'] . ' ' . $yo['apellido']) ?></td></tr>
    <tr><th>Correo</th><td><?= e($yo['correo']) ?></td></tr>
    <tr><th>Rol</th><td><?= e($yo['rol']) ?></td></tr>
    <tr><th>Escuela</th><td><?= e($yo['escuela']) ?></td></tr>
</table>

<h2>Cambiar contraseña</h2>

<?php if (count($errores) > 0): ?>
    <div class="error"><strong>No se cambió. Revisa esto:</strong>
        <ul><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<!-- Las contraseñas nunca se vuelven a mostrar en las casillas, aunque haya error -->
<form method="post" class="formulario">
    <?= csrf_campo() ?>
    <label>Contraseña actual
        <input type="password" name="actual" required autocomplete="current-password">
    </label>
    <label>Contraseña nueva (mínimo 8 caracteres)
        <input type="password" name="nueva" minlength="8" required autocomplete="new-password">
    </label>
    <label>Repite la contraseña nueva
        <input type="password" name="confirmar" minlength="8" required autocomplete="new-password">
    </label>
    <button type="submit">Cambiar contraseña</button>
</form>

<?php require_once __DIR__ . '/../includes/pie.php';
