<?php
require_once 'config.php';
requerirLogin();

$paginaActual = 'productos.php';
$error = '';
$exito = '';

// Vista activa: lista | nuevo | consultar | eliminar
$vista = $_GET['vista'] ?? 'lista';

// Categorías para el select del formulario "Nuevo producto"
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombreCategoria")->fetchAll();
$tieneEstadoActivo = columnaExiste($pdo, 'productos', 'activo');
$estadoProductosNoDisponible = false;

// Compatibilidad con bases de datos existentes: si falta la columna, aplicar
// la migración aditiva al entrar al módulo. No modifica ni elimina productos.
if (!$tieneEstadoActivo) {
    try {
        $pdo->exec(
            "ALTER TABLE productos
             ADD COLUMN IF NOT EXISTS activo TINYINT(1) NOT NULL DEFAULT 1
             AFTER stockMinimo"
        );
        $tieneEstadoActivo = columnaExiste($pdo, 'productos', 'activo');
    } catch (PDOException $e) {
        // El módulo sigue disponible aunque la cuenta SQL no tenga permiso ALTER.
        error_log('[9Eleven Productos] No se pudo habilitar productos.activo: ' . $e->getMessage());
        $estadoProductosNoDisponible = true;
    }
}

// ----------------------------------------------------
// ACCIÓN: Agregar producto
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_nuevo'])) 
{
    if (!validarTokenCsrf()) {
        $error = 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.';
        $vista = 'nuevo';
    } else {
    $codigo       = trim($_POST['codigo'] ?? '');
    $nombre       = trim($_POST['nombre'] ?? '');
    $idCategoria  = $_POST['categoria'] ?: null;
    $precioCompra = (float)($_POST['precio_compra'] ?? 0);
    $precioVenta  = (float)($_POST['precio_venta'] ?? 0);
    $iva          = (float)($_POST['iva'] ?? 0);
    $stockActual  = (int)($_POST['stock_actual'] ?? 0);
    $stockMinimo  = (int)($_POST['stock_minimo'] ?? 0);

  if ($codigo === '' || $nombre === '') 
    {
        $error = 'Código y nombre del producto son obligatorios.';
        $vista = 'nuevo';
    } elseif ($precioCompra < 0 || $precioVenta < 0 || $stockActual < 0 || $stockMinimo < 0) 
    {
        $error = 'Los precios y el stock no pueden ser negativos.';
        $vista = 'nuevo';
    } else 
    {
        try 
        {
            $stmt = $pdo->prepare(
                "INSERT INTO productos
                 (codigoProducto, nombreProducto, precioCompra, precioVenta, iva, stockActual, stockMinimo, ID_Categoria)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$codigo, $nombre, $precioCompra, $precioVenta, $iva, $stockActual, $stockMinimo, $idCategoria]);
            $exito = "Producto \"$nombre\" agregado correctamente.";
            $vista = 'lista';
        } catch (PDOException $e) 
        {
            $error = ($e->getCode() === '23000')
                ? 'Ya existe un producto con ese código.'
                : 'Error al guardar el producto.';
            $vista = 'nuevo';
        }
    }
}
}

//-----------------------------------------------------
//ACCION: Editar producto
//-----------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_editar'])) 
{
    if (!validarTokenCsrf()) {
        $error = 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.';
        $vista = 'editar';
    } else {
    $codigoOriginal = $_POST['codigo_original'] ?? '';
    $codigo       = trim($_POST['codigo'] ?? '');
    $nombre       = trim($_POST['nombre'] ?? '');
    $idCategoria  = $_POST['categoria'] ?: null;
    $precioCompra = (float)($_POST['precio_compra'] ?? 0);
    $precioVenta  = (float)($_POST['precio_venta'] ?? 0);
    $iva          = (float)($_POST['iva'] ?? 0);
    $stockActual  = (int)($_POST['stock_actual'] ?? 0);
    $stockMinimo  = (int)($_POST['stock_minimo'] ?? 0);

    if ($codigo === '' || $nombre === '') 
    {
        $error = 'Código y nombre del producto son obligatorios.';
        $vista = 'editar';
        $_GET['codigo'] = $codigoOriginal;
    } elseif ($precioCompra < 0 || $precioVenta < 0 || $stockActual < 0 || $stockMinimo < 0) 
    {
        $error = 'Los precios y el stock no pueden ser negativos.';
        $vista = 'editar';
        $_GET['codigo'] = $codigoOriginal;
    } else 
    {
        try 
        {
            $stmt = $pdo->prepare(
                "UPDATE productos SET 
                 codigoProducto = ?, nombreProducto = ?, precioCompra = ?, precioVenta = ?, iva = ?, stockActual = ?, stockMinimo = ?, ID_Categoria = ?
                 WHERE codigoProducto = ?"
            );
            $stmt->execute([$codigo, $nombre, $precioCompra, $precioVenta, $iva, $stockActual, $stockMinimo, $idCategoria, $codigoOriginal]);
            $exito = "Producto \"$nombre\" actualizado correctamente.";
            $vista = 'lista';
        } catch (PDOException $e) 
        {
            $error = ($e->getCode() === '23000')
                ? 'Ya existe otro producto con ese código.'
                : 'Error al actualizar el producto.';
            $vista = 'editar';
            $_GET['codigo'] = $codigoOriginal;
        }
    }
}
}
// ----------------------------------------------------
// ACCIÓN: Eliminar producto
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_eliminar'])) {
    $idEliminar = (int)($_POST['id_eliminar'] ?? 0);
    $nombreEliminar = '';

    if (!csrfValido()) {
        $error = 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.';
    } elseif ($idEliminar <= 0) {
        $error = 'Producto no válido.';
    } else {
        try {
            $stmtNombre = $pdo->prepare("SELECT nombreProducto FROM productos WHERE ID_Producto = ?");
            $stmtNombre->execute([$idEliminar]);
            $nombreEliminar = $stmtNombre->fetchColumn();

            if ($nombreEliminar === false) {
                $error = 'No se encontró el producto.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM productos WHERE ID_Producto = ?");
                $stmt->execute([$idEliminar]);
                $exito = "Producto \"$nombreEliminar\" eliminado correctamente.";
            }
        } catch (PDOException $e) {
            $error = ($e->getCode() === '23000')
                ? 'El producto tiene ventas registradas y no puede eliminarse.'
                : 'Error al eliminar el producto.';
        }
    }
    $vista = 'lista';
}

// ----------------------------------------------------
// ACCIÓN: Activar / desactivar producto (borrado lógico)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_estado'])) {
    $idEstado    = (int)($_POST['id_estado'] ?? 0);
    $nuevoEstado = ((int)($_POST['nuevo_estado'] ?? 0) === 1) ? 1 : 0;

    if (!csrfValido()) {
        $error = 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.';
    } elseif (!$tieneEstadoActivo) {
        $error = 'La activación de productos requiere aplicar la migración 004_estado_productos.sql. Las demás funciones siguen disponibles.';
    } elseif ($idEstado <= 0) {
        $error = 'Producto no válido.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE productos SET activo = ? WHERE ID_Producto = ?");
            $stmt->execute([$nuevoEstado, $idEstado]);

            // Consultar el estado persistido evita falsos errores cuando el motor
            // informa cero filas modificadas porque el producto ya tenía ese valor.
            $verificar = $pdo->prepare("SELECT activo FROM productos WHERE ID_Producto = ?");
            $verificar->execute([$idEstado]);
            $estadoGuardado = $verificar->fetchColumn();

            if ($estadoGuardado !== false && (int)$estadoGuardado === $nuevoEstado) {
                $exito = $nuevoEstado ? 'Producto activado correctamente.' : 'Producto desactivado correctamente.';
            } else {
                $error = 'No se pudo guardar el estado del producto. Verifica que el producto exista.';
            }
        } catch (PDOException $e) {
            $error = 'Error al cambiar el estado del producto.';
        }
    }
    $vista = 'lista';
}

// ----------------------------------------------------
// ACCIÓN: Consultar producto (filtro de búsqueda)
// ----------------------------------------------------
$filtroNombre = '';
$filtroCategoria = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_consultar'])) {

    if (!csrfValido()) {
        $error = 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.';
        $vista = 'lista';
    } else {
        $filtroNombre = trim($_POST['nombre_consultar'] ?? '');
        $filtroCategoria = trim($_POST['categoria_consultar'] ?? '');
        $vista = 'lista';
    }
}

//-----------------------------------------------------
//Cargar datos para edicion
//-----------------------------------------------------

$productoEditar = null;
if ($vista === 'editar') 
{
    $codigoGet = $_GET['codigo'] ?? '';

    if ($codigoGet !== '') 
    {
        $stmt = $pdo->prepare("SELECT * FROM productos WHERE codigoProducto = ?");
        $stmt->execute([$codigoGet]);
        $productoEditar = $stmt->fetch();
        if (!$productoEditar) 
        {
            $error = 'Producto no encontrado.';
            $vista = 'lista';
        }
    } else 
    {
        $error = 'Código de producto no válido.';
        $vista = 'lista';
    }
}


// ----------------------------------------------------
// Listado de productos (aplica filtro si viene de "Consultar")
// ----------------------------------------------------
$sql = "SELECT p.*, c.nombreCategoria
        FROM productos p
        LEFT JOIN categorias c ON c.ID_Categoria = p.ID_Categoria
        WHERE 1=1";
$params = [];

if ($filtroNombre !== '') {
    $sql .= " AND p.nombreProducto LIKE ?";
    $params[] = "%$filtroNombre%";
}
if ($filtroCategoria !== '') {
    $sql .= " AND c.nombreCategoria LIKE ?";
    $params[] = "%$filtroCategoria%";
}
$sql .= " ORDER BY p.codigoProducto";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();
?>
<?php $tituloPagina = 'Productos'; require 'includes/layout_inicio.php'; ?>
        <h1>Productos</h1>

        <?php if ($error): ?><div class="mensaje-error"><?= h($error) ?></div><?php endif; ?>
        <?php if ($estadoProductosNoDisponible): ?><div class="mensaje-error">No se pudo habilitar la activación de productos automáticamente. La cuenta de base de datos necesita permiso para modificar la tabla de productos.</div><?php endif; ?>
        <?php if ($exito): ?><div class="mensaje-ok"><?= h($exito) ?></div><?php endif; ?>

        <h2 class="products-title">Lista de Productos</h2>

        <div class="products-list-toolbar">
            <label class="products-search" for="product-search">
                <span>Buscar producto</span>
                <input type="search" id="product-search" placeholder="Código, nombre o categoría" autocomplete="off" data-product-search aria-controls="products-table">
            </label>
            <div class="barra-acciones products-main-actions">
            <a href="productos.php?vista=nuevo" class="btn">+ Nuevo Producto</a>
            <a href="productos.php?vista=consultar" class="btn btn-rojo">Consultar Producto</a>
            </div>
        </div>
        <p class="products-search-count" data-product-search-count aria-live="polite"><?= count($productos) ?> productos</p>

        <?php if ($vista === 'nuevo'): ?>
            <div class="form-box product-form-box">
                <h2>Información general</h2>
                <form method="POST" action="productos.php" class="product-form-grid">
                    <?= csrfCampo() ?>
                    <div class="form-grupo">
                        <label for="nombre">Nombre producto</label>
                        <input type="text" id="nombre" name="nombre" required>
                    </div>
                    <div class="form-grupo">
                        <label for="codigo">Código</label>
                        <input type="text" id="codigo" name="codigo" required>
                    </div>
                    <div class="form-grupo">
                        <label for="categoria">Categoría</label>
                        <select id="categoria" name="categoria">
                            <option value="">-- Seleccionar --</option>
                            <?php foreach ($categorias as $c): ?>
                                <option value="<?= (int)$c['ID_Categoria'] ?>">
                                    <?= h($c['nombreCategoria']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <h2 class="product-form-section-title">Información comercial</h2>
                    <div class="form-grupo">
                        <label for="precio_compra">Precio de compra</label>
                        <input type="number" step="0.01" id="precio_compra" name="precio_compra" required>
                    </div>
                    <div class="form-grupo">
                        <label for="precio_venta">Precio de venta</label>
                        <input type="number" step="0.01" min="0" id="precio_venta" name="precio_venta" required>
                    </div>
                    <div class="form-grupo">
                        <label for="iva">IVA (%)</label>
                        <input type="number" step="0.01" min="0" id="iva" name="iva" value="0">
                    </div>
                    <div class="form-grupo">
                        <label for="stock_actual">Stock actual</label>
                        <input type="number" id="stock_actual" min="0" name="stock_actual" value="0" required>
                    </div>
                    <div class="form-grupo">
                        <label for="stock_minimo">Stock mínimo</label>
                        <input type="number" min="0" id="stock_minimo" name="stock_minimo" value="0" required>
                    </div>

                    <div class="acciones-form">
                        <a href="productos.php" class="btn">Cancelar</a>
                        <button type="submit" name="accion_nuevo" class="btn btn-rojo">AGREGAR PRODUCTO</button>
                    </div>
                </form>
            </div>

            <?php elseif ($vista === 'editar' && $productoEditar): ?>
            <div class="form-box product-form-box">
                <h2>Editar producto</h2>
                <form method="POST" action="productos.php" class="product-form-grid">
                    <?= csrfCampo() ?>
                    <input type="hidden" name="codigo_original" value="<?= h($productoEditar['codigoProducto']) ?>">
                    
                    <div class="form-grupo">
                        <label for="nombre">Nombre producto</label>
                        <input type="text" id="nombre" name="nombre" value="<?= h($productoEditar['nombreProducto']) ?>" required>
                    </div>
                    <div class="form-grupo">
                        <label for="codigo">Código</label>
                        <input type="text" id="codigo" name="codigo" value="<?= h($productoEditar['codigoProducto']) ?>" required>
                    </div>
                    <div class="form-grupo">
                        <label for="categoria">Categoría</label>
                        <select id="categoria" name="categoria">
                            <option value="">-- Seleccionar --</option>
                            <?php foreach ($categorias as $c): ?>
                                <option value="<?= (int)$c['ID_Categoria'] ?>" <?= ($c['ID_Categoria'] == $productoEditar['ID_Categoria']) ? 'selected' : '' ?>>
                                    <?= h($c['nombreCategoria']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <h2 class="product-form-section-title">Información comercial</h2>
                    <div class="form-grupo">
                        <label for="precio_compra">Precio de compra</label>
                        <input type="number" step="0.01" min="0" id="precio_compra" name="precio_compra" value="<?= (float)$productoEditar['precioCompra'] ?>" required>
                    </div>
                    <div class="form-grupo">
                        <label for="precio_venta">Precio de venta</label>
                        <input type="number" step="0.01" min="0" id="precio_venta" name="precio_venta" value="<?= (float)$productoEditar['precioVenta'] ?>" required>
                    </div>
                    <div class="form-grupo">
                        <label for="iva">IVA (%)</label>
                        <input type="number" step="0.01" min="0" id="iva" name="iva" value="<?= (float)$productoEditar['iva'] ?>">
                    </div>
                    <div class="form-grupo">
                        <label for="stock_actual">Stock actual</label>
                        <input type="number" min="0" id="stock_actual" name="stock_actual" value="<?= (int)$productoEditar['stockActual'] ?>" required>
                    </div>
                    <div class="form-grupo">
                        <label for="stock_minimo">Stock mínimo</label>
                        <input type="number" min="0" id="stock_minimo" name="stock_minimo" value="<?= (int)$productoEditar['stockMinimo'] ?>" required>
                    </div>

                    <div class="acciones-form">
                        <a href="productos.php" class="btn">Cancelar</a>
                        <button type="submit" name="accion_editar" class="btn btn-rojo">GUARDAR CAMBIOS</button>
                    </div>
                </form>
            </div>

        <?php elseif ($vista === 'consultar'): ?>
            <div class="form-box product-form-box">
                <h2>Consultar producto</h2>
                <form method="POST" action="productos.php" class="product-form-grid">
                    <?= csrfCampo() ?>
                    <div class="form-grupo">
                        <label for="nombre_consultar">Nombre producto</label>
                        <input type="text" id="nombre_consultar" name="nombre_consultar">
                    </div>
                    <div class="form-grupo">
                        <label for="categoria_consultar">Categoría</label>
                        <input type="text" id="categoria_consultar" name="categoria_consultar">
                    </div>
                    <div class="acciones-form">
                        <a href="productos.php" class="btn">Cancelar</a>
                        <button type="submit" name="accion_consultar" class="btn btn-rojo">Mostrar en lista</button>
                    </div>
                </form>
            </div>

        <?php endif; ?>

                <table id="products-table" class="products-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="7" class="sin-datos">
                            <div class="estado-vacio">
                                <img src="assets/img/empty-products.svg" alt="" aria-hidden="true">
                                <h3>Aún no hay productos</h3>
                                <p>Cuando registres productos, aparecerán aquí para que puedas gestionar tu inventario.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($productos as $p):
                        $bajo = $p['stockActual'] <= $p['stockMinimo'];
                        $activo = (int)($p['activo'] ?? 1) === 1;
                    ?>
                        <tr class="product-row<?= $activo ? '' : ' product-row-inactive' ?>" data-product-row data-product-code="<?= h($p['codigoProducto']) ?>" data-product-name="<?= h($p['nombreProducto']) ?>" data-product-category="<?= h($p['nombreCategoria'] ?? '') ?>">
                            <td><?= h($p['codigoProducto']) ?></td>
                            <td><?= h($p['nombreProducto']) ?></td>
                            <td><?= h($p['nombreCategoria'] ?? '—') ?></td>
                            <td><?= formatoPesos($p['precioVenta']) ?></td>
                            <td><?= (int)$p['stockActual'] ?></td>
                            <td>
                                <span class="estado <?= !$activo ? 'estado-inactivo' : ($bajo ? 'estado-bajo' : 'estado-ok') ?>">
                                    <?= !$activo ? 'Inactivo' : ($bajo ? 'Bajo' : 'OK') ?>
                                </span>
                            </td>
                            <td class="product-actions-cell">
                                <div class="product-row-actions">
                                    <a class="icon-button" href="productos.php?vista=editar&codigo=<?= urlencode($p['codigoProducto']) ?>" aria-label="Editar <?= h($p['nombreProducto']) ?>" title="Editar producto">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg>
                                    </a>
                                    <details class="product-actions-menu">
                                        <summary class="icon-button" aria-label="Más acciones para <?= h($p['nombreProducto']) ?>" title="Más acciones">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                                        </summary>
                                        <div class="product-actions-panel" popover="manual">
                                            <?php if ($tieneEstadoActivo): ?>
                                                <form method="POST" action="productos.php" class="product-action-form" data-confirmar="<?= $activo ? '¿Desactivar este producto?' : '¿Activar este producto?' ?>">
                                                    <?= csrfCampo() ?>
                                                    <input type="hidden" name="accion_estado" value="1">
                                                    <input type="hidden" name="id_estado" value="<?= (int)$p['ID_Producto'] ?>">
                                                    <input type="hidden" name="nuevo_estado" value="<?= $activo ? 0 : 1 ?>">
                                                    <button type="submit" class="product-menu-item"><?= $activo ? 'Desactivar' : 'Activar' ?></button>
                                                </form>
                                            <?php else: ?>
                                                <span class="product-menu-item" title="Disponible después de aplicar la migración 004">Activar/desactivar (requiere migración 004)</span>
                                            <?php endif; ?>
                                            <form method="POST" action="productos.php" class="product-action-form" data-confirmar="¿Seguro que deseas eliminar este producto?">
                                                <?= csrfCampo() ?>
                                                <input type="hidden" name="id_eliminar" value="<?= (int)$p['ID_Producto'] ?>">
                                                <button type="submit" name="accion_eliminar" class="product-menu-item product-menu-item-danger">Eliminar</button>
                                            </form>
                                        </div>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <tr data-product-no-results hidden><td colspan="7" class="sin-datos">No hay productos que coincidan con la búsqueda.</td></tr>
            </tbody>
        </table>
    <?php require 'includes/layout_fin.php'; ?>
