<?php
// =====================================================
// AsisNota: configuración de la escuela (SOLO director)
// Muestra un formulario y guarda los cambios.
// =====================================================

// 1. Protección: solo entra quien inició sesión y es director
require_once __DIR__ . '/../includes/seguridad.php';
solo_director();

// 2. Conexión a la base de datos
require_once __DIR__ . '/../config/conexion.php';

$errores = [];   // lista de problemas encontrados
$exito   = '';   // mensaje cuando se guarda bien

// 3. ¿El director presionó "Guardar cambios"?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 3a. Leer lo que escribió (trim quita espacios al inicio y al final)
    $nombre    = trim($_POST['nombre'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $telefono  = trim($_POST['telefono'] ?? '');

    // Los números: filter_var revisa que sea un número entero válido.
    // Si no lo es, devuelve false.
    $zona     = filter_var($_POST['puntos_zona'] ?? '', FILTER_VALIDATE_INT);
    $examen   = filter_var($_POST['puntos_examen'] ?? '', FILTER_VALIDATE_INT);
    $lab      = filter_var($_POST['max_puntos_lab'] ?? '', FILTER_VALIDATE_INT);
    $minima   = filter_var($_POST['nota_minima'] ?? '', FILTER_VALIDATE_INT);
    $periodos = filter_var($_POST['cantidad_periodos'] ?? '', FILTER_VALIDATE_INT);

    // 3b. Revisar cada dato
    if ($nombre === '') {
        $errores[] = 'El nombre de la escuela es obligatorio.';
    }
    if ($zona === false || $zona < 0 || $zona > 100) {
        $errores[] = 'Los puntos de zona deben ser un número entre 0 y 100.';
    }
    if ($examen === false || $examen < 0 || $examen > 100) {
        $errores[] = 'Los puntos de examen deben ser un número entre 0 y 100.';
    }
    if ($zona !== false && $examen !== false && $zona + $examen !== 100) {
        $errores[] = 'Zona + examen deben sumar exactamente 100 (ahora suman ' . ($zona + $examen) . ').';
    }
    if ($lab === false || $lab < 0 || $lab > 100) {
        $errores[] = 'El máximo de laboratorio debe ser un número entre 0 y 100.';
    }
    if ($minima === false || $minima < 1 || $minima > 100) {
        $errores[] = 'La nota mínima debe ser un número entre 1 y 100.';
    }
    if ($periodos === false || $periodos < 1 || $periodos > 12) {
        $errores[] = 'La cantidad de períodos debe ser un número entre 1 y 12.';
    }

    // 3c. Si no hay errores, guardar con UPDATE (solo SU escuela)
    if (count($errores) === 0) {
        $guardar = $conexion->prepare(
            'UPDATE escuela
             SET nombre = ?, direccion = ?, telefono = ?,
                 puntos_zona = ?, puntos_examen = ?, max_puntos_lab = ?,
                 nota_minima = ?, cantidad_periodos = ?
             WHERE id = ?'
        );
        $guardar->execute([
            $nombre, $direccion, $telefono,
            $zona, $examen, $lab,
            $minima, $periodos,
            $_SESSION['escuela_id'],
        ]);
        $exito = 'Cambios guardados correctamente.';
    }
}

// 4. Buscar los datos de SU escuela (ya actualizados, si se guardó)
$consulta = $conexion->prepare('SELECT * FROM escuela WHERE id = ?');
$consulta->execute([$_SESSION['escuela_id']]);
$escuela = $consulta->fetch();

// 5. Si hubo errores, volver a mostrar lo que escribió (para no perderlo)
if (count($errores) > 0) {
    $escuela = array_merge($escuela, $_POST);
}

// 6. Parte de arriba
$titulo = 'Configuración de la escuela';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Configuración de la escuela</h1>

<?php if ($exito !== ''): ?>
    <p class="exito"><?= htmlspecialchars($exito) ?></p>
<?php endif; ?>

<?php if (count($errores) > 0): ?>
    <div class="error">
        <strong>No se guardó. Revisa esto:</strong>
        <ul>
            <?php foreach ($errores as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" class="formulario">
    <label>Nombre de la escuela
        <input type="text" name="nombre" maxlength="150" required
               value="<?= htmlspecialchars($escuela['nombre']) ?>">
    </label>

    <label>Dirección
        <input type="text" name="direccion" maxlength="200"
               value="<?= htmlspecialchars($escuela['direccion'] ?? '') ?>">
    </label>

    <label>Teléfono
        <input type="text" name="telefono" maxlength="20"
               value="<?= htmlspecialchars($escuela['telefono'] ?? '') ?>">
    </label>

    <label>Puntos de zona
        <input type="number" name="puntos_zona" min="0" max="100" required
               value="<?= htmlspecialchars((string) $escuela['puntos_zona']) ?>">
    </label>

    <label>Puntos de examen
        <input type="number" name="puntos_examen" min="0" max="100" required
               value="<?= htmlspecialchars((string) $escuela['puntos_examen']) ?>">
    </label>

    <label>Máximo de puntos de laboratorio
        <input type="number" name="max_puntos_lab" min="0" max="100" required
               value="<?= htmlspecialchars((string) $escuela['max_puntos_lab']) ?>">
    </label>

    <label>Nota mínima para ganar
        <input type="number" name="nota_minima" min="1" max="100" required
               value="<?= htmlspecialchars((string) $escuela['nota_minima']) ?>">
    </label>

    <label>Cantidad de períodos (bimestres, trimestres…)
        <input type="number" name="cantidad_periodos" min="1" max="12" required
               value="<?= htmlspecialchars((string) $escuela['cantidad_periodos']) ?>">
    </label>

    <button type="submit">Guardar cambios</button>
</form>

<p><a href="inicio.php">← Regresar al inicio</a></p>

<?php
// 7. Parte de abajo
require_once __DIR__ . '/../includes/pie.php';


