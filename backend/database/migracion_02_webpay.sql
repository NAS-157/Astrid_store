-- Migración 02: datos que entrega Webpay Plus al confirmar un pago.
-- Ejecutar UNA vez en phpMyAdmin sobre la base store_astrid (pestaña SQL) SOLO si la base
-- se creó antes de esta versión. Si importaste el schema.sql nuevo, NO hace falta.
USE store_astrid;

ALTER TABLE pago
  ADD COLUMN codigo_autorizacion VARCHAR(20) NULL AFTER fecha_pago,
  ADD COLUMN tarjeta_ultimos CHAR(4) NULL AFTER codigo_autorizacion,
  ADD COLUMN tipo_pago VARCHAR(10) NULL AFTER tarjeta_ultimos;
