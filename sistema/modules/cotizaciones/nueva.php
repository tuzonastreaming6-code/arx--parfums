
<?php
require_once __DIR__ . '/../../config/config.php';
requierePermiso('ventas');
$pdo = conectarDB();
$tituloPagina = 'Nueva cotización';

$productos = $pdo->query("SELECT id, codigo, nombre, precio_venta FROM productos WHERE activo=1 ORDER BY nombre")->fetchAll();
$clientes  = $pdo->query("SELECT id, nombre FROM clientes ORDER BY nombre")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clienteId     = (int)$_POST['cliente_id'] ?: null;
    $clienteNombre = trim($_POST['cliente_nombre'] ?? '');
    $notas         = trim($_POST['notas'] ?? '');
    $descuento     = (float)($_POST['descuento'] ?? 0);
    $items         = json_decode($_POST['items_json'] ?? '[]', true);

    if (!is_array($items) || count($items) === 0) {
        $error = 'Agregá al menos un producto.';
    } else {
        try {
            $pdo->beginTransaction();

            $subtotal = 0;
            foreach ($items as $it) {
                $subtotal += (float)$it['precio'] * (int)$it['cantidad'];
            }
            $total = max(0, $subtotal - $descuento);

            // Numero de cotizacion
            $ultimo = $pdo->query("SELECT numero FROM cotizaciones ORDER BY id DESC LIMIT 1")->fetchColumn();
            if (!$ultimo) {
                $numero = 'COT-0000001';
            } else {
                $n = (int)substr($ultimo, 4) + 1;
                $numero = 'COT-' . str_pad($n, 7, '0', STR_PAD_LEFT);
            }

            $stmt = $pdo->prepare("INSERT INTO cotizaciones (numero, cliente_id, cliente_nombre, usuario_id, subtotal, descuento, total, notas)
                VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$numero, $clienteId, $clienteNombre ?: null, $_SESSION['usuario_id'], $subtotal, $descuento, $total, $notas ?: null]);
            $cotizacionId = $pdo->lastInsertId();

            $stmtDet = $pdo->prepare("INSERT INTO cotizacion_detalle (cotizacion_id, producto_id, cantidad, precio_unitario, subtotal)
                VALUES (?,?,?,?,?)");
            foreach ($items as $it) {
                $sub = (float)$it['precio'] * (int)$it['cantidad'];
                $stmtDet->execute([$cotizacionId, (int)$it['producto_id'], (int)$it['cantidad'], (float)$it['precio'], $sub]);
            }

            registrarLog('crear', 'cotizaciones', $cotizacionId, 'Cotización ' . $numero . ' por ' . moneda($total));
            $pdo->commit();

            redirigir(APP_URL_BASE . '/modules/cotizaciones/comprobante.php?id=' . $cotizacionId);

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Nueva cotización</h1>
        <div class="topbar-sub">Seleccioná los productos y generá el comprobante</div>
    </div>
    <a href="<?= APP_URL_BASE ?>/modules/cotizaciones/index.php" class="btn btn-outline">Volver</a>
</div>

<div class="main-area">

    <?php if ($error): ?>
        <div class="alerta alerta-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="pos-layout">

        <!-- Productos -->
        <div class="panel">
            <div class="panel-header">
                <h3>Productos</h3>
                <input type="text" id="buscarProd" placeholder="Buscar..." style="width:200px;">
            </div>
            <div class="panel-body">
                <div class="grid-productos-pos" id="gridProductos">
                    <?php foreach ($productos as $p): ?>
                    <div class="prod-card"
                         data-nombre="<?= htmlspecialchars(strtolower($p['nombre'])) ?>"
                         data-codigo="<?= htmlspecialchars(strtolower($p['codigo'])) ?>"
                         onclick="agregar(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nombre'])) ?>', <?= $p['precio_venta'] ?>)">
                        <div class="nombre"><?= htmlspecialchars($p['nombre']) ?></div>
                        <div class="precio"><?= moneda($p['precio_venta']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Cotización -->
        <div class="panel">
            <div class="panel-header"><h3>Cotización</h3></div>
            <div class="panel-body">

                <div class="campo">
                    <label>Cliente</label>
                    <input type="text" id="clienteInput" placeholder="Nombre del cliente (opcional)"
                           autocomplete="off" oninput="filtrarClientes(this.value)">
                    <input type="hidden" id="clienteId" value="">
                    <div id="clienteSugerencias" style="display:none; background:var(--fondo); border:1px solid var(--borde-claro); border-radius:var(--radio); margin-top:4px; max-height:160px; overflow-y:auto; position:relative; z-index:20;"></div>
                </div>

                <div id="listaItems" style="max-height:260px; overflow-y:auto; margin:14px 0;">
                    <p class="texto-2" id="listaVacia">No hay productos agregados.</p>
                </div>

                <div class="carrito-total">
                    <span class="carrito-total-label">Subtotal</span>
                    <span id="subtotalVal" style="font-size:16px; color:var(--texto);">Gs. 0</span>
                </div>

                <div class="campo" style="margin-top:12px;">
                    <label>Descuento (Gs.)</label>
                    <input type="number" id="descuentoInput" min="0" value="0" oninput="renderItems()">
                </div>

                <div class="carrito-total">
                    <span class="carrito-total-label">Total</span>
                    <span class="carrito-total-valor" id="totalVal">Gs. 0</span>
                </div>

                <div class="campo" style="margin-top:12px;">
                    <label>Notas (opcional)</label>
                    <input type="text" id="notasInput" placeholder="Ej: Válido por 7 días">
                </div>

                <form method="POST" id="formCot" style="margin-top:14px;">
                    <input type="hidden" name="cliente_id"     id="hClienteId">
                    <input type="hidden" name="cliente_nombre" id="hClienteNombre">
                    <input type="hidden" name="descuento"      id="hDescuento">
                    <input type="hidden" name="notas"          id="hNotas">
                    <input type="hidden" name="items_json"     id="hItems">
                    <button type="button" class="btn btn-dorado btn-lg w-full"
                            style="justify-content:center;" onclick="confirmar()">
                        Generar cotización
                    </button>
                </form>
                <p id="msg" style="font-size:13px; margin-top:8px; color:var(--rojo);"></p>
            </div>
        </div>
    </div>
</div>

<script>
let items = [];
const clientesDB = <?= json_encode($clientes) ?>;

function agregar(id, nombre, precio) {
    const ex = items.find(i => i.producto_id === id);
    if (ex) { ex.cantidad++; }
    else { items.push({ producto_id: id, nombre, precio, cantidad: 1 }); }
    renderItems();
}

function cambiarCantidad(id, d) {
    const it = items.find(i => i.producto_id === id);
    if (!it) return;
    it.cantidad = Math.max(1, it.cantidad + d);
    renderItems();
}

function quitarItem(id) {
    items = items.filter(i => i.producto_id !== id);
    renderItems();
}

function renderItems() {
    const lista = document.getElementById('listaItems');
    const descuento = parseFloat(document.getElementById('descuentoInput').value) || 0;

    if (items.length === 0) {
        lista.innerHTML = '<p class="texto-2" id="listaVacia">No hay productos agregados.</p>';
        document.getElementById('subtotalVal').textContent = 'Gs. 0';
        document.getElementById('totalVal').textContent = 'Gs. 0';
        return;
    }

    let subtotal = 0;
    lista.innerHTML = items.map(it => {
        const sub = it.precio * it.cantidad;
        subtotal += sub;
        return '<div class="carrito-item">' +
            '<div style="flex:1"><div style="font-size:13.5px;font-weight:600;">' + it.nombre + '</div>' +
            '<div class="texto-2" style="font-size:12px;">Gs. ' + it.precio.toLocaleString('es-PY') + ' c/u</div></div>' +
            '<div class="qty-ctrl">' +
            '<button class="btn btn-outline btn-icono btn-sm" onclick="cambiarCantidad(' + it.producto_id + ',-1)">−</button>' +
            '<span>' + it.cantidad + '</span>' +
            '<button class="btn btn-outline btn-icono btn-sm" onclick="cambiarCantidad(' + it.producto_id + ',1)">+</button>' +
            '<button class="btn btn-outline btn-icono btn-sm" onclick="quitarItem(' + it.producto_id + ')" style="color:var(--rojo);">×</button>' +
            '</div></div>';
    }).join('');

    const total = Math.max(0, subtotal - descuento);
    document.getElementById('subtotalVal').textContent = 'Gs. ' + Math.round(subtotal).toLocaleString('es-PY');
    document.getElementById('totalVal').textContent    = 'Gs. ' + Math.round(total).toLocaleString('es-PY');
}

function filtrarClientes(q) {
    const caja = document.getElementById('clienteSugerencias');
    document.getElementById('clienteId').value = '';
    if (q.length < 1) { caja.style.display = 'none'; return; }
    const filtrados = clientesDB.filter(c => c.nombre.toLowerCase().includes(q.toLowerCase()));
    let html = '';
    filtrados.forEach(c => {
        const n = c.nombre.replace(/'/g, "\\'");
        html += '<div onclick="selCliente(' + c.id + ',\'' + n + '\')" style="padding:10px 14px;cursor:pointer;font-size:13.5px;border-bottom:1px solid var(--borde);" onmouseover="this.style.background=\'var(--dorado-bg)\'" onmouseout="this.style.background=\'\'">' + c.nombre + '</div>';
    });
    caja.innerHTML = html || '<div style="padding:10px 14px;font-size:13px;color:var(--texto-2);">Sin resultados — se usará el nombre ingresado</div>';
    caja.style.display = 'block';
}

function selCliente(id, nombre) {
    document.getElementById('clienteId').value    = id;
    document.getElementById('clienteInput').value = nombre;
    document.getElementById('clienteSugerencias').style.display = 'none';
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('#clienteInput') && !e.target.closest('#clienteSugerencias')) {
        document.getElementById('clienteSugerencias').style.display = 'none';
    }
});

document.getElementById('buscarProd').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#gridProductos .prod-card').forEach(c => {
        c.style.display = (c.dataset.nombre.includes(q) || c.dataset.codigo.includes(q)) ? '' : 'none';
    });
});

function confirmar() {
    const msg = document.getElementById('msg');
    if (items.length === 0) { msg.textContent = 'Agregá al menos un producto.'; return; }
    document.getElementById('hClienteId').value     = document.getElementById('clienteId').value;
    document.getElementById('hClienteNombre').value = document.getElementById('clienteInput').value;
    document.getElementById('hDescuento').value     = document.getElementById('descuentoInput').value;
    document.getElementById('hNotas').value         = document.getElementById('notasInput').value;
    document.getElementById('hItems').value         = JSON.stringify(items);
    document.getElementById('formCot').submit();
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>