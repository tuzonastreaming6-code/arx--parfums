<?php
/**
 * ARX PARFUMS - Reportes
 *
 * CAMBIOS DE LA FASE 3:
 *
 *  1) LA GANANCIA YA NO CAMBIA SOLA
 *     Antes el costo se leia de productos.precio_costo (el ACTUAL). Si subias
 *     el costo de un perfume, cambiaba retroactivamente la ganancia de enero.
 *     Ahora usa venta_detalle.costo_unitario: el costo CONGELADO al momento
 *     de cada venta.
 *
 *  2) SE FUE LA DOBLE RESTA
 *     Antes:  $resultadoNeto = $gananciaBruta - $egresosCaja - $gastos;
 *     Si el cliente cargaba el alquiler en Caja Y en Contabilidad (cosa muy
 *     probable), se restaba DOS VECES. Ahora el gasto existe una sola vez.
 *
 *  3) LOS RETIROS DE EFECTIVO YA NO SE CUENTAN COMO PERDIDA
 *     Llevar plata al banco no es un gasto: la plata sigue siendo tuya.
 *     Antes cada retiro bajaba la "ganancia" del mes.
 *
 *  4) Se agrega el margen por producto: cuales dejan plata de verdad.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/contabilidad.php';

requierePermiso('reportes');
$pdo = conectarDB();
$tituloPagina = 'Reportes';

$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');

// ---------------------------------------------------------
// Los numeros (misma logica que Contabilidad: un solo lugar)
// ---------------------------------------------------------
$res   = resultadoPeriodo($pdo, $desde, $hasta);
$flujo = flujoPeriodo($pdo, $desde, $hasta);
$deben = porCobrar($pdo);

// ---------------------------------------------------------
// Ventas por dia
// ---------------------------------------------------------
$stmt = $pdo->prepare(
    "SELECT DATE(fecha_hora) AS fecha, SUM(total) AS total, COUNT(*) AS cant
     FROM ventas
     WHERE DATE(fecha_hora) BETWEEN ? AND ? AND estado != 'anulada'
     GROUP BY DATE(fecha_hora) ORDER BY fecha"
);
$stmt->execute([$desde, $hasta]);
$porDia = $stmt->fetchAll();
$maxDia = max(array_merge(array_column($porDia, 'total'), [1]));

// ---------------------------------------------------------
// Productos: los que MAS VENDEN vs los que MAS GANAN
//
// No son los mismos. Podes vender muchisimo de un producto que casi no
// deja margen. Antes el reporte solo mostraba cantidad vendida, que es
// justamente el numero que peor decide.
// ---------------------------------------------------------
$stmt = $pdo->prepare(
    "SELECT p.nombre, p.codigo,
            SUM(vd.cantidad) AS cant,
            SUM(vd.subtotal) AS total,
            SUM(vd.cantidad * vd.costo_unitario) AS costo,
            SUM(vd.subtotal - (vd.cantidad * vd.costo_unitario)) AS ganancia
     FROM venta_detalle vd
     JOIN productos p ON p.id = vd.producto_id
     JOIN ventas    v ON v.id = vd.venta_id
     WHERE DATE(v.fecha_hora) BETWEEN ? AND ? AND v.estado != 'anulada'
     GROUP BY p.id
     ORDER BY ganancia DESC
     LIMIT 10"
);
$stmt->execute([$desde, $hasta]);
$masRentables = $stmt->fetchAll();

// ---------------------------------------------------------
// Ventas por medio de pago
// ---------------------------------------------------------
$stmt = $pdo->prepare(
    "SELECT tipo_pago, COUNT(*) AS cant, SUM(total) AS total
     FROM ventas
     WHERE DATE(fecha_hora) BETWEEN ? AND ? AND estado != 'anulada'
     GROUP BY tipo_pago"
);
$stmt->execute([$desde, $hasta]);
$porPago = $stmt->fetchAll();

// ---------------------------------------------------------
// Mejores clientes
// ---------------------------------------------------------
$stmt = $pdo->prepare(
    "SELECT cl.nombre, COUNT(*) AS compras, SUM(v.total) AS total
     FROM ventas v
     JOIN clientes cl ON cl.id = v.cliente_id
     WHERE DATE(v.fecha_hora) BETWEEN ? AND ? AND v.estado != 'anulada'
     GROUP BY cl.id ORDER BY total DESC LIMIT 8"
);
$stmt->execute([$desde, $hasta]);
$mejoresClientes = $stmt->fetchAll();

$ticketPromedio = $res['num_ventas'] > 0 ? $res['ventas'] / $res['num_ventas'] : 0;

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="print-header">
    <div class="ph-titulo">ARX PARFUMS — Reporte de gestión</div>
    <div class="ph-sub">
        Del <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?>
        · Generado el <?= date('d/m/Y H:i') ?>
    </div>
</div>

<div class="topbar">
    <div>
        <h1>Reportes</h1>
        <div class="topbar-sub">
            <?= date('d/m/Y', strtotime($desde)) ?> — <?= date('d/m/Y', strtotime($hasta)) ?>
        </div>
    </div>
    <div class="topbar-acciones no-print">
        <button class="btn btn-outline" onclick="window.print()">⎙ Imprimir</button>
    </div>
</div>

<div class="main-area">

    <!-- Filtro -->
    <div class="panel no-print">
        <div class="panel-body">
            <form method="GET" class="fila-4" style="align-items:end;">
                <div class="campo mt-0">
                    <label>Desde</label>
                    <input type="date" name="desde" value="<?= htmlspecialchars($desde) ?>">
                </div>
                <div class="campo mt-0">
                    <label>Hasta</label>
                    <input type="date" name="hasta" value="<?= htmlspecialchars($hasta) ?>">
                </div>
                <div class="campo mt-0">
                    <button class="btn btn-outline w-full" style="justify-content:center;">Aplicar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- KPIs -->
    <div class="grid-kpi">
        <div class="kpi-card">
            <div class="kpi-label">Vendido</div>
            <div class="kpi-valor"><?= moneda($res['ventas']) ?></div>
            <div class="kpi-detalle"><?= $res['num_ventas'] ?> venta(s)</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Ganancia bruta</div>
            <div class="kpi-valor"><?= moneda($res['ganancia_bruta']) ?></div>
            <div class="kpi-detalle">margen <?= number_format($res['margen_bruto'], 1) ?>%</div>
        </div>
        <div class="kpi-card" style="border-color: rgba(232,200,115,.35);">
            <div class="kpi-label">Ganancia neta</div>
            <div class="kpi-valor <?= $res['resultado_neto'] >= 0 ? 'texto-verde' : 'texto-rojo' ?>">
                <?= moneda($res['resultado_neto']) ?>
            </div>
            <div class="kpi-detalle">después de todos los gastos</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Ticket promedio</div>
            <div class="kpi-valor"><?= moneda($ticketPromedio) ?></div>
        </div>
    </div>

    <!-- Cómo se llega a la ganancia -->
    <div class="panel">
        <div class="panel-header">
            <h3>De dónde sale la ganancia</h3>
        </div>
        <div class="panel-body">
            <table style="width:100%;">
                <tbody>
                    <tr>
                        <td>Vendido</td>
                        <td style="text-align:right;"><?= moneda($res['ventas']) ?></td>
                    </tr>
                    <?php if ($res['descuentos'] > 0): ?>
                    <tr>
                        <td class="texto-2" style="font-size:12.5px; padding-left:16px;">
                            (ya descontados <?= moneda($res['descuentos']) ?> en descuentos)
                        </td>
                        <td></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td>− Costo de la mercadería</td>
                        <td style="text-align:right;" class="texto-rojo">
                            − <?= moneda($res['costo_mercaderia']) ?>
                        </td>
                    </tr>
                    <tr style="border-top:1px solid #2a2a2a;">
                        <td><strong>= Ganancia bruta</strong></td>
                        <td style="text-align:right;">
                            <strong><?= moneda($res['ganancia_bruta']) ?></strong>
                        </td>
                    </tr>
                    <?php if ($res['ingresos_extra'] > 0): ?>
                    <tr>
                        <td>+ Otros ingresos</td>
                        <td style="text-align:right;" class="texto-verde">
                            + <?= moneda($res['ingresos_extra']) ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td>− Gastos</td>
                        <td style="text-align:right;" class="texto-rojo">
                            − <?= moneda($res['gastos']) ?>
                        </td>
                    </tr>
                    <tr style="border-top:2px solid #2a2a2a;">
                        <td><strong style="font-size:15px;">= GANANCIA NETA</strong></td>
                        <td style="text-align:right;">
                            <strong style="font-size:18px;"
                                    class="<?= $res['resultado_neto'] >= 0 ? 'texto-verde' : 'texto-rojo' ?>">
                                <?= moneda($res['resultado_neto']) ?>
                            </strong>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div style="margin-top:16px; padding:12px 14px; background:#1b1b1b;
                        border-left:3px solid #e8c873; border-radius:6px;">
                <div class="texto-2" style="font-size:12.5px; line-height:1.6;">
                    Entró plata de verdad en el período:
                    <strong class="texto-dorado"><?= moneda($flujo['flujo_neto']) ?></strong>.
                    <?php if ($deben['total'] > 0): ?>
                        Te quedan <strong><?= moneda($deben['total']) ?></strong> por cobrar
                        en la calle (créditos).
                    <?php endif; ?>
                    <br>
                    La ganancia y la plata que entró <strong>no son lo mismo</strong>:
                    una venta a crédito ya es ganancia, pero todavía no es plata en la mano.
                </div>
            </div>
        </div>
    </div>

    <!-- Ventas por día -->
    <?php if ($porDia): ?>
    <div class="panel" style="margin-top:20px;">
        <div class="panel-header"><h3>Ventas por día</h3></div>
        <div class="panel-body">
            <?php foreach ($porDia as $d): ?>
            <div style="margin-bottom:10px;">
                <div style="display:flex; justify-content:space-between; font-size:12.5px; margin-bottom:4px;">
                    <span><?= date('d/m', strtotime($d['fecha'])) ?>
                        <span class="texto-2">· <?= $d['cant'] ?> venta(s)</span>
                    </span>
                    <strong><?= moneda($d['total']) ?></strong>
                </div>
                <div class="progreso-cuotas">
                    <div class="progreso-cuotas-relleno"
                         style="width:<?= ($d['total'] / $maxDia) * 100 ?>%;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="pos-layout" style="grid-template-columns: 1.3fr 0.7fr; margin-top:20px;">

        <!-- Productos que MÁS GANANCIA dejan -->
        <div class="panel">
            <div class="panel-header">
                <h3>Los productos que más plata dejan</h3>
                <span class="texto-2" style="font-size:12px;">no siempre son los más vendidos</span>
            </div>
            <div class="panel-body" style="padding:0;">
                <table>
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Vendidos</th>
                            <th>Facturado</th>
                            <th>Ganancia</th>
                            <th>Margen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$masRentables): ?>
                            <tr><td colspan="5" class="texto-2" style="padding:20px; text-align:center;">
                                No hay ventas en este período.
                            </td></tr>
                        <?php endif; ?>

                        <?php foreach ($masRentables as $p):
                            $margen = $p['total'] > 0 ? ($p['ganancia'] / $p['total']) * 100 : 0;
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($p['nombre']) ?></strong>
                                <div class="texto-2" style="font-size:11px;">
                                    <?= htmlspecialchars($p['codigo']) ?>
                                </div>
                            </td>
                            <td><?= $p['cant'] ?></td>
                            <td class="nowrap"><?= moneda($p['total']) ?></td>
                            <td class="nowrap">
                                <strong class="texto-verde"><?= moneda($p['ganancia']) ?></strong>
                            </td>
                            <td>
                                <span class="badge badge-<?= $margen >= 40 ? 'verde' : ($margen >= 20 ? 'naranja' : 'rojo') ?>">
                                    <?= number_format($margen, 0) ?>%
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Medios de pago -->
        <div class="panel">
            <div class="panel-header"><h3>Cómo te pagan</h3></div>
            <div class="panel-body">
                <?php foreach ($porPago as $p):
                    $pct = $res['ventas'] > 0 ? ($p['total'] / $res['ventas']) * 100 : 0;
                ?>
                <div style="margin-bottom:12px;">
                    <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:4px;">
                        <span>
                            <?= ucfirst($p['tipo_pago']) ?>
                            <span class="texto-2" style="font-size:11px;">· <?= $p['cant'] ?></span>
                        </span>
                        <strong><?= number_format($pct, 0) ?>%</strong>
                    </div>
                    <div class="progreso-cuotas">
                        <div class="progreso-cuotas-relleno" style="width:<?= $pct ?>%;"></div>
                    </div>
                    <div class="texto-2" style="font-size:11px; margin-top:3px;">
                        <?= moneda($p['total']) ?>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (!$porPago): ?>
                    <p class="texto-2" style="text-align:center; padding:20px;">Sin ventas.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Mejores clientes -->
    <?php if ($mejoresClientes): ?>
    <div class="panel" style="margin-top:20px;">
        <div class="panel-header"><h3>Mejores clientes</h3></div>
        <div class="panel-body" style="padding:0;">
            <table>
                <thead>
                    <tr><th>Cliente</th><th>Compras</th><th>Total</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($mejoresClientes as $c): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($c['nombre']) ?></strong></td>
                        <td><?= $c['compras'] ?></td>
                        <td class="nowrap"><?= moneda($c['total']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>