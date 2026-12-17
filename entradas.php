<?php
require_once 'config.php';
requerirLogin();

$paginaActual = 'entradas.php';

$error = '';
$entradas = [];

// Últimas 30 entradas con su proveedor y cuántos productos distintos trajo cada una
try {
    $stmt = $pdo->query(
        "SELECT e.ID_Entrada, e.fechaEntrada, e.totalEntrada, pr.nombreEmpresa,
                COUNT(de.ID_Detalle) AS totalItems
         FROM entradas e
         LEFT JOIN proveedores pr ON pr.ID_Proveedor = e.ID_Proveedor
         LEFT JOIN detalle_entradas de ON de.ID_Entrada = e.ID_Entrada
         GROUP BY e.ID_Entrada, e.fechaEntrada, e.totalEntrada, pr.nombreEmpresa
         ORDER BY e.fechaEntrada DESC, e.ID_Entrada DESC
         LIMIT 30"
    );
    $entradas = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('9Eleven entradas: ' . $e->getMessage());
    $error = 'No se pudieron leer las entradas. Ejecuta migraciones/002_entradas.sql en phpMyAdmin.';
}

// Qué pantalla mostrar: el listado (por defecto) o el formulario de nueva entrada
$vista = (($_GET['vista'] ?? '') === 'nueva') ? 'nueva' : 'lista';

// Catálogos para el formulario
$proveedores = $pdo->query("SELECT ID_Proveedor, nombreEmpresa FROM proveedores ORDER BY nombreEmpresa")->fetchAll();
// La columna activo se incorpora mediante la migración 004. Si una base existente
// aún no la tiene, se conserva temporalmente el catálogo completo para no bloquear entradas.
$tieneEstadoActivo = columnaExiste($pdo, 'productos', 'activo');
$filtroActivos = $tieneEstadoActivo ? 'WHERE activo = 1' : '';
$productos = $pdo->query(
    "SELECT ID_Producto, codigoProducto, nombreProducto, precioCompra
     FROM productos {$filtroActivos}
     ORDER BY nombreProducto"
)->fetchAll();

/**
 * Devuelve el HTML de una fila de producto del formulario de entrada.
 */
function filaEntrada(array $productos): string
{
    $html  = '<tr>';
    $html .= '<td><select name="producto[]" class="in-prod"><option value="">-- Seleccionar --</option>';
    foreach ($productos as $p) {
        $html .= '<option value="' . (int)$p['ID_Producto'] . '" data-precio="' . h((string)$p['precioCompra']) . '">'
               . h($p['codigoProducto'] . ' - ' . $p['nombreProducto']) . '</option>';
    }
    $html .= '</select></td>';
    $html .= '<td><input type="number" name="cantidad[]" class="in-cant" min="1" step="1"></td>';
    $html .= '<td><input type="number" name="precio[]" class="in-precio" min="0" step="0.01"></td>';
    $html .= '<td class="sub">$0</td>';
    $html .= '<td><button type="button" class="btn quitar" title="Quitar fila">✕</button></td>';
    $html .= '</tr>';
    return $html;
}

// Mensaje tras registrar una entrada (se redirige para no reenviar el formulario al recargar)
$exito = '';
if (isset($_GET['ok']) && (int)$_GET['ok'] > 0) {
    $exito = 'Entrada E' . str_pad((string)(int)$_GET['ok'], 4, '0', STR_PAD_LEFT)
           . ' registrada. El stock de los productos fue actualizado.';
}

// Listas indexadas por ID, para comprobar que lo que llega del formulario existe
$proveedoresPorId = array_column($proveedores, null, 'ID_Proveedor');
$productosPorId   = array_column($productos, null, 'ID_Producto');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_nueva'])) {
    $vista = 'nueva';

    if (!csrfValido()) {
        $error = 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.';
    } else {
    // Limpia un valor recibido: solo texto o números, sin espacios sobrantes
    $txt = function ($v): string {
        return is_scalar($v) ? trim((string)$v) : '';
    };

    $fecha     = $txt($_POST['fecha'] ?? '');
    $proveedor = (int)$txt($_POST['proveedor'] ?? '');

    $ids        = is_array($_POST['producto'] ?? null) ? $_POST['producto'] : [];
    $cantidades = is_array($_POST['cantidad'] ?? null) ? $_POST['cantidad'] : [];
    $precios    = is_array($_POST['precio'] ?? null)   ? $_POST['precio']   : [];

    // Arma la lista de líneas, ignorando las filas completamente vacías
    $lineas = [];
    foreach ($ids as $i => $idProd) {
        $idProd    = (int)$txt($idProd);
        $cantTxt   = $txt($cantidades[$i] ?? '');
        $precioTxt = $txt($precios[$i] ?? '');
        if ($idProd === 0 && $cantTxt === '' && $precioTxt === '') {
            continue;
        }
        $lineas[] = ['producto' => $idProd, 'cantidad' => $cantTxt, 'precio' => $precioTxt];
    }

    $fechaObj    = DateTime::createFromFormat('Y-m-d', $fecha);
    $fechaValida = $fechaObj && $fechaObj->format('Y-m-d') === $fecha;

    $lineasOk = [];
    $total    = 0.0;

    if (!$fechaValida) {
        $error = 'La fecha no es válida.';
    } elseif ($fecha > date('Y-m-d')) {
        $error = 'La fecha de la entrada no puede ser futura.';
    } elseif (!isset($proveedoresPorId[$proveedor])) {
        $error = 'Selecciona un proveedor válido.';
    } elseif (empty($lineas)) {
        $error = 'Agrega al menos un producto.';
    } else {
        foreach ($lineas as $n => $l) {
            $num = $n + 1;
            if (!isset($productosPorId[$l['producto']])) {
                $error = "Línea $num: selecciona un producto.";
                break;
            }
            $cant = filter_var($l['cantidad'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
            if ($cant === false) {
                $error = "Línea $num: la cantidad debe ser un número entero mayor a 0.";
                break;
            }
            if (!is_numeric($l['precio']) || !is_finite((float)$l['precio'])
                || (float)$l['precio'] < 0 || (float)$l['precio'] > 999999999) {
                $error = "Línea $num: el precio unitario no es válido.";
                break;
            }
            $precio = round((float)$l['precio'], 2);
            $sub    = $cant * $precio;
            $lineasOk[] = ['producto' => $l['producto'], 'cantidad' => $cant, 'precio' => $precio, 'subtotal' => $sub];
            $total += $sub;
        }
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();

            $pdo->prepare(
                "INSERT INTO entradas (fechaEntrada, totalEntrada, ID_Proveedor, ID_Administrador)
                 VALUES (?, ?, ?, ?)"
            )->execute([$fecha, $total, $proveedor, $_SESSION['admin_id']]);
            $idEntrada = (int)$pdo->lastInsertId();

            $insDetalle = $pdo->prepare(
                "INSERT INTO detalle_entradas (ID_Entrada, ID_Producto, cantidad, precioUnitario, subtotal)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $campoEstado = $tieneEstadoActivo ? ', activo' : '';
            $bloqueoProducto = $pdo->prepare(
                "SELECT ID_Producto{$campoEstado} FROM productos WHERE ID_Producto = ? FOR UPDATE"
            );
            $sumaStock = $pdo->prepare("UPDATE productos SET stockActual = stockActual + ? WHERE ID_Producto = ?");

            foreach ($lineasOk as $l) {
                // Revalida dentro de la transacción: el producto pudo desactivarse
                // después de cargar el formulario.
                $bloqueoProducto->execute([$l['producto']]);
                $productoActual = $bloqueoProducto->fetch();
                if (!$productoActual) {
                    throw new RuntimeException('Uno de los productos seleccionados ya no existe.');
                }
                if ($tieneEstadoActivo && (int)$productoActual['activo'] !== 1) {
                    throw new RuntimeException('Uno de los productos seleccionados está inactivo y no puede recibir entradas.');
                }

                $insDetalle->execute([$idEntrada, $l['producto'], $l['cantidad'], $l['precio'], $l['subtotal']]);
                $sumaStock->execute([$l['cantidad'], $l['producto']]);
            }

            $pdo->commit();
            header('Location: entradas.php?ok=' . $idEntrada);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('9Eleven entradas: ' . $e->getMessage());
            $error = 'No se pudo registrar la entrada. Inténtalo de nuevo.';
        }
    }
    }
}
?>
<?php $tituloPagina = 'Entradas'; require 'includes/layout_inicio.php'; ?>
        <h1>Entradas de mercancía</h1>
        <?php if ($error): ?>
            <div class="mensaje-error"><?= h($error) ?></div>
        <?php endif; ?>

        <?php if ($exito): ?>
            <div class="mensaje-ok"><?= h($exito) ?></div>
        <?php endif; ?>

        <div class="barra-acciones">
            <a href="entradas.php" class="btn">Ver entradas</a>
            <a href="entradas.php?vista=nueva" class="btn btn-rojo">+ Nueva entrada</a>
        </div>

        <?php if ($vista === 'nueva'): ?>
            <div class="form-box" style="max-width:820px;">
                <h2>Nueva entrada de mercancía</h2>
                <form method="POST" action="entradas.php?vista=nueva">
                    <?= csrfCampo() ?>
                    <div class="form-grupo">
                        <label for="fecha">Fecha</label>
                        <input type="date" id="fecha" name="fecha" value="<?= h(date('Y-m-d')) ?>" max="<?= h(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="form-grupo">
                        <label for="proveedor">Proveedor</label>
                        <select id="proveedor" name="proveedor" required>
                            <option value="">-- Seleccionar --</option>
                            <?php foreach ($proveedores as $pv): ?>
                                <option value="<?= (int)$pv['ID_Proveedor'] ?>"><?= h($pv['nombreEmpresa']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <h2 style="margin-top:18px;">Productos recibidos</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th style="width:110px;">Cantidad</th>
                                <th style="width:140px;">Precio unitario</th>
                                <th style="width:110px;">Subtotal</th>
                                <th style="width:50px;"></th>
                            </tr>
                        </thead>
                        <tbody id="lineas">
                            <?= filaEntrada($productos) ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" style="text-align:right; font-weight:bold;">Total de la entrada:</td>
                                <td colspan="2" style="font-weight:bold;" id="total-entrada">$0</td>
                            </tr>
                        </tfoot>
                    </table>

                    <template id="plantilla-fila"><?= filaEntrada($productos) ?></template>

                    <div style="margin-top:12px;">
                        <button type="button" class="btn" id="agregar-fila">+ Agregar producto</button>
                    </div>

                    <div class="acciones-form">
                        <a href="entradas.php" class="btn">Cancelar</a>
                        <button type="submit" name="accion_nueva" class="btn btn-rojo">REGISTRAR ENTRADA</button>
                    </div>
                </form>
            </div>
        <?php else: ?>

        <div class="panel">
            <div class="panel-header">
                <h2>Últimas entradas</h2>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID Entrada</th>
                        <th>Fecha</th>
                        <th>Proveedor</th>
                        <th>Items</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($entradas)): ?>
                            <tr>
                            <td colspan="5" class="sin-datos">
                                <div class="estado-vacio">
                                    <img src="assets/img/empty-entries.svg" alt="" aria-hidden="true">
                                    <h3>Aún no hay entradas</h3>
                                    <p>Cuando registres entradas de mercancía, podrás consultar aquí los movimientos de abastecimiento.</p>
                                </div>
                            </td>
                        </tr>

            <style>
                #lineas select, #lineas input {
                    width: 100%; padding: 6px 8px; border: none; border-radius: 4px;
                    background-color: var(--azul-hielo); color: #1a1a1a; font-size: 0.85rem;
                }
            </style>

                    <?php else: ?>
                        <?php foreach ($entradas as $e): ?>
                            <tr>
                                <td>E<?= str_pad((string)$e['ID_Entrada'], 4, '0', STR_PAD_LEFT) ?></td>
                                <td><?= h($e['fechaEntrada']) ?></td>
                                <td><?= h($e['nombreEmpresa'] ?? '(proveedor eliminado)') ?></td>
                                <td><?= (int)$e['totalItems'] ?></td>
                                <td><?= formatoPesos($e['totalEntrada']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>.</p>

        <?php endif; ?>
    <?php require 'includes/layout_fin.php'; ?>
