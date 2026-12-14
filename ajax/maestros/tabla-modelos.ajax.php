<?php

if (!isset($_SESSION)) {
    session_start();
}

require_once "../../controladores/permisos-modulos.config.php";
require_once "../../controladores/modelos.controlador.php";
require_once "../../modelos/modelos.modelo.php";

// require_once "../controladores/marcas.controlador.php";
// require_once "../modelos/marcas.modelo.php";

class TablaModelos
{

    /*=============================================
    MOSTRAR LA TABLA DE MODELOS
    =============================================*/

    public function mostrarTablaModelos()
    {
        $puedeVerFicha = function_exists("usuarioPuedeVerModulo")
            && usuarioPuedeVerModulo("gestion_comercial", "ficha_modelos");
        $puedeVerPrecios = function_exists("usuarioPuedeModulo")
            && usuarioPuedeModulo("gestion_comercial", "ficha_modelos", "precios");
        $puedeEliminar = function_exists("usuarioPuedeModulo")
            && usuarioPuedeModulo("gestion_comercial", "ficha_modelos", "eliminar");
        $item = null;
        $valor = null;

        $modelos = ControladorModelos::ctrMostrarModelos($item, $valor);
        if (count($modelos) > 0) {

            $datosJson = '{
        "data": [';

            for ($i = 0; $i < count($modelos); $i++) {

                /*=============================================
        TRAEMOS LA IMAGEN
        =============================================*/

                $imagen = "<img src='" . $modelos[$i]["imagen"] . "' width='40px'>";

                /*=============================================
        ESTADO
        =============================================*/

                if ($modelos[$i]["estado"] == "Descontinuado" || $modelos[$i]["estado"] == "DESCONTINUADO") {

                    /* $estado = "<button class='btn btn-danger btn-xs btnActivar'>".$articulos[$i]["id"]."</button>"; */
                    $estado = "<button class='btn btn-danger btn-xs btnActivar' idModelo='" . $modelos[$i]["modelo"] . "' estadoModelo='Activo'>Inactivo</button>";
                } else {

                    /* $estado = "<button class='btn btn-success btn-xs btnActivar'>".$articulos[$i]["id"]."</button>"; */
                    $estado = "<button class='btn btn-success btn-xs btnActivar' idModelo='" . $modelos[$i]["modelo"] . "' estadoModelo='Descontinuado'>Activo</button>";
                }

                /*=============================================
        TRAEMOS LAS ACCIONES
        =============================================*/

                // if( $_GET["perfil"]=="Supervisor" ||
                //     $_GET["perfil"]=="Sistemas"){

                $botonPrecios = $puedeVerPrecios
                    ? "<button class='btn btn-xs btnVerPrecio' modelo='" . $modelos[$i]["modelo"] . "'  descripcion = '" . $modelos[$i]["nombre"] . "' style='background:gray' data-toggle='modal' data-target='#modalVerPrecio'><i class='fa fa-money'></i></button>"
                    : "";
                $botonEliminar = $puedeEliminar
                    ? "<button class='btn btn-xs btn-danger btnEliminarModelo' idModelo='" . $modelos[$i]["id_modelo"] . "' modelo='" . $modelos[$i]["modelo"] . "' imagen='" . $modelos[$i]["imagen"] . "' title='Eliminar'><i class='fa fa-times'></i></button>"
                    : "";
                $urlFicha = "index.php?ruta=ficha-modelo&amp;modelo=" . rawurlencode($modelos[$i]["modelo"]);
                $botones =  "<div class='btn-group'><button class='btn btn-xs btn-primary btnVerModelo' modelo='" . $modelos[$i]["modelo"] . "' data-toggle='modal' data-target='#modalVerModelo'><i class='fa fa-eye'></i></button><a class='btn btn-xs btn-warning' href='" . $urlFicha . "' title='Editar ficha'><i class='fa fa-pencil'></i></a>" . $botonEliminar . "<button class='btn btn-xs btn-default  btnReporteOM' title='Reporte Operaciones por modelo' codigo='" . $modelos[$i]["modelo"] . "' style='border:green 1px solid'><img src='vistas/img/plantilla/excel.png' width='17px'></button><a class='btn btn-xs btn-info' href='" . $urlFicha . "#fm-variantes' title='Agregar color / talla'><i class='fa fa-plus'></i></a>" . $botonPrecios . "</div>";
                if ($puedeVerFicha && strtoupper(trim($modelos[$i]["estado"])) === "ACTIVO") {
                    $enlaceFicha = "<a class='btn btn-xs btn-success' href='index.php?ruta=ficha-gerencial-modelos&amp;modelo="
                        . rawurlencode($modelos[$i]["modelo"])
                        . "' title='Ver ficha gerencial'><i class='fa fa-line-chart'></i></a>";
                    $botones = str_replace("</div>", $enlaceFicha . "</div>", $botones);
                }

                // }else{

                //         $botones =  "<button class='btn btn-primary btnVerModelo' modelo='".$modelos[$i]["modelo"]."' data-toggle='modal' data-target='#modalVerModelo'><i class='fa fa-eye'></i></button><div class='btn-group'><button class='btn btn-warning btnEditarModelo' modelo='".$modelos[$i]["modelo"]."' data-toggle='modal' data-target='#modalEditarModelo'><i class='fa fa-pencil'></i></button><button class='btn btn-default  btnReporteOM' title='Reporte Operaciones por modelo' codigo='".$modelos[$i]["modelo"]."' style='border:green 1px solid'><img src='vistas/img/plantilla/excel.png' width='20px'></button></div>"; 

                // }

                /*=============================================
        TRAEMOS LOS MODELOS QUE TIENEN OPERACION
        =============================================*/
                if ($modelos[$i]["operaciones"] == 1) {

                    $operaciones =  "<button class='btn btn-primary btn-xs'>Si tiene</button>";
                } else {

                    $operaciones =  "<button class='btn btn-danger btn-xs'>Pendiente</button>";
                }

                $codUnidad = ControladorModelos::ctrCodUnidadModelo($modelos[$i]);
                $esc = function ($s) {
                    return str_replace(
                        array("\\", '"', "\r", "\n", "\t"),
                        array("\\\\", '\\"', " ", " ", " "),
                        (string) $s
                    );
                };

                $datosJson .= '[
            "' . ($i + 1) . '",
            "' . $imagen . '",
            "' . $esc($modelos[$i]["marca"]) . '",
            "' . $esc($modelos[$i]["modelo"]) . '",
            "' . $esc($modelos[$i]["nombre"]) . '",
            "' . $estado . '",
            "' . $esc($modelos[$i]["tipo"]) . '",
            "' . $esc($codUnidad) . '",
            "' . $esc($modelos[$i]["linea"]) . '",
            "' . $operaciones . '",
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
ACTIVAR TABLA DE MODELOS
=============================================*/
$activarModelos = new TablaModelos();
$activarModelos->mostrarTablaModelos();
