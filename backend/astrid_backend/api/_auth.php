<?php
// Utilidades compartidas por la API del panel de administración.
// El guion bajo indica que es un archivo interno (no se llama desde el navegador).
require_once __DIR__ . '/../config.php';

set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage());
    responder(['error' => 'Ocurrió un error en el servidor.'], 500);
});

function responder($datos, int $codigo = 200): void {
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function cuerpo_json(): array {
    $datos = json_decode(file_get_contents('php://input'), true);
    return is_array($datos) ? $datos : [];
}

function iniciar_sesion_segura(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,                       // JavaScript no puede leer la cookie
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),  // en el hosting con HTTPS se activa solo
    ]);
    session_name('astrid_sid');
    session_start();
}

// Corta la petición si no hay un administrador con sesión iniciada.
// En peticiones que modifican datos exige además el token CSRF.
function requerir_admin(): array {
    iniciar_sesion_segura();
    if (empty($_SESSION['usuario'])) {
        responder(['error' => 'Debes iniciar sesión.'], 401);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
            responder(['error' => 'Token de seguridad inválido. Recarga la página.'], 403);
        }
    }
    return $_SESSION['usuario'];
}

function slugificar(string $texto): string {
    $mapa = ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n',
             'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','Ü'=>'u','Ñ'=>'n'];
    $texto = mb_strtolower(strtr($texto, $mapa), 'UTF-8');
    $texto = trim(preg_replace('/[^a-z0-9]+/', '-', $texto), '-');
    return $texto !== '' ? $texto : 'item';
}

function slug_unico(PDO $pdo, string $tabla, string $base): string {
    if (!in_array($tabla, ['producto', 'categoria'], true)) {
        throw new InvalidArgumentException('Tabla no permitida');
    }
    $slug = $base;
    $n = 2;
    $consulta = $pdo->prepare("SELECT COUNT(*) FROM $tabla WHERE slug = ?");
    while (true) {
        $consulta->execute([$slug]);
        if ((int)$consulta->fetchColumn() === 0) return $slug;
        $slug = $base . '-' . $n++;
    }
}
