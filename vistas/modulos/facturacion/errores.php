<?php
date_default_timezone_set("America/Lima");
$erAnioActual = (int) date("Y");
$erMeses = array("Todo el año", "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre");
?>
<div class="content-wrapper">

    <section class="content-header">
        <h1>
            Errores
            <small>Cuadre de ventas, movimientos y cuentas corrientes</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
            <li class="active">Errores</li>
        </ol>
    </section>

    <section class="content">

        <div class="box box-default">
            <div class="box-body">
                <div class="row">
                    <div class="col-sm-3 col-md-2">
                        <label for="erAnio">Año</label>
                        <select id="erAnio" class="form-control">
                            <?php for ($a = $erAnioActual; $a >= 2021; $a--) { ?>
                                <option value="<?= $a ?>"><?= $a ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-sm-3 col-md-2">
                        <label for="erMes">Mes</label>
                        <select id="erMes" class="form-control">
                            <?php foreach ($erMeses as $i => $nombre) { ?>
                                <option value="<?= $i ?>"><?= $nombre ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-sm-3 col-md-2">
                        <label>&nbsp;</label>
                        <button type="button" id="erConsultar" class="btn btn-primary btn-block">
                            <i class="fa fa-search"></i> Revisar periodo
                        </button>
                    </div>
                    <div class="col-sm-12 col-md-6">
                        <p class="text-muted" style="margin-top: 22px; margin-bottom: 0;">
                            Revisa facturas, boletas, notas de crédito y débito del periodo. Se consideran cuadradas las ventas
                            pasadas a letras cuando las letras (más lo abonado antes del canje) suman el total del documento.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row" id="erResumen">
            <div class="col-lg-3 col-sm-6">
                <div class="small-box bg-aqua">
                    <div class="inner">
                        <h3 id="erKpiRevisados">–</h3>
                        <p>Documentos revisados</p>
                    </div>
                    <div class="icon"><i class="fa fa-file-text-o"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="small-box bg-red">
                    <div class="inner">
                        <h3 id="erKpiDescuadres">–</h3>
                        <p>Con descuadre de montos</p>
                    </div>
                    <div class="icon"><i class="fa fa-balance-scale"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="small-box bg-yellow">
                    <div class="inner">
                        <h3 id="erKpiNc">–</h3>
                        <p>NC sin aplicar en cuentas</p>
                    </div>
                    <div class="icon"><i class="fa fa-exclamation-triangle"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="small-box bg-purple">
                    <div class="inner">
                        <h3 id="erKpiCorrelativos">–</h3>
                        <p>Correlativos faltantes</p>
                    </div>
                    <div class="icon"><i class="fa fa-sort-numeric-asc"></i></div>
                </div>
            </div>
        </div>

        <div class="nav-tabs-custom">
            <ul class="nav nav-tabs">
                <li class="active"><a href="#erTabDescuadres" data-toggle="tab"><i class="fa fa-balance-scale"></i> Descuadres <span class="badge bg-red" id="erBadgeDescuadres"></span></a></li>
                <li><a href="#erTabCorrelativos" data-toggle="tab"><i class="fa fa-sort-numeric-asc"></i> Correlativos faltantes <span class="badge bg-purple" id="erBadgeCorrelativos"></span></a></li>
            </ul>
            <div class="tab-content">

                <div class="tab-pane active" id="erTabDescuadres">
                    <div class="row" style="margin-bottom: 10px;">
                        <div class="col-sm-4 col-md-3">
                            <select id="erFiltroProblema" class="form-control input-sm">
                                <option value="">Todos los problemas</option>
                            </select>
                        </div>
                        <div class="col-sm-4 col-md-3">
                            <select id="erFiltroTipo" class="form-control input-sm">
                                <option value="">Todos los documentos</option>
                                <option value="Factura">Facturas</option>
                                <option value="Boleta">Boletas</option>
                                <option value="Nota de crédito">Notas de crédito</option>
                                <option value="Nota de débito">Notas de débito</option>
                            </select>
                        </div>
                        <div class="col-sm-4 col-md-6 text-right">
                            <small class="text-muted" id="erNotaLetras"></small>
                        </div>
                    </div>

                    <div id="erAvisoMov" class="alert alert-warning" style="display: none;">
                        No existe la tabla de movimientos de este año; no se revisó venta contra movimientos.
                    </div>

                    <table class="table table-bordered table-striped table-condensed dt-responsive tablaErroresVentas" width="100%">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Documento</th>
                                <th>Cliente</th>
                                <th>Neto</th>
                                <th>IGV</th>
                                <th>Total</th>
                                <th>Movimientos</th>
                                <th>Cuenta cte.</th>
                                <th>Origen cuenta</th>
                                <th>Diferencia</th>
                                <th>Problemas</th>
                                <th>Estado</th>
                                <th>Usuario</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <div class="tab-pane" id="erTabCorrelativos">
                    <p class="text-muted">
                        Por cada serie se revisa desde el último número emitido antes del periodo hasta el último del periodo.
                        Un número no se considera faltante si existe, aunque tenga fecha de otro periodo.
                    </p>
                    <div id="erCorrelativos" class="row"></div>
                </div>

            </div>
        </div>

    </section>

</div>

<script>
    window.document.title = "Errores";
</script>
