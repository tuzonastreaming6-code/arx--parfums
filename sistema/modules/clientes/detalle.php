<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/cuotas.php';
requierePermiso('clientes');
$pdo = conectarDB();
$tituloPagina = 'Detalle de cliente';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM clientes WHERE id = ?');
$stmt->execute([$id]);
$cliente = $stmt->fetch();

if (!$cliente) {
    redirigir(APP_URL_BASE . '/modules/clientes/index.php');
}

$stmtVentas = $pdo->prepare("SELECT * FROM ventas WHERE cliente_id = ? ORDER BY fecha_hora DESC");
$stmtVentas->execute([$id]);
$ventas = $stmtVentas->fetchAll();

// "Vencida" ya no se guarda: se calcula. Contamos cuantas cuotas de esta
// cuenta estan vencidas HOY, y cuanto saldo queda.
$stmtCuentas = $pdo->prepare("SELECT cc.*,
    (SELECT COUNT(*) FROM cuotas WHERE cuenta_credito_id = cc.id AND estado='pagada') AS pagadas,
    (SELECT COUNT(*) FROM cuotas cu WHERE cu.cuenta_credito_id = cc.id AND " . sqlCuotaVencida('cu') . ") AS vencidas,
    (SELECT COALESCE(SUM(monto - monto_pagado),0) FROM cuotas
      WHERE cuenta_credito_id = cc.id AND estado != 'anulada') AS saldo
    FROM cuentas_credito cc WHERE cliente_id = ? ORDER BY cc.id DESC");
$stmtCuentas->execute([$id]);
$cuentas = $stmtCuentas->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1><?= htmlspecialchars($cliente['nombre']) ?></h1>
        <div class="topbar-sub"><?= htmlspecialchars($cliente['telefono'] ?: 'Sin telefono') ?> · <?= htmlspecialchars($cliente['email'] ?: 'Sin email') ?></div>
    </div>
    <a href="<?= APP_URL_BASE ?>/modules/clientes/index.php" class="btn btn-outline">Volver</a>
</div>

<div class="main-area">

    <?php if ($cuentas): ?>
    <div class="panel">
        <div class="panel-header"><h3>Cuentas a credito</h3></div>
        <div class="panel-body" style="padding:0;">
            <table>
                <thead><tr><th>Venta</th><th>Total</th><th>Progreso</th><th>Estado</th></tr></thead>
                <tbody>
                <?php foreach ($cuentas as $c): ?>
                    <tr>
                        <td>#<?= $c['venta_id'] ?></td>
                        <td><?= moneda($c['monto_total']) ?></td>
                        <td style="width:220px;">
                            <div class="progreso-texto"><?= $c['pagadas'] ?>/<?= $c['numero_cuotas'] ?> cuotas pagadas</div>
                            <div class="progreso-cuotas">
                                <div class="progreso-cuotas-relleno" style="width:<?= ($c['pagadas']/$c['numero_cuotas'])*100 ?>%;"></div>
                            </div>
                        </td>
                        <td>
                            <?php if ($c['saldo'] < 1): ?>
                                <span class="badge badge-verde">Pagada</span>
                            <?php elseif ($c['vencidas'] > 0): ?>
                                <span class="badge badge-rojo">
                                    <?= $c['vencidas'] ?> cuota(s) vencida(s)
                                </span>
                            <?php else: ?>
                                <span class="badge badge-naranja">Activa</span>
                            <?php endif; ?>
                            <div class="texto-2" style="font-size:11px; margin-top:3px;">
                                Debe <?= moneda($c['saldo']) ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="panel">
        <div class="panel-header"><h3>Historial de compras</h3></div>
        <div class="panel-body" style="padding:0;">
            <table>
                <thead><tr><th>#</th><th>Fecha</th><th>Pago</th><th>Estado</th><th>Total</th></tr></thead>
                <tbody>
                    <?php if (!$ventas): ?>
                        <tr><td colspan="5" class="texto-secundario" style="padding:18px;">Este cliente aun no tiene compras.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($ventas as $v): ?>
                    <tr>
                        <td>#<?= $v['id'] ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($v['fecha_hora'])) ?></td>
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
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>