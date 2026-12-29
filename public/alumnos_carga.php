<?php
// =====================================================
// AsisNota: carga masiva de alumnos — SOLO director
// Se sube un archivo CSV (Excel → Guardar como → CSV) con muchos alumnos.
// Paso 1: subir el archivo y ver una VISTA PREVIA con los errores de cada fila.
// Paso 2: confirmar, y se guardan solo las filas correctas.
// Columnas: carnet ; nombre ; apellido ; grado ; seccion
// =====================================================

require_once __DIR__ . '/../includes/seguridad.php';
solo_director();

const MAX_FILAS = 2000;            // máximo de alumnos por archivo
const MAX_BYTES = 1024 * 1024;     // máximo 1 MB

// Clave para comparar textos SIN importar mayúsculas, tildes ni espacios de más,
// igual que lo hace MySQL (por eso "Primero Basico" y "primero básico" son el mismo grado).
function clave(string $texto): string
{
    $texto = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $texto)));
    return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
}

// Buscar el id de un grado de esta escuela. MySQL compara sin importar mayúsculas ni tildes.
function buscar_grado_id(PDO $conexion, string $nombre, string $seccion): ?int
{
    $c = $conexion->prepare('SELECT id FROM grados WHERE escuela_id = ? AND nombre = ? AND seccion = ? LIMIT 1');
    $c->execute([$_SESSION['escuela_id'], $nombre, $seccion]);
    $id = $c->fetchColumn();
    return $id === false ? null : (int) $id;
}

// ¿Ya existe ese carnet en el sistema? (MySQL compara sin importar mayúsculas)
function carnet_existe(PDO $conexion, string $carnet): bool
{
    $c = $conexion->prepare('SELECT 1 FROM alumnos WHERE codigo_carnet = ? LIMIT 1');
    $c->execute([$carnet]);
    return $c->fetchColumn() !== false;
}

// Leer el archivo CSV y devolver sus filas (cada fila es una lista de textos)
function leer_csv(string $ruta): array
{
    $texto = file_get_contents($ruta);

    // Quitar el BOM (marca invisible que Excel pone al inicio de algunos archivos)
    $texto = preg_replace('/^\xEF\xBB\xBF/', '', $texto);

    // Excel en español a veces guarda en "ANSI" (Windows-1252): convertirlo a UTF-8 para no perder las tildes
    if (!mb_check_encoding($texto, 'UTF-8')) {
        $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
    }

    // ¿Separado por punto y coma (Excel en español) o por coma?
    $primera = strtok($texto, "\n");
    $separador = substr_count($primera, ';') >= substr_count($primera, ',') ? ';' : ',';

    $filas = [];
    $archivo = fopen('php://memory', 'r+');
    fwrite($archivo, $texto);
    rewind($archivo);
    while (($fila = fgetcsv($archivo, 0, $separador, '"', '\\')) !== false) {
        if ($fila === [null]) { continue; }                     // línea vacía
        $filas[] = array_map(fn($x) => trim((string) $x), $fila);
    }
    fclose($archivo);
    return $filas;
}

$errores_archivo = [];
$vista = $_SESSION['carga_alumnos'] ?? null;    // la vista previa se guarda en la sesión entre paso 1 y paso 2

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';

    // ---------- PASO 1: subir y revisar ----------
    if ($accion === 'revisar') {
        $f = $_FILES['archivo'] ?? null;
        $crear_grados = isset($_POST['crear_grados']);

        if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $errores_archivo[] = 'No se recibió el archivo. Elige un archivo .csv.';
        } elseif ($f['size'] > MAX_BYTES) {
            $errores_archivo[] = 'El archivo es demasiado grande (máximo 1 MB).';
        } elseif (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'csv') {
            $errores_archivo[] = 'El archivo debe ser .csv. En Excel: Archivo → Guardar como → "CSV UTF-8 (delimitado por comas)".';
        } else {
            $filas = leer_csv($f['tmp_name']);

            // Si la primera fila son los títulos (carnet, nombre…), saltarla
            if (isset($filas[0][0]) && mb_strtolower($filas[0][0]) === 'carnet') {
                array_shift($filas);
            }

            if (count($filas) === 0) {
                $errores_archivo[] = 'El archivo no tiene alumnos.';
            } elseif (count($filas) > MAX_FILAS) {
                $errores_archivo[] = 'El archivo tiene ' . count($filas) . ' filas. El máximo es ' . MAX_FILAS . '.';
            } else {
                $vistos = [];          // carnets ya leídos en este archivo (para encontrar repetidos)
                $grados = [];          // grados ya buscados: clave → id (o null si no existe)
                $resultado = [];

                foreach ($filas as $i => $fila) {
                    [$carnet, $nombre, $apellido, $grado, $seccion] = array_pad($fila, 5, '');
                    $seccion = mb_strtoupper($seccion === '' ? 'A' : $seccion);
                    $clave_grado = clave($grado) . '|' . clave($seccion);
                    $problemas = [];

                    if ($grado !== '' && !array_key_exists($clave_grado, $grados)) {
                        $grados[$clave_grado] = buscar_grado_id($conexion, $grado, $seccion);
                    }

                    if ($carnet === '' || mb_strlen($carnet) > 30) { $problemas[] = 'carnet vacío o muy largo'; }
                    elseif (isset($vistos[clave($carnet)]))        { $problemas[] = 'carnet repetido en el archivo (fila ' . $vistos[clave($carnet)] . ')'; }
                    elseif (carnet_existe($conexion, $carnet))     { $problemas[] = 'el carnet ya existe en el sistema'; }
                    if ($nombre === '' || mb_strlen($nombre) > 100)     { $problemas[] = 'falta el nombre'; }
                    if ($apellido === '' || mb_strlen($apellido) > 100) { $problemas[] = 'falta el apellido'; }
                    if ($grado === '' || mb_strlen($grado) > 50 || mb_strlen($seccion) > 5) {
                        $problemas[] = 'falta el grado';
                    } elseif ($grados[$clave_grado] === null && !$crear_grados) {
                        $problemas[] = "no existe el grado \"$grado $seccion\"";
                    }

                    if ($carnet !== '' && !isset($vistos[clave($carnet)])) { $vistos[clave($carnet)] = $i + 1; }
                    $resultado[] = [
                        'fila' => $i + 1, 'carnet' => $carnet, 'nombre' => $nombre, 'apellido' => $apellido,
                        'grado' => $grado, 'seccion' => $seccion, 'problemas' => $problemas,
                        'grado_nuevo' => $grado !== '' && $grados[$clave_grado] === null,
                    ];
                }

                $_SESSION['carga_alumnos'] = ['filas' => $resultado, 'crear_grados' => $crear_grados, 'archivo' => $f['name']];
                redirigir('alumnos_carga.php');
            }
        }
    }

    // ---------- PASO 2: confirmar y guardar ----------
    if ($accion === 'importar' && $vista) {
        $grados = [];              // clave → id, para no buscar el mismo grado muchas veces
        $nuevos_grados = 0;
        $guardados = 0;
        $fallidos = [];            // filas que MySQL rechazó al guardar

        $crear = $conexion->prepare('INSERT INTO grados (escuela_id, nombre, seccion) VALUES (?, ?, ?)');
        $insertar = $conexion->prepare('INSERT INTO alumnos (grado_id, codigo_carnet, nombre, apellido) VALUES (?, ?, ?, ?)');

        $conexion->beginTransaction();
        foreach ($vista['filas'] as $f) {
            if (count($f['problemas']) > 0) { continue; }          // las filas con errores se saltan

            // Buscar el grado (sin importar tildes ni mayúsculas) o crearlo si se pidió
            $clave_grado = clave($f['grado']) . '|' . clave($f['seccion']);
            if (!array_key_exists($clave_grado, $grados)) {
                $grados[$clave_grado] = buscar_grado_id($conexion, $f['grado'], $f['seccion']);
                if ($grados[$clave_grado] === null && $vista['crear_grados']) {
                    $crear->execute([$_SESSION['escuela_id'], $f['grado'], $f['seccion']]);
                    $grados[$clave_grado] = (int) $conexion->lastInsertId();
                    $nuevos_grados++;
                }
            }
            if ($grados[$clave_grado] === null) {
                $fallidos[] = "fila {$f['fila']} ({$f['carnet']}): no existe el grado";
                continue;
            }

            // Guardar al alumno. Si MySQL dice que el carnet ya existe, se anota y se sigue con los demás.
            try {
                $insertar->execute([$grados[$clave_grado], $f['carnet'], $f['nombre'], $f['apellido']]);
                $guardados++;
            } catch (PDOException $ex) {
                if (!es_duplicado($ex)) { $conexion->rollBack(); throw $ex; }
                $fallidos[] = "fila {$f['fila']} ({$f['carnet']}): el carnet ya existe";
            }
        }
        $conexion->commit();

        unset($_SESSION['carga_alumnos']);
        guardar_mensaje('exito', "Listo: $guardados alumno(s) registrado(s)" . ($nuevos_grados ? " y $nuevos_grados grado(s) nuevo(s)." : '.'));
        if (count($fallidos) > 0) {
            $lista = implode('; ', array_slice($fallidos, 0, 10)) . (count($fallidos) > 10 ? '; …' : '');
            guardar_mensaje('aviso', count($fallidos) . " fila(s) no se guardaron: $lista");
        }
        redirigir('alumnos.php');
    }

    // Cancelar la vista previa
    if ($accion === 'cancelar') {
        unset($_SESSION['carga_alumnos']);
        redirigir('alumnos_carga.php');
    }
}

$validas = $vista ? count(array_filter($vista['filas'], fn($f) => count($f['problemas']) === 0)) : 0;

$titulo = 'Carga masiva de alumnos';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Carga masiva de alumnos</h1>
<p><a href="alumnos.php">← Volver a Alumnos</a></p>

<?php if (!$vista): ?>

    <h2>1. Prepara el archivo en Excel</h2>
    <p>Usa estas <strong>5 columnas</strong>, en este orden. La primera fila pueden ser los títulos:</p>
    <div class="tabla-scroll">
    <table class="tabla">
        <tr><th>carnet</th><th>nombre</th><th>apellido</th><th>grado</th><th>seccion</th></tr>
        <tr><td>000201</td><td>Ana Lucía</td><td>Morales</td><td>Primero Básico</td><td>A</td></tr>
        <tr><td>000202</td><td>José</td><td>Pérez</td><td>Primero Básico</td><td>B</td></tr>
    </table>
    </div>
    <p><a href="plantilla_alumnos.csv" download>⬇ Descargar plantilla de ejemplo</a></p>
    <p class="nota-chica">En Excel: <strong>Archivo → Guardar como → "CSV UTF-8 (delimitado por comas)"</strong>.
       Si el carnet empieza con ceros (000201), dale formato de <strong>Texto</strong> a esa columna para que Excel no los borre.
       El grado se escribe igual que en la página Grados. Si la sección está vacía, se usa A.</p>

    <h2>2. Sube el archivo</h2>
    <?php if (count($errores_archivo) > 0): ?>
        <div class="error"><ul><?php foreach ($errores_archivo as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="formulario">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="revisar">
        <label>Archivo .csv
            <input type="file" name="archivo" accept=".csv" required>
        </label>
        <label class="casilla">
            <input type="checkbox" name="crear_grados" value="1">
            Crear los grados que todavía no existan
        </label>
        <button type="submit">Revisar archivo</button>
    </form>

<?php else: ?>

    <h2>Vista previa: <?= e($vista['archivo']) ?></h2>
    <p><strong><?= $validas ?></strong> fila(s) correcta(s) y
       <strong><?= count($vista['filas']) - $validas ?></strong> con errores (esas <strong>no</strong> se guardarán).
       Todavía <strong>no se ha guardado nada</strong>.</p>

    <div class="tabla-scroll">
    <table class="tabla">
        <tr><th>Fila</th><th>Carnet</th><th>Nombre</th><th>Apellido</th><th>Grado</th><th>Estado</th></tr>
        <?php foreach ($vista['filas'] as $f): ?>
            <tr>
                <td><?= e($f['fila']) ?></td>
                <td><?= e($f['carnet']) ?></td>
                <td><?= e($f['nombre']) ?></td>
                <td><?= e($f['apellido']) ?></td>
                <td><?= e($f['grado'] . ' ' . $f['seccion']) ?><?= $f['grado_nuevo'] && count($f['problemas']) === 0 ? ' <small class="nota-chica">(nuevo)</small>' : '' ?></td>
                <td>
                    <?php if (count($f['problemas']) === 0): ?>
                        <span class="gana">Correcta</span>
                    <?php else: ?>
                        <span class="texto-error"><?= e(implode('; ', $f['problemas'])) ?></span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>

    <div class="filtro">
        <?php if ($validas > 0): ?>
            <form method="post" class="en-linea">
                <?= csrf_campo() ?>
                <input type="hidden" name="accion" value="importar">
                <button type="submit">Guardar <?= $validas ?> alumno(s)</button>
            </form>
        <?php endif; ?>
        <form method="post" class="en-linea">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="cancelar">
            <button type="submit" class="boton-peligro">Cancelar</button>
        </form>
    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/pie.php';
