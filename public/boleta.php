<?php
// =====================================================
// AsisNota: boleta de notas para IMPRIMIR — SOLO director
// Una hoja por alumno: sus clases, la nota de cada período, la nota final y si gana o pierde.
// Se puede imprimir la de un alumno o las de todo un grado (una por página).
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';
solo_director();

$escuela = datos_escuela($conexion);

// Grados y años disponibles (para las listas)
$c = $conexion->prepare('SELECT id, nombre, seccion FROM grados WHERE escuela_id = ? ORDER BY nombre, seccion');
$c->execute([$_SESSION['escuela_id']]);
$grados = $c->fetchAll();

$c = $conexion->prepare('SELECT DISTINCT anio FROM periodos WHERE escuela_id = ? ORDER BY anio DESC');
$c->execute([$_SESSION['escuela_id']]);
$anios = array_map('intval', $c->fetchAll(PDO::FETCH_COLUMN));

// Lo que se eligió
$grado = null;
foreach ($grados as $g) {
    if ((string) $g['id'] === (string) ($_GET['grado'] ?? '')) { $grado = $g; }
}
$anio = (int) ($_GET['anio'] ?? ($anios[0] ?? 0));
if (!in_array($anio, $anios, true)) { $anio = $anios[0] ?? 0; }
$alumno_id = (string) ($_GET['alumno'] ?? '');

$alumnos = [];
$boletas = [];
if ($grado && $anio) {
    // 1. Alumnos activos del grado (para la lista y para las boletas)
    $c = $conexion->prepare('SELECT id, codigo_carnet, nombre, apellido FROM alumnos WHERE grado_id = ? AND activo = 1 ORDER BY apellido, nombre');
    $c->execute([$grado['id']]);
    $alumnos = $c->fetchAll();
    $elegidos = $alumno_id === '' ? $alumnos : array_values(array_filter($alumnos, fn($a) => (string) $a['id'] === $alumno_id));

    // 2. Períodos del año y clases del grado
    $c = $conexion->prepare('SELECT id, nombre, fecha_inicio, fecha_fin FROM periodos WHERE escuela_id = ? AND anio = ? ORDER BY numero');
    $c->execute([$_SESSION['escuela_id'], $anio]);
    $periodos = $c->fetchAll();

    $c = $conexion->prepare('SELECT id, nombre FROM clases WHERE grado_id = ? ORDER BY nombre');
    $c->execute([$grado['id']]);
    $clases = $c->fetchAll();

    // 3. Notas: nota del período = mínimo entre (zona + examen + laboratorio) y 100
    $c = $conexion->prepare(
        'SELECT n.alumno_id, n.clase_id, n.periodo_id, LEAST(n.zona + n.examen + n.laboratorio, 100) AS nota
         FROM notas n
         JOIN clases cl ON cl.id = n.clase_id
         JOIN periodos p ON p.id = n.periodo_id
         WHERE cl.grado_id = ? AND p.anio = ? AND p.escuela_id = ?'
    );
    $c->execute([$grado['id'], $anio, $_SESSION['escuela_id']]);
    $notas = [];
    foreach ($c->fetchAll() as $n) {
        $notas[$n['alumno_id']][$n['clase_id']][$n['periodo_id']] = (float) $n['nota'];
    }

    // 4. Días con entrada registrada durante el año escolar (del inicio del primer período al fin del último)
    $asistencia = [];
    if (count($periodos) > 0) {
        $c = $conexion->prepare(
            'SELECT ae.alumno_id, COUNT(*) AS dias
             FROM asistencia_entrada ae JOIN alumnos a ON a.id = ae.alumno_id
             WHERE a.grado_id = ? AND ae.fecha BETWEEN ? AND ?
             GROUP BY ae.alumno_id'
        );
        $c->execute([$grado['id'], min(array_column($periodos, 'fecha_inicio')), max(array_column($periodos, 'fecha_fin'))]);
        $asistencia = array_column($c->fetchAll(), 'dias', 'alumno_id');
    }

    // 5. Armar cada boleta
    $cantidad = (int) $escuela['cantidad_periodos'];
    foreach ($elegidos as $a) {
        $filas = [];
        $ganadas = 0;
        foreach ($clases as $cl) {
            $por_periodo = [];
            $suma = 0;
            foreach ($periodos as $p) {
                $nota = $notas[$a['id']][$cl['id']][$p['id']] ?? null;
                $por_periodo[] = $nota;
                $suma += $nota ?? 0;        // sin nota = 0
            }
            $final = $suma / $cantidad;
            $gana  = $final >= (float) $escuela['nota_minima'];
            if ($gana) { $ganadas++; }
            $filas[] = ['clase' => $cl['nombre'], 'notas' => $por_periodo, 'final' => $final, 'gana' => $gana];
        }
        $boletas[] = ['alumno' => $a, 'filas' => $filas, 'ganadas' => $ganadas, 'dias' => (int) ($asistencia[$a['id']] ?? 0)];
    }
}

$hoy = hoy($conexion);
$titulo = 'Boletas';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<div class="no-imprimir">
    <h1>Boletas de notas</h1>
    <?php if (count($anios) === 0 || count($grados) === 0): ?>
        <p class="aviso">Primero crea grados y períodos.</p>
    <?php else: ?>
        <form method="get" class="filtro">
            <label>Grado:
                <select name="grado" required onchange="this.form.alumno.value=''; this.form.submit()">
                    <option value="">— Elige —</option>
                    <?php foreach ($grados as $g): ?>
                        <option value="<?= e($g['id']) ?>"<?= $grado && $grado['id'] == $g['id'] ? ' selected' : '' ?>><?= e($g['nombre'] . ' ' . $g['seccion']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Año:
                <select name="anio">
                    <?php foreach ($anios as $y): ?>
                        <option value="<?= e($y) ?>"<?= $y === $anio ? ' selected' : '' ?>><?= e($y) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Alumno:
                <select name="alumno">
                    <option value="">Todos los del grado</option>
                    <?php foreach ($alumnos as $a): ?>
                        <option value="<?= e($a['id']) ?>"<?= $alumno_id === (string) $a['id'] ? ' selected' : '' ?>><?= e($a['apellido'] . ', ' . $a['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit">Ver</button>
            <?php if (count($boletas) > 0): ?>
                <button type="button" onclick="window.print()">🖨 Imprimir <?= count($boletas) ?> boleta(s)</button>
            <?php endif; ?>
        </form>
        <?php if ($grado && count($boletas) === 0): ?>
            <p class="aviso">Ese grado no tiene alumnos activos.</p>
        <?php endif; ?>
        <p class="nota-chica">Consejo: al imprimir, elige "Guardar como PDF" si quieres mandarla por correo.</p>
    <?php endif; ?>
</div>

<?php foreach ($boletas as $b): ?>
    <section class="boleta">
        <header class="boleta-encabezado">
            <div>
                <h2><?= e($escuela['nombre']) ?></h2>
                <?php
                    $datos_escuela = array_filter([
                        $escuela['direccion'] ?? '',
                        !empty($escuela['telefono']) ? 'Tel. ' . $escuela['telefono'] : '',
                    ]);
                ?>
                <?php if (count($datos_escuela) > 0): ?>
                    <p><?= e(implode(' · ', $datos_escuela)) ?></p>
                <?php endif; ?>
            </div>
            <div class="boleta-titulo">BOLETA DE CALIFICACIONES<br><?= e($anio) ?></div>
        </header>

        <table class="boleta-datos">
            <tr><th>Alumno(a)</th><td><?= e($b['alumno']['apellido'] . ', ' . $b['alumno']['nombre']) ?></td>
                <th>Carnet</th><td><?= e($b['alumno']['codigo_carnet']) ?></td></tr>
            <tr><th>Grado</th><td><?= e($grado['nombre'] . ' ' . $grado['seccion']) ?></td>
                <th>Fecha</th><td><?= e($hoy) ?></td></tr>
        </table>

        <table class="tabla boleta-notas">
            <tr>
                <th>Clase</th>
                <?php foreach ($periodos as $p): ?><th><?= e($p['nombre']) ?></th><?php endforeach; ?>
                <th>Nota final</th><th>Resultado</th>
            </tr>
            <?php foreach ($b['filas'] as $f): ?>
                <tr>
                    <td><?= e($f['clase']) ?></td>
                    <?php foreach ($f['notas'] as $n): ?>
                        <td><?= $n === null ? '—' : e(number_format($n, 2)) ?></td>
                    <?php endforeach; ?>
                    <td><strong><?= e(number_format($f['final'], 2)) ?></strong></td>
                    <td><?= $f['gana'] ? 'GANA' : 'PIERDE' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (count($b['filas']) === 0): ?>
                <tr><td colspan="<?= count($periodos) + 3 ?>">Este grado no tiene clases.</td></tr>
            <?php endif; ?>
        </table>

        <p class="boleta-resumen">
            Clases ganadas: <strong><?= $b['ganadas'] ?> de <?= count($b['filas']) ?></strong> ·
            Días con entrada registrada: <strong><?= $b['dias'] ?></strong><br>
            <small>Nota final = suma de los <?= e($escuela['cantidad_periodos']) ?> períodos ÷ <?= e($escuela['cantidad_periodos']) ?>.
            Se gana con <?= e($escuela['nota_minima']) ?> puntos o más. Un período sin nota cuenta como 0.</small>
        </p>

        <div class="boleta-firmas">
            <div>______________________________<br>Director(a)</div>
            <div>______________________________<br>Padre, madre o encargado</div>
        </div>
    </section>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../includes/pie.php';
