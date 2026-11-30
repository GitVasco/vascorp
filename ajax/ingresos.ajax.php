<?php
require_once '../controladores/ingresos.controlador.php';
require_once '../modelos/ingresos.modelo.php';
require_once '../controladores/produccion.controlador.php';
require_once '../modelos/produccion.modelo.php';
require_once '../controladores/cierres.controlador.php';
require_once '../modelos/cierres.modelo.php';
require_once '../modelos/articulos.modelo.php';

class AjaxIngresos
{

	public $codigoIngreso;
	public function ajaxVisualizarIngreso()
	{
		$codigoIngreso = $this->codigoIngreso;
		$respuesta = ControladorIngresos::ctrMostrarIngresos("documento", $codigoIngreso);
		echo json_encode($respuesta);
	}

	public $codigoDIngreso;
	public function ajaxVisualizarDetalleIngreso()
	{
		$codigoDIngreso = $this->codigoDIngreso;
		$respuesta = ControladorIngresos::ctrVisualizarIngresoDetalle($codigoDIngreso);
		echo json_encode($respuesta);
	}

	public $documento;
	public $articulo;
	public $cantidad;
	public $idcierre;
	public function ajaxEliminarIngreso()
	{
		$documento = $this->documento;
		$articulo = $this->articulo;
		$idcierre = isset($this->idcierre) ? $this->idcierre : null;

		$respuesta = ModeloProduccion::mdlVerIngresos($documento, $articulo, $idcierre);

		if (!$respuesta || empty($respuesta["articulo"])) {
			echo json_encode("error");
			return;
		}

		// Cantidad real del movimiento en BD (evita atributos mal formateados / desfase)
		$cantidad = (float) $respuesta["cantidad"];
		$idcierreMov = (int) $respuesta["idcierre"];

		if ($idcierreMov > 0) {

			// Devolver al cierre de forma aditiva (igual que al eliminar el ingreso completo)
			ModeloArticulos::mdlRecuperarUnCierre(
				"cierres_detallejf",
				"cantidad",
				$cantidad,
				$idcierreMov
			);

			$stock = $cantidad * -1;
			ModeloIngresos::mdlactualizarStock("externo", $articulo, $stock, $cantidad, "stock01");

			$eliminar = ModeloIngresos::mdlEliminarMovimiento($documento, $articulo, $cantidad, $idcierreMov);

			echo json_encode($eliminar);
		} else {

			$stock = $cantidad * -1;
			ModeloIngresos::mdlactualizarStock("interno", $articulo, $stock, $cantidad, "stock01");

			$eliminar = ModeloIngresos::mdlEliminarMovimiento($documento, $articulo, $cantidad, 0);

			echo json_encode($eliminar);
		}
	}

	public $documentoGuia;
	public $nuevaGuia;
	public function ajaxActualizarGuiaIngreso()
	{
		$documento = trim($this->documentoGuia);
		$guia = trim($this->nuevaGuia);

		if ($documento === "") {
			echo "error";
			return;
		}

		$respuesta = ModeloIngresos::mdlActualizarGuia($documento, $guia);
		echo $respuesta;
	}
}

// OBJETOS


if (isset($_POST["codigoIngreso"])) {

	$verIngreso = new AjaxIngresos();
	$verIngreso->codigoIngreso = $_POST["codigoIngreso"];
	$verIngreso->ajaxVisualizarIngreso();
}

if (isset($_POST["codigoDIngreso"])) {

	$detalleIngreso = new AjaxIngresos();
	$detalleIngreso->codigoDIngreso = $_POST["codigoDIngreso"];
	$detalleIngreso->ajaxVisualizarDetalleIngreso();
}

if (isset($_POST["documento"]) && isset($_POST["articulo"]) && isset($_POST["cantidad"])) {

	$detalleIngreso = new AjaxIngresos();
	$detalleIngreso->documento = $_POST["documento"];
	$detalleIngreso->articulo = $_POST["articulo"];
	$detalleIngreso->cantidad = $_POST["cantidad"];
	$detalleIngreso->idcierre = isset($_POST["idcierre"]) ? $_POST["idcierre"] : null;
	$detalleIngreso->ajaxEliminarIngreso();
}

if (isset($_POST["documentoGuia"]) && isset($_POST["nuevaGuia"])) {

	$actualizarGuia = new AjaxIngresos();
	$actualizarGuia->documentoGuia = $_POST["documentoGuia"];
	$actualizarGuia->nuevaGuia = $_POST["nuevaGuia"];
	$actualizarGuia->ajaxActualizarGuiaIngreso();
}
