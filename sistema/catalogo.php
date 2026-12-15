<?php
require_once __DIR__ . '/config/database.php';

$productos = [];
$categorias = [];

try {
    $pdo = conectarDB();
    $categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll();
    $productos  = $pdo->query("
        SELECT p.*, c.nombre AS categoria
        FROM productos p
        LEFT JOIN categorias c ON c.id = p.categoria_id
        WHERE p.activo = 1
        ORDER BY p.nombre
    ")->fetchAll();
} catch (Exception $e) {}

$whatsapp = '595972511552'; // numero sin + ni espacios
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ARX Parfums — Catálogo</title>
<link rel="icon" href="/arx-parfums/assets/img/logo.jpg">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --negro: #111111;
    --panel: #1a1a1a;
    --borde: #2a2a2a;
    --dorado: #c9a24b;
    --dorado-claro: #e2b96a;
    --dorado-bg: rgba(201,162,75,0.10);
    --texto: #f0ece4;
    --texto-2: #8a8680;
    --verde: #25D366;
    --radio: 12px;
    --sidebar: 220px;
}
* { box-sizing:border-box; margin:0; padding:0; }
body { background:var(--negro); color:var(--texto); font-family:'Inter',sans-serif; font-size:14px; }
a { text-decoration:none; color:inherit; }

/* ── Layout ── */
.layout { display:flex; min-height:100vh; }

/* ── Sidebar ── */
.sidebar {
    width: var(--sidebar);
    background: var(--panel);
    border-right: 1px solid var(--borde);
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0; left: 0;
    height: 100vh;
    overflow-y: auto;
    z-index: 10;
    padding-bottom: 20px;
}
.sidebar-brand {
    display: flex; align-items: center; gap: 10px;
    padding: 20px 16px 16px;
    border-bottom: 1px solid var(--borde);
    margin-bottom: 12px;
}
.sidebar-brand img { width:38px; height:38px; border-radius:50%; object-fit:cover; border:1.5px solid var(--dorado); }
.sidebar-brand .nombre { font-family:'Cormorant Garamond',serif; font-size:17px; color:var(--dorado-claro); letter-spacing:0.08em; line-height:1.1; }
.sidebar-brand .sub { font-size:9px; letter-spacing:0.18em; color:var(--texto-2); }

.nav-titulo { font-size:10px; letter-spacing:0.12em; text-transform:uppercase; color:var(--texto-2); padding:12px 16px 5px; font-weight:600; }
.cat-item {
    display: flex; align-items: center; gap: 8px;
    padding: 9px 16px; cursor: pointer;
    color: var(--texto-2); font-size:13.5px;
    border-left: 2.5px solid transparent;
    transition: all 0.12s;
}
.cat-item:hover { color:var(--texto); background:rgba(255,255,255,0.04); }
.cat-item.activo { color:var(--dorado-claro); background:var(--dorado-bg); border-left-color:var(--dorado); }

.sidebar-carrito {
    margin: 16px; padding: 12px 14px;
    background: var(--dorado-bg);
    border: 1px solid var(--dorado);
    border-radius: var(--radio);
    cursor: pointer;
    display: flex; align-items: center; justify-content: space-between;
    transition: background 0.12s;
}
.sidebar-carrito:hover { background: rgba(201,162,75,0.18); }
.sidebar-carrito .label { font-size:13px; font-weight:600; color:var(--dorado-claro); }
.carrito-badge {
    background: var(--dorado); color: #111;
    border-radius: 100px; font-size:11px; font-weight:700;
    padding: 2px 8px; min-width:22px; text-align:center;
}

/* ── Contenido ── */
.contenido {
    margin-left: var(--sidebar);
    flex: 1; padding: 28px 28px 60px;
}

.page-titulo {
    font-family:'Cormorant Garamond',serif;
    font-size:28px; font-weight:700;
    letter-spacing:0.06em; text-transform:uppercase;
    color:var(--texto); margin-bottom:18px;
}

.buscador-wrap { margin-bottom:20px; position:relative; }
.buscador-wrap input {
    width:100%; padding:11px 16px 11px 42px;
    background:var(--panel); border:1.5px solid var(--borde);
    border-radius:var(--radio); color:var(--texto);
    font-size:14px; font-family:'Inter',sans-serif;
    transition: border-color 0.15s;
}
.buscador-wrap input:focus { outline:none; border-color:var(--dorado); }
.buscador-wrap .ico { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--texto-2); font-size:15px; }
.contador { font-size:13px; color:var(--texto-2); margin-bottom:16px; }

/* ── Grid de productos ── */
.grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 16px;
}

.prod-card {
    background: var(--panel);
    border: 1px solid var(--borde);
    border-radius: var(--radio);
    overflow: hidden;
    transition: border-color 0.15s, transform 0.15s;
    display: flex; flex-direction: column;
}
.prod-card:hover { border-color:var(--dorado); transform:translateY(-2px); }

.prod-img-wrap {
    width:100%; aspect-ratio:1;
    background:#161616; overflow:hidden;
    cursor:zoom-in; position:relative;
}
.prod-img-wrap img {
    width:100%; height:100%; object-fit:cover;
    transition: transform 0.3s;
}
.prod-img-wrap:hover img { transform:scale(1.06); }
.prod-sin-img {
    width:100%; height:100%;
    display:flex; align-items:center; justify-content:center;
    color:var(--texto-2); font-size:36px;
}

.prod-info { padding:14px; flex:1; display:flex; flex-direction:column; gap:6px; }
.prod-nombre { font-size:14px; font-weight:600; color:var(--texto); line-height:1.3; }
.prod-desc { font-size:12px; color:var(--texto-2); line-height:1.4; }
.prod-precio { font-family:'Cormorant Garamond',serif; font-size:20px; color:var(--dorado-claro); font-weight:600; margin-top:auto; }
.prod-stock-agotado { font-size:11px; color:#c0504a; font-weight:600; }

.btn-agregar {
    margin:0 14px 14px;
    padding:9px;
    background:var(--dorado); color:#111;
    border:none; border-radius:8px;
    font-size:13px; font-weight:700;
    cursor:pointer; font-family:'Inter',sans-serif;
    transition:background 0.12s;
}
.btn-agregar:hover { background:var(--dorado-claro); }
.btn-agregar:disabled { background:#333; color:#666; cursor:not-allowed; }

/* ── Modal zoom ── */
.zoom-overlay {
    display:none; position:fixed; inset:0;
    background:rgba(0,0,0,0.92);
    z-index:100; align-items:center; justify-content:center;
    cursor:zoom-out;
}
.zoom-overlay.activo { display:flex; }
.zoom-overlay img { max-width:90vw; max-height:90vh; object-fit:contain; border-radius:8px; }

/* ── Panel carrito ── */
.carrito-overlay {
    display:none; position:fixed; inset:0;
    background:rgba(0,0,0,0.7);
    z-index:90;
}
.carrito-overlay.activo { display:block; }

.carrito-panel {
    position:fixed; top:0; right:-440px;
    width:420px; height:100vh;
    background:var(--panel);
    border-left:1px solid var(--borde);
    z-index:95;
    display:flex; flex-direction:column;
    transition:right 0.25s ease;
    overflow:hidden;
}
.carrito-panel.activo { right:0; }

.carrito-header {
    display:flex; align-items:center; justify-content:space-between;
    padding:20px 22px;
    border-bottom:1px solid var(--borde);
}
.carrito-header h2 { font-size:18px; font-family:'Cormorant Garamond',serif; }
.btn-cerrar-carrito {
    background:none; border:none; color:var(--texto-2);
    font-size:22px; cursor:pointer; padding:4px 8px; border-radius:6px;
}
.btn-cerrar-carrito:hover { background:var(--borde); color:var(--texto); }

.carrito-items { flex:1; overflow-y:auto; padding:16px 22px; }
.carrito-vacio { text-align:center; padding:60px 20px; color:var(--texto-2); }
.carrito-vacio .ico { font-size:48px; margin-bottom:12px; }

.carrito-item {
    display:flex; gap:12px; align-items:center;
    padding:12px 0; border-bottom:1px solid var(--borde);
}
.carrito-item:last-child { border-bottom:none; }
.carrito-item-img {
    width:52px; height:52px; border-radius:8px;
    object-fit:cover; background:#161616; flex-shrink:0;
}
.carrito-item-info { flex:1; min-width:0; }
.carrito-item-nombre { font-size:13.5px; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.carrito-item-precio { font-size:12px; color:var(--texto-2); margin-top:2px; }
.carrito-item-subtotal { font-size:13px; font-weight:700; color:var(--dorado-claro); white-space:nowrap; }

.qty-ctrl { display:flex; align-items:center; gap:6px; margin-top:6px; }
.qty-btn {
    width:24px; height:24px; border-radius:6px;
    background:var(--borde); border:none; color:var(--texto);
    cursor:pointer; font-size:14px; display:flex; align-items:center; justify-content:center;
}
.qty-btn:hover { background:var(--dorado); color:#111; }
.qty-num { font-size:13px; font-weight:700; min-width:20px; text-align:center; }

.carrito-footer {
    padding:20px 22px;
    border-top:1px solid var(--borde);
    background:var(--panel);
}
.carrito-total-fila {
    display:flex; justify-content:space-between; align-items:center;
    margin-bottom:16px;
}
.carrito-total-label { font-size:14px; color:var(--texto-2); }
.carrito-total-valor { font-family:'Cormorant Garamond',serif; font-size:28px; color:var(--dorado-claro); font-weight:700; }

.btn-whatsapp {
    width:100%; padding:14px;
    background:var(--verde); color:#fff;
    border:none; border-radius:var(--radio);
    font-size:15px; font-weight:700;
    cursor:pointer; font-family:'Inter',sans-serif;
    display:flex; align-items:center; justify-content:center; gap:10px;
    transition:opacity 0.12s;
}
.btn-whatsapp:hover { opacity:0.9; }
.btn-vaciar {
    width:100%; padding:9px;
    background:none; color:var(--texto-2);
    border:none; font-size:12px; cursor:pointer;
    margin-top:8px; font-family:'Inter',sans-serif;
    text-decoration:underline;
}
.btn-vaciar:hover { color:var(--rojo, #c0504a); }

/* ── Responsive ── */
@media (max-width:768px) {
    .sidebar { display:none; }
    .contenido { margin-left:0; padding:16px 14px 80px; }
    .carrito-panel { width:100%; right:-100%; }
    .grid { grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); gap:12px; }
    .fab-carrito {
        display:flex !important;
    }
}

.fab-carrito {
    display:none;
    position:fixed; bottom:24px; right:24px;
    background:var(--dorado); color:#111;
    border:none; border-radius:100px;
    padding:14px 20px;
    font-size:14px; font-weight:700;
    cursor:pointer; z-index:50;
    align-items:center; gap:8px;
    box-shadow:0 4px 20px rgba(0,0,0,0.4);
}
</style>
</head>
<body>

<div class="layout">

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <img src="/arx-parfums/assets/img/logo.jpg" alt="ARX Parfums">
            <div>
                <div class="nombre">ARX</div>
                <div class="sub">PARFUMS</div>
            </div>
        </div>

        <div class="nav-titulo">Categorías</div>
        <div class="cat-item activo" onclick="filtrar('')" id="cat-todas">Todos los productos</div>
        <?php foreach ($categorias as $cat): ?>
        <div class="cat-item" onclick="filtrar('<?= htmlspecialchars($cat['nombre']) ?>')" id="cat-<?= $cat['id'] ?>">
            <?= htmlspecialchars($cat['nombre']) ?>
        </div>
        <?php endforeach; ?>

        <div style="margin-top:auto; padding-top:20px;">
            <div class="sidebar-carrito" onclick="abrirCarrito()">
                <span class="label">🛒 Carrito</span>
                <span class="carrito-badge" id="badge-sidebar">0</span>
            </div>
        </div>
    </aside>

    <!-- Contenido -->
    <main class="contenido">
        <div class="page-titulo">Todos los productos</div>

        <div class="buscador-wrap">
            <span class="ico">🔍</span>
            <input type="text" id="buscador" placeholder="Buscar producto..." oninput="buscar(this.value)">
        </div>

        <div class="contador" id="contador"><?= count($productos) ?> productos</div>

        <div class="grid" id="gridProductos">
            <?php foreach ($productos as $p):
                $img = $p['imagen'] ? '/arx-parfums/assets/img/productos/' . htmlspecialchars($p['imagen']) : null;
                $sinStock = $p['stock_actual'] <= 0;
            ?>
            <div class="prod-card"
                 data-nombre="<?= htmlspecialchars(strtolower($p['nombre'])) ?>"
                 data-categoria="<?= htmlspecialchars($p['categoria'] ?? '') ?>"
                 data-id="<?= $p['id'] ?>">

                <!-- Imagen con zoom -->
                <div class="prod-img-wrap" onclick="<?= $img ? "zoomImg('" . $img . "')" : '' ?>">
                    <?php if ($img): ?>
                        <img src="<?= $img ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="prod-sin-img">🧴</div>
                    <?php endif; ?>
                </div>

                <div class="prod-info">
                    <div class="prod-nombre"><?= htmlspecialchars($p['nombre']) ?></div>
                    <?php if ($p['descripcion']): ?>
                    <div class="prod-desc"><?= htmlspecialchars($p['descripcion']) ?></div>
                    <?php endif; ?>
                    <div class="prod-precio">Gs. <?= number_format($p['precio_venta'], 0, ',', '.') ?></div>
                    <?php if ($sinStock): ?>
                    <div class="prod-stock-agotado">Sin stock</div>
                    <?php endif; ?>
                </div>

                <button class="btn-agregar"
                    <?= $sinStock ? 'disabled' : '' ?>
                    onclick="agregarAlCarrito(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nombre'])) ?>', <?= $p['precio_venta'] ?>, '<?= $img ?? '' ?>')">
                    <?= $sinStock ? 'Sin stock' : 'AGREGAR' ?>
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>

<!-- FAB móvil -->
<button class="fab-carrito" onclick="abrirCarrito()">
    🛒 Carrito <span id="badge-fab">0</span>
</button>

<!-- Modal zoom -->
<div class="zoom-overlay" id="zoomOverlay" onclick="cerrarZoom()">
    <img id="zoomImg" src="" alt="">
</div>

<!-- Overlay carrito -->
<div class="carrito-overlay" id="carritoOverlay" onclick="cerrarCarrito()"></div>

<!-- Panel carrito -->
<div class="carrito-panel" id="carritoPanel">
    <div class="carrito-header">
        <h2>🛒 Tu carrito</h2>
        <button class="btn-cerrar-carrito" onclick="cerrarCarrito()">×</button>
    </div>

    <div class="carrito-items" id="carritoItems">
        <div class="carrito-vacio" id="carritoVacio">
            <div class="ico">🛒</div>
            <div>Tu carrito está vacío</div>
        </div>
    </div>

    <div class="carrito-footer">
        <div class="carrito-total-fila">
            <span class="carrito-total-label">Total</span>
            <span class="carrito-total-valor" id="carritoTotal">Gs. 0</span>
        </div>
        <button class="btn-whatsapp" onclick="comprarPorWhatsApp()">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            Comprar por WhatsApp
        </button>
        <button class="btn-vaciar" onclick="vaciarCarrito()">🗑 Vaciar carrito</button>
    </div>
</div>

<script>
let carrito = [];
const whatsapp = '<?= $whatsapp ?>';

// ── Zoom ──────────────────────────────────────────
function zoomImg(src) {
    document.getElementById('zoomImg').src = src;
    document.getElementById('zoomOverlay').classList.add('activo');
}
function cerrarZoom() {
    document.getElementById('zoomOverlay').classList.remove('activo');
}

// ── Filtro por categoría ──────────────────────────
function filtrar(categoria) {
    document.querySelectorAll('.cat-item').forEach(el => el.classList.remove('activo'));
    if (categoria === '') {
        document.getElementById('cat-todas').classList.add('activo');
    }

    let visible = 0;
    document.querySelectorAll('.prod-card').forEach(card => {
        const coincide = categoria === '' || card.dataset.categoria === categoria;
        card.style.display = coincide ? '' : 'none';
        if (coincide) visible++;
    });
    document.getElementById('contador').textContent = visible + ' productos';

    // Marcar activo
    document.querySelectorAll('.cat-item').forEach(el => {
        if (el.textContent.trim() === categoria) el.classList.add('activo');
    });
}

// ── Buscador ──────────────────────────────────────
function buscar(q) {
    const ql = q.toLowerCase();
    let visible = 0;
    document.querySelectorAll('.prod-card').forEach(card => {
        const ok = card.dataset.nombre.includes(ql);
        card.style.display = ok ? '' : 'none';
        if (ok) visible++;
    });
    document.getElementById('contador').textContent = visible + ' productos';
}

// ── Carrito ───────────────────────────────────────
function agregarAlCarrito(id, nombre, precio, img) {
    const ex = carrito.find(i => i.id === id);
    if (ex) {
        ex.cantidad++;
    } else {
        carrito.push({ id, nombre, precio, img, cantidad: 1 });
    }
    renderCarrito();
    abrirCarrito();
}

function cambiarCantidad(id, delta) {
    const it = carrito.find(i => i.id === id);
    if (!it) return;
    it.cantidad = Math.max(1, it.cantidad + delta);
    renderCarrito();
}

function quitarItem(id) {
    carrito = carrito.filter(i => i.id !== id);
    renderCarrito();
}

function vaciarCarrito() {
    if (confirm('¿Vaciar el carrito?')) {
        carrito = [];
        renderCarrito();
    }
}

function renderCarrito() {
    const lista  = document.getElementById('carritoItems');
    const vacio  = document.getElementById('carritoVacio');
    const total  = carrito.reduce((s, i) => s + i.precio * i.cantidad, 0);
    const cant   = carrito.reduce((s, i) => s + i.cantidad, 0);

    // badges
    document.getElementById('badge-sidebar').textContent = cant;
    document.getElementById('badge-fab').textContent = cant;
    document.getElementById('carritoTotal').textContent = 'Gs. ' + Math.round(total).toLocaleString('es-PY');

    if (carrito.length === 0) {
        lista.innerHTML = '<div class="carrito-vacio"><div class="ico">🛒</div><div>Tu carrito está vacío</div></div>';
        return;
    }

    lista.innerHTML = carrito.map(it => {
        const sub = it.precio * it.cantidad;
        const imgTag = it.img
            ? '<img class="carrito-item-img" src="' + it.img + '" alt="">'
            : '<div class="carrito-item-img" style="display:flex;align-items:center;justify-content:center;font-size:22px;">🧴</div>';
        return '<div class="carrito-item">' +
            imgTag +
            '<div class="carrito-item-info">' +
                '<div class="carrito-item-nombre">' + it.nombre + '</div>' +
                '<div class="carrito-item-precio">Gs. ' + it.precio.toLocaleString('es-PY') + ' c/u</div>' +
                '<div class="qty-ctrl">' +
                    '<button class="qty-btn" onclick="cambiarCantidad(' + it.id + ',-1)">−</button>' +
                    '<span class="qty-num">' + it.cantidad + '</span>' +
                    '<button class="qty-btn" onclick="cambiarCantidad(' + it.id + ',1)">+</button>' +
                    '<button class="qty-btn" onclick="quitarItem(' + it.id + ')" style="margin-left:4px;font-size:12px;">🗑</button>' +
                '</div>' +
            '</div>' +
            '<div class="carrito-item-subtotal">Gs. ' + Math.round(sub).toLocaleString('es-PY') + '</div>' +
        '</div>';
    }).join('');
}

function abrirCarrito() {
    document.getElementById('carritoPanel').classList.add('activo');
    document.getElementById('carritoOverlay').classList.add('activo');
}

function cerrarCarrito() {
    document.getElementById('carritoPanel').classList.remove('activo');
    document.getElementById('carritoOverlay').classList.remove('activo');
}

// ── WhatsApp ──────────────────────────────────────
function comprarPorWhatsApp() {
    if (carrito.length === 0) {
        alert('Tu carrito está vacío.');
        return;
    }

    const total = carrito.reduce((s, i) => s + i.precio * i.cantidad, 0);

    let msg = '🛍 *Hola ARX Parfums! Quiero hacer un pedido:*\n\n';
    carrito.forEach((it, i) => {
        msg += (i+1) + '. ' + it.nombre + ' × ' + it.cantidad + ' — Gs. ' + Math.round(it.precio * it.cantidad).toLocaleString('es-PY') + '\n';
    });
    msg += '\n*Total: Gs. ' + Math.round(total).toLocaleString('es-PY') + '*';
    msg += '\n\n_Enviado desde el catálogo ARX Parfums_ 🌟';

    const url = 'https://wa.me/+5950971576219' + whatsapp + '?text=' + encodeURIComponent(msg);
    window.open(url, '_blank');
}
</script>

</body>
</html>