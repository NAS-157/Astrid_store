---
Link del vercel: https://astridnoreact.vercel.app/
---

# Store Astrid — Frontend

Sitio en HTML/CSS/JS sin framework. Se conecta al backend (`../backend/api/`): `frontend/` y `backend/` deben quedar lado a lado en el mismo dominio.

| Archivo | Qué hace |
|---|---|
| `config.js` | Dirección de la API (`API = "../backend/api/"`) y enlaces de WhatsApp/Instagram tomados de la configuración del sitio |
| `index.html`, `app.js`, `styles.css` | Inicio, menú de categorías y filtros |
| `catalogo.html`, `catalogo.js` | Catálogo leído desde la API; botón de carrito o de WhatsApp según la modalidad del producto |
| `carrito.html`, `carrito.js`, `checkout.js`, `carrito.css` | Carrito (en el navegador), formulario del pedido, pago por transferencia o Webpay |
| `pago_resultado.html`, `pago_resultado.js` | Página a la que vuelve la clienta desde Webpay (aprobado, rechazado, cancelado o error) |
| `admin.html`, `admin.js`, `admin.css` | Panel de la dueña: pedidos, productos con fotos, categorías y datos del sitio |

Notas:
- Vercel solo publica esta carpeta: sin el backend al lado, el catálogo y el panel no cargan. Para probar todo hace falta XAMPP u otro servidor con PHP (ver `../backend/README.md`).
- Si el hosting cambia la estructura de carpetas, solo hay que corregir la constante `API` en `config.js`.
