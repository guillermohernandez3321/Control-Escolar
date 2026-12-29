<?php
// =====================================================
// AsisNota: asistencia de ENTRADA a la escuela
// - Escanear el carnet en la puerta (solo el día de hoy).
// - Marcar a mano a un alumno que olvidó su carnet.
// - Quitar una marca equivocada.
// El maestro corrige solo el día de hoy; el director, cualquier fecha.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';

$hoy   = hoy($conexion);
$ahora = substr((string) $conexion->query('SELECT CURTIME()')->fetchColumn(), 0, 5);   // hora de MySQL

// 1. ¿Qué fecha se está viendo? (el maestro siempre ve hoy)
$fecha = $_POST['fecha'] ?? $_GET['fecha'] ?? $hoy;
if (!es_director() || !fecha_valida($fecha) || $fecha > $hoy) {
    $fecha = $hoy;
}
$volver = 'asistencia_entrada.php' . ($fecha !== $hoy ? '?fecha=' . urlencode($fecha) : '');

// Buscar un alumno activo de ESTA escuela por su id o por su carnet
function buscar_alumno_escuela(PDO $conexion, string $campo, $valor): ?array
{
    $c = $conexion->prepare(
        "SELECT a.id, a.nombre, a.apellido, a.activo
         FROM alumnos a JOIN grados g ON g.id = a.grado_id
         WHERE a.$campo = ? AND g.escuela_id = ?"
    );
    $c->execute([$valor, $_SESSION['escuela_id']]);
    return $c->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? 'escanear';

    // A) Escanear carnet (solo hoy) o B) marcar a mano (elige al alumno de una lista)
    if ($accion === 'escanear' || $accion === 'manual') {
        $alumno = $accion === 'escanear'
            ? buscar_alumno_escuela($conexion, 'codigo_carnet', trim($_POST['carnet'] ?? ''))
            : buscar_alumno_escuela($conexion, 'id', $_POST['alumno_id'] ?? 0);

        // Hora: al escanear, la pone MySQL. A mano: la que se escriba (o 00:00 si se deja vacía).
        $hora = trim($_POST['hora'] ?? '');
        if ($accion === 'manual' && $hora !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora)) {
            guardar_mensaje('error', 'La hora no es válida.');
            redirigir($volver);
        }

        if ($accion === 'escanear' && $fecha !== $hoy) {
            guardar_mensaje('error', 'Solo se puede escanear el día de hoy.');
        } elseif (!$alumno) {
            guardar_mensaje('error', $accion === 'escanear'
                ? 'El carnet "' . trim($_POST['carnet'] ?? '') . '" no está registrado.'
                : 'Elige un alumno.');
        } elseif ((int) $alumno['activo'] !== 1) {
            guardar_mensaje('error', "{$alumno['nombre']} {$alumno['apellido']} está retirado(a).");
        } else {
            $nombre = $alumno['nombre'] . ' ' . $alumno['apellido'];
            try {
                if ($accion === 'escanear') {
                    $conexion->prepare('INSERT INTO asistencia_entrada (alumno_id) VALUES (?)')->execute([$alumno['id']]);
                    guardar_mensaje('exito', "✔ Entrada registrada: $nombre");
                } else {
                    $conexion->prepare('INSERT INTO asistencia_entrada (alumno_id, fecha, hora) VALUES (?, ?, ?)')
                             ->execute([$alumno['id'], $fecha, $hora === '' ? '00:00' : $hora]);
                    guardar_mensaje('exito', "✔ Entrada marcada a mano: $nombre");
                }
            } catch (PDOException $ex) {
                if (!es_duplicado($ex)) { throw $ex; }
                guardar_mensaje('aviso', "$nombre ya tenía su entrada registrada ese día.");
            }
        }
        redirigir($volver);
    }

    // C) Quitar una marca equivocada (solo de esta escuela y de la fecha que puede corregir)
    if ($accion === 'quitar') {
        $quitar = $conexion->prepare(
            'DELETE ae FROM asistencia_entrada ae
             JOIN alumnos a ON a.id = ae.alumno_id
             JOIN grados g ON g.id = a.grado_id
             WHERE ae.id = ? AND ae.fecha = ? AND g.escuela_id = ?'
        );
        $quitar->execute([$_POST['id'] ?? 0, $fecha, $_SESSION['escuela_id']]);
        guardar_mensaje($quitar->rowCount() > 0 ? 'exito' : 'error',
                        $quitar->rowCount() > 0 ? 'Marca de entrada quitada.' : 'No se encontró esa marca.');
        redirigir($volver);
    }
}

// 2. Entradas de esa fecha
$consulta = $conexion->prepare(
    'SELECT ae.id, ae.hora, a.codigo_carnet, a.nombre, a.apellido, g.nombre AS grado, g.seccion
     FROM asistencia_entrada ae
     JOIN alumnos a ON a.id = ae.alumno_id
     JOIN grados g ON g.id = a.grado_id
     WHERE g.escuela_id = ? AND ae.fecha = ?
     ORDER BY ae.hora DESC'
);
$consulta->execute([$_SESSION['escuela_id'], $fecha]);
$entradas = $consulta->fetchAll();

// 3. Alumnos activos SIN entrada esa fecha (para marcarlos a mano)
$consulta = $conexion->prepare(
    'SELECT a.id, a.codigo_carnet, a.nombre, a.apellido, g.nombre AS grado, g.seccion
     FROM alumnos a
     JOIN grados g ON g.id = a.grado_id
     LEFT JOIN asistencia_entrada ae ON ae.alumno_id = a.id AND ae.fecha = ?
     WHERE g.escuela_id = ? AND a.activo = 1 AND ae.id IS NULL
     ORDER BY g.nombre, g.seccion, a.apellido, a.nombre'
);
$consulta->execute([$fecha, $_SESSION['escuela_id']]);
$sin_entrada = $consulta->fetchAll();

$titulo = 'Entrada';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Asistencia de entrada</h1>

<?php if (es_director()): ?>
    <form method="get" class="filtro">
        <label>Fecha:
            <input type="date" name="fecha" max="<?= e($hoy) ?>" value="<?= e($fecha) ?>" onchange="this.form.submit()">
        </label>
        <noscript><button type="submit">Ver</button></noscript>
        <?php if ($fecha !== $hoy): ?><a href="asistencia_entrada.php">Volver a hoy</a><?php endif; ?>
    </form>
<?php endif; ?>

<?php if ($fecha === $hoy): ?>
    <p>Escanea el carnet con el lector. También puedes escribir el código y presionar Enter.</p>
    <form method="post" class="lector">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="escanear">
        <input type="text" id="carnet" name="carnet" maxlength="30" autocomplete="off" autofocus
               placeholder="Escanea el carnet aquí">
        <button type="submit">Registrar</button>
    </form>
<?php else: ?>
    <p class="aviso">Estás corrigiendo el <strong><?= e($fecha) ?></strong>. Aquí no se escanea: solo se marca a mano o se quita.</p>
<?php endif; ?>

<h2>¿Olvidó su carnet? Marcar a mano</h2>
<?php if (count($sin_entrada) === 0): ?>
    <p>Todos los alumnos activos ya tienen su entrada de este día.</p>
<?php else: ?>
<form method="post" action="<?= e($volver) ?>" class="filtro">
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="manual">
    <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
    <label>Alumno:
        <select name="alumno_id" required>
            <option value="">— Elige —</option>
            <?php $grupo = null; ?>
            <?php foreach ($sin_entrada as $a): ?>
                <?php $g = $a['grado'] . ' ' . $a['seccion']; ?>
                <?php if ($g !== $grupo): ?>
                    <?= $grupo !== null ? '</optgroup>' : '' ?><optgroup label="<?= e($g) ?>">
                    <?php $grupo = $g; ?>
                <?php endif; ?>
                <option value="<?= e($a['id']) ?>"><?= e($a['apellido'] . ', ' . $a['nombre'] . ' (' . $a['codigo_carnet'] . ')') ?></option>
            <?php endforeach; ?>
            </optgroup>
        </select>
    </label>
    <label>Hora:
        <input type="time" name="hora" value="<?= $fecha === $hoy ? e($ahora) : '' ?>">
    </label>
    <button type="submit">Marcar entrada</button>
</form>
<?php endif; ?>

<h2>Entradas del <?= $fecha === $hoy ? 'día de hoy' : e($fecha) ?> (<?= count($entradas) ?>)</h2>
<div class="tabla-scroll">
<table class="tabla">
    <tr><th>Hora</th><th>Carnet</th><th>Alumno</th><th>Grado</th><th>Corregir</th></tr>
    <?php foreach ($entradas as $x): ?>
        <tr>
            <td><?= e(hora_corta($x['hora'])) ?></td>
            <td><?= e($x['codigo_carnet']) ?></td>
            <td><?= e($x['apellido'] . ', ' . $x['nombre']) ?></td>
            <td><?= e($x['grado'] . ' ' . $x['seccion']) ?></td>
            <td>
                <form method="post" action="<?= e($volver) ?>" class="en-linea"
                      onsubmit="return confirm('¿Quitar la entrada de <?= e(addslashes($x['nombre'] . ' ' . $x['apellido'])) ?>?')">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="quitar">
                    <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
                    <input type="hidden" name="id" value="<?= e($x['id']) ?>">
                    <button type="submit" class="boton-peligro">Quitar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($entradas) === 0): ?>
        <tr><td colspan="5">No hay entradas registradas este día.</td></tr>
    <?php endif; ?>
</table>
</div>

<?php if ($fecha === $hoy): ?><script src="js/lector.js"></script><?php endif; ?>
<?php require_once __DIR__ . '/../includes/pie.php';
