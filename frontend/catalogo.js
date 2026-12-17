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
        <p class="ficha_categorias" id="ficha_categorias" hidden></p>
        <p class="ficha_precio" id="ficha_precio"></p>
        <p id="ficha_descripcion"></p>
        <div class="fotos_ficha" id="ficha_galeria" role="group" aria-label="Fotos del producto" hidden>
          <button class="boton boton_suave" id="ficha_anterior" type="button" aria-label="Foto anterior">Anterior</button>
          <span class="texto_auxiliar" id="ficha_numero_foto" aria-live="polite" aria-atomic="true"></span>
          <button class="boton boton_suave" id="ficha_siguiente" type="button" aria-label="Foto siguiente">Siguiente</button>
        </div>
        <p class="introduccion_compra" id="ficha_personalizacion" hidden>Cuéntale a Astrid si quieres agregar un nombre, una frase o un diseño, y cuántas unidades necesitas. Si tienes una imagen de referencia, adjúntala en el chat. Las opciones y el precio se confirman con Astrid.</p>
        <div class="acciones_compra">
          <button class="boton" id="agregar_carrito" type="button" hidden>Agregar al carrito</button>
          <a class="boton boton_suave" id="ficha_whatsapp" target="_blank" rel="noopener" hidden>Consultar por WhatsApp</a>
          <a class="enlace_compra" id="ficha_instagram" target="_blank" rel="noopener" hidden>Escribir por Instagram</a>
          <a class="enlace_compra" id="ficha_carrito" href="carrito.html" hidden>Ver carrito <span data-contador-carrito></span></a>
        </div>
        <p class="aviso_compra" id="ficha_aviso" role="status"></p>
      </div>
    </div>
  </dialog>`);

const ficha = document.getElementById("ficha_producto");
const fichaImagen = document.getElementById("ficha_imagen");
const fichaCategorias = document.getElementById("ficha_categorias");
const galeria = document.getElementById("ficha_galeria");
const numeroFoto = document.getElementById("ficha_numero_foto");
const avisoCatalogo = document.getElementById("aviso_catalogo");
const avisoFicha = document.getElementById("ficha_aviso");
const agregar = document.getElementById("agregar_carrito");
const consultar = document.getElementById("ficha_whatsapp");
const consultarInstagram = document.getElementById("ficha_instagram");
const indicaciones = document.getElementById("ficha_personalizacion");
const verCarrito = document.getElementById("ficha_carrito");
const dibujos = {
  Cuadernos: "cuaderno", "Mini cuadernos": "mini", Libretas: "libreta", Agendas: "agenda",
  Lápices: "lapiz", Tazas: "taza", "Botellas y vasos": "botella", Encendedores: "encendedor"
};
const dinero = new Intl.NumberFormat("es-CL", { style: "currency", currency: "CLP" });
let whatsapp = "";
let instagramUrl = "";
let productoAbierto;
let disparadorFicha;
let fotosFicha = [];
let indiceFoto = 0;

function precioCompra(producto) {
  const precio = Number(producto.precio);
  return producto.modalidad !== "cotizacion" && Number.isFinite(precio) && precio > 0 ? precio : 0;
}

function enlaceWhatsApp(mensaje) {
  return whatsapp ? `https://wa.me/${whatsapp}?text=${encodeURIComponent(mensaje)}` : "";
}

function mensajePersonalizado(nombre = "") {
  return `Hola Astrid, quiero cotizar un pedido personalizado.

Producto: ${nombre}
Nombre, frase o diseño:
Cantidad:
Fecha en que lo necesito (si aplica):

Si tengo una imagen de referencia, te la adjunto en el chat.`;
}

function visual(producto, imagen, url = producto.imagen, alt = "") {
  if (url) {
    const foto = new Image(320, 320);
    foto.alt = alt;
    foto.loading = "lazy";
    foto.addEventListener("error", () => foto.replaceWith(icono(producto.categoria)), { once: true });
    foto.src = url;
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

function mostrarFotoFicha() {
  const imagen = fichaImagen.firstElementChild;
  imagen.replaceChildren();
  visual(productoAbierto, imagen, fotosFicha[indiceFoto] || null, `${productoAbierto.nombre}, foto ${indiceFoto + 1}`);
  numeroFoto.textContent = `${indiceFoto + 1} de ${fotosFicha.length}`;
}

galeria.addEventListener("click", (evento) => {
  const control = evento.target.closest("button");
  if (!control || fotosFicha.length < 2) return;
  const avance = control.id === "ficha_siguiente" ? 1 : -1;
  indiceFoto = (indiceFoto + avance + fotosFicha.length) % fotosFicha.length;
  mostrarFotoFicha();
});

function abrirFicha(producto, tarjeta) {
  productoAbierto = producto;
  const precio = precioCompra(producto);
  const imagen = tarjeta.querySelector(".imagen_producto, .imagen_recomendado").cloneNode(false);
  imagen.classList.replace("imagen_recomendado", "imagen_producto");
  fichaImagen.replaceChildren(imagen);
  fotosFicha = producto.imagenes?.length ? producto.imagenes : [producto.imagen].filter(Boolean);
  indiceFoto = 0;
  galeria.hidden = fotosFicha.length < 2;
  mostrarFotoFicha();
  document.getElementById("ficha_nombre").textContent = producto.nombre;
  fichaCategorias.textContent = (producto.categorias || []).join(" · ");
  fichaCategorias.hidden = !fichaCategorias.textContent;
  document.getElementById("ficha_descripcion").textContent = producto.descripcion || "Consulta por los detalles de este producto.";
  document.getElementById("ficha_precio").textContent = precio ? dinero.format(precio) : "Precio por consultar";
  agregar.hidden = !precio;
  verCarrito.hidden = true;
  avisoFicha.textContent = "";
  actualizarConsulta();
  disparadorFicha = tarjeta.querySelector(".abrir_ficha");
  ficha.showModal();
}

function actualizarConsulta() {
  const producto = productoAbierto;
  const personalizable = ["cotizacion", "ambas"].includes(producto.modalidad);
  const precio = precioCompra(producto);
  const mensaje = personalizable ? mensajePersonalizado(producto.nombre) : `Hola Astrid, quiero consultar por: ${producto.nombre}`;
  const enlace = enlaceWhatsApp(mensaje);
  indicaciones.hidden = !personalizable;
  consultar.hidden = !enlace || (!personalizable && precio > 0);
  if (!consultar.hidden) {
    consultar.href = enlace;
    consultar.textContent = personalizable ? "Personalizar por WhatsApp" : "Consultar por WhatsApp";
  }
  consultarInstagram.hidden = !personalizable || !instagramUrl;
  if (!consultarInstagram.hidden) consultarInstagram.href = instagramUrl;
  if (!precio) {
    avisoFicha.textContent = consultar.hidden && consultarInstagram.hidden
      ? "Este producto no está disponible para compra en línea."
      : "";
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
  const categorias = producto.categorias || [producto.categoria].filter(Boolean);
  const grupos = categorias.some((categoria) => categoriasEncuadernado.includes(categoria)) ? [grupoEncuadernado] : [];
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
  const enlace = enlaceWhatsApp(mensajePersonalizado());
  document.querySelectorAll("[data-whatsapp]").forEach((contacto) => {
    if (!enlace) return;
    contacto.href = enlace;
    contacto.hidden = false;
  });
  if (/^https:\/\/(?:www\.)?instagram\.com\//i.test(datos.instagram_url)) {
    instagramUrl = datos.instagram_url;
    document.querySelectorAll("[data-instagram]").forEach((contacto) => {
      contacto.href = instagramUrl;
      contacto.hidden = false;
    });
  }
  const contacto = document.querySelector("[data-whatsapp-contacto]");
  if (contacto) {
    const enlaceContacto = enlaceWhatsApp("Hola Astrid, tengo una consulta sobre Store Astrid.");
    if (enlaceContacto) {
      contacto.href = enlaceContacto;
      contacto.hidden = false;
    }
    if (enlaceContacto || instagramUrl) {
      document.getElementById("estado_contacto").textContent = "Escríbele a Astrid para resolver dudas sobre productos, pedidos o entregas.";
    }

    const entrega = document.getElementById("lista_entrega");
    const estado = document.getElementById("estado_entrega");
    if (datos.envios.length) {
      entrega.replaceChildren(...datos.envios.map(({ nombre, requiere_direccion }) => {
        const opcion = document.createElement("li");
        opcion.textContent = requiere_direccion ? `${nombre} (envío por pagar al recibir)` : nombre;
        return opcion;
      }));
      entrega.hidden = false;
      estado.textContent = "Elige cómo recibir tu pedido al finalizar la compra.";
    } else {
      estado.textContent = "Por ahora no hay opciones de entrega disponibles en el carrito.";
    }
  }
  if (ficha.open) actualizarConsulta();
}).catch(() => {});

cargarCatalogo();
