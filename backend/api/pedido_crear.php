<?php
// POST api/pedido_crear.php
// Recibe el carrito y los datos de contacto. El navegador solo manda ids y cantidades:
// los precios, el total y qué productos se pueden comprar los decide ESTE archivo.
require __DIR__ . '/_auth.php';
require __DIR__ . '/../lib/comunas.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder(['error' => 'Método no permitido.'], 405);
$d = cuerpo_json();

// Campo trampa: está oculto para personas, pero los bots lo rellenan.
if (!empty($d['sitio_web'])) responder(['ok' => true]);

$nombre   = trim((string)($d['nombre'] ?? ''));
$email    = trim((string)($d['email'] ?? ''));
$telefono = trim((string)($d['telefono'] ?? ''));
$direccion = trim((string)($d['direccion'] ?? ''));
$comuna   = trim((string)($d['comuna'] ?? ''));
$envioId  = (int)($d['metodo_envio_id'] ?? 0);
$pagoId   = (int)($d['metodo_pago_id'] ?? 0);

// Validaciones de la especificación E-04 del informe
if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100 || !preg_match('/^[\p{L}\p{M}\s\'.-]+$/u', $nombre)) {
    responder(['error' => 'Escribe tu nombre (2 a 100 letras).'], 422);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) responder(['error' => 'El correo no es válido.'], 422);
// Teléfono móvil chileno: 9 dígitos que empiezan con 9, con o sin +56
$soloDigitos = preg_replace('/[\s\-()]/', '', $telefono);
if (mb_strlen($telefono) > 20 || !preg_match('/^(\+?56)?(9\d{8})$/', $soloDigitos, $m)) {
    responder(['error' => 'Escribe un teléfono móvil chileno válido (9 dígitos que empiezan con 9).'], 422);
}
$telefono = '+56' . $m[2];
if (mb_strlen($direccion) > 255) responder(['error' => 'La dirección es demasiado larga (máximo 255 caracteres).'], 422);
if (mb_strlen($comuna) > 80) responder(['error' => 'La comuna es demasiado larga (máximo 80 caracteres).'], 422);

// --- carrito: solo ids y cantidades ---
$items = $d['items'] ?? [];
if (!is_array($items) || count($items) === 0 || count($items) > 30) responder(['error' => 'Tu carrito está vacío.'], 422);

$cantidades = [];
foreach ($items as $it) {
    $id = (int)($it['id'] ?? 0);
    $q  = (int)($it['cantidad'] ?? 0);
    if ($id < 1 || $q < 1 || $q > 20) responder(['error' => 'El carrito tiene datos inválidos.'], 422);
    $cantidades[$id] = min(20, ($cantidades[$id] ?? 0) + $q);
}

// --- productos reales desde la base ---
$ids = array_keys($cantidades);
$marcas = implode(',', array_fill(0, count($ids), '?'));
$consulta = $pdo->prepare(
    "SELECT id, nombre, precio, modalidad FROM producto
      WHERE id IN ($marcas) AND activo = 1 AND deleted_at IS NULL"
);
$consulta->execute($ids);
$productos = [];
foreach ($consulta->fetchAll() as $p) $productos[(int)$p['id']] = $p;

$total = 0;
foreach ($cantidades as $id => $q) {
    if (!isset($productos[$id])) {
        responder(['error' => 'Un producto de tu carrito ya no está disponible. Actualiza el carrito.'], 422);
    }
    $p = $productos[$id];
    // Regla clave: los productos personalizados NO se pagan por la web.
    if ($p['modalidad'] === 'cotizacion' || (int)$p['precio'] <= 0) {
        responder(['error' => '«' . $p['nombre'] . '» se cotiza por WhatsApp y no se puede comprar en línea.'], 422);
    }
    $total += (int)$p['precio'] * $q;
}

// --- envío y pago: deben existir y estar activos ---
$envio = $pdo->prepare('SELECT id, requiere_direccion FROM metodo_envio WHERE id = ? AND activo = 1');
$envio->execute([$envioId]);
$envio = $envio->fetch();
if (!$envio) responder(['error' => 'Elige una forma de entrega.'], 422);
if ($envio['requiere_direccion'] && ($direccion === '' || $comuna === '')) {
    responder(['error' => 'Para el despacho necesitamos tu dirección y comuna.'], 422);
}
if ($envio['requiere_direccion']) {
    // La comuna debe existir en la lista oficial; se guarda con su nombre oficial.
    $comunaOficial = buscar_comuna($comuna);
    if ($comunaOficial === null) responder(['error' => 'Elige una comuna de la lista.'], 422);
    $comuna = $comunaOficial;
}

$rutDespacho = null;
if ($envio['requiere_direccion']) {
    $rut = $d['rut_despacho'] ?? '';
    if (!is_string($rut) || strlen($rut) > 14) responder(['error' => 'Ingresa un RUT válido para el despacho.'], 422);
    $rut = strtoupper(str_replace(['.', '-', ' '], '', $rut));
    if (!preg_match('/^([1-9][0-9]{0,7})([0-9K])$/D', $rut, $partes)) {
        responder(['error' => 'Ingresa un RUT válido para el despacho.'], 422);
    }
    $suma = 0;
    foreach (str_split(strrev($partes[1])) as $i => $digito) {
        $suma += (int)$digito * (2 + $i % 6);
    }
    $verificador = (string)((11 - $suma % 11) % 11);
    if ($partes[2] !== ($verificador === '10' ? 'K' : $verificador)) {
        responder(['error' => 'Revisa el dígito verificador del RUT de despacho.'], 422);
    }
    $rutDespacho = $partes[1] . '-' . $partes[2];
}

$pago = $pdo->prepare('SELECT id, es_pasarela FROM metodo_pago WHERE id = ? AND activo = 1');
$pago->execute([$pagoId]);
$pago = $pago->fetch();
if (!$pago) responder(['error' => 'Elige una forma de pago.'], 422);
if ($pago['es_pasarela']) iniciar_sesion_segura();

$estado = $pdo->query("SELECT id FROM estado_pedido WHERE nombre = 'pendiente_pago'")->fetchColumn();

// --- guardar todo junto: o se guarda completo o no se guarda nada ---
$pdo->beginTransaction();
try {
    $prefijo = 'SA-' . date('Y') . '-';
    $sig = $pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(codigo, 9) AS UNSIGNED)), 0) + 1 FROM pedido WHERE codigo LIKE ? FOR UPDATE");
    $sig->execute([$prefijo . '%']);
    $codigo = $prefijo . str_pad((string)$sig->fetchColumn(), 4, '0', STR_PAD_LEFT);

    $pdo->prepare(
        'INSERT INTO pedido (codigo, usuario_id, estado_pedido_id, metodo_envio_id, nombre_contacto,
                             email_contacto, telefono_contacto, direccion_envio, comuna, rut_despacho, total)
         VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $codigo, $estado, $envioId, $nombre, $email, $telefono,
        $envio['requiere_direccion'] ? $direccion : null,
        $envio['requiere_direccion'] ? $comuna : null,
        $rutDespacho,
        $total,
    ]);
    $pedidoId = (int)$pdo->lastInsertId();

    $linea = $pdo->prepare('INSERT INTO detalle_pedido (pedido_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)');
    foreach ($cantidades as $id => $q) {
        $linea->execute([$pedidoId, $id, $q, (int)$productos[$id]['precio']]); // precio histórico
    }

    $pdo->prepare("INSERT INTO pago (pedido_id, metodo_pago_id, monto, estado) VALUES (?, ?, ?, 'pendiente')")
        ->execute([$pedidoId, $pagoId, $total]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

$conf = $pdo->query("SELECT clave, valor FROM configuracion WHERE clave IN ('whatsapp_url')")
            ->fetchAll(PDO::FETCH_KEY_PAIR);

if ($pago['es_pasarela']) $_SESSION['pedidos_webpay'][$codigo] = true;

responder([
    'ok' => true,
    'codigo' => $codigo,
    'total' => $total,
    'es_pasarela' => (bool)$pago['es_pasarela'],
    'whatsapp' => whatsapp_digitos($conf['whatsapp_url'] ?? ''),
], 201);
