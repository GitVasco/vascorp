<?php

if (!isset($_SESSION)) {
    session_start();
}

/* Compatibilidad temporal: pedidoscv-vendedores → Centro de Decisiones */
if (isset($_GET["ruta"]) && $_GET["ruta"] === "pedidoscv-vendedores") {
    header("Location: index.php?ruta=dashboard-decisiones");
    exit;
}
/* crear-articulo → ficha-modelo (colores/tallas en la ficha unificada) */
if (isset($_GET["ruta"]) && $_GET["ruta"] === "crear-articulo") {
    $mRedir = isset($_GET["modelo"]) ? trim((string) $_GET["modelo"]) : "";
    if ($mRedir !== "") {
        header("Location: index.php?ruta=ficha-modelo&modelo=" . rawurlencode($mRedir) . "#fm-variantes");
    } else {
        header("Location: index.php?ruta=ficha-modelo");
    }
    exit;
}

/* Ficha modelo: POST → PRG antes de pintar HTML (evita “reenviar formulario”) */
if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_GET["ruta"])
    && $_GET["ruta"] === "ficha-modelo"
    && class_exists("ControladorModelos")
) {
    ControladorModelos::ctrCrearFamiliaElasticos();
    ControladorModelos::ctrAgregarColoresElastico();
    ControladorModelos::ctrCrearModelo();
    ControladorModelos::ctrEditarModelo();
    if (class_exists("ControladorArticulos")) {
        ControladorArticulos::ctrCrearArticuloModelo();
        ControladorArticulos::ctrEliminarArticuloFicha();
    }
}
?>

<!DOCTYPE html>
<html>

<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="google" content="notranslate">
    <?php

    $__tituloVentana = "Vasco System";
    if (isset($_GET["ruta"])) {
        if ($_GET["ruta"] === "escaneo-barcode-pedidocv") {
            $__tituloVentana = "Crear pedido · Código de barras | Vasco System";
        } elseif ($_GET["ruta"] === "crear-pedidocv") {
            $__tituloVentana = "Crear pedido | Vasco System";
        } elseif ($_GET["ruta"] === "dashboard-cobranzas") {
            $__tituloVentana = "Dashboard de Cobranzas | Vasco System";
        } elseif ($_GET["ruta"] === "dashboard-gerencial") {
            $__tituloVentana = "Dashboard Gerencial | Vasco System";
        } elseif ($_GET["ruta"] === "dashboard-cxc") {
            $__tituloVentana = "Centro de Control CxC | Vasco System";
        } elseif ($_GET["ruta"] === "dashboard-decisiones") {
            $__tituloVentana = "Centro de Decisiones | Vasco System";
        } elseif ($_GET["ruta"] === "historial-credito") {
            $__tituloVentana = "Historial de crédito | Vasco System";
        } elseif ($_GET["ruta"] === "metas-vendedor") {
            $__tituloVentana = "Metas vendedor | Vasco System";
        } elseif ($_GET["ruta"] === "metas-retos") {
            $__tituloVentana = "Metas / retos | Vasco System";
        } elseif ($_GET["ruta"] === "costos-mensuales-modelo") {
            $__tituloVentana = "Costos mensuales por modelo | Vasco System";
        } elseif ($_GET["ruta"] === "ficha-modelo") {
            $__tituloVentana = "Ficha de modelo | Vasco System";
        } elseif ($_GET["ruta"] === "ficha-gerencial-modelos") {
            $__tituloVentana = "Ficha gerencial de modelos | Vasco System";
        } elseif ($_GET["ruta"] === "proyeccion-comercial-modelos") {
            $__tituloVentana = "Proyección comercial por modelo | Vasco System";
        } elseif ($_GET["ruta"] === "proyeccion-comercial-masiva") {
            $__tituloVentana = "Proyección comercial — vista masiva | Vasco System";
        } elseif ($_GET["ruta"] === "proyeccion-comercial-factores") {
            $__tituloVentana = "Factores de proyección comercial | Vasco System";
        } elseif ($_GET["ruta"] === "resumen-gerencial-modelos") {
            $__tituloVentana = "Resumen gerencial de modelos | Vasco System";
        } elseif ($_GET["ruta"] === "comparacion-gerencial-modelos") {
            $__tituloVentana = "Comparación gerencial de modelos | Vasco System";
        } elseif ($_GET["ruta"] === "zonas-comerciales") {
            $__tituloVentana = "Zonas comerciales | Vasco System";
        } elseif ($_GET["ruta"] === "grupos-marcas") {
            $__tituloVentana = "Grupos de marcas | Vasco System";
        } elseif ($_GET["ruta"] === "asignacion-grupos-marcas") {
            $__tituloVentana = "Asignación de grupos de marcas | Vasco System";
        } elseif ($_GET["ruta"] === "series-documentos") {
            $__tituloVentana = "Series de documentos | Vasco System";
        } elseif ($_GET["ruta"] === "categorias-modelos") {
            $__tituloVentana = "Clasificación de modelos | Vasco System";
        } elseif ($_GET["ruta"] === "categorias-subcategorias-modelos") {
            $__tituloVentana = "Categorías / subcategorías de modelos | Vasco System";
        } elseif ($_GET["ruta"] === "mapas-zonas") {
            $__tituloVentana = "Mapas de zonas | Vasco System";
        } elseif ($_GET["ruta"] === "linea-credito") {
            $__tituloVentana = "Línea de crédito | Vasco System";
        } elseif ($_GET["ruta"] === "estado-cuenta") {
            $__tituloVentana = "Estado de cuenta | Vasco System";
        } elseif ($_GET["ruta"] === "descuentos-compuestos") {
            $__tituloVentana = "Descuentos Compuestos ESSO | Vasco System";
        } elseif ($_GET["ruta"] === "inteligencia-comercial") {
            $__tituloVentana = "Inteligencia Comercial | Vasco System";
        } elseif ($_GET["ruta"] === "informe-semanal-vendedor") {
            $__tituloVentana = "Informe semanal vendedor | Vasco System";
        } elseif ($_GET["ruta"] === "recetas-modelo") {
            $__tituloVentana = "Recetas por modelo | Vasco System";
        } elseif ($_GET["ruta"] === "editar-receta-modelo") {
            $__tituloVentana = "Editor de receta | Vasco System";
        } elseif ($_GET["ruta"] === "gre-manual" || $_GET["ruta"] === "gre-manual-crear") {
            $__tituloVentana = "Guías de remisión manuales | Vasco System";
        } elseif ($_GET["ruta"] === "comprobantes-especiales" || $_GET["ruta"] === "comprobantes-especiales-crear") {
            $__tituloVentana = "Comprobantes especiales | Vasco System";
        } elseif ($_GET["ruta"] === "exportacion-config") {
            $__tituloVentana = "Exportación · Configuración | Vasco System";
        } elseif ($_GET["ruta"] === "codigos-producto-sunat") {
            $__tituloVentana = "Códigos producto SUNAT | Vasco System";
        } elseif ($_GET["ruta"] === "cuadre-ventas") {
            $__tituloVentana = "Cuadre de ventas del día | Vasco System";
        } elseif ($_GET["ruta"] === "regularizaciones-comerciales") {
            $__tituloVentana = "Regularizaciones comerciales | Vasco System";
        } elseif ($_GET["ruta"] === "helpdesk") {
            $__tituloVentana = "Helpdesk | Vasco System";
        } elseif ($_GET["ruta"] === "utilidades") {
            $__tituloVentana = "Utilidades | Vasco System";
        } elseif ($_GET["ruta"] === "sync-vasco") {
            $__tituloVentana = "Sincronización Vasco Online | Vasco System";
        } elseif ($_GET["ruta"] === "mp-reprocesos") {
            $__tituloVentana = "Reprocesos MP | Vasco System";
        } elseif ($_GET["ruta"] === "sublineas-mp") {
            $__tituloVentana = "Sublíneas MP | Vasco System";
        } elseif ($_GET["ruta"] === "mp-recetas") {
            $__tituloVentana = "MP en recetas | Vasco System";
        } elseif ($_GET["ruta"] === "seguimiento-recetas") {
            $__tituloVentana = "Seguimiento recetas | Vasco System";
        } elseif ($_GET["ruta"] === "ordenes-servicio-prod") {
            $__tituloVentana = "Órdenes de servicio | Vasco System";
        } elseif ($_GET["ruta"] === "crear-cierre-manual") {
            $__tituloVentana = "Crear cierre manual | Vasco System";
        } elseif ($_GET["ruta"] === "liquidaciones-servicio-prod") {
            $__tituloVentana = "Liquidaciones de servicios | Vasco System";
        } elseif ($_GET["ruta"] === "ver-nota-credito") {
            $__tituloVentana = "NC / ND | Vasco System";
        } elseif ($_GET["ruta"] === "notas-credito") {
            $__tituloVentana = "Nueva NC / ND | Vasco System";
        } elseif ($_GET["ruta"] === "editar-nota-credito") {
            $__tipoNotaTitulo = (isset($_GET["tipo"]) && $_GET["tipo"] === "S05") ? "ND" : "NC";
            $__docNotaTitulo = isset($_GET["documento"]) ? trim((string) $_GET["documento"]) : "";
            $__tituloVentana = $__docNotaTitulo !== ""
                ? "Editar " . $__tipoNotaTitulo . " " . $__docNotaTitulo . " | Vasco System"
                : "Editar " . $__tipoNotaTitulo . " | Vasco System";
        }
    }
    ?>

    <title><?php echo htmlspecialchars($__tituloVentana, ENT_QUOTES, "UTF-8"); ?></title>

    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

    <link rel="icon" href="vistas/img/plantilla/vascorp.png">

    <!--=====================================
  PLUGINS DE CSS
  ======================================-->

    <!-- Bootstrap 3.3.7 -->
    <link rel="stylesheet" href="vistas/bower_components/bootstrap/dist/css/bootstrap.min.css">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="vistas/bower_components/font-awesome/css/font-awesome.min.css">

    <!-- Ionicons -->
    <link rel="stylesheet" href="vistas/bower_components/Ionicons/css/ionicons.min.css">

    <!-- Theme style -->
    <link rel="stylesheet" href="vistas/dist/css/AdminLTE.css?v=<?php echo (rand()); ?>">

    <!-- AdminLTE Skins -->
    <link rel="stylesheet" href="vistas/dist/css/skins/_all-skins.min.css">

    <!-- Google Font -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700,300italic,400italic,600italic">

    <!-- DataTables -->
    <link rel="stylesheet" href="vistas/bower_components/datatables.net-bs/css/dataTables.bootstrap.min.css">
    <link rel="stylesheet" href="vistas/bower_components/datatables.net-bs/css/responsive.bootstrap.min.css">
    <link rel="stylesheet" href="vistas/bower_components/datatables.net-bs/css/fixedHeader.dataTables.min.css">

    <?php if (isset($_GET["ruta"]) && in_array($_GET["ruta"], ["pedidoscv", "pedidos-generados", "pedidos-aprobados", "pedidos-apt", "pedidos-confirmados", "pedidos-facturados"], true)) : ?>
    <link rel="stylesheet" href="vistas/css/pedidos-tablas-acciones.css?v=<?php echo rand(); ?>">
    <link rel="stylesheet" href="vistas/css/modal-facturar.css?v=7">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] === "pedidoscv") : ?>
    <link rel="stylesheet" href="vistas/css/pedidos-cv-listado.css?v=6">
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "dashboard-decisiones") : ?>
    <link rel="stylesheet" href="vistas/css/dashboard-decisiones.css?v=<?php echo rand(); ?>">
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "dashboard-cxc") : ?>
    <link rel="stylesheet" href="vistas/css/dashboard-cxc.css?v=31">
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "dashboard-gerencial") : ?>
    <link rel="stylesheet" href="vistas/css/dashboard-gerencial.css?v=19">
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "historial-credito") : ?>
    <link rel="stylesheet" href="vistas/css/dashboard-decisiones.css?v=<?php echo rand(); ?>">
    <link rel="stylesheet" href="vistas/css/historial-credito.css?v=<?php echo rand(); ?>">
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "linea-credito") : ?>
    <link rel="stylesheet" href="vistas/css/linea-credito.css?v=<?php echo rand(); ?>">
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "estado-cuenta") : ?>
    <link rel="stylesheet" href="vistas/css/estado-cuenta.css?v=11">
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "reportes-generales-v2") { ?>
    <link rel="stylesheet" href="vistas/css/reportes-generales-v2.css?v=9">
    <?php } ?>
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "series-documentos") : ?>
    <link rel="stylesheet" href="vistas/css/series-documentos.css?v=2">
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && in_array($_GET["ruta"], ["editar-nota-credito", "notas-credito"], true)) : ?>
    <link rel="stylesheet" href="vistas/css/editar-nota-credito.css?v=18">
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "ficha-gerencial-modelos") : ?>
    <link rel="stylesheet" href="vistas/css/ficha-gerencial-modelos.css?v=44">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && in_array($_GET["ruta"], array("proyeccion-comercial-modelos", "proyeccion-comercial-masiva", "proyeccion-comercial-factores"), true)) : ?>
    <link rel="stylesheet" href="vistas/bower_components/select2/dist/css/select2.min.css">
    <link rel="stylesheet" href="vistas/css/proyeccion-comercial-modelos.css?v=49">
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "categorias-modelos") : ?>
    <link rel="stylesheet" href="vistas/css/categorias-modelos.css?v=9">
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "resumen-gerencial-modelos") : ?>
    <link rel="stylesheet" href="vistas/css/resumen-gerencial-modelos.css?v=8">
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "comparacion-gerencial-modelos") : ?>
    <link rel="stylesheet" href="vistas/css/comparacion-gerencial-modelos.css?v=8">
    <?php endif; ?>

    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "sync-vasco") : ?>
    <link rel="stylesheet" href="vistas/css/vasco-online-sync.css?v=<?php echo rand(); ?>">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "rendicion-vasco-caja") : ?>
    <link rel="stylesheet" href="vistas/css/vasco-cobranzas-caja.css?v=<?php echo rand(); ?>">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "gestion-vasco-clientes") : ?>
    <link rel="stylesheet" href="vistas/css/vasco-gestion-cliente.css?v=<?php echo rand(); ?>">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "solicitudes-atencion-vasco") : ?>
    <link rel="stylesheet" href="vistas/css/vasco-solicitud-atencion.css?v=<?php echo rand(); ?>">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && ($_GET["ruta"] == "gre-manual" || $_GET["ruta"] == "gre-manual-crear")) : ?>
    <link rel="stylesheet" href="vistas/css/gre-manual.css?v=3">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "cuadre-ventas") : ?>
    <link rel="stylesheet" href="vistas/css/cuadre-ventas.css?v=46">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "informe-semanal-vendedor") : ?>
    <link rel="stylesheet" href="vistas/css/informe-semanal-vendedor.css?v=11">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "regularizaciones-comerciales") : ?>
    <link rel="stylesheet" href="vistas/css/regularizaciones-comerciales.css?v=3">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "helpdesk") : ?>
    <link rel="stylesheet" href="vistas/css/helpdesk.css?v=33">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "utilidades") : ?>
    <link rel="stylesheet" href="vistas/css/utilidades.css?v=24">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && ($_GET["ruta"] == "recetas-modelo" || $_GET["ruta"] == "editar-receta-modelo")) : ?>
    <link rel="stylesheet" href="vistas/css/recetas-modelo.css?v=3">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "crear-articulo") : ?>
    <link rel="stylesheet" href="vistas/css/crear-articulo.css?v=1">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "ficha-modelo") : ?>
    <link rel="stylesheet" href="vistas/css/ficha-modelo.css?v=<?php echo @filemtime("vistas/css/ficha-modelo.css"); ?>">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "mp-reprocesos") : ?>
    <link rel="stylesheet" href="vistas/css/mp-reprocesos.css?v=4">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "sublineas-mp") : ?>
    <link rel="stylesheet" href="vistas/css/sublineas-mp.css?v=9">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "mp-recetas") : ?>
    <link rel="stylesheet" href="vistas/css/mp-recetas.css?v=8">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "ver-cuentas") : ?>
    <link rel="stylesheet" href="vistas/css/ver-cuentas.css?v=4">
    <?php endif; ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "crear-pedidocv") : ?>
    <link rel="stylesheet" href="vistas/css/crear-pedidocv.css?v=21">
    <?php endif; ?>

    <!-- iCheck for checkboxes and radio inputs -->
    <link rel="stylesheet" href="vistas/plugins/iCheck/all.css">
    <!-- SELECT 2 -->
    <!-- <link rel="stylesheet" href="vistas/bower_components/select2/dist/css/select2.min.css"> -->

    <!-- SELECT bootstrap -->
    <link rel="stylesheet" href="vistas/bower_components/bootstrap-select/dist/css/bootstrap-select.min.css">

    <!-- Daterange picker -->
    <link rel="stylesheet" href="vistas/bower_components/bootstrap-daterangepicker/daterangepicker.css">

    <!-- Morris chart -->
    <link rel="stylesheet" href="vistas/bower_components/morris.js/morris.css">

    <!-- Toastr -->
    <link rel="stylesheet" href="vistas/bower_components/toastr/toastr.min.css">

    <!-- fullCalendar -->
    <link rel="stylesheet" href="vistas/bower_components/fullcalendar/dist/fullcalendar.min.css">
    <link rel="stylesheet" href="vistas/bower_components/fullcalendar/dist/fullcalendar.print.min.css" media="print">

    <!--=====================================
  PLUGINS DE JAVASCRIPT
  ======================================-->

    <!-- jQuery 3 -->
    <script src="vistas/bower_components/jquery/dist/jquery.min.js"></script>

    <!-- Bootstrap 3.3.7 -->
    <script src="vistas/bower_components/bootstrap/dist/js/bootstrap.min.js"></script>

    <!-- FastClick -->
    <script src="vistas/bower_components/fastclick/lib/fastclick.js"></script>

    <!-- AdminLTE App -->
    <script src="vistas/dist/js/adminlte.min.js"></script>

    <!-- DataTables -->
    <script src="vistas/bower_components/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="vistas/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>
    <script src="vistas/bower_components/datatables.net-bs/js/dataTables.responsive.min.js"></script>
    <script src="vistas/bower_components/datatables.net-bs/js/responsive.bootstrap.min.js"></script>
    <script src="vistas/bower_components/datatables.net-bs/js/dataTables.fixedHeader.min.js"></script>

    <!-- SweetAlert 2 -->
    <!-- Incluye SweetAlert2 -->
    <!-- <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script> -->

    <script src="vistas/plugins/sweetalert2/sweetalert2.all.js"></script>

    <!-- Select2 -->
    <!-- <script src="vistas/bower_components/select2/dist/js/select2.full.min.js"></script> -->

    <!-- By default SweetAlert2 doesn't support IE. To enable IE 11 support, include Promise polyfill:-->
    <!-- <script src="vistas/plugins/sweetalert2/core.js"></script> -->

    <!-- iCheck 1.0.1 -->
    <script src="vistas/plugins/iCheck/icheck.min.js"></script>

    <!-- InputMask -->
    <script src="vistas/plugins/input-mask/jquery.inputmask.js"></script>
    <script src="vistas/plugins/input-mask/jquery.inputmask.date.extensions.js"></script>
    <script src="vistas/plugins/input-mask/jquery.inputmask.extensions.js"></script>
    <script src="vistas/plugins/input-mask/jquery.mask.min.js"></script>

    <!-- bootstrap-select -->

    <script src="vistas/bower_components/bootstrap-select/dist/js/bootstrap-select.min.js"></script>

    <!-- jQuery Number -->
    <script src="vistas/plugins/jqueryNumber/jquerynumber.min.js"></script>

    <!-- daterangepicker http://www.daterangepicker.com/-->
    <script src="vistas/bower_components/moment/min/moment.min.js"></script>
    <script src="vistas/bower_components/bootstrap-daterangepicker/daterangepicker.js"></script>

    <!-- Morris.js charts http://morrisjs.github.io/morris.js/-->
    <script src="vistas/bower_components/raphael/raphael.min.js"></script>
    <script src="vistas/bower_components/morris.js/morris.min.js"></script>

    <!-- ChartJS http://www.chartjs.org/-->
    <script src="vistas/bower_components/Chart.js/Chart.js"></script>

    <!-- <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script> -->


    <!-- Libreria de suma datatable-->
    <script src="vistas/bower_components/sumas/sum().js"></script>

    <!-- Libreria de hora local -->
    <script src="vistas/bower_components/moment/locale/es.js"></script>

    <script src="vistas/bower_components/toastr/toastr.min.js"></script>

    <!-- fullCalendar -->
    <script src="vistas/bower_components/moment/moment.js"></script>
    <script src="vistas/bower_components/fullcalendar/dist/fullcalendar.min.js"></script>

    <!-- Material Preloader -->
    <!-- https://www.jqueryscript.net/loading/Google-Inbox-Style-Linear-Preloader-Plugin-with-jQuery-CSS3.html -->
    <script src="vistas/bower_components/material-preloader/material-preloader.js"></script>
    <!-- Notie Alert -->
    <!-- https://jaredreich.com/notie/ -->
    <!-- https://github.com/jaredreich/notie -->
    <script src="vistas/bower_components/notie/notie.min.js"></script>


    <style>
        .table thead,
        .table tfoot {
            background-color: #3c8dbc;
            color: white;
        }

        .azul {
            color: #0000FF;
        }

        .guinda {
            color: #8B0000;
        }

        .table>tbody>tr>th,
        .table>tfoot>tr>th,
        .table>thead>tr>td,
        .table>tbody>tr>td,
        .table>tfoot>tr>td {
            padding: 2px !important;
        }

        .table>thead>tr>th {
            padding: 5px !important;
        }

        @media (min-width: 1600px) {
            div.dataTables_wrapper div.dataTables_filter input {

                width: 500px;
                /* background-color:red; */
            }
        }

        @media (min-width: 1200px) and (max-width: 1600px) {
            div.dataTables_wrapper div.dataTables_filter input {

                width: 500px;
                /* background-color:red; */
            }
        }

        .btn-group .btn {
            margin-left: 20px !important;
        }

        .disable-div {
            pointer-events: none;
        }

        /* #areaChart {
            max-width: 1000px;
            margin: auto;
        }

        .chartjs-render-monitor {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            font-weight: bold;
            color: #333;
        } */
    </style>
</head>

<!--=====================================
CUERPO DOCUMENTO
======================================-->

<body class="hold-transition skin-black sidebar-collapse sidebar-mini login-page">

    <?php

    if (isset($_SESSION["iniciarSesion"]) && $_SESSION["iniciarSesion"] == "ok") {

        echo '<div class="wrapper">';

        /*=============================================
    CABEZOTE
    =============================================*/

        include "modulos/cabezote.php";

        /*=============================================
    MENU
    =============================================*/

        include "modulos/menu.php";

        /*=============================================
    CONTENIDO
    =============================================*/

        if (isset($_GET["ruta"])) {

            if (
                $_GET["ruta"] == "inicio" ||
                $_GET["ruta"] == "inicio-gerencia" ||
                $_GET["ruta"] == "refrescar"
            ) {

                include "modulos/" . $_GET["ruta"] . ".php";
            } else if ($_GET["ruta"] == "dashboard-cobranzas") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "dashboard_cobranzas")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/dashboard-cobranzas.php";
                }
            } else if ($_GET["ruta"] == "dashboard-gerencial") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "dashboard_gerencial")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/dashboard-gerencial.php";
                }
            } else if ($_GET["ruta"] == "dashboard-cxc") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "dashboard_cxc")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/dashboard-cxc.php";
                }
            } else if ($_GET["ruta"] == "dashboard-decisiones") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "centro_decisiones")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/dashboard-decisiones.php";
                }
            } else if ($_GET["ruta"] == "historial-credito") {

                if (!function_exists("dcUsuarioPuedeVerHistorialCredito") || !dcUsuarioPuedeVerHistorialCredito()) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/historial-credito.php";
                }
            } else if ($_GET["ruta"] == "metas-vendedor") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "metas_vendedor")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/metas-vendedor.php";
                }
            } else if ($_GET["ruta"] == "metas-retos") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "metas_vendedor")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/metas-retos.php";
                }
            } else if ($_GET["ruta"] == "costos-mensuales-modelo") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "costos_modelo")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/costos-mensuales-modelo.php";
                }
            } else if ($_GET["ruta"] == "ficha-gerencial-modelos") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "ficha_modelos")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/ficha-gerencial-modelos.php";
                }
            } else if ($_GET["ruta"] == "proyeccion-comercial-modelos") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "proyeccion_comercial_modelos")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/proyeccion-comercial-modelos.php";
                }
            } else if ($_GET["ruta"] == "proyeccion-comercial-masiva") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "proyeccion_comercial_modelos")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/proyeccion-comercial-masiva.php";
                }
            } else if ($_GET["ruta"] == "proyeccion-comercial-factores") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "proyeccion_comercial_modelos")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/proyeccion-comercial-factores.php";
                }
            } else if ($_GET["ruta"] == "resumen-gerencial-modelos") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "ficha_modelos")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/resumen-gerencial-modelos.php";
                }
            } else if ($_GET["ruta"] == "comparacion-gerencial-modelos") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "ficha_modelos")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/comparacion-gerencial-modelos.php";
                }
            } else if ($_GET["ruta"] == "linea-credito") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "linea_credito")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/linea-credito.php";
                }
            } else if ($_GET["ruta"] == "descuentos-compuestos") {

                include "modulos/descuentos-compuestos/descuentos-compuestos.php";
            } else if ($_GET["ruta"] == "inteligencia-comercial") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "inteligencia_comercial")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/inteligencia-comercial/inteligencia-comercial.php";
                }
            } else if ($_GET["ruta"] == "informe-semanal-vendedor") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "informe_semanal_vendedor")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/informe-semanal-vendedor.php";
                }
            } else if ($_GET["ruta"] == "usuarios") {

                include "modulos/usuarios/" . $_GET["ruta"] . ".php";
            } else if ($_GET["ruta"] == "sync-vasco") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("vasco_online", "sincronizacion")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/vasco-online/sync-vasco.php";
                }
            } else if (
                $_GET["ruta"] == "backupDB" ||
                $_GET["ruta"] == "bkplista" ||
                $_GET["ruta"] == "movimientos" ||
                $_GET["ruta"] == "datos-dia" ||
                $_GET["ruta"] == "conexionjf"
            ) {

                include "modulos/backend/" . $_GET["ruta"] . ".php";
            } else if (
                $_GET["ruta"] == "m-produccion" ||
                $_GET["ruta"] == "m-ventas" ||
                $_GET["ruta"] == "mp-ingresos" ||
                $_GET["ruta"] == "mp-salidas"
            ) {

                include "modulos/movimientos/" . $_GET["ruta"] . ".php";
            } else if (
                $_GET["ruta"] == "articulos" ||
                $_GET["ruta"] == "marcas" ||
                $_GET["ruta"] == "colores" ||
                $_GET["ruta"] == "tipodocumentos" ||
                $_GET["ruta"] == "tipotrabajador" ||
                $_GET["ruta"] == "trabajador" ||
                $_GET["ruta"] == "trabajador2" ||
                $_GET["ruta"] == "operaciones" ||
                $_GET["ruta"] == "modelosjf" ||
                $_GET["ruta"] == "ficha-modelo" ||
                $_GET["ruta"] == "categorias-subcategorias-modelos" ||
                $_GET["ruta"] == "crear-articulo" ||
                $_GET["ruta"] == "sectores" ||
                $_GET["ruta"] == "paras" ||
                $_GET["ruta"] == "agencias" ||
                $_GET["ruta"] == "tipomovimientos" ||
                $_GET["ruta"] == "tipopagos" ||
                $_GET["ruta"] == "condicionesventa" ||
                $_GET["ruta"] == "unidadesmedida" ||
                $_GET["ruta"] == "bancos" ||
                $_GET["ruta"] == "vendedor" ||
                $_GET["ruta"] == "tabla-maestra" ||
                $_GET["ruta"] == "series-documentos"
            ) {

                if ($_GET["ruta"] == "series-documentos") {
                    if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "series_documentos")) {
                        denegarAccesoModulo();
                    } else {
                        include "modulos/maestros/" . $_GET["ruta"] . ".php";
                    }
                } elseif ($_GET["ruta"] == "ficha-modelo") {
                    include "modulos/maestros/ficha-modelo.php";
                } else {
                    include "modulos/maestros/" . $_GET["ruta"] . ".php";
                }
            } else if (
                $_GET["ruta"] == "materiaprima" ||
                $_GET["ruta"] == "materiaprima-test" ||
                $_GET["ruta"] == "notas-ingresos" ||
                $_GET["ruta"] == "crear-nota-ingreso" ||
                $_GET["ruta"] == "notas-salidas" ||
                $_GET["ruta"] == "crear-nota-salida" ||
                $_GET["ruta"] == "orden-compra" ||
                $_GET["ruta"] == "crear-orden-compra" ||
                $_GET["ruta"] == "editar-orden-compra" ||
                $_GET["ruta"] == "orden-servicio" ||
                $_GET["ruta"] == "crear-orden-servicio" ||
                $_GET["ruta"] == "proveedor" ||
                $_GET["ruta"] == "notas-ingresos-os" ||
                $_GET["ruta"] == "crear-nota-ingreso-os" ||
                $_GET["ruta"] == "kardex" ||
                $_GET["ruta"] == "mp-oc-pendiente" ||
                $_GET["ruta"] == "mp-os-pendiente" ||
                $_GET["ruta"] == "almacen-01" ||
                $_GET["ruta"] == "crear-cuadros-prod" ||
                $_GET["ruta"] == "crear-copas-prod" ||
                $_GET["ruta"] == "tabla-produccion" ||
                $_GET["ruta"] == "mp-reprocesos" ||
                $_GET["ruta"] == "sublineas-mp" ||
                $_GET["ruta"] == "mp-recetas"
            ) {
                // Manejar rutas según la configuración
                $tipoPaginacionMP = (defined('TIPO_PAGINACION_MATERIAPRIMA')) ? TIPO_PAGINACION_MATERIAPRIMA : "cliente";
                
                if ($_GET["ruta"] == "materiaprima") {
                    // Si está en modo "ambos", permitir acceso directo a materiaprima.php
                    // Si está en modo "servidor", redirigir a materiaprima-test.php
                    if ($tipoPaginacionMP === "servidor") {
                        include "modulos/materiaprima/materiaprima-test.php";
                    } else {
                        include "modulos/materiaprima/materiaprima.php";
                    }
                } elseif ($_GET["ruta"] == "materiaprima-test") {
                    // Solo permitir acceso a materiaprima-test si está en modo "servidor" o "ambos"
                    if ($tipoPaginacionMP === "servidor" || $tipoPaginacionMP === "ambos") {
                        include "modulos/materiaprima/materiaprima-test.php";
                    } else {
                        // Si está en modo "cliente", redirigir a materiaprima.php
                        include "modulos/materiaprima/materiaprima.php";
                    }
                } else {
                    include "modulos/materiaprima/" . $_GET["ruta"] . ".php";
                }
            } else if (
                $_GET["ruta"] == "ordencorte" ||
                $_GET["ruta"] == "crear-ordencorte" ||
                $_GET["ruta"] == "editar-ordencorte" ||
                $_GET["ruta"] == "editar-detalle-ordencorte" ||
                $_GET["ruta"] == "almacencorte" ||
                $_GET["ruta"] == "crear-almacencorte" ||
                $_GET["ruta"] == "editar-almacencorte" ||
                $_GET["ruta"] == "editar-almacencorte-lote" ||
                $_GET["ruta"] == "editar-consumo" ||
                $_GET["ruta"] == "editar-almacencorte-mp" ||
                $_GET["ruta"] == "consumo-telas" ||
                $_GET["ruta"] == "urgencias" ||
                $_GET["ruta"] == "urgenciasamp" ||
                $_GET["ruta"] == "en-cortes" ||
                $_GET["ruta"] == "en-taller" ||
                $_GET["ruta"] == "operacion-taller" ||
                $_GET["ruta"] == "asistencia" ||
                $_GET["ruta"] == "ingresos" ||
                $_GET["ruta"] == "crear-ingresos" ||
                $_GET["ruta"] == "crear-ingresos-multi" ||
                $_GET["ruta"] == "crear-segundas-multi" ||
                $_GET["ruta"] == "editar-ingreso" ||
                $_GET["ruta"] == "crear-segunda" ||
                $_GET["ruta"] == "editar-segunda" ||
                $_GET["ruta"] == "en-tallert" ||
                $_GET["ruta"] == "en-tallerp" ||
                $_GET["ruta"] == "marcar-taller" ||
                $_GET["ruta"] == "proyeccion-mp" ||
                $_GET["ruta"] == "produccion-trusas" ||
                $_GET["ruta"] == "produccion-brasier" ||
                $_GET["ruta"] == "produccion-vasco" ||
                $_GET["ruta"] == "quincena" ||
                $_GET["ruta"] == "eficiencia" ||
                $_GET["ruta"] == "eficiencia-global" ||
                $_GET["ruta"] == "pagos" ||
                $_GET["ruta"] == "servicios" ||
                $_GET["ruta"] == "crear-servicio" ||
                $_GET["ruta"] == "editar-servicio" ||
                $_GET["ruta"] == "cierres" ||
                $_GET["ruta"] == "crear-cierre" ||
                $_GET["ruta"] == "editar-cierre" ||
                $_GET["ruta"] == "precio-servicio" ||
                $_GET["ruta"] == "sublimados" ||
                $_GET["ruta"] == "salidas-varios" ||
                $_GET["ruta"] == "crear-salidas-varios" ||
                $_GET["ruta"] == "listar-documento" ||
                $_GET["ruta"] == "pago-servicio" ||
                $_GET["ruta"] == "seguimiento" ||
                $_GET["ruta"] == "enviados-taller" ||
                $_GET["ruta"] == "ajuste-taller" ||
                $_GET["ruta"] == "urgencias-produccion" ||
                $_GET["ruta"] == "urgencias-almacen" ||
                $_GET["ruta"] == "urgencias-corte" ||
                $_GET["ruta"] == "urgencias-plan" ||
                $_GET["ruta"] == "urgencias-maestro" ||
                $_GET["ruta"] == "transferencias-apt" ||
                $_GET["ruta"] == "crear-transferencias-apt" ||
                $_GET["ruta"] == "estampado" ||
                $_GET["ruta"] == "tampografia" ||
                $_GET["ruta"] == "prehormado" ||
                $_GET["ruta"] == "arreglos" ||
                $_GET["ruta"] == "crear-arreglos" ||
                $_GET["ruta"] == "cerrar-arreglos" ||
                $_GET["ruta"] == "en-talleres" ||
                $_GET["ruta"] == "modelo-color-taller" ||
                $_GET["ruta"] == "programacion-taller-semana" ||
                $_GET["ruta"] == "seguimiento-recetas" ||
                $_GET["ruta"] == "ordenes-servicio-prod" ||
                $_GET["ruta"] == "crear-cierre-manual" ||
                $_GET["ruta"] == "liquidaciones-servicio-prod"
            ) {

                include "modulos/produccion/" . $_GET["ruta"] . ".php";
            } else if (
                $_GET["ruta"] == "tarjetas" ||
                $_GET["ruta"] == "crear-tarjeta" ||
                $_GET["ruta"] == "editar-tarjeta" ||
                $_GET["ruta"] == "copiar-tarjeta" ||
                $_GET["ruta"] == "ficha-tecnica"
            ) {

                include "modulos/tarjetas/" . $_GET["ruta"] . ".php";
            } else if (
                $_GET["ruta"] == "recetas-modelo" ||
                $_GET["ruta"] == "editar-receta-modelo"
            ) {
                if (!isset($_SESSION["tarjetas"]) || (int) $_SESSION["tarjetas"] !== 1) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/recetas-modelo/" . $_GET["ruta"] . ".php";
                }
            } else if (
                $_GET["ruta"] == "categorias" ||
                $_GET["ruta"] == "productos" ||
                $_GET["ruta"] == "ventas" ||
                $_GET["ruta"] == "crear-venta" ||
                $_GET["ruta"] == "editar-venta"
            ) {

                include "modulos/curso/" . $_GET["ruta"] . ".php";
            } else if (
                $_GET["ruta"] == "contactos" ||
                $_GET["ruta"] == "mailbox" ||
                $_GET["ruta"] == "mensajes"
            ) {

                include "modulos/ticket/" . $_GET["ruta"] . ".php";
            } else if (
                $_GET["ruta"] == "pedidoscv" ||
                $_GET["ruta"] == "pedidos-generados" ||
                $_GET["ruta"] == "pedidos-aprobados" ||
                $_GET["ruta"] == "pedidos-apt" ||
                $_GET["ruta"] == "pedidos-confirmados" ||
                $_GET["ruta"] == "pedidos-facturados" ||
                $_GET["ruta"] == "clientes" ||
                $_GET["ruta"] == "grupos-empresariales" ||
                $_GET["ruta"] == "crear-pedidocv" ||
                $_GET["ruta"] == "escaneo-barcode-pedidocv" ||
                $_GET["ruta"] == "crear-facturascv" ||
                $_GET["ruta"] == "guias-remision" ||
                $_GET["ruta"] == "facturas" ||
                $_GET["ruta"] == "proformas" ||
                $_GET["ruta"] == "notas-credito" ||
                $_GET["ruta"] == "ver-nota-credito" ||
                $_GET["ruta"] == "editar-nota-credito" ||
                $_GET["ruta"] == "reportes-ventas" ||
                $_GET["ruta"] == "procesar-ce" ||
                $_GET["ruta"] == "boletas" ||
                $_GET["ruta"] == "errores" ||
                $_GET["ruta"] == "cuadre-caja"
            ) {


                include "modulos/facturacion/" . $_GET["ruta"] . ".php";
            } else if ($_GET["ruta"] == "gre-manual" || $_GET["ruta"] == "gre-manual-crear") {

                if (!class_exists("ControladorGreManual") || !ControladorGreManual::puedeUsar()) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/facturacion/" . $_GET["ruta"] . ".php";
                }
            } else if ($_GET["ruta"] == "comprobantes-especiales" || $_GET["ruta"] == "comprobantes-especiales-crear") {

                // También entra quien emite exportación (tipo y pestaña Exportación, docs/efact/EXPORTACION-diseno.md)
                $ceAccesoExportacion = class_exists("ControladorExportacion") && ControladorExportacion::puedeUsar();
                if (!$ceAccesoExportacion && (!class_exists("ControladorComprobantesEspeciales") || !ControladorComprobantesEspeciales::puedeUsar())) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/facturacion/" . $_GET["ruta"] . ".php";
                }
            } else if ($_GET["ruta"] == "exportacion-config") {

                if (!class_exists("ControladorExportacion") || !ControladorExportacion::puedeUsar()) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/facturacion/exportacion-config.php";
                }
            } else if ($_GET["ruta"] == "codigos-producto-sunat") {

                if (!class_exists("ControladorExportacion") || !ControladorExportacion::puedeUsar()) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/facturacion/codigos-producto-sunat.php";
                }
            } else if ($_GET["ruta"] == "categorias-comerciales") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "categorias_comerciales")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/facturacion/categorias-comerciales.php";
                }
            } else if ($_GET["ruta"] == "categorias-por-revisar") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "categorias_por_revisar")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/facturacion/categorias-por-revisar.php";
                }
            } else if ($_GET["ruta"] == "zonas-comerciales") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "zonas_comerciales")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/zonas-comerciales.php";
                }
            } else if ($_GET["ruta"] == "grupos-marcas") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "grupos_marcas")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/grupos-marcas.php";
                }
            } else if ($_GET["ruta"] == "asignacion-grupos-marcas") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "asignacion_grupos_marcas")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/asignacion-grupos-marcas.php";
                }
            } else if ($_GET["ruta"] == "categorias-modelos") {

                if (!isset($_SESSION["maestros"]) || (int) $_SESSION["maestros"] !== 1) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/categorias-modelos.php";
                }
            } else if ($_GET["ruta"] == "mapas-zonas") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("gestion_comercial", "zonas_comerciales")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/mapas-zonas.php";
                }
            } else if ($_GET["ruta"] == "rendicion-vasco-caja") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("vasco_online", "rendicion_cobranzas")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/cuentas-corrientes/rendicion-vasco-caja.php";
                }
            } else if ($_GET["ruta"] == "gestion-vasco-clientes") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("vasco_online", "gestion_clientes")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/cuentas-corrientes/gestion-vasco-clientes.php";
                }
            } else if ($_GET["ruta"] == "solicitudes-atencion-vasco") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("vasco_online", "solicitudes_atencion")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/cuentas-corrientes/solicitudes-atencion-vasco.php";
                }
            } else if ($_GET["ruta"] == "cuadre-ventas") {

                if (!function_exists("usuarioPuedeCuadreVentas") || !usuarioPuedeCuadreVentas("ver")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/cuentas-corrientes/cuadre-ventas.php";
                }
            } else if ($_GET["ruta"] == "regularizaciones-comerciales") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("vasco_online", "regularizaciones_comerciales")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/cuentas-corrientes/regularizaciones-comerciales.php";
                }
            } else if ($_GET["ruta"] == "helpdesk") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("ti", "helpdesk")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/ti/helpdesk.php";
                }
            } else if ($_GET["ruta"] == "utilidades") {

                if (!function_exists("usuarioPuedeVerModulo") || !usuarioPuedeVerModulo("utilidades", "utilidades")) {
                    denegarAccesoModulo();
                } else {
                    include "modulos/utilidades/utilidades.php";
                }
            } else if (
                $_GET["ruta"] == "cuentas" ||
                $_GET["ruta"] == "cuentas-test" ||
                $_GET["ruta"] == "modal-cuentas" ||
                $_GET["ruta"] == "ver-cuentas" ||
                $_GET["ruta"] == "ver-cuentas-consultar" ||
                $_GET["ruta"] == "envio-letras" ||
                $_GET["ruta"] == "editar-envio-letras" ||
                $_GET["ruta"] == "ver-envio-letras" ||
                $_GET["ruta"] == "abonos" ||
                $_GET["ruta"] == "cancelar-abonos" ||
                $_GET["ruta"] == "cuentas-pendientes" ||
                $_GET["ruta"] == "cuentas-canceladas" ||
                $_GET["ruta"] == "consultar-cuentas" ||
                $_GET["ruta"] == "estado-cuenta" ||
                $_GET["ruta"] == "reportes-generales" ||
                $_GET["ruta"] == "reportes-generales-v2" ||
                $_GET["ruta"] == "notificaciones" ||
                $_GET["ruta"] == "letras-plazo-protesto" ||
                $_GET["ruta"] == "credipagos"
            ) {
                // Manejar rutas según la configuración
                $tipoPaginacion = (defined('TIPO_PAGINACION_CUENTAS')) ? TIPO_PAGINACION_CUENTAS : "cliente";
                
                if ($_GET["ruta"] == "cuentas") {
                    // Si está en modo "ambos", permitir acceso directo a cuentas.php
                    // Si está en modo "servidor", redirigir a cuentas-test.php
                    if ($tipoPaginacion === "servidor") {
                        include "modulos/cuentas-corrientes/cuentas-test.php";
                    } else {
                        include "modulos/cuentas-corrientes/cuentas.php";
                    }
                } elseif ($_GET["ruta"] == "cuentas-test") {
                    // Solo permitir acceso a cuentas-test si está en modo "servidor" o "ambos"
                    if ($tipoPaginacion === "servidor" || $tipoPaginacion === "ambos") {
                        include "modulos/cuentas-corrientes/cuentas-test.php";
                    } else {
                        // Si está en modo "cliente", redirigir a cuentas.php
                        include "modulos/cuentas-corrientes/cuentas.php";
                    }
                } else {
                    include "modulos/cuentas-corrientes/" . $_GET["ruta"] . ".php";
                }
            } else if (
                $_GET["ruta"] == "detalleoperaciones" ||
                $_GET["ruta"] == "creardetalleoperaciones" ||
                $_GET["ruta"] == "editardetalleoperaciones"
            ) {

                include "modulos/operaciones/" . $_GET["ruta"] . ".php";
            } else if (
                $_GET["ruta"] == "centro-costos" ||
                $_GET["ruta"] == "gastos-caja" ||
                $_GET["ruta"] == "ingresos-caja" ||
                $_GET["ruta"] == "centro-costos-rsm" ||
                $_GET["ruta"] == "solicitud-caja" ||
                $_GET["ruta"] == "diario" ||
                $_GET["ruta"] == "diario-alerta" ||
                $_GET["ruta"] == "compras-reg" ||
                $_GET["ruta"] == "kardex-carga" ||
                $_GET["ruta"] == "validar-documento" ||
                $_GET["ruta"] == "costos-modelo" ||
                $_GET["ruta"] == "costos-versus"
            ) {

                include "modulos/costos/" . $_GET["ruta"] . ".php";
            } else if (
                $_GET["ruta"] == "equipos" ||
                $_GET["ruta"] == "calendario" ||
                $_GET["ruta"] == "mantenimiento"
            ) {

                include "modulos/mantenimiento/" . $_GET["ruta"] . ".php";
            } else if ($_GET["ruta"] == "linea-tiempo") {

                include "modulos/tiempo/" . $_GET["ruta"] . ".php";
            } else if (
                $_GET["ruta"] == "salir" ||
                $_GET["ruta"] == "reportes"
            ) {

                include "modulos/" . $_GET["ruta"] . ".php";
            } else if (
                $_GET["ruta"] == "leer-stock" ||
                $_GET["ruta"] == "cargas-automaticas"
            ) {

                include "reportes_excel/" . $_GET["ruta"] . ".php";
            } else {

                include "modulos/404.php";
            }
        } else {

            include "modulos/inicio.php";
        }

        /*=============================================
    FOOTER
    =============================================*/

        include "modulos/footer.php";

        echo '</div>';
    } else {

        include "modulos/login.php";
    }

    ?>


    <script src="vistas/js/plantilla.js"></script>
    <script src="vistas/js/usuarios.js"></script>
    <script src="vistas/js/categorias.js"></script>
    <script src="vistas/js/productos.js"></script>
    <script src="vistas/js/clientes.js"></script>
    <script src="vistas/js/grupos-empresariales.js"></script>
    <script src="vistas/js/categorias-comerciales.js?v=4"></script>
    <script src="vistas/js/categorias-por-revisar.js"></script>
    <script src="vistas/js/ventas.js"></script>
    <script src="vistas/js/reportes.js"></script>
    <script src="vistas/js/tipodocumento.js"></script>
    <script src="vistas/js/tipotrabajador.js"></script>

    <script src="vistas/js/articulos.js"></script>
    <script src="vistas/js/marcas.js"></script>
    <script src="vistas/js/colores.js"></script>
    <script src="vistas/js/materiaprima.js"></script>
    <script src="vistas/js/tarjetas.js"></script>
    <?php if (isset($_GET["ruta"]) && ($_GET["ruta"] == "recetas-modelo" || $_GET["ruta"] == "editar-receta-modelo")) { ?>
    <script src="vistas/js/recetas-modelo.js?v=73"></script>
    <?php } ?>
    <script src="vistas/js/movimientos.js"></script>
    <script src="vistas/js/ordencorte.js"></script>
    <script src="vistas/js/urgencias.js"></script>
    <script src="vistas/js/contactos.js"></script>
    <script src="vistas/js/mensajes.js"></script>
    <script src="vistas/js/pedidoscv.js?v=<?php echo rand(); ?>"></script>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "escaneo-barcode-pedidocv") : ?>
        <script src="vistas/js/escaneo-barcode-pedidocv-app.js?v=<?php echo rand(); ?>"></script>
        <script src="vistas/js/crear-pedidocv-barcode.js?v=<?php echo rand(); ?>"></script>
    <?php endif; ?>
    <script src="vistas/js/almacencorte.js"></script>
    <script src="vistas/js/operaciones.js"></script>
    <script src="vistas/js/trabajador.js"></script>
    <script src="vistas/js/modelos.js"></script>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "ficha-modelo") { ?>
    <script src="vistas/js/ficha-modelo.js?v=<?php echo @filemtime("vistas/js/ficha-modelo.js"); ?>"></script>
    <?php } ?>
    <script src="vistas/js/cortes.js"></script>
    <script src="vistas/js/talleres.js?v=<?php echo @filemtime(__DIR__ . "/js/talleres.js"); ?>"></script>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "crear-ingresos-multi") { ?>
    <script src="vistas/js/crear-ingresos-multi.js?v=<?php echo rand(); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "crear-segundas-multi") { ?>
    <script src="vistas/js/crear-segundas-multi.js?v=<?php echo rand(); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "dashboard-cobranzas") { ?>
    <script src="vistas/js/dashboard-cobranzas.js?v=31"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "dashboard-gerencial") { ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="vistas/js/dashboard-gerencial.js?v=23"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "dashboard-cxc") { ?>
    <script src="vistas/js/dashboard-cxc.js?v=20"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "dashboard-decisiones") { ?>
    <script src="vistas/js/dashboard-decisiones.js?v=26"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "historial-credito") { ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="vistas/js/dashboard-decisiones.js?v=26"></script>
    <script src="vistas/js/historial-credito.js?v=19"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "metas-vendedor") { ?>
    <script src="vistas/js/metas-vendedor.js?v=1"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "metas-retos") { ?>
    <script src="vistas/js/metas-retos.js?v=13"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "costos-mensuales-modelo") { ?>
    <script src="vistas/js/costos-modelo-mensual.js?v=2"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "ficha-gerencial-modelos") { ?>
    <script src="vistas/js/ficha-gerencial-modelos.js?v=49"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "proyeccion-comercial-modelos") { ?>
    <script src="vistas/bower_components/select2/dist/js/select2.full.min.js"></script>
    <script src="vistas/js/proyeccion-comercial-modelos.js?v=63"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "proyeccion-comercial-masiva") { ?>
    <script src="vistas/js/proyeccion-comercial-masiva.js?v=2"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "proyeccion-comercial-factores") { ?>
    <script src="vistas/js/proyeccion-comercial-factores.js?v=2"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "resumen-gerencial-modelos") { ?>
    <script src="vistas/js/resumen-gerencial-modelos.js?v=8"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "comparacion-gerencial-modelos") { ?>
    <script src="vistas/js/comparacion-gerencial-modelos.js?v=9"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "zonas-comerciales") { ?>
    <script src="vistas/js/zonas-comerciales.js?v=5"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "grupos-marcas") { ?>
    <script src="vistas/js/grupos-marcas.js?v=1"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "asignacion-grupos-marcas") { ?>
    <script src="vistas/js/asignacion-grupos-marcas.js?v=1"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "modelo-color-taller") { ?>
    <script src="vistas/js/modelo-color-taller.js?v=9"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "programacion-taller-semana") { ?>
    <script src="vistas/js/programacion-taller-semana.js?v=28"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "seguimiento-recetas") { ?>
    <script src="vistas/js/seguimiento-recetas.js?v=12"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "series-documentos") { ?>
    <script src="vistas/js/series-documentos.js?v=3"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "categorias-modelos") { ?>
    <script src="vistas/js/categorias-modelos.js?v=14"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "categorias-subcategorias-modelos") { ?>
    <script src="vistas/js/categorias-subcategorias-modelos.js?v=9"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "mapas-zonas") { ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="vistas/js/mapas-zonas.js?v=41"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "linea-credito") { ?>
    <script src="vistas/js/linea-credito.js?v=22"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "estado-cuenta") { ?>
    <script src="vistas/js/estado-cuenta.js?v=12"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "descuentos-compuestos") { ?>
    <script src="vistas/js/descuentos-compuestos.js?v=<?php echo rand(); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "inteligencia-comercial") { ?>
    <script src="vistas/js/inteligencia-comercial.js?v=24"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "informe-semanal-vendedor") { ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="vistas/js/informe-semanal-vendedor.js?v=11"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "sync-vasco") { ?>
    <script src="vistas/js/vasco-online-sync.js?v=<?php echo rand(); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "rendicion-vasco-caja") { ?>
    <script src="vistas/js/vasco-cobranzas-caja.js?v=<?php echo rand(); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "gestion-vasco-clientes") { ?>
    <script src="vistas/js/vasco-gestion-cliente.js?v=<?php echo rand(); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "solicitudes-atencion-vasco") { ?>
    <script src="vistas/js/vasco-solicitud-atencion.js?v=<?php echo rand(); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && ($_GET["ruta"] == "gre-manual" || $_GET["ruta"] == "gre-manual-crear")) { ?>
    <script src="vistas/js/gre-manual.js?v=15"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && ($_GET["ruta"] == "comprobantes-especiales" || $_GET["ruta"] == "comprobantes-especiales-crear") && ControladorComprobantesEspeciales::puedeUsar()) { ?>
    <script src="vistas/js/comprobantes-especiales.js?v=<?php echo @filemtime("vistas/js/comprobantes-especiales.js"); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "comprobantes-especiales-crear" && class_exists("ControladorExportacion") && ControladorExportacion::puedeUsar()) { ?>
    <script src="vistas/js/exportacion-crear.js?v=<?php echo @filemtime("vistas/js/exportacion-crear.js"); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "comprobantes-especiales-crear") { ?>
    <script src="vistas/js/ce-tipo-hash.js?v=<?php echo @filemtime("vistas/js/ce-tipo-hash.js"); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "exportacion-config") { ?>
    <script src="vistas/js/exportacion.js?v=<?php echo @filemtime("vistas/js/exportacion.js"); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "codigos-producto-sunat") { ?>
    <script src="vistas/js/codigos-producto-sunat.js?v=<?php echo @filemtime("vistas/js/codigos-producto-sunat.js"); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "comprobantes-especiales" && class_exists("ControladorExportacion") && ControladorExportacion::puedeUsar()) { ?>
    <script src="vistas/js/exportacion-emitir.js?v=<?php echo @filemtime("vistas/js/exportacion-emitir.js"); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && in_array($_GET["ruta"], ["pedidoscv", "pedidos-generados", "pedidos-aprobados", "pedidos-apt", "pedidos-confirmados", "pedidos-facturados", "crear-pedidocv"], true)) { ?>
    <script src="vistas/js/exportacion-pedidos.js?v=<?php echo @filemtime("vistas/js/exportacion-pedidos.js"); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "cuadre-ventas") { ?>
    <script src="vistas/js/cuadre-ventas.js?v=50"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "regularizaciones-comerciales") { ?>
    <script src="vistas/js/regularizaciones-comerciales.js?v=2"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "helpdesk") { ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="vistas/js/helpdesk.js?v=52"></script>
    <script src="vistas/js/helpdesk-indicadores.js?v=7"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "errores") { ?>
    <script src="vistas/js/errores-ventas.js?v=<?php echo @filemtime("vistas/js/errores-ventas.js"); ?>"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "utilidades") { ?>
    <script src="vistas/js/utilidades.js?v=32"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "reportes-generales-v2") { ?>
    <script src="vistas/js/reportes-generales-v2.js?v=16"></script>
    <?php } ?>
    <script src="vistas/js/sectores.js?v=6"></script>
    <script src="vistas/js/paras.js"></script>
    <script src="vistas/js/asistencias.js"></script>
    <script src="vistas/js/produccion.js"></script>
    <script src="vistas/js/agencias.js"></script>
    <script src="vistas/js/tipomovimientos.js"></script>
    <script src="vistas/js/tipopagos.js"></script>
    <script src="vistas/js/condicionesventa.js"></script>
    <script src="vistas/js/unidadesmedida.js"></script>
    <script src="vistas/js/servicios.js"></script>
    <?php if (isset($_GET["ruta"]) && ($_GET["ruta"] == "cierres" || $_GET["ruta"] == "crear-cierre-manual")) { ?>
    <script src="vistas/js/cierres-manuales.js?v=10"></script>
    <?php } ?>
    <script src="vistas/js/ordenes-servicio-prod.js?v=8"></script>
    <script src="vistas/js/liquidaciones-servicio-prod.js?v=3"></script>
    <script src="vistas/js/bancos.js"></script>
    <script src="vistas/js/cuentas.js?v=4"></script>
    <script src="vistas/js/vendedor.js"></script>
    <script>
        window.URL_BASE_IMPRESION_PROFORMA = "<?php echo obtenerUrlBaseImpresionProforma(); ?>";
        window.URL_BASE_IMPRESION_BOLFACT = "<?php echo obtenerUrlBaseImpresionBolfact(); ?>";
    </script>
    <script src="vistas/js/facturacion.js?v=22"></script>
    <script src="vistas/js/abonos.js"></script>
    <script src="vistas/js/cierres.js"></script>
    <script src="vistas/js/procedimientos.js"></script>
    <script src="vistas/js/salidas.js"></script>
    <script src="vistas/js/proveedor.js"></script>
    <script src="vistas/js/tablamaestra.js"></script>
    <script src="vistas/js/notas-ingresos.js"></script>
    <script src="vistas/js/notas-salidas.js"></script>
    <script src="vistas/js/orden-compra.js"></script>
    <script src="vistas/js/notas-ingresos-os.js"></script>
    <script src="vistas/js/orden-servicio.js"></script>
    <script src="vistas/js/mp-reprocesos.js?v=6"></script>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "sublineas-mp") { ?>
    <script src="vistas/js/sublineas-mp.js?v=11"></script>
    <?php } ?>
    <?php if (isset($_GET["ruta"]) && $_GET["ruta"] == "mp-recetas") { ?>
    <script src="vistas/js/mp-recetas.js?v=11"></script>
    <?php } ?>
    <script src="vistas/js/kardex.js"></script>
    <script src="vistas/js/produccion-mp.js"></script>
    <script src="vistas/js/costos.js"></script>
    <script src="vistas/js/gastoscaja.js"></script>
    <script src="vistas/js/ingresoscaja.js"></script>
    <script src="vistas/js/compras.js"></script>
    <script src="vistas/js/mantenimiento.js"></script>
    <script src="vistas/js/transferencia.js"></script>
    <script src="vistas/js/arreglos.js"></script>
    <script src="vistas/js/prehormado.js"></script>


    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Invocamos cada 5 segundos ;)
            const milisegundos = 300 * 1000;
            setInterval(function() {
                // No esperamos la respuesta de la petición porque no nos importa
                fetch("vistas/modulos/refrescar.php");
            }, milisegundos);
        });
    </script>

</body>

</html>