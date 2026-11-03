const products = [...document.querySelectorAll(".product")];
const count = document.querySelector("#product-count");
const empty = document.querySelector("#empty-state");
const openButton = document.querySelector("#open-menu");
const closeButton = document.querySelector("#close-menu");
const drawer = document.querySelector("#drawer");
const scrim = document.querySelector("#scrim");
const encuadernadoToggle = document.querySelector("#encuadernado-toggle");
const encuadernadoSubmenu = document.querySelector("#subencuadernado");

function filterProducts(category) {
  const visible = products.filter((product) => {
    const matches = category === "Todos"
      || product.dataset.category === category
      || product.dataset.name === category;
    product.hidden = !matches;
    return matches;
  }).length;
  if (count) count.textContent = `${visible} ${visible === 1 ? "producto" : "productos"}`;
  if (empty) empty.hidden = visible > 0;
}

function setMenu(open) {
  drawer.classList.toggle("is-open", open);
  scrim.hidden = !open;
  requestAnimationFrame(() => scrim.classList.toggle("is-visible", open));
  drawer.inert = !open;
  drawer.setAttribute("aria-hidden", String(!open));
  openButton.setAttribute("aria-expanded", String(open));
  document.body.classList.toggle("menu-open", open);
  if (open) closeButton.focus(); else openButton.focus();
}

if (openButton && closeButton && drawer && scrim) {
  openButton.addEventListener("click", () => setMenu(true));
  closeButton.addEventListener("click", () => setMenu(false));
  scrim.addEventListener("click", () => setMenu(false));
  encuadernadoToggle?.addEventListener("click", () => {
    const expanded = encuadernadoToggle.getAttribute("aria-expanded") !== "true";
    encuadernadoToggle.setAttribute("aria-expanded", String(expanded));
    encuadernadoSubmenu.hidden = !expanded;
  });
  drawer.querySelectorAll("[data-filter]").forEach((item) => {
    item.addEventListener("click", () => {
      filterProducts(item.dataset.filter);
      setMenu(false);
    });
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && openButton.getAttribute("aria-expanded") === "true") setMenu(false);
  });
}

const initialCategory = new URLSearchParams(location.search).get("categoria");
if (initialCategory && products.some((product) => product.dataset.name === initialCategory || product.dataset.category === initialCategory)) {
  filterProducts(initialCategory);
}
