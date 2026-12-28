<?php
// =====================================================
// AsisNota: página de inicio de sesión (login)
// Director y maestros entran con su correo y contraseña.
// =====================================================

// 1. Sesión segura, funciones y conexión
require_once __DIR__ . '/../includes/sesion.php';
require_once __DIR__ . '/../includes/funciones.php';
require_once __DIR__ . '/../config/conexion.php';

// 2. Si ya inició sesión, no hace falta volver a entrar
if (isset($_SESSION['usuario_id'])) {
    redirigir('inicio.php');
}

$error  = '';   // aquí guardamos el mensaje de error, si hay
$correo = '';   // para volver a mostrar el correo si se equivoca

// 3. ¿El usuario presionó el botón "Entrar"?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $correo     = trim($_POST['correo'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    // 4. Buscar al usuario por su correo (solo si está activo)
    $consulta = $conexion->prepare(
        'SELECT id, escuela_id, nombre, apellido, contrasena, rol
         FROM usuarios
         WHERE correo = ? AND activo = 1'
    );
    $consulta->execute([$correo]);
    $usuario = $consulta->fetch();

    // 5. Comprobar la contraseña contra el hash guardado
    if ($usuario && password_verify($contrasena, $usuario['contrasena'])) {
        // 6. Correcto: credencial nueva y sus datos en la sesión
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['escuela_id'] = $usuario['escuela_id'];
        $_SESSION['nombre']     = $usuario['nombre'] . ' ' . $usuario['apellido'];
        $_SESSION['rol']        = $usuario['rol'];

        // 7. Mandarlo a la página principal
        redirigir('inicio.php');
    }

    // 8. Si algo falló, el mismo mensaje para todo (así nadie adivina correos)
    $error = 'Correo o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AsisNota - Iniciar sesión</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="pagina-login">
    <form method="post">
        <h1>AsisNota</h1>
        <?= csrf_campo() ?>

        <?php if ($error !== ''): ?>
            <p class="error"><?= e($error) ?></p>
        <?php endif; ?>

        <label>Correo
            <input type="email" name="correo" value="<?= e($correo) ?>" required>
        </label>

        <label>Contraseña
            <input type="password" name="contrasena" required>
        </label>

        <button type="submit">Entrar</button>
    </form>
</body>
</html>
