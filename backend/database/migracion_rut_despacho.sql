-- Aplicar una sola vez a bases existentes antes de actualizar el backend.
ALTER TABLE pedido ADD COLUMN rut_despacho VARCHAR(10) NULL AFTER comuna;
