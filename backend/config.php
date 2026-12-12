<?php
// Conexión a la base de datos. Lee los datos desde el archivo .env,
// así el mismo código sirve en XAMPP y en el hosting.

$rutaEnv = __DIR__ . '/.env';
if (!is_file($rutaEnv)) {
    http_response_code(500);
    exit('Falta el archivo .env (copia .env.example como .env y complétalo).');
}
$env = parse_ini_file($rutaEnv);

// Hora de Chile: afecta al código de pedido (SA-AAAA-0001) y a las fechas guardadas.
date_default_timezone_set('America/Santiago');

// APP_ENV=desarrollo muestra errores en pantalla; cualquier otro valor los oculta (modo seguro).
$esDesarrollo = ($env['APP_ENV'] ?? 'produccion') === 'desarrollo';
ini_set('display_errors', $esDesarrollo ? '1' : '0');
error_reporting(E_ALL);

$dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=utf8mb4',
    $env['DB_HOST'],
    $env['DB_NAME']
);

$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$pdo = new PDO($dsn, $env['DB_USER'], $env['DB_PASS'], $opciones);

// ---------------------------------------------------------------------
// Ayudas compartidas
// ---------------------------------------------------------------------

// Convierte la ruta guardada en la base (ej. "uploads/productos/x.jpg") en una dirección
// que el navegador pueda abrir, sin importar en qué carpeta o dominio esté instalado el backend.
function url_publica(?string $ruta): ?string {
    if ($ruta === null || $ruta === '') return null;
    if (preg_match('#^(https?:)?//#i', $ruta)) return $ruta;
    $base = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
    return $base . '/' . ltrim($ruta, '/');
}

// Dirección absoluta de la carpeta backend (para el retorno de Webpay).
function url_base_backend(): string {
    global $env;
    $fija = rtrim((string)($env['APP_URL'] ?? ''), '/');
    if ($fija !== '') return $fija;
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $base;
}

// Enlaces de contacto guardados en la tabla configuracion (E-10 del informe).
// El front usa el número solo con dígitos (56912345678) para armar sus propios enlaces de WhatsApp.
function whatsapp_digitos(?string $url): string {
    return preg_replace('/\D/', '', (string)$url);
}
