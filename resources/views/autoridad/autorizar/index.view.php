@extends('layout.app')

@section('title')
    {{ $title ?? 'Autorizar Cambio de Calificación' }}
@endsection

@section('content')
<section class="content-header">
    <h1>
        Autorizar Cambio de Calificación
        <small>Habilitación extraordinaria por aporte vencido</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-check-square-o"></i> Selección de Paralelo y Aporte</h3>
        </div>

        <div class="box-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="cboParalelos">Paralelo <span class="text-danger">*</span></label>
                        <select name="cboParalelos" id="cboParalelos" class="form-control select2" style="width: 100%;">
                            <option value="0">-- Seleccione un paralelo --</option>
                            @foreach($paralelos as $par)
                                <option value="{{ $par['id_paralelo'] }}">
                                    {{ $par['cu_nombre'] }} "{{ $par['pa_nombre'] }}" - {{ $par['es_figura'] }} ({{ $par['jo_nombre'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="cboAportesEvaluacion">Aporte de Evaluación <span class="text-danger">*</span></label>
                        <select name="cboAportesEvaluacion" id="cboAportesEvaluacion" class="form-control select2" style="width: 100%;" disabled>
                            <option value="0">-- Seleccione un paralelo primero --</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div id="text_message" class="text-center" style="padding: 10px; font-weight: bold; color: #3c8dbc;">
                        <i class="fa fa-info-circle"></i> Debe seleccionar un paralelo...
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div id="lista_estudiantes_paralelo" class="table-responsive"></div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2();

    $('#cboParalelos').on('change', function() {
        const idParalelo = $(this).val();
        const $cboAportes = $('#cboAportesEvaluacion');

        $('#lista_estudiantes_paralelo').html('');
        $cboAportes.empty().append('<option value="0">-- Seleccione un aporte de evaluación --</option>');

        if (!idParalelo || idParalelo === '0') {
            $cboAportes.prop('disabled', true).trigger('change');
            $('#text_message').css('color', '#3c8dbc').html('<i class="fa fa-info-circle"></i> Debe seleccionar un paralelo...');
            return;
        }

        $cboAportes.prop('disabled', false);
        $('#text_message').css('color', '#3c8dbc').html('<i class="fa fa-spinner fa-spin"></i> Cargando aportes de evaluación...');

        const params = new URLSearchParams();
        params.append('id_paralelo', idParalelo);

        fetch(`${base_url}/autorizar/aportes`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: params
        })
        .then(res => res.json())
        .then(data => {
            if (!data.ok || !Array.isArray(data.periodos) || data.periodos.length === 0) {
                $('#text_message').css('color', '#e73d4a').html('No existen aportes de evaluación asociados a este paralelo...');
                $cboAportes.trigger('change');
                return;
            }

            data.periodos.forEach(pe => {
                const $group = $('<optgroup>').attr('label', pe.pe_nombre);
                pe.aportes.forEach(ap => {
                    $group.append(`<option value="${ap.id_aporte_evaluacion}">${ap.ap_nombre}</option>`);
                });
                $cboAportes.append($group);
            });

            $cboAportes.trigger('change');
            $('#text_message').css('color', '#3c8dbc').html('<i class="fa fa-info-circle"></i> Debe elegir un aporte de evaluación...');
        })
        .catch(() => {
            $('#text_message').css('color', '#e73d4a').html('Error de conexión al cargar los aportes.');
        });
    });

    $('#cboAportesEvaluacion').on('change', function() {
        const idAporte = $(this).val();
        const idParalelo = $('#cboParalelos').val();

        if (!idAporte || idAporte === '0' || !idParalelo || idParalelo === '0') {
            $('#lista_estudiantes_paralelo').html('');
            return;
        }

        cargarEstudiantes(idParalelo, idAporte);
    });

    window.cargarEstudiantes = function(idParalelo, idAporte) {
        $('#text_message').css('color', '#3c8dbc').html('<i class="fa fa-spinner fa-spin"></i> Verificando vigencia y cargando estudiantes...');

        const params = new URLSearchParams();
        params.append('id_paralelo', idParalelo);
        params.append('id_aporte_evaluacion', idAporte);

        fetch(`${base_url}/autorizar/estudiantes`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: params
        })
        .then(res => res.json())
        .then(data => {
            if (!data.ok) {
                $('#text_message').css('color', '#e73d4a').html(data.mensaje || 'Error al consultar.');
                $('#lista_estudiantes_paralelo').html('');
                return;
            }

            if (data.vigente) {
                $('#text_message').html('');
                $('#lista_estudiantes_paralelo').html(
                    '<div class="alert alert-warning text-center"><i class="fa fa-exclamation-triangle"></i> El aporte de evaluación seleccionado se encuentra vigente; el docente puede modificar notas directamente sin autorización extraordinaria.</div>'
                );
                return;
            }

            if (data.sin_cierre) {
                $('#text_message').html('');
                $('#lista_estudiantes_paralelo').html(
                    '<div class="alert alert-danger text-center"><i class="fa fa-ban"></i> No se encontró configuración de fecha de cierre para este paralelo y aporte.</div>'
                );
                return;
            }

            if (!data.estudiantes || data.estudiantes.length === 0) {
                $('#text_message').css('color', '#e73d4a').html('No existen estudiantes matriculados en este paralelo.');
                $('#lista_estudiantes_paralelo').html('');
                return;
            }

            $('#text_message').html('');

            let html = `
                <table class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr class="bg-primary">
                            <th style="width: 60px;" class="text-center">#</th>
                            <th style="width: 90px;" class="text-center">Código</th>
                            <th>Estudiante</th>
                            <th style="width: 110px;" class="text-center">Autorizar</th>
                            <th style="width: 150px;" class="text-center">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.estudiantes.forEach((est, index) => {
                const isChecked = parseInt(est.autorizado, 10) === 1;
                const badgeEstado = isChecked
                    ? '<span class="label label-success">Autorizado</span>'
                    : '<span class="label label-default">No autorizado</span>';

                html += `
                    <tr>
                        <td class="text-center">${index + 1}</td>
                        <td class="text-center">${est.id_estudiante}</td>
                        <td><strong>${est.estudiante}</strong></td>
                        <td class="text-center">
                            <input type="checkbox" 
                                   ${isChecked ? 'checked' : ''} 
                                   onchange="actualizarEstadoAutorizado(this, ${est.id_estudiante}, ${idParalelo}, ${idAporte})"
                                   style="transform: scale(1.2); cursor: pointer;">
                        </td>
                        <td class="text-center estado-celda">${badgeEstado}</td>
                    </tr>
                `;
            });

            html += '</tbody></table>';
            $('#lista_estudiantes_paralelo').html(html);
        })
        .catch(() => {
            $('#text_message').css('color', '#e73d4a').html('Error de conexión al cargar los estudiantes.');
        });
    };

    window.actualizarEstadoAutorizado = function(checkbox, idEstudiante, idParalelo, idAporte) {
        const estado = checkbox.checked ? 'S' : 'N';
        const $fila = $(checkbox).closest('tr');
        const $celdaEstado = $fila.find('.estado-celda');

        const params = new URLSearchParams();
        params.append('id_estudiante', idEstudiante);
        params.append('id_paralelo', idParalelo);
        params.append('id_aporte_evaluacion', idAporte);
        params.append('autorizado', estado);

        fetch(`${base_url}/autorizar/actualizar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: params
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                $celdaEstado.html(
                    estado === 'S'
                        ? '<span class="label label-success">Autorizado</span>'
                        : '<span class="label label-default">No autorizado</span>'
                );
            } else {
                checkbox.checked = !checkbox.checked;
                Swal.fire('Error', data.mensaje || 'No se pudo actualizar.', 'error');
            }
        })
        .catch(() => {
            checkbox.checked = !checkbox.checked;
            Swal.fire('Error', 'Error de conexión.', 'error');
        });
    };
});
</script>
@endsection
