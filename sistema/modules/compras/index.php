<?php
require_once __DIR__ . '/../../config/config.php';
requierePermiso('compras');
$pdo = conectarDB();
$tituloPagina = 'Compras';

// Registrar pago a proveedor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'pagar') {
    $compraId = (int)$_POST['compra_id'];
    $monto    = (float)$_POST['monto'];

    try {
        $pdo->beginTransaction();

        $compra = $pdo->prepare('SELECT * FROM compras WHERE id = ? FOR UPDATE');
        $compra->execute([$compraId]);
        $compra = $compra->fetch();

        $deudaActual = $compra['total'] - $compra['monto_pagado'];
        if ($monto <= 0 || $monto > $deudaActual + 0.01) {
            throw new Exception('Monto invalido. Deuda actual: ' . moneda($deudaActual));
        }

        $nuevoPagado = $compra['monto_pagado'] + $monto;
        $nuevoEstado = (abs($nuevoPagado - $compra['total']) < 0.01) ? 'pagada' : 'parcial';

        $pdo->prepare('UPDATE compras SET monto_pagado = ?, estado_pago = ? WHERE id = ?')
            ->execute([$nuevoPagado, $nuevoEstado, $compraId]);

        $pdo->prepare('INSERT INTO pagos_proveedor (compra_id, monto, usuario_id) VALUES (?,?,?)')
            ->execute([$compraId, $monto, $_SESSION['usuario_id']]);

        registrarLog('crear', 'pagos_proveedor', $pdo->lastInsertId(), 'Pago de ' . $monto . ' a compra #' . $compraId);

        $pdo->commit();
        $mensaje = 'Pago registrado correctamente.';
    } catch (Exception $e) {
        $pdo->rollBack();
        $mensaje = 'Error: ' . $e->getMessage();
    }
}

// Filtros
$proveedorFiltro = (int)($_GET['proveedor_id'] ?? 0);
$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');

$params = [$desde, $hasta];
$where  = 'WHERE DATE(c.fecha_hora) BETWEEN ? AND ?';
if ($proveedorFiltro) {
    $where   .= ' AND c.proveedor_id = ?';
    $params[] = $proveedorFiltro;
}

$compras = $pdo->prepare("
    SELECT c.*, p.nombre AS proveedor
    FROM compras c JOIN proveedores p ON p.id = c.proveedor_id
    $where ORDER BY c.id DESC
");
$compras->execute($params);
$compras = $compras->fetchAll();

$deudaTotal = array_sum(array_map(fn($c) => $c['total'] - $c['monto_pagado'], array_filter($compras, fn($c) => $c['estado_pago'] !== 'pagada')));

$proveedores = $pdo->query('SELECT id, nombre FROM proveedores ORDER BY nombre')->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Compras</h1>
        <div class="topbar-sub">
            <?php if ($deudaTotal > 0): ?>
                Deuda pendiente del periodo: <span style="color:var(--rojo);"><?= moneda($deudaTotal) ?></span>
            <?php else: ?>
                Sin deuda en el periodo seleccionado
            <?php endif; ?>
        </div>
    </div>
    <a href="<?= APP_URL_BASE ?>/modules/compras/nueva.php" class="btn btn-dorado">+ Nueva compra</a>
</div>

<div class="main-area">

    <?php if (!empty($mensaje)): ?>
        <div class="alerta <?= strpos($mensaje,'Error')===0 ? 'alerta-error':'alerta-exito' ?>"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <!-- Filtros -->
    <div class="panel">
        <div class="panel-body">
            <form method="GET" class="fila-3" style="align-items:end;">
                <div class="campo mt-0">
                    <label>Proveedor</label>
                    <select name="proveedor_id">
                        <option value="">Todos</option>
                        <?php foreach ($proveedores as $pv): ?>
                            <option value="<?= $pv['id'] ?>" <?= $pv['id']==$proveedorFiltro?'selected':'' ?>>
                                <?= htmlspecialchars($pv['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo mt-0">
                    <label>Desde</label>
                    <input type="date" name="desde" value="<?= $desde ?>">
                </div>
                <div class="campo mt-0">
                    <label>Hasta</label>
                    <input type="date" name="hasta" value="<?= $hasta ?>">
                </div>
                <div class="campo mt-0">
                    <button class="btn btn-outline" style="width:100%; justify-content:center;">Filtrar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de compras -->
    <div class="panel">
        <div class="panel-body" style="padding:0;">
            <table>
                <thead>
                    <tr><th>Fecha</th><th>Proveedor</th><th>Comprobante</th><th>Total</th><th>Pagado</th><th>Deuda</th><th>Estado</th><th></th></tr>
                </thead>
                <tbody>
                    <?php if (!$compras): ?>
                        <tr><td colspan="8" class="texto-secundario" style="padding:20px;">No hay compras en este periodo.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($compras as $c):
                        $deuda = $c['total'] - $c['monto_pagado'];
                    ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($c['fecha_hora'])) ?></td>
                        <td><?= htmlspecialchars($c['proveedor']) ?></td>
                        <td><?= htmlspecialchars($c['numero_comprobante'] ?: '—') ?></td>
                        <td><?= moneda($c['total']) ?></td>
                        <td><?= moneda($c['monto_pagado']) ?></td>
                        <td><?= $deuda > 0 ? moneda($deuda) : '—' ?></td>
                        <td>
                            <?php if ($c['estado_pago']==='pagada'): ?>
                                <span class="badge badge-verde">Pagada</span>
                            <?php elseif ($c['estado_pago']==='parcial'): ?>
                                <span class="badge badge-naranja">Parcial</span>
                            <?php else: ?>
                                <span class="badge badge-rojo">Deuda</span>
                            <?php endif; ?>
                        </td>
                        <td style="white-space:nowrap;">
                            <a href="<?= APP_URL_BASE ?>/modules/compras/detalle.php?id=<?= $c['id'] ?>" class="btn btn-outline btn-sm">Ver</a>
                            <?php if ($c['estado_pago'] !== 'pagada'): ?>
                            <button class="btn btn-dorado btn-sm"
                                onclick="abrirPago(<?= $c['id'] ?>, <?= $deuda ?>)">
                                Pagar
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal pago a proveedor -->
<div id="modalPago" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; z-index:50;">
    <div class="panel" style="width:360px;">
        <div class="panel-header">
            <h3>Registrar pago a proveedor</h3>
            <span style="cursor:pointer; color:var(--texto-secundario); font-size:20px;" onclick="document.getElementById('modalPago').style.display='none'">&times;</span>
        </div>
        <div class="panel-body">
            <form method="POST">
                <input type="hidden" name="accion" value="pagar">
                <input type="hidden" name="compra_id" id="pagoCompraId">
                <div class="campo">
                    <label>Deuda pendiente: <span id="pagoDeuda" class="texto-dorado"></span></label>
                    <input type="number" name="monto" id="pagoMonto" step="0.01" min="0.01" required>
                </div>
                <button class="btn btn-dorado" style="width:100%; justify-content:center;">Confirmar pago</button>
            </form>
        </div>
    </div>
</div>

<script>
function abrirPago(compraId, deuda) {
    document.getElementById('pagoCompraId').value = compraId;
    document.getElementById('pagoMonto').value = deuda.toFixed(2);
    document.getElementById('pagoMonto').max = deuda.toFixed(2);
    document.getElementById('pagoDeuda').textContent = 'Gs. ' + deuda.toLocaleString('es-PY');
    document.getElementById('modalPago').style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
