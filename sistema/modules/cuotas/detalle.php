<?php
/**
 * ARX PARFUMS - Detalle de una cuenta de credito
 *
 * PANTALLA NUEVA.
 *
 * Antes no existia ninguna vista de "la cuenta completa de un cliente".
 * Solo habia una lista plana de cuotas sueltas, y NO habia forma de:
 *   - ver el historial de cobros de una cuota
 *   - saber quien cobro y cuando
 *   - ANULAR un cobro mal cargado
 *
 * Eso ultimo es lo mas grave: si el cajero cargaba Gs. 500.000 en vez de
 * Gs. 50.000, no habia forma de arreglarlo desde el sistema.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/cuotas.php';

requierePermiso('cuotas');
$pdo = conectarDB();
$tituloPagina = 'Detalle del crédito';

$cuentaId = (int) ($_GET['cuenta_id'] ?? 0);
$user     = usuarioActual();
$puedeAnular = in_array($user['rol'], ['admin', 'supervisor'], true);

$turno = turnoActivo();

// ---------------------------------------------------------
// Anular un cobro
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'anular_pago') {

    try {
        if (!$puedeAnular) {
            throw new RuntimeException('Solo un administrador o supervisor puede anular un cobro.');
        }

        $motivo = trim($_POST['motivo'] ?? '');
        if ($motivo === '') {
            throw new InvalidArgumentException('Escribí el motivo de la anulación. Queda registrado.');
        }

        anularPagoCuota($pdo, (int) $_POST['pago_id'], $motivo);

        $_SESSION['flash'] = [
            'tipo'  => 'exito',
            'texto' => 'Cobro anulado. Se generó un egreso de caja para devolver la plata.',
        ];

    } catch (Throwable $e) {
        $_SESSION['flash'] = ['tipo' => 'error', 'texto' => $e->getMessage()];
    }

    redirigir(APP_URL_BASE . '/modules/cuotas/detalle.php?cuenta_id=' . $cuentaId);
}

// ---------------------------------------------------------
// Cobrar desde esta pantalla
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'pagar_cuota') {

    try {
        registrarPagoCuota(
            $pdo,
            (int) ($_POST['cuota_id'] ?? 0),
            (float) ($_POST['monto_pago'] ?? 0),
            $_POST['metodo_pago'] ?? 'efectivo',
            trim($_POST['nota'] ?? '')
        );
        $_SESSION['flash'] = ['tipo' => 'exito', 'texto' => 'Cobro registrado correctamente.'];

    } catch (Throwable $e) {
        $_SESSION['flash'] = ['tipo' => 'error', 'texto' => $e->getMessage()];
    }

    redirigir(APP_URL_BASE . '/modules/cuotas/detalle.php?cuenta_id=' . $cuentaId);
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

try {
    $r = resumenCuenta($pdo, $cuentaId);
} catch (Throwable $e) {
    redirigir(APP_URL_BASE . '/modules/cuotas/index.php');
}

$cuenta   = $r['cuenta'];
$progreso = $r['total_cuotas'] > 0 ? ($r['total_pagado'] / $r['total_cuotas']) * 100 : 0;

// Productos que se compraron en esta venta a crédito
$prodStmt = $pdo->prepare(
    "SELECT vd.cantidad, vd.precio_unitario, vd.subtotal,
            p.nombre  AS producto,
            pv.nombre AS variante
     FROM venta_detalle vd
     JOIN productos p                ON p.id  = vd.producto_id
     LEFT JOIN producto_variantes pv ON pv.id = vd.variante_id
     WHERE vd.venta_id = ?
     ORDER BY p.nombre"
);
$prodStmt->execute([$cuenta['venta_id']]);
$productos = $prodStmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="print-header">
    <div class="ph-titulo">ARX PARFUMS — Estado de cuenta</div>
    <div class="ph-sub">
        <?= htmlspecialchars($cuenta['cliente']) ?> ·
        Factura <?= htmlspecialchars($cuenta['numero_factura']) ?> ·
        Impreso el <?= date('d/m/Y H:i') ?>
    </div>
</div>

<div class="topbar">
    <div>
        <h1><?= htmlspecialchars($cuenta['cliente']) ?></h1>
        <div class="topbar-sub">
            Crédito #<?= $cuenta['id'] ?> ·
            Factura <?= htmlspecialchars($cuenta['numero_factura']) ?> ·
            <?= date('d/m/Y', strtotime($cuenta['fecha_venta'])) ?>
            <?php if ($cuenta['telefono']): ?>
                · <?= htmlspecialchars($cuenta['telefono']) ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="topbar-acciones">
        <button class="btn btn-outline no-print" onclick="window.print()">⎙ Imprimir</button>
        <a href="<?= APP_URL_BASE ?>/modules/cuotas/index.php" class="btn btn-outline no-print">← Volver</a>
    </div>
</div>

<div class="main-area">

    <?php if ($flash): ?>
        <div class="alerta alerta-<?= $flash['tipo'] ?>"><?= htmlspecialchars($flash['texto']) ?></div>
    <?php endif; ?>

    <!-- Resumen -->
    <div class="grid-kpi">
        <div class="kpi-card">
            <div class="kpi-label">Total del crédito</div>
            <div class="kpi-valor"><?= moneda($cuenta['monto_total']) ?></div>
            <?php if ($cuenta['anticipo'] > 0): ?>
                <div class="kpi-detalle">Entregó <?= moneda($cuenta['anticipo']) ?> al comprar</div>
            <?php endif; ?>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Ya pagó</div>
            <div class="kpi-valor texto-verde"><?= moneda($r['total_pagado'] + $cuenta['anticipo']) ?></div>
            <div class="kpi-detalle">
                <?= $r['pagadas'] ?> de <?= $r['cantidad'] ?> cuotas<?php if ($cuenta['anticipo'] > 0): ?> + anticipo<?php endif; ?>
            </div>
        </div>
        <div class="kpi-card" style="<?= $r['saldo'] > 0 ? 'border-color: rgba(232,200,115,.35);' : '' ?>">
            <div class="kpi-label">Saldo</div>
            <div class="kpi-valor <?= $r['saldo'] > 0 ? 'texto-dorado' : 'texto-verde' ?>">
                <?= moneda($r['saldo']) ?>
            </div>
            <?php if ($r['saldo'] < 1): ?>
                <div class="kpi-detalle texto-verde">Crédito saldado</div>
            <?php endif; ?>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Cuotas vencidas</div>
            <div class="kpi-valor <?= $r['vencidas'] > 0 ? 'texto-rojo' : 'texto-verde' ?>">
                <?= $r['vencidas'] ?>
            </div>
        </div>
    </div>

    <!-- Barra de progreso -->
    <div class="panel">
        <div class="panel-body">
            <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:13px;">
                <span class="texto-2">Progreso del pago</span>
                <strong><?= number_format($progreso, 0) ?>%</strong>
            </div>
            <div class="progreso-cuotas" style="height:10px;">
                <div class="progreso-cuotas-relleno" style="width:<?= $progreso ?>%;"></div>
            </div>
        </div>
    </div>

    <!-- Productos comprados -->
    <div class="panel" style="margin-top:20px;">
        <div class="panel-header"><h3>Productos comprados</h3></div>
        <div class="panel-body" style="padding:0;">
            <table>
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cant.</th>
                        <th>Precio unit.</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$productos): ?>
                        <tr><td colspan="4" class="texto-2" style="padding:16px; text-align:center;">
                            Sin detalle de productos.
                        </td></tr>
                    <?php endif; ?>
                    <?php foreach ($productos as $p): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($p['producto']) ?></strong>
                            <?php if ($p['variante']): ?>
                                <span class="texto-2">· <?= htmlspecialchars($p['variante']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="nowrap"><?= (int) $p['cantidad'] ?></td>
                        <td class="nowrap"><?= moneda($p['precio_unitario']) ?></td>
                        <td class="nowrap"><?= moneda($p['subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Cuotas -->
    <div class="panel" style="margin-top:20px;">
        <div class="panel-header"><h3>Plan de cuotas</h3></div>
        <div class="panel-body" style="padding:0;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Vencimiento</th>
                        <th>Monto</th>
                        <th>Pagado</th>
                        <th>Saldo</th>
                        <th>Estado</th>
                        <th class="no-print"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($r['cuotas'] as $c):
                        if ($c['estado'] === 'anulada') continue;
                        $v = $c['visual'];
                    ?>
                    <tr>
                        <td><strong><?= $c['numero_cuota'] ?></strong></td>
                        <td class="nowrap"><?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?></td>
                        <td class="nowrap"><?= moneda($c['monto']) ?></td>
                        <td class="nowrap texto-verde">
                            <?= $c['monto_pagado'] > 0 ? moneda($c['monto_pagado']) : '—' ?>
                        </td>
                        <td class="nowrap">
                            <?= $c['saldo'] > 0
                                ? '<strong class="texto-rojo">' . moneda($c['saldo']) . '</strong>'
                                : '<span class="texto-verde">—</span>' ?>
                        </td>
                        <td>
                            <span class="badge badge-<?= $v['color'] ?>">
                                <span class="punto punto-<?= $v['color'] ?>"></span>
                                <?= $v['etiqueta'] ?>
                            </span>
                        </td>
                        <td class="no-print">
                            <?php if ($c['saldo'] > 0 && $turno): ?>
                                <button class="btn btn-dorado btn-sm"
                                        onclick="abrirCobro(<?= $c['id'] ?>, <?= (int) $c['saldo'] ?>, <?= $c['numero_cuota'] ?>)">
                                    Cobrar
                                </button>
                            <?php elseif ($c['saldo'] > 0): ?>
                                <span class="texto-2" style="font-size:11.5px;">Abrí un turno para cobrar</span>
                            <?php else: ?>
                                <a href="<?= APP_URL_BASE ?>/modules/cuotas/comprobante.php?cuenta_id=<?= $cuenta['id'] ?>&cuota_id=<?= $c['id'] ?>"
                                   target="_blank" class="btn btn-outline btn-sm">🧾 Comprobante</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Historial de cobros -->
    <div class="panel" style="margin-top:20px;">
        <div class="panel-header">
            <h3>Historial de cobros</h3>
            <span class="texto-2" style="font-size:12px;">
                <?= count($r['pagos']) ?> registro(s)
            </span>
        </div>
        <div class="panel-body" style="padding:0;">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Cuota</th>
                        <th>Monto</th>
                        <th>Medio</th>
                        <th>Cobró</th>
                        <th>Nota</th>
                        <th class="no-print"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$r['pagos']): ?>
                        <tr><td colspan="7" class="texto-2" style="padding:24px; text-align:center;">
                            Todavía no se registró ningún cobro.
                        </td></tr>
                    <?php endif; ?>

                    <?php foreach ($r['pagos'] as $p):
                        $anulado = (int) $p['anulado'] === 1;
                    ?>
                    <tr style="<?= $anulado ? 'opacity:.45;' : '' ?>">
                        <td class="nowrap"><?= date('d/m/Y H:i', strtotime($p['creado_en'])) ?></td>
                        <td>Cuota <?= $p['numero_cuota'] ?></td>
                        <td class="nowrap">
                            <strong style="<?= $anulado ? 'text-decoration:line-through;' : '' ?>">
                                <?= moneda($p['monto']) ?>
                            </strong>
                        </td>
                        <td>
                            <?php if ($p['metodo_pago'] === 'efectivo'): ?>
                                <span class="badge badge-verde">Efectivo</span>
                            <?php else: ?>
                                <span class="badge badge-gris">
                                    <?= METODOS_PAGO[$p['metodo_pago']] ?? $p['metodo_pago'] ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="texto-2"><?= htmlspecialchars($p['usuario'] ?? '—') ?></td>
                        <td class="texto-2" style="font-size:12px;">
                            <?= htmlspecialchars($p['nota'] ?? '—') ?>
                            <?php if ($anulado && $p['anulado_por_nombre']): ?>
                                <div class="texto-rojo" style="font-size:11px;">
                                    Anulado por <?= htmlspecialchars($p['anulado_por_nombre']) ?>
                                    el <?= date('d/m/Y', strtotime($p['anulado_en'])) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="no-print">
                            <?php if (!$anulado && $puedeAnular): ?>
                                <button class="btn btn-rojo btn-sm"
                                        onclick="abrirAnulacion(<?= $p['id'] ?>, <?= (int) $p['monto'] ?>)">
                                    Anular
                                </button>
                            <?php elseif ($anulado): ?>
                                <span class="badge badge-gris">Anulado</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: cobrar -->
<div class="modal-overlay" id="modalCobro">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Registrar cobro</h3>
            <button class="modal-cerrar" onclick="cerrar('modalCobro')">&times;</button>
        </div>
        <div class="modal-body">
            <p class="texto-2" style="margin-bottom:14px;">
                <strong class="texto-dorado"><?= htmlspecialchars($cuenta['cliente']) ?></strong>
                · <span id="cobroCuotaNum"></span>
            </p>
            <form method="POST">
                <input type="hidden" name="accion" value="pagar_cuota">
                <input type="hidden" name="cuota_id" id="cobroCuotaId">

                <div class="campo">
                    <label>Saldo: <span id="cobroSaldo" class="texto-rojo"></span></label>
                    <input type="number" name="monto_pago" id="cobroMonto" step="1" min="1" required
                           style="font-size:17px; padding:11px;">
                </div>

                <div class="campo">
                    <label>¿Con qué paga?</label>
                    <select name="metodo_pago" required>
                        <?php foreach (METODOS_PAGO as $cod => $nombre): ?>
                            <option value="<?= $cod ?>"><?= $nombre ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label>Nota (opcional)</label>
                    <input type="text" name="nota" placeholder="Ej: pagó la mitad">
                </div>

                <button class="btn btn-dorado w-full" style="justify-content:center; margin-top:8px;">
                    Confirmar cobro
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Modal: anular cobro -->
<div class="modal-overlay" id="modalAnular">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Anular cobro</h3>
            <button class="modal-cerrar" onclick="cerrar('modalAnular')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="alerta alerta-error" style="font-size:12.5px;">
                Se va a anular un cobro de <strong id="anularMonto"></strong>.
                El sistema genera un <strong>egreso de caja</strong> por ese monto
                (la plata se le devuelve al cliente) y la cuota vuelve a quedar con saldo.
                <br><br>
                El cobro <strong>no se borra</strong>: queda registrado como anulado, con tu nombre.
            </div>

            <form method="POST">
                <input type="hidden" name="accion" value="anular_pago">
                <input type="hidden" name="pago_id" id="anularPagoId">

                <div class="campo">
                    <label>Motivo de la anulación *</label>
                    <input type="text" name="motivo" required
                           placeholder="Ej: se cargó Gs. 500.000 en vez de Gs. 50.000">
                </div>

                <button class="btn btn-rojo w-full" style="justify-content:center; margin-top:8px;"
                        onclick="return confirm('¿Confirmás la anulación de este cobro?')">
                    Anular el cobro
                </button>
            </form>
        </div>
    </div>
</div>

<script>
const fmt = (n) => 'Gs. ' + Math.round(n).toLocaleString('es-PY');

function cerrar(id) {
    document.getElementById(id).classList.remove('activo');
}

document.querySelectorAll('.modal-overlay').forEach(o => {
    o.addEventListener('click', function (e) {
        if (e.target === this) cerrar(this.id);
    });
});

function abrirCobro(cuotaId, saldo, numero) {
    document.getElementById('cobroCuotaId').value = cuotaId;
    document.getElementById('cobroCuotaNum').textContent = 'Cuota ' + numero;
    document.getElementById('cobroSaldo').textContent = fmt(saldo);
    const m = document.getElementById('cobroMonto');
    m.value = saldo;
    m.max = saldo;
    document.getElementById('modalCobro').classList.add('activo');
    m.focus();
    m.select();
}

function abrirAnulacion(pagoId, monto) {
    document.getElementById('anularPagoId').value = pagoId;
    document.getElementById('anularMonto').textContent = fmt(monto);
    document.getElementById('modalAnular').classList.add('activo');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>