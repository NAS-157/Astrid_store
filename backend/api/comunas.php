<?php
// GET api/comunas.php -> regiones y comunas de Chile, para el formulario de despacho (E-04)
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=86400');
try {
    require __DIR__ . '/../lib/comunas.php';
    echo json_encode(comunas_por_region(), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo cargar la lista de comunas.']);
}
