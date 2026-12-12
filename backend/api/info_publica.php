<?php
// Datos públicos para catálogo y checkout: WhatsApp, formas de envío y de pago activas.
header('Content-Type: application/json; charset=utf-8');
try {
    require __DIR__ . '/../config.php';

    $conf = $pdo->query("SELECT clave, valor FROM configuracion WHERE clave IN ('whatsapp_url','instagram_url')")
                ->fetchAll(PDO::FETCH_KEY_PAIR);
    $envios = $pdo->query('SELECT id, nombre, requiere_direccion FROM metodo_envio WHERE activo = 1 ORDER BY id')->fetchAll();
    $pagos = $pdo->query('SELECT id, nombre, es_pasarela FROM metodo_pago WHERE activo = 1 ORDER BY id')->fetchAll();

    foreach ($envios as &$e) { $e['id'] = (int)$e['id']; $e['requiere_direccion'] = (bool)$e['requiere_direccion']; }
    foreach ($pagos as &$p) { $p['id'] = (int)$p['id']; $p['es_pasarela'] = (bool)$p['es_pasarela']; }

    echo json_encode([
        'whatsapp' => whatsapp_digitos($conf['whatsapp_url'] ?? ''),   // solo dígitos, para armar enlaces
        'whatsapp_url' => $conf['whatsapp_url'] ?? '',
        'instagram_url' => $conf['instagram_url'] ?? '',
        'envios' => $envios,
        'pagos' => $pagos,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo cargar la información.']);
}
