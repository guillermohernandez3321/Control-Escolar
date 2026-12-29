<?php
// =====================================================
// AsisNota: asistencia en CLASE
// - El maestro elige una de SUS clases y escanea los carnets (hoy).
// - En la lista puede marcar presente a mano o quitar una marca.
// El maestro corrige solo el día de hoy; el director, cualquier fecha.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';

$hoy    = hoy($conexion);
$clases = clases_permitidas($conexion);
$clase  = clase_permitida($conexion, $_POST['clase_id'] ?? $_GET['clase'] ?? '');

// ¿Qué fecha? (el maestro siempre hoy)
$fecha = $_POST['fecha'] ?? $_GET['fecha'] ?? $hoy;
if (!es_director() || !fecha_valida($fecha) || $fecha > $hoy) {
    $fecha = $hoy;
}

function url_clase(array $clase, string $fecha, string $hoy): string
{
    return 'asistencia_clase.php?clase=' . urlencode((string) $clase['id'])
         . ($fecha !== $hoy ? '&fecha=' . urlencode($fecha) : '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    if (!$clase) {
        guardar_mensaje('error', 'Elige una de tus clases.');
        redirigir('asistencia_clase.php');
    }
    $accion = $_POST['accion'] ?? 'escanear';
    $volver = url_clase($clase, $fecha, $hoy);

    // A) Escanear (hoy) o B) marcar presente a mano (botón en la lista)
    if ($accion === 'escanear' || $accion === 'manual') {
        $campo = $accion === 'escanear' ? 'codigo_carnet' : 'id';
        $valor = $accion === 'escanear' ? trim($_POST['carnet'] ?? '') : ($_POST['alumno_id'] ?? 0);

        $buscar = $conexion->prepare(
            "SELECT a.id, a.nombre, a.apellido, a.activo, a.grado_id
             FROM alumnos a JOIN grados g ON g.id = a.grado_id
             WHERE a.$campo = ? AND g.escuela_id = ?"
        );
        $buscar->execute([$valor, $_SESSION['escuela_id']]);
        $alumno = $buscar->fetch();

        if ($accion === 'escanear' && $fecha !== $hoy) {
            guardar_mensaje('error', 'Solo se puede escanear el día de hoy.');
        } elseif (!$alumno) {
            guardar_mensaje('error', $accion === 'escanear' ? "El carnet \"$valor\" no está registrado." : 'Alumno no encontrado.');
        } elseif ((int) $alumno['activo'] !== 1) {
            guardar_mensaje('error', "{$alumno['nombre']} {$alumno['apellido']} está retirado(a).");
        } elseif ((string) $alumno['grado_id'] !== (string) $clase['grado_id']) {
            guardar_mensaje('error', "{$alumno['nombre']} {$alumno['apellido']} no es de {$clase['grado']} {$clase['seccion']}.");
        } else {
            $nombre = $alumno['nombre'] . ' ' . $alumno['apellido'];
            try {
                if ($accion === 'escanear') {
                    $conexion->prepare('INSERT INTO asistencia_clase (alumno_id, clase_id) VALUES (?, ?)')
                             ->execute([$alumno['id'], $clase['id']]);
                    guardar_mensaje('exito', "✔ Presente: $nombre");
                } else {
                    // Hoy: con la hora actual. Otro día: 00:00 (se muestra "a mano").
                    $sql = $fecha === $hoy
                        ? 'INSERT INTO asistencia_clase (alumno_id, clase_id) VALUES (?, ?)'
                        : 'INSERT INTO asistencia_clase (alumno_id, clase_id, fecha, hora) VALUES (?, ?, ?, "00:00")';
                    $datos = $fecha === $hoy ? [$alumno['id'], $clase['id']] : [$alumno['id'], $clase['id'], $fecha];
                    $conexion->prepare($sql)->execute($datos);
                    guardar_mensaje('exito', "✔ Marcado(a) presente a mano: $nombre");
                }
            } catch (PDOException $ex) {
                if (!es_duplicado($ex)) { throw $ex; }
                guardar_mensaje('aviso', "$nombre ya estaba marcado(a) presente en esta clase ese día.");
            }
        }
        redirigir($volver);
    }

    // C) Quitar una marca (solo de ESTA clase y de la fecha que puede corregir)
    if ($accion === 'quitar') {
        $quitar = $conexion->prepare('DELETE FROM asistencia_clase WHERE id = ? AND clase_id = ? AND fecha = ?');
        $quitar->execute([$_POST['id'] ?? 0, $clase['id'], $fecha]);
        guardar_mensaje($quitar->rowCount() > 0 ? 'exito' : 'error',
                        $quitar->rowCount() > 0 ? 'Marca quitada.' : 'No se encontró esa marca.');
        redirigir($volver);
    }
}

// Lista del grado: presentes y ausentes de esa fecha (LEFT JOIN)
$lista = [];
if ($clase) {
    $consulta = $conexion->prepare(
        'SELECT a.id, a.codigo_carnet, a.nombre, a.apellido, ac.id AS marca_id, ac.hora
         FROM alumnos a
         LEFT JOIN asistencia_clase ac
                ON ac.alumno_id = a.id AND ac.clase_id = ? AND ac.fecha = ?
         WHERE a.grado_id = ? AND a.activo = 1
         ORDER BY a.apellido, a.nombre'
    );
    $consulta->execute([$clase['id'], $fecha, $clase['grado_id']]);
    $lista = $consulta->fetchAll();
}
$presentes = count(array_filter($lista, fn($x) => $x['marca_id'] !== null));

$titulo = 'Asistencia en clase';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Asistencia en clase</h1>

<?php if (count($clases) === 0): ?>
    <p class="aviso">No tienes clases asignadas.</p>
<?php else: ?>
    <form method="get" class="filtro">
        <label>Clase:
            <select name="clase" onchange="this.form.submit()">
                <option value="">— Elige una clase —</option>
                <?php foreach ($clases as $c): ?>
                    <option value="<?= e($c['id']) ?>"<?= $clase && $clase['id'] == $c['id'] ? ' selected' : '' ?>>
                        <?= e($c['clase'] . ' — ' . $c['grado'] . ' ' . $c['seccion']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if (es_director()): ?>
            <label>Fecha:
                <input type="date" name="fecha" max="<?= e($hoy) ?>" value="<?= e($fecha) ?>" onchange="this.form.submit()">
            </label>
        <?php endif; ?>
        <noscript><button type="submit">Ver</button></noscript>
    </form>
<?php endif; ?>

<?php if ($clase): ?>
    <?php if ($fecha === $hoy): ?>
        <form method="post" class="lector">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="escanear">
            <input type="hidden" name="clase_id" value="<?= e($clase['id']) ?>">
            <input type="text" id="carnet" name="carnet" maxlength="30" autocomplete="off" autofocus
                   placeholder="Escanea el carnet aquí">
            <button type="submit">Marcar presente</button>
        </form>
    <?php else: ?>
        <p class="aviso">Estás corrigiendo el <strong><?= e($fecha) ?></strong>. Usa los botones de la lista.</p>
    <?php endif; ?>

    <h2><?= $fecha === $hoy ? 'Hoy' : e($fecha) ?>: <?= $presentes ?> de <?= count($lista) ?> presentes</h2>
    <div class="tabla-scroll">
    <table class="tabla">
        <tr><th>Carnet</th><th>Alumno</th><th>Estado</th><th>Corregir</th></tr>
        <?php foreach ($lista as $x): ?>
            <tr>
                <td><?= e($x['codigo_carnet']) ?></td>
                <td><?= e($x['apellido'] . ', ' . $x['nombre']) ?></td>
                <td>
                    <?php if ($x['marca_id'] !== null): ?>
                        <span class="gana">Presente <?= e(hora_corta($x['hora'])) ?></span>
                    <?php else: ?>
                        <span class="pierde">Ausente</span>
                    <?php endif; ?>
                </td>
                <td>
                    <form method="post" class="en-linea"
                          <?php if ($x['marca_id'] !== null): ?>onsubmit="return confirm('¿Quitar la asistencia de <?= e(addslashes($x['nombre'] . ' ' . $x['apellido'])) ?>?')"<?php endif; ?>>
                        <?= csrf_campo() ?>
                        <input type="hidden" name="clase_id" value="<?= e($clase['id']) ?>">
                        <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
                        <?php if ($x['marca_id'] !== null): ?>
                            <input type="hidden" name="accion" value="quitar">
                            <input type="hidden" name="id" value="<?= e($x['marca_id']) ?>">
                            <button type="submit" class="boton-peligro">Quitar</button>
                        <?php else: ?>
                            <input type="hidden" name="accion" value="manual">
                            <input type="hidden" name="alumno_id" value="<?= e($x['id']) ?>">
                            <button type="submit">Marcar presente</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (count($lista) === 0): ?>
            <tr><td colspan="4">Este grado no tiene alumnos activos.</td></tr>
        <?php endif; ?>
    </table>
    </div>
    <?php if ($fecha === $hoy): ?><script src="js/lector.js"></script><?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/pie.php';
