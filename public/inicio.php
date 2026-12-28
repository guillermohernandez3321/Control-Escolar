<?php
// =====================================================
// AsisNota: página principal
// El director ve su panel; el maestro ve sus clases.
// =====================================================

// 1. Protección (también trae sesión, funciones y conexión)
require_once __DIR__ . '/../includes/seguridad.php';

// 2. Las clases que puede usar (maestro: las suyas; director: todas)
$clases = clases_permitidas($conexion);

// 3. Números rápidos de la escuela para el director
$resumen = [];
if (es_director()) {
    $consulta = $conexion->prepare(
        'SELECT
            (SELECT COUNT(*) FROM usuarios WHERE escuela_id = ? AND rol = "maestro" AND activo = 1) AS maestros,
            (SELECT COUNT(*) FROM grados WHERE escuela_id = ?) AS grados,
            (SELECT COUNT(*) FROM alumnos a JOIN grados g ON g.id = a.grado_id
              WHERE g.escuela_id = ? AND a.activo = 1) AS alumnos,
            (SELECT COUNT(*) FROM asistencia_entrada ae JOIN alumnos a ON a.id = ae.alumno_id
              JOIN grados g ON g.id = a.grado_id
              WHERE g.escuela_id = ? AND ae.fecha = CURDATE()) AS entradas_hoy'
    );
    $id = $_SESSION['escuela_id'];
    $consulta->execute([$id, $id, $id, $id]);
    $resumen = $consulta->fetch();
}

// 4. Parte de arriba
$titulo = 'Inicio';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Bienvenido(a), <?= e($_SESSION['nombre']) ?></h1>

<?php if (es_director()): ?>

    <h2>Panel del director</h2>
    <div class="tarjetas">
        <div class="tarjeta"><span><?= e($resumen['maestros']) ?></span>maestros activos</div>
        <div class="tarjeta"><span><?= e($resumen['grados']) ?></span>grados</div>
        <div class="tarjeta"><span><?= e($resumen['alumnos']) ?></span>alumnos activos</div>
        <div class="tarjeta"><span><?= e($resumen['entradas_hoy']) ?></span>entradas hoy</div>
    </div>

    <h2>Administrar la escuela</h2>
    <ul>
        <li><a href="escuela.php">Configuración de la escuela</a></li>
        <li><a href="periodos.php">Períodos</a></li>
        <li><a href="maestros.php">Maestros</a></li>
        <li><a href="grados.php">Grados</a></li>
        <li><a href="clases.php">Clases</a></li>
        <li><a href="alumnos.php">Alumnos</a></li>
    </ul> 

<?php else: ?>

    <h2>Mis clases</h2>
    <?php if (count($clases) === 0): ?>
        <p>Todavía no tienes clases asignadas. Pídele al director que te asigne una.</p>
    <?php else: ?>
        <div class="tabla-scroll">
            <table class="tabla">
                <tr><th>Clase</th><th>Grado</th><th>Acciones</th></tr>
                <?php foreach ($clases as $c): ?>
                    <tr>
                        <td><?= e($c['clase']) ?></td>
                        <td><?= e($c['grado'] . ' ' . $c['seccion']) ?></td>
                        <td>
                            <a href="asistencia_clase.php?clase=<?= e($c['id']) ?>">Asistencia</a> ·
                            <a href="notas.php?clase=<?= e($c['id']) ?>">Notas</a> ·
                            <a href="nota_final.php?clase=<?= e($c['id']) ?>">Nota final</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>

<?php endif; ?>

<?php
// 5. Parte de abajo
require_once __DIR__ . '/../includes/pie.php';
