<?php
require_once __DIR__ . '/../../config/config.php';
requierePermiso('compras');
$pdo = conectarDB();
$tituloPagina = 'Detalle de compra';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT c.*, p.nombre AS proveedor FROM compras c JOIN proveedores p ON p.id = c.proveedor_id WHERE c.id = ?');
$stmt->execute([$id]);
$compra = $stmt->fetch();

if (!$compra) redirigir(APP_URL_BASE . '/modules/compras/index.php');

$detalle = $pdo->prepare('SELECT cd.*, pr.nombre AS producto FROM compra_detalle cd JOIN productos pr ON pr.id = cd.producto_id WHERE cd.compra_id = ?');
$detalle->execute([$id]);
$detalle = $detalle->fetchAll();

$pagos = $pdo->prepare('SELECT pp.*, u.nombre AS usuario FROM pagos_proveedor pp LEFT JOIN usuarios u ON u.id = pp.usuario_id WHERE pp.compra_id = ? ORDER BY pp.id DESC');
$pagos->execute([$id]);
$pagos = $pagos->fetchAll();

$deuda = $compra['total'] - $compra['monto_pagado'];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Compra #<?= $id ?></h1>
        <div class="topbar-sub"><?= htmlspecialchars($compra['proveedor']) ?> · <?= date('d/m/Y H:i', strtotime($compra['fecha_hora'])) ?></div>
    </div>
    <a href="<?= APP_URL_BASE ?>/modules/compras/index.php" class="btn btn-outline">Volver</a>
</div>

<div class="main-area">

    <!-- Resumen -->
    <div class="grid-kpi">
        <div class="kpi-card">
            <div class="kpi-label">Total de la compra</div>
            <div class="kpi-valor"><?= moneda($compra['total']) ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Total pagado</div>
            <div class="kpi-valor"><?= moneda($compra['monto_pagado']) ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Saldo pendiente</div>
            <div class="kpi-valor" style="color:<?= $deuda > 0 ? 'var(--rojo)' : 'var(--verde)' ?>">
                <?= moneda($deuda) ?>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Estado</div>
            <div style="margin-top:10px;">
                <?php if ($compra['estado_pago']==='pagada'): ?>
                    <span class="badge badge-verde" style="font-size:14px;">Pagada</span>
                <?php elseif ($compra['estado_pago']==='parcial'): ?>
                    <span class="badge badge-naranja" style="font-size:14px;">Pago parcial</span>
                <?php else: ?>
                    <span class="badge badge-rojo" style="font-size:14px;">Con deuda</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="pos-layout">

        <!-- Productos de la compra -->
        <div class="panel">
            <div class="panel-header"><h3>Productos recibidos</h3></div>
            <div class="panel-body" style="padding:0;">
                <table>
                    <thead><tr><th>Producto</th><th>Cantidad</th><th>Costo unit.</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        <?php foreach ($detalle as $d): ?>
                        <tr>
                            <td><?= htmlspecialchars($d['producto']) ?></td>
                            <td><?= (int)$d['cantidad'] ?></td>
                            <td><?= moneda($d['costo_unitario']) ?></td>
                            <td><?= moneda($d['subtotal']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Historial de pagos -->
        <div class="panel">
            <div class="panel-header"><h3>Pagos realizados</h3></div>
            <div class="panel-body" style="padding:0;">
                <?php if (!$pagos): ?>
                    <p class="texto-secundario" style="padding:18px;">Sin pagos registrados.</p>
                <?php else: ?>
                <table>
                    <thead><tr><th>Fecha</th><th>Monto</th><th>Usuario</th></tr></thead>
                    <tbody>
                        <?php foreach ($pagos as $pg): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($pg['fecha_hora'])) ?></td>
                            <td><?= moneda($pg['monto']) ?></td>
                            <td><?= htmlspecialchars($pg['usuario'] ?? '—') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($compra['notas']): ?>
    <div class="panel">
        <div class="panel-body">
            <span class="texto-secundario">Notas: </span><?= htmlspecialchars($compra['notas']) ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
