<?php
/**
 * ARX Parfums - Configuracion general
 */
session_start();
date_default_timezone_set('America/Asuncion');

define('APP_NOMBRE', 'ARX Parfums');
define('APP_URL_BASE', '/arx-parfums'); // Ajustar segun la carpeta del proyecto en htdocs

// Umbrales para estado de cuotas (en dias)
define('CUOTA_DIAS_PROXIMO_VENCER', 5);

require_once __DIR__ . '/database.php';

// ---------------------------------------------------------
// Roles y permisos (3 roles fijos, definidos en codigo)
// ---------------------------------------------------------
// Mapa de que modulo puede ver/usar cada rol.
// 'admin' siempre tiene acceso total (se valida aparte).
const PERMISOS_POR_ROL = [
    'admin' => ['*'], // acceso total
    'supervisor' => [
        'dashboard', 'ventas', 'caja', 'clientes', 'cuotas',
        'inventario', 'reportes', 'proveedores', 'compras', 'contabilidad',
    ],
    'cajero' => [
        'dashboard', 'ventas', 'caja', 'clientes', 'cuotas', 'inventario_ver',
    ],
];

function moneda($valor) {
    return 'Gs. ' . number_format((float)$valor, 0, ',', '.');
}

function redirigir($ruta) {
    header('Location: ' . $ruta);
    exit;
}

function requiereLogin() {
    if (empty($_SESSION['usuario_id'])) {
        redirigir(APP_URL_BASE . '/login.php');
    }
}

function usuarioActual() {
    return [
        'id' => $_SESSION['usuario_id'] ?? null,
        'nombre' => $_SESSION['usuario_nombre'] ?? '',
        'rol' => $_SESSION['usuario_rol'] ?? '', // codigo: admin | supervisor | cajero
    ];
}

/**
 * Verifica si el usuario actual tiene acceso a un modulo.
 * Si no tiene acceso, corta la ejecucion con un mensaje 403.
 */
function requierePermiso($modulo) {
    requiereLogin();
    $rol = $_SESSION['usuario_rol'] ?? '';
    $permisos = PERMISOS_POR_ROL[$rol] ?? [];

    if (in_array('*', $permisos) || in_array($modulo, $permisos)) {
        return true;
    }

    http_response_code(403);
    die('<div style="background:#141414;color:#f2efe9;font-family:sans-serif;padding:60px;text-align:center;">
        <h2 style="color:#c4564a;">Acceso restringido</h2>
        <p style="color:#9a978f;">Tu rol no tiene permiso para acceder a este modulo.</p>
        <a href="' . APP_URL_BASE . '/index.php" style="color:#e8c873;">Volver al panel</a>
    </div>');
}

/**
 * Devuelve true/false si el usuario actual puede ver un modulo
 * (para mostrar/ocultar enlaces en el sidebar sin cortar ejecucion).
 */
function puedeVer($modulo) {
    $rol = $_SESSION['usuario_rol'] ?? '';
    $permisos = PERMISOS_POR_ROL[$rol] ?? [];
    return in_array('*', $permisos) || in_array($modulo, $permisos);
}

// ---------------------------------------------------------
// Auditoria: registrar acciones criticas del sistema
// ---------------------------------------------------------
function registrarLog($accion, $tabla, $registroId = null, $detalle = '') {
    $pdo = conectarDB();
    $stmt = $pdo->prepare('INSERT INTO logs_auditoria (usuario_id, accion, tabla_afectada, registro_id, detalle, ip)
        VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $_SESSION['usuario_id'] ?? null,
        $accion,
        $tabla,
        $registroId,
        $detalle,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

// ---------------------------------------------------------
// Caja por turnos: la venta es obligatoria solo con turno abierto
// ---------------------------------------------------------
function turnoActivo() {
    if (empty($_SESSION['usuario_id'])) return null;
    $pdo = conectarDB();
    $uid = (int) $_SESSION['usuario_id'];

    // Caja siempre abierta: si el usuario ya tiene una caja abierta, la usa.
    $stmt = $pdo->prepare("SELECT * FROM turnos_caja WHERE usuario_id = ? AND estado = 'abierto' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$uid]);
    $turno = $stmt->fetch();
    if ($turno) return $turno;

    // Si no hay ninguna abierta, se crea una caja permanente automáticamente.
    // El usuario no la abre ni la cierra: existe para que las ventas y los
    // movimientos tengan dónde engancharse.
    $pdo->prepare("INSERT INTO turnos_caja (usuario_id, saldo_inicial, estado) VALUES (?, 0, 'abierto')")
        ->execute([$uid]);
    $stmt = $pdo->prepare("SELECT * FROM turnos_caja WHERE id = ?");
    $stmt->execute([(int) $pdo->lastInsertId()]);
    return $stmt->fetch() ?: null;
}

/**
 * Corta la ejecucion si el usuario no tiene un turno de caja abierto.
 * Se usa antes de permitir cualquier venta.
 */
function requiereTurnoAbierto() {
    requiereLogin();
    $turno = turnoActivo();
    if (!$turno) {
        redirigir(APP_URL_BASE . '/modules/caja/abrir_turno.php');
    }
    return $turno;
}

// ---------------------------------------------------------
// Numeracion automatica de facturas (formato 0001-0001)
// ---------------------------------------------------------
function generarNumeroFactura($pdo) {
    $ultimo = $pdo->query("SELECT numero_factura FROM ventas ORDER BY id DESC LIMIT 1")->fetchColumn();
    if (!$ultimo) {
        return '0001-0000001';
    }
    [$serie, $correlativo] = explode('-', $ultimo);
    $siguiente = str_pad((int)$correlativo + 1, 7, '0', STR_PAD_LEFT);
    return $serie . '-' . $siguiente;
}