-- =============================================================================
-- Índices para la consulta ODBC/Excel de programación semanal
-- Archivo: docs/sql/indices-programacion-taller-semana-odbc.sql
-- Consulta: docs/sql/programacion-taller-semana-odbc.sql
-- BD: MariaDB 10.1 (vasco). Verificado en producción (solo lectura) el 2026-12-03:
-- ninguna de estas tablas tenía índice por `codigo`, `articulo` u `ordencorte`
-- salvo almacencorte_detallejf(articulo, saldo_taller) y articulojf(modelo, ...).
-- =============================================================================
-- IMPORTANTE — LEER ANTES DE EJECUTAR
-- -----------------------------------------------------------------------------
-- • NO ejecutado aún en producción. La consulta ya bajó de ~14,9 s a ~1,8 s solo
--   reescribiéndola; estos índices atacan lo que queda (el JOIN a ordencortejf por
--   `codigo` sin índice medía ~1,6 s de esos 1,8 s).
-- • Ejecutar UN índice a la vez, en horario de baja carga. Son tablas chicas
--   (~42 mil filas las más grandes), así que cada uno debería tardar segundos,
--   pero en MariaDB 10.1 puede bloquear escrituras mientras se crea.
-- • Antes de cada uno: SHOW INDEX FROM <tabla>;  si ya existe un índice igual o
--   con el mismo prefijo de columnas, omitir esa línea (CREATE INDEX sin
--   IF NOT EXISTS da error si el NOMBRE ya existe, no si hay uno parecido:
--   ante la duda, revisar primero).
-- • Monitorear con SHOW PROCESSLIST; durante la creación.
-- • NO crear índices UNIQUE sobre `codigo`: ordencortejf y almacencortejf tienen
--   códigos repetidos hoy (ej. ordencortejf 267 y 3169, dos filas cada uno).
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 0) Diagnóstico previo (no crea nada)
-- -----------------------------------------------------------------------------
-- SHOW INDEX FROM ordencortejf;
-- SHOW INDEX FROM detalles_ordencortejf;
-- SHOW INDEX FROM almacencortejf;
-- SHOW INDEX FROM almacencorte_detallejf;
-- SHOW INDEX FROM articulojf;

-- -----------------------------------------------------------------------------
-- 1) ordencortejf — PRIORITARIO. La consulta busca fecha/estado por `codigo`
--    (fecha_oc y filtro o.estado <> 'Cerrado' de los saldos) y hoy `codigo`
--    no tiene índice: cada búsqueda barre las 609 filas / hace join por buffer.
-- -----------------------------------------------------------------------------
CREATE INDEX idx_ordencortejf_codigo
    ON ordencortejf (codigo, estado, fecha);

-- -----------------------------------------------------------------------------
-- 2) detalles_ordencortejf — saldos por artículo+OC. Hoy solo tiene la PK (id):
--    los 4 agregados de saldo barren las ~42 mil filas y agrupan con tabla
--    temporal. Este índice cubre filtro (estado, saldo) + GROUP BY + SUM.
-- -----------------------------------------------------------------------------
CREATE INDEX idx_detalles_ocjf_articulo_oc
    ON detalles_ordencortejf (articulo, ordencorte, estado, saldo);

-- -----------------------------------------------------------------------------
-- 3) almacencortejf — JOIN por `codigo` + rango de fecha del año en curso
--    (ac.fecha >= MAKEDATE(YEAR(NOW()),1) ...). Hoy solo tiene la PK (id).
-- -----------------------------------------------------------------------------
CREATE INDEX idx_almacencortejf_codigo_fecha
    ON almacencortejf (codigo, fecha);

-- -----------------------------------------------------------------------------
-- 4) almacencorte_detallejf — saldos de almacén de corte por artículo+OC.
--    Ya existe idx_articulo_saldo_taller (articulo, saldo_taller); este agrega
--    `ordencorte` (clave del GROUP BY) y cubre saldo_taller/cantidad/almacencorte.
--    No borrar el existente: lo usa el envío a taller.
-- -----------------------------------------------------------------------------
CREATE INDEX idx_almacencorte_detjf_articulo_oc
    ON almacencorte_detallejf (articulo, ordencorte, almacencorte, saldo_taller, cantidad);

-- -----------------------------------------------------------------------------
-- NO requiere índice nuevo:
-- • articulojf: ya tiene idx_articulo_modelo_estado_variante (modelo, estado,
--   cod_color, cod_talla, articulo). Con el CONVERT(... USING latin1) de la
--   consulta el optimizador ya lo usa por `modelo` (~6 filas por modelo).
-- • programacion_taller_semanajf: idx_pts_oc (modelo, cod_color, ordencorte)
--   ya cubre los NOT EXISTS de "NO PRIORIZADO".
-- • programacion_taller_prioridadjf: uk_ptp_modelo_color_oc_taller ídem.
-- • sectorjf / modelojf / marcasjf: modelojf.modelo es PK; sectorjf son 21 filas.
-- =============================================================================
