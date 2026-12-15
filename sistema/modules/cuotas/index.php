<?php
/**
 * ARX PARFUMS - Cuotas por cobrar
 *
 * CAMBIOS DE LA FASE 2:
 *
 *  1) SE FUE EL `if (false)`
 *     El codigo viejo tenia esto:
 *         $turno = turnoActivo();
 *         if (false) { ... } else { ... }
 *     Alguien saco la validacion de turno pero dejo el esqueleto.
 *     El bug real: despues hacia  $turno['id'] ?? 0  y si no habia turno
 *     abierto intentaba insertar turno_caja_id = 0 -> violacion de clave
 *     foranea -> el cobro NO se guardaba y el cliente veia un error SQL crudo.
 *
 *  2) EL COBRO AHORA TIENE METODO DE PAGO
 *     Si el cliente paga la cuota por transferencia, esa plata no entra al
 *     cajon. Antes todo se contaba como efectivo y ensuciaba el arqueo.
 *
 *  3) "VENCIDA" SE CALCULA, NO SE GUARDA
 *     Ya no hay UPDATE masivo que pise el estado 'parcial'.
 *
 *  4) Filtros, busqueda y vista por cliente.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/cuotas.php';

requierePermiso('cuotas');
$pdo = conectarDB();
$tituloPagina = 'Cuotas';

$turno = turnoActivo();

// ---------------------------------------------------------
// Registrar cobro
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

    // Post-Redirect-Get: F5 ya no duplica el cobro
    redirigir(APP_URL_BASE . '/modules/cuotas/index.php?' . http_build_query($_GET));
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// ---------------------------------------------------------
// Filtros
// ---------------------------------------------------------
$filtroEstado  = $_GET['estado'] ?? 'pendientes';   // pendientes | vencidas | todas
$filtroCliente = (int) ($_GET['cliente_id'] ?? 0);
$busqueda      = trim($_GET['q'] ?? '');

$where  = ["cu.estado != 'anulada'"];
$params = [];

if ($filtroEstado === 'pendientes') {
    $where[] = "cu.estado != 'pagada'";
} elseif ($filtroEstado === 'vencidas') {
    $where[] = sqlCuotaVencida('cu');
}

if ($filtroCliente) {
    $where[]  = 'cc.cliente_id = ?';
    $params[] = $filtroCliente;
}

if ($busqueda !== '') {
    $where[]  = 'cl.nombre LIKE ?';
    $params[] = "%$busqueda%";
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$cuotas = $pdo->prepare(
    "SELECT cu.*, cc.id AS cuenta_id, cc.cliente_id, cc.numero_cuotas, cc.anticipo,
            cl.nombre AS cliente, cl.telefono,
            v.numero_factura,
            (SELECT COUNT(*) FROM cuotas c2
              WHERE c2.cuenta_credito_id = cc.id AND c2.estado = 'pagada') AS pagadas_total
     FROM cuotas cu
     JOIN cuentas_credito cc ON cc.id = cu.cuenta_credito_id
     JOIN clientes cl        ON cl.id = cc.cliente_id
     JOIN ventas   v         ON v.id  = cc.venta_id
     $whereSQL
     ORDER BY cu.fecha_vencimiento ASC, cl.nombre"
);
$cuotas->execute($params);
$cuotas = $cuotas->fetchAll();

// Calcular el estado visual de cada una
foreach ($cuotas as &$c) {
    $c['saldo']  = saldoCuota($c);
    $c['visual'] = estadoCuota($c);
}
unset($c);

// ---------------------------------------------------------
// Agrupar las cuotas por cuenta de crédito.
// Cada cuenta = una venta a crédito = UNA fila en la lista.
// (Lucas Cabrera con 4 cuotas aparece una sola vez.)
// ---------------------------------------------------------
$grupos = [];
$ordenColor = ['verde' => 0, 'naranja' => 1, 'rojo' => 2];

foreach ($cuotas as $c) {
    $id = $c['cuenta_id'];

    if (!isset($grupos[$id])) {
        $grupos[$id] = [
            'cuenta_id'      => $c['cuenta_id'],
            'cliente'        => $c['cliente'],
            'telefono'       => $c['telefono'],
            'numero_factura' => $c['numero_factura'],
            'numero_cuotas'  => $c['numero_cuotas'],
            'pagadas_total'  => $c['pagadas_total'],
            'saldo_total'    => 0,
            'proxima'        => null,   // la cuota impaga más próxima a vencer
            'color'          => 'verde',
        ];
    }

    $grupos[$id]['saldo_total'] += $c['saldo'];

    // La "próxima cuota" es la impaga con vencimiento más cercano
    if ($c['saldo'] > 0) {
        $prox = $grupos[$id]['proxima'];
        if ($prox === null
            || strtotime($c['fecha_vencimiento']) < strtotime($prox['fecha_vencimiento'])) {
            $grupos[$id]['proxima'] = $c;
        }
    }

    // El color de la cuenta es el "peor" de sus cuotas (rojo > naranja > verde)
    if ($ordenColor[$c['visual']['color']] > $ordenColor[$grupos[$id]['color']]) {
        $grupos[$id]['color'] = $c['visual']['color'];
    }
}

// ---------------------------------------------------------
// Totales (siempre sobre TODO, no sobre el filtro)
// ---------------------------------------------------------
$kpi = $pdo->query(
    "SELECT
        COALESCE(SUM(cu.monto - cu.monto_pagado), 0) AS por_cobrar,
        COALESCE(SUM(CASE WHEN " . sqlCuotaVencida('cu') . "
                     THEN cu.monto - cu.monto_pagado ELSE 0 END), 0) AS vencido,
        COUNT(CASE WHEN " . sqlCuotaVencida('cu') . " THEN 1 END) AS cant_vencidas,
        COUNT(CASE WHEN cu.estado IN ('pendiente','parcial')
                    AND cu.fecha_vencimiento BETWEEN CURDATE()
                        AND DATE_ADD(CURDATE(), INTERVAL " . CUOTA_DIAS_PROXIMO_VENCER . " DAY)
                   THEN 1 END) AS cant_por_vencer
     FROM cuotas cu
     WHERE cu.estado IN ('pendiente','parcial')"
)->fetch();

$clientes = $pdo->query(
    "SELECT DISTINCT cl.id, cl.nombre
     FROM clientes cl
     JOIN cuentas_credito cc ON cc.cliente_id = cl.id
     ORDER BY cl.nombre"
)->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="print-header">
    <div class="ph-titulo">ARX PARFUMS — Cuotas por cobrar</div>
    <div class="ph-sub">Generado el <?= date('d/m/Y H:i') ?></div>
</div>

<div class="topbar">
    <div>
        <h1>Cuotas por cobrar</h1>
        <div class="topbar-sub">
            Verde: al día · Naranja: por vencer · Rojo: vencida
        </div>
    </div>
    <div class="topbar-acciones">
        <button class="btn btn-outline no-print" onclick="window.print()">⎙ Imprimir</button>
    </div>
</div>

<div class="main-area">

    <?php if ($flash): ?>
        <div class="alerta alerta-<?= $flash['tipo'] ?>"><?= htmlspecialchars($flash['texto']) ?></div>
    <?php endif; ?>

    <!-- KPIs -->
    <div class="grid-kpi">
        <div class="kpi-card">
            <div class="kpi-label">Total por cobrar</div>
            <div class="kpi-valor"><?= moneda($kpi['por_cobrar']) ?></div>
        </div>
        <div class="kpi-card" style="<?= $kpi['vencido'] > 0 ? 'border-color: rgba(196,86,74,.35);' : '' ?>">
            <div class="kpi-label">Vencido</div>
            <div class="kpi-valor <?= $kpi['vencido'] > 0 ? 'texto-rojo' : '' ?>">
                <?= moneda($kpi['vencido']) ?>
            </div>
            <div class="kpi-detalle"><?= (int) $kpi['cant_vencidas'] ?> cuota(s)</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Por vencer</div>
            <div class="kpi-valor"><?= (int) $kpi['cant_por_vencer'] ?></div>
            <div class="kpi-detalle">En los próximos <?= CUOTA_DIAS_PROXIMO_VENCER ?> días</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Mostrando</div>
            <div class="kpi-valor"><?= count($grupos) ?></div>
            <div class="kpi-detalle">cliente(s) con el filtro actual</div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="panel no-print">
        <div class="panel-body">
            <form method="GET" class="fila-4" style="align-items:end;">
                <div class="campo mt-0">
                    <label>Buscar cliente</label>
                    <input type="text" name="q" value="<?= htmlspecialchars($busqueda) ?>"
                           placeholder="Nombre del cliente...">
                </div>
                <div class="campo mt-0">
                    <label>Cliente</label>
                    <select name="cliente_id">
                        <option value="">Todos</option>
                        <?php foreach ($clientes as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $c['id'] == $filtroCliente ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo mt-0">
                    <label>Estado</label>
                    <select name="estado">
                        <option value="pendientes" <?= $filtroEstado === 'pendientes' ? 'selected' : '' ?>>Pendientes</option>
                        <option value="vencidas"   <?= $filtroEstado === 'vencidas'   ? 'selected' : '' ?>>Solo vencidas</option>
                        <option value="todas"      <?= $filtroEstado === 'todas'      ? 'selected' : '' ?>>Todas</option>
                    </select>
                </div>
                <div class="campo mt-0">
                    <button class="btn btn-outline w-full" style="justify-content:center;">Filtrar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla -->
    <div class="panel">
        <div class="panel-body" style="padding:0;">
            <table>
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>Deuda total</th>
                        <th>Próxima cuota</th>
                        <th>Vencimiento</th>
                        <th>Progreso</th>
                        <th>Estado</th>
                        <th class="no-print"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$cuotas): ?>
                        <tr><td colspan="7" class="texto-2" style="padding:24px; text-align:center;">
                            No hay cuotas con este filtro.
                        </td></tr>
                    <?php endif; ?>

                    <?php foreach ($grupos as $g):
                        $urlDetalle = APP_URL_BASE . '/modules/cuotas/detalle.php?cuenta_id=' . $g['cuenta_id'];
                        $prox = $g['proxima'];
                        $progreso = $g['numero_cuotas'] > 0
                            ? ($g['pagadas_total'] / $g['numero_cuotas']) * 100
                            : 0;
                        $etiqueta = $g['color'] === 'rojo'
                            ? 'Vencida'
                            : ($g['color'] === 'naranja' ? 'Por vencer' : 'Al día');
                    ?>
                    <tr>
                        <td>
                            <a href="<?= $urlDetalle ?>" class="texto-dorado" style="font-weight:600; text-decoration:none;">
                                <?= htmlspecialchars($g['cliente']) ?>
                            </a>
                            <?php if ($g['telefono']): ?>
                                <div class="texto-2" style="font-size:11px;">
                                    <?= htmlspecialchars($g['telefono']) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="nowrap">
                            <strong class="texto-rojo"><?= moneda($g['saldo_total']) ?></strong>
                            <div class="texto-2" style="font-size:11px;">
                                <?= htmlspecialchars($g['numero_factura']) ?>
                            </div>
                        </td>
                        <td class="nowrap">
                            <?php if ($prox): ?>
                                <strong><?= $prox['numero_cuota'] ?>/<?= $g['numero_cuotas'] ?></strong>
                            <?php else: ?>
                                <span class="texto-verde">Todo pagado</span>
                            <?php endif; ?>
                        </td>
                        <td class="nowrap">
                            <?= $prox ? date('d/m/Y', strtotime($prox['fecha_vencimiento'])) : '—' ?>
                        </td>
                        <td style="width:150px;">
                            <div class="texto-2" style="font-size:11px; margin-bottom:4px;">
                                <?= $g['pagadas_total'] ?>/<?= $g['numero_cuotas'] ?> pagadas
                            </div>
                            <div class="progreso-cuotas">
                                <div class="progreso-cuotas-relleno" style="width:<?= $progreso ?>%;"></div>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-<?= $g['color'] ?>">
                                <span class="punto punto-<?= $g['color'] ?>"></span>
                                <?= $etiqueta ?>
                            </span>
                        </td>
                        <td class="no-print nowrap">
                            <a href="<?= $urlDetalle ?>" class="btn btn-dorado btn-sm">Ver / Cobrar</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal de cobro -->
<div class="modal-overlay" id="modalCobro">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Registrar cobro</h3>
            <button class="modal-cerrar" onclick="cerrarModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p class="texto-2" style="margin-bottom:14px;">
                <strong id="cobroCliente" class="texto-dorado"></strong>
                · <span id="cobroCuota"></span>
            </p>

            <form method="POST" id="formCobro">
                <input type="hidden" name="accion" value="pagar_cuota">
                <input type="hidden" name="cuota_id" id="cobroCuotaId">

                <div class="campo">
                    <label>Saldo de la cuota: <span id="cobroSaldo" class="texto-rojo"></span></label>
                    <input type="number" name="monto_pago" id="cobroMonto"
                           step="1" min="1" required style="font-size:17px; padding:11px;">
                </div>

                <div class="campo">
                    <label>¿Con qué paga?</label>
                    <select name="metodo_pago" required>
                        <?php foreach (METODOS_PAGO as $cod => $nombre): ?>
                            <option value="<?= $cod ?>"><?= $nombre ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="texto-2" style="font-size:11.5px; margin-top:5px;">
                        Solo el efectivo entra al cajón. Tarjeta y transferencia se registran aparte.
                    </p>
                </div>

                <div class="campo">
                    <label>Nota (opcional)</label>
                    <input type="text" name="nota" placeholder="Ej: pagó la mitad, viene el viernes">
                </div>

                <div id="avisoParcial" class="alerta alerta-error"
                     style="display:none; font-size:12.5px; padding:10px 12px;">
                    Es un <strong>pago parcial</strong>. Va a quedar un saldo de
                    <strong id="saldoRestante"></strong> en esta cuota.
                </div>

                <button class="btn btn-dorado w-full" style="justify-content:center; margin-top:8px;">
                    Confirmar cobro
                </button>
            </form>
        </div>
    </div>
</div>

<script>
const modal = document.getElementById('modalCobro');
const inputMonto = document.getElementById('cobroMonto');
const avisoParcial = document.getElementById('avisoParcial');
let saldoActual = 0;

const fmt = (n) => 'Gs. ' + Math.round(n).toLocaleString('es-PY');

function abrirCobro(cuotaId, saldo, cliente, numeroCuota) {
    saldoActual = saldo;
    document.getElementById('cobroCuotaId').value = cuotaId;
    document.getElementById('cobroCliente').textContent = cliente;
    document.getElementById('cobroCuota').textContent = 'Cuota ' + numeroCuota;
    document.getElementById('cobroSaldo').textContent = fmt(saldo);

    inputMonto.value = saldo;   // por defecto cobra todo
    inputMonto.max = saldo;
    avisoParcial.style.display = 'none';

    modal.classList.add('activo');
    inputMonto.focus();
    inputMonto.select();
}

function cerrarModal() {
    modal.classList.remove('activo');
}

modal.addEventListener('click', function (e) {
    if (e.target === this) cerrarModal();
});

// Avisar cuando el cobro es parcial
inputMonto.addEventListener('input', function () {
    const monto = parseFloat(this.value) || 0;
    const resta = saldoActual - monto;

    if (monto > 0 && resta > 0) {
        document.getElementById('saldoRestante').textContent = fmt(resta);
        avisoParcial.style.display = 'block';
    } else {
        avisoParcial.style.display = 'none';
    }
});

// No dejar cobrar de mas
document.getElementById('formCobro').addEventListener('submit', function (e) {
    const monto = parseFloat(inputMonto.value) || 0;
    if (monto <= 0) {
        e.preventDefault();
        alert('El monto tiene que ser mayor a cero.');
    } else if (monto > saldoActual) {
        e.preventDefault();
        alert('El cobro no puede superar el saldo de la cuota (' + fmt(saldoActual) + ').');
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>