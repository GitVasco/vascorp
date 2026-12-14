# Catálogo 25 SUNAT — Código de producto en facturación electrónica

**Emisor:** Corporación Vasco S.A.C. — RUC 20513613939  
**Fecha:** 14 de diciembre de 2026  
**Estado:** Fase 1 hecha · Fase 2 cableada con kill switch OFF  
**Corte operativo:** 1 de enero de 2027 (validación estricta error 3496)

---

## 1. Qué cambia (y qué no)

Desde el **1 de enero de 2027**, si el CPE **lleva** un código de producto SUNAT inválido o inexistente en el Catálogo N.° 25, SUNAT/OSE **rechaza** con error **3496**.

- En factura/boleta/NC/ND el código **no es requisito mínimo**: un comprobante **sin** código sigue pasando.
- Lo peligroso es enviar basura (SKU, “No encontrado”, 6 dígitos, código inventado).
- Liquidaciones de compra: código obligatorio (hoy no aplica al flujo Vasco).
- Confirmado con eFact el mapeo de la columna R del CSV → `ItemClassificationCode` en UBL.

**Objetivo nuestro:** a partir del 1-ene, **todo lo que salga a eFact esté protegido**:
1. Si enviamos código → siempre válido (8 dígitos del catálogo).
2. Nacional + exportación + NC/ND + especiales alineados a la misma regla.
3. Cerrar el camino viejo FX que puede mandar `"No encontrado"`.

---

## 2. Decisión de UX: configurar **por modelo** + opción **recomendada**

### Por qué sí (más fácil que solo por línea)

| Solo por línea (hoy en exportación) | Por modelo + recomendado |
|-------------------------------------|---------------------------|
| Rápido de precargar, pero rígido | Misma velocidad si se aplica el recomendado en lote |
| TOP y BRASIER compartían código sin matiz | Un TOP “camiseta” puede diferir de un TOP “brasier” |
| Operador no ve el producto concreto | Lista de modelos con imagen, tipo, línea y código |
| Excepciones imposibles sin mentir la línea | Override solo donde hace falta |

**Regla de resolución al emitir (prioridad):**

1. Si el modelo tiene **código propio** guardado → usar ese.  
2. Si no → **recomendado** por **nombre / tipo / línea / marca** (mapa en PHP). Sin override por tabla de líneas.
   Nota: en maestros la «línea» suele ser fina (TANGA, FORMADOR…) y el **tipo** es el que agrupa bien el catálogo 25.  
3. Si tampoco hay recomendado → **no enviar** código (campo vacío). Nunca inventar ni mandar el SKU/modelo en esa columna.  
4. En exportación FX: si el ítem quedaría sin código válido → **bloquear el envío** (aviso claro). En nacional: vacío permitido (no es requisito mínimo), pero se puede activar aviso suave en pantalla.

### Pantalla (implementada)

Ruta propia: **Facturación → Códigos producto SUNAT** (`codigos-producto-sunat`).  
No vive en Configuración exportación (evita creer que solo aplica a FX).

**UX acordada:** select corto por fila (no botones aceptar/rechazar por modelo: serían demasiados clics).

| Columna | Contenido |
|---------|-----------|
| Modelo | Código + imagen + nombre |
| Línea / tipo | comercial |
| Recomendado | Código + descripción (origen tipo o línea) |
| Código a usar | Select corto: **Usar recomendado** · **No enviar** · códigos 531023… |
| Efectivo | Badge verde (recomendado) / naranja (override) |

Acciones de lote:

- Filtros por tipo / línea / sin efectivo / solo overrides.
- **Confirmar recomendado en filtrados** (deja NULL = usar recomendado).

Override solo por modelo (select). No se usa override por línea.

---

## 3. Mapa recomendado para el negocio (ropa interior)

Clase UNSPSC **531023** — Undergarments / ropa interior.

| Línea / tipo típico | Código recomendado | Descripción |
|---------------------|--------------------|-------------|
| TRUSA, BOXER V, calzoncillos | `53102303` | Calzoncillos |
| BRASIER, SEAMLESS BRASIER | `53102304` | Brassieres |
| TOP (lencería / con soporte) | `53102304` | Brassieres *(default)* |
| TOP tipo camiseta interior | `53102301` | Camisetas interiores *(override por modelo)* |
| FAJA, modeladores | `53102307` | Prendas para dar forma al cuerpo |
| SEAMLESS (si es trusa) | `53102303` | Calzoncillos |
| Combinaciones / slips | `53102302` | Combinaciones |
| Rellenos / pads (si se facturan) | `53102309` | Rellenos para busto |

| BABY DOLL / camisón / pijama | `53102604` | Pijamas o camisones o batas de mujer |

### Telas (clase **111615**)

Sí hay tipos; en el select corto:

| Qué venden | Código | Nota |
|------------|--------|------|
| Jersey, licra, punto (marca TELAS) | `11161502` | **Default** recomendado |
| Tejido plano | `11161501` | Override si el nombre lo dice |
| Sintética / mezcla | `11161518` / `11161519` | Solo si se distingue |
| Tela sin tipificar | `11161500` | Clase general (último recurso) |

Mercería estrecha (elásticos, sesgos, tirantes) sigue en **111621…**, no confundir con tela a metro/kg.

**Pendiente comercial (1 decisión):** TOP por defecto = `53102304`. Los pocos TOP que sean camiseta se marcan a mano con `53102301`.

---

## 4. Modelo de datos (propuesto)

Sin tocar tablas ajenas de más: reutilizar lo que ya existe y sumar override por modelo.

1. **Override por modelo:** columna `modelojf.cod_producto_sunat`  
   - `NULL` = usar recomendado (nombre/tipo/línea/marca).  
   - `''` = forzar vacío (no enviar).  
   - `'53102304'` = override manual.

2. Función única de resolución (PHP) al emitir.  
   No se usa `exp_partida_lineajf` para cat. 25 en esta pantalla (queda solo legado FX si aplica).

Validación al guardar: exactamente 8 dígitos numéricos y pertenencia a la lista corta permitida (al menos clase 531023; ampliar si hace falta).

---

## 5. Dónde se usa al emitir (CSV eFact)

| Flujo | Hoy | Después |
|-------|-----|---------|
| Nacional `ctrGenerarFEFacBolA` | Col. R no usa cat. 25 | Col. R = resolución por modelo |
| Exportación CSV nuevo `ctrArmarCsv` | Por línea `exp_partida_lineajf` | Misma resolución por modelo (línea solo como recomendado) |
| Exportación viejo `ctrGenerarFEFacBolB` | Puede mandar `"No encontrado"` | **Dejar de usar** para envío / o forzar vacío+bloqueo |
| NC / ND | Sin cat. 25 | Misma resolución en ítems de producto |
| Comprobantes especiales (productos Vasco) | Código libre col. S | Cat. 25 desde maestro si el ítem es modelo; si texto libre → vacío |

Kill switch `FE_ENVIAR_CAT25` en `controladores/config.php` (hoy **false**): con OFF el CSV deja la columna R vacía y se pueden cargar maestros sin riesgo; con ON se envía el código efectivo y FX sin código se bloquea. Activar antes del 1-ene-2027.

---

## 6. Fases de implementación

### Fase 0 — Cerrada
- Confirmación eFact columna R.
- Decisión: blindar nacional + exportación.
- Mapa recomendado acordado (este doc).

### Fase 1 — Maestro y pantalla (14-dic-2026)

**Hecho:**
- SQL: `docs/sql/catalogo25-fase1-modelo.sql` → `modelojf.cod_producto_sunat`.
- Pantalla propia **Facturación → Códigos producto SUNAT** (`codigos-producto-sunat.php` + `codigos-producto-sunat.js`).
- Recomendado por **tipo** (y override opcional por línea).
- Select corto + botón lote «Confirmar recomendado en filtrados».
- Sacado de Configuración exportación (solo queda un enlace).
- Backend: mismas acciones en `ajax/exportacion.ajax.php`.
- Permiso edición: `ficha_modelos → precios`.

**Probar:** menú Facturación → Códigos producto SUNAT; filtrar FAJA → `53102307`; override puntual.

### Fase 2 — Blindaje emisión (cableado; envío OFF hasta activar flag)

**Hecho (con `FE_ENVIAR_CAT25=false` no cambia lo que eFact recibe):**
- Helper único `resolverCodigoEfectivo` / `mapaCodigosCsvPorModelos` / `csvEntreMys`.
- Columna R en nacional (`ctrGenerarFEFacBolA`), NC productos, FX legado B, CSV nuevo FX, especiales si el ítem es modelo.
- FX viejo ya no manda `"No encontrado"` (vacío con flag OFF; código válido con ON).
- `ctrEnviar` FX bloquea si flag ON y falta código.
- Pantalla Códigos producto SUNAT muestra si el envío está ON/OFF.

**Pendiente operativo:** poner `FE_ENVIAR_CAT25` en `true` tras validar en eFact; checklist 1-ene.

**Prueba con flag ON:** boleta + FX en eFact; XML con `ItemClassificationCode` correcto; un caso sin mapeo no manda basura.

### Fase 3 — Operación
- Checklist 1-ene-2027.
- Procedimiento ante rechazo 3496.
- Revisión trimestral del catálogo / padrón de obligados.

---

## 7. Permisos

Reutilizar el acceso de facturación / ficha de modelos (mismo criterio que precio1 en exportación-config):

- Ver pantalla: quien ya entra a configuración de exportación o maestros de modelos.
- Editar códigos: mismo permiso que editar precios de modelos (`ficha_modelos → precios`) **o** el rol de facturación que ya edita partidas SUNAT hoy.  
  Decisión fina al implementar (no inventar ID nuevo sin pasar por `permisos-modulos.json`).

---

## 8. Fuera de alcance (por ahora)

- Liquidaciones de compra electrónicas.
- Código GS1/GTIN (alternativa SUNAT; no la usamos).
- UBL directo legacy (`ctrCrearFacturaXML`): el camino productivo es CSV → eFact.
- Clasificación por artículo/SKU (color-talla): innecesario; el modelo basta.

---

## 9. Resumen en una frase

**Configuramos el Catálogo 25 por modelo, con valor recomendado según la línea, para que el día a día sea “dejar el recomendado” y solo tocar excepciones; al emitir, nunca sale un código inválido.**
