<?php
// GET api/productos.php              -> todos los productos publicados
// GET api/productos.php?destacados=1 -> solo los recomendados
header('Content-Type: application/json; charset=utf-8');

try {
    require __DIR__ . '/../config.php';

    $sql = "SELECT p.id, p.nombre, p.slug, p.descripcion, p.precio, p.modalidad, p.destacado,
                   MIN(c.nombre) AS categoria,
                   (SELECT i.url FROM imagen_producto i
                     WHERE i.producto_id = p.id
                     ORDER BY i.es_principal DESC, i.orden ASC LIMIT 1) AS imagen
              FROM producto p
              LEFT JOIN producto_categoria pc ON pc.producto_id = p.id
              LEFT JOIN categoria c ON c.id = pc.categoria_id AND c.activa = 1
             WHERE p.activo = 1 AND p.deleted_at IS NULL";

    if (isset($_GET['destacados'])) {
        $sql .= " AND p.destacado = 1";
    }
    $sql .= " GROUP BY p.id ORDER BY p.id";

    $filas = $pdo->query($sql)->fetchAll();
    // Todas las categorías activas de cada producto (un producto puede estar en varias)
    $cats = [];
    foreach ($pdo->query(
        'SELECT pc.producto_id, c.nombre FROM producto_categoria pc JOIN categoria c ON c.id = pc.categoria_id AND c.activa = 1 ORDER BY c.id'
    )->fetchAll() as $c) {
        $cats[(int)$c['producto_id']][] = $c['nombre'];
    }
    foreach ($filas as &$f) {
        $f['imagen'] = url_publica($f['imagen']);
        $f['categorias'] = $cats[(int)$f['id']] ?? [];
    }
    unset($f);
    echo json_encode($filas, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log($e->getMessage());          // el detalle va al log, no al cliente
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo cargar el catálogo.']);
}
