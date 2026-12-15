<?php
/**
 * ARX PARFUMS - Caja (saldo acumulado + informe por fecha)
 *
 * Ya NO hay apertura/cierre de turno ni arqueo. La caja arranca en 0 y
 * acumula sola. Por detras existe una "caja general" siempre abierta
 * (turnoActivo() la crea sola) para que las ventas y movimientos tengan
 * donde engancharse, pero el usuario nunca la abre ni la cierra.
 *
 * Esta pantalla muestra:
 *   - El saldo acumulado (todo lo que entro menos todo lo que salio).
 *   - Un informe filtrable por fecha (desde / hasta) con el total por dia.
 *   - El registro de ingresos / egresos manuales.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/caja.php';
require_once __DIR__ . '/../../includes/contabilidad.php';

requierePermiso('caja');
$pdo = conectarDB();
$tituloPagina = 'Caja';

// Caja general permanente (turnoActivo la crea sola si no existe).
$turno   = turnoActivo();
$turnoId = (int) ($turno['id'] ?? 0);

/** Efectivo disponible en caja (global: todos los movimientos en efectivo). */
function efectivoEnCajaGlobal(PDO $pdo): float
{
    $stmt = $pdo->query(
        "SELECT COALESCE(SUM(CASE WHEN tipo='ingreso' THEN monto ELSE -monto END), 0)
         FROM caja_movimientos
         WHERE metodo_pago = 'efectivo'"
    );
    return (float) $stmt->fetchColumn();
}

// ---------------------------------------------------------
// Registrar movimiento (ingreso / egreso manual)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'movimiento') {

    $tipo      = ($_POST['tipo'] ?? '') === 'egreso' ? 'egreso' : 'ingreso';
    $metodo    = metodoPagoValido($_POST['metodo_pago'] ?? 'efectivo');
    $concepto  = trim($_POST['concepto'] ?? '');
    $categoria = trim($_POST['categoria'] ?? '');
    $monto     = (float) ($_POST['monto'] ?? 0);

    try {
        if ($concepto === '') {
            throw new InvalidArgumentException('Escribí un concepto para el movimiento.');
        }
        if ($monto <= 0) {
            throw new InvalidArgumentException('El monto tiene que ser mayor a cero.');
        }

        // La caja puede quedar en negativo: no bloqueamos el egreso aunque
        // no haya efectivo suficiente. El saldo negativo se ve en rojo.

        // Si el egreso es un GASTO del negocio (alquiler, luz, sueldos...),
        // va por Contabilidad (y de ahí baja a caja), así no se cuenta dos veces.
        $esGastoDelNegocio = ($tipo === 'egreso') && array_key_exists($categoria, CATEGORIAS_GASTO);

        if ($esGastoDelNegocio) {
            registrarGasto($pdo, $categoria, $monto, $concepto, date('Y-m-d'), true, $metodo);
        } else {
            $id = registrarMovimientoCaja(
                $pdo, $turnoId, $tipo, $concepto, $monto, $metodo, $categoria
            );
            registrarLog(
                'crear', 'caja_movimientos', $id,
                ucfirst($tipo) . ' (' . METODOS_PAGO[$metodo] . '): ' . $concepto . ' por ' . $monto
            );
        }

        $_SESSION['flash'] = ['tipo' => 'exito', 'texto' => 'Movimiento registrado correctamente.'];

    } catch (Throwable $e) {
        $_SESSION['flash'] = ['tipo' => 'error', 'texto' => $e->getMessage()];
    }

    // Post-Redirect-Get: evita que F5 duplique el movimiento
    redirigir(APP_URL_BASE . '/modules/caja/index.php');
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// ---------------------------------------------------------
// Saldo acumulado (global, desde siempre)
// ---------------------------------------------------------
$acum = $pdo->query(
    "SELECT
        COALESCE(SUM(CASE WHEN tipo='ingreso' THEN monto ELSE 0 END), 0) AS ingresos,
        COALESCE(SUM(CASE WHEN tipo='egreso'  THEN monto ELSE 0 END), 0) AS egresos
     FROM caja_movimientos"
)->fetch();

$saldoAcumulado = (float) $acum['ingresos'] - (float) $acum['egresos'];
$efectivoCaja   = efectivoEnCajaGlobal($pdo);
$otrosMedios    = $saldoAcumulado - $efectivoCaja;

// ---------------------------------------------------------
// Informe por fecha
// ---------------------------------------------------------
$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) $desde = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) $hasta = date('Y-m-d');

$stmt = $pdo->prepare(
    "SELECT DATE(fecha_hora) AS dia,
            COALESCE(SUM(CASE WHEN tipo='ingreso' THEN monto ELSE 0 END), 0) AS ingresos,
            COALESCE(SUM(CASE WHEN tipo='egreso'  THEN monto ELSE 0 END), 0) AS egresos,
            COUNT(*) AS cantidad
     FROM caja_movimientos
     WHERE DATE(fecha_hora) BETWEEN ? AND ?
     GROUP BY DATE(fecha_hora)
     ORDER BY dia DESC"
);
$stmt->execute([$desde, $hasta]);
$dias = $stmt->fetchAll();

$totIngresos = 0.0; $totEgresos = 0.0; $totCant = 0;
foreach ($dias as $d) {
    $totIngresos += (float) $d['ingresos'];
    $totEgresos  += (float) $d['egresos'];
    $totCant     += (int)   $d['cantidad'];
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Caja</h1>
        <div class="topbar-sub">Saldo acumulado del negocio</div>
    </div>
    <div class="topbar-acciones">
        <button class="btn btn-outline no-print" onclick="window.print()">⎙ Imprimir</button>
    </div>
</div>

<div class="main-area">

    <?php if ($flash): ?>
        <div class="alerta alerta-<?= $flash['tipo'] ?>"><?= htmlspecialchars($flash['texto']) ?></div>
    <?php endif; ?>

    <!-- ================= Saldos acumulados ================= -->
    <div class="grid-kpi">
        <div class="kpi-card" style="border-color: rgba(232,200,115,.35);">
            <div class="kpi-label">Saldo acumulado</div>
            <div class="kpi-valor" style="color:<?= $saldoAcumulado < 0 ? '#e05252' : '#e8c873' ?>;"><?= moneda($saldoAcumulado) ?></div>
            <div class="kpi-detalle">Todo lo que entró menos todo lo que salió</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Efectivo en caja</div>
            <div class="kpi-valor <?= $efectivoCaja < 0 ? 'texto-rojo' : 'texto-verde' ?>"><?= moneda($efectivoCaja) ?></div>
            <div class="kpi-detalle">Lo que debería haber en el cajón</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Otros medios</div>
            <div class="kpi-valor"><?= moneda($otrosMedios) ?></div>
            <div class="kpi-detalle">Tarjeta / transferencia (no está en el cajón)</div>
        </div>
    </div>

    <!-- ================= Filtro de fechas ================= -->
    <div class="panel no-print" style="margin-top:20px;">
        <div class="panel-body">
            <form method="GET" class="fila-2" style="align-items:flex-end; gap:16px;">
                <div class="campo">
                    <label>Desde</label>
                    <input type="date" name="desde" value="<?= htmlspecialchars($desde) ?>">
                </div>
                <div class="campo">
                    <label>Hasta</label>
                    <input type="date" name="hasta" value="<?= htmlspecialchars($hasta) ?>">
                </div>
                <div class="campo" style="flex:0 0 auto;">
                    <button class="btn btn-dorado">Consultar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= Informe por día ================= -->
    <div class="panel" style="margin-top:20px;">
        <div class="panel-header">
            <h3>Informe del <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></h3>
            <span class="texto-2" style="font-size:12px;"><?= count($dias) ?> día(s)</span>
        </div>
        <div class="panel-body" style="padding:0;">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th style="text-align:center;">Movimientos</th>
                        <th style="text-align:right;">Ingresos</th>
                        <th style="text-align:right;">Egresos</th>
                        <th style="text-align:right;">Saldo del día</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$dias): ?>
                        <tr><td colspan="5" class="texto-2" style="padding:24px; text-align:center;">
                            No hubo movimientos en este período.
                        </td></tr>
                    <?php endif; ?>

                    <?php foreach ($dias as $d):
                        $saldoDia = (float) $d['ingresos'] - (float) $d['egresos'];
                    ?>
                    <tr>
                        <td class="nowrap"><strong><?= date('d/m/Y', strtotime($d['dia'])) ?></strong></td>
                        <td style="text-align:center;"><?= (int) $d['cantidad'] ?></td>
                        <td class="nowrap" style="text-align:right;">
                            <span class="texto-verde"><?= moneda($d['ingresos']) ?></span>
                        </td>
                        <td class="nowrap" style="text-align:right;">
                            <span class="texto-rojo"><?= moneda($d['egresos']) ?></span>
                        </td>
                        <td class="nowrap" style="text-align:right;">
                            <strong class="<?= $saldoDia >= 0 ? 'texto-verde' : 'texto-rojo' ?>">
                                <?= moneda($saldoDia) ?>
                            </strong>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($dias): ?>
                <tfoot>
                    <tr style="border-top:2px solid rgba(255,255,255,.15);">
                        <td><strong>TOTAL</strong></td>
                        <td style="text-align:center;"><strong><?= $totCant ?></strong></td>
                        <td class="nowrap" style="text-align:right;">
                            <strong class="texto-verde"><?= moneda($totIngresos) ?></strong>
                        </td>
                        <td class="nowrap" style="text-align:right;">
                            <strong class="texto-rojo"><?= moneda($totEgresos) ?></strong>
                        </td>
                        <td class="nowrap" style="text-align:right;">
                            <strong class="<?= ($totIngresos - $totEgresos) >= 0 ? 'texto-verde' : 'texto-rojo' ?>">
                                <?= moneda($totIngresos - $totEgresos) ?>
                            </strong>
                        </td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <!-- ================= Registrar movimiento ================= -->
    <div class="panel no-print" style="margin-top:20px;">
        <div class="panel-header"><h3>Registrar movimiento</h3></div>
        <div class="panel-body">
            <form method="POST" id="formMov">
                <input type="hidden" name="accion" value="movimiento">

                <div class="fila-2">
                    <div class="campo">
                        <label>Tipo</label>
                        <select name="tipo" id="selTipo">
                            <option value="ingreso">Ingreso (entra plata)</option>
                            <option value="egreso">Egreso (sale plata)</option>
                        </select>
                    </div>
                    <div class="campo">
                        <label>Medio de pago</label>
                        <select name="metodo_pago" id="selMetodo">
                            <?php foreach (METODOS_PAGO as $cod => $nombre): ?>
                                <option value="<?= $cod ?>"><?= $nombre ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="campo">
                    <label>Categoría</label>
                    <select name="categoria" id="selCategoria"></select>
                </div>

                <div class="campo">
                    <label>Concepto</label>
                    <input type="text" name="concepto" placeholder="Ej: Pago de alquiler de agosto" required>
                </div>

                <div class="campo">
                    <label>Monto (Gs.)</label>
                    <input type="number" name="monto" min="1" step="1" required>
                </div>

                <button class="btn btn-dorado" style="width:100%; justify-content:center;">
                    Registrar movimiento
                </button>
            </form>
        </div>
    </div>

</div>

<script>
const CATEGORIAS = {
    ingreso: <?= json_encode(CATEGORIAS_INGRESO, JSON_UNESCAPED_UNICODE) ?>,
    egreso:  <?= json_encode(
        CATEGORIAS_GASTO + [
            'retiro'    => 'Retiro de efectivo (al banco / al dueño)',
            'proveedor' => 'Pago a proveedor',
        ],
        JSON_UNESCAPED_UNICODE
    ) ?>
};

const selTipo      = document.getElementById('selTipo');
const selCategoria = document.getElementById('selCategoria');

function cargarCategorias() {
    const opciones = CATEGORIAS[selTipo.value];
    selCategoria.innerHTML = '';
    for (const [codigo, nombre] of Object.entries(opciones)) {
        const op = document.createElement('option');
        op.value = codigo;
        op.textContent = nombre;
        selCategoria.appendChild(op);
    }
}

selTipo.addEventListener('change', cargarCategorias);
cargarCategorias();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>