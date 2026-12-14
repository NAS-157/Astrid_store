const recomendados = document.getElementById("productos_recomendados");
const lista = recomendados || document.getElementById("productos");

document.body.insertAdjacentHTML("beforeend", `
  <dialog class="ficha_producto" id="ficha_producto" aria-labelledby="ficha_nombre">
    <button class="cerrar_dialogo cerrar_ficha" type="button" aria-label="Cerrar ficha" autofocus>
      <svg class="icono" aria-hidden="true"><use href="assets/papeleria.svg#cerrar"></use></svg>
    </button>
    <div class="ficha_contenido">
      <div id="ficha_imagen"></div>
      <div class="ficha_datos">
        <h2 id="ficha_nombre"></h2>
        <p class="ficha_precio" id="ficha_precio"></p>
        <p id="ficha_descripcion"></p>
        <div class="acciones_compra">
          <button class="boton" id="agregar_carrito" type="button" hidden>Agregar al carrito</button>
          <a class="boton boton_suave" id="ficha_whatsapp" target="_blank" rel="noopener" hidden>Consultar por WhatsApp</a>
          <a class="enlace_compra" id="ficha_carrito" href="carrito.html" hidden>Ver carrito <span data-contador-carrito></span></a>
        </div>
        <p class="aviso_compra" id="ficha_aviso" role="status"></p>
      </div>
    </div>
  </dialog>`);

const ficha = document.getElementById("ficha_producto");
const avisoCatalogo = document.getElementById("aviso_catalogo");
const avisoFicha = document.getElementById("ficha_aviso");
const agregar = document.getElementById("agregar_carrito");
const consultar = document.getElementById("ficha_whatsapp");
const verCarrito = document.getElementById("ficha_carrito");
const categoriasEncuadernado = ["Cuadernos", "Mini cuadernos", "Libretas", "Agendas"];
const dibujos = {
  Cuadernos: "cuaderno", "Mini cuadernos": "mini", Libretas: "libreta", Agendas: "agenda",
  Lápices: "lapiz", Tazas: "taza", "Botellas y vasos": "botella", Encendedores: "encendedor"
};
const dinero = new Intl.NumberFormat("es-CL", { style: "currency", currency: "CLP" });
let whatsapp = "";
let productoAbierto;
let disparadorFicha;

function precioCompra(producto) {
  const precio = Number(producto.precio);
  return producto.modalidad !== "cotizacion" && Number.isFinite(precio) && precio > 0 ? precio : 0;
}

function enlaceWhatsApp(mensaje) {
  return whatsapp ? `https://wa.me/${whatsapp}?text=${encodeURIComponent(mensaje)}` : "";
}

function visual(producto, imagen) {
  if (producto.imagen) {
    const foto = new Image(320, 320);
    foto.src = producto.imagen;
    foto.alt = "";
    foto.loading = "lazy";
    foto.addEventListener("error", () => foto.replaceWith(icono(producto.categoria)), { once: true });
    imagen.append(foto);
  } else {
    imagen.append(icono(producto.categoria));
  }
}

function icono(categoria) {
  const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  const uso = document.createElementNS(svg.namespaceURI, "use");
  svg.classList.add("dibujo");
  svg.setAttribute("aria-hidden", "true");
  uso.setAttribute("href", `assets/papeleria.svg#${dibujos[categoria] || "cuaderno"}`);
  svg.append(uso);
  return svg;
}

function abrirFicha(producto, tarjeta) {
  productoAbierto = producto;
  const precio = precioCompra(producto);
  const imagen = tarjeta.querySelector(".imagen_producto, .imagen_recomendado").cloneNode(false);
  imagen.classList.replace("imagen_recomendado", "imagen_producto");
  visual(producto, imagen);
  document.getElementById("ficha_imagen").replaceChildren(imagen);
  document.getElementById("ficha_nombre").textContent = producto.nombre;
  document.getElementById("ficha_descripcion").textContent = producto.descripcion || "Consulta por los detalles de este producto.";
  document.getElementById("ficha_precio").textContent = precio ? dinero.format(precio) : "Precio por consultar";
  agregar.hidden = !precio;
  verCarrito.hidden = true;
  actualizarConsulta();
  avisoFicha.textContent = !precio && consultar.hidden ? "Este producto no está disponible para compra en línea." : "";
  disparadorFicha = tarjeta.querySelector(".abrir_ficha");
  ficha.showModal();
}

function actualizarConsulta() {
  const producto = productoAbierto;
  const personalizable = ["cotizacion", "ambas"].includes(producto.modalidad);
  const enlace = enlaceWhatsApp(`Hola Astrid, quiero ${personalizable ? "personalizar" : "consultar por"}: ${producto.nombre}`);
  consultar.hidden = !enlace || (!personalizable && precioCompra(producto) > 0);
  if (!consultar.hidden) {
    consultar.href = enlace;
    consultar.textContent = personalizable ? "Personalizar por WhatsApp" : "Consultar por WhatsApp";
  }
}

function activarFicha(tarjeta, producto) {
  const titulo = tarjeta.querySelector("h2, h3");
  const boton = document.createElement("button");
  boton.type = "button";
  boton.className = "abrir_ficha";
  boton.setAttribute("aria-haspopup", "dialog");
  boton.textContent = producto.nombre;
  boton.addEventListener("click", () => abrirFicha(producto, tarjeta));
  titulo.replaceChildren(boton);
}

function crearTarjeta(producto, indice) {
  const categorias = producto.categorias?.length ? producto.categorias : [producto.categoria || "Otros"];
  producto.categoria = categorias[0];
  const grupos = categorias.some((categoria) => categoriasEncuadernado.includes(categoria)) ? ["Encuadernado"] : [];
  const tarjeta = document.createElement("article");
  tarjeta.className = recomendados ? "producto_recomendado" : "producto";
  tarjeta.dataset.categorias = JSON.stringify([...categorias, ...grupos]);
  const imagen = document.createElement("div");
  imagen.className = `${recomendados ? "imagen_recomendado" : "imagen_producto"} ${["imagen_rosa", "imagen_verde", "imagen_crema"][indice % 3]}`;
  visual(producto, imagen);
  const info = document.createElement("div");
  if (!recomendados) info.className = "info_producto";
  const titulo = document.createElement(recomendados ? "h3" : "h2");
  const descripcion = document.createElement("p");
  descripcion.className = "descripcion_producto";
  descripcion.textContent = producto.descripcion;
  descripcion.hidden = Boolean(recomendados);
  const importe = document.createElement("p");
  importe.className = "precio_producto";
  const precio = precioCompra(producto);
  importe.textContent = precio ? dinero.format(precio) : "Precio por consultar";
  info.append(titulo, descripcion, importe);
  tarjeta.append(imagen, info);
  activarFicha(tarjeta, producto);
  return tarjeta;
}

ficha.querySelector(".cerrar_ficha").addEventListener("click", () => ficha.close());
ficha.addEventListener("close", () => disparadorFicha?.focus({ preventScroll: true }));
ficha.addEventListener("click", (evento) => {
  if (evento.target !== ficha) return;
  const { left, right, top, bottom } = ficha.getBoundingClientRect();
  if (evento.clientX < left || evento.clientX > right || evento.clientY < top || evento.clientY > bottom) ficha.close();
});
agregar.addEventListener("click", () => {
  const { id, nombre } = productoAbierto;
  if (Carrito.agregar({ id: Number(id), nombre, precio: precioCompra(productoAbierto) })) {
    verCarrito.hidden = false;
    avisoFicha.textContent = `Agregaste una unidad de «${nombre}» al carrito.`;
  } else {
    avisoFicha.textContent = `Ya tienes el máximo de ${Carrito.MAX_UNIDADES} unidades de este producto.`;
  }
});

async function cargarCatalogo() {
  try {
    const respuesta = await fetch(API + (recomendados ? "productos.php?destacados=1" : "productos.php"));
    if (!respuesta.ok) throw new Error(`HTTP ${respuesta.status}`);
    const visibles = await respuesta.json();
    lista.replaceChildren(...visibles.map(crearTarjeta));
    const navegacion = document.querySelector("#panel_menu .navegacion");
    if (!recomendados && navegacion) {
      navegacion.querySelectorAll("[data-categoria-extra]").forEach((control) => control.remove());
      const existentes = new Set([...navegacion.querySelectorAll("[data-filtro]")].map((control) => control.dataset.filtro));
      for (const categoria of new Set(visibles.flatMap((producto) => producto.categorias?.length ? producto.categorias : [producto.categoria]))) {
        if (existentes.has(categoria)) continue;
        const control = document.createElement("button");
        control.type = "button";
        control.className = "elemento_menu";
        control.dataset.filtro = categoria;
        control.dataset.categoriaExtra = "";
        control.textContent = categoria;
        navegacion.querySelector('[data-filtro="Todos"]').before(control);
      }
    }
    avisoCatalogo.textContent = recomendados && !visibles.length ? "No hay productos recomendados por ahora." : "";
    avisoCatalogo.hidden = !avisoCatalogo.textContent;
  } catch {
    avisoCatalogo.textContent = "No pudimos cargar los productos. Mostramos una vista de referencia. Recarga la página para volver a intentarlo.";
    avisoCatalogo.hidden = false;
  }
  if (!recomendados) document.dispatchEvent(new Event("catalogo:listo"));
}

obtenerInfoPublica().then((datos) => {
  whatsapp = String(datos.whatsapp || "").replace(/\D/g, "");
  const enlace = enlaceWhatsApp("Hola Astrid, quiero personalizar un pedido.");
  document.querySelectorAll("[data-whatsapp]").forEach((contacto) => {
    if (!enlace) return;
    contacto.href = enlace;
    contacto.hidden = false;
  });
  const instagram = document.querySelector("[data-instagram]");
  if (instagram && /^https:\/\/(?:www\.)?instagram\.com\//i.test(datos.instagram_url)) {
    instagram.href = datos.instagram_url;
    instagram.hidden = false;
  }
  if (ficha.open) {
    actualizarConsulta();
    if (!precioCompra(productoAbierto) && !consultar.hidden) avisoFicha.textContent = "";
  }
}).catch(() => {});

cargarCatalogo();
