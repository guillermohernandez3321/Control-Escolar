<?php
// =====================================================
// AsisNota: ingreso de NOTAS
// El maestro elige una de SUS clases y un período, y pone
// zona, examen y laboratorio de cada alumno.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';

$escuela = datos_escuela($conexion);
$clases  = clases_permitidas($conexion);
$clase   = clase_permitida($conexion, $_POST['clase_id'] ?? $_GET['clase'] ?? '');

// Períodos de la escuela
$consulta = $conexion->prepare('SELECT * FROM periodos WHERE escuela_id = ? ORDER BY anio DESC, numero');
$consulta->execute([$_SESSION['escuela_id']]);
$periodos = $consulta->fetchAll();

$periodo = null;
$periodo_id = (string) ($_POST['periodo_id'] ?? $_GET['periodo'] ?? '');
foreach ($periodos as $p) {
    if ((string) $p['id'] === $periodo_id) { $periodo = $p; }
}

// Alumnos activos del grado de la clase, con sus notas de ese período (LEFT JOIN)
$alumnos = [];
if ($clase && $periodo) {
    $consulta = $conexion->prepare(
        'SELECT a.id, a.codigo_carnet, a.nombre, a.apellido, n.zona, n.examen, n.laboratorio
         FROM alumnos a
         LEFT JOIN notas n ON n.alumno_id = a.id AND n.clase_id = ? AND n.periodo_id = ?
         WHERE a.grado_id = ? AND a.activo = 1
         ORDER BY a.apellido, a.nombre'
    );
    $consulta->execute([$clase['id'], $periodo['id'], $clase['grado_id']]);
    $alumnos = $consulta->fetchAll();
}

// Leer un punto con decimales entre 0 y $max. '' = sin nota. false = no válido.
function leer_punto($valor, int $max)
{
    $valor = trim(str_replace(',', '.', (string) $valor));
    if ($valor === '') { return ''; }
    $n = filter_var($valor, FILTER_VALIDATE_FLOAT);
    if ($n === false || $n < 0 || $n > $max) { return false; }
    return round($n, 2);
}

$errores = [];

// 1. ¿Presionó "Guardar notas"?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    if (!$clase || !$periodo) {
        guardar_mensaje('error', 'Elige una de tus clases y un período.');
        redirigir('notas.php');
    }
    // Período cerrado: no se guarda nada
    if ((int) $periodo['cerrado'] === 1) {
        guardar_mensaje('error', "El período \"{$periodo['nombre']} {$periodo['anio']}\" está cerrado. Pídele al director que lo reabra.");
        redirigir('notas.php?clase=' . urlencode((string) $clase['id']) . '&periodo=' . urlencode((string) $periodo['id']));
    }

    $max_zona   = (int) $escuela['puntos_zona'];
    $max_examen = (int) $escuela['puntos_examen'];
    $max_lab    = (int) $escuela['max_puntos_lab'];
    $guardar_lista = [];

    // 1a. Revisar la fila de cada alumno del grado (solo esos ids se aceptan)
    foreach ($alumnos as $a) {
        $id     = $a['id'];
        $zona   = leer_punto($_POST['zona'][$id] ?? '', $max_zona);
        $examen = leer_punto($_POST['examen'][$id] ?? '', $max_examen);
        $lab    = leer_punto($_POST['laboratorio'][$id] ?? '', $max_lab);
        $nombre = $a['nombre'] . ' ' . $a['apellido'];

        if ($zona === '' && $examen === '' && $lab === '') {
            continue;   // fila vacía: no se toca
        }
        if ($zona === false)   { $errores[] = "$nombre: la zona debe estar entre 0 y $max_zona."; }
        if ($examen === false) { $errores[] = "$nombre: el examen debe estar entre 0 y $max_examen."; }
        if ($lab === false)    { $errores[] = "$nombre: el laboratorio debe estar entre 0 y $max_lab."; }

        if ($zona !== false && $examen !== false && $lab !== false) {
            // Si deja una casilla vacía en una fila con datos, cuenta como 0
            $guardar_lista[] = [$id, $zona === '' ? 0 : $zona, $examen === '' ? 0 : $examen, $lab === '' ? 0 : $lab];
        }
    }

    // 1b. Si todo está bien, guardar todo junto (transacción: o se guarda todo o nada)
    if (count($errores) === 0) {
        $guardar = $conexion->prepare(
            'INSERT INTO notas (alumno_id, clase_id, periodo_id, zona, examen, laboratorio)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE zona = VALUES(zona), examen = VALUES(examen), laboratorio = VALUES(laboratorio)'
        );
        $conexion->beginTransaction();
        foreach ($guardar_lista as [$id, $z, $ex, $l]) {
            $guardar->execute([$id, $clase['id'], $periodo['id'], $z, $ex, $l]);
        }
        $conexion->commit();
        guardar_mensaje('exito', count($guardar_lista) . ' nota(s) guardada(s).');
        redirigir('notas.php?clase=' . urlencode((string) $clase['id']) . '&periodo=' . urlencode((string) $periodo['id']));
    }

    // 1c. Si hubo errores, volver a mostrar lo que escribió
    foreach ($alumnos as &$a) {
        $a['zona']        = $_POST['zona'][$a['id']] ?? '';
        $a['examen']      = $_POST['examen'][$a['id']] ?? '';
        $a['laboratorio'] = $_POST['laboratorio'][$a['id']] ?? '';
    }
    unset($a);
}

// Total del bimestre: zona + examen + laboratorio, máximo 100
function total_bimestre($a): string
{
    if ($a['zona'] === null || $a['zona'] === '') { return '—'; }
    $suma = (float) $a['zona'] + (float) $a['examen'] + (float) $a['laboratorio'];
    return number_format(min($suma, 100), 2);
}

$titulo = 'Notas';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Notas</h1>
<p>Reglas de tu escuela: zona hasta <strong><?= e($escuela['puntos_zona']) ?></strong>,
   examen hasta <strong><?= e($escuela['puntos_examen']) ?></strong>,
   laboratorio (ayuda extra) hasta <strong><?= e($escuela['max_puntos_lab']) ?></strong>.
   El total de cada período nunca pasa de 100.</p>

<?php if (count($clases) === 0): ?>
    <p class="aviso">No tienes clases asignadas.</p>
<?php elseif (count($periodos) === 0): ?>
    <p class="aviso">Todavía no hay períodos. El director debe crearlos en Períodos.</p>
<?php else: ?>
    <form method="get" class="filtro">
        <label>Clase:
            <select name="clase">
                <option value="">— Elige —</option>
                <?php foreach ($clases as $c): ?>
                    <option value="<?= e($c['id']) ?>"<?= $clase && $clase['id'] == $c['id'] ? ' selected' : '' ?>><?= e($c['clase'] . ' — ' . $c['grado'] . ' ' . $c['seccion']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Período:
            <select name="periodo">
                <option value="">— Elige —</option>
                <?php foreach ($periodos as $p): ?>
                    <option value="<?= e($p['id']) ?>"<?= $periodo && $periodo['id'] == $p['id'] ? ' selected' : '' ?>><?= e($p['anio'] . ' — ' . $p['nombre'] . ($p['cerrado'] ? ' (cerrado)' : '')) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Ver</button>
    </form>
<?php endif; ?>

<?php if (count($errores) > 0): ?>
    <div class="error"><strong>No se guardó nada. Revisa esto:</strong>
        <ul><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php if ($clase && $periodo): ?>
    <h2><?= e($clase['clase'] . ' — ' . $clase['grado'] . ' ' . $clase['seccion']) ?> · <?= e($periodo['anio'] . ' ' . $periodo['nombre']) ?></h2>
    <?php if (count($alumnos) === 0): ?>
        <p class="aviso">Este grado no tiene alumnos activos.</p>
    <?php else: ?>
    <?php $cerrado = (int) $periodo['cerrado'] === 1; ?>
    <?php if ($cerrado): ?>
        <p class="aviso">🔒 Este período está <strong>cerrado</strong>: puedes ver las notas, pero no cambiarlas.
           <?= es_director() ? 'Puedes reabrirlo en <a href="periodos.php">Períodos</a>.' : 'Si hay que corregir algo, pídele al director que lo reabra.' ?></p>
    <?php endif; ?>
    <form method="post">
        <?= csrf_campo() ?>
        <input type="hidden" name="clase_id" value="<?= e($clase['id']) ?>">
        <input type="hidden" name="periodo_id" value="<?= e($periodo['id']) ?>">
        <div class="tabla-scroll">
        <table class="tabla tabla-notas">
            <tr><th>Alumno</th><th>Zona</th><th>Examen</th><th>Lab.</th><th>Total</th></tr>
            <?php foreach ($alumnos as $a): ?>
                <tr>
                    <td><?= e($a['apellido'] . ', ' . $a['nombre']) ?></td>
                    <td><input type="number" step="0.01" min="0" max="<?= e($escuela['puntos_zona']) ?>" name="zona[<?= e($a['id']) ?>]"<?= $cerrado ? ' disabled' : '' ?> value="<?= e($a['zona'] ?? '') ?>"></td>
                    <td><input type="number" step="0.01" min="0" max="<?= e($escuela['puntos_examen']) ?>" name="examen[<?= e($a['id']) ?>]"<?= $cerrado ? ' disabled' : '' ?> value="<?= e($a['examen'] ?? '') ?>"></td>
                    <td><input type="number" step="0.01" min="0" max="<?= e($escuela['max_puntos_lab']) ?>" name="laboratorio[<?= e($a['id']) ?>]"<?= $cerrado ? ' disabled' : '' ?> value="<?= e($a['laboratorio'] ?? '') ?>"></td>
                    <td><?= e(total_bimestre($a)) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        </div>
        <?php if (!$cerrado): ?>
            <p class="nota-chica">Deja la fila vacía si todavía no tiene nota. Si llenas una casilla, las vacías de esa fila cuentan como 0.</p>
            <button type="submit" class="boton">Guardar notas</button>
        <?php endif; ?>
    </form>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/pie.php';
