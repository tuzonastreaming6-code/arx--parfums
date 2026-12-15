<?php
require_once __DIR__ . '/../../config/config.php';
requierePermiso('ventas');
$pdo = conectarDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirigir(APP_URL_BASE . '/modules/cotizaciones/index.php');

$stmt = $pdo->prepare("SELECT * FROM cotizaciones WHERE id = ? AND estado = 'aceptada'");
$stmt->execute([$id]);
$cot = $stmt->fetch();

if (!$cot) {
    redirigir(APP_URL_BASE . '/modules/cotizaciones/index.php');
}

$items = $pdo->prepare("SELECT * FROM cotizacion_detalle WHERE cotizacion_id = ?");
$items->execute([$id]);
$items = $items->fetchAll();

try {
    $pdo->beginTransaction();

    // Validar stock
    foreach ($items as $it) {
        $stock = $pdo->prepare('SELECT stock_actual, nombre FROM productos WHERE id = ? FOR UPDATE');
        $stock->execute([$it['producto_id']]);
        $prod = $stock->fetch();
        if ($prod['stock_actual'] < $it['cantidad']) {
            throw new Exception('Stock insuficiente para "' . $prod['nombre'] . '". Disponible: ' . $prod['stock_actual']);
        }
    }

    $numeroFactura = generarNumeroFactura($pdo);

    $stmt = $pdo->prepare("INSERT INTO ventas (numero_factura, cliente_id, usuario_id, turno_caja_id, subtotal, descuento, total, tipo_pago, estado)
        VALUES (?,?,?,?,?,?,?,'efectivo','pagada')");
    $turno = turnoActivo();
$turnoId = $turno ? $turno['id'] : null;
$stmt->execute([$numeroFactura, $cot['cliente_id'], $_SESSION['usuario_id'], $turnoId, $cot['subtotal'], $cot['descuento'], $cot['total']]);
    $ventaId = $pdo->lastInsertId();

    $stmtDet = $pdo->prepare('INSERT INTO venta_detalle (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?,?,?,?,?)');
    $stmtStk = $pdo->prepare('UPDATE productos SET stock_actual = stock_actual - ? WHERE id = ?');
    $stmtKdx = $pdo->prepare("INSERT INTO movimientos_stock (producto_id, tipo, cantidad, motivo, referencia_id, usuario_id, stock_resultante)
        VALUES (?, 'salida', ?, 'venta', ?, ?, (SELECT stock_actual FROM productos WHERE id = ?))");

    foreach ($items as $it) {
        $stmtDet->execute([$ventaId, $it['producto_id'], $it['cantidad'], $it['precio_unitario'], $it['subtotal']]);
        $stmtStk->execute([$it['cantidad'], $it['producto_id']]);
        $nuevoStock = $pdo->prepare('SELECT stock_actual FROM productos WHERE id = ?');
        $nuevoStock->execute([$it['producto_id']]);
        $stockRes = $nuevoStock->fetchColumn();
        $stmtKdx->execute([$it['producto_id'], $it['cantidad'], $ventaId, $_SESSION['usuario_id'], $it['producto_id']]);
        $pdo->prepare('UPDATE movimientos_stock SET stock_resultante = ? WHERE id = (SELECT MAX(id) FROM movimientos_stock m2 WHERE m2.producto_id = ?)')->execute([$stockRes, $it['producto_id']]);
    }

    $pdo->prepare("UPDATE cotizaciones SET estado = 'convertida' WHERE id = ?")->execute([$id]);
    registrarLog('editar', 'cotizaciones', $id, 'Cotización convertida en venta ' . $numeroFactura);

    $pdo->commit();
    redirigir(APP_URL_BASE . '/modules/ventas/comprobante.php?id=' . $ventaId);

} catch (Exception $e) {
    $pdo->rollBack();
    echo '<div style="background:#141414;color:#f2efe9;padding:40px;font-family:sans-serif;">
        <h2 style="color:#c4564a;">Error al convertir</h2>
        <p style="margin-top:12px;">' . htmlspecialchars($e->getMessage()) . '</p>
        <a href="' . APP_URL_BASE . '/modules/cotizaciones/index.php" style="color:#e8c873;display:block;margin-top:16px;">← Volver</a>
    </div>';
}