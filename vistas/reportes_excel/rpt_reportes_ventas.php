<?php

@ini_set("display_errors", "0");
error_reporting(0);

if (!isset($_SESSION)) {
    session_start();
}

include "../reportes_excel/Classes/PHPExcel.php";
require_once "../../controladores/config.php";
require_once "../../modelos/conexion.php";
require_once "../../modelos/facturacion.modelo.php";
require_once "../../controladores/facturacion.controlador.php";

if (!isset($_SESSION["iniciarSesion"]) || $_SESSION["iniciarSesion"] !== "ok") {
    echo "Acceso no autorizado.";
    exit;
}

date_default_timezone_set("America/Lima");

$optipo = isset($_GET["optipo"]) ? trim((string) $_GET["optipo"]) : "resumen";
$opdocumento = isset($_GET["opdocumento"]) ? trim((string) $_GET["opdocumento"]) : "todos";
$impuesto = isset($_GET["impuesto"]) ? trim((string) $_GET["impuesto"]) : "0";
$vend = isset($_GET["vend"]) ? trim((string) $_GET["vend"]) : "todos";
$inicio = isset($_GET["inicio"]) ? trim((string) $_GET["inicio"]) : "todos";
$fin = isset($_GET["fin"]) ? trim((string) $_GET["fin"]) : "todos";

$tiposValidos = array("resumen", "detallado", "postalResumen", "PostalDetalle");
if (!in_array($optipo, $tiposValidos, true)) {
    echo "Tipo de reporte no válido.";
    exit;
}

if ($vend === "") {
    $vend = "todos";
}
if ($inicio === "") {
    $inicio = "todos";
}
if ($fin === "") {
    $fin = "todos";
}
if ($impuesto !== "1") {
    $impuesto = "0";
}

function rvExcelTexto($valor)
{
    if ($valor === null) {
        return "";
    }
    return (string) $valor;
}

function rvExcelNumero($valor)
{
    if ($valor === null || $valor === "") {
        return null;
    }
    if (is_numeric($valor)) {
        return (float) $valor;
    }
    $limpio = str_replace(",", "", (string) $valor);
    return is_numeric($limpio) ? (float) $limpio : null;
}

function rvExcelFechaTexto($valor)
{
    $valor = trim((string) $valor);
    if ($valor === "") {
        return "";
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $valor)) {
        return substr($valor, 8, 2) . "/" . substr($valor, 5, 2) . "/" . substr($valor, 0, 4);
    }
    return $valor;
}

function rvExcelPeriodo($inicio, $fin)
{
    $partes = array();
    if ($inicio !== "todos") {
        $partes[] = "desde " . rvExcelFechaTexto($inicio);
    }
    if ($fin !== "todos") {
        $partes[] = "hasta " . rvExcelFechaTexto($fin);
    }
    return empty($partes) ? "Año actual" : implode(" ", $partes);
}

/**
 * Mapa tipo|documento de venta -> RUC/DNI del cliente.
 */
function rvMapDocCliente($opdocumento, $vend, $inicio, $fin)
{
    $sql = "SELECT
            v.tipo,
            v.documento,
            c.documento AS doc_cliente,
            c.tipo_documento AS tip_doc_cliente
        FROM ventajf v
        LEFT JOIN clientesjf c ON v.cliente = c.codigo
        WHERE v.tipo NOT IN ('S01')
          AND v.vendedor <> '99'
          AND v.estado <> 'ANULADO'";

    if ($inicio !== "todos" && $fin !== "todos") {
        $sql .= " AND v.fecha BETWEEN :inicio AND :fin";
    } else {
        $sql .= " AND YEAR(v.fecha) = YEAR(NOW())";
    }
    if ($vend !== "todos") {
        $sql .= " AND v.vendedor = :vend";
    }
    if ($opdocumento !== "todos") {
        $sql .= " AND v.tipo = :documento";
    }

    $mapa = array();
    try {
        $stmt = Conexion::conectar()->prepare($sql);
        if ($inicio !== "todos" && $fin !== "todos") {
            $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
            $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
        }
        if ($vend !== "todos") {
            $stmt->bindParam(":vend", $vend, PDO::PARAM_STR);
        }
        if ($opdocumento !== "todos") {
            $stmt->bindParam(":documento", $opdocumento, PDO::PARAM_STR);
        }
        $stmt->execute();
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($filas as $f) {
            $tipo = isset($f["tipo"]) ? (string) $f["tipo"] : "";
            $doc = isset($f["documento"]) ? (string) $f["documento"] : "";
            if ($tipo === "" || $doc === "") {
                continue;
            }
            $mapa[$tipo . "|" . $doc] = array(
                "doc" => isset($f["doc_cliente"]) ? (string) $f["doc_cliente"] : "",
                "tip" => isset($f["tip_doc_cliente"]) ? (string) $f["tip_doc_cliente"] : "",
            );
        }
    } catch (Exception $e) {
        return array();
    }

    return $mapa;
}

function rvDocClienteDeMapa($mapa, $tipo, $documento)
{
    $clave = (string) $tipo . "|" . (string) $documento;
    if (!isset($mapa[$clave])) {
        return "";
    }
    return isset($mapa[$clave]["doc"]) ? (string) $mapa[$clave]["doc"] : "";
}

$todos = ($opdocumento === "todos");

switch ($optipo) {
    case "detallado":
        $ventas = $todos
            ? ControladorFacturacion::ctrMostrarVentaDetalle($optipo, $opdocumento, $impuesto, $vend, $inicio, $fin)
            : ControladorFacturacion::ctrMostrarTipoVentaDetalle($optipo, $opdocumento, $impuesto, $vend, $inicio, $fin);
        $titulo = "Ventas por vendedor - Detallado";
        $nombreHoja = "Detalle";
        $prefijoArchivo = "ventas_detalle";
        break;
    case "PostalResumen":
        $ventas = $todos
            ? ControladorFacturacion::ctrMostrarVentaPostalRsm($optipo, $opdocumento, $impuesto, $vend, $inicio, $fin)
            : ControladorFacturacion::ctrMostrarTipoVentaPostalRsm($optipo, $opdocumento, $impuesto, $vend, $inicio, $fin);
        $titulo = "Ventas por vendedor - Cod. Postal Resumen";
        $nombreHoja = "Postal Rsm";
        $prefijoArchivo = "ventas_postal_rsm";
        break;
    case "PostalDetalle":
        $ventas = $todos
            ? ControladorFacturacion::ctrMostrarVentaPostalDet($optipo, $opdocumento, $impuesto, $vend, $inicio, $fin)
            : ControladorFacturacion::ctrMostrarTipoVentaPostalDet($optipo, $opdocumento, $impuesto, $vend, $inicio, $fin);
        $titulo = "Ventas por vendedor - Cod. Postal Detalle";
        $nombreHoja = "Postal Det";
        $prefijoArchivo = "ventas_postal_det";
        break;
    default:
        $ventas = $todos
            ? ControladorFacturacion::ctrMostrarVentaResumen($optipo, $opdocumento, $impuesto, $vend, $inicio, $fin)
            : ControladorFacturacion::ctrMostrarTipoVentaResumen($optipo, $opdocumento, $impuesto, $vend, $inicio, $fin);
        $titulo = "Ventas por vendedor - Resumen";
        $nombreHoja = "Resumen";
        $prefijoArchivo = "ventas_resumen";
        break;
}

if (!is_array($ventas)) {
    $ventas = array();
}

$objPHPExcel = new PHPExcel();
$objPHPExcel->getProperties()
    ->setCreator("Corp. Vasco")
    ->setTitle($titulo)
    ->setSubject($titulo);

$hoja = $objPHPExcel->getActiveSheet();
$hoja->setTitle($nombreHoja);

$estiloTitulo = array(
    "font" => array("bold" => true, "size" => 12, "name" => "Calibri"),
    "alignment" => array(
        "horizontal" => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
        "vertical" => PHPExcel_Style_Alignment::VERTICAL_CENTER,
    ),
);

$estiloCabecera = array(
    "font" => array("bold" => true, "size" => 10, "color" => array("rgb" => "FFFFFF"), "name" => "Calibri"),
    "fill" => array("type" => PHPExcel_Style_Fill::FILL_SOLID, "color" => array("rgb" => "3C8DBC")),
    "alignment" => array(
        "horizontal" => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
        "vertical" => PHPExcel_Style_Alignment::VERTICAL_CENTER,
        "wrap" => true,
    ),
    "borders" => array(
        "allborders" => array("style" => PHPExcel_Style_Border::BORDER_THIN, "color" => array("rgb" => "2E6B8A")),
    ),
);

$estiloCelda = array(
    "font" => array("size" => 10, "name" => "Calibri"),
    "alignment" => array("vertical" => PHPExcel_Style_Alignment::VERTICAL_CENTER),
    "borders" => array(
        "allborders" => array("style" => PHPExcel_Style_Border::BORDER_THIN, "color" => array("rgb" => "CCCCCC")),
    ),
);

$estiloGrupo = array(
    "font" => array("bold" => true, "size" => 10, "name" => "Calibri"),
    "fill" => array("type" => PHPExcel_Style_Fill::FILL_SOLID, "color" => array("rgb" => "D6EAF8")),
    "alignment" => array("vertical" => PHPExcel_Style_Alignment::VERTICAL_CENTER),
    "borders" => array(
        "allborders" => array("style" => PHPExcel_Style_Border::BORDER_THIN, "color" => array("rgb" => "CCCCCC")),
    ),
);

$estiloTotal = array(
    "font" => array("bold" => true, "size" => 10, "name" => "Calibri"),
    "fill" => array("type" => PHPExcel_Style_Fill::FILL_SOLID, "color" => array("rgb" => "FCF3CF")),
    "alignment" => array("vertical" => PHPExcel_Style_Alignment::VERTICAL_CENTER),
    "borders" => array(
        "allborders" => array("style" => PHPExcel_Style_Border::BORDER_THIN, "color" => array("rgb" => "CCCCCC")),
    ),
);

$igvTxt = ($impuesto === "1") ? "SI" : "NO";
$periodoTxt = rvExcelPeriodo($inicio, $fin);

$hoja->setCellValue("A1", "CORPORACIÓN VASCO S.A.C.");
$hoja->setCellValue("A2", $titulo . " | IGV: " . $igvTxt . " | " . $periodoTxt);
$hoja->getStyle("A1")->applyFromArray($estiloTitulo);
$hoja->getStyle("A2")->applyFromArray(array(
    "font" => array("size" => 10, "name" => "Calibri"),
));

$fila = 4;
$ultimaCol = "C";

if ($optipo === "resumen") {
    $ultimaCol = "C";
    $hoja->fromArray(array("Vendedor", "Descripción", "Total S/."), null, "A4");
    $hoja->getStyle("A4:C4")->applyFromArray($estiloCabecera);
    $fila = 5;
    $suma = 0.0;
    foreach ($ventas as $value) {
        $total = rvExcelNumero(isset($value["total"]) ? $value["total"] : null);
        if ($total !== null) {
            $suma += $total;
        }
        $hoja->setCellValueExplicit("A" . $fila, rvExcelTexto(isset($value["vendedor"]) ? $value["vendedor"] : ""), PHPExcel_Cell_DataType::TYPE_STRING);
        $hoja->setCellValue("B" . $fila, rvExcelTexto(isset($value["descripcion"]) ? $value["descripcion"] : ""));
        if ($total !== null) {
            $hoja->setCellValue("C" . $fila, $total);
        }
        $hoja->getStyle("A" . $fila . ":C" . $fila)->applyFromArray($estiloCelda);
        $fila++;
    }
    $hoja->setCellValue("B" . $fila, "Total General");
    $hoja->setCellValue("C" . $fila, $suma);
    $hoja->getStyle("A" . $fila . ":C" . $fila)->applyFromArray($estiloTotal);
    $hoja->getStyle("C5:C" . $fila)->getNumberFormat()->setFormatCode("#,##0.00");
} elseif ($optipo === "detallado") {
    $mapaDocs = rvMapDocCliente($opdocumento, $vend, $inicio, $fin);
    $ultimaCol = "G";
    $hoja->fromArray(array("Vendedor", "Tipo", "Nro. doc.", "Fecha", "RUC/DNI", "Cliente", "Total S/."), null, "A4");
    $hoja->getStyle("A4:G4")->applyFromArray($estiloCabecera);
    $fila = 5;
    $vendedorActual = "";
    foreach ($ventas as $value) {
        $tipo = isset($value["tipo"]) ? (string) $value["tipo"] : "";
        $documento = isset($value["documento"]) ? (string) $value["documento"] : "";
        $total = rvExcelNumero(isset($value["total"]) ? $value["total"] : null);

        if ($tipo === "A00") {
            $vendedorActual = rvExcelTexto(isset($value["vendedor"]) ? $value["vendedor"] : "");
            $hoja->setCellValueExplicit("A" . $fila, $vendedorActual, PHPExcel_Cell_DataType::TYPE_STRING);
            $hoja->setCellValue("B" . $fila, "Vendedor");
            $hoja->setCellValue("F" . $fila, rvExcelTexto(isset($value["nombre"]) ? $value["nombre"] : ""));
            $hoja->getStyle("A" . $fila . ":G" . $fila)->applyFromArray($estiloGrupo);
            $fila++;
            continue;
        }

        if ($tipo === "S99" || $documento === "subtotal") {
            $hoja->setCellValueExplicit("A" . $fila, $vendedorActual, PHPExcel_Cell_DataType::TYPE_STRING);
            $hoja->setCellValue("F" . $fila, "Total Serie");
            if ($total !== null) {
                $hoja->setCellValue("G" . $fila, $total);
            }
            $hoja->getStyle("A" . $fila . ":G" . $fila)->applyFromArray($estiloTotal);
            $fila++;
            continue;
        }

        $docCliente = rvDocClienteDeMapa($mapaDocs, $tipo, $documento);
        $hoja->setCellValueExplicit("A" . $fila, $vendedorActual !== "" ? $vendedorActual : rvExcelTexto(isset($value["vendedor"]) ? $value["vendedor"] : ""), PHPExcel_Cell_DataType::TYPE_STRING);
        $hoja->setCellValue("B" . $fila, rvExcelTexto(isset($value["tipo_documento"]) ? $value["tipo_documento"] : ""));
        $hoja->setCellValueExplicit("C" . $fila, rvExcelTexto($documento), PHPExcel_Cell_DataType::TYPE_STRING);
        $hoja->setCellValue("D" . $fila, rvExcelFechaTexto(isset($value["fecha"]) ? $value["fecha"] : ""));
        $hoja->setCellValueExplicit("E" . $fila, rvExcelTexto($docCliente), PHPExcel_Cell_DataType::TYPE_STRING);
        $hoja->setCellValue("F" . $fila, rvExcelTexto(isset($value["nombre"]) ? $value["nombre"] : ""));
        if ($total !== null) {
            $hoja->setCellValue("G" . $fila, $total);
        }
        $hoja->getStyle("A" . $fila . ":G" . $fila)->applyFromArray($estiloCelda);
        $fila++;
    }
    if ($fila > 5) {
        $hoja->getStyle("G5:G" . ($fila - 1))->getNumberFormat()->setFormatCode("#,##0.00");
    }
} elseif ($optipo === "PostalResumen") {
    $ultimaCol = "D";
    $hoja->fromArray(array("Vendedor", "Cod. Postal", "Ubicación", "Total S/."), null, "A4");
    $hoja->getStyle("A4:D4")->applyFromArray($estiloCabecera);
    $fila = 5;
    $vendedorActual = "";
    foreach ($ventas as $value) {
        $ubigeo = isset($value["ubigeo"]) ? (string) $value["ubigeo"] : "";
        $total = rvExcelNumero(isset($value["total"]) ? $value["total"] : null);

        if ($ubigeo === "000000") {
            $vendedorActual = rvExcelTexto(isset($value["vendedor"]) ? $value["vendedor"] : "");
            $hoja->setCellValueExplicit("A" . $fila, $vendedorActual, PHPExcel_Cell_DataType::TYPE_STRING);
            $hoja->setCellValue("B" . $fila, "Vendedor");
            $hoja->setCellValue("C" . $fila, rvExcelTexto(isset($value["ubicacion"]) ? $value["ubicacion"] : ""));
            $hoja->getStyle("A" . $fila . ":D" . $fila)->applyFromArray($estiloGrupo);
            $fila++;
            continue;
        }

        if ($ubigeo === "Z") {
            $hoja->setCellValueExplicit("A" . $fila, $vendedorActual, PHPExcel_Cell_DataType::TYPE_STRING);
            $hoja->setCellValue("C" . $fila, "Total");
            if ($total !== null) {
                $hoja->setCellValue("D" . $fila, $total);
            }
            $hoja->getStyle("A" . $fila . ":D" . $fila)->applyFromArray($estiloTotal);
            $fila++;
            continue;
        }

        $hoja->setCellValueExplicit("A" . $fila, $vendedorActual !== "" ? $vendedorActual : rvExcelTexto(isset($value["vendedor"]) ? $value["vendedor"] : ""), PHPExcel_Cell_DataType::TYPE_STRING);
        $hoja->setCellValueExplicit("B" . $fila, rvExcelTexto($ubigeo), PHPExcel_Cell_DataType::TYPE_STRING);
        $hoja->setCellValue("C" . $fila, rvExcelTexto(isset($value["ubicacion"]) ? $value["ubicacion"] : ""));
        if ($total !== null) {
            $hoja->setCellValue("D" . $fila, $total);
        }
        $hoja->getStyle("A" . $fila . ":D" . $fila)->applyFromArray($estiloCelda);
        $fila++;
    }
    if ($fila > 5) {
        $hoja->getStyle("D5:D" . ($fila - 1))->getNumberFormat()->setFormatCode("#,##0.00");
    }
} else {
    $mapaDocs = rvMapDocCliente($opdocumento, $vend, $inicio, $fin);
    $ultimaCol = "G";
    $hoja->fromArray(array("Vendedor", "Tipo", "Nro. doc.", "Fecha", "RUC/DNI", "Ubicación / Cliente", "Total S/."), null, "A4");
    $hoja->getStyle("A4:G4")->applyFromArray($estiloCabecera);
    $fila = 5;
    $vendedorActual = "";
    foreach ($ventas as $value) {
        $tipo = isset($value["tipo"]) ? (string) $value["tipo"] : "";
        $documento = isset($value["documento"]) ? (string) $value["documento"] : "";
        $total = rvExcelNumero(isset($value["total"]) ? $value["total"] : null);

        if ($tipo === "A00") {
            $vendedorActual = rvExcelTexto(isset($value["vendedor"]) ? $value["vendedor"] : "");
            $hoja->setCellValueExplicit("A" . $fila, $vendedorActual, PHPExcel_Cell_DataType::TYPE_STRING);
            $hoja->setCellValue("B" . $fila, "Vendedor");
            $hoja->setCellValue("F" . $fila, rvExcelTexto(isset($value["ubicacion"]) ? $value["ubicacion"] : ""));
            $hoja->getStyle("A" . $fila . ":G" . $fila)->applyFromArray($estiloGrupo);
            $fila++;
            continue;
        }

        if ($tipo === "S98") {
            $hoja->setCellValueExplicit("A" . $fila, $vendedorActual, PHPExcel_Cell_DataType::TYPE_STRING);
            $hoja->setCellValue("B" . $fila, "Cod. Postal");
            $hoja->setCellValue("F" . $fila, rvExcelTexto(isset($value["ubicacion"]) ? $value["ubicacion"] : ""));
            if ($total !== null) {
                $hoja->setCellValue("G" . $fila, $total);
            }
            $hoja->getStyle("A" . $fila . ":G" . $fila)->applyFromArray($estiloGrupo);
            $fila++;
            continue;
        }

        if ($tipo === "S99") {
            $hoja->setCellValueExplicit("A" . $fila, $vendedorActual, PHPExcel_Cell_DataType::TYPE_STRING);
            $hoja->setCellValue("F" . $fila, "Total");
            if ($total !== null) {
                $hoja->setCellValue("G" . $fila, $total);
            }
            $hoja->getStyle("A" . $fila . ":G" . $fila)->applyFromArray($estiloTotal);
            $fila++;
            continue;
        }

        $docCliente = rvDocClienteDeMapa($mapaDocs, $tipo, $documento);
        $hoja->setCellValueExplicit("A" . $fila, $vendedorActual !== "" ? $vendedorActual : rvExcelTexto(isset($value["vendedor"]) ? $value["vendedor"] : ""), PHPExcel_Cell_DataType::TYPE_STRING);
        $hoja->setCellValue("B" . $fila, rvExcelTexto(isset($value["tipo_documento"]) ? $value["tipo_documento"] : ""));
        $hoja->setCellValueExplicit("C" . $fila, rvExcelTexto($documento), PHPExcel_Cell_DataType::TYPE_STRING);
        $hoja->setCellValue("D" . $fila, rvExcelFechaTexto(isset($value["fecha"]) ? $value["fecha"] : ""));
        $hoja->setCellValueExplicit("E" . $fila, rvExcelTexto($docCliente), PHPExcel_Cell_DataType::TYPE_STRING);
        $hoja->setCellValue("F" . $fila, rvExcelTexto(isset($value["ubicacion"]) ? $value["ubicacion"] : ""));
        if ($total !== null) {
            $hoja->setCellValue("G" . $fila, $total);
        }
        $hoja->getStyle("A" . $fila . ":G" . $fila)->applyFromArray($estiloCelda);
        $fila++;
    }
    if ($fila > 5) {
        $hoja->getStyle("G5:G" . ($fila - 1))->getNumberFormat()->setFormatCode("#,##0.00");
    }
}

$anchos = array(
    "A" => 12,
    "B" => 14,
    "C" => 16,
    "D" => 12,
    "E" => 16,
    "F" => 40,
    "G" => 14,
);
if ($optipo === "resumen") {
    $anchos = array("A" => 12, "B" => 45, "C" => 14);
} elseif ($optipo === "PostalResumen") {
    $anchos = array("A" => 12, "B" => 14, "C" => 45, "D" => 14);
} elseif ($optipo === "detallado") {
    $anchos = array("A" => 12, "B" => 14, "C" => 16, "D" => 12, "E" => 16, "F" => 40, "G" => 14);
}
foreach ($anchos as $col => $w) {
    $hoja->getColumnDimension($col)->setWidth($w);
}
$hoja->freezePane("A5");
if ($fila > 5) {
    $hoja->setAutoFilter("A4:" . $ultimaCol . "4");
}

$nombreArchivo = $prefijoArchivo . "_" . date("Ymd_His") . ".xls";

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
