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
