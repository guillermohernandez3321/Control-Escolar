<?php
// =====================================================
// AsisNota: protección de páginas y permisos por rol
// Se incluye al inicio de cada página interna.
// Trae también la sesión, las funciones y la conexión.
// =====================================================

require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/../config/conexion.php';

// 1. Si no hay usuario en la sesión, mandarlo al login
if (!isset($_SESSION['usuario_id'])) {
    redirigir('login.php');
}

// 2. Revisar que el usuario siga ACTIVO en la base de datos.
//    Si el director lo desactivó, se le cierra la sesión aquí mismo.
$revisar = $conexion->prepare('SELECT rol, activo FROM usuarios WHERE id = ?');
$revisar->execute([$_SESSION['usuario_id']]);
$usuario_actual = $revisar->fetch();

if (!$usuario_actual || (int) $usuario_actual['activo'] !== 1) {
    $_SESSION = [];
    session_destroy();
    redirigir('login.php');
}
$_SESSION['rol'] = $usuario_actual['rol'];   // por si el rol cambió

// 3. ¿El usuario que inició sesión es director?
function es_director(): bool
{
    return ($_SESSION['rol'] ?? '') === 'director';
}

// 4. Para páginas que SOLO puede abrir el director.
function solo_director(): void
{
    if (!es_director()) {
        redirigir('inicio.php');
    }
}

// 5. Las clases que este usuario puede usar:
//    el director, todas las de su escuela; el maestro, solo las suyas.
function clases_permitidas(PDO $conexion): array
{
    $sql = 'SELECT c.id, c.nombre AS clase, c.grado_id, g.nombre AS grado, g.seccion
            FROM clases c
            JOIN grados g ON g.id = c.grado_id
            WHERE g.escuela_id = ?';
    $datos = [$_SESSION['escuela_id']];

    if (!es_director()) {
        $sql .= ' AND c.maestro_id = ?';
        $datos[] = $_SESSION['usuario_id'];
    }
    $sql .= ' ORDER BY g.nombre, g.seccion, c.nombre';

    $consulta = $conexion->prepare($sql);
    $consulta->execute($datos);
    return $consulta->fetchAll();
}

// 6. Buscar UNA clase solo si este usuario puede usarla. Si no, devuelve null.
function clase_permitida(PDO $conexion, $clase_id): ?array
{
    foreach (clases_permitidas($conexion) as $c) {
        if ((string) $c['id'] === (string) $clase_id) {
            return $c;
        }
    }
    return null;
}

// 7. Los datos de la escuela del usuario (reglas de notas, etc.)
function datos_escuela(PDO $conexion): array
{
    $consulta = $conexion->prepare('SELECT * FROM escuela WHERE id = ?');
    $consulta->execute([$_SESSION['escuela_id']]);
    return $consulta->fetch();
}
