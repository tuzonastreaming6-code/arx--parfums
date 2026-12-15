<?php
// Sin login requerido - página pública
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ARX Parfums — Carrito</title>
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
                        <a class="boton-menu" href="./tienda.php">
                            <i class="bi bi-arrow-return-left"></i> Seguir comprando
                        </a>
                    </li>
                    <li>
                        <a class="boton-menu active boton-carrito" href="./carrito.php">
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
        <h2 class="titulo-principal">Tu carrito</h2>
        <div class="contenedor-carrito">
            <p id="carrito-vacio" class="carrito-vacio">
                Tu carrito está vacío. <i class="bi bi-emoji-frown"></i><br><br>
                <a href="./tienda.php" style="color:inherit; text-decoration:underline;">
                    Ir a la tienda
                </a>
            </p>
            <div id="carrito-productos" class="carrito-productos disabled"></div>
            <div id="carrito-acciones" class="carrito-acciones disabled">
                <button id="carrito-acciones-vaciar" class="carrito-acciones-vaciar">
                    <i class="bi bi-trash"></i> Vaciar carrito
                </button>
                <div class="carrito-acciones-derecha">
                    <div class="carrito-acciones-total">
                        <p>Total:</p>
                        <p id="total">Gs. 0</p>
                    </div>
                    <button id="carrito-acciones-comprar" class="carrito-acciones-comprar">
                        Comprar ahora <i class="bi bi-bag-check"></i>
                    </button>
                </div>
            </div>
            <p id="carrito-comprado" class="carrito-comprado disabled">
                ¡Muchas gracias! Te contactaremos por WhatsApp. <i class="bi bi-emoji-laughing"></i>
            </p>
        </div>
    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="./js/carrito.js"></script>
<script src="./js/menu.js"></script>
</body>
</html>