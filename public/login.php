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

// Límite de intentos: si alguien falla muchas veces, se bloquea un rato.
const MAX_POR_CORREO = 5;    // intentos fallidos con el mismo correo...
const MAX_POR_IP     = 20;   // ...o desde la misma computadora/red (más alto: en una escuela muchos comparten la red)
const MINUTOS        = 15;   // ...dentro de estos minutos

// ¿Cuántos minutos faltan para que se pueda volver a intentar? (0 = no está bloqueado)
function minutos_bloqueado(PDO $conexion, string $correo, string $ip): int
{
    $c = $conexion->prepare(
        'SELECT
            (SELECT COUNT(*) FROM intentos_login WHERE correo = ? AND momento > NOW() - INTERVAL ? MINUTE) AS por_correo,
            (SELECT COUNT(*) FROM intentos_login WHERE ip = ? AND momento > NOW() - INTERVAL ? MINUTE) AS por_ip,
            (SELECT TIMESTAMPDIFF(SECOND, NOW(), MIN(momento) + INTERVAL ? MINUTE)
               FROM intentos_login
              WHERE (correo = ? OR ip = ?) AND momento > NOW() - INTERVAL ? MINUTE) AS segundos'
    );
    $c->execute([$correo, MINUTOS, $ip, MINUTOS, MINUTOS, $correo, $ip, MINUTOS]);
    $r = $c->fetch();

    if ((int) $r['por_correo'] >= MAX_POR_CORREO || (int) $r['por_ip'] >= MAX_POR_IP) {
        return max(1, (int) ceil(((int) $r['segundos']) / 60));
    }
    return 0;
}

// 3. ¿El usuario presionó el botón "Entrar"?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $correo     = trim($_POST['correo'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';
    $ip         = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';

    // 4. ¿Está bloqueado por demasiados intentos? Entonces ni siquiera se revisa la contraseña.
    $espera = minutos_bloqueado($conexion, $correo, $ip);

    if ($espera > 0) {
        $error = "Demasiados intentos fallidos. Espera $espera minuto(s) y vuelve a intentar.";
    } else {
        // 5. Buscar al usuario por su correo (solo si está activo)
        $consulta = $conexion->prepare(
            'SELECT id, escuela_id, nombre, apellido, contrasena, rol
             FROM usuarios
             WHERE correo = ? AND activo = 1'
        );
        $consulta->execute([$correo]);
        $usuario = $consulta->fetch();

        // 6. Comprobar la contraseña contra el hash guardado
        if ($usuario && password_verify($contrasena, $usuario['contrasena'])) {
            // 7. Correcto: borrar sus intentos fallidos, credencial nueva y sus datos en la sesión
            $conexion->prepare('DELETE FROM intentos_login WHERE correo = ?')->execute([$correo]);
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['escuela_id'] = $usuario['escuela_id'];
            $_SESSION['nombre']     = $usuario['nombre'] . ' ' . $usuario['apellido'];
            $_SESSION['rol']        = $usuario['rol'];
            redirigir('inicio.php');
        }

        // 8. Falló: guardar el intento fallido y dar el mismo mensaje para todo
        //    (así nadie adivina qué correos existen)
        $conexion->prepare('INSERT INTO intentos_login (correo, ip) VALUES (?, ?)')
                 ->execute([mb_substr($correo, 0, 150), $ip]);

        // Limpieza: borrar intentos de hace más de un día (ya no sirven)
        $conexion->exec('DELETE FROM intentos_login WHERE momento < NOW() - INTERVAL 1 DAY');

        $error = 'Correo o contraseña incorrectos.';
    }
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
