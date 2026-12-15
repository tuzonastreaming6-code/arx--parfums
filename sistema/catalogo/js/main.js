let productos = [];
let productosEnCarrito = [];
let categoriaActual = "todos";

const API_URL = '/arx-parfums/api/catalogo_productos.php';

const contenedorProductos = document.querySelector("#contenedor-productos");
const botonesCategorias   = document.querySelectorAll(".boton-categoria");
const tituloPrincipal     = document.querySelector("#titulo-principal");
const numerito            = document.querySelector("#numerito");
const buscador            = document.querySelector("#buscador");
const ordenarSelect       = document.querySelector("#ordenar");
const contadorProductos   = document.querySelector("#contador-productos");

const carritoGuardado = localStorage.getItem("arx-carrito");
if (carritoGuardado) {
    productosEnCarrito = JSON.parse(carritoGuardado);
    actualizarNumerito();
}

fetch(API_URL)
    .then(r => { if (!r.ok) throw new Error(); return r.json(); })
    .then(data => { productos = data; aplicarFiltros(); })
    .catch(() => {
        contenedorProductos.innerHTML = "<p style='color:#888;padding:1rem;'>Error al cargar los productos.</p>";
    });

function aplicarFiltros() {
    let resultado = [...productos];

    if (categoriaActual !== "todos") {
        resultado = resultado.filter(p => p.categoria.id === categoriaActual);
    }

    const busqueda = buscador ? buscador.value.trim().toLowerCase() : '';
    if (busqueda) {
        resultado = resultado.filter(p =>
            p.titulo.toLowerCase().includes(busqueda) ||
            (p.descripcion && p.descripcion.toLowerCase().includes(busqueda))
        );
    }

    const orden = ordenarSelect ? ordenarSelect.value : 'default';
    if (orden === "menor") resultado.sort((a,b) => a.precio - b.precio);
    if (orden === "mayor") resultado.sort((a,b) => b.precio - a.precio);
    if (orden === "az")    resultado.sort((a,b) => a.titulo.localeCompare(b.titulo));
    if (orden === "za")    resultado.sort((a,b) => b.titulo.localeCompare(a.titulo));

    cargarProductos(resultado);
}

function cargarProductos(productosElegidos) {
    contenedorProductos.innerHTML = "";
    const cant = productosElegidos.length;
    if (contadorProductos) {
        contadorProductos.innerText = `Mostrando ${cant} producto${cant !== 1 ? "s" : ""}`;
    }
    if (cant === 0) {
        contenedorProductos.innerHTML = "<p style='color:#888;padding:1rem;'>No se encontraron productos.</p>";
        return;
    }

    productosElegidos.forEach(producto => {
        const div = document.createElement("div");
        div.classList.add("producto");

        let badgeHTML = "";
        if (producto.badge === "nuevo")  badgeHTML = `<span class="producto-badge badge-nuevo">Nuevo</span>`;
        if (producto.badge === "oferta") badgeHTML = `<span class="producto-badge badge-oferta">Últimos!</span>`;

        div.innerHTML = `
            <div class="producto-imagen-wrap">
                ${badgeHTML}
                <img class="producto-imagen" src="${producto.imagen}" alt="${producto.titulo}">
            </div>
            <div class="producto-detalles">
                <h3 class="producto-titulo">${producto.titulo}</h3>
                ${producto.descripcion ? `<p class="producto-descripcion">${producto.descripcion}</p>` : ""}
                <p class="producto-precio">Gs. ${producto.precio.toLocaleString('es-PY')}</p>
                ${producto.stock > 0
                    ? `<p class="producto-stock"><i class="bi bi-check-circle"></i> ${producto.stock} disponibles</p>`
                    : `<p class="producto-stock sin-stock"><i class="bi bi-x-circle"></i> Sin stock</p>`
                }
                <button class="producto-agregar" id="${producto.id}" ${producto.stock === 0 ? 'disabled' : ''}>
                    ${producto.stock === 0 ? 'Sin stock' : 'Agregar'}
                </button>
            </div>
        `;
        contenedorProductos.append(div);
    });

    document.querySelectorAll(".producto-agregar:not([disabled])").forEach(boton => {
        boton.addEventListener("click", agregarAlCarrito);
    });
}

botonesCategorias.forEach(boton => {
    boton.addEventListener("click", (e) => {
        document.querySelector("aside").classList.remove("aside-visible");
        botonesCategorias.forEach(b => b.classList.remove("active"));
        e.currentTarget.classList.add("active");
        categoriaActual = e.currentTarget.id;
        if (categoriaActual === "todos") {
            tituloPrincipal.innerText = "Todos los productos";
        } else {
            const cat = productos.find(p => p.categoria.id === categoriaActual);
            tituloPrincipal.innerText = cat ? cat.categoria.nombre : categoriaActual;
        }
        if (buscador) buscador.value = "";
        if (ordenarSelect) ordenarSelect.value = "default";
        aplicarFiltros();
    });
});

if (buscador)      buscador.addEventListener("input", aplicarFiltros);
if (ordenarSelect) ordenarSelect.addEventListener("change", aplicarFiltros);

function agregarAlCarrito(e) {
    const idBoton = e.currentTarget.id;
    const productoAgregado = productos.find(p => p.id === idBoton);
    if (!productoAgregado) return;

    const index = productosEnCarrito.findIndex(p => p.id === idBoton);
    if (index !== -1) {
        productosEnCarrito[index].cantidad++;
    } else {
        productosEnCarrito.push({ ...productoAgregado, cantidad: 1 });
    }

    localStorage.setItem("arx-carrito", JSON.stringify(productosEnCarrito));
    actualizarNumerito();

    Toastify({
        text: "¡Producto agregado al carrito!",
        duration: 3000,
        close: true,
        gravity: "top",
        position: "right",
        style: {
            background: "linear-gradient(to right, #c9a24b, #e2b96a)",
            color: "#111",
            borderRadius: "2rem",
            textTransform: "uppercase",
            fontSize: ".75rem",
            fontWeight: "700"
        },
        offset: { x: "1.5rem", y: "1.5rem" }
    }).showToast();
}

function actualizarNumerito() {
    const total = productosEnCarrito.reduce((acc,p) => acc + p.cantidad, 0);
    if (numerito) numerito.innerText = total;
    const nf = document.getElementById("numerito-flotante");
    if (nf) nf.innerText = total;
}