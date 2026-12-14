<?php

@ini_set("display_errors", "0");
error_reporting(0);

if (!isset($_SESSION)) {
    session_start();
}

include "../reportes_excel/Classes/PHPExcel.php";
require_once "../../controladores/config.php";
require_once "../../controladores/permisos-modulos.config.php";
require_once "../../modelos/conexion.php";
require_once "../../modelos/exportacion.modelo.php";
require_once "../../controladores/exportacion.controlador.php";

if (!isset($_SESSION["iniciarSesion"]) || $_SESSION["iniciarSesion"] !== "ok") {
    echo "Acceso no autorizado.";
    exit;
}

if (!class_exists("ControladorExportacion") || !ControladorExportacion::puedeUsar()) {
    echo "Acceso no autorizado.";
    exit;
}

date_default_timezone_set("America/Lima");

$pack = ControladorExportacion::ctrModelosCodigoSunat();
$filas = isset($pack["datos"]) ? $pack["datos"] : (isset($pack["modelos"]) ? $pack["modelos"] : array());

$estado = isset($_GET["estado"]) ? strtoupper(trim((string) $_GET["estado"])) : "";
$tipo = isset($_GET["tipo"]) ? trim((string) $_GET["tipo"]) : "";
$marca = isset($_GET["marca"]) ? trim((string) $_GET["marca"]) : "";
$sin = !empty($_GET["sin"]);
$override = !empty($_GET["override"]);
$q = isset($_GET["q"]) ? trim((string) $_GET["q"]) : "";
$qNorm = function_exists("mb_strtoupper")
    ? mb_strtoupper($q, "UTF-8")
    : strtoupper($q);

$out = array();
foreach ($filas as $r) {
    if ($estado !== "" && strtoupper(trim((string) (isset($r["estado"]) ? $r["estado"] : ""))) !== $estado) {
        continue;
    }
    if ($tipo !== "" && trim((string) (isset($r["tipo"]) ? $r["tipo"] : "")) !== $tipo) {
        continue;
    }
    if ($marca !== "" && trim((string) (isset($r["marca"]) ? $r["marca"] : "")) !== $marca) {
        continue;
    }
    if ($sin && empty($r["sin_efectivo"])) {
        continue;
    }
    if ($override && (!isset($r["modo"]) || ($r["modo"] !== "override" && $r["modo"] !== "vacio"))) {
        continue;
    }
    if ($qNorm !== "") {
        $blob = (isset($r["modelo"]) ? $r["modelo"] : "") . " "
            . (isset($r["nombre"]) ? $r["nombre"] : "") . " "
            . (isset($r["tipo"]) ? $r["tipo"] : "") . " "
            . (isset($r["marca"]) ? $r["marca"] : "") . " "
            . (isset($r["recomendado"]) ? $r["recomendado"] : "") . " "
            . (isset($r["efectivo"]) ? $r["efectivo"] : "");
        $blobU = function_exists("mb_strtoupper")
            ? mb_strtoupper($blob, "UTF-8")
            : strtoupper($blob);
        if (strpos($blobU, $qNorm) === false) {
            continue;
        }
    }
    $out[] = $r;
}

function cpsExcelTexto($valor)
{
    if ($valor === null) {
        return "";
    }
    return (string) $valor;
}

function cpsExcelModo($modo)
{
    if ($modo === "override") {
        return "Override";
    }
    if ($modo === "vacio") {
        return "No enviar";
    }
    return "Usar recomendado";
}

$objPHPExcel = new PHPExcel();
$objPHPExcel->getProperties()
    ->setCreator("Corp. Vasco")
    ->setTitle("Códigos producto SUNAT")
    ->setSubject("Catálogo 25 por modelo");

$hoja = $objPHPExcel->getActiveSheet();
$hoja->setTitle("Modelos");

$estiloTitulo = array(
    "font" => array("bold" => true, "size" => 12, "name" => "Calibri"),
);
$estiloCabecera = array(
    "font" => array("bold" => true, "size" => 10, "name" => "Calibri", "color" => array("rgb" => "FFFFFF")),
    "fill" => array(
        "type" => PHPExcel_Style_Fill::FILL_SOLID,
        "color" => array("rgb" => "3C8DBC"),
    ),
    "alignment" => array(
        "horizontal" => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
        "vertical" => PHPExcel_Style_Alignment::VERTICAL_CENTER,
    ),
    "borders" => array(
        "allborders" => array("style" => PHPExcel_Style_Border::BORDER_THIN),
    ),
);
$estiloCelda = array(
    "font" => array("size" => 10, "name" => "Calibri"),
    "borders" => array(
        "allborders" => array("style" => PHPExcel_Style_Border::BORDER_THIN),
    ),
    "alignment" => array(
        "vertical" => PHPExcel_Style_Alignment::VERTICAL_CENTER,
    ),
);

$hoja->setCellValue("A1", "Códigos producto SUNAT (Catálogo 25)");
$hoja->mergeCells("A1:M1");
$hoja->getStyle("A1")->applyFromArray($estiloTitulo);
$hoja->setCellValue(
    "A2",
    "Generado: " . date("d/m/Y H:i") . " · Filas: " . count($out)
);
$hoja->mergeCells("A2:M2");

$cabeceras = array(
    "A" => "Modelo",
    "B" => "Descripción",
    "C" => "Estado",
    "D" => "Tipo",
    "E" => "Marca",
    "F" => "Línea",
    "G" => "Recomendado",
    "H" => "Desc. recomendado",
    "I" => "Origen recomendado",
    "J" => "Modo",
    "K" => "Código propio",
    "L" => "Efectivo",
    "M" => "Desc. efectivo",
);

foreach ($cabeceras as $col => $txt) {
    $hoja->setCellValue($col . "4", $txt);
}
$hoja->getStyle("A4:M4")->applyFromArray($estiloCabecera);
$hoja->getRowDimension(4)->setRowHeight(18);

$fila = 5;
foreach ($out as $r) {
    $hoja->setCellValueExplicit("A" . $fila, cpsExcelTexto(isset($r["modelo"]) ? $r["modelo"] : ""), PHPExcel_Cell_DataType::TYPE_STRING);
    $hoja->setCellValue("B" . $fila, cpsExcelTexto(isset($r["nombre"]) ? $r["nombre"] : ""));
    $hoja->setCellValue("C" . $fila, cpsExcelTexto(isset($r["estado"]) ? $r["estado"] : ""));
    $hoja->setCellValue("D" . $fila, cpsExcelTexto(isset($r["tipo"]) ? $r["tipo"] : ""));
    $hoja->setCellValue("E" . $fila, cpsExcelTexto(isset($r["marca"]) ? $r["marca"] : ""));
    $hoja->setCellValue("F" . $fila, cpsExcelTexto(isset($r["linea"]) ? $r["linea"] : ""));
    $hoja->setCellValueExplicit("G" . $fila, cpsExcelTexto(isset($r["recomendado"]) ? $r["recomendado"] : ""), PHPExcel_Cell_DataType::TYPE_STRING);
    $hoja->setCellValue("H" . $fila, cpsExcelTexto(isset($r["recomendado_desc"]) ? $r["recomendado_desc"] : ""));
    $hoja->setCellValue("I" . $fila, cpsExcelTexto(isset($r["recomendado_origen"]) ? $r["recomendado_origen"] : ""));
    $hoja->setCellValue("J" . $fila, cpsExcelModo(isset($r["modo"]) ? $r["modo"] : ""));
    $propio = "";
    if (isset($r["modo"]) && $r["modo"] === "override") {
        $propio = isset($r["cod_propio"]) ? $r["cod_propio"] : "";
    } elseif (isset($r["modo"]) && $r["modo"] === "vacio") {
        $propio = "(vacío)";
    }
    $hoja->setCellValueExplicit("K" . $fila, cpsExcelTexto($propio), PHPExcel_Cell_DataType::TYPE_STRING);
    $hoja->setCellValueExplicit("L" . $fila, cpsExcelTexto(isset($r["efectivo"]) ? $r["efectivo"] : ""), PHPExcel_Cell_DataType::TYPE_STRING);
    $hoja->setCellValue("M" . $fila, cpsExcelTexto(isset($r["efectivo_desc"]) ? $r["efectivo_desc"] : ""));
    $hoja->getStyle("A" . $fila . ":M" . $fila)->applyFromArray($estiloCelda);
    $fila++;
}

$anchos = array(
    "A" => 12, "B" => 36, "C" => 14, "D" => 12, "E" => 14, "F" => 16,
    "G" => 12, "H" => 32, "I" => 12, "J" => 16, "K" => 12, "L" => 12, "M" => 32,
);
foreach ($anchos as $col => $w) {
    $hoja->getColumnDimension($col)->setWidth($w);
}
$hoja->freezePane("A5");
if ($fila > 5) {
    $hoja->setAutoFilter("A4:M" . ($fila - 1));
}

$nombreArchivo = "codigos_producto_sunat_" . date("Ymd_His") . ".xls";

while (ob_get_level() > 0) {
    ob_end_clean();
}

header("Content-Type: application/vnd.ms-excel");
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header("Cache-Control: max-age=0");
header("Pragma: public");

$objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
$objWriter->save("php://output");
exit;
