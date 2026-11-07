<?php
// =====================================================
// AsisNota: página principal (solo para usuarios que iniciaron sesión)
// =====================================================

// 1. Protección: solo entra quien inició sesión
require_once __DIR__ . '/../includes/seguridad.php';

// 2. Parte de arriba (título de la pestaña, CSS y barra azul)
$titulo = 'Inicio';
require_once __DIR__ . '/../includes/encabezado.php';
?>

<h1>Bienvenido(a), <?= htmlspecialchars($_SESSION['nombre']) ?></h1>
<p>Tu rol es: <strong><?= htmlspecialchars($_SESSION['rol']) ?></strong></p>

<?php
// 3. Parte de abajo (cierra la página)
require_once __DIR__ . '/../includes/pie.php';