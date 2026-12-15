// Dirección de la API del backend, relativa a esta carpeta (frontend/ y backend/ van lado a lado).
// Si el hosting cambia la estructura, solo hay que corregir esta línea.
const API = "../backend/api/";

async function obtenerInfoPublica() {
  const respuesta = await fetch(API + "info_publica.php");
  if (!respuesta.ok) throw new Error("No pudimos cargar la configuración de la tienda.");
  return respuesta.json();
}

// Webpay recibe el token mediante POST de formulario.
async function irAWebpay(codigo) {
  const respuesta = await fetch(API + "pago_iniciar.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ codigo })
  });
  const datos = await respuesta.json().catch(() => ({}));
  if (!respuesta.ok || !datos.url || !datos.token) throw new Error(datos.error || "No pudimos abrir Webpay.");
  const formulario = document.createElement("form");
  formulario.method = "POST";
  formulario.action = datos.url;
  const campo = document.createElement("input");
  campo.type = "hidden";
  campo.name = "token_ws";
  campo.value = datos.token;
  formulario.append(campo);
  document.body.append(formulario);
  formulario.submit();
}
