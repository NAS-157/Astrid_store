<?php
// Panel de pedidos (RF07). Solo administradora o ayudante con sesión iniciada.
//
// GET  api/admin_pedidos.php                      -> lista (filtros: estado, q, pagina, por_pagina)
// GET  api/admin_pedidos.php?id=12                -> detalle de un pedido
// POST api/admin_pedidos.php {action:"confirmar_pago", id}            -> confirma que llegó la transferencia
// POST api/admin_pedidos.php {action:"rechazar_pago", id}             -> la transferencia no llegó (el pedido sigue pendiente)
// POST api/admin_pedidos.php {action:"cambiar_estado", id, estado}    -> avanza o cancela el pedido
require __DIR__ . '/_auth.php';
require __DIR__ . '/../lib/comunas.php';
$usuario = requerir_admin();

// Estados a los que se puede pasar desde cada estado. "pagado" NO está en la lista de
// pendiente_pago a propósito: ese paso solo ocurre confirmando el pago (confirmar_pago).
const TRANSICIONES = [
    'pendiente_pago' => ['anulado'],
    'pagado'         => ['en_produccion', 'anulado'],
    'en_produccion'  => ['enviado', 'entregado', 'anulado'],   // "entregado" directo = retiro en feria
    'enviado'        => ['entregado'],
    'entregado'      => [],
    'anulado'        => [],
];

function id_estado(PDO $pdo, string $nombre): int {
    $c = $pdo->prepare('SELECT id FROM estado_pedido WHERE nombre = ?');
    $c->execute([$nombre]);
    $id = $c->fetchColumn();
    if ($id === false) throw new RuntimeException("Falta el estado $nombre en la base de datos.");
    return (int)$id;
}

function cargar_pedido(PDO $pdo, int $id): ?array {
    $c = $pdo->prepare(
        'SELECT p.id, p.codigo, p.total, p.nombre_contacto, p.email_contacto, p.telefono_contacto,
                p.direccion_envio, p.comuna, p.rut_despacho, p.created_at, p.updated_at,
                e.nombre AS estado, me.nombre AS envio
           FROM pedido p
           JOIN estado_pedido e ON e.id = p.estado_pedido_id
           JOIN metodo_envio me ON me.id = p.metodo_envio_id
          WHERE p.id = ?'
    );
    $c->execute([$id]);
    $p = $c->fetch();
    if (!$p) return null;
    // La región no se guarda: se deduce de la comuna con la lista oficial.
    $p['region'] = !empty($p['comuna']) ? region_de_comuna($p['comuna']) : null;
    return $p;
}

function pagos_del_pedido(PDO $pdo, int $pedidoId): array {
    $c = $pdo->prepare(
        'SELECT pg.id, pg.monto, pg.estado, pg.fecha_pago, pg.created_at, pg.codigo_autorizacion,
                pg.tarjeta_ultimos, pg.tipo_pago, m.nombre AS metodo, m.es_pasarela,
                u.nombre AS revisado_por
           FROM pago pg
           JOIN metodo_pago m ON m.id = pg.metodo_pago_id
           LEFT JOIN usuario u ON u.id = pg.revisado_por
          WHERE pg.pedido_id = ?
          ORDER BY pg.id DESC'
    );
    $c->execute([$pedidoId]);
    $filas = $c->fetchAll();
    foreach ($filas as &$f) {
        $f['id'] = (int)$f['id'];
        $f['monto'] = (int)$f['monto'];
        $f['es_pasarela'] = (bool)$f['es_pasarela'];
    }
    return $filas;
}

// Un pago por transferencia se puede confirmar si el pedido espera pago y el último pago
// registrado no es de pasarela. Se puede confirmar aunque antes se haya rechazado
// (por ejemplo, si el cliente transfiere después).
function pago_confirmable(array $pedido, array $pagos): ?array {
    if ($pedido['estado'] !== 'pendiente_pago' || !$pagos) return null;
    $ultimo = $pagos[0];
    return (!$ultimo['es_pasarela'] && in_array($ultimo['estado'], ['pendiente', 'rechazado'], true)) ? $ultimo : null;
}

// Solo se puede rechazar un pago por transferencia que sigue pendiente.
function pago_rechazable(array $pedido, array $pagos): ?array {
    $p = pago_confirmable($pedido, $pagos);
    return ($p && $p['estado'] === 'pendiente') ? $p : null;
}

/* ===================== GET ===================== */

if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    if (isset($_GET['id'])) {
        $pedido = cargar_pedido($pdo, (int)$_GET['id']);
        if (!$pedido) responder(['error' => 'Pedido no encontrado.'], 404);

        $items = $pdo->prepare(
            'SELECT d.producto_id, pr.nombre, d.cantidad, d.precio_unitario,
                    d.cantidad * d.precio_unitario AS subtotal
               FROM detalle_pedido d JOIN producto pr ON pr.id = d.producto_id
              WHERE d.pedido_id = ? ORDER BY d.id'
        );
        $items->execute([$pedido['id']]);
        $items = $items->fetchAll();
        foreach ($items as &$i) {
            foreach (['producto_id', 'cantidad', 'precio_unitario', 'subtotal'] as $k) $i[$k] = (int)$i[$k];
        }
        unset($i);

        $pagos = pagos_del_pedido($pdo, (int)$pedido['id']);
        $pedido['id'] = (int)$pedido['id'];
        $pedido['total'] = (int)$pedido['total'];
        $pedido['items'] = $items;
        $pedido['pagos'] = $pagos;
        $pedido['transiciones'] = TRANSICIONES[$pedido['estado']] ?? [];
        $pedido['puede_confirmar_pago'] = pago_confirmable($pedido, $pagos) !== null;
        $pedido['puede_rechazar_pago'] = pago_rechazable($pedido, $pagos) !== null;
        responder($pedido);
    }

    // ---- lista con filtros y páginas ----
    $estado = trim((string)($_GET['estado'] ?? ''));
    $buscar = trim((string)($_GET['q'] ?? ''));
    $porPagina = max(1, min(100, (int)($_GET['por_pagina'] ?? 20)));
    $pagina = max(1, (int)($_GET['pagina'] ?? 1));

    $donde = [];
    $params = [];
    if ($estado !== '') {
        if (!isset(TRANSICIONES[$estado])) responder(['error' => 'Estado no válido.'], 422);
        $donde[] = 'e.nombre = ?';
        $params[] = $estado;
    }
    if ($buscar !== '') {
        $donde[] = '(p.codigo LIKE ? OR p.nombre_contacto LIKE ? OR p.email_contacto LIKE ?)';
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $buscar) . '%';
        array_push($params, $like, $like, $like);
    }
    $filtro = $donde ? 'WHERE ' . implode(' AND ', $donde) : '';

    $total = $pdo->prepare("SELECT COUNT(*) FROM pedido p JOIN estado_pedido e ON e.id = p.estado_pedido_id $filtro");
    $total->execute($params);
    $total = (int)$total->fetchColumn();

    $limite = (int)$porPagina;                 // enteros ya validados: se pueden escribir en la consulta
    $desde = ($pagina - 1) * $porPagina;
    $lista = $pdo->prepare(
        "SELECT p.id, p.codigo, p.nombre_contacto, p.total, p.created_at, e.nombre AS estado,
                me.nombre AS envio,
                (SELECT m.nombre FROM pago pg JOIN metodo_pago m ON m.id = pg.metodo_pago_id
                  WHERE pg.pedido_id = p.id ORDER BY pg.id DESC LIMIT 1) AS metodo_pago,
                (SELECT pg.estado FROM pago pg WHERE pg.pedido_id = p.id ORDER BY pg.id DESC LIMIT 1) AS estado_pago
           FROM pedido p
           JOIN estado_pedido e ON e.id = p.estado_pedido_id
           JOIN metodo_envio me ON me.id = p.metodo_envio_id
           $filtro
          ORDER BY p.id DESC
          LIMIT $limite OFFSET $desde"
    );
    $lista->execute($params);
    $pedidos = $lista->fetchAll();
    foreach ($pedidos as &$p) { $p['id'] = (int)$p['id']; $p['total'] = (int)$p['total']; }
    unset($p);

    // Cuántos pedidos hay en cada estado (para las pestañas del panel)
    $conteos = array_fill_keys(array_keys(TRANSICIONES), 0);
    foreach ($pdo->query(
        'SELECT e.nombre, COUNT(p.id) FROM estado_pedido e LEFT JOIN pedido p ON p.estado_pedido_id = e.id GROUP BY e.nombre'
    )->fetchAll(PDO::FETCH_NUM) as [$nombre, $cantidad]) {
        $conteos[$nombre] = (int)$cantidad;
    }

    responder([
        'pedidos' => $pedidos,
        'total' => $total,
        'pagina' => $pagina,
        'por_pagina' => $porPagina,
        'conteos' => $conteos,
    ]);
}

/* ===================== POST ===================== */

$d = cuerpo_json();
$accion = $d['action'] ?? '';
$id = (int)($d['id'] ?? 0);

$pdo->beginTransaction();
try {
    // Bloquea el pedido mientras se modifica, para que dos clics seguidos no se pisen.
    $bloqueo = $pdo->prepare('SELECT id FROM pedido WHERE id = ? FOR UPDATE');
    $bloqueo->execute([$id]);
    $pedido = $bloqueo->fetchColumn() ? cargar_pedido($pdo, $id) : null;
    if (!$pedido) {
        $pdo->rollBack();
        responder(['error' => 'Pedido no encontrado.'], 404);
    }
    $pagos = pagos_del_pedido($pdo, $id);

    if ($accion === 'confirmar_pago') {
        $pago = pago_confirmable($pedido, $pagos);
        if (!$pago) {
            $pdo->rollBack();
            responder(['error' => 'Este pedido no tiene una transferencia pendiente de confirmar.'], 409);
        }
        $pdo->prepare("UPDATE pago SET estado = 'aprobado', revisado_por = ?, fecha_pago = NOW() WHERE id = ?")
            ->execute([$usuario['id'], $pago['id']]);
        $pdo->prepare('UPDATE pedido SET estado_pedido_id = ? WHERE id = ?')
            ->execute([id_estado($pdo, 'pagado'), $id]);
        $pdo->commit();
        responder(['ok' => true, 'estado' => 'pagado']);
    }

    if ($accion === 'rechazar_pago') {
        $pago = pago_rechazable($pedido, $pagos);
        if (!$pago) {
            $pdo->rollBack();
            responder(['error' => 'Este pedido no tiene una transferencia pendiente que rechazar.'], 409);
        }
        // El pedido sigue pendiente de pago: la dueña decide si espera o lo anula.
        $pdo->prepare("UPDATE pago SET estado = 'rechazado', revisado_por = ? WHERE id = ?")
            ->execute([$usuario['id'], $pago['id']]);
        $pdo->commit();
        responder(['ok' => true, 'estado' => $pedido['estado']]);
    }

    if ($accion === 'cambiar_estado') {
        $nuevo = (string)($d['estado'] ?? '');
        if (!isset(TRANSICIONES[$nuevo])) {
            $pdo->rollBack();
            responder(['error' => 'Estado no válido.'], 422);
        }
        if ($nuevo === 'pagado') {
            $pdo->rollBack();
            responder(['error' => 'Para marcar un pedido como pagado usa «Confirmar pago».'], 422);
        }
        if (!in_array($nuevo, TRANSICIONES[$pedido['estado']] ?? [], true)) {
            $pdo->rollBack();
            responder(['error' => "No se puede pasar de «{$pedido['estado']}» a «{$nuevo}»."], 409);
        }
        $pdo->prepare('UPDATE pedido SET estado_pedido_id = ? WHERE id = ?')
            ->execute([id_estado($pdo, $nuevo), $id]);
        if ($nuevo === 'anulado') {
            // Un pago que nunca llegó queda como rechazado. Si ya estaba aprobado, se deja
            // tal cual: la devolución del dinero la gestiona la dueña fuera del sistema.
            $pdo->prepare("UPDATE pago SET estado = 'rechazado' WHERE pedido_id = ? AND estado = 'pendiente'")
                ->execute([$id]);
        }
        $pdo->commit();
        responder(['ok' => true, 'estado' => $nuevo]);
    }

    $pdo->rollBack();
    responder(['error' => 'Acción no válida.'], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}
