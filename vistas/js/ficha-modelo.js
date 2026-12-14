/* Ficha modelo unificada + elásticos (un modelo por color) */
(function ($) {
    var URL_SUNAT = "ajax/exportacion.ajax.php";
    var URL_MODELOS = "ajax/modelos.ajax.php";
    var modoElastico = false;

    function err(msg) {
        swal({ type: "warning", title: "Atención", text: msg });
    }

    function ok(msg) {
        swal({ type: "success", title: msg, timer: 1400, showConfirmButton: false });
    }

    function esMarcaElasticoTexto(txt) {
        return /ELASTIC/i.test(String(txt || ""));
    }

    function marcaSeleccionadaAlta() {
        var $opt = $("#nuevaMarca option:selected");
        return {
            id: $opt.val() || "",
            nombre: $opt.attr("data-marca") || $opt.text() || ""
        };
    }

    function pintarEfectivo(codigo, modo) {
        var $el = $("#fmEfectivoSunat");
        if (!$el.length) return;
        $el.removeClass("label-success label-warning label-default");
        if (modo === "vacio" || !codigo) {
            $el.addClass("label-default").text(modo === "vacio" ? "Vacío" : "—");
        } else if (modo === "override") {
            $el.addClass("label-warning").text(codigo);
        } else {
            $el.addClass("label-success").text(codigo);
        }
    }

    function coloresChips($wrap) {
        var lista = [];
        $wrap.find(".nuevaDescripcionColor").each(function () {
            lista.push({
                id: $(this).attr("idColor"),
                codigo: $(this).attr("codigoCO"),
                descripcion: $(this).attr("descripcion")
            });
        });
        return lista;
    }

    function actualizarPreviewElastico(base, nombreBase, colores, $ul, $btn) {
        $ul.empty();
        if (!base || !colores.length) {
            $ul.append("<li class='text-muted'>Elige código base y colores</li>");
            if ($btn) $btn.prop("disabled", true);
            return;
        }
        $.each(colores, function (i, c) {
            var cod = base + c.codigo;
            var nom = $.trim(nombreBase + " " + (c.descripcion || ""));
            $ul.append(
                "<li><b>" +
                    $("<div>").text(cod).html() +
                    "</b> — " +
                    $("<div>").text(nom).html() +
                    "</li>"
            );
        });
        if ($btn) $btn.prop("disabled", false);
    }

    function setModoElasticoAlta(on) {
        modoElastico = !!on;
        $("#fmWrapCodigoNormal").toggle(!on);
        $("#fmWrapNombreNormal").toggle(!on);
        $("#fmWrapCodigoBase").toggle(on);
        $("#fmWrapNombreBase").toggle(on);
        $("#fmPanelColoresElastico").toggle(on);
        $("#crearFamiliaElasticos").val(on ? "1" : "");
        var m = marcaSeleccionadaAlta();
        $("#nombreMarcaElastico").val(on ? m.nombre : "");

        $("#nuevoModelo").prop("required", !on);
        $("#nuevaDescripcion").prop("required", !on);
        $("#codigoBaseElastico").prop("required", on);
        $("#nombreBaseElastico").prop("required", on);

        if (on) {
            $("#nuevaUnidadMedida").val("MTR");
            $("#fmBtnGuardarPrincipal").html('<i class="fa fa-save"></i> Crear por color');
            if (!$("#nuevoTipo").val()) {
                $("#nuevoTipo").html(
                    "<option value='ELASTICO' selected>ELASTICO</option>" +
                        "<option value='SESGO'>SESGO</option>" +
                        "<option value='TIRANTE'>TIRANTE</option>" +
                        "<option value='CINTA'>CINTA</option>"
                );
            }
            refrescarPreviewAlta();
        } else {
            $("#fmBtnGuardarPrincipal").html('<i class="fa fa-save"></i> Guardar');
            if ($("#nuevaUnidadMedida").val() === "MTR") {
                $("#nuevaUnidadMedida").val("C62");
            }
        }
    }

    function refrescarPreviewAlta() {
        actualizarPreviewElastico(
            $.trim($("#codigoBaseElastico").val() || ""),
            $.trim($("#nombreBaseElastico").val() || ""),
            coloresChips($("#caColoresNuevosAlta")),
            $("#fmPreviewElasticos"),
            null
        );
        $("#listaColoresElasticos").val(JSON.stringify(coloresChips($("#caColoresNuevosAlta"))));
    }

    function refrescarPreviewEdit() {
        var base = $.trim($("#codigoBaseElasticoEdit").val() || "");
        var nombre = $.trim($("#nombreBaseElasticoVisible").val() || "");
        $("#nombreBaseElasticoEdit").val(nombre);
        var cols = coloresChips($("#caColoresNuevosFamilia"));
        $("#listaColoresElasticosEdit").val(JSON.stringify(cols));
        actualizarPreviewElastico(base, nombre, cols, $("#fmPreviewElasticosEdit"), $("#btnAgregarColoresElastico"));
        fmMarcarCatalogoElastico();
    }

    /** Marca en el catálogo los colores ya en la familia / seleccionados. */
    function fmMarcarCatalogoElastico() {
        if (!$("#fm-familia-elastico").length) return;
        var existentes = {};
        try {
            var raw = $("#caColoresExistentesFamilia").val();
            var arr = raw ? JSON.parse(raw) : [];
            $.each(arr, function (i, c) {
                if (c && c.cod_color != null) {
                    existentes[String(c.cod_color)] = true;
                }
            });
        } catch (e1) {}
        var seleccionados = {};
        $("#caColoresNuevosFamilia .nuevaDescripcionColor").each(function () {
            var cod = $(this).attr("codigoCO") || $(this).attr("idColor");
            if (cod != null) seleccionados[String(cod)] = true;
        });
        $("#fm-familia-elastico .tablaArticuloColores tbody button.recuperarBoton").each(function () {
            var $btn = $(this);
            var id = String($btn.attr("idColor"));
            $btn
                .attr("type", "button")
                .removeClass("btn-primary btn-default btn-success agregarColor btn-ya-tiene")
                .prop("disabled", false);
            if (existentes[id]) {
                $btn
                    .addClass("btn-success btn-ya-tiene")
                    .prop("disabled", true)
                    .attr("title", "Ya está en la familia")
                    .html('<i class="fa fa-check"></i>');
            } else if (seleccionados[id]) {
                $btn
                    .addClass("btn-default")
                    .attr("title", "Seleccionado — usa × en el chip para quitar")
                    .html('<i class="fa fa-check"></i>');
            } else {
                $btn
                    .addClass("btn-primary agregarColor")
                    .attr("title", "Agregar")
                    .html('<i class="fa fa-plus"></i>');
            }
        });
    }

    function validarCodigoDisponible(codigo, cb) {
        codigo = $.trim(codigo || "");
        var $input = $("#nuevoModelo");
        var $msg = $("#fmCodigoMsg");
        if (!$input.length || modoElastico) return;
        $input.removeClass("fm-codigo-ok fm-codigo-bad");
        $msg.removeClass("is-ok is-bad").text("");
        if (!codigo) {
            if (cb) cb(false);
            return;
        }
        $.post(URL_MODELOS, { existeModelo: codigo }, function (r) {
            if (r && r.existe) {
                $input.addClass("fm-codigo-bad");
                $msg.addClass("is-bad").text("Este código ya existe. Elige otro o ábrelo desde el listado.");
                if (cb) cb(false);
            } else {
                $input.addClass("fm-codigo-ok");
                $msg.addClass("is-ok").text("Código disponible");
                if (cb) cb(true);
            }
        }, "json").fail(function () {
            if (cb) cb(true);
        });
    }

    function appendColorChip($wrap, idColor, cod, nom, emptySel) {
        $wrap.find(emptySel).remove();
        $wrap.append(
            '<span class="ca-chip ca-chip-nuevo">' +
                '<input type="hidden" class="nuevaDescripcionColor" idColor="' +
                idColor +
                '" codigoCO="' +
                cod +
                '" descripcion="' +
                $("<div>").text(nom).html().replace(/"/g, "&quot;") +
                '" value="' +
                cod +
                " - " +
                nom +
                '">' +
                "<strong>" +
                $("<div>").text(cod).html() +
                "</strong> " +
                $("<div>").text(nom).html() +
                '<button type="button" class="btn-quitar quitarColorElastico" title="Quitar"><i class="fa fa-times"></i></button>' +
                "</span>"
        );
    }

    $(function () {
        if (!$("#fmFichaModelo").length) return;

        if (window.fmFlash && window.fmFlash.titulo) {
            var flash = window.fmFlash;
            window.fmFlash = null;
            function goScroll() {
                if (!flash.scroll) return;
                var el = document.getElementById(flash.scroll);
                if (el) {
                    setTimeout(function () {
                        el.scrollIntoView({ behavior: "smooth", block: "start" });
                    }, 100);
                }
            }
            swal({
                type: flash.tipo || "info",
                title: flash.titulo,
                showConfirmButton: true,
                confirmButtonText: "Cerrar"
            }).then(goScroll);
        }

        function aMayus($el) {
            if (!$el.length) return;
            var v = $el.val();
            if (v) $el.val(String(v).toLocaleUpperCase("es-PE"));
        }
        $("#nuevoModelo, #nuevaDescripcion, #codigoBaseElastico, #nombreBaseElastico, #editarDescripcion").on(
            "blur input",
            function () {
                aMayus($(this));
            }
        );

        $(document).on("click", ".fm-btn-del-art", function () {
            var art = $(this).attr("data-articulo");
            var mod = $(this).attr("data-modelo");
            if (!art || !$("#fmFormEliminarArticulo").length) return;
            swal({
                type: "warning",
                title: "¿Eliminar artículo " + art + "?",
                text: "Se quita color×talla de este modelo.",
                showCancelButton: true,
                confirmButtonText: "Sí, eliminar",
                cancelButtonText: "Cancelar"
            }).then(function (r) {
                if (!r.value) return;
                $("#fmArticuloEliminar").val(art);
                $("#fmModeloArticulo").val(mod);
                $("#fmFormEliminarArticulo").submit();
            });
        });

        $("#fmFichaModelo").on("change", ".nuevaImagen", function () {
            var input = this;
            if (!input.files || !input.files[0]) return;
            if (input.files[0].size > 2000000) {
                err("La imagen supera 2MB.");
                $(input).val("");
                return;
            }
            var reader = new FileReader();
            reader.onload = function (e) {
                $(input).closest(".fm-foto").find(".previsualizar").attr("src", e.target.result);
            };
            reader.readAsDataURL(input.files[0]);
        });

        var timerCodigo = null;
        $("#nuevoModelo").on("blur change", function () {
            validarCodigoDisponible($(this).val());
        }).on("keyup", function () {
            clearTimeout(timerCodigo);
            var v = $(this).val();
            timerCodigo = setTimeout(function () {
                validarCodigoDisponible(v);
            }, 400);
        });

        $("#nuevaMarca").on("change", function () {
            var m = marcaSeleccionadaAlta();
            var elastico = esMarcaElasticoTexto(m.nombre);
            setModoElasticoAlta(elastico);
            if (elastico) {
                $("#nuevoTipo").html(
                    "<option value='ELASTICO' selected>ELASTICO</option>" +
                        "<option value='SESGO'>SESGO</option>" +
                        "<option value='TIRANTE'>TIRANTE</option>" +
                        "<option value='CINTA'>CINTA</option>"
                );
            }
        });

        $("#codigoBaseElastico, #nombreBaseElastico").on("keyup change", refrescarPreviewAlta);

        // Colores en alta elástico / familia (aparte del flujo ropa de modelos.js)
        $(document).on("click", "#fmPanelColoresElastico .agregarColor, #fm-familia-elastico .agregarColor", function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $btn = $(this);
            if ($btn.data("fmBusy") || $btn.prop("disabled") || $btn.hasClass("btn-ya-tiene")) return;
            $btn.attr("type", "button");
            var idColor = $btn.attr("idColor");
            // No permitir colores ya en familia
            try {
                var ya = JSON.parse($("#caColoresExistentesFamilia").val() || "[]");
                for (var i = 0; i < ya.length; i++) {
                    if (String(ya[i].cod_color) === String(idColor)) {
                        err("Ese color ya está en la familia.");
                        fmMarcarCatalogoElastico();
                        return;
                    }
                }
            } catch (e2) {}
            var $wrap = $("#fmPanelColoresElastico").is(":visible")
                ? $("#caColoresNuevosAlta")
                : $("#caColoresNuevosFamilia");
            $btn.data("fmBusy", 1);
            var datos = new FormData();
            datos.append("idColores", idColor);
            $.ajax({
                url: "ajax/colores.ajax.php",
                method: "POST",
                data: datos,
                cache: false,
                contentType: false,
                processData: false,
                dataType: "json",
                success: function (respuesta) {
                    appendColorChip(
                        $wrap,
                        idColor,
                        respuesta["cod_color"],
                        respuesta["nom_color"],
                        ".ca-empty-colores"
                    );
                    $btn.data("fmBusy", 0);
                    if ($("#fmPanelColoresElastico").is(":visible")) refrescarPreviewAlta();
                    else refrescarPreviewEdit();
                },
                error: function () {
                    $btn.data("fmBusy", 0);
                }
            });
        });

        $(document).on("click dblclick", "#fm-familia-elastico .tablaArticuloColores button, #fmPanelColoresElastico .tablaArticuloColores button", function (e) {
            e.preventDefault();
            $(this).attr("type", "button");
        });

        $(document).on("click", ".quitarColorElastico", function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $chip = $(this).closest(".ca-chip-nuevo");
            var id = $chip.find(".nuevaDescripcionColor").attr("idColor");
            $chip.remove();
            var $wrap = $("#caColoresNuevosAlta, #caColoresNuevosFamilia").filter(function () {
                return $(this).find(".nuevaDescripcionColor").length === 0;
            });
            $wrap.each(function () {
                if (!$(this).find(".ca-empty-colores").length) {
                    $(this).append('<span class="ca-empty ca-empty-colores">Elige del catálogo →</span>');
                }
            });
            refrescarPreviewAlta();
            refrescarPreviewEdit();
        });

        $("#fm-familia-elastico .tablaArticuloColores").on("draw.dt", function () {
            fmMarcarCatalogoElastico();
        });

        $("#nombreBaseElasticoVisible, #codigoBaseElasticoEdit").on("keyup change", refrescarPreviewEdit);

        $("#fmFormCrear").on("submit", function (e) {
            if (modoElastico) {
                var base = $.trim($("#codigoBaseElastico").val() || "");
                var nom = $.trim($("#nombreBaseElastico").val() || "");
                var cols = coloresChips($("#caColoresNuevosAlta"));
                $("#listaColoresElasticos").val(JSON.stringify(cols));
                $("#crearFamiliaElasticos").val("1");
                $("#nombreMarcaElastico").val(marcaSeleccionadaAlta().nombre);
                $("#nuevoModelo").val(base || "x");
                $("#nuevaDescripcion").val(nom || "x");
                if (!base || !nom || !cols.length) {
                    e.preventDefault();
                    err("Completa código base, nombre base y al menos un color.");
                    return false;
                }
                return true;
            }
            if ($("#nuevoModelo").hasClass("fm-codigo-bad")) {
                e.preventDefault();
                err("Ese código de modelo ya existe. Usa otro.");
                return false;
            }
        });

        $("#fmFormAgregarElastico").on("submit", function (e) {
            // Solo el botón principal puede enviar
            var $sub = $(document.activeElement);
            if ($sub.length && $sub.is("button") && $sub.attr("id") !== "btnAgregarColoresElastico") {
                e.preventDefault();
                return false;
            }
            refrescarPreviewEdit();
            var cols = coloresChips($("#caColoresNuevosFamilia"));
            if (!cols.length) {
                e.preventDefault();
                err("Elige al menos un color nuevo.");
                return false;
            }
        });

        if (window.location.hash === "#fm-variantes" || window.location.hash === "#fm-familia-elastico") {
            var id = window.location.hash.replace("#", "");
            var el = document.getElementById(id);
            if (el) {
                setTimeout(function () {
                    el.scrollIntoView({ behavior: "smooth", block: "start" });
                }, 200);
            }
        }

        var tiposPorMarca = {
            "1": ["BRASIER", "TRUSA", "TOP", "FAJA", "SEAMLESS"],
            "2": ["TRUSA", "BOXER V", "MEDIAS"],
            "3": ["GUAPITAS"],
            "4": ["SK"],
            "9": ["SESGO"]
        };
        $("#editarMarca").on("change", function () {
            var id = String($(this).val() || "");
            var actual = $("#editarTipo").val();
            var opts = tiposPorMarca[id] || [];
            var html = "<option value=''>Seleccionar tipo</option>";
            $.each(opts, function (i, t) {
                html += "<option value='" + t + "'" + (t === actual ? " selected" : "") + ">" + t + "</option>";
            });
            if (actual && opts.indexOf(actual) < 0) {
                html += "<option value='" + String(actual).replace(/'/g, "") + "' selected>" + actual + "</option>";
            }
            $("#editarTipo").html(html);
        });

        $("#fmCodSunat").on("change", function () {
            var $sel = $(this);
            if ($sel.is(":disabled")) return;
            var valor = $sel.val();
            if (valor === $sel.attr("data-original")) return;
            var modelo = $("#editarModelo").val() || $("#nuevoModelo").val();
            if (!modelo) {
                err("Modelo no definido.");
                return;
            }
            var payload = { accion: "guardar-codigo-sunat-modelo", modelo: modelo };
            if (valor === "recomendado") payload.modo = "recomendado";
            else if (valor === "vacio") payload.modo = "vacio";
            else if (valor.indexOf("cod:") === 0) {
                payload.modo = "override";
                payload.codigo = valor.substr(4);
            } else return;

            $sel.prop("disabled", true);
            $.post(URL_SUNAT, payload, function (r) {
                $sel.prop("disabled", false);
                if (!r || !r.ok) {
                    $sel.val($sel.attr("data-original"));
                    err((r && r.msg) || "No se pudo guardar el código SUNAT.");
                    return;
                }
                $sel.attr("data-original", valor);
                var fila = r.fila || {};
                pintarEfectivo(fila.efectivo || "", fila.modo || "recomendado");
                ok("Código SUNAT actualizado");
            }, "json").fail(function (xhr) {
                $sel.prop("disabled", false).val($sel.attr("data-original"));
                var m = "Error de comunicación.";
                try { m = JSON.parse(xhr.responseText).msg || m; } catch (e2) {}
                err(m);
            });
        });

        // Si al cargar ya hay marca elástica (p.ej. repost)
        if ($("#nuevaMarca").length && esMarcaElasticoTexto(marcaSeleccionadaAlta().nombre)) {
            setModoElasticoAlta(true);
        }
        if ($("#fmFormAgregarElastico").length) {
            refrescarPreviewEdit();
            setTimeout(fmMarcarCatalogoElastico, 400);
        }
    });
})(jQuery);
