<?php
require __DIR__ . '/_auth.php';
requerir_admin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filas = $pdo->query(
        "SELECT p.id, p.nombre, p.slug, p.descripcion, p.precio, p.modalidad, p.activo, p.destacado,
                c.id AS categoria_id, c.nombre AS categoria,
                (SELECT i.url FROM imagen_producto i WHERE i.producto_id = p.id
                  ORDER BY i.es_principal DESC, i.orden ASC LIMIT 1) AS imagen
           FROM producto p
           LEFT JOIN categoria c
             ON c.id = (SELECT MIN(pc.categoria_id) FROM producto_categoria pc WHERE pc.producto_id = p.id)
          WHERE p.deleted_at IS NULL
          ORDER BY p.id DESC"
    )->fetchAll();
    // Todas las categorías de cada producto (un producto puede estar en varias)
    $cats = [];
    foreach ($pdo->query(
        'SELECT pc.producto_id, c.id, c.nombre FROM producto_categoria pc JOIN categoria c ON c.id = pc.categoria_id ORDER BY c.id'
    )->fetchAll() as $c) {
        $cats[(int)$c['producto_id']][] = ['id' => (int)$c['id'], 'nombre' => $c['nombre']];
    }
    foreach ($filas as &$f) {
        $f['categorias'] = $cats[(int)$f['id']] ?? [];
        $f['id'] = (int)$f['id'];
        $f['precio'] = (int)$f['precio'];
        $f['activo'] = (bool)$f['activo'];
        $f['destacado'] = (bool)$f['destacado'];
        $f['categoria_id'] = $f['categoria_id'] !== null ? (int)$f['categoria_id'] : null;
        $f['imagen'] = url_publica($f['imagen']);
    }
    responder($filas);
}

// Valida y limpia los datos de un producto (especificación E-05 del informe).
// Todo se revisa en el servidor, aunque el navegador ya lo haya revisado: el navegador no es de fiar.
function datos_producto(PDO $pdo, array $d): array {
    $nombre = trim((string)($d['nombre'] ?? ''));
    $descripcion = trim((string)($d['descripcion'] ?? ''));
    $precio = $d['precio'] ?? null;
    $modalidad = (string)($d['modalidad'] ?? 'compra');

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 150) responder(['error' => 'El nombre debe tener entre 2 y 150 caracteres.'], 422);
    if (mb_strlen($descripcion) > 1000) responder(['error' => 'La descripción admite hasta 1.000 caracteres.'], 422);
    if (!in_array($modalidad, ['compra', 'cotizacion', 'ambas'], true)) responder(['error' => 'Modalidad de venta no válida.'], 422);
    if (!is_numeric($precio) || $precio != (int)$precio || $precio < 0 || $precio > 99999999) {
        responder(['error' => 'El precio debe ser un número entero en pesos, sin puntos ni decimales.'], 422);
    }
    // El precio debe ser mayor que 0. Única excepción: un producto solo por cotización
    // (personalizado), que se conversa por WhatsApp y no se paga en la web.
    if ((int)$precio === 0 && $modalidad !== 'cotizacion') responder(['error' => 'El precio debe ser mayor que 0.'], 422);

    // Una o varias categorías activas (también se acepta el campo antiguo categoria_id)
    $ids = $d['categorias'] ?? (isset($d['categoria_id']) ? [$d['categoria_id']] : []);
    if (!is_array($ids)) $ids = [$ids];
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($i) => $i > 0)));
    if (count($ids) < 1 || count($ids) > 10) responder(['error' => 'Elige entre 1 y 10 categorías.'], 422);
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $validas = $pdo->prepare("SELECT COUNT(*) FROM categoria WHERE activa = 1 AND id IN ($marcas)");
    $validas->execute($ids);
    if ((int)$validas->fetchColumn() !== count($ids)) responder(['error' => 'Elige solo categorías activas.'], 422);

    return [
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'precio' => (int)$precio,
        'modalidad' => $modalidad,
        'categorias' => $ids,
        'destacado' => !empty($d['destacado']) ? 1 : 0,
    ];
}

function guardar_categorias(PDO $pdo, int $productoId, array $ids): void {
    $pdo->prepare('DELETE FROM producto_categoria WHERE producto_id = ?')->execute([$productoId]);
    $ins = $pdo->prepare('INSERT INTO producto_categoria (producto_id, categoria_id) VALUES (?, ?)');
    foreach ($ids as $cid) $ins->execute([$productoId, $cid]);
}

function producto_existe(PDO $pdo, int $id): bool {
    $c = $pdo->prepare('SELECT COUNT(*) FROM producto WHERE id = ? AND deleted_at IS NULL');
    $c->execute([$id]);
    return $c->fetchColumn() > 0;
}

$d = cuerpo_json();
$accion = $d['action'] ?? '';

if ($accion === 'crear') {
    $p = datos_producto($pdo, $d);
    $slug = slug_unico($pdo, 'producto', slugificar($p['nombre']));
    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO producto (nombre, slug, descripcion, precio, modalidad, activo, destacado) VALUES (?, ?, ?, ?, ?, 0, ?)')
        ->execute([$p['nombre'], $slug, $p['descripcion'], $p['precio'], $p['modalidad'], $p['destacado']]);
    $id = (int)$pdo->lastInsertId();
    guardar_categorias($pdo, $id, $p['categorias']);
    $pdo->commit();
    responder(['ok' => true, 'id' => $id], 201);
}

if ($accion === 'editar') {
    $id = (int)($d['id'] ?? 0);
    if (!producto_existe($pdo, $id)) responder(['error' => 'Producto no encontrado.'], 404);
    $p = datos_producto($pdo, $d);
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE producto SET nombre = ?, descripcion = ?, precio = ?, modalidad = ?, destacado = ? WHERE id = ?')
        ->execute([$p['nombre'], $p['descripcion'], $p['precio'], $p['modalidad'], $p['destacado'], $id]);
    guardar_categorias($pdo, $id, $p['categorias']);
    $pdo->commit();
    responder(['ok' => true]);
}

if ($accion === 'estado') {
    $id = (int)($d['id'] ?? 0);
    $pdo->beginTransaction();
    $producto = $pdo->prepare('SELECT id FROM producto WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
    $producto->execute([$id]);
    if (!$producto->fetchColumn()) {
        $pdo->rollBack();
        responder(['error' => 'Producto no encontrado.'], 404);
    }
    $publicar = !empty($d['activo']);
    if ($publicar) {
        // E-05: un producto necesita al menos una imagen para mostrarse en la tienda
        $imgs = $pdo->prepare('SELECT COUNT(*) FROM imagen_producto WHERE producto_id = ?');
        $imgs->execute([$id]);
        if ((int)$imgs->fetchColumn() === 0) {
            $pdo->rollBack();
            responder(['error' => 'Para publicar el producto sube al menos una imagen.'], 422);
        }
    }
    $pdo->prepare('UPDATE producto SET activo = ? WHERE id = ?')->execute([$publicar ? 1 : 0, $id]);
    $pdo->commit();
    responder(['ok' => true]);
}

if ($accion === 'eliminar') {
    $id = (int)($d['id'] ?? 0);
    if (!producto_existe($pdo, $id)) responder(['error' => 'Producto no encontrado.'], 404);
    // Borrado lógico: el registro queda para que los pedidos antiguos no se rompan.
    $pdo->prepare('UPDATE producto SET deleted_at = NOW(), activo = 0 WHERE id = ?')->execute([$id]);
    responder(['ok' => true]);
}

responder(['error' => 'Acción no válida.'], 400);
