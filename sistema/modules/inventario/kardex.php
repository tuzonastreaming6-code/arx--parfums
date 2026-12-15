<?php
require_once __DIR__ . '/../../config/config.php';
requierePermiso('inventario');
$pdo = conectarDB();
$tituloPagina = 'Kardex';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM productos WHERE id = ?');
$stmt->execute([$id]);
$producto = $stmt->fetch();
if (!$producto) redirigir(APP_URL_BASE . '/modules/inventario/index.php');

$movimientos = $pdo->prepare("
    SELECT ms.*, u.nombre AS usuario
    FROM movimientos_stock ms
    LEFT JOIN usuarios u ON u.id = ms.usuario_id
    WHERE ms.producto_id = ?
    ORDER BY ms.id DESC
");
$movimientos->execute([$id]);
$movimientos = $movimientos->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Kardex: <?= htmlspecialchars($producto['nombre']) ?></h1>
        <div class="topbar-sub">Codigo: <?= htmlspecialchars($producto['codigo']) ?> · Stock actual: <?= $producto['stock_actual'] ?> u.</div>
    </div>
    <a href="<?= APP_URL_BASE ?>/modules/inventario/index.php" class="btn btn-outline">Volver</a>
</div>

<div class="main-area">
    <div class="panel">
        <div class="panel-body" style="padding:0;">
            <table>
                <thead>
                    <tr><th>Fecha</th><th>Tipo</th><th>Cantidad</th><th>Motivo</th><th>Stock resultante</th><th>Usuario</th></tr>
                </thead>
                <tbody>
                    <?php if (!$movimientos): ?>
                        <tr><td colspan="6" class="texto-secundario" style="padding:20px;">Sin movimientos registrados.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($movimientos as $m): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($m['creado_en'])) ?></td>
                        <td>
                            <?php if ($m['tipo']==='entrada'): ?>
                                <span class="badge badge-verde">Entrada</span>
                            <?php else: ?>
                                <span class="badge badge-rojo">Salida</span>
                            <?php endif; ?>
                        </td>
                        <td><?= ($m['tipo']==='salida' ? '-' : '+') . (int)$m['cantidad'] ?></td>
                        <td style="text-transform:capitalize;"><?= htmlspecialchars($m['motivo']) ?></td>
                        <td><?= (int)$m['stock_resultante'] ?> u.</td>
                        <td><?= htmlspecialchars($m['usuario'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
