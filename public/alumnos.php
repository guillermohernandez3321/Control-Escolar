<?php
// =====================================================
// AsisNota: alumnos — SOLO director
// Registrar alumnos con su código de carnet, filtrar por grado y activar/desactivar.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';
solo_director();

$consulta = $conexion->prepare('SELECT id, nombre, seccion FROM grados WHERE escuela_id = ? ORDER BY nombre, seccion');
$consulta->execute([$_SESSION['escuela_id']]);
$grados = $consulta->fetchAll();
$ids_grados = array_map('strval', array_column($grados, 'id'));

// Filtro por grado (?grado=ID en la dirección)
$filtro = (string) ($_GET['grado'] ?? '');
if (!in_array($filtro, $ids_grados, true)) { $filtro = ''; }
$volver = 'alumnos.php' . ($filtro !== '' ? '?grado=' . urlencode($filtro) : '');

// Buscar un alumno SOLO si es de esta escuela
function buscar_alumno(PDO $conexion, $id): ?array
{
    $c = $conexion->prepare(
        'SELECT a.* FROM alumnos a JOIN grados g ON g.id = a.grado_id
         WHERE a.id = ? AND g.escuela_id = ?'
    );
    $c->execute([$id, $_SESSION['escuela_id']]);
    return $c->fetch() ?: null;
}

$errores  = [];
$editando = isset($_GET['editar']) ? buscar_alumno($conexion, $_GET['editar']) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';

    // A) Activar / desactivar (solo alumnos de SU escuela)
    if ($accion === 'cambiar_estado') {
        $cambiar = $conexion->prepare(
            'UPDATE alumnos a JOIN grados g ON g.id = a.grado_id
             SET a.activo = 1 - a.activo
             WHERE a.id = ? AND g.escuela_id = ?'
        );
        $cambiar->execute([$_POST['id'] ?? 0, $_SESSION['escuela_id']]);
        guardar_mensaje('exito', 'Estado del alumno actualizado.');
        redirigir($volver);
    }

    // B) Eliminar (solo si no tiene asistencia ni notas; si tiene, se usa "Retirar")
    if ($accion === 'eliminar') {
        $alumno = buscar_alumno($conexion, $_POST['id'] ?? 0);
        if ($alumno) {
            try {
                $conexion->prepare('DELETE FROM alumnos WHERE id = ?')->execute([$alumno['id']]);
                guardar_mensaje('exito', 'Alumno eliminado.');
            } catch (PDOException $ex) {
                if (!esta_en_uso($ex)) { throw $ex; }
                guardar_mensaje('error', 'No se puede eliminar: el alumno ya tiene asistencia o notas. Usa "Retirar".');
            }
        }
        redirigir($volver);
    }

    // C) Agregar o editar alumno
    if ($accion === 'agregar' || $accion === 'editar') {
        if ($accion === 'editar') {
            $editando = buscar_alumno($conexion, $_POST['id'] ?? 0);
            if (!$editando) { redirigir('alumnos.php'); }
        }
        $grado_id = (string) ($_POST['grado_id'] ?? '');
        $carnet   = trim($_POST['codigo_carnet'] ?? '');
        $nombre   = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');

        if (!in_array($grado_id, $ids_grados, true)) { $errores[] = 'Elige un grado.'; }
        if ($carnet === '' || mb_strlen($carnet) > 30) { $errores[] = 'El código de carnet es obligatorio (máximo 30 caracteres).'; }
        if ($nombre === '' || $apellido === '') { $errores[] = 'Nombre y apellido son obligatorios.'; }
        if (mb_strlen($nombre) > 100 || mb_strlen($apellido) > 100) { $errores[] = 'Nombre o apellido demasiado largos.'; }

        if (count($errores) === 0) {
            try {
                if ($accion === 'agregar') {
                    $guardar = $conexion->prepare(
                        'INSERT INTO alumnos (grado_id, codigo_carnet, nombre, apellido) VALUES (?, ?, ?, ?)'
                    );
                    $guardar->execute([$grado_id, $carnet, $nombre, $apellido]);
                    guardar_mensaje('exito', "Alumno(a) $nombre $apellido registrado(a).");
                } else {
                    $guardar = $conexion->prepare(
                        'UPDATE alumnos SET grado_id = ?, codigo_carnet = ?, nombre = ?, apellido = ? WHERE id = ?'
                    );
                    $guardar->execute([$grado_id, $carnet, $nombre, $apellido, $editando['id']]);
                    guardar_mensaje('exito', "Datos de $nombre $apellido actualizados.");
                }
                redirigir('alumnos.php?grado=' . urlencode($grado_id));
            } catch (PDOException $ex) {
                if (!es_duplicado($ex)) { throw $ex; }
                $errores[] = "El carnet \"$carnet\" ya pertenece a otro alumno.";
            }
        }
    }
}

// Lista de alumnos (todos o de un grado)
$sql = 'SELECT a.id, a.codigo_carnet, a.nombre, a.apellido, a.activo, g.nombre AS grado, g.seccion
        FROM alumnos a JOIN grados g ON g.id = a.grado_id
        WHERE g.escuela_id = ?';
$datos = [$_SESSION['escuela_id']];
if ($filtro !== '') {
    $sql .= ' AND g.id = ?';
    $datos[] = $filtro;
}
$sql .= ' ORDER BY a.activo DESC, g.nombre, g.seccion, a.apellido, a.nombre';
$consulta = $conexion->prepare($sql);
$consulta->execute($datos);
$alumnos = $consulta->fetchAll();

$titulo = 'Alumnos';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Alumnos</h1>
<p><a href="alumnos_carga.php">📄 Carga masiva desde Excel (muchos alumnos a la vez)</a></p>

<?php if (count($errores) > 0): ?>
    <div class="error"><ul><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="get" class="filtro">
    <label>Ver grado:
        <select name="grado" onchange="this.form.submit()">
            <option value="">Todos</option>
            <?php foreach ($grados as $g): ?>
                <option value="<?= e($g['id']) ?>"<?= $filtro === (string) $g['id'] ? ' selected' : '' ?>><?= e($g['nombre'] . ' ' . $g['seccion']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <noscript><button type="submit">Ver</button></noscript>
</form>

<div class="tabla-scroll">
<table class="tabla">
    <tr><th>Carnet</th><th>Nombre</th><th>Grado</th><th>Estado</th><th>Acciones</th></tr>
    <?php foreach ($alumnos as $a): ?>
        <tr class="<?= $a['activo'] ? '' : 'inactivo' ?><?= $editando && $editando['id'] == $a['id'] ? ' editando' : '' ?>">
            <td><?= e($a['codigo_carnet']) ?></td>
            <td><?= e($a['apellido'] . ', ' . $a['nombre']) ?></td>
            <td><?= e($a['grado'] . ' ' . $a['seccion']) ?></td>
            <td><?= $a['activo'] ? 'Activo' : 'Retirado' ?></td>
            <td class="acciones">
                <a href="alumnos.php?editar=<?= e($a['id']) ?><?= $filtro !== '' ? '&amp;grado=' . e($filtro) : '' ?>">Editar</a>
                <form method="post" action="<?= e($volver) ?>" class="en-linea">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="cambiar_estado">
                    <input type="hidden" name="id" value="<?= e($a['id']) ?>">
                    <button type="submit"><?= $a['activo'] ? 'Retirar' : 'Reactivar' ?></button>
                </form>
                <?= boton_eliminar((int) $a['id'], '¿Eliminar a ' . $a['nombre'] . ' ' . $a['apellido'] . '?', $volver) ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($alumnos) === 0): ?>
        <tr><td colspan="5">No hay alumnos.</td></tr>
    <?php endif; ?>
</table>
</div>
<p><?= count($alumnos) ?> alumno(s).</p>

<?php $form = $_POST ?: ($editando ?? ['grado_id' => $filtro]); ?>
<h2><?= $editando ? 'Editar alumno' : 'Registrar alumno' ?></h2>
<?php if (count($grados) === 0): ?>
    <p class="aviso">Primero crea al menos un <a href="grados.php">grado</a>.</p>
<?php else: ?>
<form method="post" action="<?= e($volver) ?>" class="formulario">
    <?= csrf_campo() ?>
    <?php if ($editando): ?>
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="id" value="<?= e($editando['id']) ?>">
    <?php else: ?>
        <input type="hidden" name="accion" value="agregar">
    <?php endif; ?>
    <label>Grado
        <select name="grado_id" required>
            <option value="">— Elige —</option>
            <?php foreach ($grados as $g): ?>
                <option value="<?= e($g['id']) ?>"<?= (string) ($form['grado_id'] ?? '') === (string) $g['id'] ? ' selected' : '' ?>><?= e($g['nombre'] . ' ' . $g['seccion']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php if ($editando): ?>
        <p class="nota-chica">Si lo cambias de grado, sus notas anteriores se quedan en las clases del grado anterior.</p>
    <?php endif; ?>
    <label>Código de carnet (puedes escanearlo con el lector)
        <input type="text" name="codigo_carnet" maxlength="30" required value="<?= e($form['codigo_carnet'] ?? '') ?>">
    </label>
    <label>Nombre
        <input type="text" name="nombre" maxlength="100" required value="<?= e($form['nombre'] ?? '') ?>">
    </label>
    <label>Apellido
        <input type="text" name="apellido" maxlength="100" required value="<?= e($form['apellido'] ?? '') ?>">
    </label>
    <button type="submit"><?= $editando ? 'Guardar cambios' : 'Registrar alumno' ?></button>
    <?php if ($editando): ?><a href="<?= e($volver) ?>" class="cancelar">Cancelar</a><?php endif; ?>
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/pie.php';
