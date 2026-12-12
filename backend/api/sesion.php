<?php
// Dice si hay sesión iniciada (y entrega el token CSRF) para que admin.js decida qué mostrar.
require __DIR__ . '/_auth.php';
iniciar_sesion_segura();

if (empty($_SESSION['usuario'])) responder(['autenticado' => false]);
responder([
    'autenticado' => true,
    'nombre' => $_SESSION['usuario']['nombre'],
    'csrf' => $_SESSION['csrf'],
]);
