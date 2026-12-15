<?php
/**
 * ARX PARFUMS - Logica compartida de Caja
 *
 * Toda la matematica del arqueo vive ACA, en un solo lugar.
 * Antes estaba copiada en index.php, cerrar_turno.php y resumen_turno.php,
 * cada una con su propia version (y por eso los numeros no coincidian).
 *
 * REGLA DE ORO DEL ARQUEO:
 *   En la caja fisica solo hay EFECTIVO.
 *   Una venta con tarjeta o transferencia SI es un ingreso del negocio,
 *   pero ese dinero NO esta en el cajon. Por eso se registra igual,
 *   pero NO se cuenta para el arqueo.
 */

// ---------------------------------------------------------
// Catalogos
// ---------------------------------------------------------

const METODOS_PAGO = [
    'efectivo'      => 'Efectivo',
    'tarjeta'       => 'Tarjeta',
    'transferencia' => 'Transferencia',
    'otro'          => 'Otro',
];

/** Categorias sugeridas para egresos de caja. */
const CATEGORIAS_EGRESO = [
    'retiro'         => 'Retiro de efectivo (al banco / al dueño)',
    'proveedor'      => 'Pago a proveedor',
    'alquiler'       => 'Alquiler',
    'servicios'      => 'Luz / agua / internet',
    'sueldos'        => 'Sueldos',
    'transporte'     => 'Transporte / delivery',
    'mantenimiento'  => 'Mantenimiento',
    'otros'          => 'Otros',
];

const CATEGORIAS_INGRESO = [
    'aporte'    => 'Aporte de efectivo a la caja',
    'venta'     => 'Venta',
    'cobro_cuota' => 'Cobro de cuota',
    'otros'     => 'Otros',
];

/**
 * Devuelve un metodo de pago valido. Si le mandan cualquier cosa,
 * cae en 'efectivo'. Nunca confiar en lo que llega del formulario.
 */
function metodoPagoValido($valor): string
{
    $valor = (string) $valor;
    return array_key_exists($valor, METODOS_PAGO) ? $valor : 'efectivo';
}

/**
 * Traduce el tipo de pago de una VENTA al metodo de pago de CAJA.
 * Las ventas a credito no generan movimiento de caja (no entro plata todavia).
 */
function metodoPagoDesdeVenta(string $tipoPago): ?string
{
    return match ($tipoPago) {
        'efectivo'      => 'efectivo',
        'tarjeta'       => 'tarjeta',
        'transferencia' => 'transferencia',
        default         => null, // credito: no hay movimiento de caja
    };
}

// ---------------------------------------------------------
// Registrar un movimiento de caja
// ---------------------------------------------------------

/**
 * Inserta un movimiento de caja. Punto unico de entrada:
 * todos los modulos (POS, cuotas, fiados, caja) deben pasar por aca.
 *
 * @return int  id del movimiento creado
 */
function registrarMovimientoCaja(
    PDO $pdo,
    int $turnoId,
    string $tipo,          // 'ingreso' | 'egreso'
    string $concepto,
    float $monto,
    string $metodoPago = 'efectivo',
    ?string $categoria = null,
    ?int $ventaId = null,
    ?int $usuarioId = null
): int {
    $tipo = ($tipo === 'egreso') ? 'egreso' : 'ingreso';

    if ($monto <= 0) {
        throw new InvalidArgumentException('El monto del movimiento debe ser mayor a cero.');
    }
    if ($turnoId <= 0) {
        throw new RuntimeException('No hay un turno de caja abierto. Abri un turno antes de registrar movimientos.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO caja_movimientos
            (turno_caja_id, tipo, metodo_pago, concepto, categoria, monto, venta_id, usuario_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $turnoId,
        $tipo,
        metodoPagoValido($metodoPago),
        $concepto,
        $categoria ?: null,
        $monto,
        $ventaId,
        $usuarioId ?? ($_SESSION['usuario_id'] ?? null),
    ]);

    return (int) $pdo->lastInsertId();
}

// ---------------------------------------------------------
// El arqueo
// ---------------------------------------------------------

/**
 * Calcula TODO el resumen de un turno.
 * Es la unica funcion que decide cuanto efectivo deberia haber en el cajon.
 *
 * Devuelve:
 *   turno              => fila de turnos_caja
 *   ingresos[metodo]   => monto ingresado por cada metodo
 *   egresos[metodo]    => monto egresado por cada metodo
 *   total_ingresos     => suma de todos los ingresos (incluye tarjeta/transf)
 *   total_egresos      => suma de todos los egresos
 *   efectivo_esperado  => LO QUE TIENE QUE HABER EN EL CAJON
 *   no_efectivo        => plata que entro pero no al cajon (tarjeta + transf + otro)
 *   ventas[]           => ventas del turno agrupadas por tipo de pago
 *   movimientos[]      => detalle de todos los movimientos
 */
function resumenTurno(PDO $pdo, int $turnoId): array
{
    $stmt = $pdo->prepare(
        'SELECT t.*, u.nombre AS usuario
         FROM turnos_caja t
         JOIN usuarios u ON u.id = t.usuario_id
         WHERE t.id = ?'
    );
    $stmt->execute([$turnoId]);
    $turno = $stmt->fetch();

    if (!$turno) {
        throw new RuntimeException('El turno de caja no existe.');
    }

    // Totales por tipo y metodo de pago
    $stmt = $pdo->prepare(
        "SELECT tipo, metodo_pago, COALESCE(SUM(monto), 0) AS total
         FROM caja_movimientos
         WHERE turno_caja_id = ?
         GROUP BY tipo, metodo_pago"
    );
    $stmt->execute([$turnoId]);

    $ingresos = array_fill_keys(array_keys(METODOS_PAGO), 0.0);
    $egresos  = array_fill_keys(array_keys(METODOS_PAGO), 0.0);

    foreach ($stmt->fetchAll() as $fila) {
        $metodo = $fila['metodo_pago'];
        if ($fila['tipo'] === 'ingreso') {
            $ingresos[$metodo] = (float) $fila['total'];
        } else {
            $egresos[$metodo] = (float) $fila['total'];
        }
    }

    // >>> ACA ESTA EL ARREGLO <<<
    // Solo el efectivo entra y sale del cajon fisico.
    $efectivoEsperado = (float) $turno['saldo_inicial']
                      + $ingresos['efectivo']
                      - $egresos['efectivo'];

    $noEfectivo = $ingresos['tarjeta'] + $ingresos['transferencia'] + $ingresos['otro'];

    // Ventas del turno, agrupadas por como pagaron
    $stmt = $pdo->prepare(
        "SELECT tipo_pago, COUNT(*) AS cantidad, COALESCE(SUM(total), 0) AS total
         FROM ventas
         WHERE turno_caja_id = ? AND estado != 'anulada'
         GROUP BY tipo_pago"
    );
    $stmt->execute([$turnoId]);
    $ventas = $stmt->fetchAll();

    // Detalle de movimientos
    $stmt = $pdo->prepare(
        'SELECT cm.*, u.nombre AS usuario
         FROM caja_movimientos cm
         LEFT JOIN usuarios u ON u.id = cm.usuario_id
         WHERE cm.turno_caja_id = ?
         ORDER BY cm.id DESC'
    );
    $stmt->execute([$turnoId]);
    $movimientos = $stmt->fetchAll();

    return [
        'turno'             => $turno,
        'ingresos'          => $ingresos,
        'egresos'           => $egresos,
        'total_ingresos'    => array_sum($ingresos),
        'total_egresos'     => array_sum($egresos),
        'efectivo_esperado' => $efectivoEsperado,
        'no_efectivo'       => $noEfectivo,
        'ventas'            => $ventas,
        'movimientos'       => $movimientos,
    ];
}

/**
 * Cierra un turno de caja de forma segura.
 *
 * Antes esto no tenia transaccion ni validacion: dos pestañas abiertas
 * o un doble clic pisaban el cierre. Ahora el turno se bloquea (FOR UPDATE)
 * y se verifica que siga abierto.
 *
 * @return array  el resumen con la diferencia calculada
 */
function cerrarTurno(PDO $pdo, int $turnoId, float $saldoDeclarado, string $notas = ''): array
{
    if ($saldoDeclarado < 0) {
        throw new InvalidArgumentException('El efectivo contado no puede ser negativo.');
    }

    $pdo->beginTransaction();

    try {
        // Bloquear la fila del turno: nadie mas lo puede cerrar al mismo tiempo
        $stmt = $pdo->prepare('SELECT * FROM turnos_caja WHERE id = ? FOR UPDATE');
        $stmt->execute([$turnoId]);
        $turno = $stmt->fetch();

        if (!$turno) {
            throw new RuntimeException('El turno no existe.');
        }
        if ($turno['estado'] === 'cerrado') {
            throw new RuntimeException('Este turno ya fue cerrado. Actualiza la pagina.');
        }

        $resumen    = resumenTurno($pdo, $turnoId);
        $esperado   = $resumen['efectivo_esperado'];
        $diferencia = $saldoDeclarado - $esperado;

        $stmt = $pdo->prepare(
            "UPDATE turnos_caja SET
                saldo_final_declarado = ?,
                saldo_final_calculado = ?,
                diferencia            = ?,
                estado                = 'cerrado',
                cerrado_en            = NOW(),
                notas_cierre          = ?
             WHERE id = ? AND estado = 'abierto'"
        );
        $stmt->execute([$saldoDeclarado, $esperado, $diferencia, $notas ?: null, $turnoId]);

        if ($stmt->rowCount() === 0) {
            throw new RuntimeException('No se pudo cerrar el turno (puede que otro usuario lo haya cerrado recien).');
        }

        registrarLog(
            'editar',
            'turnos_caja',
            $turnoId,
            'Cierre de turno. Esperado en efectivo: ' . $esperado
            . ' | Contado: ' . $saldoDeclarado
            . ' | Diferencia: ' . $diferencia
        );

        $pdo->commit();

        $resumen['saldo_declarado'] = $saldoDeclarado;
        $resumen['diferencia']      = $diferencia;
        return $resumen;

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Interpreta la diferencia del arqueo para mostrarla.
 * Devuelve [color, etiqueta].
 */
function interpretarDiferencia(float $diferencia): array
{
    if (abs($diferencia) < 1) {
        return ['verde', 'Cuadra exacto'];
    }
    return $diferencia > 0
        ? ['naranja', 'Sobrante']
        : ['rojo', 'Faltante'];
}
