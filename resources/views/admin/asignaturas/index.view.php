@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Asignaturas del Conocimiento
            <small>Panel de Administración</small>
        </h1>
    </section>
    <section class="content">
        <div class="box box-primary">
            <div class="box-header with-border">
                <!-- Bloque de Filtros Izquierdo -->
                <div class="col-md-8 col-sm-12">
                    <div class="row">
                        <div class="col-md-6 col-sm-12" style="margin-bottom: 8px;">
                            <div class="input-group input-group-sm">
                                <span class="input-group-addon"><i class="fa fa-search"></i></span>
                                <input type="text" id="inputBuscarAsignatura" class="form-control"
                                    placeholder="Buscar por nombre o código...">
                            </div>
                        </div>
                        <div class="col-md-6 col-sm-12" style="margin-bottom: 8px;">
                            <select id="selectFiltroArea" class="form-control input-sm">
                                <option value="">-- Todas las áreas del conocimiento --</option>
                                @if (!empty($areas))
                                    @foreach ($areas as $area)
                                        <option value="{{ $area['id_area'] }}">{{ $area['ar_nombre'] }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>
                </div>
                <!-- Botón de Acción Derecho -->
                <div class="col-md-4 col-sm-12 text-right">
                    <button type="button" class="btn btn-sm btn-success btn-nuevo-asig" data-toggle="modal"
                        data-target="#modalAsignatura">
                        <i class="fa fa-plus" style="margin-right: 4px;"></i> Nueva Asignatura
                    </button>
                </div>
            </div>

            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped table-hover" id="tablaAsignaturas">
                    <thead>
                        <tr style="background-color: #f9f9f9;">
                            <th>Abreviatura</th>
                            <th>Asignatura</th>
                            <th>Área Asociada</th>
                            <th class="text-right" style="width: 110px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (!empty($asignaturas))
                            @foreach ($asignaturas as $asig)
                                <tr data-area-id="{{ $asig['id_area'] }}">
                                    <td><span class="label label-default">{{ $asig['as_abreviatura'] }}</span></td>
                                    <td><strong>{{ $asig['as_nombre'] }}</strong></td>
                                    <td>{{ $asig['area_nombre'] ?? 'Sin Área' }}</td>
                                    <td class="text-right">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-xs btn-warning btn-editar-asig"
                                                data-toggle="modal" data-target="#modalAsignatura"
                                                data-id="{{ $asig['id_asignatura'] }}" data-area-id="{{ $asig['id_area'] }}"
                                                data-tipo-id="{{ $asig['id_tipo_asignatura'] ?? 1 }}"
                                                data-nombre="{{ $asig['as_nombre'] }}"
                                                data-codigo="{{ $asig['as_abreviatura'] }}"
                                                data-shortname="{{ $asig['as_shortname'] ?? $asig['as_nombre'] }}"
                                                data-curricular="{{ $asig['as_curricular'] ?? 1 }}" title="Editar">
                                                <i class="fa fa-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-danger btn-xs btn-eliminar-asig"
                                                data-id="{{ $asig['id_asignatura'] }}" title="Eliminar Asignatura">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="4" class="text-center text-muted" style="padding: 20px;">
                                    No hay asignaturas registradas.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- MODAL 2: REGISTRO / EDICIÓN DE ASIGNATURAS (AdminLTE 2 / Bootstrap 3) -->
    <div class="modal fade" id="modalAsignatura" tabindex="-1" role="dialog" aria-labelledby="modalAsignaturaLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="form-asignatura" action="{{ $assetBase }}/gestion-asignaturas" method="POST">
                    <input type="hidden" name="id" id="asignatura_id" value="">

                    <div class="modal-header bg-green">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="modalAsignaturaLabel">
                            <i class="fa fa-book" style="margin-right: 6px;"></i> Gestionar Asignatura
                        </h4>
                    </div>

                    <div class="modal-body">
                        <div class="row">
                            <div class="form-group col-md-7">
                                <label for="asig_area">Área del Conocimiento <span class="text-danger">*</span></label>
                                <select class="form-control" name="area_id" id="asig_area" required>
                                    <option value="">-- Seleccione un área --</option>
                                    @if (!empty($areas))
                                        @foreach ($areas as $area)
                                            <option value="{{ $area['id_area'] }}">{{ $area['ar_nombre'] }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <div class="form-group col-md-5">
                                <label for="tipo_asignatura_id">Tipo de Asignatura <span
                                        class="text-danger">*</span></label>
                                <select class="form-control" name="tipo_asignatura_id" id="tipo_asignatura_id" required>
                                    <option value="">-- Seleccione --</option>
                                    <option value="1">Cuantitativa</option>
                                    <option value="2">Cualitativa</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="form-group col-md-8">
                                <label for="asig_nombre">Nombre de Asignatura <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nombre" id="asig_nombre"
                                    placeholder="Ej: Educación Cultural y Artística" required maxlength="84">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="asig_codigo">Abreviatura <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" name="codigo"
                                    id="asig_codigo" placeholder="ECA" required maxlength="12">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="asig_shortname">Nombre Corto (Reportes y Actas) <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="shortname" id="asig_shortname"
                                placeholder="Ej: Ed. Cultural y Artística" required maxlength="45">
                        </div>

                        <div class="checkbox" style="margin-bottom: 0;">
                            <label>
                                <input type="checkbox" name="curricular" id="asig_curricular" value="1" checked>
                                <strong>Asignatura curricular (promediable)</strong>
                            </label>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-sm pull-left"
                            data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fa fa-save" style="margin-right: 4px;"></i> Guardar Asignatura
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div> <!-- cierra #modalAsignatura -->
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            // 1. FILTRADO EN VIVO DE LA TABLA
            function filtrarTablaAsignaturas() {
                const textoBusqueda = $('#inputBuscarAsignatura').val().toLowerCase().trim();
                const areaSeleccionada = $('#selectFiltroArea').val();

                $('#tablaAsignaturas tbody tr').each(function() {
                    const fila = $(this);
                    if (fila.find('td').length === 1) return;

                    const areaIdFila = String(fila.data('area-id') || '');
                    const codigoFila = fila.find('td:eq(0)').text().toLowerCase();
                    const nombreFila = fila.find('td:eq(1)').text().toLowerCase();

                    const coincideTexto = (textoBusqueda === '' || nombreFila.includes(textoBusqueda) ||
                        codigoFila.includes(textoBusqueda));
                    const coincideArea = (areaSeleccionada === '' || areaIdFila === areaSeleccionada);

                    fila.toggle(coincideTexto && coincideArea);
                });
            }

            $('#inputBuscarAsignatura').on('keyup input', filtrarTablaAsignaturas);
            $('#selectFiltroArea').on('change', filtrarTablaAsignaturas);

            // 2. AUTOCOMPLETAR NOMBRE CORTO AL CREAR
            $('#asig_nombre').on('input', function() {
                if ($('#asignatura_id').val() === '') {
                    $('#asig_shortname').val($(this).val().substring(0, 45));
                }
            });

            // 3. PREPARAR MODAL LIMPIO AL HACER CLIC EN "NUEVA ASIGNATURA"
            $(document).on('click', '.btn-nuevo-asig', function() {
                const form = document.getElementById('form-asignatura');
                if (form) form.reset();

                $('#asignatura_id').val('');
                $('#asig_curricular').prop('checked', true);
                $('#modalAsignaturaLabel').html(
                    '<i class="fa fa-plus-circle" style="margin-right: 6px;"></i> Nueva Asignatura');
            });

            // 4. RELLENAR MODAL AL HACER CLIC EN "EDITAR"
            $(document).on('click', '.btn-editar-asig', function() {
                const btn = $(this);

                $('#asignatura_id').val(btn.data('id'));
                $('#asig_area').val(btn.data('area-id'));
                $('#tipo_asignatura_id').val(btn.data('tipo-id') || 1);
                $('#asig_nombre').val(btn.data('nombre'));
                $('#asig_codigo').val(btn.data('codigo'));
                $('#asig_shortname').val(btn.data('shortname') || btn.data('nombre'));

                const curricular = parseInt(btn.data('curricular') ?? 1, 10);
                $('#asig_curricular').prop('checked', curricular === 1);

                $('#modalAsignaturaLabel').html(
                    '<i class="fa fa-pencil" style="margin-right: 6px;"></i> Editar Asignatura');
            });

            // 5. ENVÍO AJAX (CREAR O ACTUALIZAR)
            $('#form-asignatura').on('submit', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const form = this;
                const formData = new FormData(form);
                const baseAsignaturas = $(form).attr('action').replace(/\/$/, '');
                const idAsignatura = $('#asignatura_id').val();
                const urlDestino = idAsignatura !== '' ?
                    `${baseAsignaturas}/${idAsignatura}/update` :
                    baseAsignaturas;

                fetch(urlDestino, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(async res => {
                        const texto = await res.text();
                        try {
                            return JSON.parse(texto);
                        } catch (err) {
                            console.error(`HTTP ${res.status} en ${urlDestino}:`, texto);
                            Swal.fire({
                                icon: 'error',
                                title: `Error del Servidor (HTTP ${res.status})`,
                                html: `<div style="max-height:200px; overflow:auto; text-align:left; font-size:12px;">${texto}</div>`
                            });
                            return null;
                        }
                    })
                    .then(data => {
                        if (!data) return;

                        if (data.success || data.ok) {
                            $('#modalAsignatura').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: '¡Completado!',
                                text: data.mensaje || 'Asignatura guardada correctamente.',
                                timer: 1400,
                                showConfirmButton: false
                            }).then(() => location.reload());
                        } else if (data.errors) {
                            const primerError = Object.values(data.errors)[0];
                            Swal.fire('Validación', primerError, 'warning');
                        } else {
                            Swal.fire('Atención', data.mensaje || 'Verifica los datos ingresados.',
                                'warning');
                        }
                    })
                    .catch(err => {
                        console.error('Error de red:', err);
                        Swal.fire('Error de Red', err.message, 'error');
                    });
            });

            // 6. ELIMINAR ASIGNATURA CON SWEETALERT2
            $(document).on('click', '.btn-eliminar-asig', function() {
                const baseAsignaturas = $('#form-asignatura').attr('action').replace(/\/$/, '');
                const id = $(this).data('id');
                const urlEliminar = `${baseAsignaturas}/${id}/delete`;

                Swal.fire({
                    title: '¿Eliminar asignatura?',
                    text: 'Esta acción no se puede deshacer si no tiene calificaciones asociadas.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch(urlEliminar, {
                                method: 'POST',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(async res => {
                                const texto = await res.text();
                                try {
                                    return JSON.parse(texto);
                                } catch (e) {
                                    console.error(`HTTP ${res.status} en ${urlEliminar}:`,
                                        texto);
                                    throw new Error('Respuesta inválida del servidor');
                                }
                            })
                            .then(data => {
                                if (data.success || data.ok) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: '¡Eliminada!',
                                        text: data.mensaje ||
                                            'La asignatura fue eliminada.',
                                        timer: 1300,
                                        showConfirmButton: false
                                    }).then(() => location.reload());
                                } else {
                                    Swal.fire('No se puede eliminar', data.mensaje ||
                                        'Error al eliminar el registro.', 'error');
                                }
                            })
                            .catch(err => {
                                console.error('Error al eliminar:', err);
                                Swal.fire('Error',
                                    'Ocurrió un problema de conexión con el servidor.',
                                    'error');
                            });
                    }
                });
            });
        });
    </script>
@endsection
