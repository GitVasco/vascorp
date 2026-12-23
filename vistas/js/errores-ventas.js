(function () {
    var URL_AJAX = "ajax/errores-ventas.ajax.php";
    var PROBLEMAS_ADVERTENCIA = { NC_SIN: true };
    var tabla = null;
    var etiquetas = {};

    var idioma = {
        sProcessing: "Procesando...",
        sLengthMenu: "Mostrar _MENU_ registros",
        sZeroRecords: "Sin descuadres para este filtro",
        sEmptyTable: "Sin descuadres en el periodo",
        sInfo: "Mostrando _START_ a _END_ de _TOTAL_",
        sInfoEmpty: "Mostrando 0 a 0 de 0",
        sInfoFiltered: "(filtrado de _MAX_)",
        sSearch: "Buscar:",
        sLoadingRecords: "Cargando...",
        oPaginate: { sFirst: "Primero", sLast: "Último", sNext: "Siguiente", sPrevious: "Anterior" },
    };

    function esc(texto) {
        return $("<div>").text(texto == null ? "" : String(texto)).html();
    }

    function monto(valor) {
        if (valor === null || valor === undefined) {
            return '<span class="text-muted">—</span>';
        }
        return Number(valor).toLocaleString("es-PE", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function badgeProblema(codigo) {
        var clase = PROBLEMAS_ADVERTENCIA[codigo] ? "label-warning" : "label-danger";
        return '<span class="label ' + clase + '" style="display:inline-block;margin:1px 0;">' + esc(etiquetas[codigo] || codigo) + "</span>";
    }

    function periodo() {
        return { anio: $("#erAnio").val(), mes: $("#erMes").val() };
    }

    function iniciarTabla() {
        tabla = $(".tablaErroresVentas").DataTable({
            data: [],
            deferRender: true,
            responsive: true,
            order: [[0, "desc"]],
            pageLength: 40,
            lengthMenu: [
                [40, 80, 120, -1],
                [40, 80, 120, "Todos"],
            ],
            language: idioma,
            columns: [
                { data: "fecha" },
                { data: "tipo_nombre" },
                { data: "documento", render: function (d) { return "<b>" + esc(d) + "</b>"; } },
                {
                    data: "cliente",
                    render: function (d, t, fila) {
                        return esc(d) + (fila.cliente_nombre ? '<br><small class="text-muted">' + esc(fila.cliente_nombre) + "</small>" : "");
                    },
                },
                { data: "neto", className: "text-right", render: monto },
                { data: "igv", className: "text-right", render: monto },
                { data: "total", className: "text-right", render: function (d) { return "<b>" + monto(d) + "</b>"; } },
                { data: "total_mov", className: "text-right", render: monto },
                { data: "cuenta", className: "text-right", render: monto },
                { data: "origen_cuenta", render: function (d) { return esc(d); } },
                {
                    data: "diferencia_cuenta",
                    className: "text-right",
                    render: function (d, t) {
                        if (t !== "display") {
                            return d === null ? "" : d;
                        }
                        if (d === null) {
                            return "";
                        }
                        return Math.abs(d) < 0.1 ? monto(d) : '<span class="text-red"><b>' + monto(d) + "</b></span>";
                    },
                },
                {
                    data: "problemas",
                    render: function (d, t) {
                        if (t !== "display") {
                            return d.map(function (c) { return etiquetas[c] || c; }).join(" ");
                        }
                        return d.map(badgeProblema).join("<br>");
                    },
                },
                {
                    data: "estado",
                    render: function (d) {
                        var clase = d === "ENVIADO" ? "label-success" : "label-warning";
                        return '<span class="label ' + clase + '">' + esc(d) + "</span>";
                    },
                },
                { data: "usuario", render: function (d) { return esc(d); } },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    render: function (d, t, fila) {
                        if (!fila.puede_corregir) {
                            return "";
                        }
                        return (
                            '<button type="button" class="btn btn-xs btn-success erBtnCorregir" title="Recalcular la venta desde movimientos y ajustar la cuenta"' +
                            ' data-tipo="' + esc(fila.tipo) + '" data-documento="' + esc(fila.documento) + '">' +
                            '<i class="fa fa-wrench"></i></button>'
                        );
                    },
                },
            ],
        });

        $.fn.dataTable.ext.search.push(function (settings, datos, indice, fila) {
            if (settings.nTable !== tabla.table().node()) {
                return true;
            }
            var problema = $("#erFiltroProblema").val();
            var tipo = $("#erFiltroTipo").val();
            if (problema && fila.problemas.indexOf(problema) === -1) {
                return false;
            }
            if (tipo && fila.tipo_nombre !== tipo) {
                return false;
            }
            return true;
        });
    }

    function pintarFiltroProblemas(conteo) {
        var $sel = $("#erFiltroProblema");
        var actual = $sel.val();
        $sel.find("option:not(:first)").remove();
        Object.keys(etiquetas).forEach(function (codigo) {
            var n = conteo[codigo] || 0;
            if (n > 0) {
                $sel.append($("<option>").val(codigo).text(etiquetas[codigo] + " (" + n + ")"));
            }
        });
        $sel.val($sel.find('option[value="' + actual + '"]').length ? actual : "");
    }

    function cargarDescuadres() {
        $("#erKpiRevisados, #erKpiDescuadres, #erKpiNc").html('<i class="fa fa-spinner fa-spin"></i>');
        $("#erBadgeDescuadres").text("");
        tabla.clear().draw();
        $(".tablaErroresVentas").closest(".dataTables_wrapper").find(".dataTables_empty").text("Revisando periodo...");

        return $.post(URL_AJAX, $.extend({ accion: "descuadres" }, periodo()), null, "json")
            .done(function (r) {
                if (!r || !r.ok) {
                    toastr.error((r && r.mensaje) || "No se pudo revisar el periodo");
                    return;
                }
                etiquetas = r.etiquetas || {};
                var nc = r.conteo.NC_SIN || 0;
                var descuadres = r.filas.filter(function (f) {
                    return f.problemas.some(function (p) { return !PROBLEMAS_ADVERTENCIA[p]; });
                }).length;

                $("#erKpiRevisados").text(Number(r.revisados).toLocaleString("es-PE"));
                $("#erKpiDescuadres").text(descuadres);
                $("#erKpiNc").text(nc);
                $("#erBadgeDescuadres").text(r.filas.length || "");
                $("#erAvisoMov").toggle(!r.con_movimientos);
                $("#erNotaLetras").text(
                    r.letras_cuadradas > 0 ? r.letras_cuadradas + " documento(s) pasados a letras cuadran correctamente." : ""
                );

                pintarFiltroProblemas(r.conteo);
                tabla.rows.add(r.filas).draw();
            })
            .fail(function () {
                toastr.error("Error al consultar descuadres");
                $("#erKpiRevisados, #erKpiDescuadres, #erKpiNc").text("–");
            });
    }

    function pintarCorrelativos(r) {
        var $cont = $("#erCorrelativos").empty();
        if (!r.series.length) {
            $cont.html('<div class="col-xs-12"><p class="text-muted">No hay documentos en el periodo.</p></div>');
            return;
        }

        var grupos = {};
        r.series.forEach(function (s) {
            (grupos[s.tipo_nombre] = grupos[s.tipo_nombre] || []).push(s);
        });

        Object.keys(grupos).forEach(function (nombre) {
            var html = '<div class="col-md-6 col-lg-3"><div class="box box-solid box-default"><div class="box-header with-border"><h3 class="box-title">' + esc(nombre) + "</h3></div><div class=\"box-body\">";

            grupos[nombre].forEach(function (s) {
                var estado = s.aviso
                    ? '<span class="label label-default">' + esc(s.aviso) + "</span>"
                    : s.faltantes > 0
                        ? '<span class="label label-danger">' + s.faltantes + " faltante(s)</span>"
                        : '<span class="label label-success">Completo</span>';

                html += '<div style="margin-bottom:12px;">';
                html += "<strong>" + esc(s.serie) + "</strong> " + estado;
                html += '<br><small class="text-muted">Del ' + s.primero + " al " + s.ultimo + " · " + s.emitidos + " emitidos";
                if (s.anterior !== null && s.anterior + 1 < s.primero) {
                    html += " · último anterior: " + s.anterior;
                }
                html += "</small>";

                if (s.rangos.length) {
                    html += '<div style="margin-top:4px;">';
                    s.rangos.forEach(function (rg) {
                        var texto = rg.desde === rg.hasta ? rg.desde : rg.desde + " – " + rg.hasta + " (" + rg.cantidad + ")";
                        html += '<span class="label label-danger" style="display:inline-block;margin:2px;">' + texto + "</span>";
                    });
                    html += "</div>";
                }
                html += "</div>";
            });

            html += "</div></div></div>";
            $cont.append(html);
        });
    }

    function cargarCorrelativos() {
        $("#erKpiCorrelativos").html('<i class="fa fa-spinner fa-spin"></i>');
        $("#erBadgeCorrelativos").text("");
        $("#erCorrelativos").html('<div class="col-xs-12"><p class="text-muted"><i class="fa fa-spinner fa-spin"></i> Revisando correlativos...</p></div>');

        return $.post(URL_AJAX, $.extend({ accion: "correlativos" }, periodo()), null, "json")
            .done(function (r) {
                if (!r || !r.ok) {
                    toastr.error((r && r.mensaje) || "No se pudo revisar correlativos");
                    return;
                }
                $("#erKpiCorrelativos").text(r.total_faltantes);
                $("#erBadgeCorrelativos").text(r.total_faltantes || "");
                pintarCorrelativos(r);
            })
            .fail(function () {
                toastr.error("Error al consultar correlativos");
                $("#erKpiCorrelativos").text("–");
            });
    }

    function consultar() {
        var $btn = $("#erConsultar").prop("disabled", true);
        $.when(cargarDescuadres(), cargarCorrelativos()).always(function () {
            $btn.prop("disabled", false);
        });
    }

    function corregir(tipo, documento) {
        swal({
            type: "warning",
            title: "¿Corregir " + documento + "?",
            html:
                "Se recalcularán neto, IGV y total desde los movimientos del documento " +
                "y se ajustará el cargo en cuenta corriente (manteniendo lo ya abonado).<br><br>" +
                "<small>Si el comprobante ya fue enviado a SUNAT, el cambio solo afecta al sistema.</small>",
            showCancelButton: true,
            confirmButtonText: "Sí, corregir",
            cancelButtonText: "Cancelar",
        }).then(function (res) {
            if (!res.value) {
                return;
            }
            $.post(URL_AJAX, { accion: "corregir", tipo: tipo, documento: documento }, null, "json")
                .done(function (r) {
                    if (r && r.ok) {
                        toastr.success(r.mensaje);
                        cargarDescuadres();
                    } else {
                        toastr.error((r && r.mensaje) || "No se pudo corregir");
                    }
                })
                .fail(function () {
                    toastr.error("Error al corregir");
                });
        });
    }

    $(function () {
        if (!$(".tablaErroresVentas").length) {
            return;
        }

        var guardado = JSON.parse(localStorage.getItem("erroresPeriodo") || "null");
        if (guardado) {
            if ($('#erAnio option[value="' + guardado.anio + '"]').length) {
                $("#erAnio").val(guardado.anio);
            }
            $("#erMes").val(guardado.mes);
        }

        iniciarTabla();

        $("#erConsultar").on("click", function () {
            localStorage.setItem("erroresPeriodo", JSON.stringify(periodo()));
            consultar();
        });

        $("#erFiltroProblema, #erFiltroTipo").on("change", function () {
            tabla.draw();
        });

        $(".tablaErroresVentas").on("click", ".erBtnCorregir", function () {
            corregir($(this).data("tipo"), $(this).data("documento"));
        });

        $('a[href="#erTabDescuadres"]').on("shown.bs.tab", function () {
            tabla.columns.adjust().responsive.recalc();
        });

        consultar();
    });
})();
