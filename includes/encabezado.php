<?php
// =====================================================
// AsisNota: parte de arriba de las páginas internas
// Antes de incluirlo, la página debe definir $titulo.
// El menú cambia según el rol.
// =====================================================

$pagina_actual = basename($_SERVER['SCRIPT_NAME']);

// Menú: [archivo, texto]
$menu = [['inicio.php', 'Inicio']];
if (es_director()) {
    $menu[] = ['escuela.php', 'Escuela'];
    $menu[] = ['periodos.php', 'Períodos'];
    $menu[] = ['maestros.php', 'Maestros'];
    $menu[] = ['grados.php', 'Grados'];
    $menu[] = ['clases.php', 'Clases'];
    $menu[] = ['alumnos.php', 'Alumnos'];
    $menu[] = ['boleta.php', 'Boletas'];
}
$menu[] = ['asistencia_entrada.php', 'Entrada'];
$menu[] = ['asistencia_clase.php', 'Asistencia en clase'];
$menu[] = ['reporte_faltas.php', 'Faltas'];
$menu[] = ['notas.php', 'Notas'];
$menu[] = ['nota_final.php', 'Nota final'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AsisNota - <?= e($titulo ?? '') ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <strong>AsisNota</strong>
        <span class="usuario">
            <?= e($_SESSION['nombre']) ?> (<?= e($_SESSION['rol']) ?>) ·
            <a href="perfil.php">Mi perfil</a> ·
            <a href="salir.php">Cerrar sesión</a>
        </span>
    </header>

    <nav class="menu">
        <?php foreach ($menu as [$archivo, $texto]): ?>
            <a href="<?= e($archivo) ?>"<?= $archivo === $pagina_actual ? ' class="activo"' : '' ?>><?= e($texto) ?></a>
        <?php endforeach; ?>
    </nav>

    <main>
        <?php mostrar_mensajes(); ?>
