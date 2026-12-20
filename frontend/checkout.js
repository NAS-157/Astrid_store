// Página del carrito: lista de productos, formulario de pedido y confirmación.
const $ = (selector) => document.querySelector(selector);
const dinero = (n) => "$" + Number(n).toLocaleString("es-CL");
let info = { whatsapp: "", envios: [], pagos: [] };

function mostrarAvisos(textos) {
  const caja = $("#avisos_carrito");
  caja.replaceChildren(...textos.map((t) => Object.assign(document.createElement("p"), { textContent: t })));
  caja.hidden = textos.length === 0;
}

/* ---------- lista del carrito ---------- */

function crearFila(item) {
  const fila = document.createElement("li");
  fila.className = "fila_carrito";

  const datos = document.createElement("div");
  const nombre = document.createElement("strong");
  nombre.textContent = item.nombre;
  const unitario = document.createElement("small");
  unitario.textContent = `${dinero(item.precio)} c/u`;
  datos.append(nombre, unitario);

  const subtotal = document.createElement("b");
  subtotal.className = "subtotal_fila";
  subtotal.textContent = dinero(item.precio * item.cantidad);

  const control = document.createElement("div");
  control.className = "cantidad_control";
  const menos = Object.assign(document.createElement("button"), { type: "button", textContent: "−" });
  menos.dataset.accion = "menos"; menos.dataset.id = item.id;
  menos.setAttribute("aria-label", `Quitar una unidad de ${item.nombre}`);
  const cantidad = Object.assign(document.createElement("span"), { textContent: item.cantidad });
  const mas = Object.assign(document.createElement("button"), { type: "button", textContent: "+" });
  mas.dataset.accion = "mas"; mas.dataset.id = item.id;
  mas.setAttribute("aria-label", `Agregar una unidad de ${item.nombre}`);
  control.append(menos, cantidad, mas);

  const quitar = Object.assign(document.createElement("button"), { type: "button", textContent: "Quitar" });
  quitar.className = "quitar_fila";
  quitar.dataset.accion = "quitar"; quitar.dataset.id = item.id;

  fila.append(datos, subtotal, control, quitar);
  return fila;
}

function render() {
  const items = Carrito.items();
  $("#carrito_vacio").hidden = items.length > 0;
  $("#zona_carrito").hidden = items.length === 0;
  $("#lista_carrito").replaceChildren(...items.map(crearFila));
  $("#total_carrito").textContent = dinero(Carrito.total());
}

$("#lista_carrito").addEventListener("click", (evento) => {
  const boton = evento.target.closest("button[data-accion]");
  if (!boton) return;
  const id = Number(boton.dataset.id);
  if (boton.dataset.accion === "mas") Carrito.cambiarCantidad(id, 1);
  if (boton.dataset.accion === "menos") Carrito.cambiarCantidad(id, -1);
  if (boton.dataset.accion === "quitar") Carrito.quitar(id);
  render();
});

// Compara el carrito con el catálogo actual: quita lo que ya no se puede comprar y corrige precios.
async function sincronizar() {
  const items = Carrito.items();
  if (!items.length) return [];
  const respuesta = await fetch(API + "productos.php");
  if (!respuesta.ok) throw new Error("catálogo no disponible");
  const vigentes = new Map((await respuesta.json()).map((p) => [Number(p.id), p]));
  const avisos = [];
  for (const item of items) {
    const p = vigentes.get(item.id);
    if (!p || p.modalidad === "cotizacion" || !(Number(p.precio) > 0)) {
      Carrito.quitar(item.id);
      avisos.push(`Quitamos «${item.nombre}» porque ya no está disponible para compra en línea.`);
    } else if (Number(p.precio) !== item.precio || p.nombre !== item.nombre) {
      if (Number(p.precio) !== item.precio) avisos.push(`El precio de «${p.nombre}» cambió a ${dinero(p.precio)}.`);
      Carrito.actualizar(item.id, { nombre: p.nombre, precio: Number(p.precio) });
    }
  }
  return avisos;
}

/* ---------- formulario ---------- */

const formulario = $("#formulario_checkout");
const selectorEnvio = $("#metodo_envio");
const selectorPago = $("#metodo_pago");

function llenarOpciones() {
  selectorEnvio.replaceChildren(...info.envios.map((e) => new Option(e.nombre, e.id)));
  selectorPago.replaceChildren(...info.pagos.map((p) => new Option(p.nombre, p.id)));
  const sinPago = info.pagos.length === 0;
  $("#boton_confirmar").disabled = sinPago;
  $("#aviso_sin_pago").hidden = !sinPago;
  actualizarDireccion();
}

/* Región y comuna: la lista oficial viene del servidor (api/comunas.php). */
let regionesComunas = [];

async function cargarComunas() {
  const selectorRegion = $("#region");
  try {
    const respuesta = await fetch(API + "comunas.php");
    if (!respuesta.ok) throw new Error("lista de comunas no disponible");
    regionesComunas = await respuesta.json();
    selectorRegion.replaceChildren(
      new Option("Elige tu región", ""),
      ...regionesComunas.map((r) => new Option(r.region, r.region))
    );
  } catch (error) {
    console.error(error);
    selectorRegion.replaceChildren(new Option("No se pudo cargar la lista. Recarga la página.", ""));
  }
}

$("#region").addEventListener("change", () => {
  const selectorComuna = $("#comuna");
  const region = regionesComunas.find((r) => r.region === $("#region").value);
  selectorComuna.replaceChildren(
    new Option(region ? "Elige tu comuna" : "Primero elige tu región", ""),
    ...(region ? region.comunas : []).map((c) => new Option(c, c))
  );
  selectorComuna.disabled = !region;
});

function actualizarDireccion() {
  const envio = info.envios.find((e) => e.id === Number(selectorEnvio.value));
  const pide = Boolean(envio && envio.requiere_direccion);
  $("#campos_direccion").hidden = !pide;
  $("#direccion").required = pide;
  $("#region").required = pide;
  $("#comuna").required = pide;
  $("#rut_despacho").required = pide;
  $("#rut_despacho").disabled = !pide;
  if (pide) selectorEnvio.setAttribute("aria-describedby", "aviso_despacho");
  else selectorEnvio.removeAttribute("aria-describedby");
}
selectorEnvio.addEventListener("change", actualizarDireccion);

function mostrarError(texto) {
  const caja = $("#error_checkout");
  caja.textContent = texto;
  caja.hidden = !texto;
  if (texto) caja.scrollIntoView({ behavior: "smooth", block: "center" });
}

formulario.addEventListener("submit", async (evento) => {
  evento.preventDefault();
  mostrarError("");
  const boton = $("#boton_confirmar");
  boton.disabled = true;
  boton.textContent = "Enviando...";

  const campos = formulario.elements;
  // Solo se envían ids y cantidades: el servidor calcula los precios y el total.
  const cuerpo = {
    items: Carrito.items().map((i) => ({ id: i.id, cantidad: i.cantidad })),
    nombre: campos.nombre.value,
    email: campos.email.value,
    telefono: campos.telefono.value,
    metodo_envio_id: Number(campos.metodo_envio.value),
    direccion: campos.direccion.value,
    comuna: campos.comuna.value,
    rut_despacho: campos.rut_despacho.disabled ? undefined : campos.rut_despacho.value,
    metodo_pago_id: Number(campos.metodo_pago.value),
    sitio_web: campos.sitio_web.value
  };

  try {
    const respuesta = await fetch(API + "pedido_crear.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(cuerpo)
    });
    const datos = await respuesta.json().catch(() => ({}));
    if (!respuesta.ok || !datos.codigo) throw new Error(datos.error || "No se pudo crear el pedido. Intenta de nuevo.");
    Carrito.vaciar();
    if (datos.es_pasarela) {
      // Pago con tarjeta: el pedido ya quedó registrado; ahora se abre Webpay (Transbank).
      boton.textContent = "Abriendo Webpay...";
      try {
        await irAWebpay(datos.codigo);
        return; // el navegador se va a Transbank
      } catch {
        location.assign(`pago_resultado.html?${new URLSearchParams({ codigo: datos.codigo })}`);
        return;
      }
    }
    mostrarExito(datos, Boolean(cuerpo.rut_despacho));
  } catch (error) {
    mostrarError(error.message);
    boton.disabled = false;
    boton.textContent = "Confirmar pedido";
  }
});

function mostrarExito(datos, envioPorPagar) {
  $("#vista_carrito").hidden = true;
  $("#vista_exito").hidden = false;
  $("#exito_codigo").textContent = datos.codigo;
  $("#exito_total").textContent = dinero(datos.total);
  $("#exito_envio_por_pagar").hidden = !envioPorPagar;
  // Transferencia: la dueña envía los datos bancarios por WhatsApp y confirma cuando llega el pago.
  $("#exito_aviso").textContent = "Astrid te enviará por WhatsApp los datos para hacer la transferencia y, cuando llegue tu pago, confirmará tu pedido.";
  const enlace = $("#exito_whatsapp");
  const mensaje = `Hola Astrid, hice el pedido ${datos.codigo} por ${dinero(datos.total)}. ¿Me envías los datos para hacer la transferencia?`;
  enlace.href = `https://wa.me/${datos.whatsapp}?text=${encodeURIComponent(mensaje)}`;
  enlace.hidden = !datos.whatsapp;
  document.title = "Pedido recibido — Store Astrid";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

/* ---------- arranque ---------- */

(async function iniciar() {
  render();
  try {
    info = await obtenerInfoPublica();
    llenarOpciones();
    cargarComunas();
    if (info.whatsapp) {
      const enlace = $("#enlace_whatsapp_general");
      enlace.href = `https://wa.me/${info.whatsapp}?text=${encodeURIComponent("Hola Astrid, quiero personalizar un pedido.")}`;
      enlace.hidden = false;
    }
    mostrarAvisos(await sincronizar());
    render();
  } catch (error) {
    console.error(error);
    mostrarAvisos(["No pudimos conectar con la tienda. Revisa tu conexión e intenta de nuevo."]);
  }
})();
