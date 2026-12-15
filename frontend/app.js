const contador = document.querySelector("#contador_productos");
const estadoVacio = document.querySelector("#estado_vacio");
const buscadorCatalogo = document.querySelector("#buscar_catalogo");
const botonAbrirMenu = document.querySelector("#abrir_menu");
const botonCerrarMenu = document.querySelector("#cerrar_menu_boton");
const panelMenu = document.querySelector("#panel_menu");
const fondoMenu = document.querySelector("#fondo_menu");
const alternarEncuadernado = document.querySelector("#alternar_encuadernado");
const submenuEncuadernado = document.querySelector("#submenu_encuadernado");
const fondoPagina = document.querySelectorAll(".saltar_contenido, .barra_superior, main, footer");
const filtros = () => panelMenu?.querySelectorAll("[data-filtro]") ?? [];
const categoriasEncuadernado = ["Cuadernos", "Mini cuadernos", "Libretas", "Agendas"];
const grupoEncuadernado = "@encuadernado";

function crearFiltroCategoria(valor, nombre) {
  const control = document.createElement(contador ? "button" : "a");
  control.className = "elemento_menu";
  control.textContent = nombre;
  if (contador) {
    control.type = "button";
    control.dataset.filtro = valor;
  } else {
    control.href = `catalogo.html?${new URLSearchParams({ categoria: valor })}`;
  }
  return control;
}

async function cargarCategoriasMenu() {
  const enlaceTodos = document.getElementById("ver_todo_catalogo");
  const respuesta = await fetch(API + "categorias.php");
  if (!respuesta.ok) return;
  const categorias = await respuesta.json();
  for (const { nombre } of categorias) {
    const control = crearFiltroCategoria(nombre, nombre);
    if (categoriasEncuadernado.includes(nombre)) submenuEncuadernado.append(control);
    else enlaceTodos.before(control);
  }
  if (submenuEncuadernado.childElementCount) {
    submenuEncuadernado.append(crearFiltroCategoria(grupoEncuadernado, "Ver todo Encuadernado"));
    document.getElementById("grupo_encuadernado").hidden = false;
  }
}

function normalizarBusqueda(texto) {
  return texto.normalize("NFD").replace(/\p{M}/gu, "").toLocaleLowerCase("es-CL");
}

function filtrarProductos(categoria) {
  const consulta = normalizarBusqueda(buscadorCatalogo.value.trim());
  const visible = [...document.querySelectorAll(".producto")].filter((producto) => {
    const categorias = JSON.parse(producto.dataset.categorias || "[]");
    const nombre = normalizarBusqueda(producto.querySelector("h2").textContent);
    const coincide = (!categoria || categorias.includes(categoria)) && nombre.includes(consulta);
    producto.hidden = !coincide;
    return coincide;
  }).length;
  const etiqueta = categoria === grupoEncuadernado ? "Encuadernado" : categoria || "Todos";
  contador.textContent = `${etiqueta} · ${visible} ${visible === 1 ? "producto" : "productos"}`;
  estadoVacio.textContent = consulta ? "No hay productos que coincidan con tu búsqueda." : "No hay productos en esta categoría por ahora.";
  estadoVacio.hidden = visible > 0;
  filtros().forEach((filtro) => filtro.setAttribute("aria-pressed", String(filtro.dataset.filtro === categoria)));
  if (submenuEncuadernado?.querySelector('[aria-pressed="true"]')) {
    alternarEncuadernado.setAttribute("aria-expanded", "true");
    submenuEncuadernado.hidden = false;
  }
}

function establecerMenu(abierto) {
  panelMenu.classList.toggle("abierto", abierto);
  fondoMenu.hidden = !abierto;
  fondoPagina.forEach((elemento) => { elemento.inert = abierto; });
  panelMenu.inert = !abierto;
  panelMenu.setAttribute("aria-hidden", String(!abierto));
  botonAbrirMenu.setAttribute("aria-expanded", String(abierto));
  document.body.classList.toggle("menu_abierto", abierto);
  if (abierto) botonCerrarMenu.focus(); else botonAbrirMenu.focus();
}

if (botonAbrirMenu && botonCerrarMenu && panelMenu && fondoMenu) {
  botonAbrirMenu.addEventListener("click", () => establecerMenu(true));
  botonCerrarMenu.addEventListener("click", () => establecerMenu(false));
  fondoMenu.addEventListener("click", () => establecerMenu(false));
  alternarEncuadernado?.addEventListener("click", () => {
    const expandido = alternarEncuadernado.getAttribute("aria-expanded") !== "true";
    alternarEncuadernado.setAttribute("aria-expanded", String(expandido));
    submenuEncuadernado.hidden = !expandido;
  });
  panelMenu.addEventListener("click", (evento) => {
    const enlaceSeccion = evento.target.closest('a[href^="#"]');
    if (enlaceSeccion) {
      establecerMenu(false);
      document.getElementById(enlaceSeccion.hash.slice(1))?.focus({ preventScroll: true });
      return;
    }
    const elemento = evento.target.closest("[data-filtro]");
    if (!elemento) return;
    const categoria = elemento.dataset.filtro;
    const url = new URL(location.href);
    if (!categoria) url.searchParams.delete("categoria");
    else url.searchParams.set("categoria", categoria);
    if (url.href !== location.href) history.pushState(null, "", url);
    establecerMenu(false);
    filtrarProductos(categoria);
  });
  document.addEventListener("keydown", (event) => {
    if (botonAbrirMenu.getAttribute("aria-expanded") !== "true") return;
    if (event.key === "Escape") establecerMenu(false);
    if (event.key !== "Tab") return;

    const controles = [...panelMenu.querySelectorAll("button, a[href]")].filter((control) => !control.closest("[hidden]"));
    const primero = controles[0];
    const ultimo = controles.at(-1);
    if (event.shiftKey ? document.activeElement === primero : document.activeElement === ultimo) {
      event.preventDefault();
      (event.shiftKey ? ultimo : primero).focus();
    }
  });
}

function aplicarFiltroURL() {
  const params = new URLSearchParams(location.search);
  const disponibles = [...filtros()].map((filtro) => filtro.dataset.filtro);
  let categoria = params.get("categoria");
  if (categoria === "Encuadernado" && !disponibles.includes(categoria)) categoria = grupoEncuadernado;
  buscadorCatalogo.value = (params.get("q") || "").slice(0, 100);
  filtrarProductos(disponibles.includes(categoria) ? categoria : "");
}

if (contador) {
  aplicarFiltroURL();
  buscadorCatalogo.addEventListener("input", () => {
    const url = new URL(location.href);
    if (buscadorCatalogo.value) url.searchParams.set("q", buscadorCatalogo.value);
    else url.searchParams.delete("q");
    history.replaceState(null, "", url);
    aplicarFiltroURL();
  });
  document.addEventListener("catalogo:listo", aplicarFiltroURL);
  window.addEventListener("popstate", aplicarFiltroURL);
}

cargarCategoriasMenu().then(() => { if (contador) aplicarFiltroURL(); }).catch(() => {
  // «Ver todo» sigue disponible si falla la carga de categorías.
});
