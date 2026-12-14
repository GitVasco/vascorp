<div class="content-wrapper" id="cpsSunat">
<style>
    #cpsSunat td, #cpsSunat th { vertical-align: middle !important; }
    #cpsSunat .cps-nowrap { white-space: nowrap; }
    #cpsTablaResumen, #cpsTablaModelos { font-size: 12px; }
    #cpsTablaModelos td { padding: 2px 6px !important; }
    #cpsSunat .cps-cod-sel {
        min-width: 180px; max-width: 240px; width: 100%;
        height: 26px; padding: 2px 4px; font-size: 12px;
    }
    #cpsSunat .cps-cod-sel.cps-ok { border-color: #00a65a; background: #eafaf1; }
    #cpsSunat .cps-cod-sel.cps-error { border-color: #dd4b39; background: #fdecea; }
    #cpsSunat .cps-cod-inline {
        display: inline-block; max-width: 220px; white-space: nowrap;
        overflow: hidden; text-overflow: ellipsis; vertical-align: middle;
    }
    #cpsSunat .cps-box-title { margin: 0; font-size: 15px; }
    #cpsSunat .cps-col-sticky .box { margin-bottom: 0; }
    #cpsSunat #cpsTablaResumen tr.cps-grupo-prenda td { background: #e8f5e9; }
    #cpsSunat #cpsTablaResumen tr.cps-grupo-mp td { background: #e3f2fd; }
    #cpsSunat #cpsTablaResumen tr.cps-grupo-impreso td { background: #fff3e0; }
    #cpsSunat #cpsTablaResumen tr.cps-grupo-otro td { background: #f5f5f5; }
    #cpsSunat #cpsTablaResumen tr.cps-sep td {
        background: #fff !important;
        font-weight: 700;
        font-size: 11px;
        color: #555;
        border-top: 2px solid #ddd;
        padding-top: 8px;
    }
    #cpsSunat .cps-leyenda span {
        display: inline-block;
        padding: 1px 8px;
        border-radius: 3px;
        font-size: 11px;
        margin-right: 6px;
    }
    #cpsSunat .cps-leyenda .cps-l-prenda { background: #e8f5e9; }
    #cpsSunat .cps-leyenda .cps-l-mp { background: #e3f2fd; }
    #cpsSunat .cps-leyenda .cps-l-impreso { background: #fff3e0; }
</style>

    <section class="content-header">
        <h1>
            Códigos producto SUNAT
            <small>Catálogo 25 · facturación electrónica (nacional y exportación)</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
            <li>Facturación</li>
            <li class="active">Códigos producto SUNAT</li>
        </ol>
    </section>

    <section class="content">
        <div class="alert alert-info" style="margin-bottom:12px">
            Aplica a <b>boletas, facturas, NC/ND y exportación</b>, en modelos <b>activos y descontinuados</b>
            (ambos se pueden facturar). Por defecto cada modelo usa el recomendado según su <b>tipo</b>.
        </div>

        <div class="alert alert-warning" id="cpsEnvioOff" style="display:none;margin-bottom:12px">
            <b>Envío a eFact apagado</b> (<code>FE_ENVIAR_CAT25=false</code>): pueden cargar y revisar códigos aquí;
            el CSV <b>no manda</b> Catálogo 25 todavía. Activar en <code>controladores/config.php</code> antes del 1-ene-2027.
        </div>
        <div class="alert alert-success" id="cpsEnvioOn" style="display:none;margin-bottom:12px">
            <b>Envío a eFact activo</b>: el código efectivo de cada modelo va en la columna R del CSV.
        </div>

        <div class="alert alert-warning" id="cpsSinColumna" style="display:none">
            Falta la columna <code>modelojf.cod_producto_sunat</code>. Ejecutar
            <code>docs/sql/catalogo25-fase1-modelo.sql</code> antes de guardar overrides.
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="box box-default">
                    <div class="box-header with-border">
                        <h3 class="box-title cps-box-title"><i class="fa fa-cube"></i> Por modelo</h3>
                        <span class="text-muted" id="cpsTotalModelos" style="margin-left:8px;font-size:12px"></span>
                    </div>
                    <div class="box-body">
                        <p class="text-muted" style="font-size:12px" id="cpsModelosAyuda">
                            Deje <b>Usar recomendado</b> en casi todos. Revise la columna <b>Recomendado</b> (código + qué significa) y use el select solo para excepciones.
                        </p>
                        <div class="form-inline" style="margin-bottom:8px">
                            <label>Estado</label>
                            <select class="form-control input-sm" id="cpsFiltroEstado" style="min-width:120px;margin:0 8px 0 4px">
                                <option value="">Todos</option>
                                <option value="ACTIVO">Activos</option>
                                <option value="DESCONTINUADO">Descontinuados</option>
                            </select>
                            <label>Tipo</label>
                            <select class="form-control input-sm" id="cpsFiltroTipo" style="min-width:110px;margin:0 8px 0 4px">
                                <option value="">Todos</option>
                            </select>
                            <label>Marca</label>
                            <select class="form-control input-sm" id="cpsFiltroMarca" style="min-width:120px;margin:0 8px 0 4px">
                                <option value="">Todas</option>
                            </select>
                            <label class="checkbox-inline" style="margin-right:8px">
                                <input type="checkbox" id="cpsSoloSin"> Sin código
                            </label>
                            <label class="checkbox-inline" style="margin-right:8px">
                                <input type="checkbox" id="cpsSoloOverride"> Overrides
                            </label>
                            <button type="button" class="btn btn-primary btn-sm" id="cpsAplicarRec" title="Deja los modelos visibles en Usar recomendado">
                                <i class="fa fa-check"></i> Confirmar recomendado
                            </button>
                            <button type="button" class="btn btn-success btn-sm" id="cpsExcel" title="Descarga el filtro actual en Excel">
                                <i class="fa fa-file-excel-o"></i> Excel
                            </button>
                        </div>
                        <table class="table table-bordered table-striped table-condensed" id="cpsTablaModelos" width="100%">
                            <thead>
                                <tr>
                                    <th>Modelo</th>
                                    <th>Descripción</th>
                                    <th class="text-center">Estado</th>
                                    <th>Tipo</th>
                                    <th>Recomendado</th>
                                    <th style="width:190px">Código a usar</th>
                                    <th class="text-center">Efectivo</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-4 cps-col-sticky">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title cps-box-title"><i class="fa fa-bookmark"></i> Códigos SUNAT</h3>
                    </div>
                    <div class="box-body" style="padding-top:6px">
                        <p class="text-muted cps-leyenda" style="font-size:11px;margin-bottom:6px">
                            <span class="cps-l-prenda">Prendas</span>
                            <span class="cps-l-mp">Materia prima</span>
                            <span class="cps-l-impreso">Impresos</span>
                        </p>
                        <table class="table table-bordered table-condensed" id="cpsTablaResumen" width="100%">
                            <thead>
                                <tr>
                                    <th style="width:78px">Código</th>
                                    <th>Cuándo usarlo</th>
                                    <th class="text-center" style="width:52px">N°</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
