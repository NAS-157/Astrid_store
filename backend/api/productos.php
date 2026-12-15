<?php
// GET api/productos.php              -> todos los productos publicados
// GET api/productos.php?destacados=1 -> solo los recomendados
header('Content-Type: application/json; charset=utf-8');

try {
    require __DIR__ . '/../config.php';

    $sql = "SELECT p.id, p.nombre, p.slug, p.descripcion, p.precio, p.modalidad, p.destacado,
                   MIN(c.nombre) AS categoria
              FROM producto p
              LEFT JOIN producto_categoria pc ON pc.producto_id = p.id
              LEFT JOIN categoria c ON c.id = pc.categoria_id AND c.activa = 1
             WHERE p.activo = 1 AND p.deleted_at IS NULL";

    if (isset($_GET['destacados'])) {
        $sql .= " AND p.destacado = 1";
    }
    $sql .= " GROUP BY p.id ORDER BY p.id";

    $filas = $pdo->query($sql)->fetchAll();
    $imagenes = [];
    if ($filas) {
        $ids = array_column($filas, 'id');
        $marcadores = implode(', ', array_fill(0, count($ids), '?'));
        $consulta = $pdo->prepare("SELECT producto_id, url FROM imagen_producto
            WHERE producto_id IN ($marcadores)
            ORDER BY producto_id, es_principal DESC, orden, id");
        $consulta->execute($ids);
        foreach ($consulta->fetchAll() as $imagen) {
            $imagenes[(int)$imagen['producto_id']][] = url_publica($imagen['url']);
        }
    }
    // Todas las categorías activas de cada producto (un producto puede estar en varias)
    $cats = [];
    foreach ($pdo->query(
        'SELECT pc.producto_id, c.nombre FROM producto_categoria pc JOIN categoria c ON c.id = pc.categoria_id AND c.activa = 1 ORDER BY c.id'
    )->fetchAll() as $c) {
        $cats[(int)$c['producto_id']][] = $c['nombre'];
    }
    foreach ($filas as &$f) {
        $f['imagenes'] = $imagenes[(int)$f['id']] ?? [];
        $f['imagen'] = $f['imagenes'][0] ?? null;
        $f['categorias'] = $cats[(int)$f['id']] ?? [];
    }
    unset($f);
    echo json_encode($filas, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log($e->getMessage());          // el detalle va al log, no al cliente
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo cargar el catálogo.']);
}
