<?php
/**
 * ARX PARFUMS - Logica compartida de Cuotas y Creditos
 *
 * Toda la matematica de las cuotas vive ACA.
 *
 * DECISION DE DISEÑO IMPORTANTE:
 * "Vencida" YA NO SE GUARDA en la base. Se CALCULA comparando la fecha
 * de vencimiento con la de hoy.
 *
 * Por que: antes habia un UPDATE masivo que ponia estado='vencida', y eso
 * PISABA el estado 'parcial'. Una cuota donde el cliente ya habia pagado la
 * mitad quedaba marcada solo como "vencida" y se perdia la informacion del
 * pago parcial. Ademas ese UPDATE solo corria si alguien entraba al modulo,
 * asi que el dashboard mostraba datos viejos.
 *
 * Ahora una cuota puede estar, al mismo tiempo, "parcial" Y "vencida".
 * Que es exactamente lo que pasa en la vida real.
 */

require_once __DIR__ . '/caja.php';

// ---------------------------------------------------------
// Estado de una cuota (calculado, no guardado)
// ---------------------------------------------------------

/**
 * Cuanto falta pagar de esta cuota.
 */
function saldoCuota(array $cuota): float
{
    return max(0, (float) $cuota['monto'] - (float) $cuota['monto_pagado']);
}

/**
 * Devuelve el estado visual de una cuota.
 *
 * @return array{color: string, etiqueta: string, vencida: bool, dias: int}
 */
function estadoCuota(array $cuota): array
{
    $saldo = saldoCuota($cuota);

    if ($cuota['estado'] === 'anulada') {
        return ['color' => 'gris', 'etiqueta' => 'Anulada', 'vencida' => false, 'dias' => 0];
    }

    if ($cuota['estado'] === 'pagada' || $saldo < 1) {
        return ['color' => 'verde', 'etiqueta' => 'Pagada', 'vencida' => false, 'dias' => 0];
    }

    // Dias que faltan para el vencimiento (negativo = ya vencio)
    $hoy  = new DateTime('today');
    $venc = new DateTime($cuota['fecha_vencimiento']);
    $dias = (int) $hoy->diff($venc)->format('%r%a');

    $parcial = ((float) $cuota['monto_pagado'] > 0) ? ' · parcial' : '';

    if ($dias < 0) {
        $atraso = abs($dias);
        return [
            'color'    => 'rojo',
            'etiqueta' => 'Vencida hace ' . $atraso . ' día' . ($atraso === 1 ? '' : 's') . $parcial,
            'vencida'  => true,
            'dias'     => $dias,
        ];
    }

    if ($dias <= CUOTA_DIAS_PROXIMO_VENCER) {
        $etiqueta = ($dias === 0) ? 'Vence hoy' : 'Vence en ' . $dias . ' día' . ($dias === 1 ? '' : 's');
        return ['color' => 'naranja', 'etiqueta' => $etiqueta . $parcial, 'vencida' => false, 'dias' => $dias];
    }

    return ['color' => 'verde', 'etiqueta' => 'Al día' . $parcial, 'vencida' => false, 'dias' => $dias];
}

/**
 * Condicion SQL reutilizable: cuotas que estan vencidas HOY.
 * Se usa en el dashboard y en los reportes.
 */
function sqlCuotaVencida(string $alias = 'cu'): string
{
    return "($alias.estado IN ('pendiente','parcial')
             AND $alias.fecha_vencimiento < CURDATE()
             AND ($alias.monto - $alias.monto_pagado) >= 1)";
}

// ---------------------------------------------------------
// Plan de cuotas
// ---------------------------------------------------------

/**
 * Arma el plan de cuotas de un credito.
 *
 * REDONDEO EN GUARANIES:
 * Antes hacia round($total / $n, 2) y generaba cuotas de "Gs. 333.333,33".
 * En guaranies no existen los centavos.
 *
 * Ahora las cuotas se redondean hacia arriba al millar, y la ULTIMA absorbe
 * la diferencia (queda igual o mas chica). Ejemplo con Gs. 1.000.000 en 3:
 *      334.000  +  334.000  +  332.000  =  1.000.000  exacto
 *
 * @param float $montoFinanciado  el total MENOS el anticipo
 * @return int  cantidad de cuotas creadas
 */
function generarPlanCuotas(
    PDO $pdo,
    int $cuentaId,
    float $montoFinanciado,
    int $numCuotas,
    int $diasCuota,
    ?string $fechaInicio = null
): int {
    $total = (int) round($montoFinanciado);

    if ($total <= 0) {
        throw new InvalidArgumentException('El monto a financiar tiene que ser mayor a cero.');
    }
    if ($numCuotas < 1) {
        throw new InvalidArgumentException('Tiene que haber al menos una cuota.');
    }

    // Cuota base: redondeada hacia arriba al millar
    $base = (int) (ceil(($total / $numCuotas) / 1000) * 1000);

    // Si al redondear las primeras cuotas se comen todo el monto,
    // caemos al reparto exacto sin redondeo.
    if ($base * ($numCuotas - 1) >= $total) {
        $base = intdiv($total, $numCuotas);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO cuotas (cuenta_credito_id, numero_cuota, monto, fecha_vencimiento)
         VALUES (?, ?, ?, DATE_ADD(?, INTERVAL ? DAY))'
    );

    $inicio    = $fechaInicio ?: date('Y-m-d');
    $acumulado = 0;

    for ($i = 1; $i <= $numCuotas; $i++) {
        // La ultima cuota absorbe el resto para que la suma cierre exacta
        $monto = ($i === $numCuotas) ? ($total - $acumulado) : $base;
        $acumulado += $monto;

        $stmt->execute([$cuentaId, $i, $monto, $inicio, $diasCuota * $i]);
    }

    return $numCuotas;
}

// ---------------------------------------------------------
// Resumen de una cuenta de credito
// ---------------------------------------------------------

function resumenCuenta(PDO $pdo, int $cuentaId): array
{
    $stmt = $pdo->prepare(
        'SELECT cc.*, cl.nombre AS cliente, cl.telefono,
                v.numero_factura, v.fecha_hora AS fecha_venta, v.estado AS estado_venta
         FROM cuentas_credito cc
         JOIN clientes cl ON cl.id = cc.cliente_id
         JOIN ventas   v  ON v.id  = cc.venta_id
         WHERE cc.id = ?'
    );
    $stmt->execute([$cuentaId]);
    $cuenta = $stmt->fetch();

    if (!$cuenta) {
        throw new RuntimeException('La cuenta de crédito no existe.');
    }

    $stmt = $pdo->prepare(
        'SELECT * FROM cuotas WHERE cuenta_credito_id = ? ORDER BY numero_cuota'
    );
    $stmt->execute([$cuentaId]);
    $cuotas = $stmt->fetchAll();

    $totalCuotas = 0.0;
    $totalPagado = 0.0;
    $pagadas     = 0;
    $vencidas    = 0;

    foreach ($cuotas as &$c) {
        if ($c['estado'] === 'anulada') {
            continue;
        }
        $c['saldo']  = saldoCuota($c);
        $c['visual'] = estadoCuota($c);

        $totalCuotas += (float) $c['monto'];
        $totalPagado += (float) $c['monto_pagado'];

        if ($c['visual']['etiqueta'] === 'Pagada') $pagadas++;
        if ($c['visual']['vencida'])               $vencidas++;
    }
    unset($c);

    // Historial de pagos (los anulados se muestran tachados, no se ocultan)
    $stmt = $pdo->prepare(
        "SELECT cp.*, cu.numero_cuota,
                u.nombre  AS usuario,
                ua.nombre AS anulado_por_nombre
         FROM cuota_pagos cp
         JOIN cuotas cu ON cu.id = cp.cuota_id
         LEFT JOIN usuarios u  ON u.id  = cp.usuario_id
         LEFT JOIN usuarios ua ON ua.id = cp.anulado_por
         WHERE cu.cuenta_credito_id = ?
         ORDER BY cp.id DESC"
    );
    $stmt->execute([$cuentaId]);
    $pagos = $stmt->fetchAll();

    return [
        'cuenta'        => $cuenta,
        'cuotas'        => $cuotas,
        'pagos'         => $pagos,
        'total_cuotas'  => $totalCuotas,
        'total_pagado'  => $totalPagado,
        'saldo'         => $totalCuotas - $totalPagado,
        'pagadas'       => $pagadas,
        'vencidas'      => $vencidas,
        'cantidad'      => count(array_filter($cuotas, fn($c) => $c['estado'] !== 'anulada')),
    ];
}

// ---------------------------------------------------------
// Cobrar una cuota
// ---------------------------------------------------------

/**
 * Registra el cobro de una cuota.
 *
 * QUE SE ARREGLO:
 *  - Antes NO se guardaba historial: solo se sumaba a monto_pagado. No se sabia
 *    quien cobro, cuando, ni se podia anular un error. Ahora cada cobro es una
 *    fila en cuota_pagos.
 *  - Antes, si no habia turno abierto, insertaba turno_caja_id = 0 y explotaba
 *    con una violacion de clave foranea (ese fue el famoso `if (false)`).
 *  - Antes, al pagar la ultima cuota la VENTA seguia figurando como "credito"
 *    para siempre. Ahora pasa a "pagada".
 *
 * @return array{pago_id:int, cuota_estado:string, cuenta_saldada:bool}
 */
function registrarPagoCuota(
    PDO $pdo,
    int $cuotaId,
    float $monto,
    string $metodoPago = 'efectivo',
    string $nota = ''
): array {
    $metodoPago = metodoPagoValido($metodoPago);
    $monto      = round($monto);

    if ($monto <= 0) {
        throw new InvalidArgumentException('El monto del cobro tiene que ser mayor a cero.');
    }

    // Para cobrar hace falta un turno de caja abierto: el cobro entra a la caja.
    $turno = turnoActivo();
    if (!$turno) {
        throw new RuntimeException(
            'No tenés un turno de caja abierto. Abrí un turno antes de cobrar una cuota.'
        );
    }
    $turnoId = (int) $turno['id'];

    $pdo->beginTransaction();

    try {
        // Bloquear la cuota: dos cobros simultaneos no pueden pisarse
        $stmt = $pdo->prepare(
            'SELECT cu.*, cc.id AS cuenta_id, cc.venta_id
             FROM cuotas cu
             JOIN cuentas_credito cc ON cc.id = cu.cuenta_credito_id
             WHERE cu.id = ? FOR UPDATE'
        );
        $stmt->execute([$cuotaId]);
        $cuota = $stmt->fetch();

        if (!$cuota) {
            throw new RuntimeException('La cuota no existe.');
        }
        if ($cuota['estado'] === 'anulada') {
            throw new RuntimeException('Esta cuota está anulada.');
        }

        $saldo = saldoCuota($cuota);
        if ($saldo < 1) {
            throw new RuntimeException('Esta cuota ya está pagada.');
        }
        if ($monto > $saldo + 0.5) {
            throw new InvalidArgumentException(
                'El cobro no puede superar el saldo de la cuota (' . moneda($saldo) . ').'
            );
        }

        // 1. Movimiento de caja (con el metodo de pago correcto: arregla el arqueo)
        $movimientoId = registrarMovimientoCaja(
            $pdo,
            $turnoId,
            'ingreso',
            'Cobro cuota ' . $cuota['numero_cuota'] . ' · crédito #' . $cuota['cuenta_id'],
            $monto,
            $metodoPago,
            'cobro_cuota',
            null,
            (int) $_SESSION['usuario_id']
        );

        // 2. Historial del cobro (esto antes NO existia)
        $stmt = $pdo->prepare(
            'INSERT INTO cuota_pagos
                (cuota_id, monto, metodo_pago, turno_caja_id, caja_movimiento_id, usuario_id, nota)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $cuotaId,
            $monto,
            $metodoPago,
            $turnoId,
            $movimientoId,
            $_SESSION['usuario_id'] ?? null,
            $nota ?: null,
        ]);
        $pagoId = (int) $pdo->lastInsertId();

        // 3. Actualizar la cuota
        $nuevoPagado = (float) $cuota['monto_pagado'] + $monto;
        $saldado     = ($nuevoPagado >= (float) $cuota['monto'] - 0.5);
        $nuevoEstado = $saldado ? 'pagada' : 'parcial';

        $stmt = $pdo->prepare(
            'UPDATE cuotas SET
                monto_pagado = ?,
                estado       = ?,
                fecha_pago   = CASE WHEN ? = 1 THEN NOW() ELSE fecha_pago END
             WHERE id = ?'
        );
        $stmt->execute([$nuevoPagado, $nuevoEstado, $saldado ? 1 : 0, $cuotaId]);

        // 4. Si ya no queda nada por cobrar, cerrar la cuenta Y LA VENTA
        $cuentaSaldada = cerrarCuentaSiCorresponde($pdo, (int) $cuota['cuenta_id']);

        registrarLog(
            'crear',
            'cuota_pagos',
            $pagoId,
            'Cobro de ' . moneda($monto) . ' (' . METODOS_PAGO[$metodoPago] . ') '
            . 'en cuota #' . $cuotaId . '. Estado: ' . $nuevoEstado
        );

        $pdo->commit();

        return [
            'pago_id'        => $pagoId,
            'cuota_estado'   => $nuevoEstado,
            'cuenta_saldada' => $cuentaSaldada,
        ];

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Anula un cobro mal cargado.
 *
 * Antes esto era IMPOSIBLE. Si el cajero se equivocaba y cargaba
 * Gs. 500.000 en vez de Gs. 50.000, no habia forma de corregirlo.
 *
 * El cobro no se borra: se marca como anulado (queda el rastro) y se genera
 * un movimiento de caja inverso en el turno ACTUAL.
 */
function anularPagoCuota(PDO $pdo, int $pagoId, string $motivo = ''): void
{
    $turno = turnoActivo();
    if (!$turno) {
        throw new RuntimeException(
            'Necesitás un turno de caja abierto para anular un cobro (hay que devolver la plata).'
        );
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'SELECT cp.*, cu.cuenta_credito_id, cu.numero_cuota
             FROM cuota_pagos cp
             JOIN cuotas cu ON cu.id = cp.cuota_id
             WHERE cp.id = ? FOR UPDATE'
        );
        $stmt->execute([$pagoId]);
        $pago = $stmt->fetch();

        if (!$pago) {
            throw new RuntimeException('El cobro no existe.');
        }
        if ((int) $pago['anulado'] === 1) {
            throw new RuntimeException('Este cobro ya fue anulado.');
        }

        // 1. Marcar el cobro como anulado (NO se borra: queda el rastro)
        $stmt = $pdo->prepare(
            'UPDATE cuota_pagos SET anulado = 1, anulado_por = ?, anulado_en = NOW(),
                    nota = CONCAT(COALESCE(nota, ""), ?)
             WHERE id = ?'
        );
        $stmt->execute([
            $_SESSION['usuario_id'] ?? null,
            $motivo ? ' | ANULADO: ' . $motivo : ' | ANULADO',
            $pagoId,
        ]);

        // 2. Movimiento de caja inverso, en el turno de HOY
        //    (el turno original puede estar cerrado hace semanas)
        registrarMovimientoCaja(
            $pdo,
            (int) $turno['id'],
            'egreso',
            'Anulación de cobro de cuota #' . $pago['cuota_id'],
            (float) $pago['monto'],
            $pago['metodo_pago'],
            'anulacion_cobro',
            null,
            (int) $_SESSION['usuario_id']
        );

        // 3. Recalcular la cuota sumando SOLO los pagos que siguen vivos
        $stmt = $pdo->prepare(
            'SELECT COALESCE(SUM(monto), 0) FROM cuota_pagos WHERE cuota_id = ? AND anulado = 0'
        );
        $stmt->execute([$pago['cuota_id']]);
        $pagadoReal = (float) $stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT monto FROM cuotas WHERE id = ?');
        $stmt->execute([$pago['cuota_id']]);
        $montoCuota = (float) $stmt->fetchColumn();

        if ($pagadoReal >= $montoCuota - 0.5) {
            $estado = 'pagada';
        } elseif ($pagadoReal > 0) {
            $estado = 'parcial';
        } else {
            $estado = 'pendiente';
        }

        $stmt = $pdo->prepare(
            'UPDATE cuotas SET monto_pagado = ?, estado = ?,
                    fecha_pago = CASE WHEN ? = "pagada" THEN fecha_pago ELSE NULL END
             WHERE id = ?'
        );
        $stmt->execute([$pagadoReal, $estado, $estado, $pago['cuota_id']]);

        // 4. La cuenta puede tener que REABRIRSE
        reabrirCuentaSiCorresponde($pdo, (int) $pago['cuenta_credito_id']);

        registrarLog(
            'anular',
            'cuota_pagos',
            $pagoId,
            'Cobro de ' . moneda($pago['monto']) . ' anulado. Motivo: ' . ($motivo ?: 'sin especificar')
        );

        $pdo->commit();

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// ---------------------------------------------------------
// Estado de la cuenta y de la venta
// ---------------------------------------------------------

/**
 * Si no queda saldo, marca la cuenta como pagada Y LA VENTA TAMBIEN.
 *
 * ESTE ERA UN BUG FEO: antes solo se actualizaba cuentas_credito. La venta
 * quedaba con estado 'credito' para siempre, incluso años despues de cobrada.
 * El historial de ventas mentia.
 */
function cerrarCuentaSiCorresponde(PDO $pdo, int $cuentaId): bool
{
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(monto - monto_pagado), 0)
         FROM cuotas
         WHERE cuenta_credito_id = ? AND estado != 'anulada'"
    );
    $stmt->execute([$cuentaId]);
    $saldo = (float) $stmt->fetchColumn();

    if ($saldo >= 1) {
        return false; // todavia debe
    }

    $pdo->prepare("UPDATE cuentas_credito SET estado = 'pagada' WHERE id = ?")
        ->execute([$cuentaId]);

    // >>> EL ARREGLO: cerrar tambien la venta <<<
    $pdo->prepare(
        "UPDATE ventas v
         JOIN cuentas_credito cc ON cc.venta_id = v.id
         SET v.estado = 'pagada'
         WHERE cc.id = ? AND v.estado = 'credito'"
    )->execute([$cuentaId]);

    return true;
}

/**
 * Si volvio a haber saldo (por una anulacion), reabre la cuenta y la venta.
 */
function reabrirCuentaSiCorresponde(PDO $pdo, int $cuentaId): void
{
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(monto - monto_pagado), 0)
         FROM cuotas
         WHERE cuenta_credito_id = ? AND estado != 'anulada'"
    );
    $stmt->execute([$cuentaId]);
    $saldo = (float) $stmt->fetchColumn();

    if ($saldo < 1) {
        return; // sigue saldada
    }

    $pdo->prepare("UPDATE cuentas_credito SET estado = 'activa' WHERE id = ? AND estado = 'pagada'")
        ->execute([$cuentaId]);

    $pdo->prepare(
        "UPDATE ventas v
         JOIN cuentas_credito cc ON cc.venta_id = v.id
         SET v.estado = 'credito'
         WHERE cc.id = ? AND v.estado = 'pagada' AND v.tipo_pago = 'credito'"
    )->execute([$cuentaId]);
}