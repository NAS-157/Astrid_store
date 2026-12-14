// Dirección de la API del backend, relativa a esta carpeta (frontend/ y backend/ van lado a lado).
// Si el hosting cambia la estructura, solo hay que corregir esta línea.
const API = "../backend/api/";

async function obtenerInfoPublica() {
  const respuesta = await fetch(API + "info_publica.php");
  if (!respuesta.ok) throw new Error("No pudimos cargar la configuración de la tienda.");
  return respuesta.json();
}
