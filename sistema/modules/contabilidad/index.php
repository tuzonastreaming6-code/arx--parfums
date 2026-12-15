<?php
/**
 * ARX PARFUMS - Contabilidad
 *
 * CAMBIOS DE LA FASE 3:
 *
 *  1) SE MATO EL DOBLE CONTEO
 *     Antes:  $totalIngresos = $totalVentas + $totalCobros + $totalIngresosExtra;
 *     Una venta a credito se contaba el dia de la venta, y OTRA VEZ cuando el
 *     cliente pagaba la cuota. Gs. 2.000.000 de ingreso por una venta de 1.000.000.
 *
 *  2) LA "GANANCIA" AHORA RESTA EL COSTO DE LA MERCADERIA
 *     Antes: ingresos − gastos fijos. Eso no es ganancia, es otra cosa.
 *     Si comprabas un perfume a 500.000 y lo vendias a 1.000.000, el sistema
 *     decia que ganaste 1.000.000.
 *
 *  3) SE SEPARAN DOS PREGUNTAS DISTINTAS
 *     "¿Cuanto gane?" (resultado) y "¿Cuanta plata entro?" (flujo de caja).
 *     Sumarlas nunca tuvo sentido.
 *
 *  4) UN GASTO SE CARGA UNA SOLA VEZ
 *     Si lo pagaste de la caja, el sistema genera el egreso solo y lo vincula.
 *     Antes, cargarlo en Caja y en Contabilidad lo restaba dos veces.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/contabilidad.php';

requierePermiso('contabilidad');
$pdo = conectarDB();
$tituloPagina = 'Contabilidad';

$mes   = $_GET['mes'] ?? date('Y-m');
$desde = $mes . '-01';
$hasta = date('Y-m-t', strtotime($desde));

$turno = turnoActivo();

// ---------------------------------------------------------
// Acciones
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'gasto') {
            registrarGasto(
                $pdo,
                $_POST['categoria'] ?? '',
                (float) ($_POST['monto'] ?? 0),
                trim($_POST['descripcion'] ?? ''),
                $_POST['fecha'] ?? date('Y-m-d'),
                isset($_POST['desde_caja']),
                $_POST['metodo_pago'] ?? 'efectivo'
            );
            $_SESSION['flash'] = ['tipo' => 'exito', 'texto' => 'Gasto registrado.'];

        } elseif ($accion === 'ingreso') {
            registrarIngresoExtra(
                $pdo,
                trim($_POST['fuente'] ?? ''),
                (float) ($_POST['monto'] ?? 0),
                trim($_POST['descripcion'] ?? ''),
                $_POST['fecha'] ?? date('Y-m-d'),
                isset($_POST['desde_caja']),
                $_POST['metodo_pago'] ?? 'efectivo'
            );
            $_SESSION['flash'] = ['tipo' => 'exito', 'texto' => 'Ingreso registrado.'];

        } elseif ($accion === 'del_gasto') {
            eliminarGasto($pdo, (int) $_POST['id']);
            $_SESSION['flash'] = ['tipo' => 'exito', 'texto' => 'Gasto eliminado.'];

        } elseif ($accion === 'del_ingreso') {
            eliminarIngresoExtra($pdo, (int) $_POST['id']);
            $_SESSION['flash'] = ['tipo' => 'exito', 'texto' => 'Ingreso eliminado.'];
        }

    } catch (Throwable $e) {
        $_SESSION['flash'] = ['tipo' => 'error', 'texto' => $e->getMessage()];
    }

    // Post-Redirect-Get: F5 ya no duplica nada
    redirigir(APP_URL_BASE . '/modules/contabilidad/index.php?mes=' . $mes);
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// ---------------------------------------------------------
// Los numeros
// ---------------------------------------------------------
$res    = resultadoPeriodo($pdo, $desde, $hasta);
$flujo  = flujoPeriodo($pdo, $desde, $hasta);
$deben  = porCobrar($pdo);
$debemos = deudaProveedores($pdo);

$gastos = $pdo->prepare(
    'SELECT * FROM gastos WHERE fecha BETWEEN ? AND ? ORDER BY fecha DESC, id DESC'
);
$gastos->execute([$desde, $hasta]);
$gastos = $gastos->fetchAll();

$ingresos = $pdo->prepare(
    'SELECT * FROM ingresos_extra WHERE fecha BETWEEN ? AND ? ORDER BY fecha DESC, id DESC'
);
$ingresos->execute([$desde, $hasta]);
$ingresos = $ingresos->fetchAll();

// Gastos por categoria (para el grafico)
$porCategoria = [];
foreach ($gastos as $g) {
    $porCategoria[$g['categoria']] = ($porCategoria[$g['categoria']] ?? 0) + (float) $g['monto'];
}
arsort($porCategoria);
$maxCategoria = $porCategoria ? max($porCategoria) : 1;

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="print-header">
    <div class="ph-titulo">ARX PARFUMS — Contabilidad</div>
    <div class="ph-sub">
        <?= date('m/Y', strtotime($desde)) ?>
        · Generado el <?= date('d/m/Y H:i') ?>
    </div>
</div>

<div class="topbar">
    <div>
        <h1>Contabilidad</h1>
        <div class="topbar-sub"><?= date('m/Y', strtotime($desde)) ?></div>
    </div>
    <div class="topbar-acciones no-print">
        <form method="GET" style="display:flex; gap:8px;">
            <input type="month" name="mes" value="<?= htmlspecialchars($mes) ?>">
            <button class="btn btn-outline">Ver</button>
        </form>
        <button class="btn btn-outline" onclick="window.print()">⎙ Imprimir</button>
    </div>
</div>

<div class="main-area">

    <?php if ($flash): ?>
        <div class="alerta alerta-<?= $flash['tipo'] ?>"><?= htmlspecialchars($flash['texto']) ?></div>
    <?php endif; ?>

    <!-- ==================================================================
         PREGUNTA 1: ¿CUÁNTO GANÉ?
         ================================================================== -->
    <div class="panel">
        <div class="panel-header">
            <h3>¿Cuánto ganaste este mes?</h3>
            <span class="texto-2" style="font-size:12px;">
                Las ventas cuentan el día que se hacen, aunque te paguen después
            </span>
        </div>
        <div class="panel-body">

            <table style="width:100%;">
                <tbody>
                    <tr>
                        <td>Ventas del mes</td>
                        <td class="texto-2"><?= $res['num_ventas'] ?> venta(s)</td>
                        <td style="text-align:right;"><?= moneda($res['ventas']) ?></td>
                    </tr>
                    <tr>
                        <td>− Costo de la mercadería vendida</td>
                        <td class="texto-2" style="font-size:12px;">lo que te costó a vos</td>
                        <td style="text-align:right;" class="texto-rojo">
                            − <?= moneda($res['costo_mercaderia']) ?>
                        </td>
                    </tr>
                    <tr style="border-top:1px solid #2a2a2a;">
                        <td><strong>Ganancia bruta</strong></td>
                        <td class="texto-2" style="font-size:12px;">
                            margen <?= number_format($res['margen_bruto'], 1) ?>%
                        </td>
                        <td style="text-align:right;">
                            <strong><?= moneda($res['ganancia_bruta']) ?></strong>
                        </td>
                    </tr>

                    <?php if ($res['ingresos_extra'] > 0): ?>
                    <tr>
                        <td>+ Otros ingresos</td>
                        <td></td>
                        <td style="text-align:right;" class="texto-verde">
                            + <?= moneda($res['ingresos_extra']) ?>
                        </td>
                    </tr>
                    <?php endif; ?>

                    <tr>
                        <td>− Gastos del mes</td>
                        <td class="texto-2" style="font-size:12px;">alquiler, luz, sueldos...</td>
                        <td style="text-align:right;" class="texto-rojo">
                            − <?= moneda($res['gastos']) ?>
                        </td>
                    </tr>

                    <tr style="border-top:2px solid #2a2a2a;">
                        <td><strong style="font-size:15px;">GANANCIA NETA</strong></td>
                        <td class="texto-2" style="font-size:12px;">
                            margen <?= number_format($res['margen_neto'], 1) ?>%
                        </td>
                        <td style="text-align:right;">
                            <strong style="font-size:19px;"
                                    class="<?= $res['resultado_neto'] >= 0 ? 'texto-verde' : 'texto-rojo' ?>">
                                <?= moneda($res['resultado_neto']) ?>
                            </strong>
                        </td>
                    </tr>
                </tbody>
            </table>

            <?php if ($res['resultado_neto'] < 0): ?>
                <div class="alerta alerta-error" style="margin-top:16px; margin-bottom:0;">
                    <strong>Este mes el negocio dio pérdida.</strong>
                    Los gastos y el costo de la mercadería se comieron toda la venta.
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- ==================================================================
         PREGUNTA 2: ¿CUÁNTA PLATA ENTRÓ?
         ================================================================== -->
    <div class="pos-layout" style="grid-template-columns: 1fr 1fr; margin-top:20px;">

        <div class="panel">
            <div class="panel-header">
                <h3>¿Cuánta plata entró de verdad?</h3>
            </div>
            <div class="panel-body">
                <p class="texto-2" style="font-size:12.5px; margin-bottom:14px; line-height:1.6;">
                    Esto es distinto de la ganancia. Una venta a crédito
                    <strong>no aparece acá</strong> hasta que el cliente pague la cuota.
                </p>

                <table style="width:100%;">
                    <tbody>
                        <tr>
                            <td>Entró</td>
                            <td style="text-align:right;" class="texto-verde">
                                + <?= moneda($flujo['total_entradas']) ?>
                            </td>
                        </tr>
                        <tr>
                            <td>Salió</td>
                            <td style="text-align:right;" class="texto-rojo">
                                − <?= moneda($flujo['total_salidas']) ?>
                            </td>
                        </tr>
                        <tr style="border-top:2px solid #2a2a2a;">
                            <td><strong>Flujo neto</strong></td>
                            <td style="text-align:right;">
                                <strong class="<?= $flujo['flujo_neto'] >= 0 ? 'texto-verde' : 'texto-rojo' ?>"
                                        style="font-size:16px;">
                                    <?= moneda($flujo['flujo_neto']) ?>
                                </strong>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div style="margin-top:18px; padding-top:14px; border-top:1px solid #232323;">
                    <div class="texto-2" style="font-size:11px; text-transform:uppercase;
                         letter-spacing:1px; margin-bottom:8px;">Entradas por medio de pago</div>
                    <table style="width:100%;">
                        <tbody>
                            <?php foreach (METODOS_PAGO as $cod => $nombre):
                                if ($flujo['entradas'][$cod] == 0) continue; ?>
                            <tr>
                                <td>
                                    <?= $nombre ?>
                                    <?php if ($cod === 'efectivo'): ?>
                                        <span class="badge badge-verde" style="margin-left:6px;">al cajón</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align:right;"><?= moneda($flujo['entradas'][$cod]) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Plata en la calle -->
        <div class="panel">
            <div class="panel-header">
                <h3>Plata en la calle</h3>
            </div>
            <div class="panel-body">
                <p class="texto-2" style="font-size:12.5px; margin-bottom:14px; line-height:1.6;">
                    Podés tener un mes con buena ganancia y a la vez no tener un guaraní
                    en la mano, porque vendiste todo a crédito.
                </p>

                <table style="width:100%;">
                    <tbody>
                        <tr>
                            <td>Te deben en cuotas</td>
                            <td style="text-align:right;"><?= moneda($deben['cuotas']) ?></td>
                        </tr>
                        <?php if ($deben['cuotas_vencidas'] > 0): ?>
                        <tr>
                            <td class="texto-rojo" style="padding-left:16px; font-size:13px;">
                                ↳ ya vencido
                            </td>
                            <td style="text-align:right;" class="texto-rojo">
                                <?= moneda($deben['cuotas_vencidas']) ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                        
                        <tr style="border-top:1px solid #2a2a2a;">
                            <td><strong>Total por cobrar</strong></td>
                            <td style="text-align:right;">
                                <strong class="texto-dorado"><?= moneda($deben['total']) ?></strong>
                            </td>
                        </tr>
                        <tr style="border-top:2px solid #2a2a2a;">
                            <td>Vos debés a proveedores</td>
                            <td style="text-align:right;" class="texto-rojo">
                                <?= moneda($debemos) ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Posición neta</strong></td>
                            <td style="text-align:right;">
                                <strong class="<?= ($deben['total'] - $debemos) >= 0 ? 'texto-verde' : 'texto-rojo' ?>">
                                    <?= moneda($deben['total'] - $debemos) ?>
                                </strong>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- ==================================================================
         CARGAR GASTOS E INGRESOS
         ================================================================== -->
    <div class="pos-layout" style="grid-template-columns: 1fr 1fr; margin-top:20px;">

        <!-- Gasto -->
        <div class="panel no-print">
            <div class="panel-header"><h3>Cargar un gasto</h3></div>
            <div class="panel-body">
                <form method="POST">
                    <input type="hidden" name="accion" value="gasto">

                    <div class="fila-2">
                        <div class="campo">
                            <label>Categoría</label>
                            <select name="categoria" required>
                                <?php foreach (CATEGORIAS_GASTO as $cod => $nombre): ?>
                                    <option value="<?= $cod ?>"><?= $nombre ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="campo">
                            <label>Monto (Gs.)</label>
                            <input type="number" name="monto" min="1" step="1" required>
                        </div>
                    </div>

                    <div class="campo">
                        <label>Descripción</label>
                        <input type="text" name="descripcion" placeholder="Ej: alquiler de agosto">
                    </div>

                    <div class="campo">
                        <label>Fecha</label>
                        <input type="date" name="fecha" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <!-- ESTO ES LO QUE MATA EL DOBLE CONTEO -->
                    <div style="background:#1b1b1b; border:1px solid #2a2a2a; border-radius:8px;
                                padding:12px 14px; margin-bottom:14px;">
                        <label style="display:flex; align-items:center; gap:9px; cursor:pointer; margin:0;">
                            <input type="checkbox" name="desde_caja" id="gastoDesdeCaja" checked
                                   style="width:auto; margin:0;">
                            <span style="font-size:13.5px;">Lo pagué con plata de la caja</span>
                        </label>

                        <div id="gastoMetodo" style="margin-top:10px;">
                            <select name="metodo_pago">
                                <?php foreach (METODOS_PAGO as $cod => $nombre): ?>
                                    <option value="<?= $cod ?>"><?= $nombre ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <p class="texto-2" style="font-size:11.5px; margin:9px 0 0; line-height:1.5;">
                            Si está tildado, el sistema genera el egreso de caja solo.
                            <strong>No lo cargues también en Caja</strong> — se contaría dos veces.
                            Destildalo si lo pagaste de otro lado (banco, tu bolsillo).
                        </p>
                    </div>

                    <?php if (!$turno): ?>
                        <div class="alerta alerta-error" style="font-size:12.5px; padding:10px 12px;">
                            No tenés turno de caja abierto. Podés cargar el gasto igual,
                            pero destildá la casilla de arriba.
                        </div>
                    <?php endif; ?>

                    <button class="btn btn-dorado w-full" style="justify-content:center;">
                        Registrar gasto
                    </button>
                </form>
            </div>
        </div>

        <!-- Ingreso extra -->
        <div class="panel no-print">
            <div class="panel-header"><h3>Cargar un ingreso extra</h3></div>
            <div class="panel-body">
                <form method="POST">
                    <input type="hidden" name="accion" value="ingreso">

                    <div class="fila-2">
                        <div class="campo">
                            <label>¿De dónde viene?</label>
                            <input type="text" name="fuente" required
                                   placeholder="Ej: venta de una vitrina">
                        </div>
                        <div class="campo">
                            <label>Monto (Gs.)</label>
                            <input type="number" name="monto" min="1" step="1" required>
                        </div>
                    </div>

                    <div class="campo">
                        <label>Descripción</label>
                        <input type="text" name="descripcion" placeholder="Opcional">
                    </div>

                    <div class="campo">
                        <label>Fecha</label>
                        <input type="date" name="fecha" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div style="background:#1b1b1b; border:1px solid #2a2a2a; border-radius:8px;
                                padding:12px 14px; margin-bottom:14px;">
                        <label style="display:flex; align-items:center; gap:9px; cursor:pointer; margin:0;">
                            <input type="checkbox" name="desde_caja" checked style="width:auto; margin:0;">
                            <span style="font-size:13.5px;">Esta plata entró a la caja</span>
                        </label>
                        <div style="margin-top:10px;">
                            <select name="metodo_pago">
                                <?php foreach (METODOS_PAGO as $cod => $nombre): ?>
                                    <option value="<?= $cod ?>"><?= $nombre ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <button class="btn btn-dorado w-full" style="justify-content:center;">
                        Registrar ingreso
                    </button>
                </form>
            </div>
        </div>

    </div>

    <!-- ==================================================================
         LISTADOS
         ================================================================== -->

    <?php if ($porCategoria): ?>
    <div class="panel" style="margin-top:20px;">
        <div class="panel-header"><h3>En qué se te va la plata</h3></div>
        <div class="panel-body">
            <?php foreach ($porCategoria as $cat => $monto):
                $pct = $maxCategoria > 0 ? ($monto / $maxCategoria) * 100 : 0;
                $pctTotal = $res['gastos'] > 0 ? ($monto / $res['gastos']) * 100 : 0;
            ?>
            <div style="margin-bottom:12px;">
                <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:5px;">
                    <span><?= CATEGORIAS_GASTO[$cat] ?? ucfirst($cat) ?></span>
                    <span>
                        <strong><?= moneda($monto) ?></strong>
                        <span class="texto-2" style="font-size:11.5px;">
                            (<?= number_format($pctTotal, 0) ?>%)
                        </span>
                    </span>
                </div>
                <div class="progreso-cuotas">
                    <div class="progreso-cuotas-relleno" style="width:<?= $pct ?>%;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="pos-layout" style="grid-template-columns: 1fr 1fr; margin-top:20px;">

        <div class="panel">
            <div class="panel-header">
                <h3>Gastos del mes</h3>
                <strong class="texto-rojo"><?= moneda($res['gastos']) ?></strong>
            </div>
            <div class="panel-body" style="padding:0;">
                <table>
                    <thead>
                        <tr><th>Fecha</th><th>Categoría</th><th>Monto</th><th class="no-print"></th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$gastos): ?>
                            <tr><td colspan="4" class="texto-2" style="padding:20px; text-align:center;">
                                Sin gastos este mes.
                            </td></tr>
                        <?php endif; ?>

                        <?php foreach ($gastos as $g): ?>
                        <tr>
                            <td class="nowrap"><?= date('d/m', strtotime($g['fecha'])) ?></td>
                            <td>
                                <?= CATEGORIAS_GASTO[$g['categoria']] ?? ucfirst($g['categoria']) ?>
                                <?php if ($g['descripcion']): ?>
                                    <div class="texto-2" style="font-size:11px;">
                                        <?= htmlspecialchars($g['descripcion']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($g['caja_movimiento_id']): ?>
                                    <span class="badge badge-gris" style="font-size:10px;">salió de caja</span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap texto-rojo"><?= moneda($g['monto']) ?></td>
                            <td class="no-print">
                                <form method="POST" style="display:inline;"
                                      onsubmit="return confirm('¿Eliminar este gasto?<?= $g['caja_movimiento_id'] ? ' La plata vuelve a la caja.' : '' ?>')">
                                    <input type="hidden" name="accion" value="del_gasto">
                                    <input type="hidden" name="id" value="<?= $g['id'] ?>">
                                    <button class="btn btn-outline btn-sm">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <h3>Ingresos extra</h3>
                <strong class="texto-verde"><?= moneda($res['ingresos_extra']) ?></strong>
            </div>
            <div class="panel-body" style="padding:0;">
                <table>
                    <thead>
                        <tr><th>Fecha</th><th>Fuente</th><th>Monto</th><th class="no-print"></th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$ingresos): ?>
                            <tr><td colspan="4" class="texto-2" style="padding:20px; text-align:center;">
                                Sin ingresos extra este mes.
                            </td></tr>
                        <?php endif; ?>

                        <?php foreach ($ingresos as $i): ?>
                        <tr>
                            <td class="nowrap"><?= date('d/m', strtotime($i['fecha'])) ?></td>
                            <td>
                                <?= htmlspecialchars($i['fuente']) ?>
                                <?php if ($i['caja_movimiento_id']): ?>
                                    <span class="badge badge-gris" style="font-size:10px;">entró a caja</span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap texto-verde"><?= moneda($i['monto']) ?></td>
                            <td class="no-print">
                                <form method="POST" style="display:inline;"
                                      onsubmit="return confirm('¿Eliminar este ingreso?')">
                                    <input type="hidden" name="accion" value="del_ingreso">
                                    <input type="hidden" name="id" value="<?= $i['id'] ?>">
                                    <button class="btn btn-outline btn-sm">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
// El selector de medio de pago solo tiene sentido si salió de la caja
const chk = document.getElementById('gastoDesdeCaja');
const met = document.getElementById('gastoMetodo');
if (chk && met) {
    chk.addEventListener('change', () => {
        met.style.display = chk.checked ? 'block' : 'none';
    });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>