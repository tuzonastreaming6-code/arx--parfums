<?php
require_once __DIR__ . '/../../config/config.php';
requierePermiso('ventas');
$pdo = conectarDB();
$tituloPagina = 'Cotizaciones';

// Cambiar estado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'estado') {
    $id     = (int)$_POST['id'];
    $estado = $_POST['estado'];
    if (in_array($estado, ['pendiente','aceptada','rechazada'])) {
        $pdo->prepare('UPDATE cotizaciones SET estado = ? WHERE id = ?')->execute([$estado, $id]);
    }
    redirigir(APP_URL_BASE . '/modules/cotizaciones/index.php');
}

// Eliminar
if (($_GET['eliminar'] ?? '') !== '' && usuarioActual()['rol'] !== 'cajero') {
    $id = (int)$_GET['eliminar'];
    $pdo->prepare('DELETE FROM cotizaciones WHERE id = ?')->execute([$id]);
    redirigir(APP_URL_BASE . '/modules/cotizaciones/index.php');
}

$cotizaciones = $pdo->query("
    SELECT c.*, cl.nombre AS cliente
    FROM cotizaciones c
    LEFT JOIN clientes cl ON cl.id = c.cliente_id
    ORDER BY c.id DESC
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Cotizaciones</h1>
        <div class="topbar-sub"><?= count($cotizaciones) ?> cotización(es) registradas</div>
    </div>
    <div class="topbar-acciones">
        <a href="<?= APP_URL_BASE ?>/modules/cotizaciones/nueva.php" class="btn btn-dorado">+ Nueva cotización</a>
    </div>
</div>

<div class="main-area">
    <div class="panel">
        <div class="panel-body sin-padding">
            <table>
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$cotizaciones): ?>
                        <tr><td colspan="6" class="texto-2" style="padding:24px; text-align:center;">No hay cotizaciones registradas.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($cotizaciones as $c): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($c['numero']) ?></strong></td>
                        <td><?= date('d/m/Y', strtotime($c['fecha'])) ?></td>
                        <td><?= htmlspecialchars($c['cliente'] ?? $c['cliente_nombre'] ?? 'Sin cliente') ?></td>
                        <td><?= moneda($c['total']) ?></td>
                        <td>
                            <?php
                            $colores = [
                                'pendiente'  => 'naranja',
                                'aceptada'   => 'verde',
                                'rechazada'  => 'rojo',
                                'convertida' => 'dorado',
                            ];
                            $color = $colores[$c['estado']] ?? 'gris';
                            ?>
                            <span class="badge badge-<?= $color ?>"><?= ucfirst($c['estado']) ?></span>
                        </td>
                        <td class="nowrap" style="text-align:right;">
                            <a href="<?= APP_URL_BASE ?>/modules/cotizaciones/comprobante.php?id=<?= $c['id'] ?>"
                               target="_blank" class="btn btn-outline btn-sm">🧾 Ver</a>

                            <?php if ($c['estado'] === 'aceptada'): ?>
                            <a href="<?= APP_URL_BASE ?>/modules/cotizaciones/convertir.php?id=<?= $c['id'] ?>"
                               class="btn btn-dorado btn-sm">✓ Convertir en venta</a>
                            <?php endif; ?>

                            <?php if ($c['estado'] === 'pendiente'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="accion" value="estado">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <input type="hidden" name="estado" value="aceptada">
                                <button class="btn btn-verde btn-sm">✓ Aceptar</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="accion" value="estado">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <input type="hidden" name="estado" value="rechazada">
                                <button class="btn btn-rojo btn-sm">✗ Rechazar</button>
                            </form>
                            <?php endif; ?>

                            <?php if ($c['estado'] !== 'convertida'): ?>
                            <a href="?eliminar=<?= $c['id'] ?>"
                               onclick="return confirm('¿Eliminar esta cotización?')"
                               class="btn btn-outline btn-sm">×</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>