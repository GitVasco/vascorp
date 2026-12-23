<?php

if (!isset($_SESSION)) {
	session_start();
}

date_default_timezone_set("America/Lima");
ini_set("serialize_precision", "-1");

require_once "../controladores/errores-ventas.controlador.php";
require_once "../modelos/errores-ventas.modelo.php";
require_once "../controladores/cuentas.controlador.php";
require_once "../modelos/cuentas.modelo.php";

header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION["iniciarSesion"]) || $_SESSION["iniciarSesion"] !== "ok") {
	echo json_encode(array("ok" => false, "mensaje" => "Sesión expirada"));
	return;
}

$accion = isset($_POST["accion"]) ? $_POST["accion"] : "";
$anio = isset($_POST["anio"]) ? $_POST["anio"] : date("Y");
$mes = isset($_POST["mes"]) ? $_POST["mes"] : 0;

if ($accion === "descuadres") {
	echo json_encode(ControladorErroresVentas::ctrDescuadres($anio, $mes));
	return;
}

if ($accion === "correlativos") {
	echo json_encode(ControladorErroresVentas::ctrCorrelativos($anio, $mes));
	return;
}

if ($accion === "corregir") {
	$tipo = isset($_POST["tipo"]) ? $_POST["tipo"] : "";
	$documento = isset($_POST["documento"]) ? $_POST["documento"] : "";
	echo json_encode(ControladorErroresVentas::ctrCorregir($tipo, $documento));
	return;
}

echo json_encode(array("ok" => false, "mensaje" => "Acción no válida"));
