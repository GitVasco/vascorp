<?php

require_once "conexion.php";

class ModeloErroresVentas
{

	const TIPOS_VENTA = "'S02','S03','S05','E05'";

	static public function mdlExisteTabla($tabla)
	{
		$stmt = Conexion::conectar()->prepare("SHOW TABLES LIKE :tabla");
		$stmt->bindValue(":tabla", $tabla, PDO::PARAM_STR);
		$stmt->execute();
		return (bool) $stmt->fetchColumn();
	}

	/*=============================================
	CUADRE VENTA / MOVIMIENTOS / CUENTA CORRIENTE
	cc_original: cargo (+) del propio documento.
	cc_letras:   letras (85) cuyo doc_origen es el documento (canje).
	cc_abonos:   abonos (-) al documento; cuentan cuando el cargo
	             original se borró al pasar a letras.
	cc_nc:       aplicaciones de NC (cod_pago 97) hechas con la nota.
	=============================================*/
	static public function mdlCuadre($desde, $hasta, $tablaMov)
	{
		$tipoCta = "CASE v.tipo WHEN 'S02' THEN '03' WHEN 'S03' THEN '01' WHEN 'S05' THEN '08' WHEN 'E05' THEN '07' END";

		$movimientos = $tablaMov
			? "LEFT JOIN (
					SELECT m.tipo, m.documento, SUM(m.total) AS total_mov
					FROM $tablaMov m
					WHERE m.tipo IN (" . self::TIPOS_VENTA . ")
					GROUP BY m.tipo, m.documento
				) mv ON mv.tipo = v.tipo AND mv.documento = v.documento"
			: "";

		$sql = "SELECT
					v.tipo,
					v.tipo_documento,
					v.documento,
					v.fecha,
					v.cliente,
					v.neto,
					v.igv,
					v.total,
					v.estado,
					v.usureg,
					" . ($tablaMov ? "mv.total_mov" : "NULL") . " AS total_mov,
					(SELECT SUM(c.monto) FROM cuenta_ctejf c
						WHERE c.num_cta = v.documento AND c.tipo_doc = $tipoCta AND c.tip_mov = '+') AS cc_original,
					(SELECT SUM(c.monto) FROM cuenta_ctejf c
						WHERE c.doc_origen = v.documento AND c.tipo_doc = '85' AND c.tip_mov = '+' AND v.tipo <> 'E05') AS cc_letras,
					(SELECT COUNT(*) FROM cuenta_ctejf c
						WHERE c.doc_origen = v.documento AND c.tipo_doc = '85' AND c.tip_mov = '+' AND v.tipo <> 'E05') AS cc_letras_n,
					(SELECT SUM(c.monto) FROM cuenta_ctejf c
						WHERE c.num_cta = v.documento AND c.tipo_doc = $tipoCta AND c.tip_mov = '-' AND v.tipo <> 'E05') AS cc_abonos,
					(SELECT SUM(c.monto) FROM cuenta_ctejf c
						WHERE c.doc_origen = v.documento AND c.cod_pago = '97' AND c.tip_mov = '-' AND v.tipo = 'E05') AS cc_nc
				FROM ventajf v
				$movimientos
				WHERE v.fecha >= :desde
					AND v.fecha < :hasta
					AND v.tipo IN (" . self::TIPOS_VENTA . ")
					AND v.estado <> 'ANULADO'";

		$stmt = Conexion::conectar()->prepare($sql);
		$stmt->bindValue(":desde", $desde, PDO::PARAM_STR);
		$stmt->bindValue(":hasta", $hasta, PDO::PARAM_STR);
		$stmt->execute();

		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	static public function mdlNombresClientes($codigos)
	{
		$codigos = array_values(array_unique(array_filter($codigos, "strlen")));
		if (count($codigos) === 0) {
			return array();
		}

		$marcas = implode(",", array_fill(0, count($codigos), "?"));
		$stmt = Conexion::conectar()->prepare("SELECT codigo, nombre FROM clientesjf WHERE codigo IN ($marcas)");
		$stmt->execute($codigos);

		$nombres = array();
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
			$nombres[$fila["codigo"]] = $fila["nombre"];
		}
		return $nombres;
	}

	/*=============================================
	CORRELATIVOS (documentos de 12 caracteres: serie 4 + número 8)
	=============================================*/
	static public function mdlSeriesPeriodo($desde, $hasta)
	{
		$sql = "SELECT
					v.tipo,
					LEFT(v.documento, 4) AS serie,
					MIN(v.documento) AS primero,
					MAX(v.documento) AS ultimo,
					COUNT(*) AS cantidad
				FROM ventajf v
				WHERE v.fecha >= :desde
					AND v.fecha < :hasta
					AND v.tipo IN (" . self::TIPOS_VENTA . ")
					AND LENGTH(v.documento) = 12
				GROUP BY v.tipo, LEFT(v.documento, 4)
				ORDER BY v.tipo, serie";

		$stmt = Conexion::conectar()->prepare($sql);
		$stmt->bindValue(":desde", $desde, PDO::PARAM_STR);
		$stmt->bindValue(":hasta", $hasta, PDO::PARAM_STR);
		$stmt->execute();

		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	static public function mdlUltimoAnterior($tipo, $serie, $primero)
	{
		$sql = "SELECT MAX(v.documento)
				FROM ventajf v
				WHERE v.tipo = :tipo
					AND v.documento >= :serie
					AND v.documento < :primero
					AND v.documento LIKE :prefijo
					AND LENGTH(v.documento) = 12";

		$stmt = Conexion::conectar()->prepare($sql);
		$stmt->bindValue(":tipo", $tipo, PDO::PARAM_STR);
		$stmt->bindValue(":serie", $serie, PDO::PARAM_STR);
		$stmt->bindValue(":primero", $primero, PDO::PARAM_STR);
		$stmt->bindValue(":prefijo", $serie . "%", PDO::PARAM_STR);
		$stmt->execute();

		return $stmt->fetchColumn();
	}

	static public function mdlDocumentosEnRango($tipo, $desdeDoc, $hastaDoc)
	{
		$sql = "SELECT DISTINCT v.documento
				FROM ventajf v
				WHERE v.tipo = :tipo
					AND v.documento BETWEEN :desde AND :hasta";

		$stmt = Conexion::conectar()->prepare($sql);
		$stmt->bindValue(":tipo", $tipo, PDO::PARAM_STR);
		$stmt->bindValue(":desde", $desdeDoc, PDO::PARAM_STR);
		$stmt->bindValue(":hasta", $hastaDoc, PDO::PARAM_STR);
		$stmt->execute();

		return $stmt->fetchAll(PDO::FETCH_COLUMN);
	}

	/*=============================================
	CORREGIR: venta = movimientos, cargo en cte = nuevo total
	=============================================*/
	static public function mdlVenta($tipo, $documento)
	{
		$stmt = Conexion::conectar()->prepare("SELECT tipo, documento, fecha, neto, igv, total, estado FROM ventajf WHERE tipo = :tipo AND documento = :documento LIMIT 1");
		$stmt->bindValue(":tipo", $tipo, PDO::PARAM_STR);
		$stmt->bindValue(":documento", $documento, PDO::PARAM_STR);
		$stmt->execute();

		return $stmt->fetch(PDO::FETCH_ASSOC);
	}

	static public function mdlTotalMovimientos($tablaMov, $tipo, $documento)
	{
		$stmt = Conexion::conectar()->prepare("SELECT SUM(total) FROM $tablaMov WHERE tipo = :tipo AND documento = :documento");
		$stmt->bindValue(":tipo", $tipo, PDO::PARAM_STR);
		$stmt->bindValue(":documento", $documento, PDO::PARAM_STR);
		$stmt->execute();

		return $stmt->fetchColumn();
	}

	static public function mdlCargosCuenta($tipoCta, $documento)
	{
		$stmt = Conexion::conectar()->prepare("SELECT id, monto, saldo FROM cuenta_ctejf WHERE tipo_doc = :tipo AND num_cta = :documento AND tip_mov = '+'");
		$stmt->bindValue(":tipo", $tipoCta, PDO::PARAM_STR);
		$stmt->bindValue(":documento", $documento, PDO::PARAM_STR);
		$stmt->execute();

		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	static public function mdlCorregir($tipo, $documento, $neto, $igv, $total, $cargo)
	{
		$pdo = Conexion::conectar();

		try {
			$pdo->beginTransaction();

			$stmt = $pdo->prepare("UPDATE ventajf SET neto = :neto, igv = :igv, total = :total WHERE tipo = :tipo AND documento = :documento");
			$stmt->bindValue(":neto", $neto);
			$stmt->bindValue(":igv", $igv);
			$stmt->bindValue(":total", $total);
			$stmt->bindValue(":tipo", $tipo, PDO::PARAM_STR);
			$stmt->bindValue(":documento", $documento, PDO::PARAM_STR);
			if (!$stmt->execute()) {
				throw new Exception(implode(" ", $stmt->errorInfo()));
			}

			if ($cargo) {
				$saldo = round($cargo["saldo"] + ($total - $cargo["monto"]), 2);
				$stmt = $pdo->prepare("UPDATE cuenta_ctejf SET monto = :monto, saldo = :saldo WHERE id = :id");
				$stmt->bindValue(":monto", $total);
				$stmt->bindValue(":saldo", $saldo);
				$stmt->bindValue(":id", $cargo["id"], PDO::PARAM_INT);
				if (!$stmt->execute()) {
					throw new Exception(implode(" ", $stmt->errorInfo()));
				}
			}

			$pdo->commit();
			return "ok";
		} catch (Exception $e) {
			if ($pdo->inTransaction()) {
				$pdo->rollBack();
			}
			return $e->getMessage();
		}
	}
}
