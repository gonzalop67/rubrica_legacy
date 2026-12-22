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
                <h3 class="box-title">Informe Anual</h3>
            </div>

            <div class="box-body">
                <div class="form-horizontal">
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
                    <form id="formulario_periodo" action="{{ $assetBase }}/informe-anual/excel" method="POST">
                        <div id="escala_calificaciones" class="text-center text-muted" style="padding: 15px;">
                            Debe elegir una asignatura...
                        </div>

                        <div id="ver_reporte" style="text-align: center; margin-top: 10px; display: none;">
                            <input id="id_asignatura" name="id_asignatura" type="hidden" />
                            <input id="id_paralelo" name="id_paralelo" type="hidden" />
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
            const baseUrl = "{{ $assetBase }}/informe-anual";

            $("#cboAsignaturas").on("change", function(e) {
                e.preventDefault();
                cargarEscalaCalificaciones(baseUrl);
            });
        });

        function cargarEscalaCalificaciones(baseUrl) {
            const codigos = $("#cboAsignaturas").val();

            if (!codigos || codigos == "0") {
                $("#ver_reporte").hide();
                $("#escala_calificaciones")
                    .addClass("text-center text-muted")
                    .css("min-height", "auto")
                    .html("Debe elegir una asignatura...");
                return;
            }

            const [idAsignatura, idParalelo] = codigos.split("*");

            $("#id_asignatura").val(idAsignatura);
            $("#id_paralelo").val(idParalelo);
            $("#ver_reporte").hide();
            $("#escala_calificaciones")
                .addClass("text-center text-muted")
                .css("min-height", "auto")
                .html('<i class="fa fa-spinner fa-spin fa-2x text-primary"></i><p>Calculando estadísticas...</p>');

            $.post(`${baseUrl}/escala`, {
                    id_paralelo: idParalelo,
                    id_asignatura: idAsignatura
                })
                .done(function(res) {
                    if (!res.ok || !res.datos || res.datos.length === 0) {
                        $("#escala_calificaciones").html(
                            '<p class="text-muted">No existen calificaciones registradas para graficar este período lectivo.</p>'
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
                    $("#ver_reporte").show();
                })
                .fail(function() {
                    $("#escala_calificaciones").html(
                        '<span class="text-danger">Error al calcular la escala de calificaciones.</span>');
                });
        }

        function graficar(escalas, porcentajes, idDiv) {
            const titulo = $("#cboAsignaturas option:selected").text().trim() + "<br>INFORME ANUAL";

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
    </script>
@endsection
