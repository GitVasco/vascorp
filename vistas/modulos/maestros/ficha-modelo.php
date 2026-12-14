<?php
if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "ficha_modelos")) {
    denegarAccesoModulo();
}

$codigoModelo = isset($_GET["modelo"]) ? trim((string) $_GET["modelo"]) : "";
$esNuevo = ($codigoModelo === "");
$modelo = null;
$variantes = array("colores" => array(), "tallas" => array());
$coloresExistentes = array();
$tallasExistentes = array();

$paresExistentes = array();
if (!$esNuevo) {
    $modelo = ControladorModelos::ctrMostrarModelos("modelo", $codigoModelo);
    if (empty($modelo) || !is_array($modelo)) {
        echo '<div class="content-wrapper"><section class="content"><div class="alert alert-danger">Modelo no encontrado.</div><a href="modelosjf" class="btn btn-default">Volver</a></section></div>';
        return;
    }
    // Usar el código exacto de BD (evita desfase por mayúsculas/URL)
    $codigoModelo = isset($modelo["modelo"]) ? (string) $modelo["modelo"] : $codigoModelo;
    $_SESSION["modelos"] = $codigoModelo;
    $variantes = ControladorModelos::ctrMostrarVariantesModelo($codigoModelo);
    $coloresExistentes = isset($variantes["colores"]) ? $variantes["colores"] : array();
    $tallasExistentes = isset($variantes["tallas"]) ? $variantes["tallas"] : array();
    $paresExistentes = isset($variantes["pares"]) ? $variantes["pares"] : array();
}

$puedeEditarSunat = function_exists("usuarioPuedeModulo")
    && usuarioPuedeModulo("gestion_comercial", "ficha_modelos", "precios");
$puedeEliminar = function_exists("usuarioPuedeModulo")
    && usuarioPuedeModulo("gestion_comercial", "ficha_modelos", "eliminar");
$tieneColSunat = class_exists("ModeloExportacion") && ModeloExportacion::mdlTieneCodProductoSunat();

$marcas = ControladorMarcas::ctrMostrarMarcas(null);
$unidades = ControladorUnidadMedidas::ctrMostrarUnidadMedidas(null, null);

if (!function_exists("fmTiposPorMarcaId")) {
    function fmTiposPorMarcaId($idMarca)
    {
        $id = (string) $idMarca;
        if ($id === "1") {
            return array("BRASIER", "TRUSA", "TOP", "FAJA", "SEAMLESS");
        }
        if ($id === "2") {
            return array("TRUSA", "BOXER V", "MEDIAS");
        }
        if ($id === "3") {
            return array("GUAPITAS");
        }
        if ($id === "4") {
            return array("SK");
        }
        if ($id === "9") {
            return array("SESGO");
        }
        return array();
    }
}

$recSunat = array("codigo" => "", "origen" => "");
$rawSunat = null;
$modoSunat = "recomendado";
$cat25 = array();
$uso25 = array();
$recCod = "";
$recDesc = "";
$valSelect = "recomendado";
if (!$esNuevo && class_exists("ControladorExportacion")) {
    $cat25 = ControladorExportacion::catalogo25Intima();
    $uso25 = ControladorExportacion::catalogo25Uso();
    $linea = isset($modelo["linea"]) ? $modelo["linea"] : "";
    $tipoM = isset($modelo["tipo"]) ? $modelo["tipo"] : "";
    $nombreM = isset($modelo["nombre"]) ? $modelo["nombre"] : "";
    $marcaM = isset($modelo["marca"]) ? $modelo["marca"] : "";
    $recSunat = ControladorExportacion::resolverRecomendado($linea, $tipoM, $nombreM, $marcaM);
    if ($tieneColSunat && array_key_exists("cod_producto_sunat", $modelo)) {
        $rawSunat = $modelo["cod_producto_sunat"];
    }
    if ($rawSunat === null) {
        $modoSunat = "recomendado";
    } elseif (trim((string) $rawSunat) === "") {
        $modoSunat = "vacio";
    } else {
        $modoSunat = "override";
    }
    $recCod = isset($recSunat["codigo"]) ? $recSunat["codigo"] : "";
    $recDesc = ($recCod !== "" && isset($cat25[$recCod])) ? $cat25[$recCod] : "";
    if ($modoSunat === "vacio") {
        $valSelect = "vacio";
    } elseif ($modoSunat === "override") {
        $valSelect = "cod:" . preg_replace('/[^0-9]/', '', (string) $rawSunat);
    }
}

$imagenActual = (!$esNuevo && !empty($modelo["imagen"]))
    ? $modelo["imagen"]
    : "vistas/img/modelos/default/anonymous.png";
$codUnidadActual = !$esNuevo ? ControladorModelos::ctrCodUnidadModelo($modelo) : "C62";
$est = !$esNuevo ? strtoupper(trim(isset($modelo["estado"]) ? $modelo["estado"] : "")) : "";

$esElastico = !$esNuevo && ControladorModelos::ctrEsMarcaElasticos(isset($modelo["marca"]) ? $modelo["marca"] : "");
$lineaFamilia = "";
$nombreBaseElastico = "";
$hermanosElastico = array();
$coloresFamilia = array();
if ($esElastico) {
    $lineaFamilia = trim(isset($modelo["linea"]) ? (string) $modelo["linea"] : "");
    if ($lineaFamilia === "") {
        $lineaFamilia = $modelo["modelo"];
    }
    $nombreBaseElastico = isset($modelo["nombre"]) ? (string) $modelo["nombre"] : "";
    // Quitar sufijo de color del nombre actual para mostrar base editable
    $hermanosElastico = ControladorModelos::ctrModelosPorLinea($lineaFamilia);
    foreach ($hermanosElastico as $h) {
        $suf = ($lineaFamilia !== "" && strpos($h["modelo"], $lineaFamilia) === 0)
            ? substr($h["modelo"], strlen($lineaFamilia))
            : "";
        if ($suf === "") {
            continue;
        }
        $nomColor = isset($h["nombre"]) ? trim((string) $h["nombre"]) : "";
        $baseNom = trim($nombreBaseElastico);
        if ($baseNom !== "" && $nomColor !== "" && stripos($nomColor, $baseNom) === 0) {
            $resto = trim(substr($nomColor, strlen($baseNom)));
            if ($resto !== "") {
                $nomColor = $resto;
            }
        }
        // Si el "nombre base" aún trae el color (primer hermano), intentar última palabra
        if ($nomColor === trim(isset($h["nombre"]) ? $h["nombre"] : "") && strpos($nomColor, " ") !== false) {
            $parts = preg_split('/\s+/', $nomColor);
            $ultimo = end($parts);
            if ($ultimo !== false && $ultimo !== "") {
                $nomColor = $ultimo;
            }
        }
        $coloresFamilia[] = array(
            "cod_color" => $suf,
            "color" => $nomColor !== "" ? $nomColor : $suf,
            "modelo" => $h["modelo"],
            "nombre" => isset($h["nombre"]) ? $h["nombre"] : "",
        );
    }
    // Nombre base: si solo hay uno y el nombre incluye color, dejar editable el valor actual
    if (count($coloresFamilia) && $nombreBaseElastico !== "") {
        $primerColor = $coloresFamilia[0]["color"];
        if ($primerColor !== "" && preg_match('/\s+' . preg_quote($primerColor, "/") . '$/iu', $nombreBaseElastico)) {
            $nombreBaseElastico = trim(preg_replace('/\s+' . preg_quote($primerColor, "/") . '$/iu', "", $nombreBaseElastico));
        }
    }
}

// POST de ficha se procesa en plantilla.php (antes del HTML) → PRG

$fmFlash = null;
if (!empty($_SESSION["fm_flash"]) && is_array($_SESSION["fm_flash"])) {
    $fmFlash = $_SESSION["fm_flash"];
    unset($_SESSION["fm_flash"]);
}
?>

<div class="content-wrapper" id="fmFichaModelo">
  <section class="content fm-content">
    <input type="hidden" value="<?php echo htmlspecialchars(isset($_SESSION["perfil"]) ? $_SESSION["perfil"] : ""); ?>" id="perfilOculto">
    <?php if ($fmFlash) { ?>
    <script>
    window.fmFlash = {
      tipo: <?php echo json_encode(isset($fmFlash["tipo"]) ? $fmFlash["tipo"] : "info"); ?>,
      titulo: <?php echo json_encode(isset($fmFlash["titulo"]) ? $fmFlash["titulo"] : ""); ?>,
      scroll: <?php echo json_encode(isset($fmFlash["scroll"]) ? $fmFlash["scroll"] : ""); ?>
    };
    </script>
    <?php } ?>

    <div class="fm-toolbar">
      <div>
        <h1><?php echo $esNuevo ? "Nuevo modelo" : htmlspecialchars($modelo["modelo"]); ?></h1>
        <div class="fm-meta">
          <?php if ($esNuevo) { ?>
            Marca ELASTICOS = un modelo por color
          <?php } else { ?>
            <?php echo htmlspecialchars($modelo["nombre"]); ?>
            · <?php echo htmlspecialchars($modelo["marca"]); ?>
            <?php if (!empty($modelo["tipo"])) { echo " · " . htmlspecialchars($modelo["tipo"]); } ?>
            · <span class="label <?php echo $est === "ACTIVO" ? "label-success" : "label-warning"; ?>"><?php echo htmlspecialchars($modelo["estado"]); ?></span>
          <?php } ?>
        </div>
      </div>
      <div class="fm-actions">
        <a href="modelosjf" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Listado</a>
        <?php if ($esNuevo) { ?>
          <button type="submit" form="fmFormCrear" class="btn btn-primary btn-sm" id="fmBtnGuardarPrincipal"><i class="fa fa-save"></i> Guardar</button>
        <?php } else { ?>
          <button type="submit" form="fmFormEditar" class="btn btn-primary btn-sm"><i class="fa fa-save"></i> Guardar</button>
        <?php } ?>
      </div>
    </div>

    <div class="row fm-board<?php echo $esNuevo ? " fm-board-nuevo" : ""; ?>">

    <!-- DATOS -->
    <div class="col-md-6">
    <div class="fm-panel fm-col-datos" id="fm-datos">
      <div class="fm-panel-h">
        <h3>Datos del modelo</h3>
      </div>
      <div class="fm-panel-b">
        <?php if ($esNuevo) { ?>
        <form role="form" method="post" enctype="multipart/form-data" id="fmFormCrear">
          <input type="hidden" name="volverFichaModelo" value="1">
          <input type="hidden" name="crearFamiliaElasticos" id="crearFamiliaElasticos" value="">
          <input type="hidden" name="nombreMarcaElastico" id="nombreMarcaElastico" value="">
          <input type="hidden" name="listaColoresElasticos" id="listaColoresElasticos" value="[]">
          <div class="row">
            <div class="col-sm-2">
              <div class="fm-foto">
                <img src="vistas/img/modelos/default/anonymous.png" class="previsualizar" alt="">
                <label class="btn btn-default btn-sm fm-foto-btn">
                  Imagen
                  <input type="file" class="nuevaImagen" name="nuevaImagen" accept="image/jpeg,image/png">
                </label>
              </div>
            </div>
            <div class="col-sm-10">
              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group">
                    <label>Marca</label>
                    <select class="form-control" id="nuevaMarca" name="nuevaMarca" required>
                      <option value="">Seleccionar</option>
                      <?php foreach ($marcas as $m) {
                        if ((int) $m["venta"] === 1 && $m["marca"] !== "MEDIAS") {
                          echo '<option value="' . (int) $m["id"] . '" data-marca="' . htmlspecialchars($m["marca"], ENT_QUOTES, "UTF-8") . '">'
                            . htmlspecialchars($m["marca"]) . '</option>';
                        }
                      } ?>
                    </select>
                  </div>
                </div>
                <div class="col-sm-6" id="fmWrapCodigoNormal">
                  <div class="form-group">
                    <label>Código</label>
                    <input type="text" class="form-control" id="nuevoModelo" name="nuevoModelo" required maxlength="20" autocomplete="off" placeholder="Ej. 10500">
                    <div class="fm-codigo-msg" id="fmCodigoMsg"></div>
                  </div>
                </div>
                <div class="col-sm-6" id="fmWrapCodigoBase" style="display:none">
                  <div class="form-group">
                    <label>Código base</label>
                    <input type="text" class="form-control" id="codigoBaseElastico" name="codigoBaseElastico" maxlength="20" autocomplete="off" placeholder="Ej. E10">
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-sm-6" id="fmWrapNombreNormal">
                  <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" class="form-control" id="nuevaDescripcion" name="nuevaDescripcion" required autocomplete="off" placeholder="Descripción">
                  </div>
                </div>
                <div class="col-sm-6" id="fmWrapNombreBase" style="display:none">
                  <div class="form-group">
                    <label>Nombre base</label>
                    <input type="text" class="form-control" id="nombreBaseElastico" name="nombreBaseElastico" autocomplete="off" placeholder="Ej. ELASTICO 10MM">
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group">
                    <label>Tipo</label>
                    <select class="form-control" id="nuevoTipo" name="nuevoTipo" required>
                      <option value="">Seleccionar</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group" style="margin-bottom:0">
                    <label>Unidad FE</label>
                    <select class="form-control" id="nuevaUnidadMedida" name="nuevaUnidadMedida" required>
                      <?php foreach ($unidades as $u) {
                        $sel = ($u["codigo"] === "C62") ? " selected" : "";
                        echo '<option value="' . htmlspecialchars($u["codigo"]) . '"' . $sel . '>'
                          . htmlspecialchars($u["codigo"] . " — " . $u["descripcion"]) . '</option>';
                      } ?>
                    </select>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div id="fmPanelColoresElastico" style="display:none" class="fm-elastico-alta">
            <div class="fm-var-work">
              <div class="fm-var-catalog">
                <div class="fm-chip-title">Catálogo</div>
                <table class="table table-bordered table-striped table-condensed tablaArticuloColores" id="tablaColoresAltaElastico" width="100%">
                  <thead>
                    <tr><th>Cód.</th><th>Nombre</th><th style="width:70px"></th></tr>
                  </thead>
                </table>
              </div>
              <div class="fm-var-add">
                <div class="fm-chip-title">Colores a crear</div>
                <div class="nuevoColor ca-colores-nuevos" id="caColoresNuevosAlta">
                  <span class="ca-empty ca-empty-colores">Elige del catálogo</span>
                </div>
                <div class="fm-chip-title">Se crearán</div>
                <ul id="fmPreviewElasticos" class="fm-preview-list"></ul>
              </div>
            </div>
          </div>
        </form>
        <?php } else { ?>
        <form role="form" method="post" enctype="multipart/form-data" id="fmFormEditar">
          <input type="hidden" name="volverFichaModelo" value="1">
          <input type="hidden" name="imagenActual" value="<?php echo htmlspecialchars($imagenActual); ?>">
          <div class="row">
            <div class="col-sm-2">
              <div class="fm-foto">
                <img src="<?php echo htmlspecialchars($imagenActual); ?>" class="previsualizar" alt="">
                <label class="btn btn-default btn-sm fm-foto-btn">
                  Imagen
                  <input type="file" class="nuevaImagen" name="editarImagen" accept="image/jpeg,image/png">
                </label>
              </div>
            </div>
            <div class="col-sm-10">
              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group">
                    <label>Marca</label>
                    <select class="form-control" id="editarMarca" name="editarMarca" required>
                      <?php foreach ($marcas as $m) {
                        $sel = ((int) $m["id"] === (int) $modelo["id_marca"]) ? " selected" : "";
                        echo '<option value="' . (int) $m["id"] . '"' . $sel . '>' . htmlspecialchars($m["marca"]) . '</option>';
                      } ?>
                    </select>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group">
                    <label>Código</label>
                    <input type="text" class="form-control" id="editarModelo" name="editarModelo" value="<?php echo htmlspecialchars($modelo["modelo"]); ?>" readonly>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" class="form-control" id="editarDescripcion" name="editarDescripcion" value="<?php echo htmlspecialchars($modelo["nombre"]); ?>" required>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group">
                    <label>Tipo</label>
                    <select class="form-control" id="editarTipo" name="editarTipo" required>
                      <?php
                        $tipos = fmTiposPorMarcaId($modelo["id_marca"]);
                        $tipoActual = isset($modelo["tipo"]) ? $modelo["tipo"] : "";
                        if ($tipoActual !== "" && !in_array($tipoActual, $tipos, true)) {
                          echo '<option value="' . htmlspecialchars($tipoActual) . '" selected>' . htmlspecialchars($tipoActual) . '</option>';
                        }
                        foreach ($tipos as $t) {
                          $sel = ($t === $tipoActual) ? " selected" : "";
                          echo '<option value="' . htmlspecialchars($t) . '"' . $sel . '>' . htmlspecialchars($t) . '</option>';
                        }
                      ?>
                    </select>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group" style="margin-bottom:0">
                    <label>Unidad FE</label>
                    <select class="form-control" id="editarUnidadMedida" name="editarUnidadMedida" required>
                      <?php foreach ($unidades as $u) {
                        $sel = ($u["codigo"] === $codUnidadActual) ? " selected" : "";
                        echo '<option value="' . htmlspecialchars($u["codigo"]) . '"' . $sel . '>'
                          . htmlspecialchars($u["codigo"] . " — " . $u["descripcion"]) . '</option>';
                      } ?>
                    </select>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </form>
        <?php } ?>
      </div>
    </div>
    </div><!-- /.col datos -->

    <?php if (!$esNuevo) { ?>

    <!-- SUNAT (columna derecha) -->
    <div class="col-md-6">
    <div class="fm-panel fm-col-sunat" id="fm-sunat">
      <div class="fm-panel-h">
        <h3>SUNAT Cat. 25</h3>
        <span id="fmEfectivoSunat" class="label <?php echo $modoSunat === "override" ? "label-warning" : ($modoSunat === "vacio" ? "label-default" : "label-success"); ?>">
          <?php
            if ($modoSunat === "vacio") {
              echo "Vacío";
            } elseif ($modoSunat === "override") {
              echo htmlspecialchars(preg_replace('/[^0-9]/', '', (string) $rawSunat));
            } else {
              echo $recCod !== "" ? htmlspecialchars($recCod) : "—";
            }
          ?>
        </span>
      </div>
      <div class="fm-panel-b">
        <?php if (!$tieneColSunat) { ?>
          <div class="alert alert-warning" style="margin:0">Falta el SQL de Catálogo 25.</div>
        <?php } else { ?>
          <div class="form-group" style="margin-bottom:10px">
            <label class="fm-sunat-label">Recomendado</label>
            <div class="fm-sunat-rec-val">
              <?php if ($recCod === "") { ?>
                <span class="text-muted">Sin recomendado</span>
              <?php } else { ?>
                <b><?php echo htmlspecialchars($recCod); ?></b>
                <span class="text-muted"><?php echo htmlspecialchars($recDesc); ?></span>
              <?php } ?>
            </div>
          </div>
          <div class="form-group" style="margin-bottom:0">
            <label class="fm-sunat-label">Código a usar</label>
            <select class="form-control" id="fmCodSunat" <?php echo $puedeEditarSunat ? "" : "disabled"; ?>
              data-original="<?php echo htmlspecialchars($valSelect); ?>">
              <option value="recomendado"<?php echo $valSelect === "recomendado" ? " selected" : ""; ?>>Usar recomendado</option>
              <option value="vacio"<?php echo $valSelect === "vacio" ? " selected" : ""; ?>>No enviar</option>
              <?php
                $grupos = array("prenda" => array(), "mp" => array(), "impreso" => array(), "otro" => array());
                foreach ($cat25 as $c => $n) {
                  $g = ControladorExportacion::grupoCatalogo25($c);
                  if (!isset($grupos[$g])) {
                    $g = "otro";
                  }
                  $grupos[$g][$c] = $n;
                }
                $labelsG = array(
                  "prenda" => "Prendas",
                  "mp" => "Materia prima / mercería",
                  "impreso" => "Impresos / catálogos",
                  "otro" => "Otros",
                );
                foreach ($labelsG as $gk => $gl) {
                  if (empty($grupos[$gk])) {
                    continue;
                  }
                  echo '<optgroup label="' . htmlspecialchars($gl) . '">';
                  foreach ($grupos[$gk] as $c => $n) {
                    $v = "cod:" . $c;
                    $sel = ($valSelect === $v) ? " selected" : "";
                    echo '<option value="' . htmlspecialchars($v) . '"' . $sel . '>'
                      . htmlspecialchars($c . " — " . $n) . '</option>';
                  }
                  echo '</optgroup>';
                }
              ?>
            </select>
          </div>
        <?php } ?>
      </div>
    </div>
    </div><!-- /.col sunat -->

    <?php if ($esElastico) { ?>
    <!-- FAMILIA ELASTICOS -->
    <div class="col-md-12">
    <div class="fm-panel" id="fm-familia-elastico">
      <div class="fm-panel-h">
        <h3>Familia de elásticos</h3>
        <span class="fm-hint">Un modelo por color · base <?php echo htmlspecialchars($lineaFamilia); ?></span>
      </div>
      <div class="fm-panel-b">
        <div class="fm-chips-wrap">
          <div class="fm-chip-title">Modelos de esta familia</div>
          <div class="ca-chips">
            <?php
              if (!count($hermanosElastico)) {
                echo '<span class="ca-empty">Solo este modelo (sin linea compartida aún)</span>';
              }
              foreach ($hermanosElastico as $h) {
                $act = ($h["modelo"] === $modelo["modelo"]);
                $href = "index.php?ruta=ficha-modelo&modelo=" . rawurlencode($h["modelo"]);
                echo '<a class="ca-chip ' . ($act ? "ca-chip-nuevo" : "ca-chip-existente") . '" href="' . htmlspecialchars($href) . '" title="' . htmlspecialchars($h["nombre"]) . '">'
                  . htmlspecialchars($h["modelo"]) . '</a>';
              }
            ?>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="fm-var-add">
              <form method="post" id="fmFormAgregarElastico" class="formularioArticulo">
                <input type="hidden" name="agregarColoresElastico" value="1">
                <input type="hidden" name="nombreBaseElastico" id="nombreBaseElasticoEdit" value="<?php echo htmlspecialchars($nombreBaseElastico); ?>">
                <input type="hidden" name="idMarcaElastico" value="<?php echo htmlspecialchars($modelo["id_marca"]); ?>">
                <input type="hidden" name="nombreMarcaElastico" value="<?php echo htmlspecialchars($modelo["marca"]); ?>">
                <input type="hidden" name="tipoElastico" value="<?php echo htmlspecialchars(isset($modelo["tipo"]) ? $modelo["tipo"] : "ELASTICO"); ?>">
                <input type="hidden" name="modeloActualElastico" value="<?php echo htmlspecialchars($modelo["modelo"]); ?>">
                <input type="hidden" name="listaColoresElasticos" id="listaColoresElasticosEdit" value="[]">
                <input type="hidden" id="caColoresExistentesFamilia" value='<?php
                  echo htmlspecialchars(json_encode($coloresFamilia, JSON_UNESCAPED_UNICODE), ENT_QUOTES, "UTF-8");
                ?>'>
                <div class="row">
                  <div class="col-sm-5">
                    <div class="form-group">
                      <label>Código base</label>
                      <input type="text" class="form-control" name="codigoBaseElastico" id="codigoBaseElasticoEdit" value="<?php echo htmlspecialchars($lineaFamilia); ?>" required>
                    </div>
                  </div>
                  <div class="col-sm-7">
                    <div class="form-group">
                      <label>Nombre base (sin color)</label>
                      <input type="text" class="form-control" id="nombreBaseElasticoVisible" value="<?php echo htmlspecialchars($nombreBaseElastico); ?>" placeholder="Ej. ELASTICO 10MM">
                    </div>
                  </div>
                </div>
                <div class="fm-chip-title">Colores nuevos</div>
                <div class="nuevoColor ca-colores-nuevos" id="caColoresNuevosFamilia" style="margin:8px 0">
                  <span class="ca-empty ca-empty-colores">Elige del catálogo →</span>
                </div>
                <ul id="fmPreviewElasticosEdit" class="fm-preview-list"></ul>
                <button type="submit" class="btn btn-primary btn-block" id="btnAgregarColoresElastico" disabled>
                  <i class="fa fa-plus"></i> Agregar colores (nuevos modelos)
                </button>
              </form>

              <div class="fm-existentes" style="margin-top:14px;padding-top:12px;border-top:1px solid #eef1f4;margin-bottom:0;padding-bottom:0;border-bottom:0">
                <div class="fm-chip-title">Ya creados (<?php echo count($coloresFamilia); ?>)</div>
                <?php if (!count($coloresFamilia)) { ?>
                  <span class="ca-empty">Aún no hay colores en la familia</span>
                <?php } else { ?>
                  <table class="table table-condensed table-bordered fm-pares-tabla">
                    <thead>
                      <tr>
                        <th>Modelo</th>
                        <th>Color</th>
                        <th style="width:50px"></th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($coloresFamilia as $cf) {
                        $href = "index.php?ruta=ficha-modelo&modelo=" . rawurlencode($cf["modelo"]);
                        $esAct = ($cf["modelo"] === $modelo["modelo"]);
                        ?>
                        <tr class="<?php echo $esAct ? "active" : ""; ?>">
                          <td><code><?php echo htmlspecialchars($cf["modelo"]); ?></code></td>
                          <td><?php echo htmlspecialchars($cf["cod_color"] . " · " . $cf["color"]); ?></td>
                          <td class="text-center">
                            <a class="btn btn-xs btn-default" href="<?php echo htmlspecialchars($href); ?>" title="Abrir">
                              <i class="fa fa-external-link"></i>
                            </a>
                          </td>
                        </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                <?php } ?>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="fm-var-catalog">
              <div class="fm-chip-title">Catálogo de colores</div>
              <table class="table table-bordered table-striped table-condensed tablaArticuloColores" width="100%">
                <thead>
                  <tr><th>Cód.</th><th>Nombre</th><th style="width:70px"></th></tr>
                </thead>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
    </div><!-- /.col familia -->
    <?php } ?>

    <!-- VARIANTES (ropa / no elástico) -->
    <div class="col-md-12" id="fm-variantes-wrap" <?php echo $esElastico ? 'style="display:none"' : ""; ?>>
    <div class="fm-panel" id="fm-variantes">
      <div class="fm-panel-h">
        <h3>Colores y tallas</h3>
        <span class="fm-hint"><?php echo count($paresExistentes); ?> artículo(s)</span>
      </div>
      <div class="fm-panel-b">
        <?php if ($puedeEliminar) { ?>
        <form method="post" id="fmFormEliminarArticulo" style="display:none">
          <input type="hidden" name="eliminarArticuloFicha" value="1">
          <input type="hidden" name="articuloEliminar" id="fmArticuloEliminar" value="">
          <input type="hidden" name="modeloArticulo" id="fmModeloArticulo" value="<?php echo htmlspecialchars($codigoModelo); ?>">
        </form>
        <?php } ?>

        <div class="row">
          <div class="col-md-6">
            <div class="fm-var-catalog">
              <div class="fm-chip-title">Catálogo de colores</div>
              <table class="table table-bordered table-striped table-condensed tablaArticuloColores" width="100%">
                <thead>
                  <tr>
                    <th>Cód.</th>
                    <th>Nombre</th>
                    <th style="width:70px"></th>
                  </tr>
                </thead>
              </table>
            </div>
          </div>

          <div class="col-md-6">
            <div class="fm-var-add">
              <form role="form" method="post" class="formularioArticulo" id="formularioAmpliarModelo">
                <input type="hidden" name="volverFichaModelo" value="1">
                <input type="hidden" name="nuevaDescripcion" value="<?php echo htmlspecialchars($modelo["nombre"]); ?>">
                <input type="hidden" name="nuevoModelo" id="nuevoModelo" value="<?php echo htmlspecialchars($modelo["modelo"]); ?>">
                <input type="hidden" name="nuevaDescripcionMarca" value="<?php echo htmlspecialchars($modelo["marca"]); ?>">
                <input type="hidden" id="nuevaMarca" name="nuevaMarca" value="<?php echo htmlspecialchars($modelo["id_marca"]); ?>">
                <input type="hidden" name="nuevoVendedor" value="<?php echo htmlspecialchars($_SESSION["nombre"]); ?>">
                <input type="hidden" name="idVendedor" value="<?php echo htmlspecialchars($_SESSION["id"]); ?>">
                <input type="hidden" id="listaColores" name="listaColores" value="[]">
                <input type="hidden" id="listaVariantes" name="listaVariantes" value="[]">
                <input type="hidden" id="caColoresExistentes" value='<?php echo htmlspecialchars(json_encode($coloresExistentes, JSON_UNESCAPED_UNICODE), ENT_QUOTES, "UTF-8"); ?>'>
                <input type="hidden" id="caTallasExistentes" value='<?php echo htmlspecialchars(json_encode($tallasExistentes, JSON_UNESCAPED_UNICODE), ENT_QUOTES, "UTF-8"); ?>'>

                <div class="fm-chip-title">Agregar</div>
                <div class="form-group">
                  <label>Grupo tallas</label>
                  <select name="nuevoGrupoTalla" id="nuevoGrupoTalla" class="form-control" required>
                    <option value="">Seleccionar</option>
                    <option value="TRUSA">TRUSA</option>
                    <option value="NIÑOS">NIÑOS</option>
                    <option value="BRASIER">BRASIER</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Tallas</label>
                  <div class="nuevaTalla ca-tallas" id="caTallasGrupo">
                    <span class="ca-empty">Elige grupo</span>
                  </div>
                </div>
                <div class="form-group">
                  <label>Colores nuevos</label>
                  <div class="nuevoColor ca-colores-nuevos" id="caColoresNuevos">
                    <span class="ca-empty ca-empty-colores">Del catálogo →</span>
                  </div>
                </div>
                <div class="ca-preview" id="caPreview">
                  <i class="fa fa-info-circle"></i>
                  <span id="caPreviewTexto">Elige color y/o talla.</span>
                </div>
                <button type="submit" class="btn btn-primary btn-block" id="btnGuardarVariantes" disabled>
                  <i class="fa fa-plus"></i> Crear artículos
                </button>
              </form>

              <div class="fm-existentes" style="margin-top:14px;padding-top:12px;border-top:1px solid #eef1f4;margin-bottom:0;padding-bottom:0;border-bottom:0">
                <div class="fm-chip-title">Ya creados</div>
                <?php if (count($paresExistentes) === 0) { ?>
                  <span class="ca-empty">Sin artículos aún</span>
                <?php } else { ?>
                  <table class="table table-condensed table-bordered fm-pares-tabla">
                    <thead>
                      <tr>
                        <th>Artículo</th>
                        <th>Color</th>
                        <th>Talla</th>
                        <?php if ($puedeEliminar) { ?><th style="width:36px"></th><?php } ?>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($paresExistentes as $p) { ?>
                        <tr>
                          <td><code><?php echo htmlspecialchars($p["articulo"]); ?></code></td>
                          <td><?php echo htmlspecialchars($p["cod_color"] . " · " . $p["color"]); ?></td>
                          <td><?php echo htmlspecialchars($p["talla"]); ?></td>
                          <?php if ($puedeEliminar) { ?>
                            <td class="text-center">
                              <button type="button" class="btn btn-xs btn-danger fm-btn-del-art"
                                data-articulo="<?php echo htmlspecialchars($p["articulo"], ENT_QUOTES, "UTF-8"); ?>"
                                data-modelo="<?php echo htmlspecialchars($codigoModelo, ENT_QUOTES, "UTF-8"); ?>"
                                title="Eliminar">
                                <i class="fa fa-trash"></i>
                              </button>
                            </td>
                          <?php } ?>
                        </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                <?php } ?>
                <div id="caChipsColores" class="hidden">
                  <?php foreach ($coloresExistentes as $c) { ?>
                    <span class="ca-chip ca-chip-existente"><?php echo htmlspecialchars($c["cod_color"] . " · " . $c["color"]); ?></span>
                  <?php } ?>
                </div>
                <div id="caChipsTallas" class="hidden"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    </div><!-- /.col variantes -->

    <?php } ?>

    </div><!-- /.fm-board row -->

  </section>
</div>

<script>
window.document.title = <?php echo json_encode($esNuevo ? "Nuevo modelo" : ("Modelo " . $modelo["modelo"]), JSON_UNESCAPED_UNICODE); ?>;
</script>
