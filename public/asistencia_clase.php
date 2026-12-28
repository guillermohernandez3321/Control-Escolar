<?php
// =====================================================
// AsisNota: asistencia en CLASE
// El maestro elige una de SUS clases y escanea los carnets.
// (El director puede usar cualquier clase de su escuela.)
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';

$clases = clases_permitidas($conexion);
$clase  = clase_permitida($conexion, $_POST['clase_id'] ?? $_GET['clase'] ?? '');

// 1. ¿Se escaneó un carnet en una clase permitida?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    if (!$clase) {
        guardar_mensaje('error', 'Elige una de tus clases.');
        redirigir('asistencia_clase.php');
    }
    $carnet = trim($_POST['carnet'] ?? '');

    $buscar = $conexion->prepare(
        'SELECT a.id, a.nombre, a.apellido, a.activo, a.grado_id
         FROM alumnos a JOIN grados g ON g.id = a.grado_id
         WHERE a.codigo_carnet = ? AND g.escuela_id = ?'
    );
    $buscar->execute([$carnet, $_SESSION['escuela_id']]);
    $alumno = $buscar->fetch();

    if (!$alumno) {
        guardar_mensaje('error', "El carnet \"$carnet\" no está registrado.");
    } elseif ((int) $alumno['activo'] !== 1) {
        guardar_mensaje('error', "{$alumno['nombre']} {$alumno['apellido']} está retirado(a).");
    } elseif ((string) $alumno['grado_id'] !== (string) $clase['grado_id']) {
        // Regla: el alumno debe ser del grado de la clase
        guardar_mensaje('error', "{$alumno['nombre']} {$alumno['apellido']} no es de {$clase['grado']} {$clase['seccion']}.");
    } else {
        $nombre = $alumno['nombre'] . ' ' . $alumno['apellido'];
        try {
            $guardar = $conexion->prepare('INSERT INTO asistencia_clase (alumno_id, clase_id) VALUES (?, ?)');
            $guardar->execute([$alumno['id'], $clase['id']]);
            guardar_mensaje('exito', "✔ Presente: $nombre");
        } catch (PDOException $ex) {
            if (!es_duplicado($ex)) { throw $ex; }
            guardar_mensaje('aviso', "$nombre ya estaba marcado(a) presente hoy en esta clase.");
        }
    }
    redirigir('asistencia_clase.php?clase=' . urlencode((string) $clase['id']));
}

// 2. Lista del grado: quién está presente hoy y quién no (LEFT JOIN)
$lista = [];
if ($clase) {
    $consulta = $conexion->prepare(
        'SELECT a.codigo_carnet, a.nombre, a.apellido, ac.hora
         FROM alumnos a
         LEFT JOIN asistencia_clase ac
                ON ac.alumno_id = a.id AND ac.clase_id = ? AND ac.fecha = CURDATE()
         WHERE a.grado_id = ? AND a.activo = 1
         ORDER BY a.apellido, a.nombre'
    );
    $consulta->execute([$clase['id'], $clase['grado_id']]);
    $lista = $consulta->fetchAll();
}
$presentes = count(array_filter($lista, fn($x) => $x['hora'] !== null));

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
        <noscript><button type="submit">Ver</button></noscript>
    </form>
<?php endif; ?>

<?php if ($clase): ?>
    <form method="post" class="lector">
        <?= csrf_campo() ?>
        <input type="hidden" name="clase_id" value="<?= e($clase['id']) ?>">
        <input type="text" id="carnet" name="carnet" maxlength="30" autocomplete="off" autofocus
               placeholder="Escanea el carnet aquí">
        <button type="submit">Marcar presente</button>
    </form>

    <h2>Hoy: <?= $presentes ?> de <?= count($lista) ?> presentes</h2>
    <div class="tabla-scroll">
    <table class="tabla">
        <tr><th>Carnet</th><th>Alumno</th><th>Estado</th></tr>
        <?php foreach ($lista as $x): ?>
            <tr>
                <td><?= e($x['codigo_carnet']) ?></td>
                <td><?= e($x['apellido'] . ', ' . $x['nombre']) ?></td>
                <td>
                    <?php if ($x['hora'] !== null): ?>
                        <span class="gana">Presente <?= e(substr((string) $x['hora'], 0, 5)) ?></span>
                    <?php else: ?>
                        <span class="pierde">Ausente</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (count($lista) === 0): ?>
            <tr><td colspan="3">Este grado no tiene alumnos activos.</td></tr>
        <?php endif; ?>
    </table>
    </div>
    <script src="js/lector.js"></script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/pie.php';
