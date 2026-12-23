@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Reportes
            <small>{{ $title }}</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Informe por Subperíodo</h3>
            </div>

            <div class="box-body">
                <div class="form-horizontal">
                    <div class="form-group">
                        <label for="cboPeriodosEvaluacion" class="col-sm-2 control-label">Subperíodo:</label>
                        <div class="col-sm-10">
                            <select class="form-control fuente9" id="cboPeriodosEvaluacion">
                                <option value="0">Seleccione...</option>
                                @if (!empty($subperiodos))
                                    @foreach ($subperiodos as $subperiodo)
                                        <option value="{{ $subperiodo['id_periodo_evaluacion'] }}">
                                            {{ $subperiodo['pe_nombre'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="cboAsignaturas" class="col-sm-2 control-label">Asignatura:</label>
                        <div class="col-sm-10">
                            <select class="form-control fuente9" id="cboAsignaturas">
                                <option value="0">Seleccione...</option>
                                @if (!empty($asignaturas))
                                    @foreach ($asignaturas as $asig)
                                        <option value="{{ $asig['id_asignatura'] }}*{{ $asig['id_paralelo'] }}">
                                            {{ $asig['as_nombre'] }} - {{ $asig['cu_nombre'] }} {{ $asig['pa_nombre'] }} -
                                            {{ $asig['es_figura'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>
                </div>

                <div id="pag_nomina_estudiantes" style="margin-top: 15px;">
                    <form id="formulario_periodo" action="{{ $assetBase }}/informe-subperiodo/excel" method="POST">
                        <div id="escala_calificaciones" class="text-center text-muted" style="padding: 15px;">
                            Debe elegir un subperíodo de evaluación...
                        </div>

                        <div id="tabla_estudiantes" class="table-responsive" style="margin-top: 20px; display: none;">
                            <!-- Aquí se renderizará la tabla consolidada del subperíodo -->
                        </div>

                        <div id="ver_reporte" style="text-align: center; margin-top: 10px; display: none;">
                            <input id="id_asignatura" name="id_asignatura" type="hidden" />
                            <input id="id_paralelo" name="id_paralelo" type="hidden" />
                            <input id="id_periodo_evaluacion" name="id_periodo_evaluacion" type="hidden" />
                            <button type="submit" class="btn btn-success">
                                <i class="fa fa-file-excel-o"></i> Generar Informe
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script src="{{ $assetBase }}/js/plotly-latest.min.js"></script>
    <script>
        $(document).ready(function() {
            const baseUrl = "{{ $assetBase }}/informe-subperiodo";

            $("#cboPeriodosEvaluacion").on("change", function(e) {
                e.preventDefault();
                const idPeriodo = $(this).val();

                $("#cboAsignaturas").val("0");
                $("#ver_reporte").hide();

                if (idPeriodo == "0") {
                    $("#escala_calificaciones").html("Debe elegir un subperíodo de evaluación...");
                    return;
                }

                $("#escala_calificaciones").html("Debe elegir una asignatura...");
                $("#tabla_estudiantes").hide().html("");
            });

            $("#cboAsignaturas").on("change", function(e) {
                e.preventDefault();
                cargarEscalaCalificaciones(baseUrl);
            });
        });

        function cargarEscalaCalificaciones(baseUrl) {
            const idPeriodo = $("#cboPeriodosEvaluacion").val();
            const codigos = $("#cboAsignaturas").val();

            if (idPeriodo == "0") {
                Swal.fire('Atención', 'Debe seleccionar un subperíodo de evaluación.', 'warning');
                $("#cboAsignaturas").val("0");
                return;
            }

            if (!codigos || codigos == "0") {
                $("#ver_reporte").hide();
                $("#escala_calificaciones").html("Debe elegir una asignatura...");
                return;
            }

            const [idAsignatura, idParalelo] = codigos.split("*");

            $("#id_asignatura").val(idAsignatura);
            $("#id_paralelo").val(idParalelo);
            $("#id_periodo_evaluacion").val(idPeriodo);
            $("#ver_reporte").hide();
            $("#tabla_estudiantes").hide().html("");
            $("#escala_calificaciones")
                .addClass("text-center text-muted")
                .css("min-height", "auto")
                .html('<i class="fa fa-spinner fa-spin fa-2x text-primary"></i><p>Calculando estadísticas...</p>');

            $.post(`${baseUrl}/escala`, {
                    id_paralelo: idParalelo,
                    id_asignatura: idAsignatura,
                    id_periodo_evaluacion: idPeriodo
                })
                .done(function(res) {
                    if (!res.ok || !res.datos || res.datos.length === 0) {
                        $("#escala_calificaciones").html(
                            '<p class="text-muted">No existen calificaciones registradas para graficar este subperíodo.</p>'
                        );
                        return;
                    }

                    $("#escala_calificaciones")
                        .removeClass("text-center text-muted")
                        .css({
                            "width": "100%",
                            "min-height": "420px"
                        })
                        .html("");

                    const escalas = res.datos.map(item => item.escala);
                    const porcentajes = res.datos.map(item =>
                        parseFloat(String(item.porcentaje).replace('%', '').replace(',', '.')) || 0
                    );

                    graficar(escalas, porcentajes, "escala_calificaciones");
                    renderizarTablaSubperiodo(res.aportes, res.estudiantes);
                    $("#ver_reporte").show();
                })
                .fail(function() {
                    $("#escala_calificaciones").html(
                        '<span class="text-danger">Error al calcular la escala de calificaciones.</span>');
                });
        }

        function graficar(escalas, porcentajes, idDiv) {
            const titulo = $("#cboAsignaturas option:selected").text().trim() +
                "<br>" +
                $("#cboPeriodosEvaluacion option:selected").text().trim();

            const data = [{
                values: porcentajes,
                labels: escalas,
                hoverinfo: "label+percent",
                textinfo: "percent",
                type: 'pie',
                sort: false,
                marker: {
                    colors: ['rgb(51, 153, 102)', 'rgb(255, 192, 0)', 'rgb(255, 255, 0)', 'rgb(255, 80, 80)']
                }
            }];

            const layout = {
                title: {
                    text: titulo,
                    font: {
                        size: 13
                    }
                },
                height: 400,
                margin: {
                    t: 60,
                    b: 20,
                    l: 20,
                    r: 20
                }
            };

            Plotly.newPlot(idDiv, data, layout, {
                responsive: true
            });
        }

        function renderizarTablaSubperiodo(aportes, estudiantes) {
            if (!estudiantes || estudiantes.length === 0 || !aportes || aportes.length === 0) {
                $("#tabla_estudiantes").hide().html("");
                return;
            }

            let html = `
                <table class="table table-bordered table-striped table-hover fuente9">
                    <thead>
                        <tr class="bg-primary">
                            <th rowspan="2" class="text-center" style="vertical-align: middle; width: 45px;">Nro.</th>
                            <th rowspan="2" style="vertical-align: middle;">Nómina de Estudiantes</th>`;

            aportes.forEach(function(ap) {
                const titulo = ap.ap_abreviatura || ap.ap_nombre;
                const porc = Math.round(parseFloat(ap.ap_ponderacion) * 100);
                html += `<th colspan="2" class="text-center" title="${ap.ap_nombre}">${titulo} (${porc}%)</th>`;
            });

            html += `
                            <th rowspan="2" class="text-center" style="vertical-align: middle;">Nota Subperíodo</th>
                            <th rowspan="2" class="text-center" style="vertical-align: middle;">Equivalencia Cualitativa</th>
                        </tr>
                        <tr class="bg-primary">`;

            aportes.forEach(function() {
                html += `
                    <th class="text-center">Prom.</th>
                    <th class="text-center">Pond.</th>`;
            });

            html += `
                        </tr>
                    </thead>
                    <tbody>`;

            estudiantes.forEach(function(est, idx) {
                const claseFinal = (est.nota_final_num > 0 && est.nota_final_num < 7) ?
                    'text-danger text-bold' :
                    (est.nota_final_num === 0 ? 'text-muted' : 'text-bold');

                html += `
                    <tr>
                        <td class="text-center">${idx + 1}</td>
                        <td>${est.nombre}</td>`;

                est.columnas.forEach(function(col) {
                    const claseNota = (col.nota === '-') ? 'text-muted' : '';
                    const clasePond = (col.ponderado === '-') ? 'text-muted' : '';
                    html += `
                        <td class="text-center ${claseNota}">${col.nota}</td>
                        <td class="text-center ${clasePond}">${col.ponderado}</td>`;
                });

                html += `
                        <td class="text-center ${claseFinal}">${est.nota_final}</td>
                        <td class="text-center ${claseFinal}">${est.equivalencia}</td>
                    </tr>`;
            });

            html += `
                    </tbody>
                </table>`;

            $("#tabla_estudiantes").html(html).show();
        }
    </script>
@endsection
