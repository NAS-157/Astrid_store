// Carrito de compras. Vive en el navegador (localStorage) hasta que se confirma el pedido.
// OJO: los precios guardados aquí solo sirven para mostrarlos. Al confirmar, el servidor
// ignora estos precios y usa los de la base de datos (api/pedido_crear.php).
const Carrito = (() => {
  const CLAVE = "astrid_carrito";
  const MAX_UNIDADES = 20;

  function leer() {
    try {
      const datos = JSON.parse(localStorage.getItem(CLAVE));
      if (!Array.isArray(datos)) return [];
      return datos
        .map((i) => ({ id: Number(i.id), nombre: String(i.nombre ?? ""), precio: Number(i.precio), cantidad: Number(i.cantidad) }))
        .filter((i) => Number.isInteger(i.id) && i.id > 0 && Number.isInteger(i.cantidad) && i.cantidad > 0 && Number.isFinite(i.precio));
    } catch {
      return []; // si el navegador bloquea el almacenamiento, el carrito queda vacío
    }
  }

  function guardar(items) {
    try { localStorage.setItem(CLAVE, JSON.stringify(items)); } catch { /* modo privado, etc. */ }
    actualizarContador();
    document.dispatchEvent(new Event("carrito:cambio"));
  }

  function agregar({ id, nombre, precio }) {
    const items = leer();
    const existente = items.find((i) => i.id === id);
    if (existente) {
      if (existente.cantidad >= MAX_UNIDADES) return false;
      existente.cantidad += 1;
      existente.nombre = nombre;
      existente.precio = precio;
    } else {
      items.push({ id, nombre, precio, cantidad: 1 });
    }
    guardar(items);
    return true;
  }

  function cambiarCantidad(id, delta) {
    const items = leer();
    const item = items.find((i) => i.id === id);
    if (!item) return;
    item.cantidad = Math.min(MAX_UNIDADES, item.cantidad + delta);
    guardar(item.cantidad < 1 ? items.filter((i) => i.id !== id) : items);
  }

  function quitar(id) { guardar(leer().filter((i) => i.id !== id)); }
  function actualizar(id, cambios) { guardar(leer().map((i) => (i.id === id ? { ...i, ...cambios } : i))); }
  function vaciar() { guardar([]); }
  const cantidadTotal = () => leer().reduce((suma, i) => suma + i.cantidad, 0);
  const total = () => leer().reduce((suma, i) => suma + i.precio * i.cantidad, 0);

  function actualizarContador() {
    const n = cantidadTotal();
    document.querySelectorAll("[data-contador-carrito]").forEach((el) => { el.textContent = n; });
    const boton = document.querySelector(".carrito_flotante");
    if (boton) boton.hidden = n === 0;
  }

  // Botón flotante (al alcance del pulgar) para ir al carrito desde cualquier página.
  function crearBotonFlotante() {
    if (location.pathname.endsWith("carrito.html")) return;
    const enlace = document.createElement("a");
    enlace.className = "carrito_flotante";
    enlace.href = "carrito.html";
    enlace.setAttribute("aria-label", "Ver carrito");
    enlace.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8a3 3 0 0 1 6 0"/></svg><span>Carrito</span><b data-contador-carrito>0</b>';
    document.body.append(enlace);
    actualizarContador();
  }

  function iniciar() { crearBotonFlotante(); actualizarContador(); }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", iniciar);
  else iniciar();
  window.addEventListener("storage", actualizarContador); // otra pestaña cambió el carrito

  return { items: leer, agregar, cambiarCantidad, quitar, actualizar, vaciar, total, cantidadTotal, MAX_UNIDADES };
})();
