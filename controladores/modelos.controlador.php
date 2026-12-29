<?php

class ControladorModelos
{

	/** Código / nombre comerciales siempre en mayúsculas. */
	static public function ctrMayus($texto)
	{
		$t = trim((string) $texto);
		if ($t === "") {
			return "";
		}
		if (function_exists("mb_strtoupper")) {
			return mb_strtoupper($t, "UTF-8");
		}
		return strtoupper($t);
	}

	/** Tras guardar cabecera: volver a ficha-modelo si el form lo pide. */
	static public function ctrUrlTrasGuardarModelo($codigoModelo)
	{
		if (!empty($_POST["volverFichaModelo"])) {
			$m = trim((string) $codigoModelo);
			return "index.php?ruta=ficha-modelo&modelo=" . rawurlencode($m);
		}
		return "modelosjf";
	}

	/* 
	* MOSTRAR MODELOS
	*/
	static public function ctrMostrarModelos($item, $valor)
	{

		$tabla = "modelojf";

		$respuesta = ModeloModelos::mdlMostrarModelos($tabla, $item, $valor);

		return $respuesta;
	}

	/* 
	* MOSTRAR MODELOS Activos
	*/
	static public function ctrMostrarModelosActivos()
	{


		$respuesta = ModeloModelos::mdlMostrarModelosActivos();

		return $respuesta;
	}

	/* 
	* MOSTRAR COLORES DE MODELOS
	*/
	static public function ctrMostrarColorModelo($valor)
	{


		$respuesta = ModeloModelos::mdlMostrarColorModelo($valor);

		return $respuesta;
	}

	/*
	* COLORES Y TALLAS YA CREADOS EN UN MODELO
	*/
	static public function ctrMostrarVariantesModelo($valor)
	{

		return ModeloModelos::mdlMostrarVariantesModelo($valor);
	}

	/*
	* Código SUNAT de unidad; si falta, C62 (piezas).
	*/
	static public function ctrCodUnidadModelo($valorModeloOFila)
	{
		if (is_array($valorModeloOFila)) {
			$cod = isset($valorModeloOFila["cod_unidad"]) ? $valorModeloOFila["cod_unidad"] : "";
		} else {
			$modelo = self::ctrMostrarModelos("modelo", $valorModeloOFila);
			$cod = (!empty($modelo) && isset($modelo["cod_unidad"])) ? $modelo["cod_unidad"] : "";
		}

		$cod = trim((string) $cod);
		return $cod !== "" ? $cod : "C62";
	}

	/** True si ya hay un modelo con ese código. */
	static public function ctrExisteModelo($codigo)
	{
		$codigo = trim((string) $codigo);
		if ($codigo === "") {
			return false;
		}
		$fila = self::ctrMostrarModelos("modelo", $codigo);
		return !empty($fila) && is_array($fila);
	}

	/**
	 * PRG: guarda mensaje y redirige (evita “reenviar formulario” al refrescar).
	 * $scrollId opcional (ancla en la ficha).
	 */
	static public function ctrFlashRedirect($tipo, $titulo, $url, $scrollId = "")
	{
		$_SESSION["fm_flash"] = array(
			"tipo" => $tipo,
			"titulo" => $titulo,
			"scroll" => $scrollId,
		);
		// Quitar fragmento: Location no lo conserva de forma fiable
		$url = preg_replace('/#.*$/', '', (string) $url);
		if (!headers_sent()) {
			header("Location: " . $url);
			exit;
		}
		$urlJs = addslashes($url);
		echo '<script>window.location.replace("' . $urlJs . '");</script>';
		exit;
	}

	private static function ctrSwalModelo($tipo, $titulo, $url)
	{
		$scroll = "";
		if (strpos($url, "#") !== false) {
			$parts = explode("#", $url, 2);
			$url = $parts[0];
			$scroll = isset($parts[1]) ? $parts[1] : "";
		}
		// En ficha siempre PRG (sin dejar la página en POST)
		if (strpos($url, "ficha-modelo") !== false) {
			self::ctrFlashRedirect($tipo, $titulo, $url, $scroll);
			return;
		}
		$urlJs = addslashes($url);
		$tituloJs = addslashes($titulo);
		echo '<script>
			swal({
				type: "' . $tipo . '",
				title: "' . $tituloJs . '",
				showConfirmButton: true,
				confirmButtonText: "Cerrar"
			}).then(function(result){
				if (result.value) {
					window.location = "' . $urlJs . '";
				}
			});
		</script>';
	}

	/* 
	* CREAR MODELO
	*/
	static public function ctrCrearModelo()
	{
		if (isset($_POST["nuevaDescripcion"])) {
			// Alta lote ELASTICOS: lo atiende ctrCrearFamiliaElasticos
			if (!empty($_POST["crearFamiliaElasticos"])) {
				return;
			}

			$codigoNuevo = self::ctrMayus(isset($_POST["nuevoModelo"]) ? $_POST["nuevoModelo"] : "");
			$nombreNuevo = self::ctrMayus(isset($_POST["nuevaDescripcion"]) ? $_POST["nuevaDescripcion"] : "");
			$vuelveFicha = !empty($_POST["volverFichaModelo"]);
			$urlNuevo = $vuelveFicha ? "index.php?ruta=ficha-modelo" : "modelosjf";

			if (
				preg_match('/^[-\\(\\)\\=\\%\\&\\$\\;\\_\\*\\/\\#\\?\\¿\\!\\¡\\:\\,\\.\\0-9a-zA-ZñÑáéíóúüÁÉÍÓÚÜ ]{1,}$/', $nombreNuevo) &&
				preg_match('/^[-\\(\\)\\=\\%\\&\\$\\;\\_\\*\\/\\#\\?\\¿\\!\\¡\\:\\,\\.\\0-9a-zA-ZñÑáéíóúüÁÉÍÓÚÜ ]{1,}$/', $codigoNuevo)
			) {

				if (self::ctrExisteModelo($codigoNuevo)) {
					self::ctrSwalModelo(
						"warning",
						"El código de modelo «" . $codigoNuevo . "» ya existe. Usa otro código o ábrelo desde el listado.",
						$urlNuevo
					);
					return;
				}

				if (empty($_POST["nuevaMarca"]) || empty($_POST["nuevoTipo"])) {
					self::ctrSwalModelo("warning", "Completa marca y tipo antes de guardar.", $urlNuevo);
					return;
				}

				/*=============================================
				VALIDAR IMAGEN
				=============================================*/

				$ruta = "vistas/img/modelos/default/anonymous.png";

				if (isset($_FILES["nuevaImagen"]["tmp_name"]) && !empty($_FILES["nuevaImagen"]["tmp_name"])) {

					list($ancho, $alto) = getimagesize($_FILES["nuevaImagen"]["tmp_name"]);

					$nuevoAncho = 500;
					$nuevoAlto = 500;

					$directorio = "vistas/img/modelos/" . $codigoNuevo;

					if (!file_exists($directorio)) {
						mkdir($directorio, 0755);
					}

					if ($_FILES["nuevaImagen"]["type"] == "image/jpeg") {
						$aleatorio = mt_rand(100, 999);
						$ruta = "vistas/img/modelos/" . $codigoNuevo . "/" . $aleatorio . ".jpg";
						$origen = imagecreatefromjpeg($_FILES["nuevaImagen"]["tmp_name"]);
						$destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
						imagecopyresized($destino, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);
						imagejpeg($destino, $ruta);
					}

					if ($_FILES["nuevaImagen"]["type"] == "image/png") {
						$aleatorio = mt_rand(100, 999);
						$ruta = "vistas/img/modelos/" . $codigoNuevo . "/" . $aleatorio . ".png";
						$origen = imagecreatefrompng($_FILES["nuevaImagen"]["tmp_name"]);
						$destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
						imagecopyresized($destino, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);
						imagepng($destino, $ruta);
					}
				}

				$codUnidad = isset($_POST["nuevaUnidadMedida"]) ? trim($_POST["nuevaUnidadMedida"]) : "";
				if ($codUnidad === "") {
					$codUnidad = "C62";
				}

				$datos = array(
					"id_marca" => $_POST["nuevaMarca"],
					"modelo" => $codigoNuevo,
					"descripcion" => $nombreNuevo,
					"tipo" => self::ctrMayus($_POST["nuevoTipo"]),
					"cod_unidad" => $codUnidad,
					"imagen" => $ruta,
					"estado" => "ACTIVO"
				);

				$respuesta = ModeloModelos::mdlIngresarModelo("modelojf", $datos);
				$redir = self::ctrUrlTrasGuardarModelo($codigoNuevo);

				if ($respuesta == "ok") {
					$datosPrecio = array(
						"modelo" => $codigoNuevo,
						"precio1" => 0,
						"precio2" => 0,
						"precio3" => 0,
						"precio4" => 0,
						"precio5" => 0,
						"precio6" => 0,
						"precio7" => 0,
						"precio8" => 0,
						"precio9" => 0,
						"precio10" => 0
					);
					ModeloModelos::mdlIngresarPrecio("preciojf", $datosPrecio);
					self::ctrSwalModelo("success", "El modelo ha sido guardado correctamente", $redir);
				} else {
					self::ctrSwalModelo("error", "No se pudo guardar el modelo. Revisa los datos e inténtalo de nuevo.", $urlNuevo);
				}
			} else {
				self::ctrSwalModelo(
					"error",
					"El código o el nombre tienen caracteres no permitidos.",
					$urlNuevo
				);
			}
		}
	}


	/* 
	* EDITAR MODELO
	*/
	static public function ctrEditarModelo()
	{

		if (isset($_POST["editarDescripcion"])) {

			if (preg_match('/^[-\\(\\)\\=\\%\\&\\$\\;\\_\\*\\/\\#\\?\\¿\\!\\¡\\:\\,\\.\\0-9a-zA-ZñÑáéíóúüÁÉÍÓÚÜ ]{1,}$/', $_POST["editarDescripcion"])) {

				/*=============================================
				VALIDAR IMAGEN
				=============================================*/

				$ruta = $_POST["imagenActual"];

				if (
					isset($_FILES["editarImagen"]["tmp_name"]) &&
					!empty($_FILES["editarImagen"]["tmp_name"])
				) {

					list($ancho, $alto) = getimagesize($_FILES["editarImagen"]["tmp_name"]);

					$nuevoAncho = 500;
					$nuevoAlto = 500;

					/*=============================================
					CREAMOS EL DIRECTORIO DONDE VAMOS A GUARDAR LA FOTO DEL USUARIO
					=============================================*/

					$directorio = "vistas/img/modelos/" . $_POST["editarModelo"];

					/*=============================================
					PRIMERO PREGUNTAMOS SI EXISTE OTRA IMAGEN EN LA BD
					=============================================*/

					if (!empty($_POST["imagenActual"]) && $_POST["imagenActual"] != "vistas/img/modelos/default/anonymous.png") {

						unlink($_POST["imagenActual"]);
					} else {

						mkdir($directorio, 0755);
					}

					/*=============================================
					DE ACUERDO AL TIPO DE IMAGEN APLICAMOS LAS FUNCIONES POR DEFECTO DE PHP
					=============================================*/

					if ($_FILES["editarImagen"]["type"] == "image/jpeg") {

						/*=============================================
						GUARDAMOS LA IMAGEN EN EL DIRECTORIO
						=============================================*/

						$aleatorio = mt_rand(100, 999);

						$ruta = "vistas/img/modelos/" . $_POST["editarModelo"] . "/" . $aleatorio . ".jpg";

						$origen = imagecreatefromjpeg($_FILES["editarImagen"]["tmp_name"]);

						$destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);

						imagecopyresized($destino, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

						imagejpeg($destino, $ruta);
					}

					if ($_FILES["editarImagen"]["type"] == "image/png") {

						/*=============================================
						GUARDAMOS LA IMAGEN EN EL DIRECTORIO
						=============================================*/

						$aleatorio = mt_rand(100, 999);

						$ruta = "vistas/img/modelos/" . $_POST["editarModelo"] . "/" . $aleatorio . ".png";

						$origen = imagecreatefrompng($_FILES["editarImagen"]["tmp_name"]);

						$destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);

						imagecopyresized($destino, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

						imagepng($destino, $ruta);
					}
				}
				$tabla = "modelojf";
				$codUnidad = isset($_POST["editarUnidadMedida"]) ? trim($_POST["editarUnidadMedida"]) : "";
				if ($codUnidad === "") {
					$codUnidad = "C62";
				}
				$datos = array(
					"descripcion" => self::ctrMayus($_POST["editarDescripcion"]),
					"modelo" => self::ctrMayus($_POST["editarModelo"]),
					"id_marca" => $_POST["editarMarca"],
					"tipo" => self::ctrMayus($_POST["editarTipo"]),
					"cod_unidad" => $codUnidad,
					"imagen" => $ruta
				);

				$respuesta = ModeloModelos::mdlEditarModelo($tabla, $datos);
				$redir = self::ctrUrlTrasGuardarModelo($_POST["editarModelo"]);
				if ($respuesta == "ok") {

					echo '<script>

						swal({
							type: "success",
							title: "El modelo ha sido editado correctamente",
							showConfirmButton: true,
							confirmButtonText: "Cerrar"
							}).then(function(result){
										if (result.value) {

										window.location = "' . $redir . '";

										}
									})

						</script>';
				}
			} else {

				$redir = self::ctrUrlTrasGuardarModelo(isset($_POST["editarModelo"]) ? $_POST["editarModelo"] : "");
				echo '<script>

					swal({
						type: "error",
						title: "¡El modelo no puede ir con los campos vacíos o llevar caracteres especiales!",
						showConfirmButton: true,
						confirmButtonText: "Cerrar"
						}).then(function(result){
							if (result.value) {

							window.location = "' . $redir . '";

							}
						})

				</script>';
			}
		}
	}

	/* 
	* BORRAR MODELO
	*/
	static public function ctrEliminarModelo()
	{

		if (isset($_GET["idModelo"])) {
			if (!function_exists("usuarioPuedeModulo")
				|| !usuarioPuedeModulo("gestion_comercial", "ficha_modelos", "eliminar")) {
				echo '<script>swal({type:"error",title:"Sin permiso para eliminar modelos",showConfirmButton:true,confirmButtonText:"Cerrar"}).then(function(r){if(r.value){window.location="modelosjf";}});</script>';
				return;
			}
			date_default_timezone_set('America/Lima');
			$fecha = new DateTime();
			$datos = $_GET["idModelo"];
			$tabla = "modelojf";
			$modelo = ControladorModelos::ctrMostrarModelos("id_modelo", $datos);
			$usuario = $_SESSION["nombre"];
			$para      = 'notificacionesvascorp@gmail.com';
			$asunto    = 'Se elimino un modelo';
			$descripcion   = 'El usuario ' . $usuario . ' elimino el modelo ' . $modelo["modelo"] . ' - ' . $modelo["nombre"];
			$de = 'From: notificacionesvascorp@gmail.com';
			if ($_SESSION["correo"] == 1) {
				mail($para, $asunto, $descripcion, $de);
			}
			if ($_SESSION["datos"] == 1) {
				$datos2 = array(
					"usuario" => $usuario,
					"concepto" => $descripcion,
					"fecha" => $fecha->format("Y-m-d H:i:s")
				);
				$auditoria = ModeloUsuarios::mdlIngresarAuditoria("auditoriajf", $datos2);
			}
			$respuesta = ModeloModelos::mdlEliminarModelo($tabla, $datos);
			if ($respuesta == "ok") {

				echo '<script>

				swal({
					  type: "success",
					  title: "El modelo ha sido borrado correctamente",
					  showConfirmButton: true,
					  confirmButtonText: "Cerrar"
					  }).then(function(result){
								if (result.value) {

								window.location = "modelosjf";

								}
							})

				</script>';
			}
		}
	}


	/* 
	* MOSTRAR MODELOS x ARTICULO
	*/
	static public function ctrMostrarModeloArticulo($item, $valor)
	{

		$tabla = "modelojf";

		$respuesta = ModeloModelos::mdlMostrarModeloArticulo($tabla, $item, $valor);

		return $respuesta;
	}

	/* 
	* MOSTRAR TALLAS
	*/
	static public function ctrMostrarTallas($item, $valor)
	{

		$tabla = "tallajf";

		$respuesta = ModeloModelos::mdlMostrarTallas($tabla, $item, $valor);

		return $respuesta;
	}

	/*=============================================
	CREAR PRECIO
	=============================================*/

	static public function ctrCrearPrecio()
	{

		if (isset($_POST["modelo"])) {

			$tabla = "preciojf";
			$datos = array(
				"modelo" => $_POST["modelo"],
				"precio1" => $_POST["precio1"],
				"precio2" => $_POST["precio2"],
				"precio3" => $_POST["precio3"],
				"precio4" => $_POST["precio4"],
				"precio5" => $_POST["precio5"],
				"precio6" => $_POST["precio6"],
				"precio7" => $_POST["precio7"],
				"precio8" => $_POST["precio8"],
				"precio9" => $_POST["precio9"],
				"precio10" => $_POST["precio10"]
			);

			$respuesta = ModeloModelos::mdlIngresarPrecio($tabla, $datos);


			if ($respuesta == "ok") {

				echo '<script>

					swal({
						  type: "success",
						  title: "El precio del modelo ha sido guardado correctamente",
						  showConfirmButton: true,
						  confirmButtonText: "Cerrar"
						  }).then(function(result){
									if (result.value) {

									window.location = "modelosjf";

									}
								})

					</script>';
			}
		}
	}

	/*=============================================
	EDITAR PRECIO
	=============================================*/

	static public function ctrEditarPrecio()
	{

		if (isset($_POST["modelo"])) {
			if (!function_exists("usuarioPuedeModulo")
				|| !usuarioPuedeModulo("gestion_comercial", "ficha_modelos", "precios")) {
				return;
			}

			$tabla = "preciojf";
			$datos = array(
				"modelo" => $_POST["modelo"],
				"precio1" => $_POST["precio1"],
				"precio2" => $_POST["precio2"],
				"precio3" => $_POST["precio3"],
				"precio4" => $_POST["precio4"],
				"precio5" => $_POST["precio5"],
				"precio6" => $_POST["precio6"],
				"precio7" => $_POST["precio7"],
				"precio8" => $_POST["precio8"],
				"precio9" => $_POST["precio9"],
				"precio10" => $_POST["precio10"],
				"precio11" => $_POST["precio11"]
			);

			$respuesta = ModeloModelos::mdlEditarPrecio($tabla, $datos);


			if ($respuesta == "ok") {

				echo '<script>

					swal({
						  type: "success",
						  title: "El precio del modelo ha sido guardado correctamente",
						  showConfirmButton: true,
						  confirmButtonText: "Cerrar"
						  }).then(function(result){
									if (result.value) {

									window.location = "modelosjf";

									}
								})

					</script>';
			}
		}
	}

	/* 
	* MOSTRAR PRECIOS
	*/
	static public function ctrMostrarPrecios($item, $valor)
	{

		$tabla = "preciojf";

		$respuesta = ModeloModelos::mdlMostrarPrecios($tabla, $item, $valor);

		return $respuesta;
	}

	/** Marca ELASTICOS (por nombre o id_marca). */
	static public function ctrEsMarcaElasticos($marcaOId)
	{
		$s = strtoupper(trim((string) $marcaOId));
		if ($s === "") {
			return false;
		}
		if (strpos($s, "ELASTIC") !== false) {
			return true;
		}
		if (ctype_digit($s)) {
			$marcas = ControladorMarcas::ctrMostrarMarcas(null);
			if (is_array($marcas)) {
				foreach ($marcas as $m) {
					if ((string) $m["id"] === $s) {
						$nom = strtoupper(trim(isset($m["marca"]) ? $m["marca"] : ""));
						return strpos($nom, "ELASTIC") !== false;
					}
				}
			}
		}
		return false;
	}

	/**
	 * Código base de un elástico (ELA0503 con color 03 → ELA05).
	 * La linea solo vale si es prefijo del código: los antiguos tienen "PENDIENTE".
	 */
	static public function ctrBaseElastico($modelo, $linea, $codColores)
	{
		$modelo = self::ctrMayus($modelo);
		$linea = self::ctrMayus($linea);
		if ($linea !== "" && $linea !== $modelo && strpos($modelo, $linea) === 0) {
			return $linea;
		}
		$codigos = array_values(array_filter(array_map("trim", explode(",", (string) $codColores)), "strlen"));
		foreach ($codigos as $cod) {
			$largo = strlen($cod);
			if (strlen($modelo) > $largo && substr($modelo, -$largo) === $cod) {
				return substr($modelo, 0, -$largo);
			}
		}
		// Artículo con otro color que el del código (ej. ELA1335 con color 36)
		if (count($codigos) <= 1 && preg_match('/^(.+)[0-9]{2}$/', $modelo, $m)) {
			return $m[1];
		}
		return $modelo;
	}

	/**
	 * Familia de un elástico: modelos de su marca con el mismo código base.
	 * @return array{base:string,nombre_base:string,modelos:array,colores:array}
	 */
	static public function ctrFamiliaElastico($modelo)
	{
		$codigo = self::ctrMayus($modelo["modelo"]);
		$porBase = array();
		$base = $codigo;
		foreach (ModeloModelos::mdlModelosConColorPorMarca($modelo["id_marca"]) as $f) {
			$b = self::ctrBaseElastico($f["modelo"], $f["linea"], $f["cod_colores"]);
			$porBase["b" . $b][] = $f;
			if (self::ctrMayus($f["modelo"]) === $codigo) {
				$base = $b;
			}
		}
		$modelos = isset($porBase["b" . $base]) ? $porBase["b" . $base] : array();

		$colores = array();
		$votos = array();
		foreach ($modelos as $f) {
			$nombre = trim((string) $f["nombre"]);
			$color = trim((string) $f["color"]);
			// Nombre sin su color: gana el más repetido en la familia
			if ($color !== "" && preg_match('/^(.+?)[\s\-]+' . preg_quote($color, "/") . '$/i', $nombre, $m)) {
				$votos[$m[1]] = isset($votos[$m[1]]) ? $votos[$m[1]] + 1 : 1;
			}
			$codColor = (string) substr($f["modelo"], strlen($base));
			if ($codColor !== "") {
				$colores[] = array(
					"cod_color" => $codColor,
					"color" => $color !== "" ? $color : $codColor,
					"modelo" => $f["modelo"],
					"nombre" => $nombre,
				);
			}
		}
		$nombreBase = trim((string) $modelo["nombre"]);
		if (count($votos)) {
			arsort($votos);
			reset($votos);
			$nombreBase = (string) key($votos);
		}

		// Color mostrado = lo que sigue al nombre base (puede diferir del catálogo)
		foreach ($colores as $i => $c) {
			if ($nombreBase !== "" && stripos($c["nombre"], $nombreBase) === 0) {
				$resto = trim(substr($c["nombre"], strlen($nombreBase)), " -");
				if ($resto !== "") {
					$colores[$i]["color"] = $resto;
				}
			}
		}

		return array(
			"base" => $base,
			"nombre_base" => $nombreBase,
			"modelos" => $modelos,
			"colores" => $colores,
		);
	}

	/**
	 * Colores del POST (JSON listaColoresElasticos o array).
	 * @return array<int,array{codigo:string,descripcion:string}>
	 */
	static public function ctrParseColoresElasticos($raw)
	{
		if (is_string($raw)) {
			$decoded = json_decode($raw, true);
			$raw = is_array($decoded) ? $decoded : array();
		}
		if (!is_array($raw)) {
			return array();
		}
		$out = array();
		$seen = array();
		foreach ($raw as $c) {
			if (!is_array($c)) {
				continue;
			}
			$cod = isset($c["codigo"]) ? trim((string) $c["codigo"]) : (isset($c["cod_color"]) ? trim((string) $c["cod_color"]) : "");
			$nom = isset($c["descripcion"]) ? trim((string) $c["descripcion"]) : (isset($c["color"]) ? trim((string) $c["color"]) : "");
			if ($cod === "" || isset($seen[$cod])) {
				continue;
			}
			$seen[$cod] = true;
			$out[] = array("codigo" => $cod, "descripcion" => $nom !== "" ? $nom : $cod);
		}
		return $out;
	}

	/**
	 * Crea un modelo ELASTICOS + precio + 1 artículo (color).
	 * @return array{ok:bool,modelo:string,msg:string}
	 */
	static public function ctrCrearUnElasticoColor($params)
	{
		$base = self::ctrMayus(isset($params["base"]) ? $params["base"] : "");
		$nombreBase = self::ctrMayus(isset($params["nombre_base"]) ? $params["nombre_base"] : "");
		$idMarca = isset($params["id_marca"]) ? $params["id_marca"] : "";
		$marcaNom = isset($params["marca"]) ? trim((string) $params["marca"]) : "ELASTICOS";
		$tipo = self::ctrMayus(isset($params["tipo"]) ? $params["tipo"] : "ELASTICO");
		if ($tipo === "") {
			$tipo = "ELASTICO";
		}
		$imagen = isset($params["imagen"]) ? $params["imagen"] : "vistas/img/modelos/default/anonymous.png";
		$codColor = self::ctrMayus(isset($params["cod_color"]) ? $params["cod_color"] : "");
		$nomColor = self::ctrMayus(isset($params["color"]) ? $params["color"] : "");
		$talla = isset($params["talla"]) && is_array($params["talla"])
			? $params["talla"]
			: ModeloModelos::mdlTallaUnicaDefault();

		if ($base === "" || $nombreBase === "" || $codColor === "" || $idMarca === "") {
			return array("ok" => false, "modelo" => "", "msg" => "Faltan datos del elástico/color.");
		}

		$codigoModelo = $base . $codColor;
		if (self::ctrExisteModelo($codigoModelo)) {
			return array("ok" => false, "modelo" => $codigoModelo, "msg" => "Ya existe el modelo " . $codigoModelo, "omitido" => true);
		}

		$nombre = trim($nombreBase . " " . $nomColor);
		$datos = array(
			"id_marca" => $idMarca,
			"modelo" => $codigoModelo,
			"descripcion" => $nombre,
			"tipo" => $tipo,
			"cod_unidad" => "MTR",
			"imagen" => $imagen,
			"estado" => "ACTIVO",
			"linea" => $base,
		);
		$r = ModeloModelos::mdlIngresarModelo("modelojf", $datos);
		if ($r !== "ok") {
			return array("ok" => false, "modelo" => $codigoModelo, "msg" => "No se pudo crear " . $codigoModelo);
		}

		ModeloModelos::mdlIngresarPrecio("preciojf", array(
			"modelo" => $codigoModelo,
			"precio1" => 0, "precio2" => 0, "precio3" => 0, "precio4" => 0, "precio5" => 0,
			"precio6" => 0, "precio7" => 0, "precio8" => 0, "precio9" => 0, "precio10" => 0,
		));

		$articulo = $codigoModelo . $codColor . $talla["cod_talla"];
		$datosArt = array(
			"id_marca" => $idMarca,
			"marca" => $marcaNom,
			"modelo" => $codigoModelo,
			"descripcion" => $nombre,
			"cod_color" => $codColor,
			"color" => $nomColor,
			"cod_talla" => $talla["cod_talla"],
			"talla" => $talla["talla"],
			"articulo" => $articulo,
		);
		$ra = ModeloArticulos::mdlIngresarArticulo("articulojf", $datosArt);
		if ($ra !== "ok") {
			return array("ok" => true, "modelo" => $codigoModelo, "msg" => "Modelo creado; falló el artículo " . $articulo, "aviso" => true);
		}
		ModeloModelos::mdlModeloPrecios("modelojf", array(
			"modelo" => $codigoModelo,
			"descuentos" => 0,
			"precios" => 0,
			"efectos_desc" => 0,
			"efectos_igv" => 0,
			"articulos" => 1,
		));

		return array("ok" => true, "modelo" => $codigoModelo, "msg" => "ok");
	}

	/** POST: crear familia de elásticos (un modelo por color). */
	static public function ctrCrearFamiliaElasticos()
	{
		if (empty($_POST["crearFamiliaElasticos"])) {
			return;
		}
		$urlNuevo = "index.php?ruta=ficha-modelo";
		$base = self::ctrMayus(isset($_POST["codigoBaseElastico"]) ? $_POST["codigoBaseElastico"] : "");
		$nombreBase = self::ctrMayus(isset($_POST["nombreBaseElastico"]) ? $_POST["nombreBaseElastico"] : "");
		$idMarca = isset($_POST["nuevaMarca"]) ? $_POST["nuevaMarca"] : "";
		$marcaNom = isset($_POST["nombreMarcaElastico"]) ? trim((string) $_POST["nombreMarcaElastico"]) : "ELASTICOS";
		$tipo = self::ctrMayus(isset($_POST["nuevoTipo"]) ? $_POST["nuevoTipo"] : "ELASTICO");
		$colores = self::ctrParseColoresElasticos(isset($_POST["listaColoresElasticos"]) ? $_POST["listaColoresElasticos"] : "[]");

		if ($base === "" || $nombreBase === "" || $idMarca === "" || !count($colores)) {
			self::ctrSwalModelo("warning", "Completa código base, nombre y al menos un color.", $urlNuevo);
			return;
		}
		if (!self::ctrEsMarcaElasticos($marcaNom) && !self::ctrEsMarcaElasticos($idMarca)) {
			self::ctrSwalModelo("warning", "Esta función es solo para marca ELASTICOS.", $urlNuevo);
			return;
		}
		if (!preg_match('/^[-\\(\\)\\=\\%\\&\\$\\;\\_\\*\\/\\#\\?\\¿\\!\\¡\\:\\,\\.\\0-9a-zA-ZñÑáéíóúüÁÉÍÓÚÜ ]{1,}$/', $nombreBase)
			|| !preg_match('/^[-\\(\\)\\=\\%\\&\\$\\;\\_\\*\\/\\#\\?\\¿\\!\\¡\\:\\,\\.\\0-9a-zA-ZñÑáéíóúüÁÉÍÓÚÜ ]{1,}$/', $base)) {
			self::ctrSwalModelo("error", "Código o nombre base con caracteres no permitidos.", $urlNuevo);
			return;
		}

		$ruta = "vistas/img/modelos/default/anonymous.png";
		if (isset($_FILES["nuevaImagen"]["tmp_name"]) && !empty($_FILES["nuevaImagen"]["tmp_name"])) {
			list($ancho, $alto) = getimagesize($_FILES["nuevaImagen"]["tmp_name"]);
			$directorio = "vistas/img/modelos/" . $base;
			if (!file_exists($directorio)) {
				mkdir($directorio, 0755);
			}
			$aleatorio = mt_rand(100, 999);
			if ($_FILES["nuevaImagen"]["type"] == "image/jpeg") {
				$ruta = $directorio . "/" . $aleatorio . ".jpg";
				$origen = imagecreatefromjpeg($_FILES["nuevaImagen"]["tmp_name"]);
				$destino = imagecreatetruecolor(500, 500);
				imagecopyresized($destino, $origen, 0, 0, 0, 0, 500, 500, $ancho, $alto);
				imagejpeg($destino, $ruta);
			} elseif ($_FILES["nuevaImagen"]["type"] == "image/png") {
				$ruta = $directorio . "/" . $aleatorio . ".png";
				$origen = imagecreatefrompng($_FILES["nuevaImagen"]["tmp_name"]);
				$destino = imagecreatetruecolor(500, 500);
				imagecopyresized($destino, $origen, 0, 0, 0, 0, 500, 500, $ancho, $alto);
				imagepng($destino, $ruta);
			}
		}

		$talla = ModeloModelos::mdlTallaUnicaDefault();
		$creados = array();
		$omitidos = array();
		$errores = array();
		foreach ($colores as $c) {
			$r = self::ctrCrearUnElasticoColor(array(
				"base" => $base,
				"nombre_base" => $nombreBase,
				"id_marca" => $idMarca,
				"marca" => $marcaNom,
				"tipo" => $tipo,
				"imagen" => $ruta,
				"cod_color" => $c["codigo"],
				"color" => $c["descripcion"],
				"talla" => $talla,
			));
			if (!empty($r["ok"])) {
				$creados[] = $r["modelo"];
			} elseif (!empty($r["omitido"])) {
				$omitidos[] = $r["modelo"];
			} else {
				$errores[] = isset($r["msg"]) ? $r["msg"] : $r["modelo"];
			}
		}

		$n = count($creados);
		if ($n > 0) {
			$msg = "Se crearon " . $n . " modelo(s) de elástico.";
			if (count($omitidos)) {
				$msg .= " Omitidos (ya existían): " . implode(", ", $omitidos) . ".";
			}
			$primero = $creados[0];
			self::ctrSwalModelo("success", $msg, "index.php?ruta=ficha-modelo&modelo=" . rawurlencode($primero));
			return;
		}
		if (count($omitidos) && !count($errores)) {
			self::ctrSwalModelo("info", "No había nada nuevo: todos los códigos ya existían (" . implode(", ", $omitidos) . ").", $urlNuevo);
			return;
		}
		self::ctrSwalModelo("error", "No se pudo crear ningún modelo. " . implode(" ", $errores), $urlNuevo);
	}

	/** POST: agregar colores a familia elástica existente. */
	static public function ctrAgregarColoresElastico()
	{
		if (empty($_POST["agregarColoresElastico"])) {
			return;
		}
		$base = self::ctrMayus(isset($_POST["codigoBaseElastico"]) ? $_POST["codigoBaseElastico"] : "");
		$nombreBase = self::ctrMayus(isset($_POST["nombreBaseElastico"]) ? $_POST["nombreBaseElastico"] : "");
		$idMarca = isset($_POST["idMarcaElastico"]) ? $_POST["idMarcaElastico"] : "";
		$marcaNom = isset($_POST["nombreMarcaElastico"]) ? trim((string) $_POST["nombreMarcaElastico"]) : "ELASTICOS";
		$tipo = self::ctrMayus(isset($_POST["tipoElastico"]) ? $_POST["tipoElastico"] : "ELASTICO");
		$modeloActual = self::ctrMayus(isset($_POST["modeloActualElastico"]) ? $_POST["modeloActualElastico"] : "");
		$colores = self::ctrParseColoresElasticos(isset($_POST["listaColoresElasticos"]) ? $_POST["listaColoresElasticos"] : "[]");
		$redir = $modeloActual !== ""
			? "index.php?ruta=ficha-modelo&modelo=" . rawurlencode($modeloActual) . "#fm-familia-elastico"
			: "index.php?ruta=ficha-modelo";

		if ($base === "" || $nombreBase === "" || $idMarca === "" || !count($colores)) {
			self::ctrSwalModelo("warning", "Indica base, nombre y al menos un color nuevo.", $redir);
			return;
		}

		$imagen = "vistas/img/modelos/default/anonymous.png";
		if ($modeloActual !== "") {
			$act = self::ctrMostrarModelos("modelo", $modeloActual);
			if (!empty($act["imagen"])) {
				$imagen = $act["imagen"];
			}
			if ($tipo === "" && !empty($act["tipo"])) {
				$tipo = $act["tipo"];
			}
		}

		$talla = ModeloModelos::mdlTallaUnicaDefault();
		$creados = array();
		$omitidos = array();
		foreach ($colores as $c) {
			$r = self::ctrCrearUnElasticoColor(array(
				"base" => $base,
				"nombre_base" => $nombreBase,
				"id_marca" => $idMarca,
				"marca" => $marcaNom,
				"tipo" => $tipo !== "" ? $tipo : "ELASTICO",
				"imagen" => $imagen,
				"cod_color" => $c["codigo"],
				"color" => $c["descripcion"],
				"talla" => $talla,
			));
			if (!empty($r["ok"])) {
				$creados[] = $r["modelo"];
			} else {
				$omitidos[] = $r["modelo"];
			}
		}

		if (count($creados)) {
			$msg = "Se agregaron " . count($creados) . " color(es): " . implode(", ", $creados) . ".";
			if (count($omitidos)) {
				$msg .= " Omitidos: " . implode(", ", $omitidos) . ".";
			}
			self::ctrSwalModelo("success", $msg, $redir);
			return;
		}
		self::ctrSwalModelo("info", "No se creó ninguno (¿ya existían?): " . implode(", ", $omitidos), $redir);
	}
}
