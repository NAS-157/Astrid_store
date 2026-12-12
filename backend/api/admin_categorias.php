<?php
require __DIR__ . '/_auth.php';
requerir_admin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filas = $pdo->query(
        "SELECT c.id, c.nombre, c.activa,
                (SELECT COUNT(*) FROM producto_categoria pc
                   JOIN producto p ON p.id = pc.producto_id AND p.deleted_at IS NULL
                  WHERE pc.categoria_id = c.id) AS cantidad
           FROM categoria c ORDER BY c.id"
    )->fetchAll();
    foreach ($filas as &$f) { $f['id'] = (int)$f['id']; $f['cantidad'] = (int)$f['cantidad']; $f['activa'] = (bool)$f['activa']; }
    responder($filas);
}

$d = cuerpo_json();
$accion = $d['action'] ?? '';

// E-07: nombre de 2 a 80 caracteres, sin repetirse
function nombre_categoria(PDO $pdo, array $d, int $exceptoId = 0): string {
    $nombre = trim((string)($d['nombre'] ?? ''));
    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 80) responder(['error' => 'El nombre debe tener entre 2 y 80 caracteres.'], 422);
    $existe = $pdo->prepare('SELECT COUNT(*) FROM categoria WHERE nombre = ? AND id <> ?');
    $existe->execute([$nombre, $exceptoId]);
    if ($existe->fetchColumn() > 0) responder(['error' => 'Esa categoría ya existe.'], 409);
    return $nombre;
}

if ($accion === 'crear') {
    $nombre = nombre_categoria($pdo, $d);
    $activa = array_key_exists('activa', $d) ? (!empty($d['activa']) ? 1 : 0) : 1;   // por defecto activa
    $slug = slug_unico($pdo, 'categoria', slugificar($nombre));
    $pdo->prepare('INSERT INTO categoria (nombre, slug, activa) VALUES (?, ?, ?)')->execute([$nombre, $slug, $activa]);
    responder(['ok' => true, 'id' => (int)$pdo->lastInsertId()], 201);
}

if ($accion === 'editar') {
    $id = (int)($d['id'] ?? 0);
    $existe = $pdo->prepare('SELECT COUNT(*) FROM categoria WHERE id = ?');
    $existe->execute([$id]);
    if ($existe->fetchColumn() == 0) responder(['error' => 'Categoría no encontrada.'], 404);
    $nombre = nombre_categoria($pdo, $d, $id);
    $activa = !empty($d['activa']) ? 1 : 0;
    $pdo->prepare('UPDATE categoria SET nombre = ?, activa = ? WHERE id = ?')->execute([$nombre, $activa, $id]);
    responder(['ok' => true]);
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
