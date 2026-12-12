<?php
// SE USA UNA SOLA VEZ para crear la cuenta de la administradora.
// Después de crearla, BORRA ESTE ARCHIVO.
require __DIR__ . '/config.php';

// Solo desde el computador local, o en el hosting con un token temporal definido en el .env
// (SETUP_TOKEN=algo-largo-y-secreto) y usando la dirección setup_admin.php?token=ESE_VALOR
$token = (string)($env['SETUP_TOKEN'] ?? '');
$esLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$conToken = $token !== '' && hash_equals($token, (string)($_GET['token'] ?? ''));
if (!$esLocal && !$conToken) {
    http_response_code(403);
    exit('Acceso no permitido.');
}

$ya = $pdo->query("SELECT COUNT(*) FROM usuario u JOIN rol r ON r.id = u.rol_id WHERE r.nombre = 'administrador'")->fetchColumn();
$mensaje = '';
$creado = false;

if ($ya > 0) {
    $mensaje = 'Ya existe una administradora. Borra este archivo (setup_admin.php).';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $clave = (string)($_POST['password'] ?? '');

    if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'Revisa el nombre y el correo.';
    } elseif (strlen($clave) < 10) {
        $mensaje = 'La contraseña debe tener al menos 10 caracteres.';
    } else {
        $rolId = $pdo->query("SELECT id FROM rol WHERE nombre = 'administrador'")->fetchColumn();
        $pdo->prepare('INSERT INTO usuario (rol_id, nombre, email, password) VALUES (?, ?, ?, ?)')
            ->execute([$rolId, $nombre, $email, password_hash($clave, PASSWORD_DEFAULT)]);
        $creado = true;
        $mensaje = 'Listo. La administradora fue creada. Ahora BORRA el archivo setup_admin.php.';
    }
}
?>
<!doctype html>
<html lang="es-CL"><head><meta charset="utf-8"><title>Crear administradora</title>
<style>body{font-family:sans-serif;max-width:420px;margin:40px auto;padding:0 16px}input{display:block;width:100%;padding:8px;margin:6px 0 14px;box-sizing:border-box}button{padding:10px 18px}</style></head>
<body>
<h1>Crear administradora</h1>
<?php if ($mensaje): ?><p><strong><?= htmlspecialchars($mensaje) ?></strong></p><?php endif; ?>
<?php if (!$creado && $ya == 0): ?>
<form method="post">
  <label>Nombre<input name="nombre" required></label>
  <label>Correo<input name="email" type="email" required></label>
  <label>Contraseña (mínimo 10 caracteres)<input name="password" type="password" minlength="10" required></label>
  <button type="submit">Crear</button>
</form>
<?php endif; ?>
</body></html>
