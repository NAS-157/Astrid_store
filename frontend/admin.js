const productosDemo = [
  { id: 1, nombre: "Cuaderno personalizado", categoria: "Cuadernos", precio: 8990, descripcion: "Un cuaderno hecho a tu manera.", estado: "publicado", color: "imagen_rosa", recomendado: true },
  { id: 2, nombre: "Mini cuaderno", categoria: "Cuadernos", precio: 4990, descripcion: "Pequeño, práctico y muy tuyo.", estado: "publicado", color: "imagen_verde", recomendado: false },
  { id: 3, nombre: "Libreta personalizada", categoria: "Cuadernos", precio: 6990, descripcion: "Lleva tus ideas siempre contigo.", estado: "publicado", color: "imagen_lila", recomendado: true },
  { id: 4, nombre: "Agenda personalizada", categoria: "Agendas", precio: 12990, descripcion: "Organiza tus días a tu manera.", estado: "publicado", color: "imagen_amarilla", recomendado: true },
  { id: 5, nombre: "Taza personalizada", categoria: "Tazas", precio: 7990, descripcion: "Tu diseño favorito para cada día.", estado: "publicado", color: "imagen_rosa", recomendado: true },
  { id: 6, nombre: "Botellas y vasos", categoria: "Botellas y vasos", precio: 9990, descripcion: "Un detalle único para llevar contigo.", estado: "publicado", color: "imagen_verde", recomendado: false },
  { id: 7, nombre: "Lápices especiales", categoria: "Lápices", precio: 3990, descripcion: "Un toque especial para escribir.", estado: "borrador", color: "imagen_lila", recomendado: false },
  { id: 8, nombre: "Encendedor personalizado", categoria: "Encendedores", precio: 5990, descripcion: "Un diseño especial, hecho a tu gusto.", estado: "borrador", color: "imagen_amarilla", recomendado: false }
];

const categoriasDemo = ["Cuadernos", "Agendas", "Tazas", "Botellas y vasos", "Lápices", "Encendedores"];

const listaProductos = document.querySelector("#lista_productos");
const buscarProducto = document.querySelector("#buscar_producto");
const dialogoProducto = document.querySelector("#dialogo_producto");
const formularioProducto = document.querySelector("#formulario_producto");
const listaCategorias = document.querySelector("#lista_categorias_admin");
const selectorCategoria = document.querySelector("#categoria_producto");
const formularioCategoria = document.querySelector("#formulario_categoria");
const dialogoConfirmacion = document.querySelector("#dialogo_confirmacion");
const confirmarEliminacion = document.querySelector("#confirmar_eliminacion");
let productoEditando = null;
let categoriaPendiente = null;
let filtroActual = "todos";

function actualizarCategorias() {
  selectorCategoria.innerHTML = categoriasDemo.map((categoria) => `<option value="${categoria}">${categoria}</option>`).join("");
  listaCategorias.innerHTML = categoriasDemo.map((categoria) => {
    const cantidad = productosDemo.filter((producto) => producto.categoria === categoria).length;
    return `<div class="fila_categoria"><span>${categoria}<b>${cantidad}</b></span><button type="button" data-eliminar-categoria="${categoria}" aria-label="Eliminar ${categoria}">×</button></div>`;
  }).join("");

  listaCategorias.querySelectorAll("[data-eliminar-categoria]").forEach((boton) => {
      boton.addEventListener("click", () => {
        const categoria = boton.dataset.eliminarCategoria;
        categoriaPendiente = categoria;
        const tieneProductos = productosDemo.some((producto) => producto.categoria === categoria);
        document.querySelector("#mensaje_confirmacion").textContent = tieneProductos
          ? `La categoría "${categoria}" tiene productos asociados. ¿Quieres eliminarla de todas formas?`
          : `¿Quieres eliminar la categoría "${categoria}"?`;
        dialogoConfirmacion.showModal();
      });
  });
}

function actualizarResumen() {
  document.querySelector("#total_publicados").textContent = productosDemo.filter((producto) => producto.estado === "publicado").length;
  document.querySelector("#total_borradores").textContent = productosDemo.filter((producto) => producto.estado === "borrador").length;
  document.querySelector("#total_recomendados").textContent = productosDemo.filter((producto) => producto.recomendado).length;
}

function renderizarProductos() {
  const busqueda = buscarProducto.value.trim().toLowerCase();
  const visibles = productosDemo.filter((producto) => {
    const coincideFiltro = filtroActual === "todos" || producto.estado === filtroActual;
    const coincideBusqueda = producto.nombre.toLowerCase().includes(busqueda) || producto.categoria.toLowerCase().includes(busqueda);
    return coincideFiltro && coincideBusqueda;
  });

  listaProductos.innerHTML = visibles.length ? visibles.map((producto) => `
    <article class="fila_producto">
      <span class="miniatura_producto ${producto.color}" aria-hidden="true">✿</span>
      <span class="datos_producto">
        <strong>${producto.nombre}</strong>
        <small>${producto.categoria} · $${producto.precio.toLocaleString("es-CL")}${producto.recomendado ? " · Recomendado" : ""}</small>
      </span>
      <span class="estado_producto ${producto.estado}">${producto.estado === "publicado" ? "Publicado" : "Borrador"}</span>
      <span class="acciones_producto">
        <button class="accion_producto" type="button" data-editar="${producto.id}">Editar</button>
        <button class="accion_producto" type="button" data-cambiar="${producto.id}">${producto.estado === "publicado" ? "Archivar" : "Publicar"}</button>
      </span>
    </article>
  `).join("") : '<p class="vacio_admin">No hay productos que coincidan con la búsqueda.</p>';

  listaProductos.querySelectorAll("[data-cambiar]").forEach((boton) => {
    boton.addEventListener("click", () => {
      const producto = productosDemo.find((item) => item.id === Number(boton.dataset.cambiar));
      producto.estado = producto.estado === "publicado" ? "borrador" : "publicado";
      actualizarResumen();
      renderizarProductos();
    });
  });

  listaProductos.querySelectorAll("[data-editar]").forEach((boton) => {
    boton.addEventListener("click", () => abrirEdicion(Number(boton.dataset.editar)));
  });
}

function abrirEdicion(id) {
  const producto = productosDemo.find((item) => item.id === id);
  if (!producto) return;
  productoEditando = producto;
  document.querySelector("#rotulo_formulario_producto").textContent = "Editar registro";
  document.querySelector("#titulo_formulario_producto").textContent = "Editar producto";
  document.querySelector("#guardar_producto").textContent = "Guardar cambios";
  document.querySelector("#nombre_producto").value = producto.nombre;
  document.querySelector("#categoria_producto").value = producto.categoria;
  document.querySelector("#precio_producto_admin").value = producto.precio;
  document.querySelector("#descripcion_producto").value = producto.descripcion || "";
  formularioProducto.elements.destacado.checked = producto.recomendado;
  dialogoProducto.showModal();
}

function prepararProductoNuevo() {
  productoEditando = null;
  formularioProducto.reset();
  document.querySelector("#rotulo_formulario_producto").textContent = "Nuevo registro";
  document.querySelector("#titulo_formulario_producto").textContent = "Agregar producto";
  document.querySelector("#guardar_producto").textContent = "Guardar borrador";
}

document.querySelectorAll("[data-filtro-admin]").forEach((boton) => {
  boton.addEventListener("click", () => {
    filtroActual = boton.dataset.filtroAdmin;
    document.querySelectorAll("[data-filtro-admin]").forEach((item) => item.classList.toggle("activo", item === boton));
    renderizarProductos();
  });
});

buscarProducto.addEventListener("input", renderizarProductos);
formularioCategoria.addEventListener("submit", (event) => {
  event.preventDefault();
  const nombre = document.querySelector("#nombre_categoria").value.trim();
  if (nombre && !categoriasDemo.includes(nombre)) {
    categoriasDemo.push(nombre);
    formularioCategoria.reset();
    actualizarCategorias();
  }
});

confirmarEliminacion.addEventListener("click", (event) => {
  event.preventDefault();
  if (categoriaPendiente) {
    const tieneProductos = productosDemo.some((producto) => producto.categoria === categoriaPendiente);
    if (!tieneProductos) {
      categoriasDemo.splice(categoriasDemo.indexOf(categoriaPendiente), 1);
      actualizarCategorias();
    }
    categoriaPendiente = null;
  }
  dialogoConfirmacion.close();
});
document.querySelector("#abrir_formulario").addEventListener("click", () => {
  prepararProductoNuevo();
  dialogoProducto.showModal();
});
document.querySelector("#cerrar_formulario").addEventListener("click", () => {
  prepararProductoNuevo();
  dialogoProducto.close();
});
document.querySelector("#cancelar_formulario").addEventListener("click", () => {
  prepararProductoNuevo();
  dialogoProducto.close();
});

formularioProducto.addEventListener("submit", (event) => {
  event.preventDefault();
  const datos = new FormData(formularioProducto);
  const datosProducto = {
    nombre: datos.get("nombre"), categoria: datos.get("categoria"), precio: Number(datos.get("precio")),
    descripcion: datos.get("descripcion"), recomendado: datos.get("destacado") === "on"
  };
  if (productoEditando) {
    Object.assign(productoEditando, datosProducto);
    productoEditando = null;
  } else {
    productosDemo.unshift({ id: Date.now(), ...datosProducto, estado: "borrador", color: "imagen_rosa" });
  }
  document.querySelector("#rotulo_formulario_producto").textContent = "Nuevo registro";
  document.querySelector("#titulo_formulario_producto").textContent = "Agregar producto";
  document.querySelector("#guardar_producto").textContent = "Guardar borrador";
  prepararProductoNuevo();
  dialogoProducto.close();
  actualizarCategorias();
  actualizarResumen();
  renderizarProductos();
});

actualizarResumen();
actualizarCategorias();
renderizarProductos();
