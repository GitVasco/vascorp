<?php

class ControladorErroresVentas
{

	const TOLERANCIA = 0.10;
	const CLIENTE_VENTA_OFICINA = "VTAOFIC21";
	const MAX_RANGO_CORRELATIVO = 200000;

	static public $nombresTipo = array(
		"S03" => "Factura",
		"S02" => "Boleta",
		"E05" => "Nota de crédito",
		"S05" => "Nota de débito"
	);

	static public $problemas = array(
		"MOV" => "Venta ≠ movimientos",
		"IGV" => "IGV ≠ 18% del neto",
		"TOTAL" => "Neto + IGV ≠ total",
		"CTA_SIN" => "Sin cuenta corriente",
		"CTA_DIF" => "Total ≠ cuenta corriente",
		"LETRAS_DIF" => "Total ≠ letras",
		"NC_DIF" => "NC aplicada por otro monto",
		"NC_SIN" => "NC sin aplicar en cuentas"
	);

	static public function ctrPeriodo($anio, $mes)
	{
		date_default_timezone_set("America/Lima");
		$anioActual = (int) date("Y");
		$anio = (int) $anio;
		$mes = (int) $mes;

		if ($anio < 2016 || $anio > $anioActual) {
			$anio = $anioActual;
		}
		if ($mes < 0 || $mes > 12) {
			$mes = 0;
		}

		if ($mes === 0) {
			$desde = sprintf("%04d-01-01", $anio);
			$hasta = sprintf("%04d-01-01", $anio + 1);
		} else {
			$desde = sprintf("%04d-%02d-01", $anio, $mes);
			$hasta = date("Y-m-d", strtotime($desde . " +1 month"));
		}

		$tablaMov = "movimientosjf_" . $anio;
		if (!ModeloErroresVentas::mdlExisteTabla($tablaMov)) {
			$tablaMov = null;
		}

		return array("anio" => $anio, "mes" => $mes, "desde" => $desde, "hasta" => $hasta, "tablaMov" => $tablaMov);
	}

	static private function difiere($a, $b)
	{
		return abs($a - $b) > self::TOLERANCIA;
	}

	static private function numeroONulo($valor)
	{
		return $valor === null ? null : round((float) $valor, 2);
	}

	/*=============================================
	DESCUADRES DE MONTOS
	=============================================*/
	static public function ctrDescuadres($anio, $mes)
	{
		$periodo = self::ctrPeriodo($anio, $mes);
		$filas = ModeloErroresVentas::mdlCuadre($periodo["desde"], $periodo["hasta"], $periodo["tablaMov"]);

		$conteo = array_fill_keys(array_keys(self::$problemas), 0);
		$letrasCuadradas = 0;
		$resultado = array();

		foreach ($filas as $f) {
			$tipo = $f["tipo"];
			$neto = (float) $f["neto"];
			$igv = (float) $f["igv"];
			$total = (float) $f["total"];
			$mov = self::numeroONulo($f["total_mov"]);
			$original = self::numeroONulo($f["cc_original"]);
			$letras = self::numeroONulo($f["cc_letras"]);
			$abonos = self::numeroONulo($f["cc_abonos"]);
			$nc = self::numeroONulo($f["cc_nc"]);
			$esExportacion = substr($f["documento"], 0, 2) === "FX";

			$problemas = array();

			// Las NC por descuento y las ND no llevan movimientos de almacén
			$revisaMov = $periodo["tablaMov"] && ($tipo === "S02" || $tipo === "S03" || ($tipo === "E05" && $mov !== null));
			if ($revisaMov && ($mov === null || self::difiere($mov, $neto))) {
				$problemas[] = "MOV";
			}
			if (!$esExportacion && self::difiere($neto * 0.18, $igv)) {
				$problemas[] = "IGV";
			}
			if (self::difiere($neto + $igv, $total)) {
				$problemas[] = "TOTAL";
			}

			$cuenta = null;
			$origen = "";
			if ($f["cliente"] === self::CLIENTE_VENTA_OFICINA) {
				$origen = "Venta oficina";
			} elseif ($tipo === "E05") {
				$cuenta = $nc !== null ? $nc : $original;
				$origen = $nc !== null ? "Aplicación NC" : ($original !== null ? "Cuenta" : "");
				if ($cuenta === null) {
					$problemas[] = "NC_SIN";
				} elseif (self::difiere($cuenta, abs($total))) {
					$problemas[] = "NC_DIF";
				}
			} elseif ($original !== null) {
				$cuenta = $original;
				$origen = (int) $f["cc_letras_n"] > 0 ? "Cuenta + letras" : "Cuenta";
				if (self::difiere($cuenta, $total)) {
					$problemas[] = "CTA_DIF";
				}
			} elseif ($letras !== null) {
				// Al canjear se borra el cargo original; lo abonado antes del canje sigue registrado
				$cuenta = round($letras + ($abonos !== null ? $abonos : 0), 2);
				$origen = "Letras (" . (int) $f["cc_letras_n"] . ")";
				if (self::difiere($cuenta, $total)) {
					$problemas[] = "LETRAS_DIF";
				} else {
					$letrasCuadradas++;
				}
			} else {
				$problemas[] = "CTA_SIN";
			}

			if (count($problemas) === 0) {
				continue;
			}

			foreach ($problemas as $p) {
				$conteo[$p]++;
			}

			$diferenciaCuenta = null;
			if ($cuenta !== null) {
				$diferenciaCuenta = round(($tipo === "E05" ? abs($total) : $total) - $cuenta, 2);
			}

			$puedeCorregir = ($tipo === "S02" || $tipo === "S03")
				&& !$esExportacion
				&& $mov !== null
				&& $original !== null
				&& count(array_intersect($problemas, array("MOV", "IGV", "TOTAL", "CTA_DIF"))) > 0;

			$resultado[] = array(
				"tipo" => $tipo,
				"tipo_nombre" => isset(self::$nombresTipo[$tipo]) ? self::$nombresTipo[$tipo] : $tipo,
				"documento" => $f["documento"],
				"fecha" => substr($f["fecha"], 0, 10),
				"cliente" => $f["cliente"],
				"cliente_nombre" => "",
				"neto" => round($neto, 2),
				"igv" => round($igv, 2),
				"total" => round($total, 2),
				"total_mov" => $mov,
				"cuenta" => $cuenta,
				"origen_cuenta" => $origen,
				"diferencia_cuenta" => $diferenciaCuenta,
				"problemas" => $problemas,
				"estado" => $f["estado"],
				"usuario" => $f["usureg"],
				"puede_corregir" => $puedeCorregir
			);
		}

		$nombres = ModeloErroresVentas::mdlNombresClientes(array_column($resultado, "cliente"));
		foreach ($resultado as &$r) {
			$r["cliente_nombre"] = isset($nombres[$r["cliente"]]) ? $nombres[$r["cliente"]] : "";
		}
		unset($r);

		usort($resultado, function ($a, $b) {
			return strcmp($b["fecha"] . $b["documento"], $a["fecha"] . $a["documento"]);
		});

		return array(
			"ok" => true,
			"periodo" => $periodo,
			"revisados" => count($filas),
			"con_movimientos" => $periodo["tablaMov"] !== null,
			"letras_cuadradas" => $letrasCuadradas,
			"conteo" => $conteo,
			"etiquetas" => self::$problemas,
			"filas" => $resultado
		);
	}

	/*=============================================
	CORRELATIVOS FALTANTES
	Rango: desde el último número emitido antes del periodo
	(para detectar huecos en el cambio de mes/año) hasta el último del periodo.
	Un número cuenta como existente aunque tenga fecha de otro periodo.
	=============================================*/
	static public function ctrCorrelativos($anio, $mes)
	{
		$periodo = self::ctrPeriodo($anio, $mes);
		$series = ModeloErroresVentas::mdlSeriesPeriodo($periodo["desde"], $periodo["hasta"]);

		$resultado = array();
		$totalFaltantes = 0;

		foreach ($series as $s) {
			$tipo = $s["tipo"];
			$serie = $s["serie"];
			$primero = (int) substr($s["primero"], 4);
			$ultimo = (int) substr($s["ultimo"], 4);

			$anterior = ModeloErroresVentas::mdlUltimoAnterior($tipo, $serie, $s["primero"]);
			$inicio = $anterior ? (int) substr($anterior, 4) + 1 : $primero;

			$item = array(
				"tipo" => $tipo,
				"tipo_nombre" => isset(self::$nombresTipo[$tipo]) ? self::$nombresTipo[$tipo] : $tipo,
				"serie" => $serie,
				"primero" => $primero,
				"ultimo" => $ultimo,
				"anterior" => $anterior ? (int) substr($anterior, 4) : null,
				"emitidos" => (int) $s["cantidad"],
				"faltantes" => 0,
				"rangos" => array(),
				"aviso" => ""
			);

			if ($ultimo - $inicio > self::MAX_RANGO_CORRELATIVO) {
				$item["aviso"] = "Rango demasiado grande para revisar";
				$resultado[] = $item;
				continue;
			}

			$existentes = array();
			$documentos = ModeloErroresVentas::mdlDocumentosEnRango(
				$tipo,
				$serie . str_pad($inicio, 8, "0", STR_PAD_LEFT),
				$serie . str_pad($ultimo, 8, "0", STR_PAD_LEFT)
			);
			foreach ($documentos as $doc) {
				if (strlen($doc) === 12) {
					$existentes[(int) substr($doc, 4)] = true;
				}
			}

			$desde = null;
			for ($n = $inicio; $n <= $ultimo + 1; $n++) {
				$falta = $n <= $ultimo && !isset($existentes[$n]);
				if ($falta && $desde === null) {
					$desde = $n;
				} elseif (!$falta && $desde !== null) {
					$item["rangos"][] = array("desde" => $desde, "hasta" => $n - 1, "cantidad" => $n - $desde);
					$item["faltantes"] += $n - $desde;
					$desde = null;
				}
			}

			$totalFaltantes += $item["faltantes"];
			$resultado[] = $item;
		}

		return array(
			"ok" => true,
			"periodo" => $periodo,
			"total_faltantes" => $totalFaltantes,
			"series" => $resultado
		);
	}

	/*=============================================
	CORREGIR: recalcula la venta desde movimientos y ajusta el cargo en cte
	=============================================*/
	static public function ctrCorregir($tipo, $documento)
	{
		if ($tipo !== "S02" && $tipo !== "S03") {
			return array("ok" => false, "mensaje" => "Solo se corrigen facturas y boletas.");
		}

		$venta = ModeloErroresVentas::mdlVenta($tipo, $documento);
		if (!$venta) {
			return array("ok" => false, "mensaje" => "No se encontró el documento.");
		}
		if ($venta["estado"] === "ANULADO" || substr($documento, 0, 2) === "FX") {
			return array("ok" => false, "mensaje" => "Este documento no se puede corregir desde aquí.");
		}

		$tablaMov = "movimientosjf_" . (int) substr($venta["fecha"], 0, 4);
		if (!ModeloErroresVentas::mdlExisteTabla($tablaMov)) {
			return array("ok" => false, "mensaje" => "No existe la tabla de movimientos del año.");
		}

		$totalMov = ModeloErroresVentas::mdlTotalMovimientos($tablaMov, $tipo, $documento);
		if ($totalMov === null || $totalMov === false) {
			return array("ok" => false, "mensaje" => "El documento no tiene movimientos para recalcular.");
		}

		$tipoCta = $tipo === "S02" ? "03" : "01";
		$cargos = ModeloErroresVentas::mdlCargosCuenta($tipoCta, $documento);
		if (count($cargos) > 1) {
			return array("ok" => false, "mensaje" => "El documento tiene más de un cargo en cuenta corriente; revíselo en Cuentas corrientes.");
		}
		$cargo = count($cargos) === 1 ? $cargos[0] : null;

		$neto = round((float) $totalMov, 2);
		$igv = round($neto * 0.18, 2);
		$total = round($neto + $igv, 2);

		$respuesta = ModeloErroresVentas::mdlCorregir($tipo, $documento, $neto, $igv, $total, $cargo);
		if ($respuesta !== "ok") {
			return array("ok" => false, "mensaje" => "No se pudo corregir: " . $respuesta);
		}

		if ($cargo && class_exists("ControladorCuentas")) {
			ControladorCuentas::ctrAuditarMovimientoCuenta(array(
				"accion" => "CORREGIR_ERRORES",
				"campo" => "monto",
				"valor_anterior" => $cargo["monto"],
				"valor_nuevo" => $total,
				"id_cuenta" => $cargo["id"],
				"tipo_doc" => $tipoCta,
				"num_cta" => $documento,
				"monto" => $total,
				"saldo_antes" => $cargo["saldo"],
				"saldo_despues" => round($cargo["saldo"] + ($total - $cargo["monto"]), 2),
				"detalle" => "Venta recalculada desde movimientos (total anterior " . $venta["total"] . ")"
			));
		}

		$mensaje = "Venta actualizada: neto " . number_format($neto, 2) . ", IGV " . number_format($igv, 2) . ", total " . number_format($total, 2) . ".";
		$mensaje .= $cargo
			? " Cuenta corriente ajustada."
			: " No tenía cargo en cuenta corriente; revíselo en Cuentas corrientes.";

		return array("ok" => true, "mensaje" => $mensaje);
	}
}
