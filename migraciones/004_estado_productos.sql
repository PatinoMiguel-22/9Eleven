-- 004: estado de activación de productos.
-- Migración aditiva: conserva todos los productos existentes y los deja activos.
-- Ejecutar una sola vez sobre la base de datos existente antes de desplegar el código
-- que consulta o actualiza productos.activo.

ALTER TABLE productos
    ADD COLUMN IF NOT EXISTS activo TINYINT(1) NOT NULL DEFAULT 1
    AFTER stockMinimo;

