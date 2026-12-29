@extends('layout.app')

@section('title')
    {{ $title ?? 'Distributivo Docente' }}
@endsection

@section('content')
<section class="content-header">
    <h1>
        Distributivo Docente
        <small>Asignación de carga horaria por docente y paralelo</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-user-plus"></i> Asignar Carga Horaria</h3>
        </div>

        <div class="box-body">
            <form id="form_distributivo" action="{{ $assetBase }}/gestionar-distributivo" method="POST">
                <div class="row">
                    <div class="col-md-4 col-sm-12">
                        <div class="form-group">
                            <label for="cboDocentes">Docente <span class="text-danger">*</span></label>
                            <select class="form-control select2" id="cboDocentes" name="id_usuario" style="width: 100%;">
                                <option value="0">-- Seleccione un docente --</option>
                                @foreach($docentes as $doc)
                                    <option value="{{ $doc['id_usuario'] }}">{{ $doc['nombre_completo'] }}</option>
                                @endforeach
                            </select>
                            <span class="help-block text-danger error-msg" id="mensaje1" style="display:none;"></span>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-12">
                        <div class="form-group">
                            <label for="cboParalelos">Paralelo <span class="text-danger">*</span></label>
                            <select class="form-control select2" id="cboParalelos" name="id_paralelo" style="width: 100%;">
                                <option value="0">-- Seleccione un paralelo --</option>
                                @foreach($paralelos as $par)
                                    <option value="{{ $par['id_paralelo'] }}">
                                        {{ $par['cu_nombre'] }} "{{ $par['pa_nombre'] }}" - {{ $par['es_figura'] }} ({{ $par['jo_nombre'] }})
                                    </option>
                                @endforeach
                            </select>
                            <span class="help-block text-danger error-msg" id="mensaje2" style="display:none;"></span>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-12">
                        <div class="form-group">
                            <label for="cboAsignaturas">Asignatura <span class="text-danger">*</span></label>
                            <select class="form-control select2" id="cboAsignaturas" name="id_asignatura" style="width: 100%;">
                                <option value="0">-- Seleccione un paralelo primero --</option>
                            </select>
                            <span class="help-block text-danger error-msg" id="mensaje3" style="display:none;"></span>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xs-12 text-right">
                        <button id="btn-add-item" type="submit" class="btn btn-primary">
                            <i class="fa fa-link"></i> Asociar Asignatura
                        </button>
                    </div>
                </div>
            </form>

            <hr>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr class="bg-primary">
                            <th style="width: 50px;" class="text-center">#</th>
                            <th>Paralelo / Especialidad</th>
                            <th>Jornada</th>
                            <th>Asignatura</th>
                            <th class="text-center">Presencial</th>
                            <th class="text-center">Autónomo</th>
                            <th class="text-center">Tutoría</th>
                            <th class="text-center">SubTotal</th>
                            <th class="text-center" style="width: 80px;">Acción</th>
                        </tr>
                    </thead>
                    <tbody id="lista_items">
                        <tr>
                            <td colspan="9" class="text-center text-muted">Seleccione un docente para visualizar su distributivo...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="box-footer">
            <div class="row">
                <div class="col-sm-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-addon"><strong>Horas Presenciales:</strong></span>
                        <input type="text" class="form-control text-right" id="horas_presenciales" value="0" readonly>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-addon"><strong>Horas Tutorías:</strong></span>
                        <input type="text" class="form-control text-right" id="horas_tutorias" value="0" readonly>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-addon"><strong>Total Horas Semanales:</strong></span>
                        <input type="text" class="form-control text-right" id="total_horas" value="0" readonly style="font-weight: bold;">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    const baseUrl = $('#form_distributivo').attr('action').replace(/\/$/, '');

    $('.select2').select2();

    // Al cambiar docente, listar su carga horaria
    $('#cboDocentes').on('change', function() {
        listarDistributivo();
    });

    // Al cambiar paralelo, cargar asignaturas de su malla curricular
    $('#cboParalelos').on('change', function() {
        const idParalelo = $(this).val();
        const $cboAsig = $('#cboAsignaturas');

        $cboAsig.empty().append('<option value="0">-- Cargando asignaturas... --</option>').trigger('change');

        if (!idParalelo || idParalelo === '0') {
            $cboAsig.empty().append('<option value="0">-- Seleccione un paralelo primero --</option>').trigger('change');
            return;
        }

        const params = new URLSearchParams();
        params.append('id_paralelo', idParalelo);

        fetch(`${baseUrl}/asignaturas-por-paralelo`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: params
        })
        .then(res => res.json())
        .then(data => {
            $cboAsig.empty().append('<option value="0">-- Seleccione una asignatura --</option>');
            if (data.ok && Array.isArray(data.items)) {
                data.items.forEach(item => {
                    $cboAsig.append(`<option value="${item.id_asignatura}">${item.as_nombre}</option>`);
                });
            }
            $cboAsig.trigger('change');
        })
        .catch(() => {
            $cboAsig.empty().append('<option value="0">-- Error al cargar --</option>').trigger('change');
        });
    });

    // Guardar asociación
    $('#form_distributivo').on('submit', function(e) {
        e.preventDefault();
        $('.error-msg').hide();

        const idUsuario    = $('#cboDocentes').val();
        const idParalelo   = $('#cboParalelos').val();
        const idAsignatura = $('#cboAsignaturas').val();
        let errores = 0;

        if (!idUsuario || idUsuario === '0') {
            $('#mensaje1').text('Debe elegir el docente.').show();
            errores++;
        }
        if (!idParalelo || idParalelo === '0') {
            $('#mensaje2').text('Debe elegir el paralelo.').show();
            errores++;
        }
        if (!idAsignatura || idAsignatura === '0') {
            $('#mensaje3').text('Debe elegir la asignatura.').show();
            errores++;
        }

        if (errores > 0) return;

        fetch(baseUrl, {
            method: 'POST',
            body: new FormData(this),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                listarDistributivo();
                Swal.fire({
                    icon: 'success',
                    title: '¡Asociado!',
                    text: data.mensaje,
                    timer: 1400,
                    showConfirmButton: false
                });
            } else {
                Swal.fire('Atención', data.mensaje || 'No se pudo asociar la asignatura.', 'warning');
            }
        })
        .catch(() => Swal.fire('Error', 'Error de conexión con el servidor.', 'error'));
    });

    // Listar tabla de distributivo del docente
    window.listarDistributivo = function() {
        const idUsuario = $('#cboDocentes').val();
        const $tbody = $('#lista_items');

        if (!idUsuario || idUsuario === '0') {
            $tbody.html('<tr><td colspan="9" class="text-center text-muted">Seleccione un docente para visualizar su distributivo...</td></tr>');
            $('#horas_presenciales').val('0');
            $('#horas_tutorias').val('0');
            $('#total_horas').val('0');
            return;
        }

        $tbody.html('<tr><td colspan="9" class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando carga horaria...</td></tr>');

        const params = new URLSearchParams();
        params.append('id_usuario', idUsuario);

        fetch(`${baseUrl}/listar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: params
        })
        .then(res => res.json())
        .then(data => {
            $('#horas_presenciales').val(data.horas_presenciales ?? 0);
            $('#horas_tutorias').val(data.horas_tutorias ?? 0);
            $('#total_horas').val(data.total_horas ?? 0);

            if (!data.ok || !data.items || data.items.length === 0) {
                $tbody.html('<tr><td colspan="9" class="text-center text-muted">Este docente aún no tiene asignaturas asociadas en este período lectivo.</td></tr>');
                return;
            }

            let html = '';
            data.items.forEach((item, index) => {
                html += `
                    <tr>
                        <td class="text-center">${index + 1}</td>
                        <td><strong>${item.cu_nombre} "${item.pa_nombre}"</strong> <small class="text-muted">(${item.es_figura})</small></td>
                        <td><span class="label label-default">${item.jo_nombre}</span></td>
                        <td>${item.as_nombre}</td>
                        <td class="text-center">${item.ma_horas_presenciales}</td>
                        <td class="text-center">${item.ma_horas_autonomas}</td>
                        <td class="text-center">${item.ma_horas_tutorias}</td>
                        <td class="text-center"><strong>${item.ma_subtotal}</strong></td>
                        <td class="text-center">
                            <button type="button" class="btn btn-danger btn-xs" onclick="eliminarDistributivo(${item.id_distributivo})" title="Eliminar">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
            $tbody.html(html);
        })
        .catch(() => {
            $tbody.html('<tr><td colspan="9" class="text-center text-danger">Error al cargar la carga horaria.</td></tr>');
        });
    };

    // Eliminar asignación
    window.eliminarDistributivo = function(idDistributivo) {
        Swal.fire({
            title: '¿Eliminar asignación?',
            text: 'Se quitará esta asignatura de la carga horaria del docente.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`${baseUrl}/${idDistributivo}/delete`, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.ok) {
                        listarDistributivo();
                        Swal.fire({
                            icon: 'success',
                            title: '¡Eliminado!',
                            text: data.mensaje,
                            timer: 1300,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire('Error', data.mensaje || 'No se pudo eliminar.', 'error');
                    }
                });
            }
        });
    };
});
</script>
@endsection
