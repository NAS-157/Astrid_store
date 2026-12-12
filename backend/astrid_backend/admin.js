// Panel de administración de Store Astrid. Los datos viven en MySQL: este archivo
// solo habla con la API (api/*.php). Todas las acciones se validan también en el servidor.

const $ = (selector) => document.querySelector(selector);
const esc = (texto) => String(texto ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const COLORES = ["imagen_rosa", "imagen_verde", "imagen_lila", "imagen_amarilla"];
const ETIQUETAS = { compra: "Compra directa", cotizacion: "Personalizado", ambas: "Ambas" };

let csrf = "";
let productos = [];
let categorias = [];
let filtroActual = "todos";
let productoEditando = null;
let accionPendiente = null;

const listaProductos = $("#lista_productos");
const buscarProducto = $("#buscar_producto");
const dialogoProducto = $("#dialogo_producto");
const formularioProducto = $("#formulario_producto");
const listaCategorias = $("#lista_categorias_admin");
const selectorCategoria = $("#categoria_producto");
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

function mostrarLogin() {
  if (!dialogoLogin.open) dialogoLogin.showModal();
}
dialogoLogin.addEventListener("cancel", (e) => e.preventDefault()); // no se cierra con Escape

$("#formulario_login_admin").addEventListener("submit", async (evento) => {
  evento.preventDefault();
  const error = $("#error_login_admin");
  error.hidden = true;
  try {
    const respuesta = await fetch("api/login.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ email: $("#email_admin").value, password: $("#clave_admin").value })
    });
    const cuerpo = await respuesta.json();
    if (!respuesta.ok) throw new Error(cuerpo.error || "No se pudo iniciar sesión.");
    $("#clave_admin").value = "";
    dialogoLogin.close();
    await entrar(cuerpo);
  } catch (e) {
    error.textContent = e.message;
    error.hidden = false;
  }
});

$("#cerrar_sesion_admin").addEventListener("click", async () => {
  try { await api("api/logout.php", {}); } catch { /* si ya expiró, da igual */ }
  location.reload();
});

async function entrar(sesion) {
  csrf = sesion.csrf;
  $("#saludo_admin").textContent = "Hola, " + sesion.nombre;
  $("#nombre_usuario_admin").textContent = sesion.nombre;
  await intentar(cargarTodo);
}

async function cargarTodo() {
  [categorias, productos] = await Promise.all([api("api/admin_categorias.php"), api("api/admin_productos.php")]);
  actualizarCategorias();
  actualizarResumen();
  renderizarProductos();
}

/* ---------- categorías ---------- */

function actualizarCategorias() {
  selectorCategoria.innerHTML = categorias.map((c) => `<option value="${c.id}">${esc(c.nombre)}</option>`).join("");
  listaCategorias.innerHTML = categorias.map((c) => `
    <div class="fila_categoria">
      <span>${esc(c.nombre)}<b>${c.cantidad}</b></span>
      <button type="button" data-eliminar-categoria="${c.id}" aria-label="Eliminar ${esc(c.nombre)}">×</button>
    </div>`).join("");
}

listaCategorias.addEventListener("click", (evento) => {
  const boton = evento.target.closest("[data-eliminar-categoria]");
  if (!boton) return;
  const categoria = categorias.find((c) => c.id === Number(boton.dataset.eliminarCategoria));
  if (!categoria) return;
  if (categoria.cantidad > 0) {
    aviso(`La categoría "${categoria.nombre}" tiene productos. Cámbiales la categoría antes de eliminarla.`, true);
    return;
  }
  pedirConfirmacion(`¿Quieres eliminar la categoría "${categoria.nombre}"?`, async () => {
    await api("api/admin_categorias.php", { action: "eliminar", id: categoria.id });
    aviso("Categoría eliminada.");
    await cargarTodo();
  });
});

formularioCategoria.addEventListener("submit", (evento) => {
  evento.preventDefault();
  const nombre = $("#nombre_categoria").value.trim();
  if (!nombre) return;
  intentar(async () => {
    await api("api/admin_categorias.php", { action: "crear", nombre });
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
  $("#total_recomendados").textContent = productos.filter((p) => p.destacado && p.activo).length;
}

function renderizarProductos() {
  const busqueda = buscarProducto.value.trim().toLowerCase();
  const visibles = productos.filter((p) => {
    const coincideFiltro = filtroActual === "todos" || (filtroActual === "publicado" ? p.activo : !p.activo);
    const coincideBusqueda = p.nombre.toLowerCase().includes(busqueda) || (p.categoria || "").toLowerCase().includes(busqueda);
    return coincideFiltro && coincideBusqueda;
  });

  listaProductos.innerHTML = visibles.length ? visibles.map((p) => `
    <article class="fila_producto">
      <span class="miniatura_producto ${COLORES[p.id % COLORES.length]}" aria-hidden="true">✿</span>
      <span class="datos_producto">
        <strong>${esc(p.nombre)}</strong>
        <small>${esc(p.categoria || "Sin categoría")} · $${p.precio.toLocaleString("es-CL")} · ${ETIQUETAS[p.modalidad] || ""}${p.destacado ? " · Recomendado" : ""}</small>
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
      await api("api/admin_productos.php", { action: "estado", id, activo: !producto.activo });
      aviso(producto.activo ? "Producto archivado (ya no se ve en la tienda)." : "Producto publicado.");
      await cargarTodo();
    });
  }
  if (boton.dataset.eliminar) {
    pedirConfirmacion(`¿Quieres eliminar "${producto.nombre}"? Dejará de verse en la tienda y en este panel.`, async () => {
      await api("api/admin_productos.php", { action: "eliminar", id });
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
  if (producto.categoria_id) selectorCategoria.value = producto.categoria_id;
  $("#precio_producto_admin").value = producto.precio;
  $("#modalidad_producto").value = producto.modalidad || "compra";
  $("#descripcion_producto").value = producto.descripcion || "";
  formularioProducto.elements.destacado.checked = producto.destacado;
  dialogoProducto.showModal();
}

function prepararProductoNuevo() {
  productoEditando = null;
  formularioProducto.reset();
  $("#rotulo_formulario_producto").textContent = "Nuevo registro";
  $("#titulo_formulario_producto").textContent = "Agregar producto";
  $("#guardar_producto").textContent = "Guardar borrador";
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
    categoria_id: Number(datos.get("categoria")),
    precio: Number(datos.get("precio")),
    modalidad: datos.get("modalidad"),
    descripcion: datos.get("descripcion"),
    destacado: datos.get("destacado") === "on"
  };
  intentar(async () => {
    await api("api/admin_productos.php", cuerpo);
    aviso(productoEditando ? "Cambios guardados." : "Producto guardado como borrador. Publícalo cuando esté listo.");
    cerrarFormularioProducto();
    await cargarTodo();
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

/* ---------- arranque ---------- */

(async function iniciar() {
  try {
    const sesion = await (await fetch("api/sesion.php")).json();
    if (sesion.autenticado) await entrar(sesion);
    else mostrarLogin();
  } catch {
    aviso("No se pudo conectar con el servidor.", true);
  }
})();
