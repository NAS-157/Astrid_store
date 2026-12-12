<?php
// Dirección a la que Transbank devuelve a la clienta después de pagar (o de cancelar).
// Se abre en el navegador de la clienta, por GET o POST, y termina redirigiendo al front.
//
// Casos que puede traer Transbank:
//   token_ws                          -> pago realizado (aprobado o rechazado): hay que CONFIRMARLO
//   TBK_TOKEN (+ TBK_ORDEN_COMPRA)    -> la clienta presionó "anular" en Webpay
//   TBK_ORDEN_COMPRA sin token        -> se agotó el tiempo en el formulario de pago
//
// Importante: el resultado se decide aquí, consultando a Transbank (commit), no con lo que
// diga la URL. Confirmar es obligatorio: si no se confirma, Transbank anula el cobro.
require __DIR__ . '/_auth.php';
require __DIR__ . '/../lib/webpay.php';

function volver(string $codigo, string $resultado): never {
    header('Location: ' . url_resultado_pago($codigo, $resultado), true, 303);
    exit;
}

function codigo_desde_orden(string $orden): string {
    return preg_match('/^(SA-\d{4}-\d{4,})/', $orden, $m) ? $m[1] : '';
}

$p = array_merge($_GET, $_POST);
$token = (string)($p['token_ws'] ?? '');
$tbkToken = (string)($p['TBK_TOKEN'] ?? '');
$tbkOrden = (string)($p['TBK_ORDEN_COMPRA'] ?? '');

/* ---- Cancelado por la clienta o tiempo agotado (no hay token_ws) ---- */
if ($token === '') {
    $codigo = codigo_desde_orden($tbkOrden);
    if ($tbkToken !== '') {
        $pdo->prepare("UPDATE pago SET estado = 'rechazado' WHERE id_externo = ? AND estado = 'pendiente'")
            ->execute([$tbkToken]);
    }
    volver($codigo, 'cancelado');
}

/* ---- Pago realizado: confirmar con Transbank ---- */
if (strlen($token) > 100) volver('', 'error');

$pdo->beginTransaction();
try {
    // Bloquea el pago: si la clienta recarga la página, no se confirma dos veces.
    $c = $pdo->prepare(
        'SELECT pg.id, pg.estado, pg.pedido_id, p.codigo, p.total
           FROM pago pg JOIN pedido p ON p.id = pg.pedido_id
          WHERE pg.id_externo = ? FOR UPDATE'
    );
    $c->execute([$token]);
    $pago = $c->fetch();
    if (!$pago) {
        $pdo->rollBack();
        volver('', 'error');
    }

    if ($pago['estado'] !== 'pendiente') {   // ya procesado antes (recarga de página)
        $pdo->rollBack();
        volver($pago['codigo'], $pago['estado'] === 'aprobado' ? 'aprobado' : 'rechazado');
    }

    $r = webpay_servicio()->confirmar($token);

    if ($r['aprobada'] && $r['monto'] !== (int)$pago['total']) {
        // Cobro aprobado por un monto distinto al del pedido: no debería pasar nunca.
        // No se marca como pagado; queda registrado para revisarlo a mano (y reversar en Transbank).
        error_log("Webpay: monto distinto en {$pago['codigo']}: cobrado {$r['monto']}, pedido {$pago['total']}");
        $pdo->rollBack();
        volver($pago['codigo'], 'error');
    }

    if ($r['aprobada']) {
        $pdo->prepare(
            "UPDATE pago SET estado = 'aprobado', fecha_pago = NOW(), codigo_autorizacion = ?,
                             tarjeta_ultimos = ?, tipo_pago = ? WHERE id = ?"
        )->execute([$r['autorizacion'] ?: null, $r['tarjeta'] ?: null, $r['tipo_pago'] ?: null, $pago['id']]);
        $estadoPagado = $pdo->query("SELECT id FROM estado_pedido WHERE nombre = 'pagado'")->fetchColumn();
        $pdo->prepare('UPDATE pedido SET estado_pedido_id = ? WHERE id = ?')->execute([$estadoPagado, $pago['pedido_id']]);
    } else {
        $pdo->prepare("UPDATE pago SET estado = 'rechazado' WHERE id = ?")->execute([$pago['id']]);
    }
    $pdo->commit();
    volver($pago['codigo'], $r['aprobada'] ? 'aprobado' : 'rechazado');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Webpay retorno: ' . $e->getMessage());
    volver('', 'error');
}
