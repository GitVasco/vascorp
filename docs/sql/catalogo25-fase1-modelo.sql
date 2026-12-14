-- =============================================================================
-- Catálogo 25 SUNAT — Fase 1 (maestro por modelo)
-- Diseño: docs/efact/CATALOGO-25-diseno.md
-- Columna opcional en modelojf:
--   NULL  = usar el recomendado de la línea (exp_partida_lineajf)
--   ''    = forzar vacío (no enviar código)
--   8 dig = override manual
-- Idempotente.
-- =============================================================================

SET @existe := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'modelojf'
      AND COLUMN_NAME = 'cod_producto_sunat'
);
SET @sql := IF(@existe = 0,
    'ALTER TABLE modelojf ADD COLUMN cod_producto_sunat VARCHAR(8) NULL DEFAULT NULL COMMENT ''Cat. 25 SUNAT; NULL=recomendado línea; vacío=no enviar; 8 dig=override. docs/efact/CATALOGO-25-diseno.md'' AFTER cod_unidad',
    'SELECT ''cod_producto_sunat ya existe''');
PREPARE st FROM @sql;
EXECUTE st;
DEALLOCATE PREPARE st;
