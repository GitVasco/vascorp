# Reporte: clientes con compras desde S/ 50 por vendedor 08

Excel con una hoja por vendedor cuyo código empieza con `08` (Show Room, Catálogo, Digitales, Liquidación, TikTok, etc.) y los clientes que hicieron **al menos una boleta o factura de S/ 50 o más**.

Uso: base del Gran Sorteo Navideño JackyForm 2026 (corte 22/12/2026 8:00 a. m.).

- Primera versión: 21/12/2026, período 01/01/2026 – 21/12/2026.
- Archivo generado: `clientes_compras_desde_50_vendedores_08_2026.xlsx` (raíz del repo).
- 21/12/2026: se quitaron las proformas y el monto pasó a "desde S/ 50" (antes "mayor a S/ 50"), para cumplir los términos del sorteo.
- Script: [`scripts/reportes/clientes_mayor_50_vendedores_08.py`](../../../scripts/reportes/clientes_mayor_50_vendedores_08.py).

## Cómo actualizarlo

```bash
pip3 install pymysql openpyxl   # solo la primera vez
cd /Users/joel/Proyectos/vascorp

# Año en curso hasta hoy (valores por defecto)
python3 scripts/reportes/clientes_mayor_50_vendedores_08.py

# Otro período / monto / prefijo de vendedor
python3 scripts/reportes/clientes_mayor_50_vendedores_08.py --desde 2027-01-01 --hasta 2027-06-30
python3 scripts/reportes/clientes_mayor_50_vendedores_08.py --monto 100 --prefijo 08 --salida mi_reporte.xlsx
```

| Parámetro | Por defecto | Uso |
|-----------|-------------|-----|
| `--desde` | 1 de enero del año actual | Fecha inicial (`AAAA-MM-DD`) |
| `--hasta` | hoy | Fecha final, inclusive |
| `--monto` | `50` | Una compra cuenta si su total es **igual o mayor** a este monto |
| `--prefijo` | `08` | Vendedores cuyo código empieza así |
| `--salida` | `clientes_compras_desde_{monto}_vendedores_{prefijo}_{año}.xlsx` | Nombre del Excel |

Conexión: misma BD que `modelos/conexion.php` (`192.168.1.64`, BD `vasco`). Se puede cambiar con las variables `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`. Hay que estar en la red de la empresa.

Al terminar, el script imprime en consola los clientes y repetidos por vendedor, que sirve para verificar contra la hoja **Resumen**.

## Reglas del reporte (acordadas con el usuario)

1. **Vendedores**: todos los de `maestrajf` (`tipo_dato='TVEND'`) con código `08%` que **tengan ventas en el período**; los que no venden no generan hoja (ej. `08R` Rosalinda en 2026).
2. **Qué es una compra**: un documento de `ventajf` con
   - `tipo IN ('S02','S03')` → boletas y facturas;
   - `estado <> 'ANULADO'`;
   - `total >= monto` (total **con IGV**; todo está en soles, `tipo_moneda = 1`).
3. **Excluidos a propósito**:
   - `S70` proformas: los términos del sorteo solo aceptan boleta o factura;
   - `S01` guías de remisión: duplican la factura/boleta;
   - `E05` notas de crédito (montos negativos);
   - `S05` faltantes.
4. **Sin repetir dentro de un vendedor**: se agrupa por vendedor + cliente, así cada cliente aparece una sola vez en la hoja de cada vendedor.
5. **Repetidos entre vendedores**: un cliente puede estar en varias hojas. Si es así, la fila va en **amarillo**, con `¿Repetido? = Sí` y la columna **También compró con** dice con qué otros vendedores `08` compró.

## Contenido del Excel

- **Resumen**: por vendedor, cantidad de clientes, cuántos están repetidos con otro vendedor y la suma de las compras que pasan el monto. Arriba, el total de clientes distintos y de repetidos.
- **Una hoja por vendedor** (`08 - SHOW ROOM`, `08C - VTAS CATALOGO`, …), ordenada por la suma de compras, de mayor a menor:

| Columna | Origen |
|---------|--------|
| Código / Nombre / DNI-RUC | `clientesjf.codigo`, `nombre`, `documento` |
| Teléfono | `clientesjf.telefono` (o `telefono2` si está vacío) |
| Ubigeo | `ubigeo` → Departamento / Provincia / Distrito |
| N° compras ≥ S/ 50 | documentos que llegan al monto |
| Mayor compra | `MAX(total)` de esos documentos |
| Total compras ≥ S/ 50 | `SUM(total)` solo de esos documentos (no de todas sus compras) |
| Última compra | `MAX(fecha)` de esos documentos |
| ¿Repetido? / También compró con | aparece con otros vendedores del mismo prefijo |

Cabecera fija y filtros en cada hoja.

## Resultado vigente (2026, sin proformas, desde S/ 50, datos al 21/12)

| Vendedor | Clientes | Repetidos |
|----------|---------:|----------:|
| 08 Show Room | 1,088 | 284 |
| 08C Vtas Catálogo | 422 | 125 |
| 08D Ventas Digitales | 625 | 78 |
| 08DR Vtas Dig Rosalinda | 27 | 18 |
| 08L Venta Liquidación | 876 | 443 |
| 08M Show Room Lima | 59 | 34 |
| 08O Venta Ofertas | 116 | 83 |
| 08P Show Room Prov | 270 | 104 |
| 08T Vtas TikTok | 326 | 76 |

Clientes distintos: **3,144**; con más de un vendedor 08: **580**.

Pendiente para el sorteo: regenerar después del corte (22/12 8:00 a. m.) y excluir liquidación (08L).

## Si piden cambios

- **Volver a incluir proformas**: agregar `'S70'` a `TIPOS_VENTA` en el script.
- **Monto sin IGV**: cambiar `v.total` por `v.neto` en el `WHERE` (y en `MAX`/`SUM` si también lo quieren mostrar así).
- **Otros vendedores** (no por prefijo): cambiar `TRIM(v.vendedor) LIKE %s` por `IN (...)`.
