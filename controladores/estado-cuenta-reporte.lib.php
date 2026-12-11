<?php

/**
 * Arma los datos del estado de cuenta en PDF (detalle por documento) a partir de cuenta_ctejf.
 *
 * El saldo a la fecha "hasta" se reconstruye desde el saldo actual del sistema sumando los abonos
 * posteriores, así el reporte siempre cuadra con la pantalla de Estado de cuenta.
 * Las notas internas de los abonos no se imprimen: solo se extrae de ellas el número de operación.
 */
class EstadoCuentaReporte
{
    /** Nombres para el cliente; lo que no esté aquí usa la descripción de tipo_pagosjf. */
    private static $nombresPago = array(
        "00" => "Letra BCP",
        "05" => "Depósito en cuenta corriente",
        "06" => "POS BCP",
        "10" => "Descuento adicional",
        "13" => "Devolución de proforma",
        "14" => "Depósito Culqi",
        "80" => "Efectivo",
        "81" => "Tarjeta de crédito",
        "82" => "Abono en cuenta",
        "96" => "Nota de crédito por devolución",
        "97" => "Nota de crédito pronto pago",
    );

    private static $tiposDoc = array("01" => "Fact.", "03" => "Bol.", "07" => "N.C.", "08" => "N.D.", "09" => "Prof.", "85" => "Letra");

    public static function nombrePago($codigo, array $catalogo)
    {
        $codigo = sprintf("%02s", $codigo);
        if (isset(self::$nombresPago[$codigo])) {
            return self::$nombresPago[$codigo];
        }
        if (isset($catalogo[$codigo])) {
            return mb_convert_case(trim($catalogo[$codigo]), MB_CASE_TITLE, "UTF-8");
        }
        return "Otro abono";
    }

    public static function referencia(array $m)
    {
        $origen = trim((string) $m["doc_origen"]);
        if (in_array($m["cod_pago"], array("07", "13", "96", "97")) && $origen !== trim((string) $m["num_cta"])) {
            return $origen;
        }
        $notas = (string) $m["notas"];
        if (preg_match('/OP-\d+/i', $notas, $x)) {
            return strtoupper($x[0]);
        }
        if ($m["cod_pago"] === "82" && preg_match('/\b\d{6,}\b/', $notas, $x)) {
            return $x[0];
        }
        return "";
    }

    /**
     * @param array $movimientos filas de cuenta_ctejf ordenadas por fecha
     * @return array documentos, resumen y total pendiente
     */
    public static function armar(array $movimientos, $desde, $hasta)
    {
        $docs = array();
        foreach ($movimientos as $r) {
            if ($r["tip_mov"] !== "+") {
                continue;
            }
            $k = $r["cliente"] . "|" . $r["tipo_doc"] . "|" . $r["num_cta"];
            $saldo = strtolower(trim((string) $r["estado"])) === "pendiente" ? (float) $r["saldo"] : 0;
            if (isset($docs[$k])) {
                $docs[$k]["monto"] += (float) $r["monto"];
                $docs[$k]["saldo"] += $saldo;
                continue;
            }
            $tipo = isset(self::$tiposDoc[$r["tipo_doc"]]) ? self::$tiposDoc[$r["tipo_doc"]] : "Doc.";
            $docs[$k] = array(
                "cliente" => $r["cliente"],
                "numero" => $tipo . " " . $r["num_cta"],
                "fecha" => $r["fecha"],
                "fecha_ven" => $r["fecha_ven"],
                "monto" => (float) $r["monto"],
                "saldo" => $saldo,
                "abonos" => array(),
            );
        }

        foreach ($movimientos as $r) {
            if ($r["tip_mov"] !== "-") {
                continue;
            }
            $k = $r["cliente"] . "|" . $r["tipo_doc"] . "|" . $r["num_cta"];
            if (!isset($docs[$k])) {
                continue;
            }
            $fecha = substr($r["fecha"], 0, 10);
            if ($fecha > $hasta) {
                $docs[$k]["saldo"] += (float) $r["monto"]; // aún no se había pagado a la fecha de corte
            } elseif ($fecha >= $desde) {
                $docs[$k]["abonos"][] = $r;
            }
        }

        $inicial = 0;
        $nuevos = 0;
        $ajustes = 0;
        $pendiente = 0;
        $porTipo = array();
        $salida = array();
        foreach ($docs as $d) {
            $emision = substr($d["fecha"], 0, 10);
            if ($emision > $hasta) {
                continue;
            }
            $d["saldo"] = round($d["saldo"], 2);
            $d["nuevo"] = $emision >= $desde;
            if (!$d["nuevo"] && abs($d["saldo"]) < 0.01 && !$d["abonos"]) {
                continue;
            }
            $abonado = 0;
            foreach ($d["abonos"] as $a) {
                $abonado += (float) $a["monto"];
                if (!isset($porTipo[$a["cod_pago"]])) {
                    $porTipo[$a["cod_pago"]] = 0;
                }
                $porTipo[$a["cod_pago"]] += (float) $a["monto"];
            }
            if ($d["nuevo"]) {
                // Diferencia entre el importe y lo explicado por abonos (ajustes sin movimiento)
                $d["previo"] = 0;
                $d["ajuste"] = round($d["monto"] - $abonado - $d["saldo"], 2);
                $nuevos += $d["monto"];
                $ajustes += $d["ajuste"];
            } else {
                $deuda = round($d["saldo"] + $abonado, 2);
                $d["previo"] = round($d["monto"] - $deuda, 2);
                $d["ajuste"] = 0;
                $inicial += $deuda;
            }
            $pendiente += $d["saldo"];
            $salida[] = $d;
        }
        // Primero el dinero, luego descuentos y al final devoluciones
        $orden = array_flip(array("05", "80", "82", "00", "06", "14", "81", "10", "97", "96", "13"));
        uksort($porTipo, function ($a, $b) use ($orden) {
            $a = sprintf("%02s", $a);
            $b = sprintf("%02s", $b);
            return (isset($orden[$a]) ? $orden[$a] : 99) - (isset($orden[$b]) ? $orden[$b] : 99);
        });

        return array(
            "documentos" => $salida,
            "inicial" => round($inicial, 2),
            "nuevos" => round($nuevos, 2),
            "ajustes" => round($ajustes, 2),
            "por_tipo" => $porTipo,
            "pendiente" => round($pendiente, 2),
        );
    }
}
