<?php
require __DIR__ . '/_auth.php';
requerir_admin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filas = $pdo->query(
        "SELECT p.id, p.nombre, p.slug, p.descripcion, p.precio, p.modalidad, p.activo, p.destacado,
                c.id AS categoria_id, c.nombre AS categoria
           FROM producto p
           LEFT JOIN categoria c
             ON c.id = (SELECT MIN(pc.categoria_id) FROM producto_categoria pc WHERE pc.producto_id = p.id)
          WHERE p.deleted_at IS NULL
          ORDER BY p.id DESC"
    )->fetchAll();
    foreach ($filas as &$f) {
        $f['id'] = (int)$f['id'];
        $f['precio'] = (int)$f['precio'];
        $f['activo'] = (bool)$f['activo'];
        $f['destacado'] = (bool)$f['destacado'];
        $f['categoria_id'] = $f['categoria_id'] !== null ? (int)$f['categoria_id'] : null;
    }
    responder($filas);
}

// Valida y limpia los datos de un producto. Todo se revisa en el servidor,
// aunque el navegador ya lo haya revisado: el navegador no es de fiar.
function datos_producto(PDO $pdo, array $d): array {
    $nombre = trim((string)($d['nombre'] ?? ''));
    $descripcion = trim((string)($d['descripcion'] ?? ''));
    $precio = $d['precio'] ?? null;
    $categoriaId = (int)($d['categoria_id'] ?? 0);
    $modalidad = (string)($d['modalidad'] ?? 'compra');

    if ($nombre === '' || mb_strlen($nombre) > 120) responder(['error' => 'El nombre es obligatorio (máx. 120 caracteres).'], 422);
    if (mb_strlen($descripcion) > 2000) responder(['error' => 'La descripción es demasiado larga.'], 422);
    if (!is_numeric($precio) || $precio < 0 || $precio > 99999999) responder(['error' => 'El precio no es válido.'], 422);

    if (!in_array($modalidad, ['compra', 'cotizacion', 'ambas'], true)) responder(['error' => 'Modalidad de venta no válida.'], 422);

    $existe = $pdo->prepare('SELECT COUNT(*) FROM categoria WHERE id = ?');
    $existe->execute([$categoriaId]);
    if ($existe->fetchColumn() == 0) responder(['error' => 'Elige una categoría válida.'], 422);

    return [
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'precio' => (int)$precio,
        'modalidad' => $modalidad,
        'categoria_id' => $categoriaId,
        'destacado' => !empty($d['destacado']) ? 1 : 0,
    ];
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
    $pdo->prepare('INSERT INTO producto_categoria (producto_id, categoria_id) VALUES (?, ?)')->execute([$id, $p['categoria_id']]);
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
    $pdo->prepare('DELETE FROM producto_categoria WHERE producto_id = ?')->execute([$id]);
    $pdo->prepare('INSERT INTO producto_categoria (producto_id, categoria_id) VALUES (?, ?)')->execute([$id, $p['categoria_id']]);
    $pdo->commit();
    responder(['ok' => true]);
}

if ($accion === 'estado') {
    $id = (int)($d['id'] ?? 0);
    if (!producto_existe($pdo, $id)) responder(['error' => 'Producto no encontrado.'], 404);
    $pdo->prepare('UPDATE producto SET activo = ? WHERE id = ?')->execute([!empty($d['activo']) ? 1 : 0, $id]);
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
