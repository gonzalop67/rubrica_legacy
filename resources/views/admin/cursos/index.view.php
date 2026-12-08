@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Cursos y Grados Académicos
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
                                <input type="text" id="inputBuscarCurso" class="form-control"
                                    placeholder="Buscar por nombre o abreviatura...">
                            </div>
                        </div>
                        <div class="col-md-6 col-sm-12" style="margin-bottom: 8px;">
                            <select id="selectFiltroEspecialidad" class="form-control input-sm">
                                <option value="">-- Todas las especialidades / figuras --</option>
                                @if (!empty($especialidades))
                                    @foreach ($especialidades as $esp)
                                        <option value="{{ $esp['id_especialidad'] }}">
                                            {{ $esp['subnivel_nombre'] }} - {{ $esp['es_figura'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Botón de Acción Derecho -->
                <div class="col-md-4 col-sm-12 text-right">
                    <button type="button" class="btn btn-sm btn-success btn-nuevo-curso" data-toggle="modal"
                        data-target="#modalCurso">
                        <i class="fa fa-plus" style="margin-right: 4px;"></i> Nuevo Curso
                    </button>
                </div>
            </div>

            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped table-hover" id="tablaCursos">
                    <thead>
                        <tr style="background-color: #f9f9f9;">
                            <th style="width: 75px;" class="text-center">Orden</th>
                            <th>Abreviatura</th>
                            <th>Curso / Grado</th>
                            <th>Especialidad / Figura</th>
                            <th>Subnivel Educativo</th>
                            <th class="text-right" style="width: 110px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (!empty($cursos))
                            @foreach ($cursos as $cur)
                                <tr data-id="{{ $cur['id_curso'] }}" data-orden="{{ $cur['cu_orden'] }}"
                                    data-especialidad-id="{{ $cur['id_especialidad'] }}">
                                    <td class="text-center col-orden" style="cursor: move;"
                                        title="Arrastrar para reordenar">
                                        <i class="fa fa-bars text-muted drag-icon" style="margin-right: 4px;"></i>
                                        <span>{{ $cur['cu_orden'] }}</span>
                                    </td>
                                    <td><span class="label label-default">{{ $cur['cu_abreviatura'] }}</span></td>
                                    <td>
                                        <strong>{{ $cur['cu_nombre'] }}</strong>
                                        <br><small class="text-muted">{{ $cur['cu_shortname'] }}</small>
                                    </td>
                                    <td>{{ $cur['especialidad_figura'] }}</td>
                                    <td>
                                        <span class="label label-info">
                                            {{ $cur['subnivel_nombre'] ?? 'Sin Subnivel' }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-xs btn-warning btn-editar-curso"
                                                data-toggle="modal" data-target="#modalCurso"
                                                data-id="{{ $cur['id_curso'] }}"
                                                data-especialidad-id="{{ $cur['id_especialidad'] }}"
                                                data-nombre="{{ $cur['cu_nombre'] }}"
                                                data-shortname="{{ $cur['cu_shortname'] }}"
                                                data-abreviatura="{{ $cur['cu_abreviatura'] }}"
                                                data-orden="{{ $cur['cu_orden'] }}"
                                                data-curso-superior="{{ $cur['id_curso_superior'] ?? 0 }}" title="Editar">
                                                <i class="fa fa-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-danger btn-xs btn-eliminar-curso"
                                                data-id="{{ $cur['id_curso'] }}" title="Eliminar">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="6" class="text-center text-muted" style="padding: 20px;">
                                    No hay cursos registrados.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- MODAL: REGISTRO / EDICIÓN DE CURSO (AdminLTE 2 / Bootstrap 3) -->
    <div class="modal fade" id="modalCurso" tabindex="-1" role="dialog" aria-labelledby="modalCursoLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="form-curso" action="{{ $assetBase }}/gestion-cursos" method="POST">
                    <input type="hidden" name="id" id="curso_id" value="">

                    <div class="modal-header bg-green">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="modalCursoLabel">
                            <i class="fa fa-sitemap" style="margin-right: 6px;"></i> Gestionar Curso
                        </h4>
                    </div>

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="cur_especialidad">Especialidad / Figura Profesional <span
                                    class="text-danger">*</span></label>
                            <select class="form-control" name="id_especialidad" id="cur_especialidad" required>
                                <option value="">-- Seleccione una especialidad --</option>
                                @if (!empty($especialidades))
                                    @foreach ($especialidades as $esp)
                                        <option value="{{ $esp['id_especialidad'] }}">
                                            {{ $esp['subnivel_nombre'] }} - {{ $esp['es_figura'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="row">
                            <div class="form-group col-md-8">
                                <label for="cur_nombre">Nombre del Curso <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nombre" id="cur_nombre"
                                    placeholder="Ej: Primer Año de Bachillerato Técnico" required maxlength="64">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="cur_abreviatura">Abreviatura <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" name="abreviatura"
                                    id="cur_abreviatura" placeholder="Ej: 1RO BT" required maxlength="24">
                            </div>
                        </div>

                        <div class="row">
                            <div class="form-group col-md-8">
                                <label for="cur_shortname">Nombre Corto (Reportes) <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="shortname" id="cur_shortname"
                                    placeholder="Ej: 1ro. Bach. Técnico" required maxlength="64">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="cur_orden">Orden</label>
                                <input type="number" class="form-control" name="orden" id="cur_orden" value="1"
                                    min="0">
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="cur_superior">Curso Superior (Para promoción de año)</label>
                            <select class="form-control" name="id_curso_superior" id="cur_superior">
                                <option value="0">-- Ninguno (Último año / Graduación) --</option>
                                @if (!empty($cursos))
                                    @foreach ($cursos as $curSup)
                                        <option value="{{ $curSup['id_curso'] }}">
                                            {{ $curSup['cu_nombre'] }} ({{ $curSup['especialidad_figura'] }})
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-sm pull-left"
                            data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fa fa-save" style="margin-right: 4px;"></i> Guardar Curso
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
            const $tbody = $('#tablaCursos tbody');

            // 1. FILTRADO EN VIVO DE LA TABLA (Y BLOQUEO AUTOMÁTICO DE SORTABLE AL FILTRAR)
            function filtrarTablaCursos() {
                const texto = $('#inputBuscarCurso').val().toLowerCase().trim();
                const especialidad = $('#selectFiltroEspecialidad').val();
                const hayFiltroActivo = (texto !== '' || especialidad !== '');

                $tbody.find('tr').each(function() {
                    const fila = $(this);
                    if (fila.find('td').length === 1) return;

                    const espFila = String(fila.data('especialidad-id') || '');
                    const contenidoFila = fila.text().toLowerCase();

                    const coincideTexto = (texto === '' || contenidoFila.includes(texto));
                    const coincideEsp = (especialidad === '' || espFila === especialidad);

                    fila.toggle(coincideTexto && coincideEsp);
                });

                // Deshabilitar arrastrar mientras hay un filtro para no sobrescribir órdenes ocultos
                if ($.fn.sortable && $tbody.hasClass('ui-sortable')) {
                    if (hayFiltroActivo) {
                        $tbody.sortable('disable');
                        $tbody.find('.col-orden').css('cursor', 'not-allowed').attr('title',
                            'Limpia los filtros para reordenar');
                        $tbody.find('.drag-icon').css('opacity', '0.35');
                    } else {
                        $tbody.sortable('enable');
                        $tbody.find('.col-orden').css('cursor', 'move').attr('title', 'Arrastrar para reordenar');
                        $tbody.find('.drag-icon').css('opacity', '1');
                    }
                }
            }

            $('#inputBuscarCurso').on('keyup input', filtrarTablaCursos);
            $('#selectFiltroEspecialidad').on('change', filtrarTablaCursos);

            // 2. AUTOCOMPLETAR NOMBRE CORTO AL CREAR
            $('#cur_nombre').on('input', function() {
                if ($('#curso_id').val() === '') {
                    $('#cur_shortname').val($(this).val().substring(0, 64));
                }
            });

            // 3. PREPARAR MODAL LIMPIO AL HACER CLIC EN "NUEVO CURSO"
            $(document).on('click', '.btn-nuevo-curso', function() {
                const form = document.getElementById('form-curso');
                if (form) form.reset();

                $('#curso_id').val('');
                const totalFilas = $tbody.find('tr[data-id]').length;
                $('#cur_orden').val(totalFilas + 1);
                $('#cur_superior').val(0);
                $('#modalCursoLabel').html(
                    '<i class="fa fa-plus-circle" style="margin-right: 6px;"></i> Nuevo Curso');
            });

            // 4. RELLENAR MODAL AL HACER CLIC EN "EDITAR"
            $(document).on('click', '.btn-editar-curso', function() {
                const btn = $(this);

                $('#curso_id').val(btn.data('id'));
                $('#cur_especialidad').val(btn.data('especialidad-id'));
                $('#cur_nombre').val(btn.data('nombre'));
                $('#cur_shortname').val(btn.data('shortname'));
                $('#cur_abreviatura').val(btn.data('abreviatura'));
                $('#cur_orden').val(btn.data('orden') ?? 1);
                $('#cur_superior').val(btn.data('curso-superior') ?? 0);

                $('#modalCursoLabel').html(
                    '<i class="fa fa-pencil" style="margin-right: 6px;"></i> Editar Curso');
            });

            // 5. ENVÍO AJAX DEL FORMULARIO (CREAR O ACTUALIZAR)
            $('#form-curso').on('submit', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const form = this;
                const formData = new FormData(form);
                const baseUrl = $(form).attr('action').replace(/\/$/, '');
                const id = $('#curso_id').val();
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
                            $('#modalCurso').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: '¡Completado!',
                                text: data.mensaje || 'Curso guardado correctamente.',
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

            // 6. ELIMINAR CURSO CON SWEETALERT2
            $(document).on('click', '.btn-eliminar-curso', function() {
                const baseUrl = $('#form-curso').attr('action').replace(/\/$/, '');
                const id = $(this).data('id');
                const urlEliminar = `${baseUrl}/${id}/delete`;

                Swal.fire({
                    title: '¿Eliminar curso?',
                    text: 'Esta acción no se puede deshacer si no tiene paralelos asociados.',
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
                                        title: '¡Eliminado!',
                                        text: data.mensaje || 'El curso fue eliminado.',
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

            // 7. REORDENAMIENTO DRAG & DROP CON JQUERY UI SORTABLE
            $('#tablaCursos tbody').sortable({
                items: 'tr[data-id]',
                cancel: 'button, a, .btn-group',
                cursor: 'move',
                opacity: 0.85,
                helper: function(e, tr) {
                    const $originals = tr.children();
                    const $helper = tr.clone();
                    $helper.children().each(function(index) {
                        $(this).width($originals.eq(index).width());
                    });
                    return $helper;
                },
                update: function(event, ui) {
                    const positions = [];
                    $(this).children('tr[data-id]').each(function(index) {
                        const nuevoOrden = index + 1;
                        $(this).attr('data-orden', nuevoOrden);
                        $(this).find('.col-orden span').text(nuevoOrden);
                        positions.push([
                            parseInt($(this).attr('data-id'), 10),
                            nuevoOrden
                        ]);
                    });
                    console.log('Enviando nuevo orden:', positions);
                    saveNewPositions(positions);
                }
            });

            function saveNewPositions(positions) {
                if (!positions || positions.length === 0) return;

                const baseUrl = $('#form-curso').attr('action').replace(/\/$/, '');

                fetch(`${baseUrl}/reordenar`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            positions: positions
                        })
                    })
                    .then(async res => {
                        const texto = await res.text();
                        try {
                            return JSON.parse(texto);
                        } catch (err) {
                            console.error(`Error HTTP ${res.status} al reordenar:`, texto);
                            Swal.fire('Error', `Respuesta inválida del servidor (HTTP ${res.status})`,
                                'error');
                            return null;
                        }
                    })
                    .then(data => {
                        if (!data) return;
                        if (!data.ok) {
                            Swal.fire('Error', data.mensaje || 'No se pudo guardar el nuevo orden.', 'error');
                        }
                    })
                    .catch(err => console.error('Error de red al reordenar:', err));
            }
        });
    </script>
@endsection
