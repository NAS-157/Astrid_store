-- Ejecutar en la base existente de Store Astrid antes de actualizar el backend.
ALTER TABLE pago ADD COLUMN orden_webpay VARCHAR(26) NULL UNIQUE;
