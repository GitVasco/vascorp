-- Plan flujo de producción 2027 — columna articulojf.cierre
-- Correr en la ventana de inventario (sistema sin uso).
-- `servicio` NO cambia de significado: sigue siendo en taller externo + cerrado sin ingresar.
-- `cierre` = solo lo cerrado sin ingresar. En taller externo = servicio - cierre.

-- 1. Respaldo
CREATE TABLE bk_articulojf_cierre_20261231 AS
SELECT articulo, servicio FROM articulojf;

-- 2. Columna nueva
ALTER TABLE articulojf ADD COLUMN cierre INT NOT NULL DEFAULT 0 AFTER servicio;

-- 3. Carga inicial desde los cierres vivos
UPDATE articulojf a
LEFT JOIN (
    SELECT articulo, SUM(cantidad) AS cierre
    FROM cierres_detallejf
    WHERE cantidad > 0
    GROUP BY articulo
) c ON c.articulo = a.articulo
SET a.cierre = IFNULL(c.cierre, 0);

-- 4. Verificación: cierre nunca debería ser mayor que servicio.
--    Si devuelve filas, son descuadres que ya existían (huecos H17-H21): revisarlos con el inventario, no corregir a ciegas.
SELECT articulo, servicio, cierre
FROM articulojf
WHERE cierre > servicio;

-- Reversión
-- ALTER TABLE articulojf DROP COLUMN cierre;
