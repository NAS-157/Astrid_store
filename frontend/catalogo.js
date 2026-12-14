// Carga los productos desde la API y los dibuja en el catálogo.
// Cada producto muestra el botón que le corresponde:
//   compra     -> "Agregar al carrito"
//   cotizacion -> "Personalizar por WhatsApp" (los personalizados NO se pagan por la web)
//   ambas      -> los dos botones
const GRUPO_ENCUADERNADO = ["Cuadernos", "Mini cuadernos", "Libretas", "Agendas"];
const COLORES = ["imagen_rosa", "imagen_verde", "imagen_lila", "imagen_amarilla"];
let whatsapp = "";

function formatearPrecio(producto) {
  const valor = Number(producto.precio);
  if (producto.modalidad === "cotizacion" || !(valor > 0)) return "Precio por consultar";
  return "$" + valor.toLocaleString("es-CL");
}

function enlaceWhatsapp(texto) {
  return `https://wa.me/${whatsapp}?text=${encodeURIComponent(texto)}`;
}

function crearAcciones(producto) {
  const modalidad = producto.modalidad || "compra";
  const precio = Number(producto.precio);
  const puedeComprar = modalidad !== "cotizacion" && precio > 0 && typeof Carrito !== "undefined";
  const caja = document.createElement("div");
  caja.className = "acciones_tarjeta";

  if (puedeComprar) {
    const boton = document.createElement("button");
    boton.type = "button";
    boton.className = "boton_comprar";
    boton.textContent = "Agregar al carrito";
    boton.addEventListener("click", () => {
      const agregado = Carrito.agregar({ id: producto.id, nombre: producto.nombre, precio });
      boton.textContent = agregado ? "Agregado ✓" : `Máximo ${Carrito.MAX_UNIDADES} unidades`;
      setTimeout(() => { boton.textContent = "Agregar al carrito"; }, 1400);
    });
    caja.append(boton);
  }

  if (!puedeComprar || modalidad !== "compra") {
    const personalizable = modalidad !== "compra";
    const enlace = document.createElement("a");
    enlace.className = "boton_cotizar";
    enlace.href = enlaceWhatsapp(`Hola Astrid, quiero ${personalizable ? "personalizar" : "consultar por"}: ${producto.nombre}`);
    enlace.target = "_blank";
    enlace.rel = "noopener";
    enlace.textContent = personalizable ? "Personalizar por WhatsApp" : "Consultar por WhatsApp";
    caja.append(enlace);
  }
  return caja;
}

function crearTarjeta(producto, indice) {
  const categorias = Array.isArray(producto.categorias) && producto.categorias.length ? producto.categorias : (producto.categoria ? [producto.categoria] : []);
  const tarjeta = document.createElement("article");
  tarjeta.className = "producto";
  // app.js filtra con esta lista: el producto aparece en cada una de sus categorías
  // (y en "Encuadernado" si está en alguna de las categorías de ese grupo)
  const grupos = categorias.some((c) => GRUPO_ENCUADERNADO.includes(c)) ? ["Encuadernado"] : [];
  tarjeta.dataset.categorias = JSON.stringify([...categorias, ...grupos]);

  const imagen = document.createElement("div");
  imagen.className = "imagen_producto " + COLORES[indice % COLORES.length];
  if (producto.imagen) {
    const foto = document.createElement("img");
    foto.src = producto.imagen;
    foto.alt = producto.nombre;
    foto.loading = "lazy";
    foto.style.cssText = "width:100%;height:100%;object-fit:cover";
    imagen.append(foto);
  } else {
    const flor = document.createElement("span");
    flor.className = "flor flor_imagen";
    flor.setAttribute("aria-hidden", "true");
    flor.textContent = "✿";
    const nota = document.createElement("span");
    nota.className = "nota_imagen";
    nota.textContent = "Tu foto aquí";
    imagen.append(flor, nota);
  }

  const info = document.createElement("div");
  info.className = "info_producto";
  const titulo = document.createElement("h2");
  titulo.textContent = producto.nombre;               // textContent: evita inyección de HTML
  const descripcion = document.createElement("p");
  descripcion.className = "descripcion_producto";
  descripcion.textContent = producto.descripcion || "";
  const precio = document.createElement("p");
  precio.className = "precio_producto";
  precio.textContent = formatearPrecio(producto);
  info.append(titulo, descripcion, precio);

  tarjeta.append(imagen, info, crearAcciones(producto));
  return tarjeta;
}

async function cargarCatalogo() {
  const contenedor = document.querySelector("#productos");
  if (!contenedor) return;
  const contador = document.querySelector("#contador_productos");
  const aviso = document.querySelector("#estado_vacio");

  try {
    const [respuestaProductos, respuestaInfo] = await Promise.all([
      fetch(API + "productos.php"),
      fetch(API + "info_publica.php").catch(() => null)
    ]);
    if (!respuestaProductos.ok) throw new Error("HTTP " + respuestaProductos.status);
    if (respuestaInfo && respuestaInfo.ok) whatsapp = (await respuestaInfo.json()).whatsapp || "";
    const lista = await respuestaProductos.json();
    contenedor.replaceChildren(...lista.map(crearTarjeta));
    if (contador) contador.textContent = `${lista.length} ${lista.length === 1 ? "producto" : "productos"}`;
    if (aviso && lista.length === 0) aviso.hidden = false;
  } catch (error) {
    console.error(error);
    if (contador) contador.textContent = "";
    if (aviso) {
      aviso.textContent = "No pudimos cargar el catálogo. Intenta de nuevo en un momento.";
      aviso.hidden = false;
    }
  }
  document.dispatchEvent(new Event("catalogo:listo"));
}

cargarCatalogo();
