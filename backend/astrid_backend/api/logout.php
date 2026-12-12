<?php
require __DIR__ . '/_auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder(['error' => 'Método no permitido.'], 405);
requerir_admin();
$_SESSION = [];
session_destroy();
responder(['ok' => true]);
