-- Migración 01: modalidad de venta (carrito / cotización) y datos de checkout.
-- Ejecutar UNA vez en phpMyAdmin sobre la base store_astrid (pestaña SQL).
USE store_astrid;
SET NAMES utf8mb4; -- evita que tildes y ñ se guarden mal, se importe como se importe

-- compra     = carrito y pago en línea
-- cotizacion = personalizado: se conversa y cotiza por WhatsApp (nunca entra al carrito)
-- ambas      = el cliente elige comprar tal cual o personalizar
ALTER TABLE producto
  ADD COLUMN modalidad ENUM('compra','cotizacion','ambas') NOT NULL DEFAULT 'compra' AFTER precio;

-- Webpay se activa cuando esté construido (pasa a 1 entonces)
UPDATE metodo_pago SET activo = 0 WHERE nombre = 'Webpay Plus';

INSERT INTO configuracion (clave, valor, descripcion) VALUES
  ('transferencia_datos',
   'PLACEHOLDER: banco, tipo de cuenta, número, RUT y correo para transferencias',
   'Texto que ve el cliente al elegir pagar por transferencia');
