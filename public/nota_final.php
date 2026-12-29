<?php
// =====================================================
// AsisNota: NOTA FINAL del año y si el alumno GANA o PIERDE
// Nota final = suma de los períodos ÷ cantidad de períodos de la escuela.
// Cada período vale zona + examen + laboratorio, máximo 100.
// Un período sin nota cuenta como 0.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';

$escuela = datos_escuela($conexion);
$clases  = clases_permitidas($conexion);
$clase   = clase_permitida($conexion, $_GET['clase'] ?? '');

// Años que tienen períodos
$consulta = $conexion->prepare('SELECT DISTINCT anio FROM periodos WHERE escuela_id = ? ORDER BY anio DESC');
$consulta->execute([$_SESSION['escuela_id']]);
$anios = array_column($consulta->fetchAll(), 'anio');

$anio = (int) ($_GET['anio'] ?? ($anios[0] ?? 0));
if (!in_array($anio, array_map('intval', $anios), true)) {
    $anio = (int) ($anios[0] ?? 0);
}

$periodos = [];
$filas = [];
if ($clase && $anio) {
    // 1. Períodos de ese año
    $consulta = $conexion->prepare('SELECT id, numero, nombre, cerrado FROM periodos WHERE escuela_id = ? AND anio = ? ORDER BY numero');
    $consulta->execute([$_SESSION['escuela_id'], $anio]);
    $periodos = $consulta->fetchAll();

    // 2. Alumnos activos del grado
    $consulta = $conexion->prepare('SELECT id, nombre, apellido FROM alumnos WHERE grado_id = ? AND activo = 1 ORDER BY apellido, nombre');
    $consulta->execute([$clase['grado_id']]);
    $alumnos = $consulta->fetchAll();

    // 3. Notas de esa clase en esos períodos: nota del período = mínimo entre la suma y 100
    $consulta = $conexion->prepare(
        'SELECT n.alumno_id, n.periodo_id, LEAST(n.zona + n.examen + n.laboratorio, 100) AS nota
         FROM notas n JOIN periodos p ON p.id = n.periodo_id
         WHERE n.clase_id = ? AND p.anio = ? AND p.escuela_id = ?'
    );
    $consulta->execute([$clase['id'], $anio, $_SESSION['escuela_id']]);
    $notas = [];
    foreach ($consulta->fetchAll() as $n) {
        $notas[$n['alumno_id']][$n['periodo_id']] = (float) $n['nota'];
    }

    // 4. Calcular la nota final de cada alumno
    $cantidad = (int) $escuela['cantidad_periodos'];
    foreach ($alumnos as $a) {
        $por_periodo = [];
        $suma = 0;
        foreach ($periodos as $p) {
            $nota = $notas[$a['id']][$p['id']] ?? null;
            $por_periodo[] = $nota;
            $suma += $nota ?? 0;      // sin nota = 0
        }
        $final = $suma / $cantidad;
        $filas[] = [
            'nombre'  => $a['apellido'] . ', ' . $a['nombre'],
            'notas'   => $por_periodo,
            'suma'    => $suma,
            'final'   => $final,
            'gana'    => $final >= (float) $escuela['nota_minima'],
        ];
    }
}
$ganan = count(array_filter($filas, fn($f) => $f['gana']));

$titulo = 'Nota final';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Nota final del año</h1>
<p>Nota final = suma de los períodos ÷ <strong><?= e($escuela['cantidad_periodos']) ?></strong>.
   Gana con <strong><?= e($escuela['nota_minima']) ?></strong> o más
   (<?= e($escuela['nota_minima'] * $escuela['cantidad_periodos']) ?> puntos sumados). Un período sin nota cuenta como 0.</p>

<?php if (count($clases) === 0): ?>
    <p class="aviso">No tienes clases asignadas.</p>
<?php elseif (count($anios) === 0): ?>
    <p class="aviso">Todavía no hay períodos.</p>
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
        <label>Año:
            <select name="anio">
                <?php foreach ($anios as $y): ?>
                    <option value="<?= e($y) ?>"<?= (int) $y === $anio ? ' selected' : '' ?>><?= e($y) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Ver</button>
    </form>
<?php endif; ?>

<?php if ($clase && $anio): ?>
    <h2><?= e($clase['clase'] . ' — ' . $clase['grado'] . ' ' . $clase['seccion']) ?> · <?= e($anio) ?></h2>
    <?php if (count($filas) === 0): ?>
        <p class="aviso">Este grado no tiene alumnos activos.</p>
    <?php else: ?>
        <p><strong><?= $ganan ?></strong> de <?= count($filas) ?> alumnos ganan.</p>
        <div class="tabla-scroll">
        <table class="tabla">
            <tr>
                <th>Alumno</th>
                <?php foreach ($periodos as $p): ?><th><?= e($p['nombre']) ?><?= $p['cerrado'] ? ' 🔒' : '' ?></th><?php endforeach; ?>
                <th>Suma</th><th>Nota final</th><th>Resultado</th>
            </tr>
            <?php foreach ($filas as $f): ?>
                <tr>
                    <td><?= e($f['nombre']) ?></td>
                    <?php foreach ($f['notas'] as $n): ?>
                        <td><?= $n === null ? '—' : e(number_format($n, 2)) ?></td>
                    <?php endforeach; ?>
                    <td><?= e(number_format($f['suma'], 2)) ?></td>
                    <td><strong><?= e(number_format($f['final'], 2)) ?></strong></td>
                    <td><span class="<?= $f['gana'] ? 'gana' : 'pierde' ?>"><?= $f['gana'] ? 'GANA' : 'PIERDE' ?></span></td>
                </tr>
            <?php endforeach; ?>
        </table>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/pie.php';
