const productos = [...document.querySelectorAll(".producto")];
const contador = document.querySelector("#contador_productos");
const estadoVacio = document.querySelector("#estado_vacio");
const botonAbrirMenu = document.querySelector("#abrir_menu");
const botonCerrarMenu = document.querySelector("#cerrar_menu_boton");
const panelMenu = document.querySelector("#panel_menu");
const fondoMenu = document.querySelector("#fondo_menu");
const alternarEncuadernado = document.querySelector("#alternar_encuadernado");
const submenuEncuadernado = document.querySelector("#submenu_encuadernado");

function filtrarProductos(categoria) {
  const visible = productos.filter((producto) => {
    const coincide = categoria === "Todos"
      || producto.dataset.categoria === categoria
      || producto.dataset.nombre === categoria;
    producto.hidden = !coincide;
    return coincide;
  }).length;
  if (contador) contador.textContent = `${visible} ${visible === 1 ? "producto" : "productos"}`;
  if (estadoVacio) estadoVacio.hidden = visible > 0;
}

function establecerMenu(abierto) {
  panelMenu.classList.toggle("abierto", abierto);
  fondoMenu.hidden = !abierto;
  requestAnimationFrame(() => fondoMenu.classList.toggle("visible", abierto));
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
  panelMenu.querySelectorAll("[data-filtro]").forEach((elemento) => {
    elemento.addEventListener("click", () => {
      filtrarProductos(elemento.dataset.filtro);
      establecerMenu(false);
    });
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && botonAbrirMenu.getAttribute("aria-expanded") === "true") establecerMenu(false);
  });
}

const categoriaInicial = new URLSearchParams(location.search).get("categoria");
if (categoriaInicial && productos.some((producto) => producto.dataset.nombre === categoriaInicial || producto.dataset.categoria === categoriaInicial)) {
  filtrarProductos(categoriaInicial);
}
