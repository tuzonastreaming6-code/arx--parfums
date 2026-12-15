<?php
/**
 * ARX PARFUMS - Logica de Contabilidad
 *
 * ==========================================================================
 * EL PROBLEMA DE FONDO QUE SE ARREGLA ACA
 * ==========================================================================
 *
 * El sistema mezclaba DOS formas distintas de contar plata, y las SUMABA:
 *
 *     $totalIngresos = $totalVentas + $totalCobros + $totalIngresosExtra;
 *
 * Una venta a credito de Gs. 1.000.000 se contaba como ingreso el dia de la
 * venta. Despues, cuando el cliente pagaba las cuotas, ESA MISMA PLATA se
 * volvia a contar como "cobro de cuota". Resultado: Gs. 2.000.000 de ingreso
 * por una venta de Gs. 1.000.000.
 *
 * Son dos preguntas distintas, y hay que responderlas por separado:
 *
 *   1) "¿CUANTO GANE?"  -> RESULTADO
 *      Ventas − costo de la mercaderia − gastos.
 *      La venta cuenta el dia que se hace, aunque te paguen en 3 meses.
 *      Es lo que le importa al dueño para saber si el negocio da o no da.
 *
 *   2) "¿CUANTA PLATA ENTRO?"  -> FLUJO DE CAJA
 *      Lo que efectivamente se cobro, menos lo que efectivamente se pago.
 *      Una venta a credito NO aparece hasta que el cliente pague.
 *      Es lo que le importa para saber si le alcanza para pagar el alquiler.
 *
 * Las dos son utiles. Sumarlas no tiene ningun sentido.
 * ==========================================================================
 */

require_once __DIR__ . '/caja.php';
require_once __DIR__ . '/cuotas.php';

// ---------------------------------------------------------
// Catalogos
// ---------------------------------------------------------

const CATEGORIAS_GASTO = [
    'alquiler'      => 'Alquiler',
    'luz'           => 'Luz',
    'agua'          => 'Agua',
    'internet'      => 'Internet / teléfono',
    'sueldos'       => 'Sueldos',
    'impuestos'     => 'Impuestos',
    'marketing'     => 'Marketing / publicidad',
    'transporte'    => 'Transporte / delivery',
    'mantenimiento' => 'Mantenimiento',
    'otros'         => 'Otros',
];

/**
 * Egresos de caja que NO son gastos del negocio.
 *
 * Un RETIRO de efectivo (llevar plata al banco o al bolsillo del dueño)
 * no es un gasto: la plata sigue siendo tuya, solo cambio de lugar.
 * Una ANULACION de cobro es una devolucion, no una perdida.
 * Un PAGO A PROVEEDOR ya se contabiliza como costo de la mercaderia cuando
 * esa mercaderia se vende — contarlo otra vez seria duplicarlo.
 *
 * Antes, los reportes contaban todo esto como perdida.
 */
const EGRESOS_QUE_NO_SON_GASTO = ['retiro', 'anulacion_cobro', 'proveedor'];

// ---------------------------------------------------------
// Registrar gastos e ingresos
// ---------------------------------------------------------

/**
 * Registra un gasto.
 *
 * Si el gasto se pago con plata de la caja, se genera el movimiento de caja
 * Y SE VINCULA. Asi el gasto existe UNA SOLA VEZ, aunque se vea en las dos
 * pantallas. Antes, cargarlo en Caja y en Contabilidad lo restaba dos veces.
 */
function registrarGasto(
    PDO $pdo,
    string $categoria,
    float $monto,
    string $descripcion,
    string $fecha,
    bool $pagadoDesdeCaja = true,
    string $metodoPago = 'efectivo'
): int {
    if ($monto <= 0) {
        throw new InvalidArgumentException('El monto del gasto tiene que ser mayor a cero.');
    }
    if (!array_key_exists($categoria, CATEGORIAS_GASTO)) {
        throw new InvalidArgumentException('Categoría de gasto no válida.');
    }

    $metodoPago = metodoPagoValido($metodoPago);

    $pdo->beginTransaction();

    try {
        $movimientoId = null;

        if ($pagadoDesdeCaja) {
            $turno = turnoActivo();
            if (!$turno) {
                throw new RuntimeException(
                    'Para cargar un gasto pagado desde la caja necesitás un turno abierto. '
                    . 'Si el gasto se pagó de otro lado (banco, bolsillo), destildá la casilla.'
                );
            }

            // La caja puede quedar en negativo: registramos el gasto igual
            // aunque no haya efectivo suficiente. El saldo negativo se muestra
            // en rojo en la pantalla de Caja.

            $movimientoId = registrarMovimientoCaja(
                $pdo,
                (int) $turno['id'],
                'egreso',
                CATEGORIAS_GASTO[$categoria] . ($descripcion ? ' · ' . $descripcion : ''),
                $monto,
                $metodoPago,
                $categoria,
                null,
                (int) $_SESSION['usuario_id']
            );
        }

        $stmt = $pdo->prepare(
            'INSERT INTO gastos (categoria, monto, metodo_pago, descripcion, usuario_id, caja_movimiento_id, fecha)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $categoria,
            $monto,
            $metodoPago,
            $descripcion ?: null,
            $_SESSION['usuario_id'] ?? null,
            $movimientoId,
            $fecha,
        ]);
        $gastoId = (int) $pdo->lastInsertId();

        registrarLog('crear', 'gastos', $gastoId,
            'Gasto: ' . $categoria . ' por ' . $monto . ($movimientoId ? ' (pagado de caja)' : ''));

        $pdo->commit();
        return $gastoId;

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Registra un ingreso que no viene de una venta.
 */
function registrarIngresoExtra(
    PDO $pdo,
    string $fuente,
    float $monto,
    string $descripcion,
    string $fecha,
    bool $entraACaja = true,
    string $metodoPago = 'efectivo'
): int {
    if ($monto <= 0) {
        throw new InvalidArgumentException('El monto tiene que ser mayor a cero.');
    }
    if (trim($fuente) === '') {
        throw new InvalidArgumentException('Escribí de dónde viene el ingreso.');
    }

    $metodoPago = metodoPagoValido($metodoPago);

    $pdo->beginTransaction();

    try {
        $movimientoId = null;

        if ($entraACaja) {
            $turno = turnoActivo();
            if (!$turno) {
                throw new RuntimeException(
                    'Para cargar un ingreso que entra a la caja necesitás un turno abierto.'
                );
            }

            $movimientoId = registrarMovimientoCaja(
                $pdo,
                (int) $turno['id'],
                'ingreso',
                $fuente . ($descripcion ? ' · ' . $descripcion : ''),
                $monto,
                $metodoPago,
                'ingreso_extra',
                null,
                (int) $_SESSION['usuario_id']
            );
        }

        $stmt = $pdo->prepare(
            'INSERT INTO ingresos_extra (fuente, monto, metodo_pago, descripcion, usuario_id, caja_movimiento_id, fecha)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $fuente,
            $monto,
            $metodoPago,
            $descripcion ?: null,
            $_SESSION['usuario_id'] ?? null,
            $movimientoId,
            $fecha,
        ]);
        $id = (int) $pdo->lastInsertId();

        registrarLog('crear', 'ingresos_extra', $id, 'Ingreso extra: ' . $fuente . ' por ' . $monto);

        $pdo->commit();
        return $id;

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Elimina un gasto y, si estaba pagado desde la caja, revierte el movimiento.
 *
 * Antes se hacia un DELETE seco por GET: el gasto desaparecia pero el egreso
 * de caja quedaba ahi, huerfano. La caja mostraba una salida de plata que ya
 * no correspondia a nada.
 */
function eliminarGasto(PDO $pdo, int $gastoId): void
{
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('SELECT * FROM gastos WHERE id = ? FOR UPDATE');
        $stmt->execute([$gastoId]);
        $gasto = $stmt->fetch();

        if (!$gasto) {
            throw new RuntimeException('El gasto no existe.');
        }

        // Si habia salido de la caja, hay que devolver la plata
        if ($gasto['caja_movimiento_id']) {
            $turno = turnoActivo();
            if (!$turno) {
                throw new RuntimeException(
                    'Este gasto se pagó desde la caja. Para eliminarlo necesitás un turno abierto '
                    . '(hay que devolver la plata al cajón).'
                );
            }

            registrarMovimientoCaja(
                $pdo,
                (int) $turno['id'],
                'ingreso',
                'Reversa de gasto eliminado: ' . CATEGORIAS_GASTO[$gasto['categoria']],
                (float) $gasto['monto'],
                $gasto['metodo_pago'],
                'reversa_gasto',
                null,
                (int) $_SESSION['usuario_id']
            );
        }

        $pdo->prepare('DELETE FROM gastos WHERE id = ?')->execute([$gastoId]);

        registrarLog('eliminar', 'gastos', $gastoId,
            'Gasto eliminado: ' . $gasto['categoria'] . ' por ' . $gasto['monto']);

        $pdo->commit();

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function eliminarIngresoExtra(PDO $pdo, int $id): void
{
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('SELECT * FROM ingresos_extra WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $ing = $stmt->fetch();

        if (!$ing) {
            throw new RuntimeException('El ingreso no existe.');
        }

        if ($ing['caja_movimiento_id']) {
            $turno = turnoActivo();
            if (!$turno) {
                throw new RuntimeException(
                    'Este ingreso entró a la caja. Para eliminarlo necesitás un turno abierto.'
                );
            }

            registrarMovimientoCaja(
                $pdo,
                (int) $turno['id'],
                'egreso',
                'Reversa de ingreso eliminado: ' . $ing['fuente'],
                (float) $ing['monto'],
                $ing['metodo_pago'],
                'reversa_ingreso',
                null,
                (int) $_SESSION['usuario_id']
            );
        }

        $pdo->prepare('DELETE FROM ingresos_extra WHERE id = ?')->execute([$id]);
        registrarLog('eliminar', 'ingresos_extra', $id, 'Ingreso eliminado: ' . $ing['fuente']);

        $pdo->commit();

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// =========================================================================
// LOS NUMEROS
// =========================================================================

/**
 * PREGUNTA 1: "¿Cuánto gané?"
 *
 * Ventas − costo de la mercadería − gastos + ingresos extra.
 *
 * La venta cuenta el día que se hace, aunque el cliente pague en 3 meses.
 * NO se suman los cobros de cuotas: esa plata YA se conto el dia de la venta.
 * Ese era el doble conteo.
 */
function resultadoPeriodo(PDO $pdo, string $desde, string $hasta): array
{
    // --- Ventas del periodo (incluye las de credito: son ventas igual) ---
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(total), 0) AS total,
                COALESCE(SUM(descuento), 0) AS descuentos,
                COUNT(*) AS cantidad
         FROM ventas
         WHERE DATE(fecha_hora) BETWEEN ? AND ? AND estado != 'anulada'"
    );
    $stmt->execute([$desde, $hasta]);
    $ventas = $stmt->fetch();

    // --- Costo de la mercaderia vendida ---
    // Usa vd.costo_unitario: el costo CONGELADO al momento de la venta.
    // Antes usaba productos.precio_costo (el ACTUAL): si subias el costo de un
    // perfume, cambiaba retroactivamente la ganancia de meses pasados.
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(vd.cantidad * vd.costo_unitario), 0)
         FROM venta_detalle vd
         JOIN ventas v ON v.id = vd.venta_id
         WHERE DATE(v.fecha_hora) BETWEEN ? AND ? AND v.estado != 'anulada'"
    );
    $stmt->execute([$desde, $hasta]);
    $costoMercaderia = (float) $stmt->fetchColumn();

    // --- Gastos ---
    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(monto), 0) FROM gastos WHERE fecha BETWEEN ? AND ?'
    );
    $stmt->execute([$desde, $hasta]);
    $gastos = (float) $stmt->fetchColumn();

    // --- Ingresos que no vienen de ventas ---
    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(monto), 0) FROM ingresos_extra WHERE fecha BETWEEN ? AND ?'
    );
    $stmt->execute([$desde, $hasta]);
    $ingresosExtra = (float) $stmt->fetchColumn();

    $ventasTotal   = (float) $ventas['total'];
    $gananciaBruta = $ventasTotal - $costoMercaderia;
    $resultadoNeto = $gananciaBruta + $ingresosExtra - $gastos;

    // Margen: de cada Gs. 100 vendidos, cuanto queda limpio
    $margenBruto = $ventasTotal > 0 ? ($gananciaBruta / $ventasTotal) * 100 : 0;
    $margenNeto  = $ventasTotal > 0 ? ($resultadoNeto / $ventasTotal) * 100 : 0;

    return [
        'ventas'           => $ventasTotal,
        'num_ventas'       => (int) $ventas['cantidad'],
        'descuentos'       => (float) $ventas['descuentos'],
        'costo_mercaderia' => $costoMercaderia,
        'ganancia_bruta'   => $gananciaBruta,
        'gastos'           => $gastos,
        'ingresos_extra'   => $ingresosExtra,
        'resultado_neto'   => $resultadoNeto,
        'margen_bruto'     => $margenBruto,
        'margen_neto'      => $margenNeto,
    ];
}

/**
 * PREGUNTA 2: "¿Cuánta plata entró de verdad?"
 *
 * Se lee de caja_movimientos, que es el registro real del dinero.
 * Una venta a credito NO aparece hasta que el cliente pague la cuota.
 */
function flujoPeriodo(PDO $pdo, string $desde, string $hasta): array
{
    $stmt = $pdo->prepare(
        "SELECT tipo, metodo_pago, categoria, COALESCE(SUM(monto), 0) AS total
         FROM caja_movimientos
         WHERE DATE(fecha_hora) BETWEEN ? AND ?
         GROUP BY tipo, metodo_pago, categoria"
    );
    $stmt->execute([$desde, $hasta]);
    $filas = $stmt->fetchAll();

    $entradas = array_fill_keys(array_keys(METODOS_PAGO), 0.0);
    $salidas  = array_fill_keys(array_keys(METODOS_PAGO), 0.0);
    $porConcepto = [];

    foreach ($filas as $f) {
        $monto = (float) $f['total'];
        $cat   = $f['categoria'] ?: 'otros';

        if ($f['tipo'] === 'ingreso') {
            $entradas[$f['metodo_pago']] += $monto;
            $porConcepto[$cat] = ($porConcepto[$cat] ?? 0) + $monto;
        } else {
            $salidas[$f['metodo_pago']] += $monto;
            $porConcepto[$cat] = ($porConcepto[$cat] ?? 0) - $monto;
        }
    }

    $totalEntradas = array_sum($entradas);
    $totalSalidas  = array_sum($salidas);

    return [
        'entradas'        => $entradas,
        'salidas'         => $salidas,
        'total_entradas'  => $totalEntradas,
        'total_salidas'   => $totalSalidas,
        'flujo_neto'      => $totalEntradas - $totalSalidas,
        'entrada_efectivo'=> $entradas['efectivo'],
        'por_concepto'    => $porConcepto,
    ];
}

/**
 * Plata que te deben: cuotas de crédito sin cobrar.
 *
 * Este numero es clave y no se mostraba en ningun lado. El dueño puede tener
 * un mes con "buena ganancia" y a la vez no tener un guarani en la mano
 * porque vendio todo a credito.
 */
function porCobrar(PDO $pdo): array
{
    $cuotas = (float) $pdo->query(
        "SELECT COALESCE(SUM(monto - monto_pagado), 0)
         FROM cuotas WHERE estado IN ('pendiente','parcial')"
    )->fetchColumn();

    $cuotasVencidas = (float) $pdo->query(
        "SELECT COALESCE(SUM(monto - monto_pagado), 0)
         FROM cuotas cu WHERE " . sqlCuotaVencida('cu')
    )->fetchColumn();

    return [
        'cuotas'          => $cuotas,
        'cuotas_vencidas' => $cuotasVencidas,
        'total'           => $cuotas,
    ];
}

/**
 * Plata que DEBES a los proveedores.
 */
function deudaProveedores(PDO $pdo): float
{
    return (float) $pdo->query(
        "SELECT COALESCE(SUM(total - monto_pagado), 0)
         FROM compras WHERE estado_pago != 'pagada'"
    )->fetchColumn();
}