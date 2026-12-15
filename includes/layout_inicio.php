<?php
$tituloPagina = $tituloPagina ?? 'Panel';
$paginaActual = $paginaActual ?? basename($_SERVER['PHP_SELF']);
$correoAdmin = $_SESSION['admin_email'] ?? '';
$alertasLayout = 0;
if (isset($pdo)) {
    try {
        $alertasLayout = (int) $pdo->query('SELECT COUNT(*) FROM productos WHERE stockActual <= stockMinimo')->fetchColumn();
    } catch (PDOException $e) {
        $alertasLayout = 0;
    }
}
$gruposMenu = [
    'Inventario' => [
        ['dashboard.php', '⌂', 'MiDashboard'],
        ['productos.php', '▦', 'Productos'],
        ['categorias.php', '◫', 'Categorías'],
        ['proveedores.php', '♙', 'Proveedores'],
    ],
    'Movimientos' => [
        ['entradas.php', '↓', 'Entradas'],
        ['ventas.php', '↗', 'Ventas'],
    ],
    'Análisis' => [
        ['reportes.php', '▤', 'Reportes'],
        ['alertaStock.php', '!', 'Alertas de stock'],
    ],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($tituloPagina) ?> | 9ELEVEN</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-shell">
<header class="header app-topbar">
    <div class="topbar-heading">
        <button type="button" class="menu-toggle" data-menu-toggle aria-controls="app-sidebar" aria-expanded="false" aria-label="Abrir menú de navegación">
            <span></span><span></span><span></span>
        </button>
        <div class="topbar-title">Panel de administración</div>
    </div>
    <details class="user-menu">
        <summary><?= h($correoAdmin ?: 'Administrador') ?><span class="user-chevron" aria-hidden="true">⌄</span></summary>
        <div class="user-menu-panel">
            <a href="cambiarContrasena.php">Cambiar contraseña</a>
            <form method="POST" action="cerrarSesion.php">
                <?= csrfCampo() ?>
                <button type="submit">Cerrar sesión</button>
            </form>
        </div>
    </details>
</header>
<div class="contenedor-principal app-layout">
    <aside class="sidebar app-sidebar" id="app-sidebar" aria-label="Navegación principal">
        <a class="sidebar-brand" href="dashboard.php" aria-label="9ELEVEN, inicio"><span class="brand-mark">9</span><span>ELEVEN</span></a>
        <div class="titulo-rol">Administración</div>
        <nav>
            <?php foreach ($gruposMenu as $grupo => $items): ?>
                <div class="nav-group">
                    <div class="nav-group-title"><?= h($grupo) ?></div>
                    <?php foreach ($items as [$archivo, $icono, $etiqueta]): ?>
                        <a href="<?= h($archivo) ?>" class="<?= $paginaActual === $archivo ? 'activo' : '' ?>" <?= $paginaActual === $archivo ? 'aria-current="page"' : '' ?>>
                            <span class="nav-icon" aria-hidden="true"><?= h($icono) ?></span><span><?= h($etiqueta) ?></span>
                            <?php if ($archivo === 'alertaStock.php' && $alertasLayout > 0): ?><span class="stock-badge" aria-label="<?= $alertasLayout ?> alertas"><?= $alertasLayout ?></span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
    </aside>
    <button class="app-backdrop" data-menu-backdrop type="button" aria-label="Cerrar menú de navegación" tabindex="-1"></button>
    <main class="contenido app-content">
