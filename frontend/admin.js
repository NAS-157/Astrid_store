// Panel de administración de Store Astrid. Los datos viven en MySQL: este archivo
// solo habla con la API (api/*.php). Todas las acciones se validan también en el servidor.

const $ = (selector) => document.querySelector(selector);
const esc = (texto) => String(texto ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const COLORES = ["imagen_rosa", "imagen_verde", "imagen_lila", "imagen_amarilla"];
const ETIQUETAS = { compra: "Compra directa", cotizacion: "Personalizado", ambas: "Ambas" };
const ESTADOS = {
  pendiente_pago: "Pendiente de pago", pagado: "Pagado", en_produccion: "En producción",
  enviado: "Enviado", entregado: "Entregado", anulado: "Anulado"
};
const ACCION_ESTADO = {
  en_produccion: "Pasar a producción", enviado: "Marcar como enviado",
  entregado: "Marcar como entregado", anulado: "Anular pedido"
};
const dinero = (n) => "$" + Number(n).toLocaleString("es-CL");
const fecha = (texto) => new Date(String(texto).replace(" ", "T")).toLocaleString("es-CL", { dateStyle: "short", timeStyle: "short" });

let csrf = "";
let productos = [];
let categorias = [];
let filtroActual = "todos";
let productoEditando = null;
let accionPendiente = null;
let estadoPedidos = "";
let paginaPedidos = 1;
let pedidosVistos = { pedidos: [], total: 0, por_pagina: 10, conteos: {} };
let busquedaTimer = null;

const listaProductos = $("#lista_productos");
const buscarProducto = $("#buscar_producto");
const dialogoProducto = $("#dialogo_producto");
const formularioProducto = $("#formulario_producto");
const listaCategorias = $("#lista_categorias_admin");
const cajaCategoriasProducto = $("#categorias_producto");
const formularioCategoria = $("#formulario_categoria");
const dialogoConfirmacion = $("#dialogo_confirmacion");
const dialogoLogin = $("#dialogo_login");

/* ---------- comunicación con la API ---------- */

async function api(url, datos) {
  const opciones = datos === undefined ? {} : {
    method: "POST",
    headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
    body: JSON.stringify(datos)
  };
  const respuesta = await fetch(url, opciones);
  let cuerpo = {};
  try { cuerpo = await respuesta.json(); } catch { /* respuesta sin JSON */ }
  if (respuesta.status === 401) { mostrarLogin(); throw new Error("Debes iniciar sesión."); }
  if (!respuesta.ok) throw new Error(cuerpo.error || "Ocurrió un error inesperado.");
  return cuerpo;
}

function aviso(texto, esError = false) {
  const caja = $("#mensaje_admin");
  caja.textContent = texto;
  caja.hidden = !texto;
  caja.style.color = esError ? "#9c4a5e" : "";
  if (texto) setTimeout(() => { if (caja.textContent === texto) caja.hidden = true; }, 5000);
}

async function intentar(accion) {
  try { await accion(); } catch (error) { if (error.message !== "Debes iniciar sesión.") aviso(error.message, true); }
}

/* ---------- sesión ---------- */

const enlacesAdmin = [...document.querySelectorAll(".navegacion_admin a")];

function mostrarSeccionAdmin() {
  const actual = enlacesAdmin.find((enlace) => enlace.hash === location.hash) || enlacesAdmin[0];
  for (const enlace of enlacesAdmin) {
    const visible = enlace === actual;
    document.getElementById(enlace.hash.slice(1)).hidden = !visible;
    enlace.classList.toggle("activo", visible);
    if (visible) enlace.setAttribute("aria-current", "page");
    else enlace.removeAttribute("aria-current");
  }
  $("#abrir_formulario").hidden = !["#resumen", "#productos_admin"].includes(actual.hash);
  document.title = `${actual.textContent} — Administración · Store Astrid`;
  return document.getElementById(actual.hash.slice(1));
}

mostrarSeccionAdmin();
window.addEventListener("hashchange", () => mostrarSeccionAdmin().focus());

function mostrarLogin() {
  document.body.classList.add("sin_sesion"); // oculta el panel mientras no haya sesión
  if (!dialogoLogin.open) dialogoLogin.showModal();
}
dialogoLogin.addEventListener("cancel", (e) => e.preventDefault()); // no se cierra con Escape

$("#formulario_login_admin").addEventListener("submit", async (evento) => {
  evento.preventDefault();
  const error = $("#error_login_admin");
  error.hidden = true;
  try {
    const respuesta = await fetch(API + "login.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ email: $("#email_admin").value, password: $("#clave_admin").value })
    });
    const cuerpo = await respuesta.json();
    if (!respuesta.ok) throw new Error(cuerpo.error || "No se pudo iniciar sesión.");
    $("#clave_admin").value = "";
    document.body.classList.remove("sin_sesion");
    dialogoLogin.close();
    await entrar(cuerpo);
  } catch (e) {
    error.textContent = e.message;
    error.hidden = false;
  }
});

$("#cerrar_sesion_admin").addEventListener("click", async () => {
  try { await api(API + "logout.php", {}); } catch { /* si ya expiró, da igual */ }
  location.reload();
});

async function entrar(sesion) {
  csrf = sesion.csrf;
  $("#saludo_admin").textContent = "Hola, " + sesion.nombre;
  $("#nombre_usuario_admin").textContent = sesion.nombre;
  await intentar(cargarTodo);
}

async function cargarTodo() {
  [categorias, productos] = await Promise.all([api(API + "admin_categorias.php"), api(API + "admin_productos.php")]);
  actualizarCategorias();
  actualizarResumen();
  renderizarProductos();
  await Promise.all([cargarPedidos(), cargarSitio()]);
}

/* ---------- categorías ---------- */

function actualizarCategorias() {
  listaCategorias.innerHTML = categorias.map((c) => `
    <div class="fila_categoria${c.activa ? "" : " inactiva"}">
      <span>${esc(c.nombre)}${c.activa ? "" : " (oculta)"}<b>${c.cantidad}</b></span>
      <div class="acciones_cat">
        <button type="button" data-editar-categoria="${c.id}" aria-label="Editar ${esc(c.nombre)}">✎</button>
        <button type="button" data-eliminar-categoria="${c.id}" aria-label="Eliminar ${esc(c.nombre)}">×</button>
      </div>
    </div>`).join("");
}

let categoriaEditando = null;
listaCategorias.addEventListener("click", (evento) => {
  const editar = evento.target.closest("[data-editar-categoria]");
  if (editar) {
    categoriaEditando = categorias.find((c) => c.id === Number(editar.dataset.editarCategoria));
    if (!categoriaEditando) return;
    $("#nombre_categoria_editar").value = categoriaEditando.nombre;
    $("#activa_categoria_editar").checked = categoriaEditando.activa;
    $("#dialogo_categoria").showModal();
    return;
  }
  const boton = evento.target.closest("[data-eliminar-categoria]");
  if (!boton) return;
  const categoria = categorias.find((c) => c.id === Number(boton.dataset.eliminarCategoria));
  if (!categoria) return;
  if (categoria.cantidad > 0) {
    aviso(`La categoría "${categoria.nombre}" tiene productos. Cámbiales la categoría antes de eliminarla.`, true);
    return;
  }
  pedirConfirmacion(`¿Quieres eliminar la categoría "${categoria.nombre}"?`, async () => {
    await api(API + "admin_categorias.php", { action: "eliminar", id: categoria.id });
    aviso("Categoría eliminada.");
    await cargarTodo();
  });
});

$("#cancelar_categoria").addEventListener("click", () => $("#dialogo_categoria").close());
$("#formulario_editar_categoria").addEventListener("submit", (evento) => {
  evento.preventDefault();
  if (!categoriaEditando) return;
  intentar(async () => {
    await api(API + "admin_categorias.php", {
      action: "editar", id: categoriaEditando.id,
      nombre: $("#nombre_categoria_editar").value.trim(),
      activa: $("#activa_categoria_editar").checked
    });
    $("#dialogo_categoria").close();
    aviso("Categoría actualizada.");
    await cargarTodo();
  });
});

formularioCategoria.addEventListener("submit", (evento) => {
  evento.preventDefault();
  const nombre = $("#nombre_categoria").value.trim();
  if (!nombre) return;
  intentar(async () => {
    await api(API + "admin_categorias.php", { action: "crear", nombre });
    formularioCategoria.reset();
    aviso("Categoría agregada.");
    await cargarTodo();
  });
});

/* ---------- confirmaciones ---------- */

function pedirConfirmacion(mensaje, accion) {
  accionPendiente = accion;
  $("#mensaje_confirmacion").textContent = mensaje;
  dialogoConfirmacion.showModal();
}

$("#confirmar_eliminacion").addEventListener("click", (evento) => {
  evento.preventDefault();
  const accion = accionPendiente;
  accionPendiente = null;
  dialogoConfirmacion.close();
  if (accion) intentar(accion);
});

/* ---------- productos ---------- */

function actualizarResumen() {
  $("#total_publicados").textContent = productos.filter((p) => p.activo).length;
  $("#total_borradores").textContent = productos.filter((p) => !p.activo).length;
  $("#total_por_pagar").textContent = pedidosVistos.conteos.pendiente_pago ?? 0;
  $("#total_recomendados").textContent = productos.filter((p) => p.destacado && p.activo).length;
}

function renderizarProductos() {
  const busqueda = buscarProducto.value.trim().toLowerCase();
  const visibles = productos.filter((p) => {
    const coincideFiltro = filtroActual === "todos" || (filtroActual === "publicado" ? p.activo : !p.activo);
    const nombresCategorias = (p.categorias || []).map((c) => c.nombre).join(" ").toLowerCase();
    const coincideBusqueda = p.nombre.toLowerCase().includes(busqueda) || nombresCategorias.includes(busqueda);
    return coincideFiltro && coincideBusqueda;
  });

  listaProductos.innerHTML = visibles.length ? visibles.map((p) => `
    <article class="fila_producto">
      <span class="miniatura_producto ${p.imagen ? "" : COLORES[p.id % COLORES.length]}" aria-hidden="true">${p.imagen ? `<img src="${esc(p.imagen)}" alt="">` : "✿"}</span>
      <span class="datos_producto">
        <strong>${esc(p.nombre)}</strong>
        <small>${esc((p.categorias || []).map((c) => c.nombre).join(", ") || "Sin categoría")} · ${dinero(p.precio)} · ${ETIQUETAS[p.modalidad] || ""}${p.destacado ? " · Recomendado" : ""}</small>
      </span>
      <span class="estado_producto ${p.activo ? "publicado" : "borrador"}">${p.activo ? "Publicado" : "Borrador"}</span>
      <span class="acciones_producto">
        <button class="accion_producto" type="button" data-editar="${p.id}">Editar</button>
        <button class="accion_producto" type="button" data-cambiar="${p.id}">${p.activo ? "Archivar" : "Publicar"}</button>
        <button class="accion_producto" type="button" data-eliminar="${p.id}">Eliminar</button>
      </span>
    </article>`).join("") : '<p class="vacio_admin">No hay productos que coincidan con la búsqueda.</p>';
}

listaProductos.addEventListener("click", (evento) => {
  const boton = evento.target.closest("button");
  if (!boton) return;
  const id = Number(boton.dataset.editar || boton.dataset.cambiar || boton.dataset.eliminar);
  const producto = productos.find((p) => p.id === id);
  if (!producto) return;

  if (boton.dataset.editar) abrirEdicion(producto);
  if (boton.dataset.cambiar) {
    intentar(async () => {
      await api(API + "admin_productos.php", { action: "estado", id, activo: !producto.activo });
      aviso(producto.activo ? "Producto archivado (ya no se ve en la tienda)." : "Producto publicado.");
      await cargarTodo();
    });
  }
  if (boton.dataset.eliminar) {
    pedirConfirmacion(`¿Quieres eliminar "${producto.nombre}"? Dejará de verse en la tienda y en este panel.`, async () => {
      await api(API + "admin_productos.php", { action: "eliminar", id });
      aviso("Producto eliminado.");
      await cargarTodo();
    });
  }
});

function abrirEdicion(producto) {
  productoEditando = producto;
  $("#rotulo_formulario_producto").textContent = "Editar registro";
  $("#titulo_formulario_producto").textContent = "Editar producto";
  $("#guardar_producto").textContent = "Guardar cambios";
  $("#nombre_producto").value = producto.nombre;
  dibujarCategoriasProducto((producto.categorias || []).map((c) => c.id));
  $("#precio_producto_admin").value = producto.precio;
  $("#modalidad_producto").value = producto.modalidad || "compra";
  $("#descripcion_producto").value = producto.descripcion || "";
  formularioProducto.elements.destacado.checked = producto.destacado;
  mostrarBloqueImagenes();
  if (!dialogoProducto.open) dialogoProducto.showModal();
}

function dibujarCategoriasProducto(marcadas) {
  const activas = categorias.filter((c) => c.activa || marcadas.includes(c.id));
  cajaCategoriasProducto.innerHTML = activas.map((c) => `
    <label><input type="checkbox" name="categorias" value="${c.id}"${marcadas.includes(c.id) ? " checked" : ""}> ${esc(c.nombre)}</label>`).join("");
}

/* ---------- fotos del producto ---------- */

async function cargarImagenes() {
  if (!productoEditando) return [];
  return api(API + "admin_imagenes.php?producto_id=" + productoEditando.id);
}

async function mostrarBloqueImagenes() {
  const galeria = $("#galeria_admin");
  const hay = Boolean(productoEditando);
  $("#etiqueta_subir").hidden = !hay;
  $("#ayuda_imagenes").hidden = hay;
  galeria.replaceChildren();
  if (!hay) return;
  let imagenes = [];
  try { imagenes = await cargarImagenes(); } catch (e) { aviso(e.message, true); return; }
  for (const img of imagenes) {
    const caja = document.createElement("div");
    caja.className = "foto_admin" + (img.es_principal ? " principal" : "");
    const foto = document.createElement("img");
    foto.src = img.url;
    foto.alt = "Foto del producto";
    caja.append(foto);
    if (img.es_principal) {
      const marca = document.createElement("span");
      marca.className = "etiqueta_principal";
      marca.textContent = "Principal";
      caja.append(marca);
    } else {
      const principal = Object.assign(document.createElement("button"), { type: "button", textContent: "Hacer principal" });
      principal.addEventListener("click", () => intentar(async () => {
        await api(API + "admin_imagenes.php", { action: "principal", id: img.id });
        await mostrarBloqueImagenes();
        await cargarTodo();
      }));
      caja.append(principal);
    }
    const quitar = Object.assign(document.createElement("button"), { type: "button", textContent: "Quitar" });
    quitar.addEventListener("click", () => intentar(async () => {
      await api(API + "admin_imagenes.php", { action: "eliminar", id: img.id });
      await mostrarBloqueImagenes();
      await cargarTodo();
    }));
    caja.append(quitar);
    galeria.append(caja);
  }
}

$("#subir_imagen").addEventListener("change", (evento) => {
  const archivo = evento.target.files[0];
  evento.target.value = "";
  if (!archivo || !productoEditando) return;
  if (archivo.size > 2 * 1024 * 1024) { aviso("La imagen pesa demasiado (máximo 2 MB).", true); return; }
  intentar(async () => {
    const datos = new FormData();
    datos.append("producto_id", productoEditando.id);
    datos.append("imagen", archivo);
    const respuesta = await fetch(API + "admin_imagenes.php", { method: "POST", headers: { "X-CSRF-Token": csrf }, body: datos });
    const cuerpo = await respuesta.json().catch(() => ({}));
    if (respuesta.status === 401) { mostrarLogin(); throw new Error("Debes iniciar sesión."); }
    if (!respuesta.ok) throw new Error(cuerpo.error || "No se pudo subir la imagen.");
    aviso("Foto subida.");
    await mostrarBloqueImagenes();
    await cargarTodo();
  });
});

function prepararProductoNuevo() {
  productoEditando = null;
  formularioProducto.reset();
  $("#rotulo_formulario_producto").textContent = "Nuevo registro";
  $("#titulo_formulario_producto").textContent = "Agregar producto";
  $("#guardar_producto").textContent = "Guardar borrador";
  dibujarCategoriasProducto([]);
  mostrarBloqueImagenes();
}

function cerrarFormularioProducto() {
  prepararProductoNuevo();
  dialogoProducto.close();
}

formularioProducto.addEventListener("submit", (evento) => {
  evento.preventDefault();
  const datos = new FormData(formularioProducto);
  const cuerpo = {
    action: productoEditando ? "editar" : "crear",
    id: productoEditando ? productoEditando.id : undefined,
    nombre: datos.get("nombre"),
    categorias: datos.getAll("categorias").map(Number),
    precio: Number(datos.get("precio")),
    modalidad: datos.get("modalidad"),
    descripcion: datos.get("descripcion"),
    destacado: datos.get("destacado") === "on"
  };
  intentar(async () => {
    const eraNuevo = !productoEditando;
    const resp = await api(API + "admin_productos.php", cuerpo);
    await cargarTodo();
    if (eraNuevo) {
      // Se queda abierto en modo edición para que suba las fotos (hacen falta para publicar).
      const nuevo = productos.find((p) => p.id === resp.id);
      if (nuevo) abrirEdicion(nuevo);
      aviso("Producto guardado como borrador. Sube al menos una foto y luego publícalo.");
    } else {
      aviso("Cambios guardados.");
      cerrarFormularioProducto();
    }
  });
});

document.querySelectorAll("[data-filtro-admin]").forEach((boton) => {
  boton.addEventListener("click", () => {
    filtroActual = boton.dataset.filtroAdmin;
    document.querySelectorAll("[data-filtro-admin]").forEach((item) => item.classList.toggle("activo", item === boton));
    renderizarProductos();
  });
});

buscarProducto.addEventListener("input", renderizarProductos);
$("#abrir_formulario").addEventListener("click", () => { prepararProductoNuevo(); dialogoProducto.showModal(); });
$("#cerrar_formulario").addEventListener("click", cerrarFormularioProducto);
$("#cancelar_formulario").addEventListener("click", cerrarFormularioProducto);

/* ---------- pedidos ---------- */

async function cargarPedidos() {
  const q = new URLSearchParams({ pagina: paginaPedidos, por_pagina: 10 });
  if (estadoPedidos) q.set("estado", estadoPedidos);
  if ($("#buscar_pedido").value.trim()) q.set("q", $("#buscar_pedido").value.trim());
  pedidosVistos = await api(API + "admin_pedidos.php?" + q);
  dibujarFiltrosPedidos();
  dibujarPedidos();
  actualizarResumen();
}

function dibujarFiltrosPedidos() {
  const c = pedidosVistos.conteos || {};
  const todos = Object.values(c).reduce((a, b) => a + b, 0);
  const botones = [["", "Todos", todos], ...Object.keys(ESTADOS).map((e) => [e, ESTADOS[e], c[e] ?? 0])];
  $("#filtros_pedidos").innerHTML = botones.map(([valor, texto, n]) =>
    `<button class="filtro_admin${estadoPedidos === valor ? " activo" : ""}" type="button" data-estado="${valor}">${texto}<small>${n}</small></button>`).join("");
}

function dibujarPedidos() {
  const lista = pedidosVistos.pedidos;
  $("#lista_pedidos").innerHTML = lista.length ? lista.map((p) => `
    <article class="fila_pedido">
      <span><strong>${esc(p.codigo)}</strong><small>${esc(fecha(p.created_at))}</small></span>
      <span><strong>${esc(p.nombre_contacto)}</strong><small>${esc(p.metodo_pago || "Sin pago")}${p.estado_pago ? " · pago " + esc(p.estado_pago) : ""} · ${esc(p.envio)}</small></span>
      <strong>${dinero(p.total)}</strong>
      <span class="estado_pedido ${esc(p.estado)}">${esc(ESTADOS[p.estado] || p.estado)}</span>
      <button class="accion_producto" type="button" data-ver-pedido="${p.id}">Ver</button>
    </article>`).join("") : '<p class="vacio_admin">No hay pedidos con estos filtros.</p>';
  const paginas = Math.max(1, Math.ceil(pedidosVistos.total / pedidosVistos.por_pagina));
  $("#paginas_pedidos").hidden = paginas <= 1;
  $("#texto_pagina").textContent = `Página ${pedidosVistos.pagina} de ${paginas}`;
  $("#pagina_anterior").disabled = pedidosVistos.pagina <= 1;
  $("#pagina_siguiente").disabled = pedidosVistos.pagina >= paginas;
}

$("#filtros_pedidos").addEventListener("click", (e) => {
  const b = e.target.closest("[data-estado]");
  if (!b) return;
  estadoPedidos = b.dataset.estado;
  paginaPedidos = 1;
  intentar(cargarPedidos);
});
$("#buscar_pedido").addEventListener("input", () => {
  clearTimeout(busquedaTimer);
  busquedaTimer = setTimeout(() => { paginaPedidos = 1; intentar(cargarPedidos); }, 300);
});
$("#pagina_anterior").addEventListener("click", () => { paginaPedidos--; intentar(cargarPedidos); });
$("#pagina_siguiente").addEventListener("click", () => { paginaPedidos++; intentar(cargarPedidos); });
$("#lista_pedidos").addEventListener("click", (e) => {
  const b = e.target.closest("[data-ver-pedido]");
  if (b) intentar(() => abrirPedido(Number(b.dataset.verPedido)));
});
$("#cerrar_pedido").addEventListener("click", () => $("#dialogo_pedido").close());

async function abrirPedido(id) {
  const p = await api(API + "admin_pedidos.php?id=" + id);
  $("#pedido_codigo").textContent = p.codigo;
  const caja = $("#detalle_pedido");
  caja.replaceChildren();
  const html = `
    <div class="detalle_bloque">
      <p><span class="estado_pedido ${esc(p.estado)}">${esc(ESTADOS[p.estado] || p.estado)}</span> · ${esc(fecha(p.created_at))}</p>
    </div>
    <div class="detalle_bloque"><h3>Cliente</h3>
      <p>${esc(p.nombre_contacto)}</p>
      <p>${esc(p.email_contacto)} · ${esc(p.telefono_contacto)}</p>
      <p>${esc(p.envio)}${p.direccion_envio ? ": " + esc(p.direccion_envio) + (p.comuna ? ", " + esc(p.comuna) : "") + (p.region ? ", Región " + esc(p.region) : "") : ""}</p>
      ${p.rut_despacho ? `<p>RUT de despacho: ${esc(p.rut_despacho)}</p>` : ""}
    </div>
    <div class="detalle_bloque"><h3>Productos</h3>
      <table class="tabla_detalle"><thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Subtotal</th></tr></thead><tbody>
        ${p.items.map((i) => `<tr><td>${esc(i.nombre)}</td><td>${i.cantidad}</td><td>${dinero(i.precio_unitario)}</td><td>${dinero(i.subtotal)}</td></tr>`).join("")}
        <tr><td colspan="3"><strong>Total</strong></td><td><strong>${dinero(p.total)}</strong></td></tr>
      </tbody></table>
    </div>
    <div class="detalle_bloque"><h3>Pagos</h3>
      ${p.pagos.length ? p.pagos.map((g) => `<p>${esc(g.metodo)} · ${dinero(g.monto)} · <b>${esc(g.estado)}</b>${g.revisado_por ? " · revisado por " + esc(g.revisado_por) : ""}${g.codigo_autorizacion ? " · autorización " + esc(g.codigo_autorizacion) : ""}${g.tarjeta_ultimos ? " · tarjeta ****" + esc(g.tarjeta_ultimos) : ""}</p>`).join("") : "<p>Sin pagos registrados.</p>"}
    </div>
    <div class="detalle_bloque acciones_pedido" id="acciones_pedido"></div>`;
  caja.insertAdjacentHTML("beforeend", html);
  const acciones = $("#acciones_pedido");
  const nota = (t) => { const n = document.createElement("p"); n.className = "nota_pedido"; n.textContent = t; return n; };
  const boton = (texto, clase, fn) => {
    const b = Object.assign(document.createElement("button"), { type: "button", textContent: texto });
    b.className = "boton " + clase;
    b.addEventListener("click", fn);
    acciones.append(b);
  };
  const aplicar = (cuerpo, ok) => intentar(async () => {
    await api(API + "admin_pedidos.php", { ...cuerpo, id: p.id });
    aviso(ok);
    await cargarPedidos();
    await abrirPedido(p.id);
  });
  if (p.puede_confirmar_pago) boton("Confirmar pago recibido", "boton_rosa", () => aplicar({ action: "confirmar_pago" }, "Pago confirmado: el pedido quedó como pagado."));
  if (p.puede_rechazar_pago) boton("Rechazar transferencia", "boton_suave", () => aplicar({ action: "rechazar_pago" }, "Transferencia rechazada."));
  for (const estado of p.transiciones) {
    if (estado === "pagado") continue;
    const anular = estado === "anulado";
    boton(ACCION_ESTADO[estado] || ESTADOS[estado], anular ? "boton_suave" : "boton_rosa", () => {
      if (!anular) return aplicar({ action: "cambiar_estado", estado }, `Pedido: ${ESTADOS[estado].toLowerCase()}.`);
      $("#dialogo_pedido").close();
      pedirConfirmacion(`¿Quieres anular el pedido ${p.codigo}? Esta acción no se puede deshacer.`, async () => {
        await api(API + "admin_pedidos.php", { action: "cambiar_estado", id: p.id, estado });
        aviso("Pedido anulado.");
        await cargarPedidos();
      });
    });
  }
  if (!acciones.children.length) acciones.append(nota("Este pedido ya no tiene acciones pendientes."));
  if (p.estado === "pendiente_pago" && p.pagos[0] && !p.pagos[0].es_pasarela) acciones.append(nota("Revisa que la transferencia llegó a tu cuenta antes de confirmarla."));
  if (!$("#dialogo_pedido").open) $("#dialogo_pedido").showModal();
}

/* ---------- datos del sitio ---------- */

async function cargarSitio() {
  const c = await api(API + "admin_configuracion.php");
  $("#whatsapp_sitio").value = c.whatsapp_url || "";
  $("#instagram_sitio").value = c.instagram_url || "";
}

$("#formulario_sitio").addEventListener("submit", (evento) => {
  evento.preventDefault();
  intentar(async () => {
    await api(API + "admin_configuracion.php", {
      action: "guardar",
      whatsapp_url: $("#whatsapp_sitio").value.trim(),
      instagram_url: $("#instagram_sitio").value.trim()
    });
    aviso("Datos del sitio guardados.");
  });
});

/* ---------- arranque ---------- */

(async function iniciar() {
  try {
    const sesion = await (await fetch(API + "sesion.php")).json();
    if (sesion.autenticado) {
      document.body.classList.remove("sin_sesion");
      await entrar(sesion);
    } else mostrarLogin();
  } catch {
    document.body.classList.remove("sin_sesion");
    aviso("No se pudo conectar con el servidor.", true);
  }
})();
