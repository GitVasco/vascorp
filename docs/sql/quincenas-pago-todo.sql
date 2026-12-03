-- =============================================================================
-- Quincenas: modo de pago destajo (histórico vs todo lo producido)
-- Archivo: docs/sql/quincenas-pago-todo.sql
-- =============================================================================
-- pago_todo = 0 → histórico: excluye BRASIER/SEAMLESS (salvo 10411-10413)
-- pago_todo = 1 → paga toda la producción con precio, sin filtrar tipo de prenda
--
-- Quincenas YA existentes quedan en 0 (histórico) al agregar la columna.
-- Quincenas NUEVAS se crean con pago_todo = 1 desde PHP (check activo).
--
-- Si la columna ya existe, omitir el ALTER.
-- =============================================================================

ALTER TABLE quincenasjf
    ADD COLUMN pago_todo TINYINT(1) NOT NULL DEFAULT 0
        COMMENT '0=filtro tipo prenda (histórico); 1=pagar todo lo producido'
        AFTER fin;
