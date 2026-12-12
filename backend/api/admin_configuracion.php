<?php
// Datos del sitio que edita la dueña (E-10 / CU-14).
// GET  api/admin_configuracion.php
// POST api/admin_configuracion.php {action:"guardar", whatsapp_url, instagram_url, transferencia_datos?}
require __DIR__ . '/_auth.php';
requerir_admin();

const CLAVES = ['whatsapp_url', 'instagram_url', 'transferencia_datos'];

function leer_config(PDO $pdo): array {
    $marcas = implode(',', array_fill(0, count(CLAVES), '?'));
    $c = $pdo->prepare("SELECT clave, valor FROM configuracion WHERE clave IN ($marcas)");
    $c->execute(CLAVES);
    $filas = $c->fetchAll(PDO::FETCH_KEY_PAIR);
    return array_merge(array_fill_keys(CLAVES, ''), $filas);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') responder(leer_config($pdo));

$d = cuerpo_json();
if (($d['action'] ?? '') !== 'guardar') responder(['error' => 'Acción no válida.'], 400);

$whatsapp = trim((string)($d['whatsapp_url'] ?? ''));
$instagram = trim((string)($d['instagram_url'] ?? ''));

// Formato pedido en E-10: https://wa.me/569XXXXXXXX
if (!preg_match('#^https://wa\.me/569\d{8}$#', $whatsapp)) {
    responder(['error' => 'El enlace de WhatsApp debe tener el formato https://wa.me/569XXXXXXXX.'], 422);
}
if (mb_strlen($instagram) > 255 || !preg_match('#^https://[^\s/]+\.[^\s/]+(/\S*)?$#', $instagram) || !filter_var($instagram, FILTER_VALIDATE_URL)) {
    responder(['error' => 'El enlace de Instagram debe comenzar con https:// y ser una dirección válida.'], 422);
}
$nuevos = ['whatsapp_url' => $whatsapp, 'instagram_url' => $instagram];

if (array_key_exists('transferencia_datos', $d)) {
    $datos = trim((string)$d['transferencia_datos']);
    if (mb_strlen($datos) > 255) responder(['error' => 'Los datos de transferencia admiten hasta 255 caracteres.'], 422);
    $nuevos['transferencia_datos'] = $datos;
}

$pdo->beginTransaction();
$upd = $pdo->prepare('UPDATE configuracion SET valor = ? WHERE clave = ?');
foreach ($nuevos as $clave => $valor) $upd->execute([$valor, $clave]);
$pdo->commit();
responder(['ok' => true] + leer_config($pdo));
