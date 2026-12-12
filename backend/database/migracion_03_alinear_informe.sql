-- Migración 03: alinea la base con las especificaciones del informe (E-05, E-08, E-10).
-- Ejecutar UNA vez en phpMyAdmin sobre la base store_astrid SOLO si la base se creó antes de esta
-- versión. Si importaste el schema.sql nuevo, NO hace falta.
USE store_astrid;

-- E-05: el nombre de un producto admite hasta 150 caracteres
ALTER TABLE producto
  MODIFY nombre VARCHAR(150) NOT NULL,
  MODIFY slug VARCHAR(170) NOT NULL;

-- E-08: estados del pedido según el informe: "anulado" (antes "cancelado") y sin "listo"
UPDATE estado_pedido SET nombre = 'anulado' WHERE nombre = 'cancelado';
UPDATE pedido SET estado_pedido_id = (SELECT id FROM (SELECT id FROM estado_pedido WHERE nombre = 'en_produccion') t)
 WHERE estado_pedido_id = (SELECT id FROM (SELECT id FROM estado_pedido WHERE nombre = 'listo') t2);
DELETE FROM estado_pedido WHERE nombre = 'listo';

-- E-10: los datos del sitio se guardan como enlaces (URL)
INSERT INTO configuracion (clave, valor, descripcion)
  SELECT 'whatsapp_url', CONCAT('https://wa.me/', valor), 'Enlace de WhatsApp de Astrid, formato https://wa.me/569XXXXXXXX'
    FROM configuracion WHERE clave = 'whatsapp';
INSERT INTO configuracion (clave, valor, descripcion)
  SELECT 'instagram_url', CONCAT('https://www.instagram.com/', valor), 'Enlace al Instagram de la tienda'
    FROM configuracion WHERE clave = 'instagram';
DELETE FROM configuracion WHERE clave IN ('whatsapp', 'instagram');

-- Los datos bancarios los envía la dueña por WhatsApp (CU-08): el sitio ya no los guarda
DELETE FROM configuracion WHERE clave = 'transferencia_datos';
