<?php

if (!isset($_SESSION)) {
    session_start();
}

require_once "../../controladores/permisos-modulos.config.php";
require_once "../../controladores/orden-compra.controlador.php";
require_once "../../modelos/orden-compra.modelo.php";

class TablaMpOcDetalle
{

    /*=============================================
    MOSTRAR LA TABLA DE MATERIA PRIMA
    =============================================*/

    public function mostrarTablaMpOcDetalle()
    {
        $item = "Nro";
        $valor = $_GET["idOrdenCompra"];

        $materiaprima = ControladorOrdenCompra::ctrMostrarDetallesOrdenCompra($item, $valor);
        $puedeCambiarEstado = usuarioPuedeModulo("materia_prima", "orden_compra", "estado_items");

        if (count($materiaprima) > 0) {

            $datosJson = '{
            "data": [';

            for ($i = 0; $i < count($materiaprima); $i++) {

                $descripcion = str_replace('"', '', $materiaprima[$i]["despro"]);


                /*=============================================
            TRAEMOS LAS ACCIONES
            =============================================*/
                $atributosItem = "nro='" . $materiaprima[$i]["Nro"] . "' item='" . $materiaprima[$i]["item"] . "' codpro='" . $materiaprima[$i]["id"] . "'";

                if ($materiaprima[$i]["estado"] == "CERRADA") {
                    $estado = "<span class ='label label-danger'>" . $materiaprima[$i]["estado"] . "</span>";
                    $botones = "<button class='btn btn-xs btn-success btnEstadoItemOC' accion='abrir' " . $atributosItem . " title='Abrir ítem'><i class='fa fa-unlock'></i> Abrir</button>";
                } elseif ($materiaprima[$i]["estado"] == "PARCIAL") {
                    $estado = "<span class ='label label-warning'>" . $materiaprima[$i]["estado"] . "</span>";
                    $botones = "<button class='btn btn-xs btn-danger btnEstadoItemOC' accion='cerrar' " . $atributosItem . " title='Cerrar ítem'><i class='fa fa-lock'></i> Cerrar</button>";
                } else {
                    $estado = "<span class ='label label-success'>" . $materiaprima[$i]["estado"] . "</span>";
                    $botones = "<button class='btn btn-xs btn-danger btnEstadoItemOC' accion='cerrar' " . $atributosItem . " title='Cerrar ítem'><i class='fa fa-lock'></i> Cerrar</button>";
                }

                if (!$puedeCambiarEstado) {
                    $botones = "";
                }

                $cantidad = "<div style='text-align:right !important'>" . number_format($materiaprima[$i]["cantidad"], 4) . "</div>";
                $recibido = "<div style='text-align:right !important'>" . number_format($materiaprima[$i]["recibido"], 4) . "</div>";
                $pendiente = "<div style='text-align:right !important'>" . number_format($materiaprima[$i]["pendiente"], 4) . "</div>";

                $datosJson .= '[
                "' . ($i + 1) . '",
                "' . $materiaprima[$i]["id"] . '",
                "' . $descripcion . '",
                "' . $materiaprima[$i]["color"] . '",
                "' . $materiaprima[$i]["unidad"] . '",
                "' . $cantidad . '",
                "' . $recibido . '",
                "' . $pendiente . '",
                "' . $estado . '",
                "' . $botones . '"
                ],';
            }

            $datosJson = substr($datosJson, 0, -1);

            $datosJson .= '] 
    
                }';

            echo $datosJson;
        } else {

            echo '{
                    "data":[]
                }';
            return;
        }
    }
}


/*=============================================
ACTIVAR TABLA DE MATERIA PRIMA
=============================================*/
$activarMateriaPrima = new TablaMpOcDetalle();
$activarMateriaPrima->mostrarTablaMpOcDetalle();
