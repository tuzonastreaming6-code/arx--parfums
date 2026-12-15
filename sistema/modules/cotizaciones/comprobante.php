<?php
require_once __DIR__ . '/../../config/config.php';
requierePermiso('ventas');
$pdo = conectarDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirigir(APP_URL_BASE . '/modules/cotizaciones/index.php');

$stmt = $pdo->prepare("
    SELECT c.*, cl.nombre AS cliente_nombre_reg, u.nombre AS vendedor
    FROM cotizaciones c
    LEFT JOIN clientes cl ON cl.id = c.cliente_id
    LEFT JOIN usuarios u ON u.id = c.usuario_id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$cot = $stmt->fetch();
if (!$cot) redirigir(APP_URL_BASE . '/modules/cotizaciones/index.php');

$items = $pdo->prepare("
    SELECT cd.*, p.nombre AS producto
    FROM cotizacion_detalle cd
    JOIN productos p ON p.id = cd.producto_id
    WHERE cd.cotizacion_id = ?
");
$items->execute([$id]);
$items = $items->fetchAll();

$clienteNombre = $cot['cliente_nombre_reg'] ?? $cot['cliente_nombre'] ?? 'Sin especificar';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Cotización <?= htmlspecialchars($cot['numero']) ?> · ARX Parfums</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
* { box-sizing:border-box; margin:0; padding:0; }
body { background:#f0ede8; font-family:'Inter',sans-serif; font-size:14px; color:#1a1a1a; display:flex; flex-direction:column; align-items:center; padding:40px 16px; min-height:100vh; }
.acciones { display:flex; gap:10px; margin-bottom:28px; }
.btn { padding:10px 22px; border-radius:8px; font-size:13.5px; font-weight:600; cursor:pointer; border:none; font-family:'Inter',sans-serif; text-decoration:none; display:inline-flex; align-items:center; gap:6px; }
.btn-dorado { background:#c9a24b; color:#111; }
.btn-volver { background:#fff; color:#555; border:1px solid #ddd; }
.comp { background:#fff; width:100%; max-width:640px; border-radius:14px; padding:40px 44px; box-shadow:0 4px 32px rgba(0,0,0,0.10); }
.header { display:flex; align-items:center; gap:18px; padding-bottom:20px; border-bottom:1px solid #e8e4de; margin-bottom:6px; }
.header img { width:60px; height:60px; border-radius:50%; object-fit:cover; border:2px solid #c9a24b; }
.header h1 { font-family:'Cormorant Garamond',serif; font-size:23px; font-weight:700; letter-spacing:0.04em; }
.header-sub { font-size:12px; color:#888; margin-top:3px; }
.comp-titulo { text-align:center; padding:18px 0 14px; border-bottom:1px solid #e8e4de; margin-bottom:20px; }
.comp-titulo h2 { font-family:'Cormorant Garamond',serif; font-size:20px; font-weight:600; color:#888; letter-spacing:0.14em; text-transform:uppercase; }
.comp-titulo .numero { font-size:13px; color:#aaa; margin-top:4px; }
.dato-fila { display:flex; justify-content:space-between; align-items:baseline; padding:9px 0; border-bottom:1px solid #f5f2ee; }
.dato-fila:last-child { border-bottom:none; }
.dato-label { font-size:13.5px; color:#888; }
.dato-valor { font-size:13.5px; font-weight:600; color:#1a1a1a; text-align:right; }
.datos { padding:0 0 20px; border-bottom:1px solid #e8e4de; margin-bottom:20px; }
.tabla-titulo { font-size:11px; letter-spacing:0.10em; text-transform:uppercase; color:#aaa; font-weight:600; margin-bottom:12px; }
table { width:100%; border-collapse:collapse; margin-bottom:20px; }
thead th { font-size:12px; font-weight:600; color:#888; padding:8px 0; border-bottom:1px solid #e8e4de; text-align:left; }
thead th:last-child { text-align:right; }
tbody td { padding:11px 0; font-size:13.5px; border-bottom:1px dashed #f0ede8; color:#333; }
tbody td:last-child { text-align:right; font-weight:600; }
tbody tr:last-child td { border-bottom:none; }
.totales { border-top:2px solid #e8e4de; padding-top:16px; }
.total-fila { display:flex; justify-content:space-between; align-items:center; padding:7px 0; }
.total-fila .label { font-size:14px; color:#666; }
.total-fila .valor { font-size:16px; font-weight:700; color:#1a1a1a; }
.total-fila.grande .label { font-size:22px; font-weight:700; color:#1a1a1a; }
.total-fila.grande .valor { font-family:'Cormorant Garamond',serif; font-size:34px; font-weight:700; }
.badge { display:inline-block; padding:3px 12px; border-radius:100px; font-size:12px; font-weight:700; }
.badge-pendiente { background:#fff3e0; color:#e65100; }
.badge-aceptada  { background:#e8f5e9; color:#2e7d32; }
.badge-rechazada { background:#fde8e8; color:#c62828; }
.comp-footer { margin-top:24px; padding-top:18px; border-top:1px solid #e8e4de; text-align:center; }
.comp-footer .gracias { font-family:'Cormorant Garamond',serif; font-size:17px; color:#c9a24b; font-weight:600; margin-bottom:6px; }
.comp-footer p { font-size:12px; color:#bbb; line-height:1.7; }
@media print {
    body { background:#fff; padding:0; }
    .acciones { display:none !important; }
    .comp { box-shadow:none; border-radius:0; padding:24px; max-width:100%; }
}
</style>
</head>
<body>

<div class="acciones">
    <button class="btn btn-dorado" onclick="window.print()">⎙ Imprimir / PDF</button>
    <?php if ($cot['estado'] === 'aceptada'): ?>
    <a href="<?= APP_URL_BASE ?>/modules/cotizaciones/convertir.php?id=<?= $id ?>" class="btn btn-dorado">✓ Convertir en venta</a>
    <?php endif; ?>
    <a href="<?= APP_URL_BASE ?>/modules/cotizaciones/index.php" class="btn btn-volver">← Volver</a>
</div>

<div class="comp">

    <div class="header">
        <img src="<?= APP_URL_BASE ?>/assets/img/logo.jpg" alt="ARX Parfums">
        <div>
            <h1>ARX Parfums</h1>
            <div class="header-sub">Piribebuy · 972511552 · alexiscanete601@gmail.com</div>
        </div>
    </div>

    <div class="comp-titulo">
        <h2>Cotización</h2>
        <div class="numero"><?= htmlspecialchars($cot['numero']) ?></div>
    </div>

    <div class="datos">
        <div class="dato-fila">
            <span class="dato-label">Cliente</span>
            <span class="dato-valor"><?= htmlspecialchars($clienteNombre) ?></span>
        </div>
        <div class="dato-fila">
            <span class="dato-label">Fecha</span>
            <span class="dato-valor"><?= date('d \d\e F Y', strtotime($cot['fecha'])) ?></span>
        </div>
        <div class="dato-fila">
            <span class="dato-label">Vendedor</span>
            <span class="dato-valor"><?= htmlspecialchars($cot['vendedor'] ?? '—') ?></span>
        </div>
        <div class="dato-fila">
            <span class="dato-label">Estado</span>
            <span class="dato-valor">
                <span class="badge badge-<?= $cot['estado'] ?>"><?= ucfirst($cot['estado']) ?></span>
            </span>
        </div>
        <?php if ($cot['notas']): ?>
        <div class="dato-fila">
            <span class="dato-label">Notas</span>
            <span class="dato-valor"><?= htmlspecialchars($cot['notas']) ?></span>
        </div>
        <?php endif; ?>
    </div>

    <div class="tabla-titulo">Productos cotizados</div>
    <table>
        <thead>
            <tr><th>Producto</th><th>Cant.</th><th>Precio unit.</th><th>Subtotal</th></tr>
        </thead>
        <tbody>
            <?php foreach ($items as $it): ?>
            <tr>
                <td><?= htmlspecialchars($it['producto']) ?></td>
                <td><?= $it['cantidad'] ?></td>
                <td>Gs. <?= number_format($it['precio_unitario'], 0, ',', '.') ?></td>
                <td>Gs. <?= number_format($it['subtotal'], 0, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="totales">
        <?php if ($cot['descuento'] > 0): ?>
        <div class="total-fila">
            <span class="label">Subtotal</span>
            <span class="valor">Gs. <?= number_format($cot['subtotal'], 0, ',', '.') ?></span>
        </div>
        <div class="total-fila">
            <span class="label">Descuento</span>
            <span class="valor" style="color:#c0504a;">− Gs. <?= number_format($cot['descuento'], 0, ',', '.') ?></span>
        </div>
        <?php endif; ?>
        <div class="total-fila grande" style="margin-top:8px;">
            <span class="label">Total:</span>
            <span class="valor">Gs. <?= number_format($cot['total'], 0, ',', '.') ?></span>
        </div>
    </div>

    <div class="comp-footer">
        <div class="gracias">¡Gracias por su interés!</div>
        <p>ARX Parfums · Piribebuy, Paraguay<br>
        Esta cotización no constituye un comprobante de pago.</p>
    </div>

</div>
</body>
</html>