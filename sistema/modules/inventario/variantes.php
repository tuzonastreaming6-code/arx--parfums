<?php
require_once __DIR__ . '/../../config/config.php';
requierePermiso('inventario');
$pdo = conectarDB();
$tituloPagina = 'Variantes';

$productoId = (int)($_GET['producto_id'] ?? 0);
if (!$productoId) redirigir(APP_URL_BASE . '/modules/inventario/index.php');

$producto = $pdo->prepare('SELECT * FROM productos WHERE id = ?');
$producto->execute([$productoId]);
$producto = $producto->fetch();
if (!$producto) redirigir(APP_URL_BASE . '/modules/inventario/index.php');

$mensaje = '';
$tipoMensaje = 'exito';

// Crear variante
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crear') {
    $nombre      = trim($_POST['nombre'] ?? '');
    $precioCosto = (float)$_POST['precio_costo'];
    $precioVenta = (float)$_POST['precio_venta'];
    $stock       = (int)$_POST['stock_actual'];
    $stockMin    = (int)$_POST['stock_minimo'];

    if ($nombre === '') {
        $mensaje = 'El nombre de la variante es obligatorio.';
        $tipoMensaje = 'error';
    } else {
        $pdo->prepare('INSERT INTO producto_variantes (producto_id, nombre, precio_costo, precio_venta, stock_actual, stock_minimo)
            VALUES (?,?,?,?,?,?)')
            ->execute([$productoId, $nombre, $precioCosto, $precioVenta, $stock, $stockMin]);
        registrarLog('crear', 'producto_variantes', $pdo->lastInsertId(), 'Variante "' . $nombre . '" para producto #' . $productoId);
        $mensaje = 'Variante creada correctamente.';
    }
}

// Editar variante
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'editar') {
    $id          = (int)$_POST['id'];
    $nombre      = trim($_POST['nombre'] ?? '');
    $precioCosto = (float)$_POST['precio_costo'];
    $precioVenta = (float)$_POST['precio_venta'];
    $stock       = (int)$_POST['stock_actual'];
    $stockMin    = (int)$_POST['stock_minimo'];

    $pdo->prepare('UPDATE producto_variantes SET nombre=?, precio_costo=?, precio_venta=?, stock_actual=?, stock_minimo=? WHERE id=? AND producto_id=?')
        ->execute([$nombre, $precioCosto, $precioVenta, $stock, $stockMin, $id, $productoId]);
    registrarLog('editar', 'producto_variantes', $id, 'Variante editada');
    $mensaje = 'Variante actualizada.';
}

// Eliminar variante
if (($_GET['eliminar'] ?? '') !== '') {
    $id = (int)$_GET['eliminar'];
    $pdo->prepare('DELETE FROM producto_variantes WHERE id = ? AND producto_id = ?')->execute([$id, $productoId]);
    registrarLog('eliminar', 'producto_variantes', $id, 'Variante eliminada');
    redirigir(APP_URL_BASE . '/modules/inventario/variantes.php?producto_id=' . $productoId);
}

// Variante a editar
$editando = null;
if (($_GET['editar'] ?? '') !== '') {
    $stmt = $pdo->prepare('SELECT * FROM producto_variantes WHERE id = ? AND producto_id = ?');
    $stmt->execute([(int)$_GET['editar'], $productoId]);
    $editando = $stmt->fetch();
}

$variantes = $pdo->prepare('SELECT * FROM producto_variantes WHERE producto_id = ? ORDER BY nombre');
$variantes->execute([$productoId]);
$variantes = $variantes->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Variantes — <?= htmlspecialchars($producto['nombre']) ?></h1>
        <div class="topbar-sub">Gestioná las presentaciones de este producto</div>
    </div>
    <div class="topbar-acciones">
        <a href="<?= APP_URL_BASE ?>/modules/inventario/index.php" class="btn btn-outline">← Volver</a>
        <button class="btn btn-dorado" onclick="abrirModal()">+ Nueva variante</button>
    </div>
</div>

<div class="main-area">

    <?php if ($mensaje): ?>
        <div class="alerta alerta-<?= $tipoMensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <div class="panel">
        <div class="panel-body sin-padding">
            <table>
                <thead>
                    <tr>
                        <th>Variante</th>
                        <th>Precio costo</th>
                        <th>Precio venta</th>
                        <th>Stock</th>
                        <th>Stock mínimo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$variantes): ?>
                        <tr><td colspan="6" class="texto-2" style="padding:24px; text-align:center;">
                            No hay variantes. Agregá la primera arriba.
                        </td></tr>
                    <?php endif; ?>
                    <?php foreach ($variantes as $v):
                        $stockBajo = $v['stock_actual'] <= $v['stock_minimo'];
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($v['nombre']) ?></strong></td>
                        <td><?= moneda($v['precio_costo']) ?></td>
                        <td><?= moneda($v['precio_venta']) ?></td>
                        <td>
                            <?= (int)$v['stock_actual'] ?>
                            <?php if ($stockBajo): ?>
                                <span class="badge badge-rojo" style="margin-left:6px;">Stock bajo</span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int)$v['stock_minimo'] ?></td>
                        <td class="nowrap" style="text-align:right;">
                            <a href="?producto_id=<?= $productoId ?>&editar=<?= $v['id'] ?>"
                               class="btn btn-outline btn-sm">Editar</a>
                            <a href="?producto_id=<?= $productoId ?>&eliminar=<?= $v['id'] ?>"
                               onclick="return confirm('¿Eliminar esta variante?')"
                               class="btn btn-rojo btn-sm">Eliminar</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal crear / editar -->
<div class="modal-overlay <?= $editando ? 'activo' : '' ?>" id="modalVariante">
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="modalTitulo"><?= $editando ? 'Editar variante' : 'Nueva variante' ?></h3>
            <button class="modal-cerrar" onclick="cerrarModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST">
                <input type="hidden" name="accion" value="<?= $editando ? 'editar' : 'crear' ?>">
                <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= $editando['id'] ?>">
                <?php endif; ?>

                <div class="campo">
                    <label>Nombre de la variante *</label>
                    <input type="text" name="nombre"
                           value="<?= htmlspecialchars($editando['nombre'] ?? '') ?>"
                           placeholder="Ej: 30ml, 65ml, 100ml, Talla S, Color Rojo..."
                           required>
                </div>
                <div class="fila-2">
                    <div class="campo">
                        <label>Precio costo (Gs.)</label>
                        <input type="number" name="precio_costo" step="1" min="0"
                               value="<?= $editando['precio_costo'] ?? 0 ?>" required>
                    </div>
                    <div class="campo">
                        <label>Precio venta (Gs.)</label>
                        <input type="number" name="precio_venta" step="1" min="0"
                               value="<?= $editando['precio_venta'] ?? 0 ?>" required>
                    </div>
                </div>
                <div class="fila-2">
                    <div class="campo">
                        <label>Stock actual</label>
                        <input type="number" name="stock_actual" min="0"
                               value="<?= $editando['stock_actual'] ?? 0 ?>" required>
                    </div>
                    <div class="campo">
                        <label>Stock mínimo</label>
                        <input type="number" name="stock_minimo" min="0"
                               value="<?= $editando['stock_minimo'] ?? 3 ?>" required>
                    </div>
                </div>
                <button class="btn btn-dorado w-full" style="justify-content:center; margin-top:8px;">
                    Guardar variante
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function abrirModal() {
    document.getElementById('modalVariante').classList.add('activo');
}
function cerrarModal() {
    document.getElementById('modalVariante').classList.remove('activo');
    if (window.location.search.includes('editar=')) {
        window.history.replaceState({}, '', '?producto_id=<?= $productoId ?>');
    }
}
document.getElementById('modalVariante').addEventListener('click', function(e) {
    if (e.target === this) cerrarModal();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>