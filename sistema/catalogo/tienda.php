<?php
require_once __DIR__ . '/../config/database.php';
try {
    $pdo = conectarDB();
    $categorias = $pdo->query("SELECT * FROM categorias ORDER BY id")->fetchAll();
} catch (Exception $e) {
    $categorias = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ARX Parfums — Tienda</title>
    <link rel="icon" href="/arx-parfums/assets/img/logo.jpg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
    <link rel="stylesheet" href="./css/main.css">
</head>
<body>
<div class="wrapper">

    <header class="header-mobile">
        <h1 class="logo">ARX <span style="font-size:.6em;letter-spacing:.2em;">PARFUMS</span></h1>
        <button class="open-menu" id="open-menu">
            <i class="bi bi-list"></i>
        </button>
    </header>

    <aside>
        <button class="close-menu" id="close-menu">
            <i class="bi bi-x"></i>
        </button>
        <div>
            <header>
                <div class="sidebar-logo-wrap">
                    <img src="/arx-parfums/assets/img/logo.jpg" alt="ARX Parfums">
                    <div>
                        <h1 class="logo">ARX</h1>
                        <span class="logo-sub">PARFUMS</span>
                    </div>
                </div>
            </header>
            <nav>
                <ul class="menu">
                    <li>
                        <button id="todos" class="boton-menu boton-categoria active">
                            <i class="bi bi-hand-index-thumb-fill"></i> Todos los productos
                        </button>
                    </li>
                    <?php foreach ($categorias as $cat): ?>
                    <li>
                        <button id="cat_<?= $cat['id'] ?>" class="boton-menu boton-categoria">
                            <i class="bi bi-hand-index-thumb"></i> <?= htmlspecialchars($cat['nombre']) ?>
                        </button>
                    </li>
                    <?php endforeach; ?>
                    <li>
                        <a class="boton-menu boton-carrito" href="./carrito.php">
                            <i class="bi bi-cart-fill"></i> Carrito
                            <span id="numerito" class="numerito">0</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
        <footer>
            <p class="texto-footer">© 2025 ARX Parfums</p>
        </footer>
    </aside>

    <main>
        <h2 class="titulo-principal" id="titulo-principal">Todos los productos</h2>

        <div class="barra-herramientas">
            <div class="buscador-wrap">
                <i class="bi bi-search buscador-icono"></i>
                <input type="text" id="buscador" class="buscador" placeholder="Buscar producto...">
            </div>
            <select id="ordenar" class="ordenar-select">
                <option value="default">Ordenar por</option>
                <option value="menor">Precio: menor a mayor</option>
                <option value="mayor">Precio: mayor a menor</option>
                <option value="az">Nombre: A → Z</option>
                <option value="za">Nombre: Z → A</option>
            </select>
        </div>
        <p class="contador-productos" id="contador-productos">Mostrando 0 productos</p>

        <div id="contenedor-productos" class="contenedor-productos"></div>
    </main>

</div>

<!-- Lightbox -->
<div id="lightbox">
    <button id="lightbox-cerrar">&times;</button>
    <img id="lightbox-img" src="" alt="">
</div>

<!-- Carrito flotante -->
<a href="./carrito.php" class="carrito-flotante" id="carrito-flotante">
    <i class="bi bi-cart-fill"></i>
    <span class="numerito-flotante" id="numerito-flotante">0</span>
</a>

<script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
<script src="./js/main.js"></script>
<script src="./js/menu.js"></script>
<script>
    const lightbox       = document.getElementById("lightbox");
    const lightboxImg    = document.getElementById("lightbox-img");
    const lightboxCerrar = document.getElementById("lightbox-cerrar");
    let zoom = false;

    document.addEventListener("click", (e) => {
        if (e.target.classList.contains("producto-imagen")) {
            lightboxImg.src = e.target.src;
            lightboxImg.style.transform = "scale(1)";
            zoom = false;
            lightbox.style.display = "flex";
            document.body.style.overflow = "hidden";
        }
    });

    lightboxImg.addEventListener("click", (e) => {
        e.stopPropagation();
        zoom = !zoom;
        lightboxImg.style.transform = zoom ? "scale(2)" : "scale(1)";
        lightboxImg.style.cursor    = zoom ? "zoom-out" : "zoom-in";
    });

    lightboxCerrar.addEventListener("click", cerrarLightbox);
    lightbox.addEventListener("click", cerrarLightbox);
    document.addEventListener("keydown", (e) => { if (e.key === "Escape") cerrarLightbox(); });

    function cerrarLightbox() {
        lightbox.style.display = "none";
        document.body.style.overflow = "";
        zoom = false;
    }
</script>
</body>
</html>