<?php
// Imágenes de producto (solo administradora o ayudante).
//
// GET  api/admin_imagenes.php?producto_id=3            -> imágenes del producto
// POST api/admin_imagenes.php  (multipart: producto_id, imagen)   -> sube una imagen
// POST api/admin_imagenes.php  {action:"principal", id}           -> la marca como principal
// POST api/admin_imagenes.php  {action:"eliminar", id}            -> la borra
//
// El archivo subido NUNCA se guarda tal cual: se comprueba que sea una imagen de verdad, se
// vuelve a dibujar con GD (esto elimina cualquier código escondido y los datos EXIF) y se
// guarda con un nombre aleatorio. Así no se puede subir un .php disfrazado de foto.
require __DIR__ . '/_auth.php';
requerir_admin();

const MAX_BYTES = 2 * 1024 * 1024;   // 2 MB (E-05 del informe)
const MAX_LADO = 1600;               // px del lado más largo
const MAX_POR_PRODUCTO = 8;
const TIPOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

$carpeta = __DIR__ . '/../uploads/productos';

function producto_existe_img(PDO $pdo, int $id): bool {
    $c = $pdo->prepare('SELECT COUNT(*) FROM producto WHERE id = ? AND deleted_at IS NULL');
    $c->execute([$id]);
    return $c->fetchColumn() > 0;
}

function imagenes_de(PDO $pdo, int $productoId): array {
    $c = $pdo->prepare('SELECT id, url, es_principal, orden FROM imagen_producto WHERE producto_id = ? ORDER BY es_principal DESC, orden, id');
    $c->execute([$productoId]);
    $filas = $c->fetchAll();
    foreach ($filas as &$f) {
        $f['id'] = (int)$f['id'];
        $f['es_principal'] = (bool)$f['es_principal'];
        $f['orden'] = (int)$f['orden'];
        $f['url'] = url_publica($f['url']);
    }
    return $filas;
}

// Corrige la orientación de las fotos de celular (vienen "acostadas" y con un dato EXIF).
function corregir_orientacion(GdImage $img, string $ruta, string $mime): GdImage {
    if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) return $img;
    $exif = @exif_read_data($ruta);
    $o = (int)($exif['Orientation'] ?? 1);
    $giro = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
    if ($giro !== 0) {
        $girada = imagerotate($img, $giro, 0);
        if ($girada !== false) return $girada;
    }
    return $img;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $productoId = (int)($_GET['producto_id'] ?? 0);
    if (!producto_existe_img($pdo, $productoId)) responder(['error' => 'Producto no encontrado.'], 404);
    responder(imagenes_de($pdo, $productoId));
}

/* ---------- POST con archivo ---------- */
if (!empty($_FILES)) {
    $productoId = (int)($_POST['producto_id'] ?? 0);
    if (!producto_existe_img($pdo, $productoId)) responder(['error' => 'Producto no encontrado.'], 404);

    $archivo = $_FILES['imagen'] ?? null;
    if (!$archivo || $archivo['error'] === UPLOAD_ERR_NO_FILE) responder(['error' => 'Elige una imagen.'], 422);
    if (in_array($archivo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        responder(['error' => 'La imagen pesa demasiado (máximo 2 MB).'], 413);
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        responder(['error' => 'No se pudo recibir la imagen. Intenta de nuevo.'], 400);
    }
    if ($archivo['size'] > MAX_BYTES) responder(['error' => 'La imagen pesa demasiado (máximo 2 MB).'], 413);

    // El tipo se averigua mirando el CONTENIDO, no el nombre ni lo que diga el navegador.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
    if (!isset(TIPOS[$mime])) responder(['error' => 'Solo se aceptan imágenes JPG, PNG o WebP.'], 415);
    $medidas = @getimagesize($archivo['tmp_name']);
    if (!$medidas || $medidas[0] < 1 || $medidas[1] < 1 || $medidas[0] * $medidas[1] > 40000000) {
        responder(['error' => 'La imagen no es válida o es demasiado grande.'], 422);
    }

    $cuenta = $pdo->prepare('SELECT COUNT(*) FROM imagen_producto WHERE producto_id = ?');
    $cuenta->execute([$productoId]);
    $existentes = (int)$cuenta->fetchColumn();
    if ($existentes >= MAX_POR_PRODUCTO) {
        responder(['error' => 'Cada producto admite hasta ' . MAX_POR_PRODUCTO . ' imágenes.'], 409);
    }

    $origen = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($archivo['tmp_name']),
        'image/png'  => @imagecreatefrompng($archivo['tmp_name']),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($archivo['tmp_name']) : false,
    };
    if (!$origen) responder(['error' => 'No se pudo leer la imagen. Prueba con otra.'], 422);
    $origen = corregir_orientacion($origen, $archivo['tmp_name'], $mime);

    // Reducir si es muy grande (los celulares sacan fotos de 4000 px que harían lenta la tienda)
    $ancho = imagesx($origen);
    $alto = imagesy($origen);
    $mayor = max($ancho, $alto);
    if ($mayor > MAX_LADO) {
        $f = MAX_LADO / $mayor;
        $reducida = imagescale($origen, max(1, (int)round($ancho * $f)), max(1, (int)round($alto * $f)));
        if ($reducida !== false) $origen = $reducida;
    }

    if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true)) {
        throw new RuntimeException('No se pudo crear la carpeta de imágenes.');
    }
    $ext = TIPOS[$mime];

    // Nombre según el sistema de codificación del informe: slug del producto + número de orden
    // (ej. cuaderno-rosa-1.jpg). Si el archivo ya existiera, se agrega un sufijo para no pisarlo.
    $datosProd = $pdo->prepare('SELECT slug FROM producto WHERE id = ?');
    $datosProd->execute([$productoId]);
    $slugProd = (string)$datosProd->fetchColumn();
    $sigOrden = $pdo->prepare('SELECT COALESCE(MAX(orden), 0) + 1 FROM imagen_producto WHERE producto_id = ?');
    $sigOrden->execute([$productoId]);
    $numero = (int)$sigOrden->fetchColumn();
    $nombreArchivo = $slugProd . '-' . $numero . '.' . $ext;
    while (is_file($carpeta . '/' . $nombreArchivo)) {
        $nombreArchivo = $slugProd . '-' . $numero . '-' . bin2hex(random_bytes(2)) . '.' . $ext;
    }
    $destino = $carpeta . '/' . $nombreArchivo;

    $guardado = match ($ext) {
        'jpg'  => imagejpeg($origen, $destino, 85),
        'png'  => (function () use ($origen, $destino) { imagesavealpha($origen, true); return imagepng($origen, $destino, 6); })(),
        'webp' => imagewebp($origen, $destino, 85),
    };
    if (!$guardado) throw new RuntimeException('No se pudo guardar la imagen.');
    @chmod($destino, 0644);

    $pdo->beginTransaction();
    try {
        $orden = $pdo->prepare('SELECT COALESCE(MAX(orden), 0) + 1 FROM imagen_producto WHERE producto_id = ?');
        $orden->execute([$productoId]);
        $esPrincipal = $existentes === 0 ? 1 : 0;   // la primera foto es la principal
        $pdo->prepare('INSERT INTO imagen_producto (producto_id, url, es_principal, orden) VALUES (?, ?, ?, ?)')
            ->execute([$productoId, 'uploads/productos/' . $nombreArchivo, $esPrincipal, (int)$orden->fetchColumn()]);
        $nuevoId = (int)$pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        @unlink($destino);   // si falla la base, no deja el archivo huérfano
        throw $e;
    }
    responder(['ok' => true, 'id' => $nuevoId, 'url' => url_publica('uploads/productos/' . $nombreArchivo), 'es_principal' => (bool)$esPrincipal], 201);
}

/* ---------- POST con JSON: principal / eliminar ---------- */
$d = cuerpo_json();
$accion = $d['action'] ?? '';
$id = (int)($d['id'] ?? 0);

if (!in_array($accion, ['principal', 'eliminar'], true)) responder(['error' => 'Acción no válida.'], 400);

$buscarImagen = $pdo->prepare('SELECT producto_id, url, es_principal FROM imagen_producto WHERE id = ?');
$buscarImagen->execute([$id]);
$img = $buscarImagen->fetch();
if (!$img) responder(['error' => 'Imagen no encontrada.'], 404);
$productoId = (int)$img['producto_id'];

// La publicación y los cambios de fotos se serializan por producto.
$pdo->beginTransaction();
$buscarProducto = $pdo->prepare('SELECT activo FROM producto WHERE id = ? FOR UPDATE');
$buscarProducto->execute([$productoId]);
$activo = $buscarProducto->fetchColumn();
$buscarImagen->execute([$id]);
$img = $buscarImagen->fetch();
if (!$img) {
    $pdo->rollBack();
    responder(['error' => 'Imagen no encontrada.'], 404);
}

if ($accion === 'principal') {
    $pdo->prepare('UPDATE imagen_producto SET es_principal = 0 WHERE producto_id = ?')->execute([$productoId]);
    $pdo->prepare('UPDATE imagen_producto SET es_principal = 1 WHERE id = ?')->execute([$id]);
    $pdo->commit();
    responder(['ok' => true]);
}

if ($activo) {
    $cuenta = $pdo->prepare('SELECT COUNT(*) FROM imagen_producto WHERE producto_id = ?');
    $cuenta->execute([$productoId]);
    if ((int)$cuenta->fetchColumn() === 1) {
        $pdo->rollBack();
        responder(['error' => 'No puedes quitar la última foto de un producto publicado. Sube otra foto o despublica el producto primero.'], 409);
    }
}

$pdo->prepare('DELETE FROM imagen_producto WHERE id = ?')->execute([$id]);
if ($img['es_principal']) {
    // Si se borró la principal, la siguiente pasa a serlo
    $pdo->prepare(
        'UPDATE imagen_producto SET es_principal = 1
          WHERE id = (SELECT id FROM (SELECT id FROM imagen_producto WHERE producto_id = ? ORDER BY orden, id LIMIT 1) AS t)'
    )->execute([$productoId]);
}
$pdo->commit();

// Borra el archivo solo si está dentro de la carpeta de imágenes (nunca fuera de ella)
$ruta = realpath(__DIR__ . '/../' . $img['url']);
$base = realpath($carpeta);
if ($ruta && $base && str_starts_with($ruta, $base . DIRECTORY_SEPARATOR) && is_file($ruta)) {
    @unlink($ruta);
}
responder(['ok' => true]);
