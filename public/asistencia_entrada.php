<?php
// =====================================================
// AsisNota: asistencia de ENTRADA a la escuela
// Se escanea el carnet en la puerta. Director y maestros pueden usarla.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';

// 1. ¿Se escaneó un carnet?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $carnet = trim($_POST['carnet'] ?? '');

    // 1a. Buscar al alumno por su carnet (solo de ESTA escuela y activo)
    $buscar = $conexion->prepare(
        'SELECT a.id, a.nombre, a.apellido, a.activo
         FROM alumnos a JOIN grados g ON g.id = a.grado_id
         WHERE a.codigo_carnet = ? AND g.escuela_id = ?'
    );
    $buscar->execute([$carnet, $_SESSION['escuela_id']]);
    $alumno = $buscar->fetch();

    if (!$alumno) {
        guardar_mensaje('error', "El carnet \"$carnet\" no está registrado.");
    } elseif ((int) $alumno['activo'] !== 1) {
        guardar_mensaje('error', "{$alumno['nombre']} {$alumno['apellido']} está retirado(a).");
    } else {
        $nombre = $alumno['nombre'] . ' ' . $alumno['apellido'];
        try {
            // 1b. Guardar la entrada (fecha y hora las pone MySQL)
            $guardar = $conexion->prepare('INSERT INTO asistencia_entrada (alumno_id) VALUES (?)');
            $guardar->execute([$alumno['id']]);
            guardar_mensaje('exito', "✔ Entrada registrada: $nombre");
        } catch (PDOException $ex) {
            if (!es_duplicado($ex)) { throw $ex; }
            // 1c. Ya había escaneado hoy: decir a qué hora
            $hora = $conexion->prepare('SELECT hora FROM asistencia_entrada WHERE alumno_id = ? AND fecha = CURDATE()');
            $hora->execute([$alumno['id']]);
            guardar_mensaje('aviso', "$nombre ya registró su entrada hoy a las " . substr((string) $hora->fetchColumn(), 0, 5) . '.');
        }
    }
    // 1d. Volver a la página (así F5 no repite el escaneo)
    redirigir('asistencia_entrada.php');
}

// 2. Entradas de hoy (las más recientes primero)
$consulta = $conexion->prepare(
    'SELECT ae.hora, a.codigo_carnet, a.nombre, a.apellido, g.nombre AS grado, g.seccion
     FROM asistencia_entrada ae
     JOIN alumnos a ON a.id = ae.alumno_id
     JOIN grados g ON g.id = a.grado_id
     WHERE g.escuela_id = ? AND ae.fecha = CURDATE()
     ORDER BY ae.hora DESC'
);
$consulta->execute([$_SESSION['escuela_id']]);
$entradas = $consulta->fetchAll();

$titulo = 'Entrada';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Asistencia de entrada</h1>
<p>Escanea el carnet con el lector. También puedes escribir el código y presionar Enter.</p>

<form method="post" class="lector">
    <?= csrf_campo() ?>
    <input type="text" id="carnet" name="carnet" maxlength="30" autocomplete="off" autofocus
           placeholder="Escanea el carnet aquí">
    <button type="submit">Registrar</button>
</form>

<h2>Entradas de hoy (<?= count($entradas) ?>)</h2>
<div class="tabla-scroll">
<table class="tabla">
    <tr><th>Hora</th><th>Carnet</th><th>Alumno</th><th>Grado</th></tr>
    <?php foreach ($entradas as $x): ?>
        <tr>
            <td><?= e(substr((string) $x['hora'], 0, 5)) ?></td>
            <td><?= e($x['codigo_carnet']) ?></td>
            <td><?= e($x['apellido'] . ', ' . $x['nombre']) ?></td>
            <td><?= e($x['grado'] . ' ' . $x['seccion']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($entradas) === 0): ?>
        <tr><td colspan="4">Nadie ha entrado todavía hoy.</td></tr>
    <?php endif; ?>
</table>
</div>

<script src="js/lector.js"></script>
<?php require_once __DIR__ . '/../includes/pie.php';
