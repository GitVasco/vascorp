# Plan flujo de producción 2027 — de orden de corte a producto terminado

Documento vivo. Diagnóstico hecho el 2026-12-17 sobre la rama `joel`.
Versión para leer y comentar (con diagrama): https://claude.ai/artifact/HLtvrMMTGtat4N5gxu4PoR

Objetivo: que en el inventario de diciembre de 2027 las cantidades físicas y las del sistema coincidan, y que el sobreconsumo en cierres e ingresos quede controlado.

---

## Decisiones cerradas

| # | Decisión |
|---|----------|
| 1 | Se mantiene una tabla `movimientosjf_AAAA` por año (la tabla es muy grande). Cada año se crea la nueva y se cambian todas las referencias. |
| 2 | No se separa producción de ventas. Ventas y PT siguen como hoy; los cambios solo tocan las etapas de producción hasta el ingreso a PT. |
| 3 | `articulojf.servicio` **no cambia de significado** (en taller externo + cerrado sin ingresar). Se agrega `articulojf.cierre` (solo lo cerrado). En taller externo = `servicio - cierre`. |
| 4 | Las vistas actuales no se tocan. Solo se agrega la columna "Cierre" donde ayude (artículos, urgencias, cuadre). |
| 5 | La implementación se hace en la ventana de inventario, con el sistema sin uso. |

## Decisiones pendientes (jefatura de producción)

- [ ] Tolerancia de exceso sin autorización por etapa (propuesta: 0 en cierres e ingresos, 2 % en corte).
- [ ] Quiénes tienen el permiso `autorizar_exceso` (no puede ser quien digita).
- [ ] Motivos válidos de exceso y merma (partir del catálogo `controladores/cierre-manual-fallas.json`).
- [ ] Inventario de este diciembre: ¿con los scripts `scripts/procesar_*.php` actuales o con apertura sin OC ficticias?
- [ ] ¿Se permite editar después de cerrar la semana de pago, o solo anular y crear?

---

## Huecos detectados

Alta = descuadra cantidades con el uso normal.

| # | Gravedad | Hueco | Dónde |
|---|---|---|---|
| H1 | Alta | Año escrito en el código (`movimientosjf_2026`) | ver lista en "Cambio de año" |
| H2 | Alta | Consultas de saldo filtran `YEAR(fecha) = YEAR(NOW())`: en enero no se ven saldos de diciembre | `ModeloCortes::mdlMandarTallerCabV2` (2 consultas), `ModeloIngresos::buscarEnTaller` |
| H3 | Alta | Scripts de inventario crean OC/almacén ficticios `INV-…` y suman encima; no cierran saldos viejos | `scripts/procesar_*.php` |
| H4 | Media | "Cerrar = SI" cierra la línea de OC con saldo; cortar de más deja saldo negativo; sin registro | `ModeloAlmacenCorte::mdlActualizarSaldoOrdCorte` |
| H5 | Alta | Envío FIFO consume varias líneas de almacén pero la cabecera guarda solo la primera; cancelar devuelve todo a esa | `mdlMandarTallerCabV2`, `mdlCancelarMovimientoTaller` |
| H6 | Alta | ID de cabecera con `MAX(id)` después del commit: envíos simultáneos se cruzan | `ModeloCortes::mdlUltCodigo` |
| H7 | Alta | Envío externo: 5 escrituras, solo la primera en transacción; lógica copiada 3 veces | `ControladorCortes::ctrMandarTaller`, `ctrMandarTallerTotal`, `ControladorProgramacionTallerSemana::ctrMandarUnArticuloPts` |
| H8 | Media | `GREATEST(x - n, 0)` esconde negativos | `mdlMandarTallerCabV2`, `mdlCancelarMovimientoTaller` |
| H9 | Media | Programación pide una OC pero FIFO toma otras; lo no programado no queda registrado | `mdlMandarTallerCabV2`, `LIMPIEZA_PROGRAMACION_SEMANAL_2026-10-27.md` |
| H10 | Alta | Ingreso interno graba `articulojf.taller` con el valor calculado en el navegador | `ControladorIngresos::ctrCrearIngreso` → `ModeloArticulos::mdlActualizarUnDato` |
| H11 | Alta | `entaller_cabjf.saldo` FIFO sin transacción ni bloqueo; exceso ignorado | `ControladorIngresos::ActualizarEnTaller`, `mdlActualizarSaldoEnTaller` |
| H12 | Media | Cabeceras de envíos externos solo bajan con "cerrar servicio" o cierre manual | `ModeloCierres::mdlCerrarServicio`, `ModeloServicios::mdlCierreManualServicios` |
| H13 | Alta | Crear servicio manual lee y sobrescribe `taller`/`servicio`, sin `cabecera_taller` | `ControladorServicios::ctrCrearServicio` |
| H14 | Alta | Editar servicio usa valores del navegador, no revierte, recrea líneas con saldo lleno (cierres quedan huérfanos) | `ControladorServicios::ctrEditarServicios` |
| H15 | Alta | Anular servicio devuelve todo a `taller` aunque tenga cierres o venga de almacén de corte | `ControladorServicios::ctrEliminarServicio` |
| H16 | Media | "Cerrar servicio" saca el saldo sin cantidad ni motivo | `ModeloCierres::mdlCerrarServicio` |
| H17 | Alta | **Sobreconsumo:** cierre mayor al saldo deja el servicio en 0 y el exceso no se registra; usa saldo del navegador | `ControladorCierres::ctrCrearCierre` |
| H18 | Alta | Editar cierre devuelve `cantidad` (lo que queda) en vez de `inicio`; lo ya ingresado vuelve a estar disponible | `ControladorCierres::ctrEditarCierres` |
| H19 | Alta | Anular cierre no revisa ingresos; devuelve solo lo que queda | `ControladorCierres::ctrEliminarCierre` |
| H20 | Alta | Ingreso externo graba `cierres_detallejf.cantidad` con valor del navegador | `ctrCrearIngreso` → `ModeloArticulos::mdlActualizarUnCierre` |
| H21 | Media | No hay columna de cierres; van dentro de `servicio` | `ModeloCierres::mdlActualizarServicioTotal` |
| H22 | Media | Tres recálculos globales con reglas distintas; `taller` no tiene ninguno | `mdlActualizarOrdCorteSaldo`, `mdlActualizarServicioTotal`, `scripts/actualizar_alm_corte.php` |
| H23 | Media | Modelos devuelven `"error"` y el controlador sigue | casi todos los `mdl…` de producción |

Referencia de buena práctica: `ModeloServicios::mdlCierreManualServicios` / `mdlAnularCierreManual` (transacción, `FOR UPDATE`, valida saldo, motivo, anulación auditada). Copiar ese patrón.

---

## Reglas del modelo nuevo

1. Una sola capa escribe cantidades de producción: clase `ProduccionFlujo` (`enviarTaller`, `crearServicio`, `cerrar`, `ingresar`, `registrarMerma`, `registrarExceso`, `anular`). Ninguna pantalla toca `articulojf` directo.
2. Cada operación = una transacción completa (documento + movimientos + saldos + totales).
3. Descuento en la base con guarda: `UPDATE … SET saldo = saldo - :x WHERE id = :id AND saldo >= :x`; si `rowCount() = 0`, se rechaza. El navegador solo manda artículo y cantidad.
4. Anular nunca borra: movimientos inversos, y solo si la etapa siguiente no consumió nada.
5. Editar = anular + crear en la misma transacción, conservando IDs de líneas que no cambian.
6. El envío guarda todas sus líneas de origen en `entaller_cab_origenjf`; ID con `lastInsertId()`.
7. `articulojf.cierre` nueva; `servicio` igual que hoy. Recalcular las columnas con una sola función por artículo `prodRecalcularArticulo($articulo)`.
8. Saldos de producción se buscan por `saldo > 0`, no por año. El año solo filtra reportes.
9. Libro `prod_movimientojf` solo para producción (`OC → CORTE → TALLER/SERVICIO → CIERRE → PT`, más `MERMA`, `EXCESO`, `ANULACION`, `APERTURA`).

Invariante por artículo (lo revisa el cuadre diario):

```
cortado + exceso = alm_corte + taller + servicio + ingresado a PT + merma
(cierre ya está dentro de servicio)
```

### Sobreconsumo

- Cierre, ingreso desde cierre e ingreso interno: bloqueado si supera el saldo leído de la base al guardar.
- El servidor sugiere repartir entre otras líneas del mismo artículo y taller con saldo.
- Si aún sobra: exceso autorizado (permiso `autorizar_exceso`, motivo de lista, observación obligatoria, autoriza otra persona). Queda como movimiento `EXCESO`.
- Corte: de más = `EXCESO_CORTE`; cerrar línea con saldo = `MERMA_CORTE`.
- "Cerrar servicio" se reemplaza por el cierre manual con falla.
- Reporte mensual de excesos por taller, motivo y usuario.

---

## Runbook para la ventana de inventario

Orden estricto. No pasar al siguiente paso si las pruebas del anterior fallan.

### Paso 0 — Respaldos

- [ ] Respaldar: `articulojf`, `detalles_ordencortejf`, `almacencorte_detallejf`, `entaller_cabjf`, `entallerjf`, `serviciosjf`, `servicios_detallejf`, `cierresjf`, `cierres_detallejf`, `servicios_cierre_manual`, `movimientos_cabecerajf`, `movimientosjf_2026`, `programacion_taller_semanajf`, `programacion_taller_prioridadjf` → `bk_<tabla>_20261231`.
- [ ] Foto del cuadre actual (consulta de la sección "Cuadre") para saber de dónde se parte.

### Paso 1 — Cambio de año (`movimientosjf_2027`)

- [ ] `CREATE TABLE movimientosjf_2027 LIKE movimientosjf_2026;`
- [ ] Cambiar `movimientosjf_2026` → `movimientosjf_2027` en (67 referencias al 2026-12-17):
  - `controladores/arreglos.controlador.php`
  - `controladores/facturacion.controlador.php`
  - `controladores/ingresos-multi.controlador.php`
  - `controladores/ingresos-segunda-multi.controlador.php`
  - `controladores/ingresos.controlador.php`
  - `controladores/inteligencia-comercial.config.php`
  - `modelos/exportacion.modelo.php`
  - `modelos/facturacion.modelo.php`
  - `modelos/ingresos.modelo.php`
  - `modelos/movimientos.modelo.php`
  - `modelos/produccion.modelo.php`
  - `scripts/procesar_stock_inicial.php` (también `ANIO`, `FECHA_FIJA`, documento `INV…`)
- [ ] Revisar procedimientos almacenados y vistas de la base que mencionen `movimientosjf_2026` (no están en el repo).
- [ ] Verificar: `grep -rn "movimientosjf_2026" --include=*.php .` no devuelve nada salvo lo que deba leer el año anterior a propósito.
- [ ] Riesgo conocido: anular o editar en enero un ingreso de diciembre lo buscaría en la tabla de 2027. Hacer esas correcciones antes del cambio o directo sobre la tabla 2026.

### Paso 2 — Filtros por año en consultas de saldo (H2)

- [ ] `ModeloCortes::mdlMandarTallerCabV2`: quitar `AND YEAR(DATE(ac.fecha)) = YEAR(NOW())` de las dos consultas.
- [ ] `ModeloIngresos::buscarEnTaller`: quitar `AND YEAR(ec.fecha) = YEAR(NOW())`.
- [ ] Revisar el resto de `YEAR(NOW())` en `modelos/{cierres,ordencorte,servicio,talleres,almacencorte,notas-ingresos}.modelo.php` y `controladores/articulos.controlador.php`: dejarlo solo en reportes, nunca en búsqueda de saldo.

### Paso 3 — Columna `cierre`

- [ ] Correr `docs/sql/articulojf-columna-cierre.sql`.
- [ ] Revisar las filas del paso 4 de ese SQL (descuadres previos).
- [ ] Actualizar `cierre` en: crear/editar/anular cierre, ingreso externo desde cierre, `mdlActualizarServicioTotal`.

### Paso 4 — Arreglos mínimos de sobreconsumo y edición

- [ ] `ctrCrearCierre`: leer saldo de `servicios_detallejf` en el servidor (`FOR UPDATE`) y rechazar si `cantidad > saldo`.
- [ ] Ocultar "Editar servicio" y "Editar cierre" hasta reescribirlos (H14, H18).

### Paso 5 — Inventario físico

- [ ] Contar por etapa y separar: almacén de corte, taller interno, **en servicio**, **cerrado sin ingresar**, producto terminado.
- [ ] Cargar según la decisión pendiente (scripts actuales o apertura).

### Paso 6 — Pruebas antes de abrir el sistema

- [ ] Ingreso con fecha 2027-01-02 graba en `movimientosjf_2027`.
- [ ] Envío a taller en enero encuentra saldo de almacén de diciembre.
- [ ] Ingreso interno en enero consume cabecera de diciembre.
- [ ] Cierre mayor al saldo del servicio se rechaza.
- [ ] `articulojf.cierre` = Σ `cierres_detallejf.cantidad` para 5 artículos al azar.

---

## Fases después de la ventana (2027)

1. **Base y medición:** `prod_movimientojf`, `entaller_cab_origenjf`, `prodRecalcularArticulo`, reporte de cuadre en solo lectura, `PDO::ERRMODE_EXCEPTION`.
2. **Envío a taller:** `ProduccionFlujo::enviarTaller` usado por los 3 envíos; cancelación por línea de origen; tabla `programacion_taller_ejecutadojf`.
3. **Servicios y cierres:** crear/cerrar/anular/editar con guarda; exceso autorizado; reemplazar "cerrar servicio".
4. **Ingresos a PT:** interno, externo, multi y segunda vía `ProduccionFlujo::ingresar`; anular por movimiento enlazado.
5. **OC y almacén de corte:** `MERMA_CORTE` / `EXCESO_CORTE`.
6. **Apertura 2028:** movimientos `APERTURA` en lugar de OC ficticias; retirar `actualizar_alm_corte.php` y `actualizar_servicio_total.php`; ensayo en copia en noviembre 2027.

## Cuadre diario (por artículo)

| Columna | Debe ser igual a |
|---|---|
| `ord_corte` | Σ `detalles_ordencortejf.saldo` (estado 0, saldo > 0) |
| `alm_corte` | Σ `almacencorte_detallejf.saldo_taller` |
| `taller` | Σ `entaller_cabjf.saldo` de talleres internos (`ctrEsInterno`, incluye `VC`) |
| `servicio` | Σ `servicios_detallejf.saldo` (cerrar = 0) + `cierre` |
| `cierre` | Σ `cierres_detallejf.cantidad` |

Meta: cero diferencias; cada diferencia se resuelve en 48 h.

---

## Bitácora

| Fecha | Qué se dijo / decidió |
|---|---|
| 2026-12-17 | Diagnóstico: 23 huecos (15 altos). Plan con libro de movimientos, control de sobreconsumo y cuadre diario. |
| 2026-12-17 | Usuario: mantener `movimientosjf_AAAA` anual; no separar producción de ventas. |
| 2026-12-17 | `servicio` conserva su significado; se agrega `cierre`. Implementación en la ventana de inventario. |
