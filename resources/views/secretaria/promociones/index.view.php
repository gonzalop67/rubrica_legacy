@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            {{ $title }}
            <small>Listado</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-header with-border">
                <div class="row" style="margin-top: 10px;">
                    <label for="cboParalelos" class="col-sm-1 control-label text-right" style="padding-top: 7px;">Paralelo:</label>
                    <div class="col-sm-5">
                        <select id="cboParalelos" class="form-control fuente9">
                            <option value="0">-- Seleccione un paralelo --</option>
                            @if (!empty($paralelos))
                                @foreach ($paralelos as $p)
                                    <option value="{{ $p['id_paralelo'] }}">
                                        {{ $p['cu_nombre'] }} "{{ $p['pa_nombre'] }}" - {{ $p['es_figura'] }}{{ !empty($p['jo_nombre']) ? ' - ' . $p['jo_nombre'] : '' }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="col-sm-6 text-right" style="padding-top: 7px;">
                        <span id="num_estudiantes" class="label label-primary" style="font-size: 13px;">
                            Número de Estudiantes encontrados: 0
                        </span>
                    </div>
                </div>

                <form id="formulario_promocion" action="{{ $assetBase }}/reporte-promociones/pdf" target="_blank" method="POST">
                    <input id="id_paralelo" name="id_paralelo" type="hidden" />
                    <input id="id_estudiante" name="id_estudiante" type="hidden" />
                </form>
            </div>

            <div class="box-body">
                <h4 class="text-center" style="font-weight: bold; margin-bottom: 15px;">LISTA DE ESTUDIANTES MATRICULADOS</h4>
                <div id="lista_estudiantes" class="table-responsive">
                    <p class="text-muted text-center">Debe elegir un paralelo...</p>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            $('#cboParalelos').on('change', function() {
                const idParalelo = parseInt($(this).val(), 10) || 0;
                $('#id_paralelo').val(idParalelo);

                if (idParalelo === 0) {
                    $('#num_estudiantes').text('Número de Estudiantes encontrados: 0');
                    $('#lista_estudiantes').html('<p class="text-muted text-center">Debe elegir un paralelo...</p>');
                    return;
                }

                listarEstudiantesParalelo(idParalelo);
            });
        });

        function listarEstudiantesParalelo(idParalelo) {
            $('#lista_estudiantes').html('<p class="text-center"><i class="fa fa-spinner fa-spin fa-2x"></i> Cargando estudiantes...</p>');

            $.post('{{ $assetBase }}/reporte-promociones/estudiantes', {
                id_paralelo: idParalelo
            })
            .done(function(res) {
                if (!res.ok) {
                    Swal.fire('Error', res.mensaje || 'No se pudo obtener la lista de estudiantes.', 'error');
                    return;
                }

                $('#num_estudiantes').text('Número de Estudiantes encontrados: ' + res.total);

                if (res.total === 0) {
                    $('#lista_estudiantes').html('<p class="text-muted text-center">No existen estudiantes matriculados en este paralelo...</p>');
                    return;
                }

                let html = `
                    <table class="table table-bordered table-striped table-hover fuente8">
                        <thead>
                            <tr class="bg-primary">
                                <th class="text-center" style="width: 5%;">Nro.</th>
                                <th class="text-center" style="width: 7%;">Id.</th>
                                <th style="width: 25%;">Apellidos</th>
                                <th style="width: 25%;">Nombres</th>
                                <th class="text-center" style="width: 13%;">Promedio Anual</th>
                                <th class="text-center" style="width: 12%;">Observación</th>
                                <th class="text-center" style="width: 13%;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                `;

                res.estudiantes.forEach(function(est, index) {
                    const badgeClass = est.observacion === 'APRUEBA' ? 'label-success' : 'label-danger';
                    html += `
                        <tr>
                            <td class="text-center">${index + 1}</td>
                            <td class="text-center">${est.id_estudiante}</td>
                            <td>${est.apellidos}</td>
                            <td>${est.nombres}</td>
                            <td class="text-center"><strong>${est.promedio_general}</strong></td>
                            <td class="text-center"><span class="label ${badgeClass}">${est.observacion}</span></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-success btn-sm" onclick="seleccionarEstudiante(${est.id_estudiante})">
                                    <i class="fa fa-print"></i> Certificado
                                </button>
                            </td>
                        </tr>
                    `;
                });

                html += '</tbody></table>';
                $('#lista_estudiantes').html(html);
            })
            .fail(function() {
                $('#lista_estudiantes').html('<p class="text-danger text-center">Error al cargar los estudiantes.</p>');
                Swal.fire('Error', 'Ocurrió un error al consultar los estudiantes del paralelo.', 'error');
            });
        }

        function seleccionarEstudiante(idEstudiante) {
            const idParalelo = $('#cboParalelos').val();
            $('#id_paralelo').val(idParalelo);
            $('#id_estudiante').val(idEstudiante);
            $('#formulario_promocion').submit();
        }
    </script>
@endsection
