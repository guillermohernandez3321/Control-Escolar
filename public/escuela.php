<?php
// =====================================================
// AsisNota: configuración de la escuela (SOLO director)
// Muestra un formulario y guarda los cambios.
// =====================================================

// 1. Protección: solo director
require_once __DIR__ . '/../includes/seguridad.php';
solo_director();

$errores = [];

// 2. ¿El director presionó "Guardar cambios"?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    // 2a. Leer lo que escribió
    $nombre    = trim($_POST['nombre'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $telefono  = trim($_POST['telefono'] ?? '');
    $zona      = entero($_POST['puntos_zona'] ?? '', 0, 100);
    $examen    = entero($_POST['puntos_examen'] ?? '', 0, 100);
    $lab       = entero($_POST['max_puntos_lab'] ?? '', 0, 100);
    $minima    = entero($_POST['nota_minima'] ?? '', 1, 100);
    $periodos  = entero($_POST['cantidad_periodos'] ?? '', 1, 12);

    // 2b. Revisar cada dato
    if ($nombre === '' || mb_strlen($nombre) > 150) {
        $errores[] = 'El nombre de la escuela es obligatorio (máximo 150 letras).';
    }
    if (mb_strlen($direccion) > 200 || mb_strlen($telefono) > 20) {
        $errores[] = 'La dirección (máx. 200) o el teléfono (máx. 20) son demasiado largos.';
    }
    if ($zona === null)   { $errores[] = 'Los puntos de zona deben ser un número entre 0 y 100.'; }
    if ($examen === null) { $errores[] = 'Los puntos de examen deben ser un número entre 0 y 100.'; }
    if ($zona !== null && $examen !== null && $zona + $examen !== 100) {
        $errores[] = 'Zona + examen deben sumar exactamente 100 (ahora suman ' . ($zona + $examen) . ').';
    }
    if ($lab === null)      { $errores[] = 'El máximo de laboratorio debe ser un número entre 0 y 100.'; }
    if ($minima === null)   { $errores[] = 'La nota mínima debe ser un número entre 1 y 100.'; }
    if ($periodos === null) { $errores[] = 'La cantidad de períodos debe ser un número entre 1 y 12.'; }

    // 2c. Si no hay errores, guardar (solo SU escuela) y redirigir
    if (count($errores) === 0) {
        $guardar = $conexion->prepare(
            'UPDATE escuela
             SET nombre = ?, direccion = ?, telefono = ?,
                 puntos_zona = ?, puntos_examen = ?, max_puntos_lab = ?,
                 nota_minima = ?, cantidad_periodos = ?
             WHERE id = ?'
        );
        $guardar->execute([$nombre, $direccion, $telefono, $zona, $examen, $lab,
                           $minima, $periodos, $_SESSION['escuela_id']]);
        guardar_mensaje('exito', 'Cambios guardados correctamente.');
        redirigir('escuela.php');
    }
}

// 3. Datos actuales de la escuela (si hubo error, lo que escribió)
$escuela = datos_escuela($conexion);
if (count($errores) > 0) {
    $escuela = array_merge($escuela, $_POST);
}

// 4. Parte de arriba
$titulo = 'Configuración de la escuela';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Configuración de la escuela</h1>

<?php if (count($errores) > 0): ?>
    <div class="error">
        <strong>No se guardó. Revisa esto:</strong>
        <ul><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" class="formulario">
    <?= csrf_campo() ?>
    <label>Nombre de la escuela
        <input type="text" name="nombre" maxlength="150" required value="<?= e($escuela['nombre']) ?>">
    </label>
    <label>Dirección
        <input type="text" name="direccion" maxlength="200" value="<?= e($escuela['direccion'] ?? '') ?>">
    </label>
    <label>Teléfono
        <input type="text" name="telefono" maxlength="20" value="<?= e($escuela['telefono'] ?? '') ?>">
    </label>
    <label>Puntos de zona
        <input type="number" name="puntos_zona" min="0" max="100" required value="<?= e($escuela['puntos_zona']) ?>">
    </label>
    <label>Puntos de examen
        <input type="number" name="puntos_examen" min="0" max="100" required value="<?= e($escuela['puntos_examen']) ?>">
    </label>
    <label>Máximo de puntos de laboratorio
        <input type="number" name="max_puntos_lab" min="0" max="100" required value="<?= e($escuela['max_puntos_lab']) ?>">
    </label>
    <label>Nota mínima para ganar
        <input type="number" name="nota_minima" min="1" max="100" required value="<?= e($escuela['nota_minima']) ?>">
    </label>
    <label>Cantidad de períodos (bimestres, trimestres…)
        <input type="number" name="cantidad_periodos" min="1" max="12" required value="<?= e($escuela['cantidad_periodos']) ?>">
    </label>
    <button type="submit">Guardar cambios</button>
</form>

<?php require_once __DIR__ . '/../includes/pie.php';
