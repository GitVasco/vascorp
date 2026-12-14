<?php

/**
 * Facturas de exportación (docs/efact/EXPORTACION-diseno.md).
 * Fase 1: configuración (constantes con valor por defecto), ficha de cliente y partidas por línea.
 * No modifica ni reemplaza el flujo actual de facturación (serie FX en ControladorFacturacion).
 */
class ControladorExportacion
{
    const RUC_EMISOR = "20513613939";

    /** Acceso: quien tiene el módulo de facturación. */
    public static function puedeUsar()
    {
        if (!isset($_SESSION["iniciarSesion"]) || $_SESSION["iniciarSesion"] !== "ok") {
            return false;
        }
        return isset($_SESSION["facturacion"]) && (string) $_SESSION["facturacion"] === "1";
    }

    /**
     * Configuración vigente. Se puede fijar en config.php con
     * EXPORTACION_SERIE, EXPORTACION_LISTA y EXPORTACION_ALMACEN.
     * Sin EXPORTACION_SERIE se usa la única serie FX de talonariosjf; si hay varias, queda vacía.
     */
    public static function config()
    {
        $series = ModeloExportacion::mdlSeriesFX();
        if (defined("EXPORTACION_SERIE")) {
            $serie = EXPORTACION_SERIE;
        } else {
            $serie = count($series) === 1 ? $series[0]["serie"] : "";
        }

        $avisos = array();
        if (!count($series)) {
            $avisos[] = "No hay series FX en talonariosjf.";
        } elseif ($serie === "") {
            $avisos[] = "Hay varias series FX: definir EXPORTACION_SERIE en config.php.";
        } else {
            $existe = false;
            foreach ($series as $s) {
                if ($s["serie"] === $serie) {
                    $existe = true;
                }
            }
            if (!$existe) {
                $avisos[] = "La serie " . $serie . " no existe en talonariosjf.";
            }
        }

        return array(
            "serie" => $serie,
            "series_fx" => $series,
            "lista" => defined("EXPORTACION_LISTA") ? EXPORTACION_LISTA : "precio1",
            "almacen" => defined("EXPORTACION_ALMACEN") ? EXPORTACION_ALMACEN : "01",
            "moneda" => "USD",
            "avisos" => $avisos,
        );
    }

    private static function t($v, $max = 0)
    {
        $v = trim(preg_replace('/[\r\n\t,]+/', ' ', (string) $v));
        $v = preg_replace('/\s{2,}/', ' ', $v);
        if ($max > 0 && function_exists("mb_substr")) {
            $v = mb_substr($v, 0, $max, "UTF-8");
        }
        return $v;
    }

    private static function usuario()
    {
        return isset($_SESSION["nombre"]) ? $_SESSION["nombre"] : "";
    }

    /** Países para el selector de Clientes (ISO 3166-1 alfa-2 => nombre). Vacío = Perú. */
    public static function paises()
    {
        return array(
            "AR" => "ARGENTINA", "BO" => "BOLIVIA", "BR" => "BRASIL", "CA" => "CANADÁ", "CL" => "CHILE",
            "CN" => "CHINA", "CO" => "COLOMBIA", "CR" => "COSTA RICA", "CU" => "CUBA", "DE" => "ALEMANIA",
            "DO" => "REPÚBLICA DOMINICANA", "EC" => "ECUADOR", "ES" => "ESPAÑA", "FR" => "FRANCIA",
            "GB" => "REINO UNIDO", "GT" => "GUATEMALA", "HN" => "HONDURAS", "IT" => "ITALIA", "JP" => "JAPÓN",
            "MX" => "MÉXICO", "NI" => "NICARAGUA", "NL" => "PAÍSES BAJOS", "PA" => "PANAMÁ", "PT" => "PORTUGAL",
            "PY" => "PARAGUAY", "SV" => "EL SALVADOR", "US" => "ESTADOS UNIDOS", "UY" => "URUGUAY",
            "VE" => "VENEZUELA",
        );
    }

    public static function nombrePais($iso)
    {
        $p = self::paises();
        return isset($p[$iso]) ? $p[$iso] : (string) $iso;
    }

    /**
     * Guarda el país del cliente desde la pantalla Clientes, después de que su alta o edición salió bien.
     * Solo actúa si el formulario envió el campo y la columna existe; vacío o PE = Perú (NULL).
     */
    public static function ctrGuardarPaisCliente($codigo, $campoPost)
    {
        if (!isset($_POST[$campoPost]) || !ModeloExportacion::mdlTienePais()) {
            return false;
        }
        $iso = strtoupper(trim((string) $_POST[$campoPost]));
        if ($iso === "" || $iso === "PE") {
            $iso = null;
        } elseif (!array_key_exists($iso, self::paises())) {
            return false;
        }
        return ModeloExportacion::mdlGuardarPaisCliente(trim((string) $codigo), $iso);
    }

    /* =====================================================
       PEDIDOS: exportación = cliente con país distinto de Perú
    ===================================================== */

    public static function esExterior($iso)
    {
        $iso = strtoupper(trim((string) $iso));
        return $iso !== "" && $iso !== "PE";
    }

    /** Datos para el modal Facturar (filtrar series y avisos). */
    public static function ctrInfoPedido($codigoPedido)
    {
        $p = ModeloExportacion::mdlPedidoExportacion($codigoPedido);
        if (!$p) {
            return array("ok" => false, "exterior" => false);
        }
        $exterior = self::esExterior($p["pais_iso"]);
        return array(
            "ok" => true,
            "exterior" => $exterior,
            "pais_iso" => $exterior ? strtoupper($p["pais_iso"]) : "",
            "pais" => $exterior ? self::nombrePais(strtoupper($p["pais_iso"])) : "",
            "lista" => $p["lista"],
            "lista_ok" => !$exterior || $p["lista"] === "precio1",
        );
    }

    /** Datos para la pantalla crear pedido. */
    public static function ctrInfoCliente($codigo)
    {
        $c = ModeloExportacion::mdlClienteExportacion($codigo);
        if (!$c || !self::esExterior($c["pais_iso"])) {
            return array("ok" => true, "exterior" => false);
        }
        $iso = strtoupper($c["pais_iso"]);
        return array(
            "ok" => true,
            "exterior" => true,
            "pais_iso" => $iso,
            "pais" => self::nombrePais($iso),
            "lista" => $c["lista_precios"],
            "lista_ok" => $c["lista_precios"] === "precio1",
        );
    }

    /**
     * Control del servidor en ControladorFacturacion::ctrFacturarN antes de asignar correlativo.
     * Devuelve "" si se puede seguir; si no, el mensaje para el usuario.
     * Solo factura/boleta (01, 03); guía, nota de crédito y proforma no se tocan.
     */
    public static function ctrValidarFacturarPedido($codigoPedido, $tipoDocumento, $serie)
    {
        if (!in_array((string) $tipoDocumento, array("01", "03"), true)) {
            return "";
        }
        $p = ModeloExportacion::mdlPedidoExportacion($codigoPedido);
        if (!$p) {
            return "";
        }
        $esFx = strtoupper(substr(trim((string) $serie), 0, 2)) === "FX";
        $exterior = self::esExterior($p["pais_iso"]);

        // Desde 13-nov-2026 la exportación se emite solo en Comprobantes especiales → Nuevo comprobante → Exportación
        if ($exterior) {
            return "El cliente es del exterior (" . self::nombrePais(strtoupper($p["pais_iso"])) . "): la factura de exportación se emite en Comprobantes especiales → Nuevo comprobante → tipo Exportación.";
        }
        if ($esFx) {
            return "La serie FX es solo para exportación (Comprobantes especiales → Nuevo comprobante → Exportación). Si el cliente es del exterior, márquelo en Clientes (casilla «Cliente del exterior» y país).";
        }
        return "";
    }

    /* =====================================================
       FASE 3B: EMITIR DESDE PEDIDO
    ===================================================== */

    const ESTADOS_EMITIR = "APROBADO,APT,CONFIRMADO";

    public static function tablasEmitir()
    {
        $faltan = ModeloExportacion::mdlTablasListas();
        if (!ModeloExportacion::mdlTablaFacturas()) {
            $faltan[] = "exp_facturajf";
        }
        return $faltan;
    }

    /** Revisión del pedido antes de emitir: errores bloquean, avisos solo informan. */
    public static function ctrRevisarPedido($codigo)
    {
        $codigo = trim((string) $codigo);
        if ($codigo === "" || !ctype_digit($codigo)) {
            return array("ok" => false, "msg" => "Pedido no válido.");
        }
        $p = ModeloExportacion::mdlPedidoEmitir($codigo);
        if (!$p) {
            return array("ok" => false, "msg" => "Pedido no encontrado.");
        }
        $cfg = self::config();
        $errores = array();
        $avisos = array();

        if (!in_array(strtoupper($p["estado"]), explode(",", self::ESTADOS_EMITIR), true)) {
            $errores[] = "El pedido está " . $p["estado"] . "; solo se emiten pedidos aprobados, APT o confirmados.";
        }
        if (!self::esExterior($p["pais_iso"])) {
            $errores[] = "El cliente no es del exterior (sin país asignado en Clientes).";
        }
        if ($p["lista"] !== "precio1") {
            $errores[] = "El pedido usa la lista " . $p["lista"] . "; debe ser la lista 1 (USD).";
        }
        if ($cfg["serie"] === "") {
            $errores[] = "No hay serie FX configurada. " . implode(" ", $cfg["avisos"]);
        }
        $sinPrecio = ModeloPedidos::mdlArticulosPrecioCeroPedido($codigo);
        if (!empty($sinPrecio)) {
            $errores[] = count($sinPrecio) === 1 ? "Hay 1 modelo sin precio." : ("Hay " . count($sinPrecio) . " modelos sin precio.");
        }
        if (class_exists("ModeloDecisionesCredito")) {
            $control = ModeloDecisionesCredito::mdlControlBloqueantePendiente((int) $codigo);
            if ($control) {
                $errores[] = "Control de créditos pendiente: " . $control["mensaje"];
            }
        }
        $previa = ModeloExportacion::mdlFacturaPorPedido($codigo);
        if ($previa) {
            $errores[] = "Este pedido ya se emitió como " . $previa["documento"] . ".";
        }

        $detalle = ModeloExportacion::mdlDetallePedido($codigo);
        $sinStock = 0;
        foreach ($detalle as $d) {
            $sinStock += (int) $d["sin_stock"];
        }
        if ($sinStock > 0) {
            $avisos[] = $sinStock . " talla(s)/color(es) con stock del almacén 01 menor a lo pedido (se descuenta igual, como en la facturación normal).";
        }
        if (trim((string) $p["direccion"]) === "") {
            $avisos[] = "El cliente no tiene dirección.";
        }

        $p["pais"] = self::nombrePais(strtoupper($p["pais_iso"]));
        return array(
            "ok" => true,
            "pedido" => $p,
            "detalle" => $detalle,
            "serie" => $cfg["serie"],
            "errores" => $errores,
            "avisos" => $avisos,
            "puede_emitir" => count($errores) === 0,
        );
    }

    /**
     * Tipo de cambio (venta) de una fecha:
     * 1) totalesjf del día; 2) si no, API (JsonPeApi) y se guarda en totalesjf; 3) si la API falla, el último de totalesjf.
     * Devuelve array(ok, venta, compra, fuente, texto).
     */
    public static function ctrTipoCambioDia($fecha = null)
    {
        date_default_timezone_set("America/Lima");
        $fecha = $fecha && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : date("Y-m-d");

        $tot = ModeloExportacion::mdlTipoCambioTotales($fecha);
        if ($tot && (float) $tot["cambio_venta"] > 0) {
            return array("ok" => true, "fecha" => $fecha, "venta" => (float) $tot["cambio_venta"], "compra" => (float) $tot["cambio_compra"],
                "fuente" => "totales", "texto" => "Totales del día");
        }

        if (class_exists("JsonPeApi")) {
            $api = JsonPeApi::consultarTipoCambio($fecha);
            $venta = isset($api["venta"]) ? $api["venta"] : null;
            if ((!isset($api["_ok"]) || $api["_ok"] === true) && is_numeric($venta) && (float) $venta > 0) {
                $compra = isset($api["compra"]) && is_numeric($api["compra"]) ? (float) $api["compra"] : 0;
                $guardado = false;
                if ($tot && class_exists("ModeloUtilidades")) {
                    $u = ModeloUtilidades::mdlActualizarTipCambioTotales($fecha, $compra, (float) $venta);
                    $guardado = !empty($u["ok"]);
                }
                return array("ok" => true, "fecha" => $fecha, "venta" => (float) $venta, "compra" => $compra,
                    "fuente" => "api", "texto" => $guardado ? "API SUNAT (actualizado en totales)" : "API SUNAT");
            }
        }

        if (class_exists("ModeloUtilidades")) {
            $prev = ModeloUtilidades::mdlUltimoTipCambioTotalesAntes($fecha);
            if ($prev && (float) $prev["cambio_venta"] > 0) {
                return array("ok" => true, "fecha" => $fecha, "venta" => (float) $prev["cambio_venta"], "compra" => (float) $prev["cambio_compra"],
                    "fuente" => "anterior", "texto" => "Último registrado (" . $prev["fecha"] . "); la API no respondió");
            }
        }

        return array("ok" => false, "fecha" => $fecha, "msg" => "No se encontró el tipo de cambio (totales ni API).");
    }

    /** Tipo de cambio opcional: vacío = NULL; si viene, número positivo con hasta 4 decimales. */
    public static function normalizarTipoCambio($v)
    {
        $v = trim(str_replace(",", ".", (string) $v));
        if ($v === "") {
            return array(true, null);
        }
        if (!preg_match('/^\d{1,3}(\.\d{1,4})?$/', $v) || (float) $v <= 0) {
            return array(false, null);
        }
        return array(true, $v);
    }

    /**
     * Emite la factura FX del pedido con las funciones existentes (mismo orden y datos que
     * ControladorFacturacion::ctrFacturarN para factura), sin pasar por su formulario.
     * Almacén 01, exportacion = 1, moneda 2 (USD). No envía a eFact.
     */
    public static function ctrEmitir($codigo, $tipoCambio)
    {
        list($tcOk, $tc) = self::normalizarTipoCambio($tipoCambio);
        if (!$tcOk) {
            return array("ok" => false, "msg" => "Tipo de cambio no válido (ej. 3.7520).");
        }
        $codigo = trim((string) $codigo);
        if ($codigo === "" || !ctype_digit($codigo)) {
            return array("ok" => false, "msg" => "Pedido no válido.");
        }

        $pdo = Conexion::conectar();
        if (!ModeloExportacion::mdlBloquearPedido($pdo, $codigo)) {
            return array("ok" => false, "msg" => "El pedido se está emitiendo en otra ventana. Espere y actualice.");
        }

        try {
            $rev = self::ctrRevisarPedido($codigo);
            if (empty($rev["ok"])) {
                return $rev;
            }
            if (!$rev["puede_emitir"]) {
                return array("ok" => false, "msg" => implode(" ", $rev["errores"]));
            }
            $p = $rev["pedido"];
            $serie = $rev["serie"];

            if ($tc === null) {
                $tcDia = self::ctrTipoCambioDia(date("Y-m-d"));
                if (!empty($tcDia["ok"])) {
                    $tc = number_format($tcDia["venta"], 4, ".", "");
                }
            }

            $usuario = isset($_SESSION["id"]) ? $_SESSION["id"] : "";
            $usureg = self::usuario();
            $pcreg = isset($_SERVER["REMOTE_ADDR"]) ? gethostbyaddr($_SERVER["REMOTE_ADDR"]) : "";
            $dscto = $p["dscto"] === null || $p["dscto"] === "" ? 0 : $p["dscto"];

            $documento = ModeloFacturacion::mdlAsignarSiguienteDocumento("01", $serie);
            if (!$documento) {
                return array("ok" => false, "msg" => "No se pudo asignar el correlativo de la serie " . $serie . ". No se registró nada.");
            }

            $stock = ModeloArticulos::mdlActualizarStockPedido($codigo, "stock01");
            if ($stock !== "ok") {
                return array("ok" => false, "msg" => "No se pudo descontar el stock. El número " . $documento . " quedó reservado sin usar: avisar a TI.");
            }

            ControladorFacturacion::ctrRegistrarCuentaCorriente($codigo, "01", $documento, $usuario, $usureg, $pcreg);
            ControladorFacturacion::ctrRegistrarMovimientos($codigo, "S03", $documento, $p["cliente"], $p["vendedor"], $dscto, "FACTURA", "01");
            ControladorFacturacion::ctrRegistrarVentas($codigo, "S03", $documento, "", $codigo, $usuario, "FACTURA", $usureg, $pcreg, null, null, null, null, 1, 2, "");
            ModeloFacturacion::mdlActualizarPedidoF($codigo);
            ModeloFacturacion::mdlActualizarPedidoB($codigo);
            if ($tc !== null) {
                ModeloExportacion::mdlGuardarTipoCambioVenta($documento, $tc);
            }

            ModeloExportacion::mdlRegistrarFactura(array(
                "documento" => $documento,
                "pedido" => $codigo,
                "cliente" => $p["cliente"],
                "pais_iso" => strtoupper($p["pais_iso"]),
                "tipo_cambio" => $tc,
                "total" => $p["total"],
                "usuario" => $usureg,
            ));
            $f = ModeloExportacion::mdlFacturaPorPedido($codigo);

            return array("ok" => true, "documento" => $documento, "id" => $f ? (int) $f["id"] : 0, "tipo_cambio" => $tc);
        } finally {
            ModeloExportacion::mdlLiberarPedido($pdo, $codigo);
        }
    }

    public static function ctrGuardarTipoCambio($id, $valor)
    {
        list($ok, $tc) = self::normalizarTipoCambio($valor);
        if (!$ok) {
            return array("ok" => false, "msg" => "Tipo de cambio no válido (ej. 3.7520).");
        }
        $f = ModeloExportacion::mdlFactura($id);
        if (!$f) {
            return array("ok" => false, "msg" => "Factura no encontrada.");
        }
        ModeloExportacion::mdlGuardarTipoCambio($id, $tc);
        ModeloExportacion::mdlGuardarTipoCambioVenta($f["documento"], $tc);
        return array("ok" => true, "tipo_cambio" => $tc);
    }

    /** Completa el tipo de cambio de una factura con el del día de emisión (totales → API → último). */
    public static function ctrTipoCambioAuto($id)
    {
        $f = ModeloExportacion::mdlFactura($id);
        if (!$f) {
            return array("ok" => false, "msg" => "Factura no encontrada.");
        }
        $dia = self::ctrTipoCambioDia(substr((string) $f["creado_en"], 0, 10));
        if (empty($dia["ok"])) {
            return $dia;
        }
        $tc = number_format($dia["venta"], 4, ".", "");
        ModeloExportacion::mdlGuardarTipoCambio($id, $tc);
        ModeloExportacion::mdlGuardarTipoCambioVenta($f["documento"], $tc);
        return array("ok" => true, "tipo_cambio" => $tc, "texto" => $dia["texto"]);
    }

    private static function rutaFisica($ruta)
    {
        if (preg_match('#^([A-Za-z]:|/|\\\\)#', $ruta)) {
            return $ruta;
        }
        return __DIR__ . "/" . $ruta;
    }

    /**
     * Deja el CSV nuevo en la carpeta que vigila eFact (mismo mecanismo que Comprobantes especiales)
     * y marca la venta como ENVIADO igual que el envío normal (mdlEnviarTXT).
     */
    public static function ctrEnviar($id)
    {
        $f = ModeloExportacion::mdlFactura($id);
        if (!$f) {
            return array("ok" => false, "msg" => "Factura no encontrada.");
        }
        if ($f["estado"] !== "GENERADO") {
            return array("ok" => false, "msg" => "La factura ya está " . $f["estado"] . ".");
        }
        $csv = self::ctrArmarCsv($f["documento"], "nuevo");
        if (empty($csv["ok"])) {
            return $csv;
        }
        // Con Cat. 25 activo no se envía FX si algún ítem quedaría sin código válido.
        if (self::feEnviarCat25Activa() && !empty($csv["avisos"])) {
            foreach ($csv["avisos"] as $av) {
                if (stripos($av, "sin código de producto SUNAT") !== false) {
                    return array(
                        "ok" => false,
                        "msg" => "No se envió: falta código Cat. 25 en uno o más modelos. Revise Facturación → Códigos producto SUNAT. " . $av,
                        "avisos" => $csv["avisos"],
                    );
                }
            }
        }
        if (!defined("ORIGEN") || !defined("DESTINO_INVOICE")) {
            return array("ok" => false, "msg" => "Falta configurar las carpetas de eFact (config.php).");
        }
        $origenDir = self::rutaFisica(ORIGEN);
        $destinoDir = self::rutaFisica(DESTINO_INVOICE);
        if (!is_dir($origenDir)) {
            @mkdir($origenDir, 0775, true);
        }
        $base = preg_replace('/\.csv$/', '', $csv["nombre"]);
        $tmp = $origenDir . $base . ".txt";
        if (file_put_contents($tmp, $csv["contenido"]) === false) {
            return array("ok" => false, "msg" => "No se pudo escribir el archivo temporal.");
        }
        if (!ModeloExportacion::mdlMarcarEnviada($id, $csv["nombre"], self::usuario())) {
            @unlink($tmp);
            return array("ok" => false, "msg" => "La factura ya fue enviada desde otra ventana.");
        }
        if (!@rename($tmp, $destinoDir . $csv["nombre"])) {
            @unlink($tmp);
            ModeloExportacion::mdlVolverGenerada($id);
            return array("ok" => false, "msg" => "No se pudo dejar el archivo en la carpeta de eFact.");
        }
        ModeloFacturacion::mdlEnviarTXT("S03", $f["documento"]);
        return array("ok" => true, "documento" => $f["documento"], "archivo" => $csv["nombre"], "avisos" => $csv["avisos"]);
    }

    /**
     * Elimina una factura de exportación que no debió emitirse (aún no enviada a eFact).
     * Hace lo mismo que anular + eliminar en el listado normal de facturas y además limpia
     * lo propio de este módulo: borra el registro de exp_facturajf, regresa el pedido a
     * APROBADO y regresa el correlativo si este documento era el último de la serie.
     * Si la venta ya se anuló/eliminó desde Facturas, esos pasos quedan sin efecto y
     * solo se completa lo que falta. Todo en una transacción.
     */
    public static function ctrEliminar($id)
    {
        $f = ModeloExportacion::mdlFactura((int) $id);
        if (!$f) {
            return array("ok" => false, "msg" => "Factura no encontrada.");
        }
        if ($f["estado"] === "ENVIADO") {
            return array("ok" => false, "msg" => "La factura " . $f["documento"] . " ya se envió a eFact; no se puede eliminar desde aquí. Debe darse de baja por el portal de eFact / SUNAT.");
        }

        $documento = $f["documento"];
        $pdo = Conexion::conectar();
        try {
            $pdo->beginTransaction();

            // Igual que ctrAnularDocumento + ctrEliminarDocumento (sin efecto si ya se hizo allá)
            if (ModeloFacturacion::mdlRegresarStock($f["tipo"], $documento) !== "ok"
                || ModeloFacturacion::mdlEliminarDetalle($f["tipo"], $documento) !== "ok"
                || ModeloFacturacion::mdlEliminarCta("01", $documento) !== "ok"
                || ModeloFacturacion::mdlEliminarDocumento($f["tipo"], $documento) !== "ok") {
                throw new Exception("No se pudo eliminar la venta " . $documento . ". No se borró nada.");
            }

            $correlativo = ModeloExportacion::mdlRegresarCorrelativoSiEsUltimo($documento);
            $pedido = ModeloExportacion::mdlRegresarPedidoAprobado($f["pedido"]) > 0;

            if (!ModeloExportacion::mdlEliminarFactura((int) $id)) {
                throw new Exception("No se pudo borrar el registro de Comprobantes especiales. No se borró nada.");
            }

            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return array("ok" => false, "msg" => $e->getMessage());
        }

        return array(
            "ok" => true,
            "documento" => $documento,
            "pedido" => $f["pedido"],
            "pedido_regresado" => $pedido,
            "correlativo_regresado" => $correlativo,
        );
    }

    /** Editar precio de lista: mismo permiso que Maestros → Modelos (ficha_modelos → precios). */
    public static function puedeEditarPrecios()
    {
        return function_exists("usuarioPuedeModulo")
            && usuarioPuedeModulo("gestion_comercial", "ficha_modelos", "precios");
    }

    public static function ctrGuardarPrecio1($in)
    {
        if (!self::puedeEditarPrecios()) {
            return array("ok" => false, "msg" => "Sin permiso para editar precios de lista.");
        }
        $modelo = self::t(isset($in["modelo"]) ? $in["modelo"] : "", 20);
        $txt = str_replace(",", ".", trim(isset($in["precio"]) ? (string) $in["precio"] : ""));
        if ($modelo === "" || !ModeloExportacion::mdlModeloActivo($modelo)) {
            return array("ok" => false, "msg" => "Modelo no válido o no activo.");
        }
        if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $txt)) {
            return array("ok" => false, "msg" => "Precio no válido (máximo 2 decimales).");
        }
        $precio = number_format((float) $txt, 2, ".", "");
        if (!ModeloExportacion::mdlTieneFilaPrecio($modelo)) {
            return array("ok" => false, "msg" => "El modelo no tiene registro de precios; créelo en Maestros → Modelos.");
        }
        $anterior = ModeloExportacion::mdlPrecio1Actual($modelo);
        try {
            $ok = ModeloExportacion::mdlGuardarPrecio1($modelo, $precio);
        } catch (Exception $e) {
            $ok = false;
        }
        if (!$ok) {
            return array("ok" => false, "msg" => "No se pudo guardar el precio.");
        }
        $guardado = ModeloExportacion::mdlPrecio1Actual($modelo);
        if ($guardado === null || abs($guardado - (float) $precio) > 0.004) {
            if ($anterior !== null) {
                ModeloExportacion::mdlGuardarPrecio1($modelo, number_format($anterior, 4, ".", ""));
            }
            return array("ok" => false, "msg" => "La base no aceptó el precio " . $precio . " (quedó " . ($guardado === null ? "vacío" : $guardado) . "); se restauró el anterior. Revisar el tipo de la columna preciojf.precio1.");
        }
        return array("ok" => true, "precio" => $precio);
    }

    /* =====================================================
       FASE 2 — CSV DE EXPORTACIÓN (solo vista previa, no envía)
       "actual" reproduce en memoria lo que genera hoy ControladorFacturacion::ctrGenerarFEFacBolB
       (esa función mueve el archivo a la carpeta de eFact, por eso no se llama).
       "nuevo" es el mismo archivo con los cambios de docs/efact/EXPORTACION-diseno.md §4 Fase 2.
    ===================================================== */

    private static function v($d, $k)
    {
        return isset($d[$k]) && $d[$k] !== null ? (string) $d[$k] : "";
    }

    private static function comas($ini, $fin)
    {
        return ControladorFacturacion::calcularComas($ini, $fin);
    }

    /** Índice 0-based → letra de columna (0 = A, 26 = AA). */
    private static function letraColumna($i)
    {
        $s = "";
        $i++;
        while ($i > 0) {
            $m = ($i - 1) % 26;
            $s = chr(65 + $m) . $s;
            $i = (int) (($i - $m) / 26);
        }
        return $s;
    }

    /** Monto en letras en dólares (convertir() devuelve "... Y 00/100 SOLES"). */
    public static function montoLetrasUSD($monto)
    {
        require_once __DIR__ . "/../extensiones/cantidad_en_letras_v2.php";
        $txt = trim(convertir($monto));
        return preg_replace('/\bSOLES$/', 'DOLARES AMERICANOS', $txt);
    }

    /**
     * Arma el CSV de exportación en memoria.
     * @param string $modo "actual" | "nuevo"
     * @return array{ok:bool,msg?:string,nombre?:string,contenido?:string,avisos?:array}
     */
    public static function ctrArmarCsv($documento, $modo)
    {
        $documento = strtoupper(trim((string) $documento));
        if (strpos($documento, "FX") !== 0) {
            return array("ok" => false, "msg" => "Solo facturas de exportación (serie FX).");
        }
        $d = ModeloFacturacion::mdlFEFacturaCabB($documento);
        if (!$d || self::v($d, "b1") === "") {
            return array("ok" => false, "msg" => "No se encontró la factura " . $documento . ".");
        }
        $det = ModeloFacturacion::mdlFEFacturaDetAExportacion($documento);
        if (!count($det)) {
            return array("ok" => false, "msg" => "La factura no tiene líneas en movimientos del año en curso.");
        }

        $nuevo = $modo === "nuevo";
        $avisos = array();

        if ($nuevo) {
            // Emisor: la consulta actual repite el alias h5 y deja la provincia del emisor en "-" y h6 vacío.
            $d["h5"] = "LIMA";
            $d["h6"] = "-";

            $pais = ModeloExportacion::mdlPaisCliente(self::v($d, "d8"));
            if ($pais === "" || $pais === "PE") {
                $avisos[] = "El cliente " . self::v($d, "d8") . " no tiene país del exterior en Clientes; se dejó el país del archivo actual.";
            } else {
                $d["k6"] = $pais;
            }

            if (self::v($d, "b6") !== "0") {
                $d["a6"] = "00000000";
            }
            $d["b6"] = "0";
        }

        $fila1 = self::v($d, "a1") . ',' . self::v($d, "b1") . ',' . self::v($d, "c1") . ',' . self::v($d, "d1") . ',' .
            self::v($d, "e1") . ',' . self::v($d, "f1") . ',' . self::v($d, "g1") . self::comas('g', 'n') .
            self::v($d, "n1") . ',' . self::v($d, "o1") . self::comas('o', 'q') .
            self::v($d, "q1") . self::comas('q', 'u') . self::v($d, "u1") . self::comas('u', 'z') .
            self::v($d, "z1") . self::comas('z', 'ap') . self::v($d, "ap1") . self::comas('ap', 'as') .
            self::v($d, "as1") . self::comas('as', 'bh') .
            self::v($d, "bh1") . ',' . self::v($d, "bi1") . ',' . self::v($d, "bj1") . self::comas('bj', 'br');

        $fila2 = str_repeat(',', 61);
        $fila3 = str_repeat(',', 61);

        $fila5 = "";
        foreach (array("a5", "b5", "c5", "d5", "e5", "f5", "g5", "h5", "i5", "j5", "k5", "l5", "m5") as $k) {
            $fila5 .= self::v($d, $k) . ',';
        }
        $fila6 = "";
        foreach (array("a6", "b6", "c6", "d6", "e6", "f6", "g6", "h6", "i6", "j6", "k6", "l6") as $k) {
            $fila6 .= self::v($d, $k) . ',';
        }

        if ($nuevo) {
            $letras = self::montoLetrasUSD(self::v($d, "n1"));
        } else {
            require_once __DIR__ . "/../extensiones/cantidad_en_letras_v2.php";
            $letras = str_replace("SOLES", "DOLARES AMERICANOS", convertir(self::v($d, "n1")));
        }
        $fila7 = $letras . str_repeat(',', 41);

        $fila8 = self::v($d, "a8") . ',,' . self::v($d, "g3") . ',' . self::v($d, "d8") . ',' .
            self::v($d, "e8") . ',' . self::v($d, "f8") . ',' . self::v($d, "g8") . ',,,,,,';

        $lineas = array($fila1, $fila2, $fila3, $fila5, $fila6, $fila7, $fila8);
        $modelosDet = array();
        foreach ($det as $r) {
            $modelosDet[] = self::v($r, "s9");
        }
        $mapaCodigos = self::mapaCodigosCsvPorModelos($modelosDet);
        $sinCodigo = array();
        $enviarCat25 = self::feEnviarCat25Activa();

        foreach ($det as $i => $r) {
            $modelo = self::v($r, "s9");
            $codigo = isset($mapaCodigos[$modelo]) ? $mapaCodigos[$modelo] : "";
            // Con flag OFF la R va vacía (nunca "No encontrado"). Con ON, aviso si falta.
            if ($enviarCat25 && $codigo === "") {
                $etiqueta = $modelo !== "" ? $modelo : ("línea " . self::v($r, "linea"));
                $sinCodigo[$etiqueta] = true;
            }
            $lineas[] = ($i + 1) . ',' . self::v($r, "b9") . ',' . self::v($r, "c9") . ',' . self::v($r, "d9") . ',' .
                self::v($r, "e9") . ',' . self::v($r, "f9") . self::comas('f', 'i') .
                self::v($r, "i9") . ',' . self::v($r, "j9") . ',' . self::v($r, "k9") . ',' . self::v($r, "l9") . ',' .
                self::v($r, "m9") . self::csvEntreMys($codigo) . self::v($r, "s9") . ',' . self::v($r, "t9") . ',' .
                self::v($r, "u9") . self::comas('u', 'w') . self::v($r, "w9") . ',' . self::v($r, "x9") . self::comas('x', 'ak') .
                self::v($r, "ak9") . ',' . self::v($r, "al9") . self::comas('al', 'ap') . self::v($r, "ap9") . self::comas('ap', 'ar');
        }
        $lineas[] = "FF00FF";

        if (count($sinCodigo)) {
            $avisos[] = "Modelos sin código de producto SUNAT (Cat. 25): " . implode(", ", array_keys($sinCodigo)) . ".";
        }

        return array(
            "ok" => true,
            "nombre" => self::RUC_EMISOR . "-" . self::v($d, "c1") . "-" . self::v($d, "b1") . ".csv",
            "contenido" => implode(PHP_EOL, $lineas),
            "avisos" => $avisos,
        );
    }

    /** Compara el CSV actual y el nuevo celda por celda. */
    public static function ctrCompararCsv($documento)
    {
        $a = self::ctrArmarCsv($documento, "actual");
        if (empty($a["ok"])) {
            return $a;
        }
        $n = self::ctrArmarCsv($documento, "nuevo");
        if (empty($n["ok"])) {
            return $n;
        }
        $la = explode(PHP_EOL, $a["contenido"]);
        $ln = explode(PHP_EOL, $n["contenido"]);
        $filasLegacy = array(1, 2, 3, 5, 6, 7, 8);
        $diffs = array();
        $max = max(count($la), count($ln));
        for ($f = 0; $f < $max; $f++) {
            $ca = isset($la[$f]) ? explode(",", $la[$f]) : array();
            $cn = isset($ln[$f]) ? explode(",", $ln[$f]) : array();
            $etiqueta = $f < count($filasLegacy) ? "Fila " . $filasLegacy[$f] : ($f === $max - 1 ? "Fin" : "Ítem " . ($f - count($filasLegacy) + 1));
            $mc = max(count($ca), count($cn));
            for ($k = 0; $k < $mc; $k++) {
                $va = isset($ca[$k]) ? $ca[$k] : null;
                $vn = isset($cn[$k]) ? $cn[$k] : null;
                if ($va !== $vn) {
                    $diffs[] = array("linea" => $f + 1, "fila" => $etiqueta, "columna" => self::letraColumna($k), "actual" => $va, "nuevo" => $vn);
                }
            }
        }
        return array(
            "ok" => true,
            "nombre" => $n["nombre"],
            "actual" => $a["contenido"],
            "nuevo" => $n["contenido"],
            "diferencias" => $diffs,
            "avisos" => $n["avisos"],
        );
    }

    public static function ctrGuardarPartida($in)
    {
        $d = array(
            "linea" => self::t(isset($in["linea"]) ? $in["linea"] : "", 30),
            "partida" => preg_replace('/[^0-9]/', '', isset($in["partida"]) ? (string) $in["partida"] : ""),
            "descripcion" => self::t(isset($in["descripcion"]) ? $in["descripcion"] : "", 150),
            "activo" => !empty($in["activo"]) && (string) $in["activo"] !== "0" ? 1 : 0,
        );

        if ($d["linea"] === "") {
            return array("ok" => false, "msg" => "Falta la línea.");
        }
        if ($d["partida"] !== "" && strlen($d["partida"]) !== 8) {
            return array("ok" => false, "msg" => "El código de producto SUNAT debe tener 8 dígitos (catálogo 25).");
        }
        if ($d["partida"] === "") {
            $d["activo"] = 0;
        }

        $ok = ModeloExportacion::mdlGuardarPartida($d, self::usuario());
        return $ok ? array("ok" => true) : array("ok" => false, "msg" => "No se pudo guardar el código.");
    }

    /**
     * Catálogo corto clase 531023 (ropa interior) + descripciones.
     * Fuente: UNSPSC / Catálogo 25 SUNAT. docs/efact/CATALOGO-25-diseno.md
     */
    public static function catalogo25Intima()
    {
        return array(
            // Ropa interior (clase 531023)
            "53102301" => "Camisetas interiores",
            "53102302" => "Combinaciones",
            "53102303" => "Calzoncillos",
            "53102304" => "Brassieres",
            "53102307" => "Prendas para dar forma al cuerpo",
            "53102309" => "Rellenos para busto",
            "53102310" => "Forros para rellenos de busto",
            // Ropa de dormir / nightwear
            "53102604" => "Pijamas o camisones o batas de mujer",
            // Telas / tejidos (clase 111615 — Fabrics)
            "11161500" => "Telas (clase general)",
            "11161501" => "Tejidos planos / tejidos a la trama",
            "11161502" => "Tejidos de punto",
            "11161518" => "Telas sintéticas",
            "11161519" => "Telas mixtas / blend",
            // Insumos / mercería textil (clase 111621 — Specialty fabrics)
            "11162115" => "Trenza elástica",
            "11162122" => "Telas para ribete / bies",
            "11162123" => "Telas en cinta",
            "11162125" => "Cintas tipo webbing",
            "11162136" => "Tejido estrecho",
            // Impresos / lookbooks (clase 551015 — Printed publications)
            "55101503" => "Catálogos",
        );
    }

    /** Texto corto de cuándo usar cada código (negocio Vasco). */
    public static function catalogo25Uso()
    {
        return array(
            "53102301" => "Tops / camisetas interiores sin estructura de brasier",
            "53102302" => "Combinaciones o slips (poco frecuente)",
            "53102303" => "Trusas, boxers, tangas, calzoncillos",
            "53102304" => "Brasieres, tops de lencería, seamless brasier",
            "53102307" => "Fajas y prendas modeladoras / control",
            "53102309" => "Rellenos o pads de busto facturados aparte",
            "53102310" => "Forros para rellenos (poco frecuente)",
            "53102604" => "Baby doll, camisones, pijamas o negligé de mujer",
            "11161500" => "Tela sin tipificar (último recurso; preferir 11161502)",
            "11161501" => "Tejido plano (no punto): popelina, drill, etc.",
            "11161502" => "Jersey, licra, punto — default marca TELAS",
            "11161518" => "Tela 100% sintética si se distingue del resto",
            "11161519" => "Tela mezcla (algodón/poliéster, etc.)",
            "11162115" => "Elásticos (trusas, cintura, lingerie elástica)",
            "11162122" => "Sesgos / bies para ribetear",
            "11162123" => "Cintas textiles planas (no elásticas)",
            "11162125" => "Tirantes / cintas de soporte (brasier, webbing)",
            "11162136" => "Otros tejidos estrechos si no encaja lo anterior",
            "55101503" => "Catálogos / lookbooks con sesión de fotos de prendas",
        );
    }

    public static function descripcionCatalogo25($codigo)
    {
        $cat = self::catalogo25Intima();
        $c = preg_replace('/[^0-9]/', '', (string) $codigo);
        return isset($cat[$c]) ? $cat[$c] : "";
    }

    /** Grupo visual: prenda | mp | impreso | otro */
    public static function grupoCatalogo25($codigo)
    {
        $c = preg_replace('/[^0-9]/', '', (string) $codigo);
        if ($c === "") {
            return "otro";
        }
        if (strpos($c, "531023") === 0 || strpos($c, "531026") === 0) {
            return "prenda";
        }
        if (strpos($c, "111615") === 0 || strpos($c, "111621") === 0) {
            return "mp";
        }
        if (strpos($c, "551015") === 0) {
            return "impreso";
        }
        return "otro";
    }

    public static function etiquetaGrupoCatalogo25($grupo)
    {
        if ($grupo === "prenda") {
            return "Prendas";
        }
        if ($grupo === "mp") {
            return "Materia prima / mercería";
        }
        if ($grupo === "impreso") {
            return "Impresos / catálogos";
        }
        return "Otros";
    }

    /**
     * Recomendado por tipo de modelo (TRUSA, BRASIER, TOP…).
     * La «línea» comercial (TANGA, FORMADOR…) es más fina y casi nunca coincide
     * con las claves de exp_partida_lineajf / $codigo_arancel.
     */
    public static function mapaRecomendadoPorTipo()
    {
        return array(
            "TRUSA" => "53102303",
            "BOXER" => "53102303",
            "BOXER V" => "53102303",
            "BRASIER" => "53102304",
            "SEAMLESS" => "53102304",
            "SEAMLESS BRASIER" => "53102304",
            "TOP" => "53102304",
            "FAJA" => "53102307",
            "BABY DOLL" => "53102604",
            "BABYDOLL" => "53102604",
            "CAMISON" => "53102604",
            "CAMISÓN" => "53102604",
            "PIJAMA" => "53102604",
            // Insumos marca ELASTICOS / tipos de mercería
            "ELASTICO" => "11162115",
            "ELÁSTICO" => "11162115",
            "ELASTICOS" => "11162115",
            "SESGO" => "11162122",
            "BIES" => "11162122",
            "BIÉS" => "11162122",
            "TIRANTE" => "11162125",
            "TIRANTES" => "11162125",
            "CINTA" => "11162123",
            // Telas (default: tejido de punto — jersey / licra)
            "TELA" => "11161502",
            "TELAS" => "11161502",
            "LICRA" => "11161502",
            "JERSEY" => "11161502",
            "NAZCA" => "11161502",
            "TEJIDO PLANO" => "11161501",
            "PLANO" => "11161501",
            "CATALOGO" => "55101503",
            "CATÁLOGO" => "55101503",
            "LOOKBOOK" => "55101503",
        );
    }

    /** Mayúsculas sin tildes (ELÁSTICO → ELASTICO) para emparejar maestros. */
    public static function normalizarTextoSunat($s)
    {
        $s = strtoupper(trim((string) $s));
        if ($s === "") {
            return "";
        }
        $from = array("Á", "É", "Í", "Ó", "Ú", "Ü", "Ñ", "À", "È", "Ì", "Ò", "Ù");
        $to = array("A", "E", "I", "O", "U", "U", "N", "A", "E", "I", "O", "U");
        return str_replace($from, $to, $s);
    }

    /**
     * Código MP según texto. Orden: elástico > tirante > sesgo/bies > cinta > tela.
     * Así "ELASTICO …" con tipo SESGO cae en elástico, no en sesgo.
     */
    public static function codigoMpDesdeTexto($textoNorm)
    {
        if ($textoNorm === "") {
            return "";
        }
        if (strpos($textoNorm, "ELASTIC") !== false) {
            return "11162115";
        }
        if (strpos($textoNorm, "TIRANTE") !== false) {
            return "11162125";
        }
        if (strpos($textoNorm, "SESGO") !== false || strpos($textoNorm, "BIES") !== false) {
            return "11162122";
        }
        if (strpos($textoNorm, "CINTA") !== false) {
            return "11162123";
        }
        // Tejido plano explícito antes del default de punto
        if (strpos($textoNorm, "TEJIDO PLANO") !== false
            || (strpos($textoNorm, "PLANO") !== false && strpos($textoNorm, "TELA") !== false)) {
            return "11161501";
        }
        if (strpos($textoNorm, "TELA") !== false || strpos($textoNorm, "LICRA") !== false
            || strpos($textoNorm, "JERSEY") !== false || strpos($textoNorm, "NAZCA") !== false
            || strpos($textoNorm, "TEJIDO") !== false) {
            return "11161502";
        }
        return "";
    }

    /** Código de prenda / nightwear / catálogo según texto (tipo, línea o nombre). */
    public static function codigoPrendaDesdeTexto($textoNorm)
    {
        if ($textoNorm === "") {
            return "";
        }
        if (strpos($textoNorm, "CATALOG") !== false || strpos($textoNorm, "LOOKBOOK") !== false
            || strpos($textoNorm, "LOOK BOOK") !== false) {
            return "55101503";
        }
        if (strpos($textoNorm, "BABY DOLL") !== false || strpos($textoNorm, "BABYDOLL") !== false
            || strpos($textoNorm, "CAMISON") !== false || strpos($textoNorm, "PIJAMA") !== false
            || strpos($textoNorm, "NEGLIG") !== false) {
            return "53102604";
        }
        // FAJA antes que TRUSA: "TRUSA SEÑORIAL FAJA" es faja, no calzoncillo
        if (strpos($textoNorm, "FAJA") !== false || strpos($textoNorm, "CINTURILLA") !== false
            || strpos($textoNorm, "CORSEL") !== false) {
            return "53102307";
        }
        if (strpos($textoNorm, "BOXER") !== false || strpos($textoNorm, "TRUSA") !== false) {
            return "53102303";
        }
        if (strpos($textoNorm, "SEAMLESS") !== false || strpos($textoNorm, "BRASIER") !== false
            || strpos($textoNorm, "TOP") !== false) {
            return "53102304";
        }
        return "";
    }

    /**
     * Resuelve código recomendado (activos y descontinuados igual):
     * 1) nombre (ELASTICO vs tipo SESGO, baby doll, etc.)
     * 2) tipo exacto / keywords
     * 3) texto de la línea comercial (si tipo viene vacío)
     * 4) marca ELASTICOS / TELAS
     * Sin override por tabla de partidas por línea.
     */
    public static function resolverRecomendado($linea, $tipo, $nombre = "", $marca = "")
    {
        $linea = trim((string) $linea);
        $lineaN = self::normalizarTextoSunat($linea);
        $tipoN = self::normalizarTextoSunat($tipo);
        $nombreN = self::normalizarTextoSunat($nombre);
        $marcaN = self::normalizarTextoSunat($marca);

        // Nombre: insumos y prendas
        $codNombre = self::codigoMpDesdeTexto($nombreN);
        if ($codNombre === "") {
            $codNombre = self::codigoPrendaDesdeTexto($nombreN);
        }
        if ($codNombre !== "") {
            return array("codigo" => $codNombre, "origen" => "nombre");
        }

        $mapaTipo = self::mapaRecomendadoPorTipo();
        if ($tipoN !== "" && isset($mapaTipo[$tipoN])) {
            return array("codigo" => $mapaTipo[$tipoN], "origen" => "tipo");
        }
        $tipoRaw = strtoupper(trim((string) $tipo));
        if ($tipoRaw !== "" && isset($mapaTipo[$tipoRaw])) {
            return array("codigo" => $mapaTipo[$tipoRaw], "origen" => "tipo");
        }

        $codTipo = self::codigoMpDesdeTexto($tipoN);
        if ($codTipo === "") {
            $codTipo = self::codigoPrendaDesdeTexto($tipoN);
        }
        if ($codTipo !== "") {
            return array("codigo" => $codTipo, "origen" => "tipo");
        }

        // Línea comercial (p.ej. BABY DOLL) cuando no hay partida ni tipo útil
        if ($lineaN !== "") {
            if (isset($mapaTipo[$lineaN])) {
                return array("codigo" => $mapaTipo[$lineaN], "origen" => "linea");
            }
            $codLin = self::codigoMpDesdeTexto($lineaN);
            if ($codLin === "") {
                $codLin = self::codigoPrendaDesdeTexto($lineaN);
            }
            if ($codLin !== "") {
                return array("codigo" => $codLin, "origen" => "linea");
            }
        }

        if ($marcaN !== "" && (strpos($marcaN, "ELASTIC") !== false || $marcaN === "ELASTICOS")) {
            return array("codigo" => "11162115", "origen" => "nombre");
        }
        if ($marcaN !== "" && (strpos($marcaN, "TELA") !== false || $marcaN === "TELAS")) {
            return array("codigo" => "11161502", "origen" => "nombre");
        }

        return array("codigo" => "", "origen" => "");
    }

    /** Kill switch FE_ENVIAR_CAT25 (config.php). */
    public static function feEnviarCat25Activa()
    {
        if (function_exists("feEnviarCat25Activa")) {
            return feEnviarCat25Activa();
        }
        return defined("FE_ENVIAR_CAT25") && FE_ENVIAR_CAT25;
    }

    /**
     * Código efectivo Cat. 25 (sin mirar el kill switch).
     * NULL override → recomendado; '' → vacío; 8 dígitos → override.
     * Nunca inventa ni acepta basura fuera del catálogo corto.
     */
    public static function resolverCodigoEfectivo($raw, $linea, $tipo, $nombre = "", $marca = "")
    {
        if ($raw === null) {
            $rec = self::resolverRecomendado($linea, $tipo, $nombre, $marca);
            $codigo = isset($rec["codigo"]) ? $rec["codigo"] : "";
        } elseif (trim((string) $raw) === "") {
            $codigo = "";
        } else {
            $codigo = preg_replace('/[^0-9]/', '', (string) $raw);
        }
        if ($codigo === "" || strlen($codigo) !== 8) {
            return "";
        }
        $cat = self::catalogo25Intima();
        return isset($cat[$codigo]) ? $codigo : "";
    }

    /**
     * Mapa modelo → código a poner en columna R del CSV.
     * Con FE_ENVIAR_CAT25=false todos salen vacíos.
     * @param array $modelos
     * @return array
     */
    public static function mapaCodigosCsvPorModelos($modelos)
    {
        $out = array();
        $lista = array();
        foreach ((array) $modelos as $m) {
            $m = trim((string) $m);
            if ($m !== "") {
                $lista[$m] = true;
            }
        }
        $keys = array_keys($lista);
        if (!self::feEnviarCat25Activa()) {
            foreach ($keys as $m) {
                $out[$m] = "";
            }
            return $out;
        }
        $datos = ModeloExportacion::mdlMapaDatosCat25($keys);
        foreach ($keys as $m) {
            if (!isset($datos[$m])) {
                $out[$m] = "";
                continue;
            }
            $d = $datos[$m];
            $out[$m] = self::resolverCodigoEfectivo(
                $d["cod_producto_sunat"],
                $d["linea"],
                $d["tipo"],
                $d["nombre"],
                $d["marca"]
            );
        }
        return $out;
    }

    /**
     * Fragmento CSV entre col. M y S: vacío (,,,,,,) o código en R (,,,,,{cod},).
     * Uso: $m9 . ControladorExportacion::csvEntreMys($codigo) . $s9
     */
    public static function csvEntreMys($codigo)
    {
        $c = preg_replace('/[^0-9]/', '', (string) $codigo);
        if (strlen($c) !== 8) {
            return ",,,,,,";
        }
        $cat = self::catalogo25Intima();
        if (!isset($cat[$c])) {
            return ",,,,,,";
        }
        return ",,,,," . $c . ",";
    }

    /**
     * Listado por modelo + resumen de códigos (conteo efectivo).
     * Incluye activos y descontinuados (ambos se facturan).
     */
    public static function ctrModelosCodigoSunat()
    {
        $cat = self::catalogo25Intima();
        $uso = self::catalogo25Uso();
        $filas = ModeloExportacion::mdlModelosCodigoSunat();
        $out = array();
        $conteo = array();
        $sinCodigo = 0;
        foreach ($filas as $f) {
            $linea = isset($f["linea"]) ? trim((string) $f["linea"]) : "";
            $tipo = isset($f["tipo"]) ? trim((string) $f["tipo"]) : "";
            $estado = isset($f["estado"]) ? trim((string) $f["estado"]) : "";
            $nombre = isset($f["nombre"]) ? $f["nombre"] : "";
            $marca = isset($f["marca"]) ? $f["marca"] : "";
            $rec = self::resolverRecomendado($linea, $tipo, $nombre, $marca);
            $recomendado = $rec["codigo"];
            $raw = array_key_exists("cod_producto_sunat", $f) ? $f["cod_producto_sunat"] : null;
            if ($raw === null) {
                $modo = "recomendado";
                $codPropio = null;
                $efectivo = $recomendado;
            } elseif (trim((string) $raw) === "") {
                $modo = "vacio";
                $codPropio = "";
                $efectivo = "";
            } else {
                $modo = "override";
                $codPropio = preg_replace('/[^0-9]/', '', (string) $raw);
                $efectivo = $codPropio;
            }
            if ($efectivo === "") {
                $sinCodigo++;
            } else {
                if (!isset($conteo[$efectivo])) {
                    $conteo[$efectivo] = 0;
                }
                $conteo[$efectivo]++;
            }
            $out[] = array(
                "modelo" => $f["modelo"],
                "nombre" => $f["nombre"],
                "marca" => $f["marca"],
                "linea" => $linea,
                "tipo" => $tipo,
                "estado" => $estado,
                "imagen" => isset($f["imagen"]) ? $f["imagen"] : "",
                "recomendado" => $recomendado,
                "recomendado_origen" => $rec["origen"],
                "recomendado_desc" => $recomendado !== "" && isset($cat[$recomendado]) ? $cat[$recomendado] : self::descripcionCatalogo25($recomendado),
                "recomendado_uso" => $recomendado !== "" && isset($uso[$recomendado]) ? $uso[$recomendado] : "",
                "modo" => $modo,
                "cod_propio" => $codPropio,
                "efectivo" => $efectivo,
                "efectivo_desc" => $efectivo !== "" && isset($cat[$efectivo]) ? $cat[$efectivo] : self::descripcionCatalogo25($efectivo),
                "efectivo_uso" => $efectivo !== "" && isset($uso[$efectivo]) ? $uso[$efectivo] : "",
                "sin_efectivo" => $efectivo === "" ? 1 : 0,
            );
        }

        $resumen = array();
        foreach ($cat as $codigo => $nombre) {
            $n = isset($conteo[$codigo]) ? (int) $conteo[$codigo] : 0;
            $grupo = self::grupoCatalogo25($codigo);
            $resumen[] = array(
                "codigo" => $codigo,
                "nombre" => $nombre,
                "uso" => isset($uso[$codigo]) ? $uso[$codigo] : "",
                "modelos" => $n,
                "grupo" => $grupo,
                "grupo_label" => self::etiquetaGrupoCatalogo25($grupo),
            );
            unset($conteo[$codigo]);
        }
        // Códigos efectivos fuera de la lista corta (por si hay override raro)
        foreach ($conteo as $codigo => $n) {
            $grupo = self::grupoCatalogo25($codigo);
            $resumen[] = array(
                "codigo" => $codigo,
                "nombre" => self::descripcionCatalogo25($codigo) ?: "Otro",
                "uso" => "Código fuera de la lista habitual",
                "modelos" => (int) $n,
                "grupo" => $grupo,
                "grupo_label" => self::etiquetaGrupoCatalogo25($grupo),
            );
        }
        $resumen[] = array(
            "codigo" => "",
            "nombre" => "Sin código",
            "uso" => "No se enviará ItemClassificationCode en el CPE",
            "modelos" => $sinCodigo,
            "grupo" => "otro",
            "grupo_label" => "Otros",
        );

        usort($resumen, function ($a, $b) {
            $orden = array("prenda" => 0, "mp" => 1, "impreso" => 2, "otro" => 3);
            $ga = isset($orden[$a["grupo"]]) ? $orden[$a["grupo"]] : 9;
            $gb = isset($orden[$b["grupo"]]) ? $orden[$b["grupo"]] : 9;
            if ($ga !== $gb) {
                return $ga - $gb;
            }
            return strcmp((string) $a["codigo"], (string) $b["codigo"]);
        });

        return array("modelos" => $out, "resumen" => $resumen, "total_modelos" => count($out));
    }

    /**
     * Guarda modo del modelo: recomendado | vacio | override (+ codigo 8 dígitos).
     */
    public static function ctrGuardarCodigoSunatModelo($in)
    {
        if (!ModeloExportacion::mdlTieneCodProductoSunat()) {
            return array("ok" => false, "msg" => "Falta la columna modelojf.cod_producto_sunat. Ejecutar docs/sql/catalogo25-fase1-modelo.sql.");
        }
        if (!self::puedeEditarPrecios()) {
            return array("ok" => false, "msg" => "Sin permiso para editar códigos de modelo.");
        }
        $modelo = self::t(isset($in["modelo"]) ? $in["modelo"] : "", 20);
        if ($modelo === "" || !ModeloExportacion::mdlModeloFacturable($modelo)) {
            return array("ok" => false, "msg" => "Modelo no válido (solo activo o descontinuado).");
        }
        $modo = isset($in["modo"]) ? trim((string) $in["modo"]) : "recomendado";
        if ($modo === "recomendado") {
            $ok = ModeloExportacion::mdlGuardarCodigoSunatModelo($modelo, null);
        } elseif ($modo === "vacio") {
            $ok = ModeloExportacion::mdlGuardarCodigoSunatModelo($modelo, "");
        } else {
            $codigo = preg_replace('/[^0-9]/', '', isset($in["codigo"]) ? (string) $in["codigo"] : "");
            if (strlen($codigo) !== 8) {
                return array("ok" => false, "msg" => "El código debe tener 8 dígitos.");
            }
            $cat = self::catalogo25Intima();
            if (!isset($cat[$codigo])) {
                return array("ok" => false, "msg" => "Código no está en la lista permitida de ropa interior.");
            }
            $ok = ModeloExportacion::mdlGuardarCodigoSunatModelo($modelo, $codigo);
        }
        if (!$ok) {
            return array("ok" => false, "msg" => "No se pudo guardar.");
        }
        $pack = self::ctrModelosCodigoSunat();
        $fila = null;
        foreach ($pack["modelos"] as $t) {
            if ((string) $t["modelo"] === (string) $modelo) {
                $fila = $t;
                break;
            }
        }
        return array("ok" => true, "fila" => $fila, "resumen" => $pack["resumen"], "total_modelos" => $pack["total_modelos"]);
    }

    /** Lote: «Usar recomendado» solo en modelos sin override manual. */
    public static function ctrAplicarRecomendadoModelos($in)
    {
        if (!ModeloExportacion::mdlTieneCodProductoSunat()) {
            return array("ok" => false, "msg" => "Falta la columna modelojf.cod_producto_sunat. Ejecutar docs/sql/catalogo25-fase1-modelo.sql.");
        }
        if (!self::puedeEditarPrecios()) {
            return array("ok" => false, "msg" => "Sin permiso para editar códigos de modelo.");
        }
        $lista = array();
        if (isset($in["modelos"]) && is_array($in["modelos"])) {
            $lista = $in["modelos"];
        } elseif (isset($in["modelos"]) && is_string($in["modelos"])) {
            $lista = preg_split('/\s*,\s*/', $in["modelos"]);
        }
        $res = ModeloExportacion::mdlAplicarRecomendadoModelos($lista);
        $pack = self::ctrModelosCodigoSunat();
        return array(
            "ok" => true,
            "actualizados" => (int) $res["actualizados"],
            "omitidos" => (int) $res["omitidos"],
            "resumen" => $pack["resumen"],
            "total_modelos" => $pack["total_modelos"],
        );
    }
}
