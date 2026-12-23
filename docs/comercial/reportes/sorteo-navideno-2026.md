# Sorteo Navideño JackyForm 2026 — base de participantes

Excel con una hoja por categoría del sorteo, en el orden de realización, listo para cargar en AppSorteos.

- Script: [`scripts/reportes/sorteo_navideno_2026.py`](../../../scripts/reportes/sorteo_navideno_2026.py)
- Archivo: `sorteo_navideno_2026_participantes.xlsx` (raíz del repo)
- Generado el 22/12/2026 con compras del 01/01/2026 al 21/12/2026 (no hubo ventas 08 el 22/12 antes de las 8:00 a. m., que es el corte de los términos).

```bash
python3 scripts/reportes/sorteo_navideno_2026.py                       # 01/01 – 21/12/2026
python3 scripts/reportes/sorteo_navideno_2026.py --hasta 2026-12-22    # otro corte
```

## Reglas (términos y condiciones del sorteo)

| Orden | Categoría | Canastas | Vendedores |
|------:|-----------|---------:|------------|
| 1 | Showroom Lima | 2 | `08`, `08M` |
| 2 | Provincia | 2 | `08P` |
| 3 | Venta por Catálogo | 2 | `08C` |
| 4 | Canales Digitales | 1 | `08D`, `08T`, `08DR` |

- Excluidos: `08L` (liquidación) y `08O` (ofertas).
- Compra válida: `ventajf.tipo IN ('S02','S03')` (boleta/factura), no anulada, `total >= 50` (con IGV).
- Notas de crédito: **no se descuentan** (decisión del usuario; la mayoría de `E05` no tiene el documento origen enlazado).
- Una fila por cliente en cada categoría (si compró con `08` y `08M`, sale una vez en Showroom). Un cliente puede estar en varias categorías: fila en amarillo y columna **También participa en**.
- **Nombre para sorteo**: primera palabra completa del nombre registrado + iniciales del resto (`PALOMINO NIETO MARIA YOLANDA` → `PALOMINO N. M. Y.`). El orden nombre/apellido varía según cómo se registró el cliente.
- Hoja **Resumen**: participantes por categoría, cuántos están en otra categoría y cuántos "nombres para sorteo" se repiten (personas distintas con el mismo nombre abreviado).

## Resultado (corte 21/12/2026)

| Categoría | Participantes | También en otra categoría | Nombres abreviados repetidos |
|-----------|--------------:|--------------------------:|-----------------------------:|
| Showroom Lima | 1,120 | 55 | 4 |
| Provincia | 270 | 34 | 14 |
| Venta por Catálogo | 422 | 46 | 6 |
| Canales Digitales | 955 | 50 | 8 |

Clientes distintos: **2,673**.
