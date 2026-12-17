# Store Astrid — Backend

PHP 8.2+ (sin framework) + MySQL/MariaDB + Webpay Plus (SDK oficial de Transbank).
Todo el backend está en esta carpeta; el front vive en `../frontend`.

## Qué hace

| Área | Archivos |
|---|---|
| Catálogo público | `api/productos.php`, `api/categorias.php`, `api/info_publica.php` |
| Compra | `api/pedido_crear.php` (carrito → pedido), `api/pago_iniciar.php` y `api/pago_retorno.php` (Webpay Plus) |
| Panel (con login) | `api/login.php`, `logout.php`, `sesion.php`, `admin_productos.php`, `admin_categorias.php`, `admin_pedidos.php`, `admin_imagenes.php`, `admin_configuracion.php` |
| Interno | `config.php` (conexión), `api/_auth.php` (sesión, CSRF), `lib/webpay.php` (capa sobre el SDK) |
| Base de datos | `database/schema.sql` (local, con datos de prueba), `schema_hosting.sql` (hosting, sin datos de prueba) |

## Instalar en local (XAMPP / Laragon)

1. **Carpetas.** Pon el proyecto en `htdocs/store_astrid/` de modo que queden `htdocs/store_astrid/backend` y `htdocs/store_astrid/frontend`.
2. **Base de datos.** Enciende Apache y MySQL → `http://localhost/phpmyadmin` → pestaña **Importar** (sin elegir base) → `backend/database/schema.sql`. Deben aparecer 13 tablas.
   Si actualizas una base existente, aplica solo las migraciones que le falten, en orden: `database/migracion_02_webpay.sql`, `database/migracion_03_alinear_informe.sql`, `database/migracion_rf04.sql` y `database/migracion_rut_despacho.sql`. Aplica las migraciones antes de sustituir los archivos PHP.
3. **Configuración.** Copia `.env.example` como `.env` y revisa los datos (en XAMPP: usuario `root`, sin contraseña). **No subas `.env` a GitHub.**
4. **Dependencias** (necesarias para Webpay). En una terminal dentro de `backend`:
   ```
   composer install
   ```
   Requiere PHP 8.2 o superior y la extensión `gd` (viene activada en XAMPP). Comprueba tu versión con `php -v`.
5. **Cuenta de administradora.** Abre `http://localhost/store_astrid/backend/setup_admin.php`, crea la cuenta (contraseña de 10+ caracteres) y **borra ese archivo** después.
6. **Probar.** `http://localhost/store_astrid/backend/api/productos.php` debe mostrar un JSON con 6 productos.
7. **Datos reales.** Cambia el WhatsApp y el Instagram de Astrid desde el panel (endpoint `admin_configuracion.php`) o en la tabla `configuracion` (claves `whatsapp_url` e `instagram_url`): hoy tienen valores de ejemplo. Los datos bancarios para transferir los envía la dueña por WhatsApp (CU-08), el sitio no los guarda.

### Activar Webpay Plus
Solo cuando `composer install` ya se ejecutó: importa `database/activar_webpay.sql`. Con `WEBPAY_ENV=integracion` se usan las credenciales públicas de prueba de Transbank (no se cobra dinero). Las tarjetas de prueba están en la documentación de Transbank Developers (busca «tarjetas de prueba»).
Para producción: `WEBPAY_ENV=produccion` + `WEBPAY_COMMERCE_CODE` y `WEBPAY_API_KEY` entregados por Transbank, y HTTPS en el sitio.

## Contrato de la API (para conectar el front)

Todas las respuestas son JSON. Las rutas del panel exigen sesión y, en POST, la cabecera `X-CSRF-Token` (el token lo entregan `login.php` y `sesion.php`).

**Públicas**
| Método y ruta | Cuerpo | Respuesta |
|---|---|---|
| `GET api/productos.php[?destacados=1]` | — | lista de productos: `id, nombre, slug, descripcion, precio, modalidad, destacado, categoria, imagen` |
| `GET api/info_publica.php` | — | `whatsapp` (solo dígitos), `whatsapp_url`, `instagram_url`, `envios[]`, `pagos[]` |
| `GET api/categorias.php` | — | categorías activas: `id, nombre, slug` |
| `POST api/pedido_crear.php` | `items:[{id,cantidad}], nombre, email, telefono, metodo_envio_id, metodo_pago_id`; para despacho: `direccion, comuna, rut_despacho` | `201 {codigo, total, es_pasarela, whatsapp}` |
| `POST api/pago_iniciar.php` | `{codigo}` | `{url, token}` → el front debe enviar a la clienta a `url` con un **formulario POST** con el campo oculto `token_ws = token` |
| `GET/POST api/pago_retorno.php` | lo envía Transbank | redirige (303) a `frontend/pago_resultado.html?codigo=SA-…&resultado=aprobado\|rechazado\|cancelado\|error` |

**Panel**
| Método y ruta | Descripción |
|---|---|
| `POST api/login.php` `{email,password}` · `GET api/sesion.php` · `POST api/logout.php` | sesión |
| `GET/POST api/admin_productos.php` | listar; acciones `crear` (queda como borrador), `editar`, `estado` (publicar exige ≥ 1 imagen), `eliminar`. Categorías: `categorias:[ids]` (también acepta `categoria_id`) |
| `GET/POST api/admin_categorias.php` | listar; acciones `crear`, `editar` (`nombre`, `activa`), `eliminar` |
| `GET/POST api/admin_configuracion.php` | ver y `guardar` `whatsapp_url` (`https://wa.me/569XXXXXXXX`) e `instagram_url` |
| `GET api/admin_pedidos.php?estado=&q=&pagina=&por_pagina=` | lista de pedidos + `conteos` por estado |
| `GET api/admin_pedidos.php?id=N` | detalle: contacto, productos, pagos, `transiciones` posibles, `puede_confirmar_pago` |
| `POST api/admin_pedidos.php` | `{action:"confirmar_pago", id}` · `{action:"rechazar_pago", id}` · `{action:"cambiar_estado", id, estado}` |
| `GET api/admin_imagenes.php?producto_id=N` | imágenes del producto |
| `POST api/admin_imagenes.php` | subir: `multipart/form-data` con `producto_id` e `imagen` · o JSON `{action:"principal"\|"eliminar", id}` |

Estados del pedido (los del informe) y pasos permitidos: `pendiente_pago → pagado → en_produccion → enviado → entregado`; desde `en_produccion` también se puede pasar directo a `entregado` (retiro en feria), y se puede `anulado` desde cualquier estado antes de entregar. `pagado` solo se alcanza confirmando el pago (transferencia) o con la aprobación de Webpay. Rechazar una transferencia deja el pago como `rechazado` y el pedido sigue `pendiente_pago`.

### Validaciones (especificaciones E-04, E-05 y E-07 del informe)
- **Checkout (E-04):** nombre 2–100 letras; teléfono móvil chileno (9 dígitos que empiezan con 9, con o sin +56; se guarda como `+569XXXXXXXX`); dirección ≤ 255 y comuna ≤ 80 caracteres.
- **Producto (E-05):** nombre 2–150; descripción ≤ 1.000; precio entero > 0 (solo un producto «por cotización» puede costar 0); 1 a 10 categorías activas; imágenes JPG/PNG/WebP de hasta 2 MB; para publicar hace falta al menos una imagen.
- **Categoría (E-07):** nombre 2–80 sin repetirse; campo `activa`.

## Reglas de seguridad implementadas
- Contraseñas con `password_hash`; sesión con cookie `HttpOnly`, `SameSite=Lax` y `Secure` bajo HTTPS; token CSRF en todo POST del panel.
- Todas las consultas son preparadas (PDO). El navegador solo envía ids y cantidades: **precios y totales los calcula el servidor**.
- El resultado de Webpay se decide confirmando con Transbank; se verifica el monto y la orden. El navegador que creó el pedido consulta el estado y puede reintentar si el pago fue rechazado o cancelado.
- Imágenes: se valida el contenido real, se redibujan con GD (elimina código escondido), se limitan a 2 MB y 1600 px, y se nombran `slug-orden.ext` (ej. `cuaderno-rosa-1.jpg`). `uploads/` no ejecuta PHP.
- `.htaccess` impide abrir `.env`, `.sql`, `config.php`, `composer.json`; `lib/`, `database/` y `tests/` están bloqueadas.

## Pruebas automáticas
`bash tests/correr_pruebas.sh` (necesita MariaDB/MySQL con usuario root sin clave por socket y PHP en la terminal). Recrea la base, levanta el backend con un **simulador de Webpay** y corre ~130 comprobaciones, incluidas todas las validaciones del informe: login, CSRF, productos, imágenes (incluye archivos maliciosos), pedidos, panel y todos los caminos de Webpay (aprobado, rechazado, reintento, anulado, tiempo agotado, token falso, monto distinto). **Esas pruebas no llaman a Transbank**: el pago real hay que probarlo con las credenciales de integración.

## Pendiente / a tener en cuenta
- Probar Webpay de punta a punta en integración (formulario de Transbank + tarjeta de prueba).
- Para publicar: HTTPS, `APP_ENV=produccion`, `APP_URL` con el dominio real, borrar `setup_admin.php`, no subir `tests/`.
- Los pedidos pendientes que no se pagan se cancelan a mano desde el panel (no hay anulación automática, según el informe).
- `upload_max_filesize` del hosting debe ser de al menos 2 MB.
