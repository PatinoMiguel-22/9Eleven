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
        ['dashboard.php', '⌂', 'Dashboard'],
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
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-shell">
<header class="header app-topbar">
    <button class="menu-toggle" type="button" aria-label="Abrir menú" aria-controls="app-sidebar" aria-expanded="false" data-menu-toggle>
        <span></span><span></span><span></span>
    </button>
    <a class="brand" href="dashboard.php" aria-label="9ELEVEN, inicio"><span class="brand-mark">9</span><span>ELEVEN</span></a>
    <div class="topbar-title"><?= h($tituloPagina) ?></div>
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
<div class="app-backdrop" data-menu-backdrop></div>
<div class="contenedor-principal app-layout">
    <aside class="sidebar app-sidebar" id="app-sidebar" aria-label="Navegación principal">
        <div class="sidebar-brand"><span class="brand-mark">9</span><span>9ELEVEN</span></div>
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
    <main class="contenido app-content">
