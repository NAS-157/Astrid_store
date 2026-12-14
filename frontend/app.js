const contador = document.querySelector("#contador_productos");
const estadoVacio = document.querySelector("#estado_vacio");
const botonAbrirMenu = document.querySelector("#abrir_menu");
const botonCerrarMenu = document.querySelector("#cerrar_menu_boton");
const panelMenu = document.querySelector("#panel_menu");
const fondoMenu = document.querySelector("#fondo_menu");
const alternarEncuadernado = document.querySelector("#alternar_encuadernado");
const submenuEncuadernado = document.querySelector("#submenu_encuadernado");
const fondoPagina = document.querySelectorAll(".saltar_contenido, .barra_superior, main, footer");
const filtros = () => panelMenu?.querySelectorAll("[data-filtro]") ?? [];

function filtrarProductos(categoria) {
  const visible = [...document.querySelectorAll(".producto")].filter((producto) => {
    const coincide = categoria === "Todos"
      || JSON.parse(producto.dataset.categorias || "[]").includes(categoria)
      || producto.dataset.categoria === categoria;
    producto.hidden = !coincide;
    return coincide;
  }).length;
  if (contador) contador.textContent = `${categoria} · ${visible} ${visible === 1 ? "producto" : "productos"}`;
  if (estadoVacio) estadoVacio.hidden = visible > 0;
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
    const elemento = evento.target.closest("[data-filtro]");
    if (!elemento) return;
    const categoria = elemento.dataset.filtro;
    const url = new URL(location.href);
    if (categoria === "Todos") url.searchParams.delete("categoria");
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
  const categoria = new URLSearchParams(location.search).get("categoria");
  const existe = [...filtros()].some((filtro) => filtro.dataset.filtro === categoria);
  filtrarProductos(existe ? categoria : "Todos");
}

if (contador) {
  aplicarFiltroURL();
  document.addEventListener("catalogo:listo", aplicarFiltroURL);
  window.addEventListener("popstate", aplicarFiltroURL);
}
