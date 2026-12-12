-- Activa Webpay Plus como forma de pago en el checkout.
-- Ejecutar SOLO cuando: (1) ya corriste "composer install" y (2) el .env tiene WEBPAY_ENV configurado.
-- Para desactivarlo de nuevo: cambia el 1 por un 0.
UPDATE metodo_pago SET activo = 1 WHERE nombre = 'Webpay Plus';
