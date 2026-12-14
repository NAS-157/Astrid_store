let productos = [...document.querySelectorAll(".producto")];
const contador = document.querySelector("#contador_productos");
const estadoVacio = document.querySelector("#estado_vacio");
const botonAbrirMenu = document.querySelector("#abrir_menu");
const botonCerrarMenu = document.querySelector("#cerrar_menu_boton");
const panelMenu = document.querySelector("#panel_menu");
const fondoMenu = document.querySelector("#fondo_menu");
const alternarEncuadernado = document.querySelector("#alternar_encuadernado");
const submenuEncuadernado = document.querySelector("#submenu_encuadernado");
const menuSesion = document.getElementById("menu_sesion");
const botonAbrirSesion = document.getElementById("iniciar_sesion_boton");
const alternarContrasena = document.getElementById("alternar_contrasena");
const contrasena = document.getElementById("contrasena_usuario");
const formularioLogin = document.getElementById("formulario_login");
const avisoSesion = document.getElementById("aviso_sesion");

function cerrarMenuSesion() {
  menuSesion.hidden = true;
  botonAbrirSesion.setAttribute("aria-expanded", "false");
  contrasena.type = "password";
  alternarContrasena.setAttribute("aria-pressed", "false");
  alternarContrasena.querySelector("span").textContent = "Mostrar contraseña";
}

if (menuSesion && botonAbrirSesion) {
  botonAbrirSesion.addEventListener("click", () => {
    const abierto = botonAbrirSesion.getAttribute("aria-expanded") !== "true";
    botonAbrirSesion.setAttribute("aria-expanded", String(abierto));
    menuSesion.hidden = !abierto;
    if (abierto) document.getElementById("email_usuario").focus();
    else cerrarMenuSesion();
  });

  alternarContrasena.addEventListener("click", () => {
    const visible = contrasena.type === "password";
    contrasena.type = visible ? "text" : "password";
    alternarContrasena.setAttribute("aria-pressed", String(visible));
    alternarContrasena.querySelector("span").textContent = visible ? "Ocultar contraseña" : "Mostrar contraseña";
  });

  formularioLogin.addEventListener("submit", (event) => {
    event.preventDefault();
    avisoSesion.hidden = false;
  });

  document.addEventListener("click", (event) => {
    if (!menuSesion.contains(event.target) && !botonAbrirSesion.contains(event.target)) cerrarMenuSesion();
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && !menuSesion.hidden) {
      cerrarMenuSesion();
      botonAbrirSesion.focus();
    }
  });
}

function filtrarProductos(categoria) {
  const visible = productos.filter((producto) => {
    let lista = [];
    try { lista = JSON.parse(producto.dataset.categorias || "[]"); } catch { /* sin categorías */ }
    const coincide = categoria === "Todos"
      || lista.includes(categoria)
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

function aplicarCategoriaInicial() {
  const categoriaInicial = new URLSearchParams(location.search).get("categoria");
  if (categoriaInicial && productos.some((producto) => (producto.dataset.categorias || "").includes(JSON.stringify(categoriaInicial)) || producto.dataset.nombre === categoriaInicial || producto.dataset.categoria === categoriaInicial)) {
    filtrarProductos(categoriaInicial);
  }
}
aplicarCategoriaInicial();

// El catálogo se dibuja desde la API (catalogo.js): al terminar, volvemos a leer las tarjetas.
document.addEventListener("catalogo:listo", () => {
  productos = [...document.querySelectorAll(".producto")];
  aplicarCategoriaInicial();
});
