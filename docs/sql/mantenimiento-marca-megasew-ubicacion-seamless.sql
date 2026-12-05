-- =============================================================================
-- Mantenimiento / Equipos: nueva marca de máquina MEGASEW y nueva ubicación
-- S. SEAMLESS
-- =============================================================================
-- Marca máquina y Ubicación de Equipos (vistas/modulos/mantenimiento/equipos.php)
-- no están en código: salen de la tabla maestra tabla_m_detalle
--   * Marca máquina -> cod_tabla = 'TMAR' (siguiente libre: 018)
--   * Ubicación     -> cod_tabla = 'TUBI' (siguiente libre: 021)
-- Al guardar un equipo, equipos_jf.cod_marca_equi / cod_ubicacion guardan el
-- cod_argumento y el nombre se resuelve contra esta tabla (también en
-- Mantenimiento y en el reporte de máquinas). No requiere cambios de código.
-- Idempotente: no duplica si el código o el nombre ya existen.
-- =============================================================================

-- 1) Marca de máquina MEGASEW
INSERT INTO tabla_m_detalle (
    cod_argumento, cod_local, cod_entidad, cod_tabla,
    des_larga, des_corta, valor_1, valor_2, valor_3, valor_4, valor_5,
    estado, fecreg, usureg, pcreg
)
SELECT '018', '01', '01', 'TMAR',
       'MEGASEW', '', 0, 0, '', '', '',
       '1', NOW(), '', ''
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM tabla_m_detalle
    WHERE cod_tabla = 'TMAR'
      AND (cod_argumento = '018' OR UPPER(des_larga) = 'MEGASEW')
);

-- 2) Ubicación S. SEAMLESS (patrón S. TRUSAS / S. BRASIERES)
INSERT INTO tabla_m_detalle (
    cod_argumento, cod_local, cod_entidad, cod_tabla,
    des_larga, des_corta, valor_1, valor_2, valor_3, valor_4, valor_5,
    estado, fecreg, usureg, pcreg
)
SELECT '021', '01', '01', 'TUBI',
       'S. SEAMLESS', '', 0, 0, '', '', '',
       '1', NOW(), '', ''
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM tabla_m_detalle
    WHERE cod_tabla = 'TUBI'
      AND (cod_argumento = '021' OR UPPER(des_larga) = 'S. SEAMLESS')
);

-- 3) Verificación
SELECT cod_tabla, cod_argumento, des_larga, estado
FROM tabla_m_detalle
WHERE (cod_tabla = 'TMAR' AND UPPER(des_larga) = 'MEGASEW')
   OR (cod_tabla = 'TUBI' AND UPPER(des_larga) = 'S. SEAMLESS');
