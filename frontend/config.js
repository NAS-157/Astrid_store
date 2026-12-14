// Dirección de la API del backend, relativa a esta carpeta (frontend/ y backend/ van lado a lado).
// Si el hosting cambia la estructura, solo hay que corregir esta línea.
const API = "../backend/api/";

// Los enlaces de WhatsApp e Instagram de las páginas públicas salen de la configuración del sitio
// (se editan desde el panel), no de texto fijo. Si la API no responde, quedan los enlaces del HTML.
(function actualizarEnlacesDelSitio() {
  async function aplicar() {
    try {
      const respuesta = await fetch(API + "info_publica.php");
      if (!respuesta.ok) return;
      const info = await respuesta.json();
      if (info.whatsapp) {
        document.querySelectorAll('a[href^="https://wa.me/"]').forEach((enlace) => {
          const url = new URL(enlace.href);
          url.pathname = "/" + info.whatsapp;
          enlace.href = url.toString();
        });
      }
      if (info.instagram_url) {
        document.querySelectorAll("a[data-instagram]").forEach((enlace) => { enlace.href = info.instagram_url; });
      }
    } catch { /* sin conexión con el servidor: se queda lo que trae el HTML */ }
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", aplicar);
  else aplicar();
})();
