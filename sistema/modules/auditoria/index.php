<?php
require_once __DIR__ . '/../../config/config.php';
requiereLogin();
if (usuarioActual()['rol'] !== 'admin') {
    http_response_code(403);
    die('<div style="background:#141414;color:#f2efe9;padding:60px;text-align:center;font-family:sans-serif;">
        <h2 style="color:#c4564a;">Acceso restringido</h2>
        <p>Solo el administrador puede ver la auditoria.</p>
        <a href="' . APP_URL_BASE . '/index.php" style="color:#e8c873;">Volver</a>
    </div>');
}
$pdo = conectarDB();
$tituloPagina = 'Auditoria';

$busqueda = trim($_GET['q'] ?? '');
$tabla    = $_GET['tabla'] ?? '';
$desde    = $_GET['desde'] ?? date('Y-m-d');
$hasta    = $_GET['hasta'] ?? date('Y-m-d');

$where  = ['l.creado_en BETWEEN ? AND ?'];
$params = [$desde . ' 00:00:00', $hasta . ' 23:59:59'];

if ($busqueda !== '') {
    $where[]  = '(u.nombre LIKE ? OR l.accion LIKE ? OR l.detalle LIKE ?)';
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}
if ($tabla !== '') {
    $where[]  = 'l.tabla_afectada = ?';
    $params[] = $tabla;
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$logs = $pdo->prepare("
    SELECT l.*, u.nombre AS usuario, u.usuario AS usuario_login
    FROM logs_auditoria l
    LEFT JOIN usuarios u ON u.id = l.usuario_id
    $whereSQL
    ORDER BY l.id DESC LIMIT 500
");
$logs->execute($params);
$logs = $logs->fetchAll();

$tablas = $pdo->query("SELECT DISTINCT tabla_afectada FROM logs_auditoria ORDER BY tabla_afectada")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Auditoria del sistema</h1>
        <div class="topbar-sub"><?= count($logs) ?> registro(s) encontrados · Maximo 500 por consulta</div>
    </div>
</div>

<div class="main-area">

    <div class="panel">
        <div class="panel-body">
            <form method="GET">
                <div class="fila-3" style="align-items:end;">
                    <div class="campo mt-0">
                        <label>Buscar</label>
                        <input type="text" name="q" value="<?= htmlspecialchars($busqueda) ?>" placeholder="Usuario, accion, detalle...">
                    </div>
                    <div class="campo mt-0">
                        <label>Tabla</label>
                        <select name="tabla">
                            <option value="">Todas</option>
                            <?php foreach ($tablas as $t): ?>
                            <option value="<?= $t ?>" <?= $t===$tabla?'selected':'' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo mt-0">
                        <label>Desde</label>
                        <input type="date" name="desde" value="<?= $desde ?>">
                    </div>
                    <div class="campo mt-0">
                        <label>Hasta</label>
                        <input type="date" name="hasta" value="<?= $hasta ?>">
                    </div>
                    <div class="campo mt-0">
                        <button class="btn btn-outline" style="width:100%; justify-content:center;">Filtrar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="panel-body" style="padding:0;">
            <table>
                <thead>
                    <tr><th>Fecha / Hora</th><th>Usuario</th><th>Accion</th><th>Tabla</th><th>ID registro</th><th>Detalle</th><th>IP</th></tr>
                </thead>
                <tbody>
                    <?php if (!$logs): ?>
                        <tr><td colspan="7" class="texto-secundario" style="padding:20px;">Sin registros para este filtro.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($logs as $l): ?>
                    <tr>
                        <td style="white-space:nowrap;"><?= date('d/m/Y H:i:s', strtotime($l['creado_en'])) ?></td>
                        <td><?= htmlspecialchars($l['usuario_login'] ?? '—') ?></td>
                        <td>
                            <?php
                            $colores = ['crear'=>'verde','login'=>'verde','editar'=>'naranja','anular'=>'rojo','eliminar'=>'rojo','logout'=>'gris'];
                            $color = $colores[$l['accion']] ?? 'gris';
                            ?>
                            <span class="badge badge-<?= $color ?>"><?= htmlspecialchars($l['accion']) ?></span>
                        </td>
                        <td><?= htmlspecialchars($l['tabla_afectada']) ?></td>
                        <td><?= $l['registro_id'] ?? '—' ?></td>
                        <td style="font-size:12px; max-width:280px; word-break:break-word;"><?= htmlspecialchars($l['detalle'] ?? '—') ?></td>
                        <td style="font-size:11px; color:var(--texto-secundario);"><?= htmlspecialchars($l['ip'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
