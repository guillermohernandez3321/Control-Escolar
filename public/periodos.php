<?php
// =====================================================
// AsisNota: períodos (bimestres, trimestres…) — SOLO director
// Agregar, editar y eliminar períodos.
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';
solo_director();

$escuela = datos_escuela($conexion);

function buscar_periodo(PDO $conexion, $id): ?array
{
    $c = $conexion->prepare('SELECT * FROM periodos WHERE id = ? AND escuela_id = ?');
    $c->execute([$id, $_SESSION['escuela_id']]);
    return $c->fetch() ?: null;
}

$errores  = [];
$editando = isset($_GET['editar']) ? buscar_periodo($conexion, $_GET['editar']) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';

    // C) Cerrar o reabrir un período (cerrado = ya no se pueden cambiar sus notas)
    if ($accion === 'cambiar_cierre') {
        $periodo = buscar_periodo($conexion, $_POST['id'] ?? 0);
        if ($periodo) {
            $nuevo = (int) $periodo['cerrado'] === 1 ? 0 : 1;
            $conexion->prepare('UPDATE periodos SET cerrado = ? WHERE id = ?')->execute([$nuevo, $periodo['id']]);
            guardar_mensaje('exito', $nuevo
                ? "\"{$periodo['nombre']} {$periodo['anio']}\" cerrado: ya nadie puede cambiar sus notas."
                : "\"{$periodo['nombre']} {$periodo['anio']}\" reabierto: se pueden cambiar sus notas otra vez.");
        }
        redirigir('periodos.php');
    }

    // A) Eliminar (solo si todavía no tiene notas)
    if ($accion === 'eliminar') {
        try {
            $borrar = $conexion->prepare('DELETE FROM periodos WHERE id = ? AND escuela_id = ?');
            $borrar->execute([$_POST['id'] ?? 0, $_SESSION['escuela_id']]);
            guardar_mensaje('exito', 'Período eliminado.');
        } catch (PDOException $ex) {
            if (!esta_en_uso($ex)) { throw $ex; }
            guardar_mensaje('error', 'No se puede eliminar: el período ya tiene notas.');
        }
        redirigir('periodos.php');
    }

    // B) Agregar o editar
    if ($accion === 'agregar' || $accion === 'editar') {
        $anio   = entero($_POST['anio'] ?? '', 2000, 2100);
        $numero = entero($_POST['numero'] ?? '', 1, (int) $escuela['cantidad_periodos']);
        $nombre = trim($_POST['nombre'] ?? '');
        $inicio = $_POST['fecha_inicio'] ?? '';
        $fin    = $_POST['fecha_fin'] ?? '';

        if ($anio === null)   { $errores[] = 'El año debe estar entre 2000 y 2100.'; }
        if ($numero === null) { $errores[] = 'El número debe estar entre 1 y ' . $escuela['cantidad_periodos'] . ' (la cantidad de períodos de tu escuela).'; }
        if ($nombre === '' || mb_strlen($nombre) > 50) { $errores[] = 'El nombre es obligatorio (máximo 50 letras).'; }
        if (!fecha_valida($inicio) || !fecha_valida($fin)) {
            $errores[] = 'Las fechas no son válidas.';
        } elseif ($fin < $inicio) {
            $errores[] = 'La fecha de fin no puede ser antes que la de inicio.';
        }

        if ($accion === 'editar') {
            $editando = buscar_periodo($conexion, $_POST['id'] ?? 0);
            if (!$editando) { redirigir('periodos.php'); }
        }

        if (count($errores) === 0) {
            try {
                if ($accion === 'agregar') {
                    $guardar = $conexion->prepare(
                        'INSERT INTO periodos (escuela_id, anio, numero, nombre, fecha_inicio, fecha_fin)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $guardar->execute([$_SESSION['escuela_id'], $anio, $numero, $nombre, $inicio, $fin]);
                    guardar_mensaje('exito', "Período \"$nombre\" agregado.");
                } else {
                    $guardar = $conexion->prepare(
                        'UPDATE periodos SET anio = ?, numero = ?, nombre = ?, fecha_inicio = ?, fecha_fin = ?
                         WHERE id = ? AND escuela_id = ?'
                    );
                    $guardar->execute([$anio, $numero, $nombre, $inicio, $fin, $editando['id'], $_SESSION['escuela_id']]);
                    guardar_mensaje('exito', "Período \"$nombre\" actualizado.");
                }
                redirigir('periodos.php');
            } catch (PDOException $ex) {
                if (!es_duplicado($ex)) { throw $ex; }
                $errores[] = "Ya existe el período número $numero del año $anio.";
            }
        }
    }
}

$consulta = $conexion->prepare('SELECT * FROM periodos WHERE escuela_id = ? ORDER BY anio DESC, numero');
$consulta->execute([$_SESSION['escuela_id']]);
$periodos = $consulta->fetchAll();

$form = $_POST ?: ($editando ?? ['anio' => date('Y')]);

$titulo = 'Períodos';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Períodos</h1>
<p>Tu escuela usa <strong><?= e($escuela['cantidad_periodos']) ?></strong> períodos por año
   (se cambia en <a href="escuela.php">Configuración</a>).</p>
<p class="nota-chica">Cuando un período termine y las notas estén revisadas, <strong>ciérralo</strong>: así nadie puede cambiarlas después.
   Si hay que corregir algo, lo puedes <strong>reabrir</strong>.</p>

<?php if (count($errores) > 0): ?>
    <div class="error"><ul><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="tabla-scroll">
<table class="tabla">
    <tr><th>Año</th><th>N.º</th><th>Nombre</th><th>Inicio</th><th>Fin</th><th>Notas</th><th>Acciones</th></tr>
    <?php foreach ($periodos as $p): ?>
        <tr<?= $editando && $editando['id'] == $p['id'] ? ' class="editando"' : '' ?>>
            <td><?= e($p['anio']) ?></td>
            <td><?= e($p['numero']) ?></td>
            <td><?= e($p['nombre']) ?></td>
            <td><?= e($p['fecha_inicio']) ?></td>
            <td><?= e($p['fecha_fin']) ?></td>
            <td><?= $p['cerrado'] ? '<span class="pierde">🔒 Cerrado</span>' : '<span class="gana">Abierto</span>' ?></td>
            <td class="acciones">
                <a href="periodos.php?editar=<?= e($p['id']) ?>">Editar</a>
                <form method="post" class="en-linea"
                      onsubmit="return confirm('<?= $p['cerrado'] ? '¿Reabrir este período? Los maestros podrán cambiar sus notas.' : '¿Cerrar este período? Nadie podrá cambiar sus notas hasta que lo reabras.' ?>')">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="cambiar_cierre">
                    <input type="hidden" name="id" value="<?= e($p['id']) ?>">
                    <button type="submit"><?= $p['cerrado'] ? 'Reabrir' : 'Cerrar' ?></button>
                </form>
                <?= boton_eliminar((int) $p['id'], '¿Eliminar ' . $p['nombre'] . ' ' . $p['anio'] . '?') ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($periodos) === 0): ?>
        <tr><td colspan="7">Todavía no hay períodos.</td></tr>
    <?php endif; ?>
</table>
</div>

<h2><?= $editando ? 'Editar período' : 'Agregar período' ?></h2>
<form method="post" action="periodos.php" class="formulario">
    <?= csrf_campo() ?>
    <?php if ($editando): ?>
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="id" value="<?= e($editando['id']) ?>">
    <?php else: ?>
        <input type="hidden" name="accion" value="agregar">
    <?php endif; ?>
    <label>Año
        <input type="number" name="anio" min="2000" max="2100" required value="<?= e($form['anio'] ?? '') ?>">
    </label>
    <label>Número (1 a <?= e($escuela['cantidad_periodos']) ?>)
        <input type="number" name="numero" min="1" max="<?= e($escuela['cantidad_periodos']) ?>" required value="<?= e($form['numero'] ?? '') ?>">
    </label>
    <label>Nombre (ej. Primer bimestre)
        <input type="text" name="nombre" maxlength="50" required value="<?= e($form['nombre'] ?? '') ?>">
    </label>
    <label>Fecha de inicio
        <input type="date" name="fecha_inicio" required value="<?= e($form['fecha_inicio'] ?? '') ?>">
    </label>
    <label>Fecha de fin
        <input type="date" name="fecha_fin" required value="<?= e($form['fecha_fin'] ?? '') ?>">
    </label>
    <button type="submit"><?= $editando ? 'Guardar cambios' : 'Agregar período' ?></button>
    <?php if ($editando): ?><a href="periodos.php" class="cancelar">Cancelar</a><?php endif; ?>
</form>

<?php require_once __DIR__ . '/../includes/pie.php';
