<?php
/**
 * ARX PARFUMS - Guardar venta (POS)
 *
 * Incluye: turno obligatorio, metodo de pago en caja, costo congelado,
 * kardex de variantes correcto, validacion de precios contra la base,
 * y PRECIO EN CUOTAS (el cajero puede subir el precio al vender a credito).
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/caja.php';
require_once __DIR__ . '/../includes/cuotas.php';

header('Content-Type: application/json; charset=utf-8');

/** Responde en JSON y corta. */
function responder(array $datos): never
{
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------------------------------------------------------
// 1. Sesion y permisos
// ---------------------------------------------------------
if (empty($_SESSION['usuario_id'])) {
    responder(['ok' => false, 'error' => 'Tu sesión venció. Volvé a iniciar sesión.']);
}

if (!puedeVer('ventas')) {
    responder(['ok' => false, 'error' => 'Tu rol no tiene permiso para registrar ventas.']);
}

// ---------------------------------------------------------
// 2. Turno de caja: OBLIGATORIO
// ---------------------------------------------------------
$turno = turnoActivo();
if (!$turno) {
    responder([
        'ok'    => false,
        'error' => 'No tenés un turno de caja abierto. Abrí un turno antes de vender.',
        'redirigir' => APP_URL_BASE . '/modules/caja/abrir_turno.php',
    ]);
}
$turnoId = (int) $turno['id'];

// ---------------------------------------------------------
// 3. Leer y validar la entrada
// ---------------------------------------------------------
$datos = json_decode(file_get_contents('php://input'), true);

if (!is_array($datos)) {
    responder(['ok' => false, 'error' => 'Los datos de la venta llegaron mal. Recargá la página.']);
}

$TIPOS_PAGO_VALIDOS = ['efectivo', 'tarjeta', 'transferencia', 'credito'];

$tipoPago = $datos['tipo_pago'] ?? 'efectivo';
if (!in_array($tipoPago, $TIPOS_PAGO_VALIDOS, true)) {
    responder(['ok' => false, 'error' => 'Medio de pago no válido.']);
}

$items = $datos['items'] ?? [];
if (!is_array($items) || count($items) === 0) {
    responder(['ok' => false, 'error' => 'No hay productos en la venta.']);
}

$clienteId          = !empty($datos['cliente_id']) ? (int) $datos['cliente_id'] : null;
$clienteNuevoNombre = trim($datos['cliente_nuevo_nombre'] ?? '');
$descuento          = max(0, (float) ($datos['descuento'] ?? 0));
$notas              = trim($datos['notas'] ?? '');

// Datos del credito
$numCuotas = isset($datos['num_cuotas']) ? max(1, min(60, (int) $datos['num_cuotas'])) : 1;
$diasCuota = isset($datos['dias_cuota']) ? max(1, min(365, (int) $datos['dias_cuota'])) : 30;

// ENTREGA INICIAL (anticipo)
$anticipo       = max(0, (float) ($datos['anticipo'] ?? 0));
$anticipoMetodo = metodoPagoValido($datos['anticipo_metodo'] ?? 'efectivo');

$pdo = conectarDB();

// ---------------------------------------------------------
// 4. Cliente
// ---------------------------------------------------------
try {
    $pdo->beginTransaction();

    if (!$clienteId && $clienteNuevoNombre !== '') {
        $stmt = $pdo->prepare('INSERT INTO clientes (nombre) VALUES (?)');
        $stmt->execute([$clienteNuevoNombre]);
        $clienteId = (int) $pdo->lastInsertId();
        registrarLog('crear', 'clientes', $clienteId, 'Cliente creado desde el POS: ' . $clienteNuevoNombre);
    }

    if ($tipoPago === 'credito' && !$clienteId) {
        throw new Exception('Las ventas a crédito necesitan un cliente. Elegí uno o cargá el nombre.');
    }

    // -----------------------------------------------------
    // 5. Validar items contra la BASE (nunca contra el navegador)
    // -----------------------------------------------------
    $subtotalVenta  = 0.0;
    $itemsValidados = [];

    foreach ($items as $it) {
        $productoId = (int) ($it['producto_id'] ?? 0);
        $varianteId = !empty($it['variante_id']) ? (int) $it['variante_id'] : null;
        $cantidad   = (int) ($it['cantidad'] ?? 0);

        if ($cantidad <= 0) {
            continue;
        }

        if ($varianteId) {
            // --- Venta de una VARIANTE ---
            $stmt = $pdo->prepare(
                'SELECT v.id, v.nombre, v.precio_venta, v.precio_costo, v.stock_actual,
                        v.producto_id, p.nombre AS producto
                 FROM producto_variantes v
                 JOIN productos p ON p.id = v.producto_id
                 WHERE v.id = ? AND v.activo = 1
                 FOR UPDATE'
            );
            $stmt->execute([$varianteId]);
            $fila = $stmt->fetch();

            if (!$fila) {
                throw new Exception('Una de las presentaciones ya no está disponible. Recargá la página.');
            }
            if ((int) $fila['stock_actual'] < $cantidad) {
                throw new Exception(
                    'Stock insuficiente de "' . $fila['producto'] . ' ' . $fila['nombre']
                    . '". Quedan ' . $fila['stock_actual'] . '.'
                );
            }

            $productoId  = (int) $fila['producto_id'];
            $precioUnit  = (float) $fila['precio_venta'];
            $costoUnit   = (float) $fila['precio_costo'];
            $etiqueta    = $fila['producto'] . ' ' . $fila['nombre'];

        } else {
            // --- Venta de un PRODUCTO simple ---
            $stmt = $pdo->prepare(
                'SELECT id, nombre, precio_venta, precio_costo, stock_actual
                 FROM productos
                 WHERE id = ? AND activo = 1
                 FOR UPDATE'
            );
            $stmt->execute([$productoId]);
            $fila = $stmt->fetch();

            if (!$fila) {
                throw new Exception('Uno de los productos ya no está disponible. Recargá la página.');
            }
            if ((int) $fila['stock_actual'] < $cantidad) {
                throw new Exception(
                    'Stock insuficiente de "' . $fila['nombre'] . '". Quedan ' . $fila['stock_actual'] . '.'
                );
            }

            $precioUnit = (float) $fila['precio_venta'];
            $costoUnit  = (float) $fila['precio_costo'];
            $etiqueta   = $fila['nombre'];
        }

        // -------------------------------------------------
        // PRECIO EN CUOTAS
        // Solo si la venta es a credito Y el precio enviado es MAYOR O IGUAL
        // al de la base. Si es menor (o no viene), se usa el precio de la base.
        // Asi nadie puede usar esto para comprar mas barato editando el JSON.
        // -------------------------------------------------
        if ($tipoPago === 'credito'
            && isset($it['precio_credito'])
            && $it['precio_credito'] !== null) {

            $precioCredito = (float) $it['precio_credito'];
            if ($precioCredito >= $precioUnit) {
                $precioUnit = $precioCredito;
            }
        }

        $subtotalItem   = $precioUnit * $cantidad;
        $subtotalVenta += $subtotalItem;

        $itemsValidados[] = [
            'producto_id' => $productoId,
            'variante_id' => $varianteId,
            'cantidad'    => $cantidad,
            'precio'      => $precioUnit,
            'costo'       => $costoUnit,
            'subtotal'    => $subtotalItem,
            'etiqueta'    => $etiqueta,
        ];
    }

    if (count($itemsValidados) === 0) {
        throw new Exception('No hay productos válidos en la venta.');
    }

    // -----------------------------------------------------
    // 6. Totales
    // -----------------------------------------------------
    if ($descuento > $subtotalVenta) {
        throw new Exception('El descuento no puede ser mayor que el total de la venta.');
    }
    $total = $subtotalVenta - $descuento;

    if ($total <= 0) {
        throw new Exception('El total de la venta tiene que ser mayor a cero.');
    }

    // -----------------------------------------------------
    // 7. Cabecera de la venta
    // -----------------------------------------------------
    $estadoVenta    = ($tipoPago === 'credito') ? 'credito' : 'pagada';
    $numeroFactura  = generarNumeroFactura($pdo);

    $stmt = $pdo->prepare(
        'INSERT INTO ventas
            (numero_factura, cliente_id, usuario_id, turno_caja_id,
             subtotal, descuento, total, tipo_pago, estado, notas)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $numeroFactura,
        $clienteId,
        $_SESSION['usuario_id'],
        $turnoId,
        $subtotalVenta,
        $descuento,
        $total,
        $tipoPago,
        $estadoVenta,
        $notas ?: null,
    ]);
    $ventaId = (int) $pdo->lastInsertId();

    // -----------------------------------------------------
    // 8. Detalle + stock + kardex
    // -----------------------------------------------------
    $stmtDetalle = $pdo->prepare(
        'INSERT INTO venta_detalle
            (venta_id, producto_id, variante_id, cantidad, precio_unitario, costo_unitario, subtotal)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    $stmtKardex = $pdo->prepare(
        "INSERT INTO movimientos_stock
            (producto_id, variante_id, tipo, cantidad, motivo, referencia_id, usuario_id, stock_resultante)
         VALUES (?, ?, 'salida', ?, 'venta', ?, ?, ?)"
    );

    $stmtBajaVariante = $pdo->prepare(
        'UPDATE producto_variantes SET stock_actual = stock_actual - ? WHERE id = ?'
    );
    $stmtBajaProducto = $pdo->prepare(
        'UPDATE productos SET stock_actual = stock_actual - ? WHERE id = ?'
    );

    foreach ($itemsValidados as $it) {

        $stmtDetalle->execute([
            $ventaId,
            $it['producto_id'],
            $it['variante_id'],
            $it['cantidad'],
            $it['precio'],
            $it['costo'],
            $it['subtotal'],
        ]);

        if ($it['variante_id']) {
            $stmtBajaVariante->execute([$it['cantidad'], $it['variante_id']]);

            $q = $pdo->prepare('SELECT stock_actual FROM producto_variantes WHERE id = ?');
            $q->execute([$it['variante_id']]);
        } else {
            $stmtBajaProducto->execute([$it['cantidad'], $it['producto_id']]);

            $q = $pdo->prepare('SELECT stock_actual FROM productos WHERE id = ?');
            $q->execute([$it['producto_id']]);
        }
        $stockResultante = (int) $q->fetchColumn();

        $stmtKardex->execute([
            $it['producto_id'],
            $it['variante_id'],
            $it['cantidad'],
            $ventaId,
            $_SESSION['usuario_id'],
            $stockResultante,
        ]);
    }

    // -----------------------------------------------------
    // 9. Plata: caja o credito
    // -----------------------------------------------------
    if ($tipoPago === 'credito') {

        if ($anticipo >= $total) {
            throw new Exception(
                'La entrega inicial no puede cubrir el total de la venta. '
                . 'Si el cliente paga todo, elegí otra forma de pago.'
            );
        }

        $montoFinanciado = $total - $anticipo;

        $stmt = $pdo->prepare(
            'INSERT INTO cuentas_credito
                (venta_id, cliente_id, monto_total, anticipo, numero_cuotas, fecha_inicio)
             VALUES (?, ?, ?, ?, ?, CURDATE())'
        );
        $stmt->execute([$ventaId, $clienteId, $total, $anticipo, $numCuotas]);
        $cuentaId = (int) $pdo->lastInsertId();

        generarPlanCuotas($pdo, $cuentaId, $montoFinanciado, $numCuotas, $diasCuota);

        if ($anticipo > 0) {
            registrarMovimientoCaja(
                $pdo,
                $turnoId,
                'ingreso',
                'Entrega inicial · venta ' . $numeroFactura,
                $anticipo,
                $anticipoMetodo,
                'venta',
                $ventaId,
                (int) $_SESSION['usuario_id']
            );
        }

    } else {

        $metodo = metodoPagoDesdeVenta($tipoPago);

        registrarMovimientoCaja(
            $pdo,
            $turnoId,
            'ingreso',
            'Venta ' . $numeroFactura,
            $total,
            $metodo,
            'venta',
            $ventaId,
            (int) $_SESSION['usuario_id']
        );
    }

    registrarLog(
        'crear',
        'ventas',
        $ventaId,
        'Venta ' . $numeroFactura . ' por ' . $total . ' (' . $tipoPago . ')'
    );

    $pdo->commit();

    responder([
        'ok'             => true,
        'venta_id'       => $ventaId,
        'numero_factura' => $numeroFactura,
        'total'          => $total,
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $esErrorDeNegocio = ($e instanceof Exception) && !($e instanceof PDOException);

    if (!$esErrorDeNegocio) {
        error_log('[ARX venta] ' . $e->getMessage());
    }

    responder([
        'ok'    => false,
        'error' => $esErrorDeNegocio
            ? $e->getMessage()
            : 'No se pudo registrar la venta. Intentá de nuevo o avisá al administrador.',
    ]);
}