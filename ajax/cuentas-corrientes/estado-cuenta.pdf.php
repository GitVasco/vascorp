<?php

session_start();

date_default_timezone_set("America/Lima");

if (!isset($_SESSION["iniciarSesion"]) || $_SESSION["iniciarSesion"] !== "ok"
    || !isset($_SESSION["cuenta"]) || (int) $_SESSION["cuenta"] !== 1) {
    http_response_code(403);
    echo "Sin permiso para cuentas corrientes.";
    exit;
}

require_once "../../controladores/config.php";
require_once "../../modelos/conexion.php";
require_once "../../modelos/estado-cuenta.modelo.php";
require_once "../../modelos/grupos-empresariales.modelo.php";
require_once "../../controladores/grupos-empresariales.controlador.php";
require_once "../../controladores/estado-cuenta-reporte.lib.php";
require_once "../../extensiones/tcpdf/pdf/config/tcpdf_config_alt.php";
require_once "../../extensiones/tcpdf/tcpdf.php";

function ecParam($nombre)
{
    return isset($_GET[$nombre]) ? trim((string) $_GET[$nombre]) : "";
}

function ecFechaValida($f)
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $f, $x) && checkdate((int) $x[2], (int) $x[3], (int) $x[1]);
}

function ecMonto($n)
{
    return number_format(abs($n) < 0.005 ? 0 : $n, 2);
}

function ecFecha($f)
{
    $t = strtotime((string) $f);
    return $t ? date("d/m/Y", $t) : "-";
}

$tipo = ecParam("tipo") === "grupo" ? "grupo" : "cliente";
$codigo = ecParam("codigo");
$desde = ecParam("desde");
$hasta = ecParam("hasta");

if ($codigo === "" || !ecFechaValida($desde) || !ecFechaValida($hasta) || $desde > $hasta) {
    http_response_code(400);
    echo "Parámetros no válidos.";
    exit;
}

$clientes = ModeloEstadoCuenta::mdlClientesReporte($tipo, $codigo);
if (!$clientes) {
    http_response_code(404);
    echo "No se encontró el cliente o grupo.";
    exit;
}

$titulo = $clientes[0]["nombre"];
if ($tipo === "grupo") {
    $titulo = $codigo;
    foreach (ControladorGruposEmpresariales::ctrMostrarGruposActivos() as $g) {
        if (trim($g["codigo"]) === $codigo) {
            $titulo = $g["nombre"];
        }
    }
}
$titulo = mb_strtoupper($titulo, "UTF-8");

$nombres = array();
foreach ($clientes as $c) {
    $nombres[$c["codigo"]] = $c["nombre"];
}
$reporte = EstadoCuentaReporte::armar(ModeloEstadoCuenta::mdlMovimientosReporte(array_keys($nombres)), $desde, $hasta);
$catalogo = ModeloEstadoCuenta::mdlTiposPago();

// En un grupo, por defecto solo se listan los clientes que aparecen en el reporte
if ($tipo === "grupo" && ecParam("sin_cuenta") !== "1") {
    $conCuenta = array();
    foreach ($reporte["documentos"] as $d) {
        $conCuenta[$d["cliente"]] = true;
    }
    $clientes = array_values(array_filter($clientes, function ($c) use ($conCuenta) {
        return isset($conCuenta[$c["codigo"]]);
    }));
}

class EstadoCuentaPdf extends TCPDF
{
    public $titulo = "";

    public function Header()
    {
    }

    public function Footer()
    {
        $this->SetY(-10);
        $this->SetFont("helvetica", "", 7);
        $this->SetTextColor(90, 90, 90);
        $this->Cell(150, 5, "Estado de cuenta " . $this->titulo . " - Impreso " . date("d/m/Y H:i"), 0, false, "L", false, "", 1);
        $this->Cell(0, 5, "Pág. " . $this->getAliasNumPage() . " / " . $this->getAliasNbPages(), 0, false, "R");
    }
}

// Paleta (la misma de las órdenes de servicio de producción)
$cOscuro = array(28, 44, 66);
$cAcento = array(60, 141, 188);
$cClaro = array(238, 243, 248);
$cTotal = array(226, 234, 243);

$pdf = new EstadoCuentaPdf("P", "mm", "A4", true, "UTF-8", false);
$pdf->titulo = $titulo;
$pdf->SetCreator("Vascorp");
$pdf->SetTitle("Estado de cuenta - " . $titulo);
$pdf->SetMargins(10, 14, 10);
$pdf->SetAutoPageBreak(true, 14);
$pdf->AddPage();
$pdf->SetDrawColor(196, 205, 216);
$pdf->SetLineWidth(0.2);

/* ---------- Encabezado ---------- */
$pdf->SetFillColorArray($cOscuro);
$pdf->Rect(0, 0, 210, 25, "F");
$pdf->SetFillColorArray($cAcento);
$pdf->Rect(0, 25, 210, 1.2, "F");
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont("helvetica", "B", 13);
$pdf->SetXY(10, 5);
$pdf->Cell(90, 7, "CORPORACION VASCO S.A.C.");
$pdf->SetTextColor(190, 210, 228);
$pdf->SetFont("helvetica", "", 7.5);
$pdf->SetXY(10, 13.5);
$pdf->Cell(90, 4, "RUC 20513613939");
$pdf->SetFont("helvetica", "", 7);
$pdf->SetXY(10, 17.5);
$pdf->Cell(95, 4, "Cal. Santo Toribio Nro. 259, Urb. Santa Luisa 1ra Etapa, San Martín de Porres, Lima", 0, 0, "L", false, "", 1);
$pdf->SetFont("helvetica", "B", 7.5);
$pdf->SetXY(110, 6);
$pdf->Cell(90, 4, "ESTADO DE CUENTA", 0, 1, "R");
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont("helvetica", "B", 15);
$pdf->SetXY(110, 11);
$pdf->Cell(90, 9, $titulo, 0, 1, "R", false, "", 1);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetY(30);

$saltoSi = function ($alto) use ($pdf) {
    if ($pdf->GetY() + $alto > 282) {
        $pdf->AddPage();
        return true;
    }
    return false;
};

/* ---------- Datos del cliente ---------- */
$pdf->SetFillColorArray($cOscuro);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont("helvetica", "B", 8);
$pdf->Cell(190, 5.5, "  DATOS DEL CLIENTE", 1, 1, "L", true);
$pdf->SetTextColor(0, 0, 0);
$fila = function ($etiqueta, $valor) use ($pdf, $cClaro, $saltoSi) {
    $saltoSi(5.5);
    $pdf->SetFillColorArray($cClaro);
    $pdf->SetFont("helvetica", "B", 8);
    $pdf->Cell(38, 5.5, " " . $etiqueta, "LB", 0, "L", true);
    $pdf->SetFont("helvetica", "", 8);
    $pdf->Cell(152, 5.5, " " . $valor, "RB", 1, "L", false, "", 1);
};
foreach ($clientes as $i => $c) {
    $fila(
        count($clientes) > 1 ? "Empresa " . ($i + 1) : "Cliente",
        $c["nombre"] . ($c["documento"] ? "   -   Doc. " . $c["documento"] : "") . "   -   Código " . $c["codigo"]
    );
}
$fila("Periodo", ecFecha($desde) . " al " . ecFecha($hasta) . "   -   Importes en soles (S/)");
$pdf->Ln(4);

$seccion = function ($texto) use ($pdf, $cAcento, $cOscuro, $saltoSi) {
    $saltoSi(22);
    $y = $pdf->GetY();
    $pdf->SetFillColorArray($cAcento);
    $pdf->Rect(10, $y + 0.5, 1.6, 4.5, "F");
    $pdf->SetTextColorArray($cOscuro);
    $pdf->SetFont("helvetica", "B", 9);
    $pdf->SetX(13.5);
    $pdf->Cell(0, 5.5, $texto, 0, 1);
    $pdf->SetTextColor(0, 0, 0);
};

/* ---------- Resumen por tipo de pago ---------- */
$seccion("RESUMEN DEL PERIODO POR TIPO DE PAGO");
$resumen = array(
    array("Deuda pendiente al " . ecFecha($desde), $reporte["inicial"]),
    array("(+) Nuevas ventas del periodo", $reporte["nuevos"]),
);
foreach ($reporte["por_tipo"] as $cod => $monto) {
    $resumen[] = array("(-) " . EstadoCuentaReporte::nombrePago((string) $cod, $catalogo), -$monto);
}
if (abs($reporte["ajustes"]) >= 0.01) {
    $resumen[] = array("(-) Otros ajustes", -$reporte["ajustes"]);
}
foreach ($resumen as $r) {
    $saltoSi(6);
    $pdf->SetFillColorArray($cClaro);
    $pdf->SetFont("helvetica", "", 9);
    $pdf->Cell(130, 6, $r[0] . "  ", 1, 0, "R", true);
    $pdf->Cell(60, 6, "S/ " . ecMonto($r[1]) . "  ", 1, 1, "R");
}
$saltoSi(8);
$pdf->SetFillColorArray($cOscuro);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont("helvetica", "B", 10);
$pdf->Cell(130, 8, "SALDO PENDIENTE AL " . ecFecha($hasta) . "  ", 0, 0, "R", true);
$pdf->SetFillColorArray($cAcento);
$pdf->SetFont("helvetica", "B", 12);
$pdf->Cell(60, 8, "S/ " . ecMonto($reporte["pendiente"]) . "  ", 0, 1, "R", true);
$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(4);

/* ---------- Tablas ---------- */
$cabecera = function ($cols) use ($pdf) {
    $pdf->SetFillColor(48, 69, 96);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont("helvetica", "B", 7);
    foreach ($cols as $c) {
        $pdf->Cell($c[1], 5.5, $c[0], 1, 0, "C", true);
    }
    $pdf->Ln();
    $pdf->SetTextColor(0, 0, 0);
};
$linea = function ($cols, $valores, $fondo = null) use ($pdf, $cabecera, $saltoSi) {
    if ($saltoSi(5)) {
        $cabecera($cols);
    }
    if ($fondo) {
        $pdf->SetFillColorArray($fondo);
    }
    $pdf->SetFont("helvetica", $fondo ? "B" : "", 7);
    foreach ($cols as $i => $c) {
        $pdf->Cell($c[1], 5, $valores[$i], 1, 0, $c[2], (bool) $fondo, "", 1);
    }
    $pdf->Ln();
};

/* ---------- Documentos pendientes ---------- */
$pendientes = array_filter($reporte["documentos"], function ($d) {
    return $d["saldo"] >= 0.01;
});
if ($pendientes) {
    $seccion("DOCUMENTOS QUE QUEDAN PENDIENTES");
    $varios = count($clientes) > 1;
    $cols = array();
    if ($varios) {
        $cols[] = array("Empresa", 48, "L");
    }
    $cols = array_merge($cols, array(
        array("Documento", $varios ? 34 : 52, "L"),
        array("Emisión", $varios ? 20 : 26, "C"),
        array("Vencimiento", $varios ? 20 : 26, "C"),
        array("Días vencido", $varios ? 18 : 22, "C"),
        array("Importe original", $varios ? 25 : 32, "R"),
        array("Saldo", $varios ? 25 : 32, "R"),
    ));
    $cabecera($cols);
    $suma = 0;
    foreach ($pendientes as $d) {
        $dias = strtotime($d["fecha_ven"]) ? (int) floor((strtotime($hasta) - strtotime($d["fecha_ven"])) / 86400) : 0;
        $valores = array($d["numero"], ecFecha($d["fecha"]), ecFecha($d["fecha_ven"]), $dias > 0 ? $dias : "-", ecMonto($d["monto"]), ecMonto($d["saldo"]));
        if ($varios) {
            array_unshift($valores, $nombres[$d["cliente"]]);
        }
        $linea($cols, $valores);
        $suma += $d["saldo"];
    }
    $total = array_fill(0, count($cols), "");
    $total[0] = "TOTAL";
    $total[count($cols) - 1] = ecMonto($suma);
    $linea($cols, $total, $cTotal);
    $pdf->Ln(4);
}

/* ---------- Detalle por documento ---------- */
$seccion("DETALLE POR DOCUMENTO");
if (!$reporte["documentos"]) {
    $pdf->SetFont("helvetica", "I", 8);
    $pdf->Cell(0, 6, "No hay documentos con movimiento o saldo en el periodo.", 0, 1);
}
$cols = array(array("Fecha de pago", 28, "C"), array("Tipo de pago", 70, "L"), array("Referencia", 36, "L"), array("Monto", 28, "R"), array("Saldo del documento", 28, "R"));
foreach ($reporte["documentos"] as $d) {
    // Que el documento no se parta entre dos páginas (salvo que tenga muchísimos abonos)
    $saltoSi(min(120, 11 + 5 * (count($d["abonos"]) + 2)));
    $debe = $d["saldo"] >= 0.01;
    $banda = "  " . $d["numero"]
        . (count($clientes) > 1 ? "   |   " . mb_substr($nombres[$d["cliente"]], 0, 24, "UTF-8") : "")
        . "   |   Emisión " . ecFecha($d["fecha"]) . "   |   Vence " . ecFecha($d["fecha_ven"])
        . "   |   Importe S/ " . ecMonto($d["monto"]);
    $pdf->SetFillColorArray($cOscuro);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont("helvetica", "B", 8);
    $pdf->Cell(162, 5.5, $banda, 0, 0, "L", true, "", 1);
    if ($debe) {
        $pdf->SetFillColor(176, 58, 46);
    } else {
        $pdf->SetFillColor(0, 130, 70);
    }
    $pdf->Cell(28, 5.5, $debe ? "PENDIENTE" : "CANCELADO", 0, 1, "C", true);
    $pdf->SetTextColor(0, 0, 0);
    $cabecera($cols);

    $saldo = $d["monto"];
    if (abs($d["previo"]) >= 0.01) {
        $saldo -= $d["previo"];
        $linea($cols, array("Antes del " . ecFecha($desde), "Pagos anteriores al periodo", "", ecMonto($d["previo"]), ecMonto($saldo)));
    }
    foreach ($d["abonos"] as $a) {
        $saldo -= (float) $a["monto"];
        $linea($cols, array(ecFecha($a["fecha"]), EstadoCuentaReporte::nombrePago($a["cod_pago"], $catalogo), EstadoCuentaReporte::referencia($a), ecMonto($a["monto"]), ecMonto($saldo)));
    }
    if (abs($d["ajuste"]) >= 0.01) {
        $saldo -= $d["ajuste"];
        $linea($cols, array("-", "Otros ajustes", "", ecMonto($d["ajuste"]), ecMonto($saldo)));
    }
    if (!$d["abonos"] && abs($d["previo"]) < 0.01 && abs($d["ajuste"]) < 0.01) {
        $linea($cols, array("-", "Sin pagos registrados", "", "-", ecMonto($saldo)));
    }
    $linea($cols, array("", "Total abonado", "", ecMonto($d["monto"] - $d["saldo"]), ecMonto($d["saldo"])), $cTotal);
    $pdf->Ln(3);
}

$archivo = "EstadoCuenta_" . preg_replace('/[^A-Za-z0-9]+/', "_", $codigo) . "_" . $desde . "_" . $hasta . ".pdf";
$pdf->Output($archivo, "I");
