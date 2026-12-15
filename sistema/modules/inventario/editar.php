<?php
require_once __DIR__ . '/../../config/config.php';
requierePermiso('inventario');
$pdo = conectarDB();
$tituloPagina = 'Editar producto';

$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stockAnterior = $pdo->prepare('SELECT stock_actual FROM productos WHERE id = ?');
    $stockAnterior->execute([$id]);
    $stockAnterior = (int)$stockAnterior->fetchColumn();
    $stockNuevo = isset($_POST['stock_actual']) && $_POST['stock_actual'] !== ''
        ? (int) $_POST['stock_actual']
        : $stockAnterior;
    // Mantener la imagen actual si no se sube una nueva.
    // (Antes usaba $producto['imagen'], pero acá $producto todavía no está
    //  cargado, quedaba en NULL y borraba la foto al guardar.)
    $imgActual = $pdo->prepare('SELECT imagen FROM productos WHERE id = ?');
    $imgActual->execute([$id]);
    $imagenNombre = $imgActual->fetchColumn() ?: null;
    if (!empty($_FILES['imagen']['name'])) {
    $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','webp'])) {
        $imagenNombre = 'prod_' . $id . '_' . time() . '.' . $ext;
        $destino = __DIR__ . '/../../assets/img/productos/' . $imagenNombre;
        move_uploaded_file($_FILES['imagen']['tmp_name'], $destino);
        }
       }
     $stmt = $pdo->prepare('UPDATE productos SET categoria_id=?, codigo=?, nombre=?, descripcion=?, precio_costo=?, precio_venta=?, stock_actual=?, stock_minimo=?, imagen=? WHERE id=?');
    $stmt->execute([
        $_POST['categoria_id'] ?: null,
        trim($_POST['codigo']),
        trim($_POST['nombre']),
        trim($_POST['descripcion']),
        (float)$_POST['precio_costo'],
        (float)$_POST['precio_venta'],
        $stockNuevo,
        (int)$_POST['stock_minimo'],
        $imagenNombre,
        $id,
    ]);

    // Si el stock cambio manualmente, registrar el ajuste en el kardex
    if ($stockNuevo !== $stockAnterior) {
        $diferencia = $stockNuevo - $stockAnterior;
        $tipo = $diferencia > 0 ? 'entrada' : 'salida';
        $pdo->prepare("INSERT INTO movimientos_stock (producto_id, tipo, cantidad, motivo, usuario_id, stock_resultante)
            VALUES (?, ?, ?, 'ajuste', ?, ?)")
            ->execute([$id, $tipo, abs($diferencia), $_SESSION['usuario_id'], $stockNuevo]);
    }

    registrarLog('editar', 'productos', $id, 'Producto editado: ' . trim($_POST['nombre']));
    redirigir(APP_URL_BASE . '/modules/inventario/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM productos WHERE id = ?');
$stmt->execute([$id]);
$producto = $stmt->fetch();

if (!$producto) {
    redirigir(APP_URL_BASE . '/modules/inventario/index.php');
}

$categorias = $pdo->query('SELECT * FROM categorias ORDER BY nombre')->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Editar producto</h1>
        <div class="topbar-sub"><?= htmlspecialchars($producto['nombre']) ?></div>
    </div>
    <a href="<?= APP_URL_BASE ?>/modules/inventario/index.php" class="btn btn-outline">Volver</a>
</div>

<div class="main-area">
    <div class="panel" style="max-width:560px;">
        <div class="panel-body">
            <Form method="POST" enctype="multipart/form-data">
                <div class="fila-2">
                    <div class="campo">
                        <label>Codigo</label>
                        <input type="text" name="codigo" value="<?= htmlspecialchars($producto['codigo']) ?>" required>
                    </div>
                    <div class="campo">
                        <label>Categoria</label>
                        <select name="categoria_id">
                            <option value="">Sin categoria</option>
                            <?php foreach ($categorias as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $c['id']==$producto['categoria_id']?'selected':'' ?>><?= htmlspecialchars($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="campo">
                    <label>Nombre del producto</label>
                    <input type="text" name="nombre" value="<?= htmlspecialchars($producto['nombre']) ?>" required>
                </div>
                <div class="campo">
                    <label>Descripcion</label>
                    <input type="text" name="descripcion" value="<?= htmlspecialchars($producto['descripcion']) ?>">
                </div>
                <div class="fila-2">
                    <div class="campo">
                        <label>Precio costo (Gs.)</label>
                        <input type="number" step="0.01" name="precio_costo" value="<?= $producto['precio_costo'] ?>" required>
                    </div>
                    <div class="campo">
                        <label>Precio venta (Gs.)</label>
                        <input type="number" step="0.01" name="precio_venta" value="<?= $producto['precio_venta'] ?>" required>
                    </div>
                </div>
                <div class="fila-2">
                    <div class="campo">
                         <label>Imagen del producto</label>
                            <?php if ($producto['imagen']): ?>
                               <div style="margin-bottom:10px;">
                                   <img src="<?= APP_URL_BASE ?>/assets/img/productos/<?= htmlspecialchars($producto['imagen']) ?>"
                                       style="width:100px; height:100px; object-fit:cover; border-radius:8px; border:1px solid var(--borde);">
                                       </div>
                                     <?php endif; ?>
                                         <input type="file" name="imagen" accept="image/*" style="padding:8px;">
                                           <p class="texto-2" style="font-size:12px; margin-top:4px;">JPG, PNG o WEBP. Dejar vacío para no cambiar.</p>
                                             </div>
                <div class="fila-2">
                    <div class="campo">
                        <label>Stock actual (unidades que tenés)</label>
                        <input type="number" name="stock_actual" value="<?= (int) $producto['stock_actual'] ?>" min="0" required>
                        <p class="texto-2" style="font-size:12px; margin-top:4px;">
                            Cambiá este número para reponer o corregir. Ej: si llegaron 2 más, sumalos acá.
                        </p>
                    </div>
                    <div class="campo">
                        <label>Stock minimo (alerta)</label>
                        <input type="number" name="stock_minimo" value="<?= $producto['stock_minimo'] ?>" required>
                    </div>
                </div>
                <button class="btn btn-dorado" style="width:100%; justify-content:center;">Guardar cambios</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>