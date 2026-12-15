let productosEnCarrito = [];
const carritoGuardado = localStorage.getItem("arx-carrito");
if (carritoGuardado) productosEnCarrito = JSON.parse(carritoGuardado);

const contenedorCarritoVacio     = document.querySelector("#carrito-vacio");
const contenedorCarritoProductos = document.querySelector("#carrito-productos");
const contenedorCarritoAcciones  = document.querySelector("#carrito-acciones");
const contenedorCarritoComprado  = document.querySelector("#carrito-comprado");
const botonVaciar                = document.querySelector("#carrito-acciones-vaciar");
const contenedorTotal            = document.querySelector("#total");
const botonComprar               = document.querySelector("#carrito-acciones-comprar");
const numerito                   = document.querySelector("#numerito");

const WHATSAPP = '595972511552'; // ← tu número

function cargarProductosCarrito() {
    actualizarNumerito();

    if (productosEnCarrito.length > 0) {
        contenedorCarritoVacio.classList.add("disabled");
        contenedorCarritoProductos.classList.remove("disabled");
        contenedorCarritoAcciones.classList.remove("disabled");
        contenedorCarritoComprado.classList.add("disabled");
        contenedorCarritoProductos.innerHTML = "";

        productosEnCarrito.forEach(producto => {
            const div = document.createElement("div");
            div.classList.add("carrito-producto");
            div.innerHTML = `
                <img class="carrito-producto-imagen" src="${producto.imagen}" alt="${producto.titulo}">
                <div class="carrito-producto-titulo">
                    <small>Título</small>
                    <h3>${producto.titulo}</h3>
                </div>
                <div class="carrito-producto-cantidad">
                    <small>Cantidad</small>
                    <p>${producto.cantidad}</p>
                </div>
                <div class="carrito-producto-precio">
                    <small>Precio</small>
                    <p>Gs. ${producto.precio.toLocaleString('es-PY')}</p>
                </div>
                <div class="carrito-producto-subtotal">
                    <small>Subtotal</small>
                    <p>Gs. ${(producto.precio * producto.cantidad).toLocaleString('es-PY')}</p>
                </div>
                <button class="carrito-producto-eliminar" id="${producto.id}">
                    <i class="bi bi-trash-fill"></i>
                </button>
            `;
            contenedorCarritoProductos.append(div);
        });

        document.querySelectorAll(".carrito-producto-eliminar").forEach(boton => {
            boton.addEventListener("click", eliminarDelCarrito);
        });

        actualizarTotal();
    } else {
        contenedorCarritoVacio.classList.remove("disabled");
        contenedorCarritoProductos.classList.add("disabled");
        contenedorCarritoAcciones.classList.add("disabled");
        contenedorCarritoComprado.classList.add("disabled");
    }
}

cargarProductosCarrito();

function eliminarDelCarrito(e) {
    const id = e.currentTarget.id;
    const index = productosEnCarrito.findIndex(p => p.id === id);
    if (index === -1) return;
    productosEnCarrito.splice(index, 1);
    localStorage.setItem("arx-carrito", JSON.stringify(productosEnCarrito));
    cargarProductosCarrito();

    Toastify({
        text: "Producto eliminado",
        duration: 3000,
        close: true,
        gravity: "top",
        position: "right",
        style: {
            background: "linear-gradient(to right, #c0504a, #e07070)",
            borderRadius: "2rem",
            textTransform: "uppercase",
            fontSize: ".75rem"
        },
        offset: { x: "1.5rem", y: "1.5rem" }
    }).showToast();
}

botonVaciar.addEventListener("click", () => {
    Swal.fire({
        title: "¿Vaciar el carrito?",
        icon: "question",
        html: `Se eliminarán ${productosEnCarrito.reduce((a,p) => a + p.cantidad, 0)} productos.`,
        showCancelButton: true,
        confirmButtonText: "Sí, vaciar",
        cancelButtonText: "Cancelar",
        confirmButtonColor: "#c9a24b"
    }).then(result => {
        if (result.isConfirmed) {
            productosEnCarrito = [];
            localStorage.setItem("arx-carrito", JSON.stringify(productosEnCarrito));
            cargarProductosCarrito();
        }
    });
});

function actualizarTotal() {
    const total = productosEnCarrito.reduce((a,p) => a + p.precio * p.cantidad, 0);
    contenedorTotal.innerText = `Gs. ${Math.round(total).toLocaleString('es-PY')}`;
}

botonComprar.addEventListener("click", () => {
    let msg = "🌟 *Hola ARX Parfums! Quiero hacer un pedido:*\n\n";
    productosEnCarrito.forEach((p, i) => {
        msg += `${i+1}. ${p.titulo} × ${p.cantidad} — Gs. ${Math.round(p.precio * p.cantidad).toLocaleString('es-PY')}\n`;
    });
    const total = productosEnCarrito.reduce((a,p) => a + p.precio * p.cantidad, 0);
    msg += `\n*Total: Gs. ${Math.round(total).toLocaleString('es-PY')}*`;
    msg += `\n\n_Enviado desde el catálogo ARX Parfums_ ✨`;

    const url = `https://wa.me/${WHATSAPP}?text=${encodeURIComponent(msg)}`;

    productosEnCarrito = [];
    localStorage.setItem("arx-carrito", JSON.stringify(productosEnCarrito));

    contenedorCarritoVacio.classList.add("disabled");
    contenedorCarritoProductos.classList.add("disabled");
    contenedorCarritoAcciones.classList.add("disabled");
    contenedorCarritoComprado.classList.remove("disabled");

    window.open(url, "_blank");
});

function actualizarNumerito() {
    if (!numerito) return;
    numerito.innerText = productosEnCarrito.reduce((a,p) => a + p.cantidad, 0);
}