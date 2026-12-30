<?php
session_start();

date_default_timezone_set("America/Lima");

require_once "../../controladores/config.php";
require_once "../../modelos/conexion.php";
require_once "../../modelos/comprobantes-especiales.modelo.php";
require_once "../../controladores/comprobantes-especiales.controlador.php";

if (!ControladorComprobantesEspeciales::puedeUsar()) {
    http_response_code(403);
    exit("Sin permiso.");
}

// Impresión en bloque: ids separados por coma (botón «Imprimir seleccionados» del listado)
if (isset($_POST["ids"])) {
    $ids = array_values(array_unique(array_filter(array_map("intval", explode(",", (string) $_POST["ids"])))));
    if (!count($ids) || count($ids) > ControladorComprobantesEspeciales::MAX_IMPRESION) {
        http_response_code(400);
        exit("Selecciona entre 1 y " . ControladorComprobantesEspeciales::MAX_IMPRESION . " comprobantes.");
    }
    $lista = array();
    foreach ($ids as $id) {
        $c = ModeloComprobantesEspeciales::mdlObtener($id);
        if (!$c) {
            http_response_code(404);
            exit("Uno de los comprobantes seleccionados ya no existe. Actualiza el listado y vuelve a seleccionar.");
        }
        $c["afectacion_texto"] = ControladorComprobantesEspeciales::textoAfectacion($c["afectacion"]);
        $lista[] = $c;
    }
    usort($lista, function ($a, $b) {
        return strcmp($a["documento"], $b["documento"]);
    });
    require_once "impresion_comprobante_especial_html.php";
    header("Content-Type: text/html; charset=utf-8");
    echo ceImpresionBloqueHtml($lista);
    exit;
}

$g = ModeloComprobantesEspeciales::mdlObtener(isset($_GET["id"]) ? (int) $_GET["id"] : 0);
if (!$g) {
    http_response_code(404);
    exit("Comprobante no encontrado.");
}

$g["afectacion_texto"] = ControladorComprobantesEspeciales::textoAfectacion($g["afectacion"]);

require_once "impresion_comprobante_especial_html.php";

header("Content-Type: text/html; charset=utf-8");
echo ceImpresionHtml($g);
