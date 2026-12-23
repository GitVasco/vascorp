-- =============================================================================
-- Índice para el módulo /errores (cuadre venta vs movimientos)
-- =============================================================================
-- La tabla de movimientos del año no tiene índice por tipo + documento, así que
-- cada revisión recorre ~1 millón de filas. Con este índice (cubre también total)
-- la suma por documento se resuelve solo desde el índice.
--
-- Verificar antes:  SHOW INDEX FROM movimientosjf_2026;
-- Ejecutar fuera de horario: en tablas grandes el ALTER puede tardar unos minutos.
-- Repetir para cada año que se quiera revisar rápido (y al crear la tabla del año nuevo).
-- =============================================================================

ALTER TABLE movimientosjf_2026 ADD INDEX idx_mov_2026_tipo_documento (tipo, documento, total);
ALTER TABLE movimientosjf_2025 ADD INDEX idx_mov_2025_tipo_documento (tipo, documento, total);
