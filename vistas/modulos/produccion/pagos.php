<div class="content-wrapper">

  <section class="content-header">

    <h1>

    <?php
    
    $inicio = $_GET["inicio"];
    $fin = $_GET["fin"];
    $idQuincenaPagos = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
    $pagoTodoActivo = $idQuincenaPagos > 0
        ? (ControladorProduccion::ctrObtenerPagoTodoQuincena($idQuincenaPagos) ? 1 : 0)
        : 0;

    echo 'Pagos desde '.$inicio.' hasta '.$fin;
    
    ?>

    </h1>

    <ol class="breadcrumb">

      <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>

      <li class="active">Pagos</li>

    </ol>

  </section>

  <section class="content">

    <div class="box">
      <div class="box-header with-border">
        <div class="row">
          <div class="col-lg-2 col-md-3 col-sm-6">
            <select type="text" class="form-control input-lg" name="selectSectorTra" id="selectSectorTra">
                <option value="">Seleccionar sector</option>
                <?php
                $sectores = ControladorSectores::ctrSectoresPorTipo(0);
                foreach ($sectores as $key => $value) {
                    echo "<option value='" . htmlspecialchars($value["cod_sector"]) . "'>"
                        . htmlspecialchars($value["cod_sector"] . " - " . $value["nom_sector"])
                        . "</option>";
                }
                ?>
            </select>
          </div>
          <div class="col-lg-1 col-md-2 col-sm-3">
            <button class="btn btn-primary btn-lg btnLimpiarSectorTra" name="btnLimpiarSectorTra" inicio="<?php echo $_GET["inicio"]?>" fin="<?php echo $_GET["fin"]?>" quincena="<?php echo isset($_GET["quincena"]) ? $_GET["quincena"] : ""?>" id="<?php echo $_GET["id"]?>"><i class="fa fa-refresh"></i> Limpiar</button>
          </div>
          <div class="col-lg-3 col-md-4 col-sm-6">
            <select class="form-control input-lg selectpicker" id="selectTrabajadorDetalle" data-live-search="true" data-size="10" title="Detalle por trabajador">
                <option value="">Detalle por trabajador</option>
            </select>
          </div>
          <div class="col-lg-6 col-md-12 col-sm-12 text-right">
            <div class="btn-toolbar pull-right" role="toolbar" style="margin-top: 2px;">
              <div class="btn-group btn-group-lg" role="group" aria-label="Exportar pagos">
                <button type="button" class="btn btn-default btnReportePagosTrusasProduccion" title="Resumen quincena: producción + bonos por rango" inicio="<?php echo $_GET['inicio'] ?>" fin="<?php echo $_GET['fin'] ?>" id="<?php echo $_GET['id'] ?>" style="border:#337ab7 1px solid">
                  <img src="vistas/img/plantilla/excel.png" width="20px" alt=""> Pagos trusas
                </button>
                <button type="button" class="btn btn-default btnDetalleProduccionTrabajador" title="Detalle día a día del trabajador seleccionado" inicio="<?php echo $_GET['inicio'] ?>" fin="<?php echo $_GET['fin'] ?>" style="border:#666 1px solid">
                  <img src="vistas/img/plantilla/excel.png" width="20px" alt=""> Detalle trabajador
                </button>
                <button type="button" class="btn btn-default btnDetalleProduccionTodos" title="Detalle de producción de todos los trabajadores (una hoja por persona)" inicio="<?php echo $_GET['inicio'] ?>" fin="<?php echo $_GET['fin'] ?>" style="border:#666 1px solid">
                  <img src="vistas/img/plantilla/excel.png" width="20px" alt=""> Detalle todos
                </button>
              </div>
            </div>
          </div>
        </div>
        <div class="row" style="margin-top: 12px;">
          <div class="col-md-12">
            <div class="well well-sm" style="margin-bottom: 0; background: #f7f9fc; border-color: #d0d7e2;">
              <div class="row">
                <div class="col-sm-7">
                  <label style="display:block; margin-bottom: 4px;">
                    <input type="checkbox" id="switchPagoTodo" value="1" <?php echo $pagoTodoActivo ? "checked" : ""; ?> data-id="<?php echo (int) $idQuincenaPagos; ?>">
                    Pagar toda la producción (sin filtrar tipo de prenda)
                  </label>
                  <small id="lblModoPagoActual" class="text-muted">
                    <?php
                    echo $pagoTodoActivo
                        ? "Modo activo: se incluye brasier/seamless si tiene precio."
                        : "Modo histórico: se excluye brasier/seamless (excepto modelos 10411–10413).";
                    ?>
                  </small>
                  <input type="hidden" id="pagoTodoActual" value="<?php echo (int) $pagoTodoActivo; ?>">
                </div>
                <div class="col-sm-5 text-right" id="bloqueDiferenciaPagos" style="padding-top: 6px;<?php echo $pagoTodoActivo ? " display: none;" : ""; ?>">
                  <span id="badgeDeltaPagos" class="label label-default" style="margin-right: 8px; display: none;"></span>
                  <button type="button" class="btn btn-info btnVerDiferenciaPagos" title="Comparar modo histórico vs pagar todo">
                    <i class="fa fa-exchange"></i> Ver diferencia
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="box-body">

        <input type="hidden" value="<?=$_SESSION["perfil"];?>" id="perfilOculto">
        
       <table class="table table-bordered table-striped dt-responsive tablaPagos" id="totalPagos" width="100%">
         
        <thead>
         
         <tr>
         <?php

         $nquincena = $_GET["nquincena"];
         //var_dump($nquincena);

         if($nquincena == "1"){

          echo '<th>Cod. Trab.</th>
                <th>Trabajador</th>
                <th>27</th>
                <th>28</th>
                <th>29</th>
                <th>30</th>
                <th>31</th>
                <th>1</th>
                <th>2</th>
                <th>3</th>
                <th>4</th>
                <th>5</th>
                <th>6</th>
                <th>7</th>
                <th>8</th>
                <th>9</th>
                <th>10</th>
                <th>11</th>
                <th>12</th>
                <th>13</th>
                <th>14</th>
                <th>15</th>
                <th>16</th>
                <th>Total S/</th>
                <th>Bono S/</th>
                <th>Total a pagar</th>';

         }else{

          echo '<th>Cod. Trab.</th>
                <th>Trabajador</th>
                <th>12</th>
                <th>13</th>
                <th>14</th>
                <th>15</th>
                <th>16</th>
                <th>17</th>
                <th>18</th>
                <th>19</th>
                <th>20</th>
                <th>21</th>
                <th>22</th>
                <th>23</th>
                <th>24</th>
                <th>25</th>
                <th>26</th>
                <th>27</th>
                <th>28</th>
                <th>29</th>
                <th>30</th>
                <th>31</th>
                <th>1</th>
                <th>Total S/</th>
                <th>Bono S/</th>
                <th>Total a pagar</th>';

         }
         
         ?>
          
         </tr> 

        </thead>

        <tbody> 
 
        </tbody>
        <tfoot>
        <tr>
         <th></th>
         <th>TOTAL:</th>
         <?php
         // 21 columnas de días + 3 totales = 24; con cod+trab = 26 (igual que thead)
         for ($i = 0; $i < 24; $i++) {
           echo '<th></th>';
         }
         ?>
        </tr>
        </tfoot>
       </table>
      </div>

    </div>

  </section>

</div>

<!--=====================================
MODAL DIFERENCIA MODOS DE PAGO
======================================-->
<div id="modalDiferenciaPagos" class="modal fade" role="dialog">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header" style="background:#3c8dbc; color:white">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Diferencia: histórico vs pagar todo</h4>
      </div>
      <div class="modal-body">
        <p class="text-muted" style="margin-bottom: 12px;">
          El modo histórico deja fuera brasier/seamless (salvo 10411–10413).
          “Pagar todo” suma esa producción si tiene precio.
        </p>
        <div id="resumenDiferenciaPagos" class="row" style="margin-bottom: 10px;"></div>
        <ul class="nav nav-tabs">
          <li class="active"><a href="#tabDiffTrabajadores" data-toggle="tab">Trabajadores afectados</a></li>
          <li><a href="#tabDiffExcluido" data-toggle="tab">Qué no entraba (histórico)</a></li>
        </ul>
        <div class="tab-content" style="padding-top: 12px;">
          <div class="tab-pane active" id="tabDiffTrabajadores">
            <div class="table-responsive" style="max-height: 360px; overflow:auto;">
              <table class="table table-bordered table-striped table-condensed" id="tablaDiffTrabajadores" width="100%">
                <thead>
                  <tr>
                    <th>Cód.</th>
                    <th>Trabajador</th>
                    <th class="text-right">Histórico</th>
                    <th class="text-right">Pagar todo</th>
                    <th class="text-right">Delta</th>
                    <th class="text-right">Bono hist.</th>
                    <th class="text-right">Bono todo</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
          </div>
          <div class="tab-pane" id="tabDiffExcluido">
            <div class="table-responsive" style="max-height: 360px; overflow:auto;">
              <table class="table table-bordered table-striped table-condensed" id="tablaDiffExcluido" width="100%">
                <thead>
                  <tr>
                    <th>Cód.</th>
                    <th>Trabajador</th>
                    <th>Tipo</th>
                    <th>Modelo</th>
                    <th>Artículo / operación</th>
                    <th class="text-right">Cant.</th>
                    <th class="text-right">Monto S/</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script>
window.document.title = "Pagos"
</script>