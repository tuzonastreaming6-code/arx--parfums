<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/cuotas.php';
requierePermiso('cuotas');
$pdo = conectarDB();

$cuentaId = (int)($_GET['cuenta_id'] ?? 0);
if (!$cuentaId) redirigir(APP_URL_BASE . '/modules/cuotas/index.php');

// Datos de la cuenta
$stmt = $pdo->prepare("
    SELECT cc.*, 
        cl.nombre AS cliente,
        cl.telefono AS cliente_tel,
        u.nombre AS vendedor,
        v.numero_factura,
        v.fecha_hora AS fecha_venta,
        v.tipo_pago,
        v.notas
    FROM cuentas_credito cc
    JOIN clientes cl ON cl.id = cc.cliente_id
    JOIN ventas v ON v.id = cc.venta_id
    LEFT JOIN usuarios u ON u.id = v.usuario_id
    WHERE cc.id = ?
");
$stmt->execute([$cuentaId]);
$cuenta = $stmt->fetch();

if (!$cuenta) redirigir(APP_URL_BASE . '/modules/cuotas/index.php');

// Cuotas de esta cuenta
$cuotas = $pdo->prepare("
    SELECT * FROM cuotas 
    WHERE cuenta_credito_id = ? 
    ORDER BY numero_cuota ASC
");
$cuotas->execute([$cuentaId]);
$cuotas = $cuotas->fetchAll();

// ¿Recibo de UNA sola cuota?  (comprobante.php?cuenta_id=X&cuota_id=Y)
$cuotaId  = (int)($_GET['cuota_id'] ?? 0);
$cuotaSel = null;
if ($cuotaId) {
    foreach ($cuotas as $cc) {
        if ((int)$cc['id'] === $cuotaId) { $cuotaSel = $cc; break; }
    }
}
$esRecibo      = $cuotaSel !== null;
$cuotasMostrar = $esRecibo ? [$cuotaSel] : $cuotas;

$totalCuotas   = count($cuotas);
$cuotasPagadas = count(array_filter($cuotas, fn($c) => $c['estado'] === 'pagada'));
// El anticipo se paga el día de la compra, así que cuenta como abonado.
$totalAbonado  = (float) $cuenta['anticipo'] + array_sum(array_column($cuotas, 'monto_pagado'));
$totalRestante = $cuenta['monto_total'] - $totalAbonado;
$porcentajePagado = $cuenta['monto_total'] > 0 ? ($totalAbonado / $cuenta['monto_total']) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $esRecibo ? 'Recibo de pago' : 'Comprobante de cuotas' ?> · ARX Parfums</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    background: #f0ede8;
    font-family: 'Inter', sans-serif;
    font-size: 14px;
    color: #1a1a1a;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 40px 16px;
    min-height: 100vh;
}
.acciones {
    display: flex; gap: 10px; margin-bottom: 28px;
}
.btn {
    padding: 10px 22px; border-radius: 8px;
    font-size: 13.5px; font-weight: 600;
    cursor: pointer; border: none;
    font-family: 'Inter', sans-serif;
}
.btn-imprimir { background: #c9a24b; color: #111; }
.btn-imprimir:hover { background: #e2b96a; }
.btn-volver { background: #fff; color: #555; border: 1px solid #ddd; }

.comp {
    background: #fff;
    width: 100%; max-width: 640px;
    border-radius: 14px;
    padding: 40px 44px;
    box-shadow: 0 4px 32px rgba(0,0,0,0.10);
}

/* Encabezado */
.header {
    display: flex; align-items: center; gap: 18px;
    padding-bottom: 20px;
    border-bottom: 1px solid #e8e4de;
    margin-bottom: 22px;
}
.header img {
    width: 60px; height: 60px; border-radius: 50%;
    object-fit: cover; border: 2px solid #c9a24b;
}
.header h1 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 23px; font-weight: 700;
    color: #1a1a1a; letter-spacing: 0.04em;
}
.header-sub { font-size: 12px; color: #888; margin-top: 3px; }

/* Progreso de cuotas */
.progreso-cuotas {
    background: #f8f6f2;
    border-radius: 10px;
    padding: 16px 20px;
    margin-bottom: 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}
.progreso-numero {
    font-family: 'Cormorant Garamond', serif;
    font-size: 32px; font-weight: 700;
    color: #c9a24b; white-space: nowrap;
}
.progreso-numero span { font-size: 18px; color: #aaa; }
.progreso-label { font-size: 12px; color: #888; margin-top: 2px; }
.barra-wrap { flex: 1; }
.barra-bg {
    background: #e8e4de; border-radius: 100px;
    height: 8px; overflow: hidden; margin-top: 6px;
}
.barra-relleno {
    height: 100%; border-radius: 100px;
    background: linear-gradient(to right, #c9a24b, #e2b96a);
}

/* Filas de datos */
.datos { padding: 0 0 20px; border-bottom: 1px solid #e8e4de; margin-bottom: 20px; }
.dato-fila {
    display: flex; justify-content: space-between;
    align-items: baseline; padding: 9px 0;
    border-bottom: 1px solid #f5f2ee;
}
.dato-fila:last-child { border-bottom: none; }
.dato-label { font-size: 13.5px; color: #888; }
.dato-valor { font-size: 13.5px; font-weight: 600; color: #1a1a1a; text-align: right; }

/* Tabla de abonos */
.tabla-titulo {
    font-size: 11px; letter-spacing: 0.10em;
    text-transform: uppercase; color: #aaa;
    font-weight: 600; margin-bottom: 12px;
}
table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
thead th {
    font-size: 12px; font-weight: 600;
    color: #888; text-align: left;
    padding: 8px 0; border-bottom: 1px solid #e8e4de;
}
thead th:last-child { text-align: right; }
tbody td {
    padding: 10px 0; font-size: 13.5px;
    border-bottom: 1px dashed #f0ede8;
    color: #333; vertical-align: middle;
}
tbody td:last-child { text-align: right; font-weight: 600; }
tbody tr:last-child td { border-bottom: none; }

/* Totales */
.totales { border-top: 2px solid #e8e4de; padding-top: 18px; margin-top: 4px; }
.total-fila {
    display: flex; justify-content: space-between;
    align-items: center; padding: 8px 0;
}
.total-fila .label { font-size: 15px; color: #555; }
.total-fila .valor {
    font-family: 'Cormorant Garamond', serif;
    font-size: 24px; font-weight: 700; color: #1a1a1a;
}
.total-fila.restante .label { font-size: 17px; font-weight: 700; color: #1a1a1a; }
.total-fila.restante .valor { font-size: 30px; color: #c0504a; }
.total-fila.restante.pagado .valor { color: #2e7d32; }

/* Footer */
.comp-footer {
    margin-top: 24px; padding-top: 18px;
    border-top: 1px solid #e8e4de;
    text-align: center;
}
.comp-footer .gracias {
    font-family: 'Cormorant Garamond', serif;
    font-size: 17px; color: #c9a24b;
    font-weight: 600; margin-bottom: 6px;
}
.comp-footer p { font-size: 12px; color: #bbb; line-height: 1.7; }

.badge-estado {
    display: inline-block; padding: 3px 12px;
    border-radius: 100px; font-size: 12px; font-weight: 700;
}
.badge-activa   { background: #fff3e0; color: #e65100; }
.badge-pagada   { background: #e8f5e9; color: #2e7d32; }
.badge-vencida  { background: #fde8e8; color: #c62828; }

@media print {
    body { background: #fff; padding: 0; }
    .acciones { display: none !important; }
    .comp { box-shadow: none; border-radius: 0; padding: 24px; max-width: 100%; }
}
</style>
</head>
<body>

<div class="acciones">
    <button class="btn btn-imprimir" onclick="window.print()">⎙ Imprimir / Guardar PDF</button>
    <a href="<?= APP_URL_BASE ?>/modules/cuotas/index.php" class="btn btn-volver">← Volver</a>
</div>

<div class="comp">

    <!-- Encabezado -->
    <div class="header">
        <img src="<?= APP_URL_BASE ?>/assets/img/logo.jpg" alt="ARX Parfums">
        <div>
            <h1>ARX Parfums</h1>
            <div class="header-sub">Piribebuy · 972511552 · alexiscanete601@gmail.com</div>
        </div>
    </div>

    <!-- Progreso de cuotas -->
    <div class="progreso-cuotas">
        <div>
            <div class="progreso-numero">
                <?= $cuotasPagadas ?><span>/<?= $totalCuotas ?></span>
            </div>
            <div class="progreso-label">cuotas pagadas</div>
        </div>
        <div class="barra-wrap">
            <div style="font-size:12px; color:#888; text-align:right;"><?= number_format($porcentajePagado, 1) ?>% pagado</div>
            <div class="barra-bg">
                <div class="barra-relleno" style="width:<?= $porcentajePagado ?>%"></div>
            </div>
        </div>
    </div>

    <!-- Datos generales -->
    <div class="datos">
        <div class="dato-fila">
            <span class="dato-label">Contacto</span>
            <span class="dato-valor"><?= htmlspecialchars($cuenta['cliente']) ?></span>
        </div>
        <div class="dato-fila">
            <span class="dato-label">Fecha de venta</span>
            <span class="dato-valor"><?= date('d \d\e F Y - H:i', strtotime($cuenta['fecha_venta'])) ?></span>
        </div>
        <div class="dato-fila">
            <span class="dato-label">Vendedor</span>
            <span class="dato-valor"><?= htmlspecialchars($cuenta['vendedor'] ?? '—') ?></span>
        </div>
        <div class="dato-fila">
            <span class="dato-label">Método de pago</span>
            <span class="dato-valor">Crédito en cuotas</span>
        </div>
        <div class="dato-fila">
            <span class="dato-label">Estado</span>
            <span class="dato-valor">
                <span class="badge-estado badge-<?= $cuenta['estado'] ?>">
                    <?= ucfirst($cuenta['estado']) ?>
                </span>
            </span>
        </div>
        <div class="dato-fila">
            <span class="dato-label">N° de transacción</span>
            <span class="dato-valor"><?= $cuenta['venta_id'] ?></span>
        </div>
        <?php if ($cuenta['notas']): ?>
        <div class="dato-fila">
            <span class="dato-label">Notas</span>
            <span class="dato-valor"><?= htmlspecialchars($cuenta['notas']) ?></span>
        </div>
        <?php endif; ?>
    </div>

    <!-- Total de la deuda -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:22px;">
        <span style="font-size:22px; font-weight:700;">Total:</span>
        <span style="font-family:'Cormorant Garamond',serif; font-size:34px; font-weight:700;">
            Gs. <?= number_format($cuenta['monto_total'], 0, ',', '.') ?>
        </span>
    </div>

    <!-- Tabla de abonos por cuota -->
    <div class="tabla-titulo"><?= $esRecibo ? 'Recibo de pago' : 'Detalle de abonos' ?></div>
    <table>
        <thead>
            <tr>
                <th>Descripción</th>
                <th>Vencimiento</th>
                <th>%</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cuotasMostrar as $c):
                $pct = $cuenta['monto_total'] > 0
                    ? number_format(($c['monto'] / $cuenta['monto_total']) * 100, 2)
                    : '0';
            ?>
            <tr>
                <td>
                    Cuota <?= $c['numero_cuota'] ?>/<?= $totalCuotas ?>
                    <?php
                        // "Vencida" se calcula, no se guarda (ver includes/cuotas.php).
                        // Antes esto preguntaba por estado==='vencida', que pisaba 'parcial'.
                        $v = estadoCuota($c);
                        $estilos = [
                            'verde'   => 'background:#e8f5e9; color:#2e7d32;',
                            'rojo'    => 'background:#fde8e8; color:#c62828;',
                            'naranja' => 'background:#fff3e0; color:#e65100;',
                            'gris'    => 'background:#eee; color:#666;',
                        ];
                    ?>
                    <span style="font-size:11px; <?= $estilos[$v['color']] ?> padding:2px 8px; border-radius:100px; margin-left:6px;">
                        <?= $v['etiqueta'] ?>
                    </span>
                    <?php if ($c['monto_pagado'] > 0 && saldoCuota($c) > 0): ?>
                        <div style="font-size:11px; color:#2e7d32; margin-top:3px;">
                            Pagó <?= moneda($c['monto_pagado']) ?> · debe <?= moneda(saldoCuota($c)) ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td style="color:#888; font-size:13px;">
                    <?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?>
                    <?php if ($c['fecha_pago']): ?>
                        <div style="font-size:11px; color:#2e7d32;">Pagado: <?= date('d/m/Y', strtotime($c['fecha_pago'])) ?></div>
                    <?php endif; ?>
                </td>
                <td style="color:#888;"><?= $pct ?>%</td>
                <td>Gs. <?= number_format($c['monto'], 0, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Totales finales -->
    <div class="totales">
        <?php if ($cuenta['anticipo'] > 0): ?>
        <div class="total-fila">
            <span class="label">Anticipo (al comprar):</span>
            <span class="valor" style="font-size:18px; color:#555;">
                Gs. <?= number_format($cuenta['anticipo'], 0, ',', '.') ?>
            </span>
        </div>
        <?php endif; ?>
        <div class="total-fila">
            <span class="label">Total abonos:</span>
            <span class="valor" style="font-size:26px; color:#1a1a1a;">
                Gs. <?= number_format($totalAbonado, 0, ',', '.') ?>
            </span>
        </div>
        <div class="total-fila restante <?= $totalRestante <= 0 ? 'pagado' : '' ?>">
            <span class="label">Monto restante por pagar:</span>
            <span class="valor">
                Gs. <?= number_format(max(0, $totalRestante), 0, ',', '.') ?>
            </span>
        </div>
    </div>

    <!-- Notas -->
    <?php if ($cuenta['notas']): ?>
    <p style="margin-top:16px; font-size:13px; color:#888;">
        Notas: <?= htmlspecialchars($cuenta['notas']) ?>
    </p>
    <?php endif; ?>

    <!-- Footer -->
    <div class="comp-footer">
        <div class="gracias">¡Gracias por tu confianza!</div>
        <p>ARX Parfums · Piribebuy, Paraguay<br>
        Este comprobante es válido como recibo de pago en cuotas.</p>
    </div>

</div>
</body>
</html>