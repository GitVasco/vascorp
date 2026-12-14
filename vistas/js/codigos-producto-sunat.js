/* Códigos producto SUNAT (cat. 25) — nacional y exportación. docs/efact/CATALOGO-25-diseno.md */
(function ($) {
    var URL = "ajax/exportacion.ajax.php";
    var tablaResumen, tablaModelos;
    var catalogo25 = {}, puedeEditar = false, tieneColumna = false;

    function esc(s) { return $("<div>").text(s == null ? "" : s).html().replace(/"/g, "&quot;").replace(/'/g, "&#39;"); }
    function err(msg) { swal({ type: "warning", title: "Atención", text: msg }); }
    function ok(msg) { swal({ type: "success", title: msg, timer: 1500, showConfirmButton: false }); }
    function ajaxErr(xhr) {
        var m = "Error de comunicación.";
        try { m = JSON.parse(xhr.responseText).msg || m; } catch (e) {}
        err(m);
    }
    function badgeEstadoModelo(v) {
        var e = String(v || "").toUpperCase();
        if (e === "ACTIVO") return "<span class='label label-success'>Activo</span>";
        if (e === "DESCONTINUADO") return "<span class='label label-warning'>Descontinuado</span>";
        return "<span class='label label-default'>" + esc(v || "—") + "</span>";
    }
    function labelCatalogo(codigo) {
        var c = String(codigo || "");
        if (!c) return "";
        return catalogo25[c] ? c + " — " + catalogo25[c] : c;
    }
    function valorSelectFila(r) {
        if (r.modo === "vacio") return "vacio";
        if (r.modo === "override" && r.cod_propio) return "cod:" + r.cod_propio;
        return "recomendado";
    }
    function grupoCodigo(codigo) {
        var c = String(codigo || "");
        if (!c) return "otro";
        if (c.indexOf("531023") === 0 || c.indexOf("531026") === 0) return "prenda";
        if (c.indexOf("111615") === 0 || c.indexOf("111621") === 0) return "mp";
        if (c.indexOf("551015") === 0) return "impreso";
        return "otro";
    }

    function labelGrupo(g) {
        if (g === "prenda") return "Prendas";
        if (g === "mp") return "Materia prima / mercería";
        if (g === "impreso") return "Impresos / catálogos";
        return "Otros";
    }

    function optionsSelect(r) {
        var v = valorSelectFila(r);
        var html = "<option value='recomendado'" + (v === "recomendado" ? " selected" : "") + ">Usar recomendado</option>";
        html += "<option value='vacio'" + (v === "vacio" ? " selected" : "") + ">No enviar</option>";
        var grupos = { prenda: [], mp: [], impreso: [], otro: [] };
        $.each(catalogo25, function (k) {
            var g = grupoCodigo(k);
            if (!grupos[g]) grupos[g] = [];
            grupos[g].push(k);
        });
        function opts(keys) {
            keys.sort();
            var h = "";
            $.each(keys, function (i, k) {
                var val = "cod:" + k;
                h += "<option value='" + val + "'" + (v === val ? " selected" : "") + ">" + esc(k + " — " + catalogo25[k]) + "</option>";
            });
            return h;
        }
        $.each(["prenda", "mp", "impreso", "otro"], function (i, g) {
            if (grupos[g] && grupos[g].length) {
                html += "<optgroup label='" + labelGrupo(g) + "'>" + opts(grupos[g]) + "</optgroup>";
            }
        });
        return html;
    }

    function pintarResumen(rows, total) {
        var ordenados = [], ultimo = "";
        $.each(rows || [], function (i, r) {
            var g = r.grupo || grupoCodigo(r.codigo);
            if (g !== ultimo) {
                    ordenados.push({
                    _sep: true,
                    codigo: "",
                    uso: r.grupo_label || labelGrupo(g),
                    modelos: "",
                    grupo: g
                });
                ultimo = g;
            }
            ordenados.push(r);
        });
        tablaResumen.clear().rows.add(ordenados).draw();
        $("#cpsTotalModelos").text(total != null ? ("· " + total + " modelo(s) activos/descontinuados") : "");
    }

    function iniciarResumen() {
        tablaResumen = $("#cpsTablaResumen").DataTable({
            ordering: false,
            autoWidth: false,
            paging: false,
            searching: false,
            info: false,
            language: { emptyTable: "Sin datos" },
            createdRow: function (row, data) {
                if (data && data._sep) {
                    $(row).addClass("cps-sep");
                    $("td", row).eq(0).attr("colspan", 3).nextAll().remove();
                    return;
                }
                var g = (data && data.grupo) ? data.grupo : grupoCodigo(data && data.codigo);
                $(row).addClass("cps-grupo-" + g);
            },
            columns: [
                { data: "codigo", className: "cps-nowrap", render: function (v, t, r) {
                    if (r && r._sep) return esc(r.uso);
                    return v ? "<b>" + esc(v) + "</b>" : "<span class='text-muted'>—</span>";
                } },
                { data: "uso", render: function (v, t, r) {
                    if (r && r._sep) return "";
                    var tip = r.nombre ? ' title="' + esc(r.nombre) + '"' : "";
                    return "<span" + tip + ">" + esc(v) + "</span>";
                } },
                { data: "modelos", className: "text-center", render: function (v, t, r) {
                    if (r && r._sep) return "";
                    var n = parseInt(v, 10) || 0;
                    if (!r.codigo && n > 0) return "<span class='label label-default'>" + n + "</span>";
                    if (n === 0) return "<span class='text-muted'>0</span>";
                    return "<b>" + n + "</b>";
                } }
            ]
        });
    }

    function leerFiltrosUrl() {
        var p = {};
        try {
            var q = new URLSearchParams(window.location.search || "");
            p.estado = q.get("estado") || "";
            p.tipo = q.get("tipo") || "";
            p.marca = q.get("marca") || "";
            p.sin = q.get("sin") === "1";
            p.override = q.get("override") === "1";
            p.q = q.get("q") || "";
        } catch (e) {
            p = { estado: "", tipo: "", marca: "", sin: false, override: false, q: "" };
        }
        return p;
    }

    function escribirFiltrosUrl() {
        if (!window.history || !history.replaceState) return;
        var params = new URLSearchParams();
        var estado = $("#cpsFiltroEstado").val() || "";
        var tipo = $("#cpsFiltroTipo").val() || "";
        var marca = $("#cpsFiltroMarca").val() || "";
        if (estado) params.set("estado", estado);
        if (tipo) params.set("tipo", tipo);
        if (marca) params.set("marca", marca);
        if ($("#cpsSoloSin").is(":checked")) params.set("sin", "1");
        if ($("#cpsSoloOverride").is(":checked")) params.set("override", "1");
        if (tablaModelos) {
            var q = $.trim(tablaModelos.search());
            if (q) params.set("q", q);
        }
        var qs = params.toString();
        var base = window.location.pathname || "";
        var next = qs ? (base + "?" + qs) : base;
        if (window.location.search !== (qs ? "?" + qs : "")) {
            history.replaceState(null, "", next);
        }
    }

    function llenarFiltros(datos) {
        var tipos = {}, marcas = {};
        $.each(datos || [], function (i, r) {
            if (r.tipo) tipos[r.tipo] = true;
            if (r.marca) marcas[r.marca] = true;
        });
        var prefs = leerFiltrosUrl();
        var optT = ["<option value=''>Todos</option>"];
        Object.keys(tipos).sort().forEach(function (t) { optT.push("<option value='" + esc(t) + "'>" + esc(t) + "</option>"); });
        var optM = ["<option value=''>Todas</option>"];
        Object.keys(marcas).sort().forEach(function (m) { optM.push("<option value='" + esc(m) + "'>" + esc(m) + "</option>"); });
        $("#cpsFiltroTipo").html(optT.join(""));
        $("#cpsFiltroMarca").html(optM.join(""));
        // Preferir URL; si no, conservar selección actual si sigue existiendo
        var aT = prefs.tipo || $("#cpsFiltroTipo").val();
        var aM = prefs.marca || $("#cpsFiltroMarca").val();
        if (aT && tipos[aT]) $("#cpsFiltroTipo").val(aT);
        if (aM && marcas[aM]) $("#cpsFiltroMarca").val(aM);
        if (prefs.estado) $("#cpsFiltroEstado").val(prefs.estado);
        $("#cpsSoloSin").prop("checked", !!prefs.sin);
        $("#cpsSoloOverride").prop("checked", !!prefs.override);
    }

    function iniciarModelos() {
        $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
            if (!tablaModelos || settings.nTable !== tablaModelos.table().node()) return true;
            var row = tablaModelos.row(dataIndex).data();
            if (!row) return true;
            var estado = $("#cpsFiltroEstado").val();
            var tipo = $("#cpsFiltroTipo").val();
            var marca = $("#cpsFiltroMarca").val();
            if (estado && String(row.estado || "").toUpperCase() !== estado) return false;
            if (tipo && String(row.tipo || "") !== tipo) return false;
            if (marca && String(row.marca || "") !== marca) return false;
            if ($("#cpsSoloSin").is(":checked") && String(row.sin_efectivo) !== "1") return false;
            if ($("#cpsSoloOverride").is(":checked") && row.modo !== "override" && row.modo !== "vacio") return false;
            return true;
        });

        tablaModelos = $("#cpsTablaModelos").DataTable({
            order: [[0, "asc"]],
            autoWidth: false,
            pageLength: 25,
            language: { emptyTable: "No hay modelos", search: "Buscar:", lengthMenu: "Mostrar _MENU_", info: "_TOTAL_ modelo(s)", paginate: { next: "Sig.", previous: "Ant." } },
            columns: [
                { data: "modelo", className: "cps-nowrap", render: function (v) { return "<b>" + esc(v) + "</b>"; } },
                { data: "nombre", render: function (v) { return esc(v); } },
                { data: "estado", className: "text-center", render: function (v, t) {
                    if (t !== "display") return String(v || "").toUpperCase();
                    return badgeEstadoModelo(v);
                } },
                { data: "tipo", className: "cps-nowrap", render: function (v) { return esc(v) || "<span class='text-muted'>—</span>"; } },
                { data: "recomendado", render: function (v, t, r) {
                    if (t !== "display") return (v || "") + " " + (r.recomendado_desc || "");
                    if (!v) return "<span class='text-muted'>Sin recomendado</span>";
                    var tip = r.recomendado_uso || r.recomendado_desc || "";
                    var nom = r.recomendado_desc || "";
                    // Una línea: código — nombre corto (detalle en title)
                    return "<span class='cps-cod-inline' title='" + esc(tip) + "'>" +
                        "<b>" + esc(v) + "</b>" +
                        (nom ? " <span class='text-muted'>— " + esc(nom) + "</span>" : "") +
                        "</span>";
                } },
                { data: null, orderable: false, render: function (r, t) {
                    if (t !== "display") return r.modo + " " + (r.cod_propio || "");
                    if (!puedeEditar || !tieneColumna) {
                        if (r.modo === "recomendado") return "<span class='text-muted'>Usar recomendado</span>";
                        if (r.modo === "vacio") return "<span class='text-warning'>No enviar</span>";
                        return esc(labelCatalogo(r.cod_propio));
                    }
                    return "<select class='form-control input-sm cps-cod-sel' data-modelo='" + esc(r.modelo) + "' data-original='" + esc(valorSelectFila(r)) + "'>" +
                        optionsSelect(r) + "</select>";
                } },
                { data: "efectivo", className: "cps-nowrap", render: function (v, t, r) {
                    if (t !== "display") return (v || "") + " " + (r.efectivo_desc || "");
                    if (!v) return "<span class='label label-default'>Vacío</span>";
                    var badge = r.modo === "override" ? "label-warning" : "label-success";
                    var tip = r.efectivo_uso || r.efectivo_desc || "";
                    return "<span class='label " + badge + "' title='" + esc(tip) + "'>" + esc(v) + "</span>";
                } }
            ]
        });

        $("#cpsFiltroEstado, #cpsFiltroTipo, #cpsFiltroMarca, #cpsSoloSin, #cpsSoloOverride").on("change", function () {
            escribirFiltrosUrl();
            tablaModelos.draw();
        });
        $("#cpsTablaModelos").on("search.dt", function () {
            escribirFiltrosUrl();
        });

        $("#cpsTablaModelos").on("change", ".cps-cod-sel", function () {
            var $sel = $(this);
            var valor = $sel.val();
            if (valor === $sel.attr("data-original")) return;
            var payload = { accion: "guardar-codigo-sunat-modelo", modelo: $sel.attr("data-modelo") };
            if (valor === "recomendado") payload.modo = "recomendado";
            else if (valor === "vacio") payload.modo = "vacio";
            else if (valor.indexOf("cod:") === 0) {
                payload.modo = "override";
                payload.codigo = valor.substr(4);
            } else return;
            $sel.prop("disabled", true).removeClass("cps-ok cps-error");
            $.post(URL, payload, function (r) {
                var fila = tablaModelos.row($sel.closest("tr"));
                if (r.fila) fila.data(r.fila);
                $sel.prop("disabled", false);
                fila.invalidate().draw(false);
                var $nuevo = $(fila.node()).find(".cps-cod-sel");
                $nuevo.addClass("cps-ok");
                setTimeout(function () { $nuevo.removeClass("cps-ok"); }, 1200);
                if (r.resumen) pintarResumen(r.resumen, r.total_modelos);
            }, "json").fail(function (xhr) {
                $sel.val($sel.attr("data-original")).prop("disabled", false).addClass("cps-error");
                ajaxErr(xhr);
            });
        });

        $("#cpsExcel").on("click", function () {
            var params = new URLSearchParams();
            var estado = $("#cpsFiltroEstado").val() || "";
            var tipo = $("#cpsFiltroTipo").val() || "";
            var marca = $("#cpsFiltroMarca").val() || "";
            var q = tablaModelos ? String(tablaModelos.search() || "").trim() : "";
            if (estado) params.set("estado", estado);
            if (tipo) params.set("tipo", tipo);
            if (marca) params.set("marca", marca);
            if ($("#cpsSoloSin").is(":checked")) params.set("sin", "1");
            if ($("#cpsSoloOverride").is(":checked")) params.set("override", "1");
            if (q) params.set("q", q);
            var qs = params.toString();
            window.location = "vistas/reportes_excel/rpt_codigos_producto_sunat.php" + (qs ? "?" + qs : "");
        });

        $("#cpsAplicarRec").on("click", function () {
            if (!puedeEditar || !tieneColumna) {
                err(!tieneColumna
                    ? "Ejecute primero docs/sql/catalogo25-fase1-modelo.sql"
                    : "Sin permiso para editar códigos de modelo.");
                return;
            }
            var modelos = [];
            var conOverride = 0;
            tablaModelos.rows({ search: "applied" }).every(function () {
                var d = this.data();
                if (!d || !d.modelo) return;
                // No incluir los puestos a mano ni «No enviar»
                if (d.modo === "override" || d.modo === "vacio") {
                    conOverride++;
                    return;
                }
                modelos.push(d.modelo);
            });
            if (!modelos.length && !conOverride) {
                err("No hay modelos en el filtro actual.");
                return;
            }
            if (!modelos.length) {
                err("En este filtro solo hay códigos a mano / «No enviar»; no se modifica nada.");
                return;
            }
            var aviso = "Se confirma «Usar recomendado» en " + modelos.length + " modelo(s).";
            if (conOverride) {
                aviso += " Los " + conOverride + " que ya tienen código a mano o «No enviar» no se tocan.";
            }
            swal({
                title: "¿Confirmar recomendado?",
                text: aviso,
                type: "info",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                confirmButtonText: "Sí, confirmar",
                cancelButtonText: "Cancelar"
            }).then(function () {
                $.post(URL, { accion: "aplicar-recomendado-modelos", modelos: modelos }, function (r) {
                    var msg = "Confirmados: " + (r.actualizados || 0);
                    if (r.omitidos) msg += " · omitidos (a mano): " + r.omitidos;
                    ok(msg);
                    cargarModelos();
                }, "json").fail(ajaxErr);
            }, function () {});
        });
    }

    function cargarModelos() {
        $.getJSON(URL, { accion: "modelos-codigo-sunat" }, function (r) {
            catalogo25 = r.catalogo || {};
            puedeEditar = !!r.puede_editar;
            tieneColumna = !!r.tiene_columna;
            var envioOn = !!r.enviar_cat25;
            $("#cpsEnvioOff").toggle(!envioOn);
            $("#cpsEnvioOn").toggle(envioOn);
            $("#cpsSinColumna").toggle(!tieneColumna);
            if (!puedeEditar) {
                $("#cpsModelosAyuda").text("Solo lectura: para editar se necesita el permiso de precios de modelos (ficha_modelos → precios).");
                $("#cpsAplicarRec").prop("disabled", true);
            } else {
                $("#cpsAplicarRec").prop("disabled", !tieneColumna);
            }
            llenarFiltros(r.datos);
            pintarResumen(r.resumen, r.total_modelos);
            var prefs = leerFiltrosUrl();
            tablaModelos.clear().rows.add(r.datos || []);
            if (prefs.q) tablaModelos.search(prefs.q);
            tablaModelos.draw();
            escribirFiltrosUrl();
        }).fail(ajaxErr);
    }

    $(function () {
        if (!$("#cpsSunat").length) return;
        iniciarResumen();
        iniciarModelos();
        cargarModelos();
        $(window).on("resize", function () {
            tablaModelos.columns.adjust();
            tablaResumen.columns.adjust();
        });
    });
})(jQuery);
