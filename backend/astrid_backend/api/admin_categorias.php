<?php
require __DIR__ . '/_auth.php';
requerir_admin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filas = $pdo->query(
        "SELECT c.id, c.nombre,
                (SELECT COUNT(*) FROM producto_categoria pc
                   JOIN producto p ON p.id = pc.producto_id AND p.deleted_at IS NULL
                  WHERE pc.categoria_id = c.id) AS cantidad
           FROM categoria c ORDER BY c.id"
    )->fetchAll();
    foreach ($filas as &$f) { $f['id'] = (int)$f['id']; $f['cantidad'] = (int)$f['cantidad']; }
    responder($filas);
}

$d = cuerpo_json();
$accion = $d['action'] ?? '';

if ($accion === 'crear') {
    $nombre = trim((string)($d['nombre'] ?? ''));
    if ($nombre === '' || mb_strlen($nombre) > 80) responder(['error' => 'Nombre inválido.'], 422);
    $existe = $pdo->prepare('SELECT COUNT(*) FROM categoria WHERE nombre = ?');
    $existe->execute([$nombre]);
    if ($existe->fetchColumn() > 0) responder(['error' => 'Esa categoría ya existe.'], 409);
    $slug = slug_unico($pdo, 'categoria', slugificar($nombre));
    $pdo->prepare('INSERT INTO categoria (nombre, slug) VALUES (?, ?)')->execute([$nombre, $slug]);
    responder(['ok' => true, 'id' => (int)$pdo->lastInsertId()], 201);
}

if ($accion === 'eliminar') {
    $id = (int)($d['id'] ?? 0);
    $uso = $pdo->prepare(
        'SELECT COUNT(*) FROM producto_categoria pc
           JOIN producto p ON p.id = pc.producto_id AND p.deleted_at IS NULL
          WHERE pc.categoria_id = ?'
    );
    $uso->execute([$id]);
    if ($uso->fetchColumn() > 0) {
        responder(['error' => 'La categoría tiene productos. Cámbiales la categoría antes de eliminarla.'], 409);
    }
    $pdo->prepare('DELETE FROM categoria WHERE id = ?')->execute([$id]);
    responder(['ok' => true]);
}

responder(['error' => 'Acción no válida.'], 400);
