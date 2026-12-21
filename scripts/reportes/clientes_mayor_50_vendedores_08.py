#!/usr/bin/env python3
"""Excel: clientes con al menos una compra igual o mayor a un monto, por vendedor con prefijo dado.

Uso:
    python3 scripts/reportes/clientes_mayor_50_vendedores_08.py
    python3 scripts/reportes/clientes_mayor_50_vendedores_08.py --desde 2027-01-01 --hasta 2027-06-30
    python3 scripts/reportes/clientes_mayor_50_vendedores_08.py --monto 100 --prefijo 08

Requiere: pip3 install pymysql openpyxl
Ver docs/comercial/reportes/clientes-mayor-50-vendedores-08.md
"""
import argparse
import os
from collections import defaultdict
from datetime import date

import pymysql
from openpyxl import Workbook
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.utils import get_column_letter

TIPOS_VENTA = ('S02', 'S03')  # boletas y facturas

parser = argparse.ArgumentParser()
parser.add_argument('--desde', default=f'{date.today().year}-01-01')
parser.add_argument('--hasta', default=date.today().isoformat())
parser.add_argument('--monto', type=float, default=50)
parser.add_argument('--prefijo', default='08')
parser.add_argument('--salida', default=None)
args = parser.parse_args()

salida = args.salida or (
    f"clientes_compras_desde_{args.monto:g}_vendedores_{args.prefijo}_{args.desde[:4]}.xlsx"
)

conn = pymysql.connect(
    host=os.getenv('DB_HOST', '192.168.1.64'),
    user=os.getenv('DB_USER', 'admin'),
    password=os.getenv('DB_PASS', 'joel123'),
    database=os.getenv('DB_NAME', 'vasco'),
    charset='utf8mb4',
    cursorclass=pymysql.cursors.DictCursor,
)

sql = f"""
SELECT
  TRIM(v.vendedor) AS vend,
  c.codigo AS cod_cliente,
  c.nombre AS nombre,
  IFNULL(c.documento, '') AS documento,
  IFNULL(NULLIF(TRIM(c.telefono), ''), IFNULL(c.telefono2, '')) AS telefono,
  TRIM(CONCAT_WS(' / ', NULLIF(TRIM(u.Departamento), ''), NULLIF(TRIM(u.Provincia), ''),
                 NULLIF(TRIM(u.Distrito), ''))) AS ubigeo,
  COUNT(*) AS n_compras,
  MAX(v.total) AS mayor,
  SUM(v.total) AS suma,
  MAX(v.fecha) AS ultima
FROM ventajf v
INNER JOIN clientesjf c ON c.codigo = v.cliente
LEFT JOIN ubigeo u ON u.Codigo = c.ubigeo
WHERE v.tipo IN ({','.join(['%s'] * len(TIPOS_VENTA))})
  AND UPPER(IFNULL(v.estado, '')) <> 'ANULADO'
  AND TRIM(v.vendedor) LIKE %s
  AND v.fecha BETWEEN %s AND %s
  AND v.total >= %s
GROUP BY TRIM(v.vendedor), c.codigo, c.nombre, c.documento, c.telefono, c.telefono2,
         u.Departamento, u.Provincia, u.Distrito
ORDER BY vend, suma DESC
"""

with conn.cursor() as cur:
    cur.execute(sql, (*TIPOS_VENTA, f'{args.prefijo}%', args.desde, args.hasta, args.monto))
    rows = cur.fetchall()
    cur.execute(
        "SELECT codigo, descripcion FROM maestrajf WHERE tipo_dato='TVEND' AND codigo LIKE %s",
        (f'{args.prefijo}%',),
    )
    nombres = {r['codigo']: r['descripcion'].strip() for r in cur.fetchall()}
conn.close()

by_v = defaultdict(list)
vends_by_cli = defaultdict(set)
for r in rows:
    by_v[r['vend']].append(r)
    vends_by_cli[r['cod_cliente']].add(r['vend'])

orden = sorted(by_v)
periodo = f"{args.desde} al {args.hasta}"
monto_txt = f"S/ {args.monto:g}"

title_font = Font(name='Arial', bold=True, size=14, color='1F4E79')
sub_font = Font(name='Arial', italic=True, size=9, color='555555')
hfont = Font(name='Arial', bold=True, color='FFFFFF', size=10)
hfill = PatternFill('solid', fgColor='1F4E79')
cfont = Font(name='Arial', size=10)
rep_fill = PatternFill('solid', fgColor='FFF2CC')
thin = Border(*(Side(style='thin', color='B0B0B0'),) * 4)
center = Alignment(horizontal='center', vertical='center')


def header(ws, row, heads, widths):
    for i, (h, w) in enumerate(zip(heads, widths), 1):
        c = ws.cell(row=row, column=i, value=h)
        c.font, c.fill, c.border = hfont, hfill, thin
        c.alignment = Alignment(horizontal='center', vertical='center', wrap_text=True)
        ws.column_dimensions[get_column_letter(i)].width = w
    ws.row_dimensions[row].height = 30


wb = Workbook()
res = wb.active
res.title = 'Resumen'

heads = ['N°', 'Código cliente', 'Nombre cliente', 'DNI / RUC', 'Teléfono', 'Ubigeo',
         f'N° compras ≥ {monto_txt}', 'Mayor compra (S/)', f'Total compras ≥ {monto_txt} (S/)',
         'Última compra', '¿Repetido?', 'También compró con']
widths = [5, 14, 40, 14, 14, 38, 11, 13, 15, 12, 10, 40]

for vd in orden:
    lista = by_v[vd]
    ws = wb.create_sheet(f"{vd} - {nombres.get(vd, vd)}"[:31])
    ws.merge_cells(start_row=1, start_column=1, end_row=1, end_column=len(heads))
    ws['A1'] = f"Clientes con compras desde {monto_txt} — {vd} {nombres.get(vd, '')} — {periodo}"
    ws['A1'].font = title_font
    ws.merge_cells(start_row=2, start_column=1, end_row=2, end_column=len(heads))
    ws['A2'] = (f"Compras: boletas y facturas no anuladas, total con IGV igual o mayor a {monto_txt} "
                f"en un solo documento. Filas en amarillo: el cliente también compró con otro vendedor {args.prefijo}.")
    ws['A2'].font = sub_font
    header(ws, 4, heads, widths)
    for i, r in enumerate(lista, 1):
        otros = sorted(vends_by_cli[r['cod_cliente']] - {vd})
        vals = [i, r['cod_cliente'], r['nombre'], r['documento'], r['telefono'], r['ubigeo'],
                r['n_compras'], float(r['mayor']), float(r['suma']), r['ultima'],
                'Sí' if otros else 'No', ', '.join(f"{o} {nombres.get(o, '')}" for o in otros)]
        for j, v in enumerate(vals, 1):
            c = ws.cell(row=4 + i, column=j, value=v)
            c.font, c.border = cfont, thin
            if otros:
                c.fill = rep_fill
            if j in (8, 9):
                c.number_format = '#,##0.00'
            if j == 10:
                c.number_format = 'DD/MM/YYYY'
            if j in (1, 7, 10, 11):
                c.alignment = center
    ws.freeze_panes = 'A5'
    ws.auto_filter.ref = f"A4:{get_column_letter(len(heads))}{4 + len(lista)}"

res.merge_cells('A1:E1')
res['A1'] = f"Clientes con compras desde {monto_txt} por vendedor {args.prefijo} — {periodo}"
res['A1'].font = title_font
res.merge_cells('A2:E2')
repetidos = sum(1 for s in vends_by_cli.values() if len(s) > 1)
res['A2'] = f"Clientes únicos en total: {len(vends_by_cli)} — repetidos entre vendedores: {repetidos}"
res['A2'].font = sub_font
header(res, 4, ['Vendedor', 'Nombre', 'Clientes', 'Repetidos con otro vendedor',
                f'Total compras ≥ {monto_txt} (S/)'], [12, 28, 12, 16, 18])
for i, vd in enumerate(orden, 1):
    lista = by_v[vd]
    rep = sum(1 for r in lista if len(vends_by_cli[r['cod_cliente']]) > 1)
    vals = [vd, nombres.get(vd, ''), len(lista), rep, float(sum(r['suma'] for r in lista))]
    for j, v in enumerate(vals, 1):
        c = res.cell(row=4 + i, column=j, value=v)
        c.font, c.border = cfont, thin
        if j == 5:
            c.number_format = '#,##0.00'
        if j in (1, 3, 4):
            c.alignment = center

wb.save(salida)

for vd in orden:
    rep = sum(1 for r in by_v[vd] if len(vends_by_cli[r['cod_cliente']]) > 1)
    print(f"{vd:5} {nombres.get(vd, ''):22} clientes={len(by_v[vd]):5} repetidos={rep}")
print(f"Únicos={len(vends_by_cli)} repetidos={repetidos} -> {salida}")
