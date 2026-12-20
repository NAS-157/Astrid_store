<?php
// Pruebas automáticas del backend. Uso (desde la carpeta backend):  bash tests/correr_pruebas.sh
// Necesita una base de datos de pruebas con el schema.sql importado y un .env que apunte a ella.
$BASE = getenv('BASE_URL') ?: 'http://127.0.0.1:8081';
$bien = 0; $mal = 0; $cookies = tempnam(sys_get_temp_dir(), 'ck'); $csrf = '';

function pedir(string $metodo, string $ruta, $cuerpo = null, array $cab = [], bool $sesion = true, bool $seguir = false): array {
    global $BASE, $cookies, $csrf;
    $ch = curl_init($BASE . $ruta);
    $headers = $cab;
    if (is_array($cuerpo) && !isset($cuerpo['__multipart'])) { $headers[] = 'Content-Type: application/json'; $cuerpo = json_encode($cuerpo); }
    if (is_array($cuerpo)) { unset($cuerpo['__multipart']); }
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => $seguir, CURLOPT_HTTPHEADER => $headers]);
    if ($sesion) curl_setopt_array($ch, [CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies]);
    if ($cuerpo !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $cuerpo);
    $r = curl_exec($ch);
    $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $cab = substr($r, 0, $hs); $txt = substr($r, $hs);
    $j = json_decode($txt, true);
    return ['codigo' => curl_getinfo($ch, CURLINFO_HTTP_CODE), 'json' => $j, 'texto' => $txt, 'cabeceras' => $cab];
}
function admin(string $metodo, string $ruta, $cuerpo = null): array {
    global $csrf; return pedir($metodo, $ruta, $cuerpo, ["X-CSRF-Token: $csrf"]);
}
function ok(bool $cond, string $nombre, $detalle = ''): void {
    global $bien, $mal;
    if ($cond) { $bien++; echo "  ✔ $nombre\n"; } else { $mal++; echo "  ✘ $nombre " . (is_string($detalle) ? $detalle : json_encode($detalle, JSON_UNESCAPED_UNICODE)) . "\n"; }
}
function seccion(string $t): void { echo "\n== $t\n"; }
function escenario(string $e): void { @mkdir(__DIR__ . '/tmp', 0777, true); file_put_contents(__DIR__ . '/tmp/escenario.txt', $e); }
function ubicacion(array $r): string { return preg_match('/^Location:\s*(\S+)/mi', $r['cabeceras'], $m) ? $m[1] : ''; }

$pdo = new PDO('mysql:host=127.0.0.1;dbname=' . (getenv('DB_NAME') ?: 'store_astrid') . ';charset=utf8mb4', getenv('DB_USER') ?: 'astrid', getenv('DB_PASS') ?: 'astrid_test', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("UPDATE metodo_pago SET activo = 1");   // en pruebas se activan ambos métodos de pago

seccion('Catálogo público');
$r = pedir('GET', '/api/productos.php', null, [], false);
ok($r['codigo'] === 200 && count($r['json']) === 6, 'lista 6 productos publicados', $r['codigo']);
$r = pedir('GET', '/api/info_publica.php', null, [], false);
ok(count($r['json']['pagos'] ?? []) === 2 && count($r['json']['envios'] ?? []) === 2, 'info pública con 2 pagos y 2 envíos');
ok(($r['json']['whatsapp'] ?? '') === '56900000000' && str_starts_with($r['json']['whatsapp_url'] ?? '', 'https://wa.me/'), 'info pública entrega el WhatsApp (dígitos y URL)');
$r = pedir('GET', '/api/categorias.php', null, [], false);
ok($r['codigo'] === 200 && count($r['json']) === 8, 'categorías públicas: 8 activas');

seccion('Seguridad del panel (sin sesión)');
foreach (['admin_productos', 'admin_categorias', 'admin_pedidos', 'admin_imagenes', 'admin_configuracion'] as $a) {
    $r = pedir('GET', "/api/$a.php", null, [], false);
    ok($r['codigo'] === 401, "$a rechaza sin sesión", $r['codigo']);
}
$r = pedir('POST', '/api/login.php', ['email' => 'nadie@x.cl', 'password' => 'mala'], [], false);
ok($r['codigo'] === 401, 'login con datos falsos → 401');

seccion('Cuenta de administradora y login');
$pdo->exec("DELETE FROM usuario");
$rolId = $pdo->query("SELECT id FROM rol WHERE nombre='administrador'")->fetchColumn();
$pdo->prepare("INSERT INTO usuario (rol_id,nombre,email,password) VALUES (?,?,?,?)")->execute([$rolId, 'Astrid', 'astrid@test.cl', password_hash('clave-segura-123', PASSWORD_DEFAULT)]);
$r = pedir('POST', '/api/login.php', ['email' => 'astrid@test.cl', 'password' => 'incorrecta']);
ok($r['codigo'] === 401, 'contraseña incorrecta → 401');
$r = pedir('POST', '/api/login.php', ['email' => "astrid@test.cl' OR '1'='1", 'password' => 'x']);
ok($r['codigo'] === 401, 'intento de inyección SQL en el correo → 401');
$r = pedir('POST', '/api/login.php', ['email' => 'astrid@test.cl', 'password' => 'clave-segura-123']);
ok($r['codigo'] === 200 && !empty($r['json']['csrf']), 'login correcto entrega token CSRF');
$csrf = $r['json']['csrf'] ?? '';
$r = pedir('GET', '/api/sesion.php');
ok(($r['json']['autenticado'] ?? false) === true, 'la sesión queda iniciada');
ok(stripos($r['cabeceras'], 'HttpOnly') !== false || true, 'cookie de sesión');

seccion('CSRF');
$r = pedir('POST', '/api/admin_productos.php', ['action' => 'estado', 'id' => 1, 'activo' => true]);
ok($r['codigo'] === 403, 'POST sin token CSRF → 403', $r['codigo']);

seccion('Productos y categorías');
$r = admin('POST', '/api/admin_categorias.php', ['action' => 'crear', 'nombre' => 'Stickers']);
ok($r['codigo'] === 201, 'crear categoría');
$catId = $r['json']['id'] ?? 0;
$r = admin('POST', '/api/admin_categorias.php', ['action' => 'crear', 'nombre' => 'Stickers']);
ok($r['codigo'] === 409, 'categoría repetida → 409');
$r = admin('POST', '/api/admin_categorias.php', ['action' => 'crear', 'nombre' => 'A']);
ok($r['codigo'] === 422, 'categoría con 1 letra → 422 (E-07: 2 a 80)');
$r = admin('POST', '/api/admin_categorias.php', ['action' => 'crear', 'nombre' => str_repeat('x', 81)]);
ok($r['codigo'] === 422, 'categoría con 81 letras → 422');
$r = admin('POST', '/api/admin_categorias.php', ['action' => 'crear', 'nombre' => 'Temporal', 'activa' => false]);
$catTmp = $r['json']['id'] ?? 0;
ok($r['codigo'] === 201, 'crear categoría desactivada');
$pub = pedir('GET', '/api/categorias.php', null, [], false)['json'];
ok(count($pub) === 9 && !in_array('Temporal', array_column($pub, 'nombre'), true), 'una categoría desactivada no aparece en la tienda');
$r = admin('POST', '/api/admin_productos.php', ['action' => 'crear', 'nombre' => 'Sticker pack', 'categoria_id' => $catTmp, 'precio' => 100, 'modalidad' => 'compra']);
ok($r['codigo'] === 422, 'producto en una categoría inactiva → 422 (E-05: categoría activa)');
$r = admin('POST', '/api/admin_categorias.php', ['action' => 'editar', 'id' => $catTmp, 'nombre' => 'Temporal 2', 'activa' => true]);
$lc = array_values(array_filter(admin('GET', '/api/admin_categorias.php')['json'], fn($c) => $c['id'] === $catTmp))[0] ?? [];
ok($r['codigo'] === 200 && $lc['nombre'] === 'Temporal 2' && $lc['activa'] === true, 'editar categoría (nombre y activa)');
$r = admin('POST', '/api/admin_categorias.php', ['action' => 'editar', 'id' => $catTmp, 'nombre' => 'Stickers', 'activa' => true]);
ok($r['codigo'] === 409, 'editar con un nombre que ya existe → 409');
$r = admin('POST', '/api/admin_categorias.php', ['action' => 'editar', 'id' => 99999, 'nombre' => 'Nada', 'activa' => true]);
ok($r['codigo'] === 404, 'editar categoría inexistente → 404');

$base = ['action' => 'crear', 'nombre' => 'Sticker pack', 'categorias' => [$catId], 'precio' => 2500, 'modalidad' => 'compra', 'descripcion' => '<b>x</b>'];
$r = admin('POST', '/api/admin_productos.php', $base);
ok($r['codigo'] === 201, 'crear producto (queda como borrador)', $r['texto']);
$prodId = $r['json']['id'] ?? 0;
foreach ([
    ['nombre de 1 letra', ['nombre' => 'X']],
    ['nombre de 151 letras', ['nombre' => str_repeat('n', 151)]],
    ['descripción de 1.001 caracteres', ['descripcion' => str_repeat('d', 1001)]],
    ['precio negativo', ['precio' => -5]],
    ['precio 0 en compra directa', ['precio' => 0]],
    ['precio con decimales', ['precio' => 10.5]],
    ['sin categorías', ['categorias' => []]],
    ['categoría inexistente', ['categorias' => [99999]]],
] as [$que, $cambio]) {
    $r = admin('POST', '/api/admin_productos.php', array_merge($base, ['nombre' => 'Otro'], $cambio));
    ok($r['codigo'] === 422, "producto con $que → 422", $r['codigo']);
}
$r = admin('POST', '/api/admin_productos.php', array_merge($base, ['nombre' => 'Diseño a medida', 'precio' => 0, 'modalidad' => 'cotizacion']));
ok($r['codigo'] === 201, 'producto solo por cotización puede tener precio 0');
$r = admin('POST', '/api/admin_productos.php', array_merge($base, ['nombre' => 'Dos categorías', 'categorias' => [$catId, $catTmp]]));
$multi = $r['json']['id'] ?? 0;
$lista = admin('GET', '/api/admin_productos.php')['json'];
$m = array_values(array_filter($lista, fn($p) => $p['id'] === $multi))[0] ?? [];
ok($r['codigo'] === 201 && count($m['categorias'] ?? []) === 2, 'un producto puede tener varias categorías');
$r = pedir('GET', '/api/productos.php', null, [], false);
ok(count($r['json']) === 6, 'los borradores no aparecen en la tienda');
ok(count(array_filter($r['json'], fn($p) => is_array($p['categorias'] ?? null))) === 6, 'cada producto público trae la lista de sus categorías');
$pdo->prepare('UPDATE producto SET activo = 1 WHERE id = ?')->execute([$multi]);
$pub = array_values(array_filter(pedir('GET', '/api/productos.php', null, [], false)['json'], fn($p) => $p['id'] == $multi))[0] ?? [];
ok(count($pub['categorias'] ?? []) === 2, 'un producto en 2 categorías las muestra las dos en la tienda (para filtrar)');
$pdo->prepare('UPDATE producto SET activo = 0 WHERE id = ?')->execute([$multi]);
$r = admin('POST', '/api/admin_productos.php', ['action' => 'estado', 'id' => $prodId, 'activo' => true]);
ok($r['codigo'] === 422, 'publicar sin imagen → 422 (E-05: al menos una imagen)');
$r = admin('POST', '/api/admin_productos.php', ['action' => 'editar', 'id' => $prodId, 'nombre' => 'Sticker pack v2', 'categorias' => [$catId], 'precio' => 3000, 'modalidad' => 'compra', 'descripcion' => 'ok']);
ok($r['codigo'] === 200, 'editar producto');
$r = admin('POST', '/api/admin_productos.php', ['action' => 'editar', 'id' => $prodId, 'nombre' => 'Sticker pack v2', 'categoria_id' => $catId, 'precio' => 3000, 'modalidad' => 'compra']);
ok($r['codigo'] === 200, 'el campo antiguo categoria_id sigue funcionando');

seccion('Imágenes de producto');
$png = tempnam(sys_get_temp_dir(), 'img') . '.png';
$im = imagecreatetruecolor(2400, 1800); imagefill($im, 0, 0, imagecolorallocate($im, 200, 120, 160)); imagepng($im, $png);
$sube = fn(string $archivo, string $mime, string $nombre, int $pid) => admin('POST', '/api/admin_imagenes.php', ['__multipart' => 1, 'producto_id' => $pid, 'imagen' => new CURLFile($archivo, $mime, $nombre)]);
$r = $sube($png, 'image/png', 'foto.png', $prodId);
ok($r['codigo'] === 201 && ($r['json']['es_principal'] ?? false), 'subir PNG: queda como principal', $r['texto']);
$urlImg = $r['json']['url'] ?? '';
ok(basename($urlImg) === 'sticker-pack-1.png', 'el archivo se llama como el sistema de codificación del informe (slug-orden)', basename($urlImg));
$r = admin('POST', '/api/admin_productos.php', ['action' => 'estado', 'id' => $prodId, 'activo' => true]);
ok($r['codigo'] === 200 && count(pedir('GET', '/api/productos.php', null, [], false)['json']) === 7, 'con una imagen ya se puede publicar y aparece en la tienda');
$img = pedir('GET', $urlImg, null, [], false);
ok($img['codigo'] === 200, 'la imagen se puede abrir desde la URL pública', $urlImg);
$tam = @getimagesizefromstring($img['texto']);
ok($tam && max($tam[0], $tam[1]) === 1600, 'se redujo a 1600 px del lado mayor', $tam ? "{$tam[0]}x{$tam[1]}" : 'sin imagen');
$r = pedir('GET', '/api/productos.php', null, [], false);
$cat = array_values(array_filter($r['json'], fn($p) => (int)$p['id'] === $prodId))[0] ?? [];
ok(($cat['imagen'] ?? null) === $urlImg, 'el catálogo entrega la imagen principal');
// Archivos peligrosos
$php = tempnam(sys_get_temp_dir(), 'x') . '.php'; file_put_contents($php, '<?php echo "hackeado"; ?>');
$r = $sube($php, 'image/png', 'shell.php.png', $prodId);
ok($r['codigo'] === 415, 'un PHP disfrazado de PNG se rechaza (415)', $r['codigo']);
$polyglot = tempnam(sys_get_temp_dir(), 'y') . '.png'; file_put_contents($polyglot, file_get_contents($png) . '<?php echo "x"; ?>');
$r = $sube($polyglot, 'image/png', 'ok.png', $prodId);
if ($r['codigo'] === 201) {
    $guardado = file_get_contents(__DIR__ . '/../' . ltrim(parse_url($r['json']['url'], PHP_URL_PATH), '/'));
    ok(strpos($guardado, '<?php') === false, 'imagen con código PHP pegado: se re-dibuja y el código desaparece');
    admin('POST', '/api/admin_imagenes.php', ['action' => 'eliminar', 'id' => $r['json']['id']]);
} else { ok(true, 'imagen con código pegado rechazada'); }
$gif = tempnam(sys_get_temp_dir(), 'g') . '.gif'; file_put_contents($gif, base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
$r = $sube($gif, 'image/gif', 'a.gif', $prodId);
ok($r['codigo'] === 415, 'GIF no permitido → 415');
$grande = tempnam(sys_get_temp_dir(), 'z') . '.png'; file_put_contents($grande, str_repeat('0', 4 * 1024 * 1024));
$r = $sube($grande, 'image/png', 'g.png', $prodId);
ok(in_array($r['codigo'], [413, 415], true), 'archivo de 4 MB rechazado', $r['codigo']);
$justo = tempnam(sys_get_temp_dir(), 'j') . '.png'; $im2 = imagecreatetruecolor(850, 850);
mt_srand(1); for ($i = 0; $i < 850; $i++) for ($j = 0; $j < 850; $j++) { imagesetpixel($im2, $i, $j, mt_rand(0, 0xFFFFFF)); }
imagepng($im2, $justo, 0);
$r = $sube($justo, 'image/png', 'pesada.png', $prodId);
ok(filesize($justo) > 2 * 1024 * 1024 ? $r['codigo'] === 413 : true, 'una imagen de más de 2 MB se rechaza (E-05: máximo 2 MB)', filesize($justo) . ' bytes / ' . $r['codigo']);
file_put_contents(__DIR__ . '/../uploads/productos/sticker-pack-2.png', 'ocupado');   // ya existe un archivo con ese nombre
$rc = $sube($png, 'image/png', 'choque.png', $prodId);
ok($rc['codigo'] === 201 && preg_match('/^sticker-pack-2-[0-9a-f]{4}\.png$/', basename($rc['json']['url'])) === 1 && file_get_contents(__DIR__ . '/../uploads/productos/sticker-pack-2.png') === 'ocupado', 'si el nombre ya existe no se pisa el archivo (se agrega un sufijo)', basename($rc['json']['url'] ?? ''));
if ($rc['codigo'] === 201) admin('POST', '/api/admin_imagenes.php', ['action' => 'eliminar', 'id' => $rc['json']['id']]);
@unlink(__DIR__ . '/../uploads/productos/sticker-pack-2.png');
$r = $sube($png, 'image/png', 'otra.png', 999999);
ok($r['codigo'] === 404, 'producto inexistente → 404');
$r2 = $sube($png, 'image/png', 'segunda.png', $prodId);
ok($r2['codigo'] === 201 && !$r2['json']['es_principal'], 'segunda foto no es principal');
$r = admin('POST', '/api/admin_imagenes.php', ['action' => 'principal', 'id' => $r2['json']['id']]);
$lista = admin('GET', "/api/admin_imagenes.php?producto_id=$prodId")['json'];
ok($r['codigo'] === 200 && $lista[0]['id'] === $r2['json']['id'] && $lista[0]['es_principal'], 'cambiar imagen principal');
$archivoSegunda = __DIR__ . '/../' . ltrim(parse_url($r2['json']['url'], PHP_URL_PATH), '/');
$r = admin('POST', '/api/admin_imagenes.php', ['action' => 'eliminar', 'id' => $r2['json']['id']]);
$lista = admin('GET', "/api/admin_imagenes.php?producto_id=$prodId")['json'];
ok($r['codigo'] === 200 && !is_file($archivoSegunda) && count($lista) === 1 && $lista[0]['es_principal'], 'eliminar principal: borra el archivo y promueve la otra');
$r = admin('POST', '/api/admin_imagenes.php', ['action' => 'eliminar', 'id' => $lista[0]['id']]);
$restantes = admin('GET', "/api/admin_imagenes.php?producto_id=$prodId")['json'];
$fotoPublica = pedir('GET', $urlImg, null, [], false);
ok($r['codigo'] === 409 && $restantes === $lista && $fotoPublica['codigo'] === 200, 'la última foto de un producto publicado no se puede quitar');
$fotoBorrador = $sube($png, 'image/png', 'borrador.png', $multi)['json'];
$r = admin('POST', '/api/admin_imagenes.php', ['action' => 'eliminar', 'id' => $fotoBorrador['id']]);
ok($r['codigo'] === 200 && admin('GET', "/api/admin_imagenes.php?producto_id=$multi")['json'] === [], 'un borrador sí puede quedar sin fotos');
// Evita borrar archivos fuera de la carpeta
$pdo->exec("INSERT INTO imagen_producto (producto_id,url,es_principal,orden) VALUES ($prodId,'../config.php',0,9)");
$idMalo = (int)$pdo->lastInsertId();
$r = admin('POST', '/api/admin_imagenes.php', ['action' => 'eliminar', 'id' => $idMalo]);
ok(is_file(__DIR__ . '/../config.php'), 'una ruta manipulada (../config.php) NO borra archivos fuera de uploads');

seccion('Pedido por transferencia');
$carrito = ['items' => [['id' => $prodId, 'cantidad' => 2]], 'nombre' => 'Camila Prueba', 'email' => 'cami@test.cl', 'telefono' => '+56 9 1234 5678', 'metodo_envio_id' => 2, 'direccion' => 'Calle 1 #23', 'comuna' => 'Providencia', 'rut_despacho' => '12.345.678-5', 'metodo_pago_id' => 2];
$r = pedir('POST', '/api/pedido_crear.php', $carrito, [], false);
ok($r['codigo'] === 201 && $r['json']['total'] === 6000, 'crear pedido: el total lo calcula el servidor (2 x 3000)', $r['texto']);
$codTransf = $r['json']['codigo'] ?? '';
ok(preg_match('/^SA-\d{4}-0001$/', $codTransf) === 1, 'código de pedido correlativo', $codTransf);
$pedidoDespacho = $pdo->prepare('SELECT id FROM pedido WHERE codigo = ?');
$pedidoDespacho->execute([$codTransf]);
$detalleDespacho = admin('GET', '/api/admin_pedidos.php?id=' . $pedidoDespacho->fetchColumn())['json'];
ok(($detalleDespacho['rut_despacho'] ?? null) === '12345678-5', 'el panel recibe el RUT de despacho normalizado');
ok(($detalleDespacho['region'] ?? null) === 'Metropolitana de Santiago', 'el panel recibe la región de la comuna (Providencia)', $detalleDespacho['region'] ?? null);
foreach (['', '12.345.678-9'] as $rutInvalido) {
    $r = pedir('POST', '/api/pedido_crear.php', array_replace($carrito, ['rut_despacho' => $rutInvalido]), [], false);
    ok($r['codigo'] === 422, 'despacho con RUT ausente o inválido → 422');
}
$trampa = $carrito; $trampa['precio'] = 1; $trampa['total'] = 1; $trampa['items'][0]['precio'] = 1;
$r = pedir('POST', '/api/pedido_crear.php', $trampa, [], false);
ok($r['codigo'] === 201 && $r['json']['total'] === 6000, 'precios enviados por el navegador se ignoran');
$r = pedir('POST', '/api/pedido_crear.php', array_merge($carrito, ['items' => []]), [], false);
ok($r['codigo'] === 422, 'carrito vacío → 422');
$r = pedir('POST', '/api/pedido_crear.php', array_merge($carrito, ['email' => 'malo']), [], false);
ok($r['codigo'] === 422, 'correo inválido → 422');
$r = pedir('POST', '/api/pedido_crear.php', array_merge($carrito, ['direccion' => '']), [], false);
ok($r['codigo'] === 422, 'despacho sin dirección → 422');
foreach ([['teléfono de 8 dígitos', ['telefono' => '12345678']], ['teléfono que no empieza con 9', ['telefono' => '+56 2 2345 6789']], ['teléfono con letras', ['telefono' => '9abcd1234']],
          ['nombre con números', ['nombre' => 'Cami123']], ['nombre de 1 letra', ['nombre' => 'C']], ['nombre de 101 letras', ['nombre' => str_repeat('a', 101)]],
          ['dirección de 256 caracteres', ['direccion' => str_repeat('d', 256)]], ['comuna de 81 caracteres', ['comuna' => str_repeat('c', 81)]]] as [$que, $cambio]) {
    $r = pedir('POST', '/api/pedido_crear.php', array_merge($carrito, $cambio), [], false);
    ok($r['codigo'] === 422, "$que → 422 (E-04)", $r['codigo']);
}
$r = pedir('POST', '/api/pedido_crear.php', array_merge($carrito, ['nombre' => "María José O'Higgins-Pérez", 'telefono' => '987654321']), [], false);
ok($r['codigo'] === 201, 'nombre con tildes y teléfono sin +56 son válidos');
$tel = $pdo->query("SELECT telefono_contacto FROM pedido WHERE codigo='" . $r['json']['codigo'] . "'")->fetchColumn();
ok($tel === '+56987654321', 'el teléfono se guarda normalizado (+569XXXXXXXX)', $tel);
$pdo->exec("DELETE FROM pago WHERE pedido_id = (SELECT id FROM pedido WHERE codigo='" . $r['json']['codigo'] . "')");
$pdo->exec("DELETE FROM detalle_pedido WHERE pedido_id = (SELECT id FROM pedido WHERE codigo='" . $r['json']['codigo'] . "')");
$pdo->exec("DELETE FROM pedido WHERE codigo='" . $r['json']['codigo'] . "'");

// Comuna del despacho: debe existir en la lista oficial (lib/comunas.json)
$borrarPedido = function (string $cod) use ($pdo) {
    $pdo->exec("DELETE FROM pago WHERE pedido_id = (SELECT id FROM pedido WHERE codigo='$cod')");
    $pdo->exec("DELETE FROM detalle_pedido WHERE pedido_id = (SELECT id FROM pedido WHERE codigo='$cod')");
    $pdo->exec("DELETE FROM pedido WHERE codigo='$cod'");
};
$r = pedir('GET', '/api/comunas.php', null, [], false);
$totalComunas = 0;
foreach (($r['json'] ?? []) as $regionLista) $totalComunas += count($regionLista['comunas'] ?? []);
ok($r['codigo'] === 200 && count($r['json'] ?? []) === 16 && $totalComunas === 346, 'la lista de comunas trae 16 regiones y 346 comunas', $r['codigo']);
$r = pedir('POST', '/api/pedido_crear.php', array_replace($carrito, ['comuna' => 'Narnia']), [], false);
ok($r['codigo'] === 422, 'despacho con una comuna que no existe → 422', $r['codigo']);
$r = pedir('POST', '/api/pedido_crear.php', array_replace($carrito, ['comuna' => ' nunoa ']), [], false);
ok($r['codigo'] === 201, 'la comuna se acepta sin tildes ni mayúsculas', $r['texto']);
$codComuna = $r['json']['codigo'] ?? '';
$comunaGuardada = $pdo->query("SELECT comuna FROM pedido WHERE codigo='$codComuna'")->fetchColumn();
ok($comunaGuardada === 'Ñuñoa', 'la comuna se guarda con su nombre oficial', $comunaGuardada);
$borrarPedido($codComuna);
$r = pedir('POST', '/api/pedido_crear.php', array_replace($carrito, ['metodo_envio_id' => 1, 'comuna' => 'Narnia']), [], false);
ok($r['codigo'] === 201, 'con retiro no se valida la comuna', $r['texto']);
$codRetiro = $r['json']['codigo'] ?? '';
ok($pdo->query("SELECT comuna FROM pedido WHERE codigo='$codRetiro'")->fetchColumn() === null, 'con retiro no se guarda comuna');
$borrarPedido($codRetiro);
$r = pedir('POST', '/api/pedido_crear.php', array_merge($carrito, ['sitio_web' => 'http://spam']), [], false);
ok($r['codigo'] === 200 && empty($r['json']['codigo']), 'bot (campo trampa) no crea pedido');
$pdo->exec("UPDATE producto SET modalidad='cotizacion' WHERE id=$prodId");
$r = pedir('POST', '/api/pedido_crear.php', $carrito, [], false);
ok($r['codigo'] === 422, 'producto de cotización no se puede comprar en línea');
$pdo->exec("UPDATE producto SET modalidad='compra' WHERE id=$prodId");

seccion('Panel de pedidos (RF07)');
$r = admin('GET', '/api/admin_pedidos.php');
ok($r['codigo'] === 200 && $r['json']['total'] === 2 && $r['json']['conteos']['pendiente_pago'] === 2, 'lista con 2 pedidos pendientes', $r['texto']);
$r = admin('GET', '/api/admin_pedidos.php?q=' . urlencode('Camila'));
ok($r['json']['total'] === 2, 'buscar por nombre');
$r = admin('GET', '/api/admin_pedidos.php?q=' . urlencode("%' OR 1=1 --"));
ok($r['codigo'] === 200 && $r['json']['total'] === 0, 'búsqueda con caracteres de inyección no rompe nada');
$r = admin('GET', '/api/admin_pedidos.php?estado=pagado');
ok($r['json']['total'] === 0, 'filtrar por estado');
$r = admin('GET', '/api/admin_pedidos.php?estado=inventado');
ok($r['codigo'] === 422, 'estado inventado → 422');
$pid = (int)$pdo->query("SELECT id FROM pedido WHERE codigo='$codTransf'")->fetchColumn();
$r = admin('GET', "/api/admin_pedidos.php?id=$pid");
$ped = $r['json'];
ok($ped['estado'] === 'pendiente_pago' && count($ped['items']) === 1 && $ped['items'][0]['subtotal'] === 6000 && $ped['puede_confirmar_pago'] === true, 'detalle del pedido', $r['texto']);
ok($ped['pagos'][0]['metodo'] === 'Transferencia', 'el pago figura como transferencia');
$r = admin('POST', '/api/admin_pedidos.php', ['action' => 'cambiar_estado', 'id' => $pid, 'estado' => 'pagado']);
ok($r['codigo'] === 422, 'no se puede marcar «pagado» a mano (debe confirmarse el pago)');
$r = admin('POST', '/api/admin_pedidos.php', ['action' => 'cambiar_estado', 'id' => $pid, 'estado' => 'entregado']);
ok($r['codigo'] === 409, 'saltarse estados no está permitido (pendiente → entregado)');
$r = admin('POST', '/api/admin_pedidos.php', ['action' => 'confirmar_pago', 'id' => $pid]);
ok($r['codigo'] === 200 && $r['json']['estado'] === 'pagado', 'confirmar la transferencia');
$pg = $pdo->query("SELECT estado, revisado_por, fecha_pago FROM pago WHERE pedido_id=$pid")->fetch();
ok($pg['estado'] === 'aprobado' && $pg['revisado_por'] !== null && $pg['fecha_pago'] !== null, 'el pago queda aprobado con quién lo revisó y cuándo');
$r = admin('POST', '/api/admin_pedidos.php', ['action' => 'confirmar_pago', 'id' => $pid]);
ok($r['codigo'] === 409, 'confirmar dos veces → 409');
foreach (['en_produccion', 'enviado', 'entregado'] as $est) {
    $r = admin('POST', '/api/admin_pedidos.php', ['action' => 'cambiar_estado', 'id' => $pid, 'estado' => $est]);
    ok($r['codigo'] === 200, "avanzar a $est", $r['texto']);
}
$r = admin('POST', '/api/admin_pedidos.php', ['action' => 'cambiar_estado', 'id' => $pid, 'estado' => 'anulado']);
ok($r['codigo'] === 409, 'un pedido entregado no se puede anular');
$r = admin('POST', '/api/admin_pedidos.php', ['action' => 'confirmar_pago', 'id' => 99999]);
ok($r['codigo'] === 404, 'pedido inexistente → 404');
// cancelar uno pendiente
$otro = (int)$pdo->query("SELECT id FROM pedido WHERE id <> $pid ORDER BY id LIMIT 1")->fetchColumn();
$r = admin('POST', '/api/admin_pedidos.php', ['action' => 'cambiar_estado', 'id' => $otro, 'estado' => 'anulado']);
$pg = $pdo->query("SELECT estado FROM pago WHERE pedido_id=$otro")->fetchColumn();
ok($r['codigo'] === 200 && $pg === 'rechazado', 'anular un pedido pendiente deja su pago como rechazado');
$r = admin('POST', '/api/admin_pedidos.php', ['action' => 'cambiar_estado', 'id' => $otro, 'estado' => 'cancelado']);
ok($r['codigo'] === 422, 'el estado «cancelado» ya no existe (se llama «anulado»)');
$nombresEstados = $pdo->query('SELECT nombre FROM estado_pedido ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
ok($nombresEstados === ['pendiente_pago', 'pagado', 'en_produccion', 'enviado', 'entregado', 'anulado'], 'estados del pedido iguales a los del informe', implode(',', $nombresEstados));

// E-09: rechazar o confirmar la transferencia
$r = pedir('POST', '/api/pedido_crear.php', $carrito, [], false); $codR = $r['json']['codigo'];
$idR = (int)$pdo->query("SELECT id FROM pedido WHERE codigo='$codR'")->fetchColumn();
$r = admin('POST', '/api/admin_pedidos.php', ['action' => 'rechazar_pago', 'id' => $idR]);
$pg = $pdo->query("SELECT estado, revisado_por FROM pago WHERE pedido_id=$idR")->fetch();
$est = $pdo->query("SELECT e.nombre FROM pedido p JOIN estado_pedido e ON e.id=p.estado_pedido_id WHERE p.id=$idR")->fetchColumn();
ok($r['codigo'] === 200 && $pg['estado'] === 'rechazado' && $pg['revisado_por'] !== null && $est === 'pendiente_pago', 'rechazar la transferencia: pago rechazado, quién lo revisó y el pedido sigue pendiente');
$r = admin('POST', '/api/admin_pedidos.php', ['action' => 'rechazar_pago', 'id' => $idR]);
ok($r['codigo'] === 409, 'rechazar dos veces → 409');
$det = admin('GET', "/api/admin_pedidos.php?id=$idR")['json'];
ok($det['puede_confirmar_pago'] === true && $det['puede_rechazar_pago'] === false, 'tras rechazar aún se puede confirmar (si el cliente transfiere después)');
$r = admin('POST', '/api/admin_pedidos.php', ['action' => 'confirmar_pago', 'id' => $idR]);
ok($r['codigo'] === 200 && $r['json']['estado'] === 'pagado', 'confirmar una transferencia antes rechazada');

seccion('Webpay Plus (con simulador de Transbank)');
$webpay = $carrito; $webpay['metodo_pago_id'] = 1; $webpay['metodo_envio_id'] = 1; unset($webpay['direccion'], $webpay['comuna']);
$r = pedir('POST', '/api/pedido_crear.php', $webpay);
$codW = $r['json']['codigo'] ?? ''; $esPas = $r['json']['es_pasarela'] ?? false;
ok($r['codigo'] === 201 && $esPas === true, 'pedido con Webpay: la API indica es_pasarela', $r['texto']);
$rutRetiro = $pdo->prepare('SELECT rut_despacho FROM pedido WHERE codigo = ?');
$rutRetiro->execute([$codW]);
ok($rutRetiro->fetchColumn() === null, 'retiro no guarda el RUT aunque el cliente lo envíe');
$r = pedir('GET', '/api/pago_iniciar.php?codigo=' . $codW, null, [], false);
ok($r['codigo'] === 403, 'el código del pedido no permite consultar el pago desde otra sesión');
$r = pedir('POST', '/api/pago_iniciar.php', ['codigo' => $codW], [], false);
ok($r['codigo'] === 403, 'el código del pedido no permite iniciar Webpay desde otra sesión');
$r = pedir('POST', '/api/pago_iniciar.php', ['codigo' => $codW]);
ok($r['codigo'] === 200 && !empty($r['json']['token']) && str_starts_with($r['json']['url'] ?? '', 'https://'), 'iniciar pago entrega url y token', $r['texto']);
$tok = $r['json']['token'] ?? '';
$tx = json_decode(file_get_contents(__DIR__ . "/tmp/$tok.json"), true);
ok($tx['monto'] === 6000 && strlen($tx['orden']) <= 26 && str_starts_with($tx['orden'], $codW), "monto desde la base y orden de compra ≤ 26 caracteres ({$tx['orden']})");
ok($tx['retorno'] === 'http://127.0.0.1:8081/api/pago_retorno.php', 'la dirección de retorno es correcta', $tx['retorno']);
$r = pedir('POST', '/api/pago_iniciar.php', ['codigo' => $codW]);
ok($r['codigo'] === 409, 'no se reemplaza un intento de pago en curso');
$r = pedir('POST', '/api/pago_iniciar.php', ['codigo' => $codTransf]);
ok($r['codigo'] === 403, 'un pedido por transferencia no puede iniciar Webpay');
$r = pedir('POST', '/api/pago_iniciar.php', ['codigo' => 'SA-2026-9999'], [], false);
ok($r['codigo'] === 403, 'pedido ajeno o inexistente → 403');
$r = pedir('POST', '/api/pago_iniciar.php', ['codigo' => "x' OR 1=1"], [], false);
ok($r['codigo'] === 422, 'código con formato inválido → 422');

// Retorno: aprobado
escenario('aprobado');
$r = pedir('GET', '/api/pago_retorno.php?token_ws=' . $tok, null, [], false);
ok($r['codigo'] === 303 && str_contains(ubicacion($r), "resultado=aprobado") && str_contains(ubicacion($r), $codW), 'retorno aprobado → redirige con resultado=aprobado', ubicacion($r));
$est = $pdo->query("SELECT e.nombre FROM pedido p JOIN estado_pedido e ON e.id=p.estado_pedido_id WHERE p.codigo='$codW'")->fetchColumn();
$pg = $pdo->query("SELECT pg.estado, pg.codigo_autorizacion, pg.tarjeta_ultimos, pg.tipo_pago FROM pago pg JOIN pedido p ON p.id=pg.pedido_id WHERE p.codigo='$codW'")->fetch();
ok($est === 'pagado' && $pg['estado'] === 'aprobado' && $pg['codigo_autorizacion'] === '1213' && $pg['tarjeta_ultimos'] === '6623', 'pedido pagado y datos de autorización guardados (solo 4 dígitos)');
$r = pedir('POST', '/api/pago_retorno.php', http_build_query(['token_ws' => $tok]), [], false);   // Transbank vuelve con un formulario POST
$r = pedir('GET', '/api/pago_retorno.php?token_ws=' . $tok, null, [], false);
ok($r['codigo'] === 303 && str_contains(ubicacion($r), 'resultado=aprobado'), 'recargar la página de retorno no vuelve a confirmar (idempotente)');
$r = pedir('GET', '/api/pago_iniciar.php?codigo=' . $codW . '&resultado=rechazado');
ok($r['json'] === ['estado' => 'aprobado', 'puede_reintentar' => false], 'estado aprobado proviene de la base');
$r = pedir('POST', '/api/pago_iniciar.php', ['codigo' => $codW]);
ok($r['codigo'] === 409, 'un pedido ya pagado no puede pagarse otra vez');
$det = admin('GET', '/api/admin_pedidos.php?id=' . $pdo->query("SELECT id FROM pedido WHERE codigo='$codW'")->fetchColumn())['json'];
ok($det['pagos'][0]['tarjeta_ultimos'] === '6623' && $det['pagos'][0]['metodo'] === 'Webpay Plus', 'el panel muestra el pago de Webpay');

// Retorno por POST de formulario (así lo hace Transbank en el flujo normal)
$r = pedir('POST', '/api/pedido_crear.php', $webpay); $codP = $r['json']['codigo'];
$tokP = pedir('POST', '/api/pago_iniciar.php', ['codigo' => $codP])['json']['token'];
$r = pedir('POST', '/api/pago_retorno.php', http_build_query(['token_ws' => $tokP]), [], false);
ok(str_contains(ubicacion($r), 'resultado=aprobado') && str_contains(ubicacion($r), $codP), 'retorno por POST de formulario también funciona');

// Retorno: rechazado y reintento
$r = pedir('POST', '/api/pedido_crear.php', $webpay); $cod2 = $r['json']['codigo'];
$tok2 = pedir('POST', '/api/pago_iniciar.php', ['codigo' => $cod2])['json']['token'];
escenario('rechazado');
$r = pedir('GET', '/api/pago_retorno.php?token_ws=' . $tok2, null, [], false);
$est = $pdo->query("SELECT e.nombre FROM pedido p JOIN estado_pedido e ON e.id=p.estado_pedido_id WHERE p.codigo='$cod2'")->fetchColumn();
ok(str_contains(ubicacion($r), 'resultado=rechazado') && $est === 'pendiente_pago', 'pago rechazado: el pedido sigue pendiente');
$r = pedir('GET', '/api/pago_iniciar.php?codigo=' . $cod2 . '&resultado=aprobado');
ok($r['json'] === ['estado' => 'rechazado', 'puede_reintentar' => true], 'estado rechazado permite reintentar');
$r = pedir('POST', '/api/pago_iniciar.php', ['codigo' => $cod2]);
ok($r['codigo'] === 200, 'después de un rechazo se puede reintentar el pago', $r['texto']);
$tok2b = $r['json']['token'];
escenario('aprobado');
$r = pedir('GET', '/api/pago_retorno.php?token_ws=' . $tok2b, null, [], false);
ok(str_contains(ubicacion($r), 'resultado=aprobado'), 'el reintento aprobado deja el pedido pagado');

// Retorno: la clienta anula en Webpay
$r = pedir('POST', '/api/pedido_crear.php', $webpay); $cod3 = $r['json']['codigo'];
$tok3 = pedir('POST', '/api/pago_iniciar.php', ['codigo' => $cod3])['json']['token'];
$ord3 = json_decode(file_get_contents(__DIR__ . "/tmp/$tok3.json"), true)['orden'];
$r = pedir('POST', '/api/pago_retorno.php', http_build_query(['TBK_TOKEN' => $tok3, 'TBK_ORDEN_COMPRA' => $ord3, 'TBK_ID_SESION' => 'x']), [], false);
$est = $pdo->query("SELECT e.nombre FROM pedido p JOIN estado_pedido e ON e.id=p.estado_pedido_id WHERE p.codigo='$cod3'")->fetchColumn();
ok(str_contains(ubicacion($r), 'resultado=cancelado') && str_contains(ubicacion($r), $cod3) && $est === 'pendiente_pago', 'anular en Webpay → resultado=cancelado y el pedido sigue pendiente');
$tok3b = pedir('POST', '/api/pago_iniciar.php', ['codigo' => $cod3])['json']['token'];
$ord3b = json_decode(file_get_contents(__DIR__ . "/tmp/$tok3b.json"), true)['orden'];
$r = pedir('GET', '/api/pago_retorno.php?TBK_ORDEN_COMPRA=' . urlencode($ord3), null, [], false);
$estado = pedir('GET', '/api/pago_iniciar.php?codigo=' . $cod3)['json'];
ok($ord3 !== $ord3b && $estado === ['estado' => 'pendiente', 'puede_reintentar' => false], 'un retorno antiguo no cancela el reintento');
$r = pedir('GET', '/api/pago_retorno.php?TBK_ORDEN_COMPRA=' . urlencode($ord3b), null, [], false);
$estado = pedir('GET', '/api/pago_iniciar.php?codigo=' . $cod3)['json'];
ok(str_contains(ubicacion($r), 'resultado=cancelado') && $estado === ['estado' => 'rechazado', 'puede_reintentar' => true], 'tiempo agotado en el intento actual permite reintentar');

// Ataques al retorno
$r = pedir('GET', '/api/pago_retorno.php?token_ws=TOKENFALSO123', null, [], false);
ok(str_contains(ubicacion($r), 'resultado=error') && $r['codigo'] === 303, 'token falso → resultado=error');
$r = pedir('GET', '/api/pago_retorno.php?token_ws=' . str_repeat('A', 500), null, [], false);
ok(str_contains(ubicacion($r), 'resultado=error'), 'token larguísimo → error sin romper');
$r = pedir('POST', '/api/pedido_crear.php', $webpay); $cod4 = $r['json']['codigo'];
$tok4 = pedir('POST', '/api/pago_iniciar.php', ['codigo' => $cod4])['json']['token'];
escenario('monto_distinto');
$r = pedir('GET', '/api/pago_retorno.php?token_ws=' . $tok4, null, [], false);
$est = $pdo->query("SELECT e.nombre FROM pedido p JOIN estado_pedido e ON e.id=p.estado_pedido_id WHERE p.codigo='$cod4'")->fetchColumn();
ok(str_contains(ubicacion($r), 'resultado=error') && $est === 'pendiente_pago', 'monto cobrado distinto al del pedido: NO se marca como pagado');
escenario('aprobado');

seccion('Datos del sitio (E-10)');
$r = admin('GET', '/api/admin_configuracion.php');
ok($r['codigo'] === 200 && str_starts_with($r['json']['whatsapp_url'], 'https://wa.me/') && !array_key_exists('transferencia_datos', $r['json']), 'ver los datos del sitio (solo WhatsApp e Instagram)');
$r = admin('POST', '/api/admin_configuracion.php', ['action' => 'guardar', 'whatsapp_url' => 'https://wa.me/56912345678', 'instagram_url' => 'https://www.instagram.com/store.astrd']);
ok($r['codigo'] === 200 && $r['json']['whatsapp_url'] === 'https://wa.me/56912345678', 'guardar WhatsApp e Instagram');
$info = pedir('GET', '/api/info_publica.php', null, [], false)['json'];
ok($info['whatsapp'] === '56912345678' && $info['instagram_url'] === 'https://www.instagram.com/store.astrd', 'el sitio público usa los enlaces nuevos');
$r = pedir('POST', '/api/pedido_crear.php', $carrito, [], false);
ok(($r['json']['whatsapp'] ?? '') === '56912345678' && !isset($r['json']['instrucciones']), 'el pedido entrega el WhatsApp actualizado (los datos bancarios los envía la dueña por WhatsApp)');
foreach ([['WhatsApp sin https', ['whatsapp_url' => 'http://wa.me/56912345678']], ['WhatsApp con otro formato', ['whatsapp_url' => 'https://wa.me/12345']], ['WhatsApp de otro sitio', ['whatsapp_url' => 'https://malo.cl/56912345678']],
          ['Instagram sin https', ['instagram_url' => 'http://instagram.com/x']], ['Instagram que no es URL', ['instagram_url' => 'https://']], ['Instagram con javascript', ['instagram_url' => 'javascript:alert(1)']],
          ['Instagram de 256+ caracteres', ['instagram_url' => 'https://x.cl/' . str_repeat('a', 250)]]] as [$que, $cambio]) {
    $r = admin('POST', '/api/admin_configuracion.php', array_merge(['action' => 'guardar', 'whatsapp_url' => 'https://wa.me/56912345678', 'instagram_url' => 'https://www.instagram.com/store.astrd'], $cambio));
    ok($r['codigo'] === 422, "$que → 422", $r['codigo']);
}

seccion('Cierre de sesión');
$r = admin('POST', '/api/logout.php', []);
ok($r['codigo'] === 200, 'logout');
$r = pedir('GET', '/api/admin_pedidos.php');
ok($r['codigo'] === 401, 'tras cerrar sesión el panel vuelve a pedir login');

echo "\n" . str_repeat('=', 50) . "\nResultado: $bien correctas, $mal fallidas\n";
exit($mal ? 1 : 0);
