# Store Astrid — Base de datos y conexión con el catálogo

Este paquete trae la base de datos de la tienda (MySQL) y lo mínimo para que el catálogo
muestre los productos **desde la base** en vez de tenerlos escritos a mano en el HTML.

**Qué incluye**

| Archivo | Para qué sirve |
|---|---|
| `database/schema.sql` | Crea las 13 tablas y carga datos de prueba (8 productos, categorías, métodos de pago y envío). Para trabajar en local. |
| `database/schema_hosting.sql` | Lo mismo pero **sin datos de prueba** y sin crear la base. Para el hosting. |
| `config.php` | Abre la conexión a la base leyendo los datos del archivo `.env`. |
| `.env.example` | Plantilla de configuración. Se copia como `.env`. |
| `.htaccess` | Impide que alguien abra `.env` o los `.sql` desde el navegador. |
| `api/productos.php` | Entrega los productos publicados en formato JSON. |
| `api/info_publica.php` | Entrega WhatsApp, formas de envío y de pago activas. |
| `catalogo.js` | Dibuja las tarjetas del catálogo con lo que entrega la API. |
| `app.js` | Es el `app.js` del proyecto con un pequeño cambio (explicado en el paso 5). |

**Requisitos:** XAMPP (Apache + MySQL) con PHP 8.0 o superior. XAMPP ya trae las extensiones
necesarias (`pdo_mysql` y `mbstring`).

---

## Paso a paso

### 1. Copiar los archivos
Copia el contenido de este paquete dentro de la carpeta del proyecto, en `C:\xampp\htdocs\...`,
al lado de `index.html` y `catalogo.html`. Deben quedar así:

```
tu_proyecto/
├── index.html, catalogo.html, styles.css ...
├── app.js            (reemplaza al que tenías)
├── catalogo.js       (nuevo)
├── config.php        (nuevo)
├── .env.example      (nuevo)
├── .htaccess         (nuevo)
├── api/
│   ├── productos.php
│   └── info_publica.php
└── database/
    ├── schema.sql
    └── schema_hosting.sql
```

### 2. Crear el archivo `.env`
Copia `.env.example` y llámalo exactamente `.env` (con punto, sin `.txt`). En XAMPP queda así:

```
APP_ENV=desarrollo
DB_HOST=localhost
DB_NAME=store_astrid
DB_USER=root
DB_PASS=
```

> El `.env` tiene datos privados: **no lo subas a GitHub ni lo mandes por chat**. Agrega `.env` a tu `.gitignore`.

### 3. Importar la base de datos
1. Enciende **Apache** y **MySQL** en el panel de XAMPP.
2. Abre `http://localhost/phpmyadmin`.
3. Pestaña **Importar** (sin seleccionar ninguna base) → elige `database/schema.sql` → **Importar**.
4. A la izquierda debe aparecer la base `store_astrid` con **13 tablas**.

### 4. Probar que funciona
Abre en el navegador (ajusta la ruta a tu carpeta):

```
http://localhost/tu_proyecto/api/productos.php
```

Debe mostrar un texto con llaves (JSON) con **6 productos**. Los 2 restantes están como borrador
y no se muestran: es lo esperado.

### 5. Conectar el catálogo
En `catalogo.html`:

1. Dentro de `<div class="productos" id="productos">` **borra todos los `<article>`** que estaban escritos a mano. El div queda vacío.
2. Al final, antes de `</body>`, deja los scripts en este orden:
   ```html
   <script src="app.js"></script>
   <script src="catalogo.js"></script>
   ```

Abre `http://localhost/tu_proyecto/catalogo.html`: deben aparecer los 6 productos leídos desde la base.

> **Sobre `app.js`:** el cambio es que ahora vuelve a leer las tarjetas cuando `catalogo.js` termina
> de dibujarlas (evento `catalogo:listo`). Sin eso, los filtros del menú no encontrarían los productos.
> Si ya modificaste tu `app.js`, copia solo ese bloque final.

---

## Cómo está organizada la base

```mermaid
erDiagram
  rol ||--o{ usuario : tiene
  producto ||--o{ producto_categoria : "está en"
  categoria ||--o{ producto_categoria : agrupa
  producto ||--o{ imagen_producto : tiene
  usuario ||--o{ pedido : hace
  estado_pedido ||--o{ pedido : "en estado"
  metodo_envio ||--o{ pedido : usa
  pedido ||--|{ detalle_pedido : contiene
  producto ||--o{ detalle_pedido : "se vende en"
  pedido ||--o{ pago : "se paga con"
  metodo_pago ||--o{ pago : usa
```

| Tabla | Qué guarda |
|---|---|
| `producto` | Nombre, descripción, precio, `modalidad`, si está publicado (`activo`), si es recomendado (`destacado`) y `deleted_at` (borrado lógico). |
| `categoria` | Cuadernos, Agendas, Tazas, etc. Se relacionan con los productos por `producto_categoria`. |
| `imagen_producto` | Fotos de cada producto (la principal y su orden). |
| `usuario`, `rol` | Cuentas del panel de administración (administrador, ayudante, comprador). |
| `pedido` | Un pedido: código `SA-2026-0001`, datos de contacto, entrega, estado y total. |
| `detalle_pedido` | Los productos de cada pedido, con el **precio de ese día** (`precio_unitario`). |
| `pago` | El pago de un pedido: método, monto, estado y el id de Webpay cuando exista. |
| `estado_pedido`, `metodo_envio`, `metodo_pago` | Listas fijas que se pueden activar o desactivar. |
| `configuracion` | Datos sueltos: número de WhatsApp, Instagram y datos para transferencias. |

### Reglas que conviene respetar

- **Los precios los decide el servidor.** El navegador nunca manda precios ni totales; solo ids y cantidades. Así nadie puede cambiar el precio antes de pagar.
- **`modalidad`**: `compra` (carrito y pago en línea), `cotizacion` (personalizado, se conversa por WhatsApp y **no** se paga por la web) o `ambas`.
- **Borrado lógico**: para "eliminar" un producto se rellena `deleted_at`; no se hace `DELETE`. Así los pedidos antiguos siguen mostrando su producto.
- **Montos en pesos chilenos como número entero** (8990, no 8.990,00).
- **Todas las consultas usan PDO con parámetros** (`?`). No armes SQL pegando texto del usuario.
- **Los textos se insertan en la página con `textContent`**, no con `innerHTML`, para evitar inyección de HTML.

## Para el hosting
1. Crea la base y el usuario MySQL desde el panel del hosting.
2. En phpMyAdmin selecciona esa base e importa `database/schema_hosting.sql`.
3. Crea el `.env` en el servidor con los datos que entregó el hosting y `APP_ENV=produccion`.
4. No subas la carpeta `database/` ni el `.env` local.

## Problemas comunes

| Síntoma | Causa probable |
|---|---|
| "Falta el archivo .env" | El archivo se llama `.env.txt` o está en otra carpeta. |
| `Access denied for user` / `Unknown database` | `DB_USER`, `DB_PASS` o `DB_NAME` del `.env` no coinciden con la base. |
| `api/productos.php` devuelve `{"error": ...}` | Mira el log de errores de Apache (`xampp/apache/logs/error.log`). |
| El catálogo se queda en "Cargando..." | Abriste el HTML con doble clic: debe abrirse con `http://localhost/...`. |
| Tildes o ñ se ven mal | Importa el `.sql` con codificación UTF-8 (el archivo ya fuerza `utf8mb4`). |

## Lo que este paquete **no** incluye
Panel de administración con login, carrito, checkout y pedidos. Existen en el proyecto completo y
usan esta misma base; si hacen falta, se agregan encima de esto sin cambiar las tablas.
