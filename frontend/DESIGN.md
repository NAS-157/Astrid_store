---
name: Store Astrid
description: Catálogo de librería personalizable, impreso a pedido, que se pide por WhatsApp.
colors:
  ink: "#401527"
  ink-soft: "#694254"
  leaf: "#fffcfd"
  paper: "#fff4f7"
  butter: "#f7e5ad"
  rose: "#f6a9c5"
  rose-pale: "#fce0eb"
  mint: "#b7e8dc"
  berry: "#861c46"
  berry-deep: "#611131"
  hairline: "#dfb6c6"
  field: "#a26981"
typography:
  display:
    fontFamily: "Petrona, Georgia, serif"
    fontSize: "clamp(2.8rem, 3.65vw + 1rem, 5.4rem)"
    fontWeight: 500
    lineHeight: 1
    letterSpacing: "-0.04em"
  headline:
    fontFamily: "Petrona, Georgia, serif"
    fontSize: "clamp(1.65rem, 1.28rem + 1.4vw, 2.6rem)"
    fontWeight: 500
    lineHeight: 1.08
  body:
    fontFamily: "Montserrat, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.55
  control:
    fontFamily: "Montserrat, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 600
    lineHeight: 1.55
  label:
    fontFamily: "Sometype Mono, Courier New, monospace"
    fontSize: "0.8rem"
    fontWeight: 400
    lineHeight: 1.4
rounded:
  none: "0px"
  print: "6px"
  surface: "10px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "14px"
  lg: "24px"
  xl: "40px"
components:
  button-primary:
    backgroundColor: "{colors.berry}"
    textColor: "{colors.leaf}"
    rounded: "{rounded.print}"
    padding: "0.65rem 1rem"
    typography: "{typography.body}"
  button-primary-hover:
    backgroundColor: "{colors.berry-deep}"
    textColor: "{colors.leaf}"
  status-mark:
    backgroundColor: "transparent"
    textColor: "{colors.ink-soft}"
    rounded: "{rounded.print}"
    padding: "2px 6px 3px"
    typography: "{typography.label}"
  text-field:
    backgroundColor: "{colors.leaf}"
    textColor: "{colors.ink}"
    rounded: "{rounded.print}"
    padding: "0.55rem 0.7rem"
  offer-panel:
    backgroundColor: "{colors.mint}"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
    padding: "clamp(18px, 4vw, 26px)"
---

# Design System: Store Astrid

## Aplicación en el front activo

La portada toma la paleta de la publicación de Astrid: un pliego rosa claro, un lomo rosa chicle y una ilustración sobre frambuesa. Flores, corazones y destellos dibujados forman un tapizado suave sobre el fondo de las páginas públicas. Las superficies de producto y los campos conservan su fondo liso. El catálogo conserva las filas abiertas y usa fondos rosa, menta y amarillo suave para distinguir sus dibujos.

- **Color:** el frambuesa `#861c46` identifica las acciones y el foco; los planos rosa claro dejan aire alrededor de ellas. La menta `#b7e8dc` distingue los filtros activos y el bloque de pedido; el amarillo `#f7e5ad` se reserva para dibujos y estados. Los valores en uso están en `styles.css`.
- **Tipografía:** Petrona para encabezados y marca, Montserrat para lectura y controles, Sometype Mono para precios, conteos y estados.
- **Interacción:** controles de al menos 44 px de alto, contorno visible al navegar con teclado y confirmación táctil breve al pulsar. El movimiento respeta `prefers-reduced-motion`.
- **Administración:** misma tipografía y colores. Los indicadores, filtros y filas priorizan la lectura rápida con separadores y estados escritos.

La propuesta original se conserva a continuación como referencia conceptual. Su campo de previsualización de nombre y otras funciones propuestas no describen las pantallas activas.

## Propuesta anterior

**Creative North Star: "Coser a la vista"**

La tienda es un cuaderno abierto y su lomo es la columna que ordena todo. No hay tarjetas flotando sobre un fondo pastel: hay hojas de papel crema, una costura verde con hilo rosa, cabezadas al inicio y al final, folios impresos y filetes de un píxel. La personalización se prueba en la propia página: quien escribe su nombre lo ve imprimirse sobre la línea de la tapa antes de pedir.

El mundo es material y honesto. La profundidad no viene de sombras sino de hojas apiladas y de la tela del lomo. Montserrat se usa en el texto general, Pacifico en los títulos y Sometype Mono en los rótulos. El rosa y el verde son tela de encuadernación, no acentos de interfaz: aparecen en el lomo, en las cabezadas, en el botón y en el panel de cierre, nunca como color de texto decorativo.

El contenido que falta se marca, no se rellena: «por encargo», «precios en preparación», «fotos reales en camino». Cada categoría se puede consultar, ninguna se puede comprar todavía.

**Key Characteristics:**
- Lomo central (escritorio) o al canto izquierdo (móvil) como eje de composición.
- Papel crema a la izquierda, papel más claro a la derecha; sin sombras.
- Filetes, folios y marcas mono en mayúsculas como única señalización.
- Botones como bloques de tela con borde de tinta; el hover los convierte en tinta.
- Ninguna foto de producto inventada: solo dibujos de línea de un solo trazo.

## Colors

Paleta de papelería: tintas cálidas sobre papel crema, con dos telas de encuadernación y un hilo rosa que nunca se usa para texto pequeño.

### Primary

- **Tinta de imprenta** (#2b2620): texto principal, bordes de botones y paneles, numeración de pasos. Es el color de todo lo que se lee.
- **Tela rosa** (#e7b3bf): fondo del botón principal y de las cabezadas. Nunca es color de texto sobre papel.
- **Tela verde** (#b3cdaf): lomo del cuaderno y panel de cierre. La costura siempre es verde, con hilo rosa encima.

### Neutral

- **Papel izquierdo** (#f4ecdf): hoja del recto en escritorio y fondo de la página de portada.
- **Papel derecho** (#faf5ea): hoja del verso y fondo del cuaderno.
- **Mesa** (#e6dbc7): fondo exterior, detrás de las hojas apiladas.
- **Tinta suave** (#5b5349): texto secundario sobre papel. No se usa gris: es tinta al 70 % de cuerpo, siempre cálida.
- **Tinta tenue** (#6f665c): únicamente el placeholder del campo de nombre.
- **Hilo profundo** (#9c4a5e): subrayados, estados hover y filetes activos. Es el único rosa admitido como texto, y solo en palabras grandes o en subrayados.
- **Filete** (rgba(43, 38, 32, 0.22)): todas las reglas de 1 px que separan filas y secciones.

### Named Rules

**The Tela No Es Texto Rule.** El rosa y el verde de tela no se usan como color de texto ni como fondo de bloques de lectura; solo visten lomo, botón y panel de cierre.

**The Tinta Cálida Rule.** No hay grises neutros. Todo texto secundario se deriva de la tinta (#2b2620) y conserva su calidez.

## Typography

**Display Font:** Pacifico (cursiva)
**Body Font:** Montserrat (sans-serif)
**Label/Mono Font:** Sometype Mono (con Courier New, monospace)

**Character:** Pacifico aporta un gesto manuscrito a los titulares; Montserrat da claridad al texto general y Sometype Mono conserva el carácter de imprenta en folios, estados y enlaces.

### Hierarchy

- **Display** (500, clamp 2rem–3.1rem, 1.03, −0.022em): titular de portada, máximo tres líneas en móvil. La palabra «impreso» va en itálica 400 y tinta de hilo.
- **Headline** (500, clamp 1.55rem–2.3rem, 1.07, −0.015em): títulos de pliego («Cinco líneas, ninguna en stock», «Tres mensajes y queda andando»).
- **Title** (600, 1.2rem, 1.2): nombre de cada categoría en el catálogo.
- **Body** (400, 16–17px, 1.55, máx. 58ch): descripciones y texto corrido. Las descripciones de categoría bajan a 0.91rem y máx. 40ch.
- **Label** (400, 11px, 1.5, tracking 0.06–0.12em, mayúsculas): folios, marcas de estado, «Consultar», sub-labels de botón y rótulos de campo.

### Named Rules

**The Una Sola Voz Rule.** Montserrat para leer, Pacifico para títulos y Sometype Mono para rotular.

**The Nombre Impreso Rule.** El campo de nombre se compone en Montserrat a 1.45–1.9rem, como si ya estuviera impreso en la tapa; no es un input de formulario convencional.

## Layout

Móvil: una sola columna de papel con un lomo de 26 px al canto izquierdo (18 px bajo 360 px). Cada pliego tiene su folio con filete, y las hojas se apilan: la portada y el catálogo son pliegos distintos, no secciones de una landing.

Desde 620 px el cuaderno se limita a 760 px y se centra, con padding lateral fluido. Desde 900 px se abre en dos páginas iguales separadas por un lomo de 54 px: `1fr 54px 1fr`. La portada tiene mínimo 620 px de alto para que el lomo se lea como objeto. El último pliego es una hoja ancha a dos columnas: pasos a la izquierda, panel de cierre a la derecha, pie a todo el ancho.

Ritmo: 22–34 px de padding vertical en móvil, 34–52 px en escritorio; separación entre bloques de 14–30 px; más aire arriba de un titular que debajo. El cuerpo nunca pasa de 58ch.

## Elevation & Depth

**Sin sombras.** La profundidad se hace por superposición de papel: dos hojas desplazadas 4–9 px detrás del cuaderno, con filete de tinta; el lomo tiene una gradiente lateral suave que simula la curvatura de la tela. Ningún `box-shadow` decora la página.

### Named Rules

**The Papel Apilado Rule.** Si algo necesita separarse del fondo, se agrega una hoja o un filete; nunca una sombra.

## Shapes

Todo es rectangular y de esquina viva (0 px), con dos excepciones de 2 px: el marco de la foto de Instagram y el botón. Los bordes son de 1 px de tinta al 22 %, salvo los bordes activos (botón, panel de cierre) que usan tinta plena. El panel de cierre lleva un segundo filete discontinuo interior de 5 px de inset, como una costura. La cabezada es una banda de 11 px de tela trenzada en los extremos del lomo.

## Components

### Buttons

- **Shape:** bloque rectangular sin radio (0 px), borde de 1 px de tinta, textura de tela.
- **Primary:** fondo tela rosa, texto tinta, padding 13/18/14, etiqueta Montserrat 600 1.04rem y sub-rótulo mono 11 px al 85 % de opacidad. Ancho completo en móvil; se ajusta al contenido desde 620 px.
- **Hover / Focus:** el fondo pasa a tinta plena y el texto a papel derecho en 220 ms; foco con outline de 2 px en hilo profundo y offset 3 px. `:active` oscurece a #1f1a15.

### Chips (marcas de estado)

- **Style:** fondo transparente, borde discontinuo de 1 px al 36 % de tinta, texto mono 11 px en tinta suave, mayúsculas con tracking 0.06em.

### Cards / Containers

No hay tarjetas. Las filas del catálogo son filas de papel separadas por filetes de 1 px: dibujo de línea de 52–56 px, nombre, descripción, estado y enlace «Consultar» alineado a la derecha. El hover tiñe el dibujo de hilo profundo, no la fila.

### Inputs / Fields

- **Style:** sin caja; label mono arriba, línea de tinta de 1 px abajo, texto Montserrat grande, placeholder en itálica y tinta tenue.
- **Focus:** la línea se redibuja en hilo profundo de 2 px, de izquierda a derecha, en 450 ms; al salir, la línea queda dibujada si hay nombre.
- **Error / Disabled:** no aplica; el campo es opcional y no bloquea el pedido.

### Navigation

El sumario de la portada son filas con línea de puntos de imprenta entre la categoría y el folio. Hover y foco cambian el texto a hilo profundo. El enlace «Saltar al catálogo» es la única navegación permanente y aparece solo con foco de teclado.

### Marca de Instagram

El cierre incluye la marca de la tienda junto al usuario `@store.astrd`: foto de 44×44 px con marco de papel de 2 px y borde de tinta al 22 %, rótulo mono «Instagram» arriba y el usuario con subrayado que aparece en hover/foco. Es el único raster de la página y el único enlace externo además de WhatsApp.

**Procedencia del raster:** `assets/789370733_18108718874130169_8536549037725490029_n.jpg` — avatar del perfil de Instagram de Store Astrid, JPG 150×150, entregado por la dueña; se publica a 44×44 px (máx. 1,4× del original en pantallas 3×). No existe archivo vectorial ni versión monocroma.

## Do's and Don'ts

### Do:

- **Do** mantener el lomo como eje: verde con hilo rosa, 26 px en móvil y 54 px en escritorio.
- **Do** usar filetes de 1 px y hojas apiladas para separar; la profundidad es papel.
- **Do** rotular con Sometype Mono en mayúsculas y tracking 0.06–0.12em, nunca bajo 11 px.
- **Do** dejar que el botón se vuelva tinta en hover: es el único cambio de estado de color grande de la página.
- **Do** marcar lo que falta con una marca impresa («por encargo», «precios en preparación») en vez de rellenarlo.

### Don't:

- **Don't** agregar sombras, halos ni degradados decorativos; el papel no flota.
- **Don't** usar rosa o verde de tela como color de texto sobre papel.
- **Don't** convertir las filas del catálogo en tarjetas ni en una grilla de cards iguales.
- **Don't** inventar fotos de producto, precios, reseñas o testimonios; el catálogo es honesto por diseño.
- **Don't** reemplazar la foto de Instagram por un ícono genérico de red social: la marca de la tienda es el raster.
