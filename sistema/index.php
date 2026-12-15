<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/cuotas.php';
requiereLogin();
$pdo = conectarDB();

$tituloPagina = 'Dashboard';

$hoy = date('Y-m-d');
$inicioMes = date('Y-m-01');

// Ventas de hoy
$ventasHoy = $pdo->prepare("SELECT COALESCE(SUM(total),0) total, COUNT(*) cant FROM ventas WHERE DATE(fecha_hora) = ? AND estado != 'anulada'");
$ventasHoy->execute([$hoy]);
$ventasHoy = $ventasHoy->fetch();

// Ventas del mes
$ventasMes = $pdo->prepare("SELECT COALESCE(SUM(total),0) total FROM ventas WHERE fecha_hora >= ? AND estado != 'anulada'");
$ventasMes->execute([$inicioMes]);
$ventasMes = $ventasMes->fetch();

// Caja: ingresos y egresos del dia
$cajaHoy = $pdo->prepare("SELECT
    COALESCE(SUM(CASE WHEN tipo='ingreso' THEN monto ELSE 0 END),0) ingresos,
    COALESCE(SUM(CASE WHEN tipo='egreso' THEN monto ELSE 0 END),0) egresos
    FROM caja_movimientos WHERE DATE(fecha_hora) = ?");
$cajaHoy->execute([$hoy]);
$cajaHoy = $cajaHoy->fetch();
$balanceHoy = $cajaHoy['ingresos'] - $cajaHoy['egresos'];

// Productos con stock bajo
$stockBajo = $pdo->query("SELECT COUNT(*) FROM productos WHERE activo=1 AND stock_actual <= stock_minimo")->fetchColumn();

// Cuotas vencidas.
// "Vencida" ya NO es un estado guardado en la base: se calcula comparando la
// fecha de vencimiento con la de hoy (ver includes/cuotas.php). Antes se
// consultaba estado='vencida', que ademas pisaba el estado 'parcial'.
$cuotasVencidas = $pdo->query(
    "SELECT COUNT(*) FROM cuotas cu WHERE " . sqlCuotaVencida('cu')
)->fetchColumn();
$cuotasProximas = $pdo->query("SELECT COUNT(*) FROM cuotas WHERE estado IN ('pendiente','parcial') AND fecha_vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL " . CUOTA_DIAS_PROXIMO_VENCER . " DAY)")->fetchColumn();

// Deuda total con proveedores
$deudaProveedores = $pdo->query("SELECT COALESCE(SUM(total - monto_pagado),0) FROM compras WHERE estado_pago != 'pagada'")->fetchColumn();

// Ultimas ventas
$ultimasVentas = $pdo->query("SELECT v.id, v.numero_factura, v.total, v.tipo_pago, v.estado, v.fecha_hora, c.nombre AS cliente
    FROM ventas v LEFT JOIN clientes c ON c.id = v.cliente_id
    ORDER BY v.id DESC LIMIT 6")->fetchAll();

// Productos mas vendidos del mes
$masVendidos = $pdo->prepare("SELECT p.nombre, SUM(vd.cantidad) cant FROM venta_detalle vd
    JOIN productos p ON p.id = vd.producto_id
    JOIN ventas v ON v.id = vd.venta_id
    WHERE v.fecha_hora >= ? AND v.estado != 'anulada'
    GROUP BY p.id ORDER BY cant DESC LIMIT 5");
$masVendidos->execute([$inicioMes]);
$masVendidos = $masVendidos->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Panel general</h1>
        <div class="topbar-sub">Resumen de actividad de hoy, <?= date('d/m/Y') ?></div>
    </div>
    <?php if (puedeVer('ventas')): ?>
        <?php if (turnoActivo()): ?>
            <a href="<?= APP_URL_BASE ?>/modules/ventas/pos.php" class="btn btn-dorado">+ Nueva venta</a>
        
        
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="main-area">

    <div class="grid-kpi">
        <div class="kpi-card">
            <div class="kpi-label">Ventas de hoy</div>
            <div class="kpi-valor"><?= moneda($ventasHoy['total']) ?></div>
            <div class="kpi-detalle"><?= (int)$ventasHoy['cant'] ?> ventas registradas</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Ventas del mes</div>
            <div class="kpi-valor"><?= moneda($ventasMes['total']) ?></div>
            <div class="kpi-detalle">Acumulado desde el dia 1</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Balance de caja hoy</div>
            <div class="kpi-valor"><?= moneda($balanceHoy) ?></div>
            <div class="kpi-detalle">Ingresos <?= moneda($cajaHoy['ingresos']) ?> · Egresos <?= moneda($cajaHoy['egresos']) ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Cuotas por cobrar</div>
            <div class="kpi-valor"><?= (int)$cuotasVencidas ?> vencidas</div>
            <div class="kpi-detalle"><?= (int)$cuotasProximas ?> proximas a vencer</div>
        </div>
        <?php if (puedeVer('proveedores')): ?>
        <div class="kpi-card">
            <div class="kpi-label">Deuda con proveedores</div>
            <div class="kpi-valor"><?= moneda($deudaProveedores) ?></div>
            <div class="kpi-detalle">Compras pendientes de pago</div>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($stockBajo > 0): ?>
    <div class="panel">
        <div class="panel-body flex-entre">
            <div class="flex-gap">
                <span class="punto punto-naranja"></span>
                <span><?= (int)$stockBajo ?> producto(s) con stock bajo. Revisa el inventario para reponer.</span>
            </div>
            <a href="<?= APP_URL_BASE ?>/modules/inventario/index.php" class="btn btn-outline btn-sm">Ver inventario</a>
        </div>
    </div>
    <?php endif; ?>

    <div class="pos-layout" style="grid-template-columns: 1.3fr 0.9fr;">

        <div class="panel">
            <div class="panel-header">
                <h3>Ultimas ventas</h3>
                <a href="<?= APP_URL_BASE ?>/modules/ventas/historial.php" class="btn btn-outline btn-sm">Ver todas</a>
            </div>
            <div class="panel-body" style="padding:0;">
                <table>
                    <thead>
                        <tr><th>Factura</th><th>Cliente</th><th>Pago</th><th>Estado</th><th>Total</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$ultimasVentas): ?>
                            <tr><td colspan="5" class="texto-secundario" style="padding:18px;">Aun no hay ventas registradas.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($ultimasVentas as $v): ?>
                        <tr>
                            <td><?= htmlspecialchars($v['numero_factura']) ?></td>
                            <td><?= htmlspecialchars($v['cliente'] ?? 'Sin registrar') ?></td>
                            <td><?= ucfirst($v['tipo_pago']) ?></td>
                            <td>
                                <?php if ($v['estado']=='pagada'): ?><span class="badge badge-verde">Pagada</span>
                                <?php elseif ($v['estado']=='credito'): ?><span class="badge badge-naranja">A credito</span>
                                <?php else: ?><span class="badge badge-rojo">Anulada</span><?php endif; ?>
                            </td>
                            <td><?= moneda($v['total']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <h3>Mas vendidos (mes)</h3>
            </div>
            <div class="panel-body" style="padding:0;">
                <table>
                    <tbody>
                        <?php if (!$masVendidos): ?>
                            <tr><td class="texto-secundario" style="padding:18px;">Sin datos todavia.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($masVendidos as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['nombre']) ?></td>
                            <td style="text-align:right; color:var(--dorado-claro); font-weight:600;"><?= (int)$p['cant'] ?> u.</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>