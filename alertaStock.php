
<?php
require_once 'config.php';
requerirLogin();

$paginaActual = 'alertaStock.php';

$sql = "SELECT
            p.nombreProducto,
            p.stockActual,
            p.stockMinimo,
            COALESCE(c.nombreCategoria, 'Sin asignar') AS categoria,
            COALESCE(
                GROUP_CONCAT(DISTINCT pr.nombreEmpresa SEPARATOR ', '),
                'Sin asignar'
            ) AS proveedor
        FROM productos p
        LEFT JOIN categorias c
            ON c.ID_Categoria = p.ID_Categoria
        LEFT JOIN proveedores pr
            ON pr.ID_Categoria = c.ID_Categoria
        WHERE p.stockActual <= p.stockMinimo
        GROUP BY
            p.ID_Producto,
            p.nombreProducto,
            p.stockActual,
            p.stockMinimo,
            c.nombreCategoria
        ORDER BY
            (p.stockMinimo - p.stockActual) DESC";

$productos = $pdo->query($sql)->fetchAll();
?>

<?php $tituloPagina = 'Alertas de stock'; require 'includes/layout_inicio.php'; ?>

        <h1>Alerta de Stock</h1>

        <div class="panel">

            <div class="panel-header">
                <h2>Productos con stock bajo</h2>
            </div>

            <?php if (empty($productos)): ?>

                <p class="sin-datos">
                    No hay productos con stock bajo en este momento.
                </p>

            <?php else: ?>

                <?php foreach ($productos as $p):
                    $critico = (int)$p['stockActual'] === 0;
                ?>

                    <div class="alerta-item">

                        <div class="info">

                            <b>
                                <?= h($p['nombreProducto']) ?>
                            </b>

                            <span>
                                Stock actual:
                                <?= (int)$p['stockActual'] ?> und —
                                Mínimo:
                                <?= (int)$p['stockMinimo'] ?> und
                            </span>

                            <span>
                                Categoría:
                                <?= h($p['categoria']) ?>
                                - Proveedor:
                                <?= h($p['proveedor']) ?>
                            </span>

                        </div>

                        <span class="alerta-tag">
                            <?= $critico ? 'CRÍTICO' : 'BAJO' ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    <?php require 'includes/layout_fin.php'; ?>
