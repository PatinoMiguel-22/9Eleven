<?php
require_once 'config.php';
requerirLogin();

$paginaActual = 'dashboard.php';

// --- KPI: total de productos registrados ---
$stmtProductos = $pdo->prepare("SELECT COUNT(*) FROM productos");
$stmtProductos->execute();
$totalProductos = (int)($stmtProductos->fetchColumn() ?: 0);

// --- KPI: cantidad de productos con stock bajo (stockActual <= stockMinimo) ---
$stmtAlertas = $pdo->prepare(
    "SELECT COUNT(*) FROM productos WHERE stockActual <= stockMinimo"
);
$stmtAlertas->execute();
$alertasStock = (int)($stmtAlertas->fetchColumn() ?: 0);

// --- KPI: proveedores activos ---
$stmtProveedores = $pdo->prepare("SELECT COUNT(*) FROM proveedores");
$stmtProveedores->execute();
$totalProveedores = (int)($stmtProveedores->fetchColumn() ?: 0);

// --- KPI: ventas de hoy ---
$stmtVentasHoy = $pdo->prepare(
    "SELECT COALESCE(SUM(totalVenta), 0) FROM ventas WHERE fechaVenta = CURDATE()"
);
$stmtVentasHoy->execute();
$totalVentasHoy = (float)($stmtVentasHoy->fetchColumn() ?: 0);

// --- Gráfica: ventas de los últimos 7 días ---
$stmtVentasSemana = $pdo->prepare(
    "SELECT fechaVenta, COALESCE(SUM(totalVenta), 0) AS totalDia
     FROM ventas
     WHERE fechaVenta BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()
     GROUP BY fechaVenta
     ORDER BY fechaVenta ASC"
);
$stmtVentasSemana->execute();
$ventasSemana = $stmtVentasSemana->fetchAll(PDO::FETCH_KEY_PAIR);

// Completar los 7 días, incluso cuando no existan ventas.
$fechasGrafica = [];
$totalesGrafica = [];

for ($i = 6; $i >= 0; $i--) {
    $fecha = date('Y-m-d', strtotime("-{$i} days"));
    $fechasGrafica[] = date('d/m', strtotime($fecha));
    $totalesGrafica[] = (float)($ventasSemana[$fecha] ?? 0);
}

// Comprobar si existen ventas en el periodo.
$hayVentasSemana = !empty($ventasSemana);

// --- Movimientos recientes: últimas ventas (detalle, hasta 6) ---
$stmtMovimientos = $pdo->prepare(
    "SELECT p.nombreProducto, dv.cantidad, v.fechaVenta
     FROM detalle_ventas dv
     JOIN ventas v ON v.ID_Venta = dv.ID_Venta
     JOIN productos p ON p.ID_Producto = dv.ID_Producto
     ORDER BY v.fechaVenta DESC, dv.ID_Detalle DESC
     LIMIT 6"
);
$stmtMovimientos->execute();
$movimientos = $stmtMovimientos->fetchAll() ?: [];

// --- Alertas de stock bajo (hasta 6, de menor a mayor stock) ---
$stmtAlertasLista = $pdo->prepare(
    "SELECT nombreProducto, stockActual, stockMinimo
     FROM productos
     WHERE stockActual <= stockMinimo
     ORDER BY stockActual ASC
     LIMIT 6"
);
$stmtAlertasLista->execute();
$alertasLista = $stmtAlertasLista->fetchAll() ?: [];
?>
<?php $tituloPagina = 'MiDashboard'; require 'includes/layout_inicio.php'; ?>

        <div class="panel-header">
            <h1>MiDashboard</h1>
            <a href="registrarUsuario.php" class="btn btn-rojo">+ Registrar usuario</a>
        </div>

        <section class="tarjetas dashboard-tarjetas" aria-label="Indicadores principales">
            <article class="tarjeta dashboard-kpi">
                <div class="kpi-top">
                    <span class="etiqueta">PRODUCTOS</span>
                    <span class="kpi-icono kpi-icono--productos" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                            <line x1="12" y1="22.08" x2="12" y2="12"/>
                        </svg>
                    </span>
                </div>
                <div class="valor"><?= $totalProductos ?></div>
                <div class="sub">registrados</div>
            </article>

            <article class="tarjeta dashboard-kpi<?= $alertasStock > 0 ? ' dashboard-kpi--alerta' : '' ?>">
                <div class="kpi-top">
                    <span class="etiqueta">ALERTAS DE STOCK</span>
                    <span class="kpi-icono kpi-icono--stock" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </span>
                </div>
                <div class="valor"><?= $alertasStock ?></div>
                <div class="sub">alertas</div>
            </article>

            <article class="tarjeta dashboard-kpi">
                <div class="kpi-top">
                    <span class="etiqueta">PROVEEDORES</span>
                    <span class="kpi-icono kpi-icono--proveedores" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="1" y="3" width="15" height="13"/>
                            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                            <circle cx="5.5" cy="18.5" r="2.5"/>
                            <circle cx="18.5" cy="18.5" r="2.5"/>
                        </svg>
                    </span>
                </div>
                <div class="valor"><?= $totalProveedores ?></div>
                <div class="sub">activos</div>
            </article>

            <article class="tarjeta dashboard-kpi">
                <div class="kpi-top">
                    <span class="etiqueta">VENTAS HOY</span>
                    <span class="kpi-icono kpi-icono--ventas" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="1" x2="12" y2="23"/>
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                        </svg>
                    </span>
                </div>
                <div class="valor"><?= h((string)formatoPesos($totalVentasHoy)) ?></div>
                <div class="sub">pesos</div>
            </article>
        </section>

        <section class="panel dashboard-grafica" aria-labelledby="titulo-grafica-ventas">
    <div class="panel-header">
        <h2 id="titulo-grafica-ventas">Ventas de los últimos 7 días</h2>
    </div>

    <?php if (!$hayVentasSemana): ?>
        <div class="ventas-vacias-grafica" aria-hidden="true">
            <?php foreach ([18, 28, 22, 34, 25, 16, 30] as $indice => $altura): ?>
                <div class="ventas-vacias-columna"><span style="--barra-vacia: <?= $altura ?>%"></span><small><?= ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'][$indice] ?></small></div>
            <?php endforeach; ?>
        </div>
        <p class="sin-datos">No hay ventas en los últimos 7 días.</p>
    <?php endif; ?>

    <div class="grafica-ventas-contenedor" <?= !$hayVentasSemana ? 'hidden' : '' ?>>
        <canvas
            id="graficaVentasSemana"
            role="img"
            aria-label="Gráfica de barras con las ventas diarias de los últimos siete días, en pesos colombianos"
            data-fechas="<?= h(json_encode($fechasGrafica, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
            data-totales="<?= h(json_encode($totalesGrafica, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
        </canvas>
    </div>

    <table class="grafica-ventas-tabla">
        <caption>Ventas diarias de los últimos siete días</caption>
        <thead>
            <tr>
                <th scope="col">Fecha</th>
                <th scope="col">Total de ventas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($fechasGrafica as $indice => $fecha): ?>
                <tr>
                    <td><?= h($fecha) ?></td>
                    <td><?= h(formatoPesos($totalesGrafica[$indice])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<div class="dos-columnas dashboard-paneles">
            <!-- Panel de movimientos recientes -->
            <section class="panel" aria-labelledby="titulo-movimientos">
                <div class="panel-header">
                    <h2 id="titulo-movimientos">Movimientos recientes</h2>
                </div>

                <?php if (empty($movimientos)): ?>
                    <p class="sin-datos">No hay movimientos registrados todavía.</p>
                <?php else: ?>
                    <ul class="movimientos-lista">
                        <?php foreach ($movimientos as $m):
                            $nombreMovimiento = (string)($m['nombreProducto'] ?? 'Producto sin nombre');
                            $fechaMovimiento  = trim((string)($m['fechaVenta'] ?? ''));
                            $cantidadVenta    = (int)($m['cantidad'] ?? 0);
                        ?>
                            <li class="movimiento-item">
                                <div class="movimiento-info">
                                    <span class="movimiento-producto">
                                        <?= h($nombreMovimiento) ?>
                                    </span>
                                    <span class="movimiento-meta">
                                        Venta<?= $fechaMovimiento !== '' ? ' · ' . h($fechaMovimiento) : '' ?>
                                    </span>
                                </div>
                                <span class="movimiento-cantidad">
                                    -<?= $cantidadVenta ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <!-- Panel de alertas de stock bajo -->
            <section class="panel" aria-labelledby="titulo-alertas">
                <div class="panel-header">
                    <h2 id="titulo-alertas">Alertas de stock bajo</h2>
                    <a href="alertaStock.php" class="panel-enlace">Ver todas</a>
                </div>

                <?php if (empty($alertasLista)): ?>
                    <p class="sin-datos">No hay productos con stock bajo en este momento.</p>
                <?php else: ?>
                    <div class="alertas-dashboard-lista">
                        <?php foreach ($alertasLista as $a):
                            $nombreAlerta = (string)($a['nombreProducto'] ?? 'Producto sin nombre');
                            $stockActual  = (int)($a['stockActual'] ?? 0);
                            $stockMinimo  = (int)($a['stockMinimo'] ?? 0);
                            $esCritico    = ($stockActual === 0);

                            // Protección contra división por cero cuando stockMinimo <= 0
                            if ($stockMinimo > 0) {
                                $ratio      = ($stockActual / $stockMinimo) * 100;
                                $porcentaje = (int)round(max(0, min(100, $ratio)));
                            } else {
                                $porcentaje = $stockActual > 0 ? 100 : 0;
                            }
                        ?>
                            <div class="alerta-item alerta-item--dashboard <?= $esCritico ? 'alerta-item--critico' : 'alerta-item--bajo' ?>">
                                <div class="alerta-fila-superior">
                                    <div class="info">
                                        <b><?= h($nombreAlerta) ?></b>
                                        <span class="alerta-unidades">
                                            <?= $stockActual ?> / <?= $stockMinimo ?> und
                                        </span>
                                    </div>
                                    <span class="alerta-tag <?= $esCritico ? 'alerta-tag--critico' : 'alerta-tag--bajo' ?>">
                                        <?= $esCritico ? 'CRÍTICO' : 'BAJO' ?>
                                    </span>
                                </div>

                                <div class="alerta-barra"
                                     role="progressbar"
                                     aria-label="Nivel de stock de <?= h($nombreAlerta) ?>"
                                     aria-valuenow="<?= $porcentaje ?>"
                                     aria-valuemin="0"
                                     aria-valuemax="100">
                                    <div class="alerta-barra-relleno <?= $esCritico ? 'alerta-barra-relleno--critico' : 'alerta-barra-relleno--bajo' ?>"
                                         style="width: <?= $porcentaje ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

<?php require 'includes/layout_fin.php'; ?>
