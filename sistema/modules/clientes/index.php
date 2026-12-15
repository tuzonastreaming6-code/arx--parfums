<?php
require_once __DIR__ . '/../../config/config.php';
requierePermiso('clientes');
$pdo = conectarDB();
$tituloPagina = 'Clientes';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crear') {
    $nombre = trim($_POST['nombre'] ?? '');
    if ($nombre !== '') {
        $stmt = $pdo->prepare('INSERT INTO clientes (nombre, telefono, email, direccion, documento, notas) VALUES (?,?,?,?,?,?)');
        $stmt->execute([
            $nombre,
            trim($_POST['telefono'] ?? ''),
            trim($_POST['email'] ?? ''),
            trim($_POST['direccion'] ?? ''),
            trim($_POST['documento'] ?? ''),
            trim($_POST['notas'] ?? ''),
        ]);
    }
    redirigir(APP_URL_BASE . '/modules/clientes/index.php');
}

if (($_GET['eliminar'] ?? '') !== '') {
    $stmt = $pdo->prepare('DELETE FROM clientes WHERE id = ?');
    $stmt->execute([(int)$_GET['eliminar']]);
    redirigir(APP_URL_BASE . '/modules/clientes/index.php');
}

$busqueda = trim($_GET['q'] ?? '');
if ($busqueda !== '') {
    $stmt = $pdo->prepare("SELECT c.*,
        (SELECT COALESCE(SUM(v.total),0) FROM ventas v WHERE v.cliente_id = c.id AND v.estado != 'anulada') AS total_comprado,
        (SELECT COUNT(*) FROM ventas v WHERE v.cliente_id = c.id) AS num_compras
        FROM clientes c WHERE c.nombre LIKE ? OR c.telefono LIKE ? ORDER BY c.nombre");
    $like = "%$busqueda%";
    $stmt->execute([$like, $like]);
} else {
    $stmt = $pdo->query("SELECT c.*,
        (SELECT COALESCE(SUM(v.total),0) FROM ventas v WHERE v.cliente_id = c.id AND v.estado != 'anulada') AS total_comprado,
        (SELECT COUNT(*) FROM ventas v WHERE v.cliente_id = c.id) AS num_compras
        FROM clientes c ORDER BY c.nombre");
}
$clientes = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Clientes</h1>
        <div class="topbar-sub"><?= count($clientes) ?> cliente(s) registrados</div>
    </div>
    <button class="btn btn-dorado" onclick="document.getElementById('modalCliente').style.display='flex'">+ Nuevo cliente</button>
</div>

<div class="main-area">

    <div class="panel">
        <div class="panel-body">
            <form method="GET">
                <input type="text" name="q" placeholder="Buscar por nombre o telefono..." value="<?= htmlspecialchars($busqueda) ?>">
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="panel-body" style="padding:0;">
            <table>
                <thead>
                    <tr><th>Nombre</th><th>Telefono</th><th>Compras</th><th>Total comprado</th><th></th></tr>
                </thead>
                <tbody>
                    <?php if (!$clientes): ?>
                        <tr><td colspan="5" class="texto-secundario" style="padding:20px;">No se encontraron clientes.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($clientes as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['nombre']) ?></td>
                        <td><?= htmlspecialchars($c['telefono'] ?: '—') ?></td>
                        <td><?= (int)$c['num_compras'] ?></td>
                        <td><?= moneda($c['total_comprado']) ?></td>
                        <td style="text-align:right;">
                            <a href="<?= APP_URL_BASE ?>/modules/clientes/detalle.php?id=<?= $c['id'] ?>" class="btn btn-outline btn-sm">Ver historial</a>
                            <a href="?eliminar=<?= $c['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('¿Eliminar este cliente?')">Eliminar</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="modalCliente" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; z-index:50;">
    <div class="panel" style="width:420px;">
        <div class="panel-header">
            <h3>Nuevo cliente</h3>
            <span style="cursor:pointer; color:var(--texto-secundario);" onclick="document.getElementById('modalCliente').style.display='none'">&times;</span>
        </div>
        <div class="panel-body">
            <form method="POST">
                <input type="hidden" name="accion" value="crear">
                <div class="campo">
                    <label>Nombre completo</label>
                    <input type="text" name="nombre" required>
                </div>
                <div class="fila-2">
                    <div class="campo">
                        <label>Telefono</label>
                        <input type="text" name="telefono">
                    </div>
                    <div class="campo">
                        <label>Documento</label>
                        <input type="text" name="documento">
                    </div>
                </div>
                <div class="campo">
                    <label>Email</label>
                    <input type="email" name="email">
                </div>
                <div class="campo">
                    <label>Direccion</label>
                    <input type="text" name="direccion">
                </div>
                <div class="campo">
                    <label>Notas</label>
                    <textarea name="notas" rows="2"></textarea>
                </div>
                <button class="btn btn-dorado" style="width:100%; justify-content:center;">Guardar cliente</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
