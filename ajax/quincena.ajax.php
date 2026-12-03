<?php

require_once '../controladores/produccion.controlador.php';
require_once '../modelos/produccion.modelo.php';

class AjaxQuincenas{

    /* 
	* Editar quincena
	*/
	public function ajaxEditarQuincena(){

		$valor = $this->id;

		$respuesta = ControladorProduccion::ctrMostrarQuincenas($valor);

		echo json_encode($respuesta);

	}

	
	/* 
	* Actualizar precio tiempo de quincena
	*/

	public $inicioPrecioTiempo;
	public $finPrecioTiempo;
	public function ajaxActualizarPrecioTiempo(){

		$valor1 = $this->inicioPrecioTiempo;
		$valor2 = $this->finPrecioTiempo;

		$respuesta = ModeloProduccion::mdlActualizarPrecioTiempo($valor1,$valor2);

		echo $respuesta;

	}

	public function ajaxGuardarPagoTodo()
	{
		$id = isset($this->idPagoTodo) ? (int) $this->idPagoTodo : 0;
		$pagoTodo = isset($this->pagoTodo) ? (int) $this->pagoTodo : 0;
		$ok = ControladorProduccion::ctrActualizarPagoTodoQuincena($id, $pagoTodo);
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode(array(
			"ok" => ($ok === "ok"),
			"pago_todo" => $pagoTodo ? 1 : 0,
			"id" => $id,
		));
	}

	public function ajaxDiferenciaPagosModos()
	{
		$inicio = isset($this->inicioDiff) ? $this->inicioDiff : "";
		$fin = isset($this->finDiff) ? $this->finDiff : "";
		$sector = isset($this->sectorDiff) ? $this->sectorDiff : null;
		if ($sector === "null" || $sector === "") {
			$sector = null;
		}
		$data = ControladorProduccion::ctrDiferenciaPagosModos($inicio, $fin, $sector);
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode(array("ok" => true, "data" => $data));
	}

}

/* 
* Guardar modo pago_todo de la quincena
*/
if (isset($_POST["idPagoTodo"])) {
	$guardarModo = new AjaxQuincenas();
	$guardarModo->idPagoTodo = $_POST["idPagoTodo"];
	$guardarModo->pagoTodo = isset($_POST["pagoTodo"]) ? $_POST["pagoTodo"] : 0;
	$guardarModo->ajaxGuardarPagoTodo();
	return;
}

/* 
* Diferencia entre modo histórico y pagar todo
*/
if (isset($_POST["inicioDiff"]) && isset($_POST["finDiff"])) {
	$diff = new AjaxQuincenas();
	$diff->inicioDiff = $_POST["inicioDiff"];
	$diff->finDiff = $_POST["finDiff"];
	$diff->sectorDiff = isset($_POST["sectorDiff"]) ? $_POST["sectorDiff"] : null;
	$diff->ajaxDiferenciaPagosModos();
	return;
}

/* 
* Editar qincena
*/
if(isset($_POST["id"])){

	$editarQuincena = new AjaxQuincenas();
	$editarQuincena -> id = $_POST["id"];
	$editarQuincena -> ajaxEditarQuincena();
  
}

/* 
* Actualizar precio tiempo de quincena
*/
if(isset($_POST["inicioPrecioTiempo"])){

	$actualizarPrecioT = new AjaxQuincenas();
	$actualizarPrecioT -> inicioPrecioTiempo = $_POST["inicioPrecioTiempo"];
	$actualizarPrecioT -> finPrecioTiempo = $_POST["finPrecioTiempo"];
	$actualizarPrecioT -> ajaxActualizarPrecioTiempo();
  
}