@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('styles')
    <style>
        .ui-state-highlight {
            height: 38px;
            background-color: #fcf8e3 !important;
            border: 2px dashed #f39c12 !important;
        }
    </style>
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Especialidades y Figuras Profesionales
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
                                <input type="text" id="inputBuscarEspecialidad" class="form-control"
                                    placeholder="Buscar por nombre, figura o abreviatura...">
                            </div>
                        </div>
                        <div class="col-md-6 col-sm-12" style="margin-bottom: 8px;">
                            <select id="selectFiltroSubnivel" class="form-control input-sm">
                                <option value="">-- Todos los subniveles educativos --</option>
                                @if (!empty($subniveles))
                                    @foreach ($subniveles as $sub)
                                        <option value="{{ $sub['id'] }}">{{ $sub['nombre'] }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Botón de Acción Derecho -->
                <div class="col-md-4 col-sm-12 text-right">
                    <button type="button" class="btn btn-sm btn-success btn-nueva-esp" data-toggle="modal"
                        data-target="#modalEspecialidad">
                        <i class="fa fa-plus" style="margin-right: 4px;"></i> Nueva Especialidad
                    </button>
                </div>
            </div>

            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped table-hover" id="tablaEspecialidades">
                    <thead>
                        <tr style="background-color: #f9f9f9;">
                            <th style="width: 60px;" class="text-center">Orden</th>
                            <th>Abreviatura</th>
                            <th>Especialidad</th>
                            <th>Figura Profesional</th>
                            <th>Subnivel Educativo</th>
                            <th class="text-right" style="width: 110px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (!empty($especialidades))
                            @foreach ($especialidades as $esp)
                                <tr data-id="{{ $esp['id_especialidad'] }}" data-subnivel-id="{{ $esp['subnivel_id'] }}"
                                    style="cursor: move;">
                                    <td class="text-center orden-visual">
                                        <i class="fa fa-bars text-muted" style="margin-right: 4px;"></i>
                                        <span class="badge bg-blue badge-orden">{{ $esp['es_orden'] }}</span>
                                    </td>
                                    <td><span class="label label-default">{{ $esp['es_abreviatura'] }}</span></td>
                                    <td><strong>{{ $esp['es_nombre'] }}</strong></td>
                                    <td>{{ $esp['es_figura'] }}</td>
                                    <td>
                                        <span class="label label-info">
                                            {{ $esp['subnivel_nombre'] ?? 'Sin Subnivel' }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-xs btn-warning btn-editar-esp"
                                                data-toggle="modal" data-target="#modalEspecialidad"
                                                data-id="{{ $esp['id_especialidad'] }}"
                                                data-subnivel-id="{{ $esp['subnivel_id'] }}"
                                                data-nombre="{{ $esp['es_nombre'] }}"
                                                data-figura="{{ $esp['es_figura'] }}"
                                                data-abreviatura="{{ $esp['es_abreviatura'] }}"
                                                data-orden="{{ $esp['es_orden'] }}" title="Editar">
                                                <i class="fa fa-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-danger btn-xs btn-eliminar-esp"
                                                data-id="{{ $esp['id_especialidad'] }}" title="Eliminar">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="6" class="text-center text-muted" style="padding: 20px;">
                                    No hay especialidades registradas.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- MODAL: REGISTRO / EDICIÓN DE ESPECIALIDAD (AdminLTE 2 / Bootstrap 3) -->
    <div class="modal fade" id="modalEspecialidad" tabindex="-1" role="dialog" aria-labelledby="modalEspecialidadLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="form-especialidad" action="{{ $assetBase }}/gestion-especialidades" method="POST">
                    <input type="hidden" name="id" id="especialidad_id" value="">

                    <div class="modal-header bg-green">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="modalEspecialidadLabel">
                            <i class="fa fa-graduation-cap" style="margin-right: 6px;"></i> Gestionar Especialidad
                        </h4>
                    </div>

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="esp_subnivel">Subnivel Educativo <span class="text-danger">*</span></label>
                            <select class="form-control" name="subnivel_id" id="esp_subnivel" required>
                                <option value="">-- Seleccione un subnivel --</option>
                                @if (!empty($subniveles))
                                    @foreach ($subniveles as $sub)
                                        <option value="{{ $sub['id'] }}">{{ $sub['nombre'] }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="esp_nombre">Nombre de la Especialidad <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nombre" id="esp_nombre"
                                placeholder="Ej: Bachillerato Técnico" required maxlength="64">
                        </div>

                        <div class="form-group">
                            <label for="esp_figura">Figura Profesional / Mención <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="figura" id="esp_figura"
                                placeholder="Ej: Informática / Soporte Técnico" required maxlength="50">
                        </div>

                        <div class="row">
                            <div class="form-group col-md-12">
                                <label for="esp_abreviatura">Abreviatura <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" name="abreviatura"
                                    id="esp_abreviatura" placeholder="Ej: BT-INF" required maxlength="50">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-sm pull-left"
                            data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fa fa-save" style="margin-right: 4px;"></i> Guardar Especialidad
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            // 1. FILTRADO EN VIVO DE LA TABLA
            function filtrarTablaEspecialidades() {
                const texto = $('#inputBuscarEspecialidad').val().toLowerCase().trim();
                const subnivel = $('#selectFiltroSubnivel').val();

                $('#tablaEspecialidades tbody tr').each(function() {
                    const fila = $(this);
                    if (fila.find('td').length === 1) return;

                    const subnivelFila = String(fila.data('subnivel-id') || '');
                    const contenidoFila = fila.text().toLowerCase();

                    const coincideTexto = (texto === '' || contenidoFila.includes(texto));
                    const coincideSubnivel = (subnivel === '' || subnivelFila === subnivel);

                    fila.toggle(coincideTexto && coincideSubnivel);
                });
            }

            $('#inputBuscarEspecialidad').on('keyup input', filtrarTablaEspecialidades);
            $('#selectFiltroSubnivel').on('change', filtrarTablaEspecialidades);

            // 2. PREPARAR MODAL LIMPIO AL HACER CLIC EN "NUEVA ESPECIALIDAD"
            $(document).on('click', '.btn-nueva-esp', function() {
                const form = document.getElementById('form-especialidad');
                if (form) form.reset();

                $('#especialidad_id').val('');
                $('#modalEspecialidadLabel').html(
                    '<i class="fa fa-plus-circle" style="margin-right: 6px;"></i> Nueva Especialidad');
            });

            // 3. RELLENAR MODAL AL HACER CLIC EN "EDITAR"
            $(document).on('click', '.btn-editar-esp', function() {
                const btn = $(this);

                $('#especialidad_id').val(btn.data('id'));
                $('#esp_subnivel').val(btn.data('subnivel-id'));
                $('#esp_nombre').val(btn.data('nombre'));
                $('#esp_figura').val(btn.data('figura'));
                $('#esp_abreviatura').val(btn.data('abreviatura'));

                $('#modalEspecialidadLabel').html(
                    '<i class="fa fa-pencil" style="margin-right: 6px;"></i> Editar Especialidad');
            });

            // 4. ENVÍO AJAX DEL FORMULARIO (CREAR O ACTUALIZAR)
            $('#form-especialidad').on('submit', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const form = this;
                const formData = new FormData(form);
                const baseUrl = $(form).attr('action').replace(/\/$/, '');
                const id = $('#especialidad_id').val();
                const urlDestino = id !== '' ? `${baseUrl}/${id}/update` : baseUrl;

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
                            $('#modalEspecialidad').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: '¡Completado!',
                                text: data.mensaje || 'Especialidad guardada correctamente.',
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

            // 5. ELIMINAR ESPECIALIDAD CON SWEETALERT2
            $(document).on('click', '.btn-eliminar-esp', function() {
                const baseUrl = $('#form-especialidad').attr('action').replace(/\/$/, '');
                const id = $(this).data('id');
                const urlEliminar = `${baseUrl}/${id}/delete`;

                Swal.fire({
                    title: '¿Eliminar especialidad?',
                    text: 'Esta acción no se puede deshacer si no tiene cursos asociados.',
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
                                            'La especialidad fue eliminada.',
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

            // 6. HACER SORTABLE LA TABLA DE ESPECIALIDADES
            $('#tablaEspecialidades tbody').sortable({
                placeholder: 'ui-state-highlight',
                axis: 'y',
                cursor: 'move',
                items: 'tr[data-id]',
                helper: function(e, tr) {
                    const $originals = tr.children();
                    const $helper = tr.clone();
                    $helper.children().each(function(index) {
                        $(this).width($originals.eq(index).width());
                    });
                    return $helper;
                },
                update: function() {
                    const baseUrl = $('#form-especialidad').attr('action').replace(/\/$/, '');
                    const ordenIds = [];

                    // Actualizar números visualmente y recolectar IDs en el nuevo orden
                    $('#tablaEspecialidades tbody tr[data-id]').each(function(index) {
                        const nuevoOrden = index + 1;
                        $(this).find('.badge-orden').text(nuevoOrden);
                        $(this).find('.btn-editar-esp').data('orden', nuevoOrden);
                        ordenIds.push($(this).data('id'));
                    });

                    fetch(`${baseUrl}/reordenar`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                orden: ordenIds
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (!data.success && !data.ok) {
                                Swal.fire('Error', data.mensaje ||
                                    'No se pudo actualizar el orden.', 'error');
                            }
                        })
                        .catch(err => {
                            console.error('Error al reordenar especialidades:', err);
                            Swal.fire('Error', 'Error de conexión al guardar el orden.', 'error');
                        });
                }
            }).disableSelection();
        });
    </script>
@endsection
