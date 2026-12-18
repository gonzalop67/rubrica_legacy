@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Libretación Académica
            <small id="nombreParalelo"></small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-header with-border">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="cboParalelos">Paralelo:</label>
                            <select name="cboParalelos" id="cboParalelos" class="form-control">
                                <option value="0">-- Seleccione un paralelo --</option>
                                @if (!empty($paralelos))
                                    @foreach ($paralelos as $p)
                                        <option value="{{ $p['id_paralelo'] }}"
                                            data-nombre="{{ $p['cu_nombre'] }} &quot;{{ $p['pa_nombre'] }}&quot; - {{ $p['es_figura'] }} ({{ $p['jo_nombre'] }})">
                                            {{ $p['cu_nombre'] }} "{{ $p['pa_nombre'] }}" - {{ $p['es_figura'] }} - {{ $p['jo_nombre'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="cboPeriodoEvaluacion">Periodo / Tipo de Libreta:</label>
                            <select name="cboPeriodoEvaluacion" id="cboPeriodoEvaluacion" class="form-control">
                                <option value="0">LIBRETA ANUAL (FIN DE PERIODO LECTIVO)</option>
                                @if (!empty($periodosEvaluacion))
                                    @foreach ($periodosEvaluacion as $pe)
                                        <option value="{{ $pe['id_periodo_evaluacion'] }}">
                                            {{ $pe['pe_nombre'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="box-body">
                <h4 class="text-bold text-primary" style="margin-top: 0;">NÓMINA DE ESTUDIANTES</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr class="bg-primary">
                                <th class="text-center" style="width: 60px;">Nro.</th>
                                <th class="text-center" style="width: 90px;">Matrícula</th>
                                <th>Nómina del Estudiante</th>
                                <th class="text-center" style="width: 110px;">Promedio</th>
                                <th class="text-center" style="width: 220px;">Equivalencia Cualitativa</th>
                                <th class="text-center" style="width: 140px;">Libretación</th>
                            </tr>
                        </thead>
                        <tbody id="tbl_estudiantes">
                            <tr>
                                <td colspan="6" class="text-center text-danger">Debe seleccionar un paralelo...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <form id="formulario_libreta" action="{{ $assetBase }}/gestion-libretacion/anual-pdf" target="_blank" method="post" style="display: none;">
                <input id="id_paralelo" name="id_paralelo" type="hidden" />
                <input id="id_estudiante" name="id_estudiante" type="hidden" />
                <input id="id_periodo_evaluacion" name="id_periodo_evaluacion" type="hidden" />
            </form>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            $('#cboParalelos, #cboPeriodoEvaluacion').on('change', function() {
                const idParalelo = parseInt($('#cboParalelos').val(), 10) || 0;
                const nombreParalelo = $('#cboParalelos option:selected').data('nombre') || '';
                $('#nombreParalelo').text(nombreParalelo);

                if (idParalelo <= 0) {
                    $('#tbl_estudiantes').html('<tr><td colspan="6" class="text-center text-danger">Debe seleccionar un paralelo...</td></tr>');
                    return;
                }

                listarEstudiantesParalelo(idParalelo);
            });
        });

        function listarEstudiantesParalelo(idParalelo) {
            const idPeriodoEval = parseInt($('#cboPeriodoEvaluacion').val(), 10) || 0;

            $('#tbl_estudiantes').html(
                '<tr><td colspan="6" class="text-center"><i class="fa fa-spinner fa-spin fa-2x text-primary"></i> Calculando promedios...</td></tr>'
            );

            $.post('{{ $assetBase }}/gestion-libretacion/estudiantes', {
                id_paralelo: idParalelo,
                id_periodo_evaluacion: idPeriodoEval
            }, function(resp) {
                if (!resp.ok || !resp.estudiantes || resp.estudiantes.length === 0) {
                    $('#tbl_estudiantes').html('<tr><td colspan="6" class="text-center text-warning">No existen estudiantes matriculados en este paralelo.</td></tr>');
                    return;
                }

                let html = '';
                resp.estudiantes.forEach(function(est, index) {
                    html += `
                        <tr>
                            <td class="text-center">${index + 1}</td>
                            <td class="text-center">${est.nro_matricula}</td>
                            <td>${est.nombre}</td>
                            <td class="text-center text-bold">${est.promedio}</td>
                            <td class="text-center">${est.cualitativa}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-danger btn-xs" onclick="generarLibreta(${est.id_estudiante})">
                                    <i class="fa fa-file-pdf-o"></i> Imprimir Libreta
                                </button>
                            </td>
                        </tr>
                    `;
                });

                $('#tbl_estudiantes').html(html);
            }, 'json').fail(function(xhr) {
                const msg = xhr.responseJSON?.mensaje || 'Error al cargar la nómina de estudiantes.';
                Swal.fire('Error', msg, 'error');
                $('#tbl_estudiantes').html('<tr><td colspan="6" class="text-center text-danger">' + msg + '</td></tr>');
            });
        }

        function generarLibreta(idEstudiante) {
            const idParalelo    = parseInt($('#cboParalelos').val(), 10) || 0;
            const idPeriodoEval = parseInt($('#cboPeriodoEvaluacion').val(), 10) || 0;

            if (idParalelo <= 0) {
                Swal.fire('Atención', 'Debe seleccionar un paralelo.', 'warning');
                return;
            }

            const form = $('#formulario_libreta');
            if (idPeriodoEval > 0) {
                form.attr('action', '{{ $assetBase }}/gestion-libretacion/subperiodo-pdf');
            } else {
                form.attr('action', '{{ $assetBase }}/gestion-libretacion/anual-pdf');
            }

            $('#id_paralelo').val(idParalelo);
            $('#id_estudiante').val(idEstudiante);
            $('#id_periodo_evaluacion').val(idPeriodoEval);
            form.submit();
        }
    </script>
@endsection
