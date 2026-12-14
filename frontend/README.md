# Store Astrid - Frontend

Esta copia combina el diseño responsivo de Store Astrid con las funciones de `Astrid_store-rafix_version`. Usa su API PHP para el catálogo, los destacados, los pedidos y la administración. `frontend/` y `backend/` deben quedar lado a lado en el mismo dominio.

| Archivo | Qué hace |
|---|---|
| `config.js` | Dirección de la API (`API = "../backend/api/"`) y enlaces de WhatsApp/Instagram tomados de la configuración del sitio |
| `index.html`, `app.js`, `styles.css` | Inicio, menú de categorías y filtros |
| `catalogo.html`, `catalogo.js` | Catálogo y fichas de Inicio; filtros por categorías múltiples y acciones de compra o WhatsApp según la modalidad |
| `carrito.html`, `carrito.js`, `checkout.js`, `carrito.css` | Carrito (en el navegador), formulario del pedido, pago por transferencia o Webpay |
| `pago_resultado.html`, `pago_resultado.js` | Página a la que vuelve la clienta desde Webpay (aprobado, rechazado, cancelado o error) |
| `admin.html`, `admin.js`, `admin.css` | Panel de la dueña: pedidos, productos con fotos, categorías y datos del sitio |

Notas:
- Para probarla completa, configura PHP y MySQL/MariaDB siguiendo el [README del backend](../backend/README.md). En XAMPP, coloca `Astrid_store-integrada/` en `htdocs/` y entra a `http://localhost/Astrid_store-integrada/frontend/`. El panel se abre en `frontend/admin.html`.
- Un despliegue estático en Vercel no ejecuta el backend PHP de esta copia. Sin la API, Inicio y Catálogo muestran tarjetas de referencia y no se pueden generar pedidos.
- El carrito de esta versión usa los IDs reales del catálogo. No importa los artículos ni los datos de la demo.
- Si el hosting cambia la estructura de carpetas, solo hay que corregir la constante `API` en `config.js`.
