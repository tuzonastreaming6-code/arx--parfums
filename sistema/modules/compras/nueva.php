<?php
require_once __DIR__ . '/../../config/config.php';
requierePermiso('compras');
$pdo = conectarDB();
$tituloPagina = 'Nueva compra';

$proveedores = $pdo->query('SELECT id, nombre FROM proveedores ORDER BY nombre')->fetchAll();
$productos   = $pdo->query('SELECT id, codigo, nombre, precio_costo FROM productos WHERE activo=1 ORDER BY nombre')->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proveedorId      = (int)$_POST['proveedor_id'];
    $comprobante      = trim($_POST['numero_comprobante'] ?? '');
    $estadoPago       = in_array($_POST['estado_pago'], ['pagada','deuda','parcial']) ? $_POST['estado_pago'] : 'pagada';
    $montoPagado      = (float)($_POST['monto_pagado'] ?? 0);
    $notas            = trim($_POST['notas'] ?? '');
    $items            = json_decode($_POST['items_json'] ?? '[]', true);

    if (!$proveedorId) {
        $error = 'Selecciona un proveedor.';
    } elseif (!is_array($items) || count($items) === 0) {
        $error = 'Agrega al menos un producto.';
    } else {
        try {
            $pdo->beginTransaction();

            $total = 0;
            foreach ($items as $it) {
                $total += (float)$it['costo'] * (int)$it['cantidad'];
            }

            if ($estadoPago === 'pagada') $montoPagado = $total;
            if ($montoPagado > $total)    $montoPagado = $total;

            // Cabecera de la compra
            $stmt = $pdo->prepare('INSERT INTO compras (proveedor_id, usuario_id, numero_comprobante, total, estado_pago, monto_pagado, notas)
                VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$proveedorId, $_SESSION['usuario_id'], $comprobante ?: null, $total, $estadoPago, $montoPagado, $notas ?: null]);
            $compraId = $pdo->lastInsertId();

            // Detalle + entrada de stock + kardex
            $stmtDet = $pdo->prepare('INSERT INTO compra_detalle (compra_id, producto_id, cantidad, costo_unitario, subtotal) VALUES (?,?,?,?,?)');
            $stmtStk = $pdo->prepare('UPDATE productos SET stock_actual = stock_actual + ?, precio_costo = ? WHERE id = ?');
            $stmtKdx = $pdo->prepare("INSERT INTO movimientos_stock (producto_id, tipo, cantidad, motivo, referencia_id, usuario_id, stock_resultante)
                VALUES (?, 'entrada', ?, 'compra', ?, ?, (SELECT stock_actual FROM productos WHERE id = ?))");

            foreach ($items as $it) {
                $productoId = (int)$it['producto_id'];
                $cantidad   = (int)$it['cantidad'];
                $costo      = (float)$it['costo'];
                $subtotal   = $costo * $cantidad;

                $stmtDet->execute([$compraId, $productoId, $cantidad, $costo, $subtotal]);
                $stmtStk->execute([$cantidad, $costo, $productoId]); // actualiza costo tambien

                // Leer stock resultante DESPUES de UPDATE
                $nuevoStock = $pdo->prepare('SELECT stock_actual FROM productos WHERE id = ?');
                $nuevoStock->execute([$productoId]);
                $stockResultante = $nuevoStock->fetchColumn();

                $stmtKdx->execute([$productoId, $cantidad, $compraId, $_SESSION['usuario_id'], $productoId]);
                // Corrijo el stock_resultante que no funciona bien en subquery dentro del INSERT
                $pdo->prepare('UPDATE movimientos_stock SET stock_resultante = ? WHERE id = (SELECT MAX(id) FROM movimientos_stock m2 WHERE m2.producto_id = ?)')
                    ->execute([$stockResultante, $productoId]);
            }

            // Si pago parcial, registrar el pago inicial
            if ($montoPagado > 0) {
                $pdo->prepare('INSERT INTO pagos_proveedor (compra_id, monto, usuario_id) VALUES (?,?,?)')
                    ->execute([$compraId, $montoPagado, $_SESSION['usuario_id']]);
            }

            registrarLog('crear', 'compras', $compraId, 'Compra registrada por ' . moneda($total) . ' a proveedor #' . $proveedorId);

            $pdo->commit();
            redirigir(APP_URL_BASE . '/modules/compras/detalle.php?id=' . $compraId);

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Error al guardar la compra: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Nueva compra</h1>
        <div class="topbar-sub">Registra la entrada de mercaderia. El stock se actualiza automaticamente.</div>
    </div>
    <a href="<?= APP_URL_BASE ?>/modules/compras/index.php" class="btn btn-outline">Volver</a>
</div>

<div class="main-area">

    <?php if ($error): ?>
        <div class="alerta alerta-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="pos-layout">

        <!-- Panel izquierdo: datos generales + selector de productos -->
        <div>
            <div class="panel">
                <div class="panel-header"><h3>Datos de la compra</h3></div>
                <div class="panel-body">
                    <div class="campo">
                        <label>Proveedor</label>
                        <select id="selProveedor" name="proveedor_id">
                            <option value="">Seleccionar...</option>
                            <?php foreach ($proveedores as $pv): ?>
                            <option value="<?= $pv['id'] ?>"><?= htmlspecialchars($pv['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fila-2">
                        <div class="campo">
                            <label>N° de comprobante (opcional)</label>
                            <input type="text" id="selComprobante" placeholder="Ej: FAC-0001234">
                        </div>
                        <div class="campo">
                            <label>Estado de pago</label>
                            <select id="selEstadoPago" onchange="toggleMontoPagado()">
                                <option value="pagada">Pagada al contado</option>
                                <option value="deuda">Deuda total</option>
                                <option value="parcial">Pago parcial</option>
                            </select>
                        </div>
                    </div>
                    <div class="campo" id="campoPagado" style="display:none;">
                        <label>Monto pagado ahora (Gs.)</label>
                        <input type="number" id="selMontoPagado" step="1" min="0" value="0">
                    </div>
                    <div class="campo">
                        <label>Notas (opcional)</label>
                        <textarea id="selNotas" rows="2"></textarea>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-header"><h3>Agregar productos</h3></div>
                <div class="panel-body">
                    <input type="text" id="buscarProd" placeholder="Buscar por nombre o codigo..." style="margin-bottom:12px;">
                    <div id="gridProductos" style="max-height:320px; overflow-y:auto; display:grid; grid-template-columns: 1fr 1fr; gap:8px;">
                        <?php foreach ($productos as $p): ?>
                        <div class="pos-producto-card"
                             data-nombre="<?= htmlspecialchars(strtolower($p['nombre'])) ?>"
                             data-codigo="<?= htmlspecialchars(strtolower($p['codigo'])) ?>"
                             onclick="agregarProducto(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nombre'])) ?>', <?= $p['precio_costo'] ?>)">
                            <div class="nombre" style="font-size:12.5px;"><?= htmlspecialchars($p['nombre']) ?></div>
                            <div class="precio" style="font-size:14px;">Costo: <?= moneda($p['precio_costo']) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel derecho: carrito de la compra -->
        <div class="panel">
            <div class="panel-header"><h3>Items de la compra</h3></div>
            <div class="panel-body">
                <div id="listaItems" style="max-height:340px; overflow-y:auto; margin-bottom:14px;">
                    <p class="texto-secundario" id="listaVacia">No hay productos agregados.</p>
                </div>

                <div class="carrito-total">
                    <span>Total</span>
                    <span id="totalCompra">Gs. 0</span>
                </div>

                <form method="POST" id="formCompra" style="margin-top:16px;">
                    <input type="hidden" name="proveedor_id" id="hProveedor">
                    <input type="hidden" name="numero_comprobante" id="hComprobante">
                    <input type="hidden" name="estado_pago" id="hEstadoPago">
                    <input type="hidden" name="monto_pagado" id="hMontoPagado">
                    <input type="hidden" name="notas" id="hNotas">
                    <input type="hidden" name="items_json" id="hItems">
                    <button type="button" class="btn btn-dorado" style="width:100%; justify-content:center;" onclick="confirmarCompra()">
                        Confirmar compra
                    </button>
                    <p id="msgCompra" style="font-size:12.5px; margin-top:8px; color:var(--rojo);"></p>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let items = []; // {producto_id, nombre, costo, cantidad}

function agregarProducto(id, nombre, costoDefault) {
    const existente = items.find(i => i.producto_id === id);
    if (existente) {
        existente.cantidad++;
    } else {
        items.push({ producto_id: id, nombre, costo: costoDefault, cantidad: 1 });
    }
    renderItems();
}

function cambiarCantidad(id, delta) {
    const it = items.find(i => i.producto_id === id);
    if (!it) return;
    it.cantidad = Math.max(1, it.cantidad + delta);
    renderItems();
}

function cambiarCosto(id, nuevoCosto) {
    const it = items.find(i => i.producto_id === id);
    if (it) it.costo = parseFloat(nuevoCosto) || 0;
    renderTotal();
}

function quitarItem(id) {
    items = items.filter(i => i.producto_id !== id);
    renderItems();
}

function renderItems() {
    const lista = document.getElementById('listaItems');
    if (items.length === 0) {
        lista.innerHTML = '<p class="texto-secundario" id="listaVacia">No hay productos agregados.</p>';
        document.getElementById('totalCompra').textContent = 'Gs. 0';
        return;
    }
    lista.innerHTML = items.map(it => `
        <div class="carrito-item" style="flex-wrap:wrap; gap:6px;">
            <div style="flex:1; min-width:120px;">
                <div>${it.nombre}</div>
                <div class="texto-secundario" style="font-size:11px;">Costo unit. (Gs.):</div>
                <input type="number" value="${it.costo}" step="1" min="0" style="width:120px;"
                    onchange="cambiarCosto(${it.producto_id}, this.value)">
            </div>
            <div class="flex-gap">
                <button class="btn btn-outline btn-icono btn-sm" onclick="cambiarCantidad(${it.producto_id}, -1)">-</button>
                <span>${it.cantidad}</span>
                <button class="btn btn-outline btn-icono btn-sm" onclick="cambiarCantidad(${it.producto_id}, 1)">+</button>
                <button class="btn btn-outline btn-icono btn-sm" onclick="quitarItem(${it.producto_id})" style="color:var(--rojo);">&times;</button>
            </div>
        </div>
    `).join('');
    renderTotal();
}

function renderTotal() {
    const total = items.reduce((s, it) => s + it.costo * it.cantidad, 0);
    document.getElementById('totalCompra').textContent = 'Gs. ' + Math.round(total).toLocaleString('es-PY');
}

function toggleMontoPagado() {
    const est = document.getElementById('selEstadoPago').value;
    document.getElementById('campoPagado').style.display = est === 'parcial' ? 'block' : 'none';
}

document.getElementById('buscarProd').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#gridProductos .pos-producto-card').forEach(card => {
        const ok = card.dataset.nombre.includes(q) || card.dataset.codigo.includes(q);
        card.style.display = ok ? '' : 'none';
    });
});

function confirmarCompra() {
    const msg = document.getElementById('msgCompra');
    if (!document.getElementById('selProveedor').value) {
        msg.textContent = 'Selecciona un proveedor.'; return;
    }
    if (items.length === 0) {
        msg.textContent = 'Agrega al menos un producto.'; return;
    }

    document.getElementById('hProveedor').value    = document.getElementById('selProveedor').value;
    document.getElementById('hComprobante').value  = document.getElementById('selComprobante').value;
    document.getElementById('hEstadoPago').value   = document.getElementById('selEstadoPago').value;
    document.getElementById('hMontoPagado').value  = document.getElementById('selMontoPagado').value;
    document.getElementById('hNotas').value        = document.getElementById('selNotas').value;
    document.getElementById('hItems').value        = JSON.stringify(items);

    document.getElementById('formCompra').submit();
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
