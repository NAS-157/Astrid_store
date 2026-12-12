<?php
require __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder(['error' => 'Método no permitido.'], 405);
iniciar_sesion_segura();

$d = cuerpo_json();
$email = trim((string)($d['email'] ?? ''));
$clave = (string)($d['password'] ?? '');

$consulta = $pdo->prepare(
    "SELECT u.id, u.nombre, u.password, r.nombre AS rol
       FROM usuario u JOIN rol r ON r.id = u.rol_id
      WHERE u.email = ? AND u.activo = 1 AND r.nombre IN ('administrador','ayudante')"
);
$consulta->execute([$email]);
$usuario = $consulta->fetch();

if (!$usuario || !password_verify($clave, $usuario['password'])) {
    usleep(400000); // pequeña espera: frena intentos automáticos
    responder(['error' => 'Correo o contraseña incorrectos.'], 401);
}

session_regenerate_id(true); // evita fijación de sesión
$_SESSION['usuario'] = ['id' => (int)$usuario['id'], 'nombre' => $usuario['nombre'], 'rol' => $usuario['rol']];
$_SESSION['csrf'] = bin2hex(random_bytes(32));

responder(['autenticado' => true, 'nombre' => $usuario['nombre'], 'csrf' => $_SESSION['csrf']]);
