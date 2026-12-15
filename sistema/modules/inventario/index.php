<?php
require_once __DIR__ . '/../../config/config.php';
requiereLogin();
if (!puedeVer('inventario') && !puedeVer('inventario_ver')) {
    requierePermiso('inventario'); // corta con 403
}
$soloLectura = !puedeVer('inventario'); // cajero solo puede ver, no crear/editar/eliminar
$pdo = conectarDB();
$tituloPagina = 'Inventario';

if (!$soloLectura && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crear') {
    $stmt = $pdo->prepare('INSERT INTO productos (categoria_id, codigo, nombre, descripcion, precio_costo, precio_venta, stock_actual, stock_minimo)
        VALUES (?,?,?,?,?,?,?,?)');
    $stmt->execute([
        $_POST['categoria_id'] ?: null,
        trim($_POST['codigo']),
        trim($_POST['nombre']),
        trim($_POST['descripcion']),
        (float)$_POST['precio_costo'],
        (float)$_POST['precio_venta'],
        (int)$_POST['stock_actual'],
        (int)$_POST['stock_minimo'],
    ]);
    $nuevoId = $pdo->lastInsertId();

    if ((int)$_POST['stock_actual'] > 0) {
        $pdo->prepare("INSERT INTO movimientos_stock (producto_id, tipo, cantidad, motivo, usuario_id, stock_resultante)
            VALUES (?, 'entrada', ?, 'ajuste', ?, ?)")
            ->execute([$nuevoId, (int)$_POST['stock_actual'], $_SESSION['usuario_id'], (int)$_POST['stock_actual']]);
    }
    registrarLog('crear', 'productos', $nuevoId, 'Producto creado: ' . trim($_POST['nombre']));
    redirigir(APP_URL_BASE . '/modules/inventario/index.php');
}

if (!$soloLectura && ($_GET['eliminar'] ?? '') !== '') {
    $pdo->prepare('UPDATE productos SET activo = 0 WHERE id = ?')->execute([(int)$_GET['eliminar']]);
    registrarLog('eliminar', 'productos', (int)$_GET['eliminar'], 'Producto desactivado');
    redirigir(APP_URL_BASE . '/modules/inventario/index.php');
}

$categorias = $pdo->query('SELECT * FROM categorias ORDER BY nombre')->fetchAll();
$productos = $pdo->query("SELECT p.*, c.nombre AS categoria FROM productos p
    LEFT JOIN categorias c ON c.id = p.categoria_id
    WHERE p.activo = 1 ORDER BY p.nombre")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Inventario</h1>
        <div class="topbar-sub"><?= count($productos) ?> producto(s) activos</div>
    </div>
    <?php if (!$soloLectura): ?>
    <button class="btn btn-dorado" onclick="document.getElementById('modalProducto').style.display='flex'">+ Nuevo producto</button>
    <?php endif; ?>
</div>

<div class="main-area">

    <div class="panel">
        <div class="panel-body" style="padding:0;">
            <table>
                <thead>
                    <tr><th>Codigo</th><th>Producto</th><th>Categoria</th><th>Costo</th><th>Venta</th><th>Stock</th><?php if (!$soloLectura): ?><th></th><?php endif; ?></tr>
                </thead>
                <tbody>
                    <?php if (!$productos): ?>
                        <tr><td colspan="7" class="texto-secundario" style="padding:20px;">No hay productos cargados.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($productos as $p):
                        $stockBajo = $p['stock_actual'] <= $p['stock_minimo'];
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($p['codigo']) ?></td>
                        <td><?= htmlspecialchars($p['nombre']) ?></td>
                        <td><?= htmlspecialchars($p['categoria'] ?? '—') ?></td>
                        <td><?= moneda($p['precio_costo']) ?></td>
                        <td><?= moneda($p['precio_venta']) ?></td>
                        <td>
                            <?= (int)$p['stock_actual'] ?>
                            <?php if ($stockBajo): ?>
                                <span class="badge badge-rojo" style="margin-left:6px;">Stock bajo</span>
                            <?php endif; ?>
                        </td>
                        <?php if (!$soloLectura): ?>
                        <td style="text-align:right;">
                            <a href="<?= APP_URL_BASE ?>/modules/inventario/variantes.php?producto_id=<?= $p['id'] ?>" class="btn btn-outline btn-sm">Variantes</a>
<a href="<?= APP_URL_BASE ?>/modules/inventario/kardex.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm">Kardex</a>
                            <a href="<?= APP_URL_BASE ?>/modules/inventario/editar.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm">Editar</a>
                            <a href="?eliminar=<?= $p['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('¿Desactivar este producto?')">Eliminar</a>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (!$soloLectura): ?>
<div id="modalProducto" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; z-index:50;">
    <div class="panel" style="width:460px; max-height:90vh; overflow-y:auto;">
        <div class="panel-header">
            <h3>Nuevo producto</h3>
            <span style="cursor:pointer; color:var(--texto-secundario);" onclick="document.getElementById('modalProducto').style.display='none'">&times;</span>
        </div>
        <div class="panel-body">
            <form method="POST">
                <input type="hidden" name="accion" value="crear">
                <div class="fila-2">
                    <div class="campo">
                        <label>Codigo</label>
                        <input type="text" name="codigo" required>
                    </div>
                    <div class="campo">
                        <label>Categoria</label>
                        <select name="categoria_id">
                            <option value="">Sin categoria</option>
                            <?php foreach ($categorias as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="campo">
                    <label>Nombre del producto</label>
                    <input type="text" name="nombre" required>
                </div>
                <div class="campo">
                    <label>Descripcion</label>
                    <input type="text" name="descripcion">
                </div>
                <div class="fila-2">
                    <div class="campo">
                        <label>Precio costo (Gs.)</label>
                        <input type="number" step="0.01" name="precio_costo" required>
                    </div>
                    <div class="campo">
                        <label>Precio venta (Gs.)</label>
                        <input type="number" step="0.01" name="precio_venta" required>
                    </div>
                </div>
                <div class="fila-2">
                    <div class="campo">
                        <label>Stock inicial</label>
                        <input type="number" name="stock_actual" value="0" required>
                    </div>
                    <div class="campo">
                        <label>Stock minimo (alerta)</label>
                        <input type="number" name="stock_minimo" value="3" required>
                    </div>
                </div>
                <button class="btn btn-dorado" style="width:100%; justify-content:center;">Guardar producto</button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
