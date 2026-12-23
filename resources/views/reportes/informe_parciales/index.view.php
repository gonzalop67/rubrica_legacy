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
                <h3 class="box-title">Informes Parciales</h3>
            </div>

            <div class="box-body">
                <div class="form-horizontal">
                    <div class="form-group">
                        <label for="cboPeriodosEvaluacion" class="col-sm-2 control-label">Período:</label>
                        <div class="col-sm-10">
                            <select class="form-control fuente9" id="cboPeriodosEvaluacion">
                                <option value="0">Seleccione...</option>
                                @if (!empty($periodos))
                                    @foreach ($periodos as $periodo)
                                        <option value="{{ $periodo['id_periodo_evaluacion'] }}">
                                            {{ $periodo['pe_nombre'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="cboAportesEvaluacion" class="col-sm-2 control-label">Aporte:</label>
                        <div class="col-sm-10">
                            <select class="form-control fuente9" id="cboAportesEvaluacion" disabled>
                                <option value="0">Seleccione...</option>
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
                    <form id="formulario_periodo" action="{{ $assetBase }}/informe-parciales/excel" method="POST">
                        <div id="escala_calificaciones" class="text-center text-muted" style="padding: 15px;">
                            Debe elegir un período de evaluación...
                        </div>

                        <div id="tabla_estudiantes" class="table-responsive" style="margin-top: 20px; display: none;">
                            <!-- Aquí se renderizará la nómina con sus insumos -->
                        </div>

                        <div id="ver_reporte" style="text-align: center; margin-top: 10px; display: none;">
                            <input id="id_asignatura" name="id_asignatura" type="hidden" />
                            <input id="id_paralelo" name="id_paralelo" type="hidden" />
                            <input id="id_aporte_evaluacion" name="id_aporte_evaluacion" type="hidden" />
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
    <script src="js/plotly-latest.min.js"></script>
    <script>
        $(document).ready(function() {
            const baseUrl = "{{ $assetBase }}/informe-parciales";

            $("#cboPeriodosEvaluacion").on("change", function(e) {
                e.preventDefault();
                const idPeriodo = $(this).val();

                $("#cboAportesEvaluacion").html('<option value="0">Seleccione...</option>').prop("disabled",
                    true);
                $("#cboAsignaturas").val("0");
                $("#ver_reporte").hide();

                if (idPeriodo == "0") {
                    $("#escala_calificaciones").html("Debe elegir un período de evaluación...");
                    return;
                }

                $("#tabla_estudiantes").hide().html("");

                cargarAportesEvaluacion(idPeriodo, baseUrl);
            });

            $("#cboAportesEvaluacion").on("change", function(e) {
                e.preventDefault();
                $("#ver_reporte").hide();
                $("#cboAsignaturas").val("0");

                if ($(this).val() == "0") {
                    $("#escala_calificaciones").html("Debe elegir un aporte de evaluación...");
                } else {
                    $("#escala_calificaciones").html("Debe elegir una asignatura...");
                }

                $("#tabla_estudiantes").hide().html("");
            });

            $("#cboAsignaturas").on("change", function(e) {
                e.preventDefault();
                cargarEscalaCalificaciones(baseUrl);
            });
        });

        function cargarAportesEvaluacion(idPeriodoEvaluacion, baseUrl) {
            $("#escala_calificaciones").html('<i class="fa fa-spinner fa-spin"></i> Cargando aportes...');

            $("#tabla_estudiantes").hide().html("");

            $.post(`${baseUrl}/aportes`, {
                    id_periodo_evaluacion: idPeriodoEvaluacion
                })
                .done(function(res) {
                    if (!res.ok) {
                        Swal.fire('Error', res.mensaje || 'No se pudieron cargar los aportes.', 'error');
                        return;
                    }

                    let opciones = '<option value="0">Seleccione...</option>';
                    res.aportes.forEach(function(ap) {
                        opciones += `<option value="${ap.id_aporte_evaluacion}">${ap.ap_nombre}</option>`;
                    });

                    $("#cboAportesEvaluacion").html(opciones).prop("disabled", false);
                    $("#escala_calificaciones").html("Debe elegir un aporte de evaluación...");
                })
                .fail(function() {
                    $("#escala_calificaciones").html('<span class="text-danger">Error al cargar los aportes.</span>');
                });
        }

        function cargarEscalaCalificaciones(baseUrl) {
            const idPeriodo = $("#cboPeriodosEvaluacion").val();
            const idAporte = $("#cboAportesEvaluacion").val();
            const codigos = $("#cboAsignaturas").val();

            if (idPeriodo == "0") {
                Swal.fire('Atención', 'Debe seleccionar un período de evaluación.', 'warning');
                return;
            }

            if (idAporte == "0") {
                Swal.fire('Atención', 'Debe seleccionar un aporte de evaluación.', 'warning');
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
            $("#id_aporte_evaluacion").val(idAporte);
            $("#ver_reporte").hide();
            $("#escala_calificaciones").html(
                '<i class="fa fa-spinner fa-spin fa-2x text-primary"></i><p>Calculando estadísticas...</p>');

            $.post(`${baseUrl}/escala`, {
                    id_paralelo: idParalelo,
                    id_asignatura: idAsignatura,
                    id_aporte_evaluacion: idAporte
                })
                .done(function(res) {
                    if (!res.ok || !res.datos || res.datos.length === 0) {
                        $("#escala_calificaciones").html(
                            '<p class="text-muted">No existen calificaciones registradas para graficar este aporte.</p>'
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
                    renderizarTablaEstudiantes(res.insumos, res.estudiantes);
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
                $("#cboPeriodosEvaluacion option:selected").text().trim() +
                " - " +
                $("#cboAportesEvaluacion option:selected").text().trim();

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

        function renderizarTablaEstudiantes(insumos, estudiantes) {
            if (!estudiantes || estudiantes.length === 0 || !insumos || insumos.length === 0) {
                $("#tabla_estudiantes").hide().html("");
                return;
            }

            const mostrarPromedio = insumos.length > 1;

            let html = `
                <table class="table table-bordered table-striped table-hover fuente9">
                    <thead>
                        <tr class="bg-primary">
                            <th class="text-center" style="width: 45px;">Nro.</th>
                            <th>Nómina de Estudiantes</th>`;

            insumos.forEach(function(ins) {
                const titulo = ins.ru_abreviatura || ins.ru_nombre;
                html += `<th class="text-center" title="${ins.ru_nombre}">${titulo}</th>`;
            });

            if (mostrarPromedio) {
                html += `<th class="text-center">Promedio</th>`;
            }

            html += `
                            <th class="text-center">Equivalencia Cualitativa</th>
                        </tr>
                    </thead>
                    <tbody>`;

            estudiantes.forEach(function(est, idx) {
                const claseNota = (est.promedio_num > 0 && est.promedio_num < 7) ?
                    'text-danger text-bold' :
                    (est.promedio_num === 0 ? 'text-muted' : '');

                html += `
                    <tr>
                        <td class="text-center">${idx + 1}</td>
                        <td>${est.nombre}</td>`;

                est.notas.forEach(function(nota) {
                    const claseInsumo = (nota === '-') ? 'text-muted' : '';
                    html += `<td class="text-center ${claseInsumo}">${nota}</td>`;
                });

                if (mostrarPromedio) {
                    html += `<td class="text-center ${claseNota}">${est.promedio}</td>`;
                }

                html += `
                        <td class="text-center ${claseNota}">${est.equivalencia}</td>
                    </tr>`;
            });

            html += `
                    </tbody>
                </table>`;

            $("#tabla_estudiantes").html(html).show();
        }
    </script>
@endsection
