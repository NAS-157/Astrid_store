<?php
// POST api/pago_iniciar.php  {codigo: "SA-2026-0001"}
// Crea la transacción en Webpay Plus para un pedido ya registrado y devuelve la dirección y el
// token. El front debe enviar a la clienta a esa dirección con un formulario POST que lleve el
// campo oculto "token_ws" (así lo exige Transbank).
//
// El monto sale de la base de datos, nunca del navegador.
require __DIR__ . '/_auth.php';
require __DIR__ . '/../lib/webpay.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder(['error' => 'Método no permitido.'], 405);
$codigo = trim((string)(cuerpo_json()['codigo'] ?? ''));
if (!preg_match('/^SA-\d{4}-\d{4,}$/', $codigo)) responder(['error' => 'Código de pedido no válido.'], 422);

$consulta = $pdo->prepare(
    'SELECT p.id, p.total, e.nombre AS estado
       FROM pedido p JOIN estado_pedido e ON e.id = p.estado_pedido_id
      WHERE p.codigo = ?'
);
$consulta->execute([$codigo]);
$pedido = $consulta->fetch();
if (!$pedido) responder(['error' => 'Pedido no encontrado.'], 404);
if ($pedido['estado'] !== 'pendiente_pago') responder(['error' => 'Este pedido ya no está pendiente de pago.'], 409);

$consulta = $pdo->prepare(
    'SELECT pg.id, pg.estado, m.es_pasarela
       FROM pago pg JOIN metodo_pago m ON m.id = pg.metodo_pago_id
      WHERE pg.pedido_id = ? ORDER BY pg.id DESC LIMIT 1'
);
$consulta->execute([$pedido['id']]);
$pago = $consulta->fetch();
if (!$pago || !$pago['es_pasarela']) responder(['error' => 'Este pedido se paga por transferencia.'], 409);
if ($pago['estado'] === 'aprobado') responder(['error' => 'Este pedido ya está pagado.'], 409);

// Cada intento lleva una orden de compra distinta (máx. 26 caracteres): si el primer intento
// fue rechazado, la clienta puede volver a intentarlo.
$ordenCompra = $codigo . '-' . dechex(time());
$urlRetorno = url_base_backend() . '/api/pago_retorno.php';

try {
    $tx = webpay_servicio()->crear($ordenCompra, bin2hex(random_bytes(8)), (int)$pedido['total'], $urlRetorno);
} catch (Throwable $e) {
    error_log('Webpay crear: ' . $e->getMessage());
    responder(['error' => 'No se pudo conectar con Webpay. Intenta de nuevo en unos minutos.'], 502);
}

$pdo->prepare("UPDATE pago SET id_externo = ?, estado = 'pendiente' WHERE id = ?")
    ->execute([$tx['token'], $pago['id']]);

responder(['ok' => true, 'url' => $tx['url'], 'token' => $tx['token']]);
