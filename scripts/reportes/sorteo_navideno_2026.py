#!/usr/bin/env python3
"""Excel base del Gran Sorteo Navideño JackyForm 2026: una hoja por categoría.

Uso:
    python3 scripts/reportes/sorteo_navideno_2026.py
    python3 scripts/reportes/sorteo_navideno_2026.py --hasta 2026-12-21

Requiere: pip3 install pymysql openpyxl
Ver docs/comercial/reportes/sorteo-navideno-2026.md
"""
import argparse
import os
from collections import Counter, defaultdict

import pymysql
from openpyxl import Workbook
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.utils import get_column_letter

# Orden = orden de realización del sorteo (términos, sección 4).
CATEGORIAS = [
    ('Showroom Lima', 2, ('08', '08M')),
    ('Provincia', 2, ('08P',)),
    ('Venta por Catálogo', 2, ('08C',)),
    ('Canales Digitales', 1, ('08D', '08T', '08DR')),
]
TIPOS_VENTA = ('S02', 'S03')  # boletas y facturas

parser = argparse.ArgumentParser()
parser.add_argument('--desde', default='2026-01-01')
parser.add_argument('--hasta', default='2026-12-21')
parser.add_argument('--monto', type=float, default=50)
parser.add_argument('--salida', default='sorteo_navideno_2026_participantes.xlsx')
args = parser.parse_args()

cat_por_vend = {vd: nombre for nombre, _, vends in CATEGORIAS for vd in vends}
vendedores = list(cat_por_vend)


def nombre_protegido(nombre):
    partes = (nombre or '').split()
    if not partes:
        return ''
    return ' '.join([partes[0]] + [f'{p[0]}.' for p in partes[1:]])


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
  TRIM(c.nombre) AS nombre,
  IFNULL(c.documento, '') AS documento,
  IFNULL(NULLIF(TRIM(c.telefono), ''), IFNULL(c.telefono2, '')) AS telefono,
  TRIM(CONCAT_WS(' / ', NULLIF(TRIM(u.Departamento), ''), NULLIF(TRIM(u.Provincia), ''),
                 NULLIF(TRIM(u.Distrito), ''))) AS ubigeo,
  COUNT(*) AS n_compras,
  MAX(v.fecha) AS ultima
FROM ventajf v
INNER JOIN clientesjf c ON c.codigo = v.cliente
LEFT JOIN ubigeo u ON u.Codigo = c.ubigeo
WHERE v.tipo IN ({','.join(['%s'] * len(TIPOS_VENTA))})
  AND UPPER(IFNULL(v.estado, '')) <> 'ANULADO'
  AND TRIM(v.vendedor) IN ({','.join(['%s'] * len(vendedores))})
  AND v.fecha BETWEEN %s AND %s
  AND v.total >= %s
GROUP BY TRIM(v.vendedor), c.codigo, c.nombre, c.documento, c.telefono, c.telefono2,
         u.Departamento, u.Provincia, u.Distrito
"""
with conn.cursor() as cur:
    cur.execute(sql, (*TIPOS_VENTA, *vendedores, args.desde, args.hasta, args.monto))
    rows = cur.fetchall()
conn.close()

# Consolidar por categoría + cliente (un cliente puede venir de 08 y 08M a la vez).
por_cat = defaultdict(dict)
cats_por_cli = defaultdict(set)
for r in rows:
    cat = cat_por_vend[r['vend']]
    cats_por_cli[r['cod_cliente']].add(cat)
    d = por_cat[cat].get(r['cod_cliente'])
    if d is None:
        por_cat[cat][r['cod_cliente']] = dict(r, vends={r['vend']})
    else:
        d['n_compras'] += r['n_compras']
        d['ultima'] = max(d['ultima'], r['ultima'])
        d['vends'].add(r['vend'])

title_font = Font(name='Arial', bold=True, size=14, color='1F4E79')
sub_font = Font(name='Arial', italic=True, size=9, color='555555')
hfont = Font(name='Arial', bold=True, color='FFFFFF', size=10)
hfill = PatternFill('solid', fgColor='1F4E79')
cfont = Font(name='Arial', size=10)
bold = Font(name='Arial', size=10, bold=True)
rep_fill = PatternFill('solid', fgColor='FFF2CC')
thin = Border(*(Side(style='thin', color='B0B0B0'),) * 4)
center = Alignment(horizontal='center', vertical='center')
periodo = f"{args.desde} al {args.hasta}"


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

heads = ['N°', 'Nombre para sorteo', 'Código cliente', 'Nombre completo', 'DNI / RUC', 'Teléfono',
         'Ubigeo', 'Vendedor', f'N° compras ≥ S/ {args.monto:g}', 'Última compra',
         'También participa en']
widths = [6, 26, 15, 40, 14, 14, 36, 10, 11, 12, 32]

resumen = []
for orden, (cat, canastas, vends) in enumerate(CATEGORIAS, 1):
    lista = sorted(por_cat[cat].values(), key=lambda d: d['nombre'])
    ws = wb.create_sheet(f"{orden}. {cat}")
    ws.merge_cells(start_row=1, start_column=1, end_row=1, end_column=len(heads))
    ws['A1'] = f"Sorteo Navideño JackyForm 2026 — {cat} ({canastas} canasta{'s' if canastas > 1 else ''})"
    ws['A1'].font = title_font
    ws.merge_cells(start_row=2, start_column=1, end_row=2, end_column=len(heads))
    ws['A2'] = (f"Vendedores {', '.join(vends)} · boletas y facturas no anuladas ≥ S/ {args.monto:g} · {periodo} · "
                "1 fila por cliente. Amarillo: también participa en otra categoría.")
    ws['A2'].font = sub_font
    header(ws, 4, heads, widths)
    for i, d in enumerate(lista, 1):
        otras = [c for c, _, _ in CATEGORIAS if c in cats_por_cli[d['cod_cliente']] and c != cat]
        vals = [i, nombre_protegido(d['nombre']), d['cod_cliente'], d['nombre'], d['documento'],
                d['telefono'], d['ubigeo'], ', '.join(sorted(d['vends'])), d['n_compras'], d['ultima'],
                ', '.join(otras)]
        for j, v in enumerate(vals, 1):
            c = ws.cell(row=4 + i, column=j, value=v)
            c.font, c.border = (bold if j == 2 else cfont), thin
            if otras:
                c.fill = rep_fill
            if j == 10:
                c.number_format = 'DD/MM/YYYY'
            if j in (1, 8, 9, 10):
                c.alignment = center
    ws.freeze_panes = 'A5'
    ws.auto_filter.ref = f"A4:{get_column_letter(len(heads))}{4 + len(lista)}"
    dup_nombres = sum(n for n in Counter(nombre_protegido(d['nombre']) for d in lista).values() if n > 1)
    rep = sum(1 for d in lista if len(cats_por_cli[d['cod_cliente']]) > 1)
    resumen.append((orden, cat, ', '.join(vends), canastas, len(lista), rep, dup_nombres))

res.merge_cells('A1:G1')
res['A1'] = 'Gran Sorteo Navideño JackyForm 2026 — participantes por categoría'
res['A1'].font = title_font
res.merge_cells('A2:G2')
res['A2'] = (f"{periodo} · boletas y facturas ≥ S/ {args.monto:g} · excluidos 08L (liquidación) y 08O (ofertas). "
             f"Clientes distintos: {len(cats_por_cli)}")
res['A2'].font = sub_font
header(res, 4, ['Orden', 'Categoría', 'Vendedores', 'Canastas', 'Participantes',
                'También en otra categoría', 'Nombres para sorteo repetidos'], [8, 22, 16, 10, 13, 16, 16])
for i, vals in enumerate(resumen, 1):
    for j, v in enumerate(vals, 1):
        c = res.cell(row=4 + i, column=j, value=v)
        c.font, c.border = cfont, thin
        if j != 2:
            c.alignment = center

wb.save(args.salida)
for vals in resumen:
    print(vals)
print(f"Clientes distintos={len(cats_por_cli)} -> {args.salida}")
