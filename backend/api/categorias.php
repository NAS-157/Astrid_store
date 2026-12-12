<?php
// GET api/categorias.php -> categorías activas (para el menú y el filtro del catálogo, E-02)
header('Content-Type: application/json; charset=utf-8');
try {
    require __DIR__ . '/../config.php';
    $filas = $pdo->query('SELECT id, nombre, slug FROM categoria WHERE activa = 1 ORDER BY id')->fetchAll();
    foreach ($filas as &$f) { $f['id'] = (int)$f['id']; }
    echo json_encode($filas, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'No se pudieron cargar las categorías.']);
}
