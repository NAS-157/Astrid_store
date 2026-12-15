<?php
// GET consulta el estado; POST inicia o reintenta Webpay para el mismo pedido.
require __DIR__ . '/_auth.php';
require __DIR__ . '/../lib/webpay.php';

$metodo = $_SERVER['REQUEST_METHOD'];
if (!in_array($metodo, ['GET', 'POST'], true)) responder(['error' => 'Método no permitido.'], 405);
$codigo = ($metodo === 'GET' ? ($_GET['codigo'] ?? '') : (cuerpo_json()['codigo'] ?? ''));
if (!is_string($codigo) || !preg_match('/^SA-\d{4}-\d{4,}$/D', $codigo)) {
    responder(['error' => 'Código de pedido no válido.'], 422);
}

header('Cache-Control: no-store');
iniciar_sesion_segura();
$autorizado = isset($_SESSION['pedidos_webpay'][$codigo]);
session_write_close();
if (!$autorizado) responder(['error' => 'No podemos consultar ese pago en esta sesión.'], 403);

try {
    if ($metodo === 'POST') $pdo->beginTransaction();
    $sql = 'SELECT pg.id, pg.estado, pg.id_externo, p.total, e.nombre AS estado_pedido
              FROM pedido p JOIN estado_pedido e ON e.id = p.estado_pedido_id
              JOIN pago pg ON pg.pedido_id = p.id JOIN metodo_pago m ON m.id = pg.metodo_pago_id
             WHERE p.codigo = ? AND m.es_pasarela = 1 ORDER BY pg.id DESC LIMIT 1';
    $consulta = $pdo->prepare($sql . ($metodo === 'POST' ? ' FOR UPDATE' : ''));
    $consulta->execute([$codigo]);
    $pago = $consulta->fetch();
    if (!$pago) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        responder(['error' => 'No encontramos un pago con tarjeta para ese pedido.'], 404);
    }

    $puedeReintentar = $pago['estado_pedido'] === 'pendiente_pago'
        && ($pago['estado'] === 'rechazado' || ($pago['estado'] === 'pendiente' && !$pago['id_externo']));
    if ($metodo === 'GET') {
        responder(['estado' => $pago['estado'], 'puede_reintentar' => $puedeReintentar]);
    }
    if (!$puedeReintentar) {
        $pdo->rollBack();
        responder(['error' => 'Este pedido ya tiene un pago registrado o en curso.'], 409);
    }

    $ordenCompra = substr($codigo, 0, 13) . '-' . bin2hex(random_bytes(6));
    $urlRetorno = url_base_backend() . '/api/pago_retorno.php';
    $tx = webpay_servicio()->crear($ordenCompra, bin2hex(random_bytes(8)), (int)$pago['total'], $urlRetorno);

    $pdo->prepare("UPDATE pago SET id_externo = ?, orden_webpay = ?, estado = 'pendiente' WHERE id = ?")
        ->execute([$tx['token'], $ordenCompra, $pago['id']]);
    $pdo->commit();
    responder(['ok' => true, 'url' => $tx['url'], 'token' => $tx['token']]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Webpay iniciar o consultar: ' . $e->getMessage());
    responder(['error' => 'No pudimos abrir o consultar Webpay. Intenta de nuevo en unos minutos.'], 502);
}
