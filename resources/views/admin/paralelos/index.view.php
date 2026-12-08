@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Paralelos del Periodo Lectivo
            <small>Panel de Administración</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-primary">
            <div class="box-header with-border">
                <div class="col-md-6 col-sm-12" style="margin-bottom: 5px;">
                    <div class="input-group input-group-sm">
                        <span class="input-group-addon"><i class="fa fa-search"></i></span>
                        <input type="text" id="inputBuscarParalelo" class="form-control"
                            placeholder="Buscar paralelo por curso, letra o jornada...">
                    </div>
                </div>

                <div class="col-md-6 col-sm-12 text-right">
                    <button type="button" class="btn btn-sm btn-success btn-nuevo-paralelo" data-toggle="modal"
                        data-target="#modalParalelo">
                        <i class="fa fa-plus" style="margin-right: 4px;"></i> Nuevo Paralelo
                    </button>
                </div>
            </div>

            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped table-hover" id="tablaParalelos">
                    <thead>
                        <tr style="background-color: #f9f9f9;">
                            <th style="width: 70px;" class="text-center">Orden</th>
                            <th>Curso / Grado</th>
                            <th class="text-center" style="width: 90px;">Paralelo</th>
                            <th>Especialidad / Figura</th>
                            <th>Jornada</th>
                            <th>Subnivel</th>
                            <th class="text-right" style="width: 110px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (!empty($paralelos))
                            @foreach ($paralelos as $par)
                                <tr data-id="{{ $par['id_paralelo'] }}" data-orden="{{ $par['pa_orden'] }}"
                                    data-curso-id="{{ $par['id_curso'] }}" data-jornada-id="{{ $par['id_jornada'] }}">
                                    <td class="text-center col-orden" style="cursor: move;"
                                        title="Arrastrar para reordenar">
                                        <i class="fa fa-bars text-muted drag-icon" style="margin-right: 4px;"></i>
                                        <span>{{ $par['pa_orden'] }}</span>
                                    </td>
                                    <td>
                                        <strong>{{ $par['cu_nombre'] }}</strong>
                                        <br><small class="text-muted">{{ $par['cu_shortname'] }}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-blue" style="font-size: 13px;">{{ $par['pa_nombre'] }}</span>
                                    </td>
                                    <td>{{ $par['es_figura'] }}</td>
                                    <td><span
                                            class="label label-default">{{ $par['jornada_nombre'] ?? 'Sin Jornada' }}</span>
                                    </td>
                                    <td><span
                                            class="label label-info">{{ $par['subnivel_nombre'] ?? 'Sin Subnivel' }}</span>
                                    </td>
                                    <td class="text-right">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-xs btn-warning btn-editar-paralelo"
                                                data-toggle="modal" data-target="#modalParalelo"
                                                data-id="{{ $par['id_paralelo'] }}" data-curso-id="{{ $par['id_curso'] }}"
                                                data-jornada-id="{{ $par['id_jornada'] }}"
                                                data-nombre="{{ $par['pa_nombre'] }}" data-orden="{{ $par['pa_orden'] }}"
                                                title="Editar">
                                                <i class="fa fa-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-danger btn-xs btn-eliminar-paralelo"
                                                data-id="{{ $par['id_paralelo'] }}" title="Eliminar">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="7" class="text-center text-muted" style="padding: 20px;">
                                    No hay paralelos registrados en este periodo lectivo.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- MODAL: REGISTRO / EDICIÓN DE PARALELO -->
    <div class="modal fade" id="modalParalelo" tabindex="-1" role="dialog" aria-labelledby="modalParaleloLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="form-paralelo" action="{{ $assetBase }}/gestion-paralelos" method="POST">
                    <input type="hidden" name="id" id="paralelo_id" value="">

                    <div class="modal-header bg-green">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="modalParaleloLabel">
                            <i class="fa fa-columns" style="margin-right: 6px;"></i> Gestionar Paralelo
                        </h4>
                    </div>

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="par_curso">Curso / Grado <span class="text-danger">*</span></label>
                            <select class="form-control" name="id_curso" id="par_curso" required>
                                <option value="">-- Seleccione un curso --</option>
                                @if (!empty($cursos))
                                    @foreach ($cursos as $cur)
                                        <option value="{{ $cur['id_curso'] }}">
                                            {{ $cur['cu_shortname'] }} - {{ $cur['es_figura'] }}
                                            ({{ $cur['subnivel_nombre'] }})
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="par_jornada">Jornada <span class="text-danger">*</span></label>
                            <select class="form-control" name="id_jornada" id="par_jornada" required>
                                <option value="">-- Seleccione una jornada --</option>
                                @if (!empty($jornadas))
                                    @foreach ($jornadas as $jor)
                                        <option value="{{ $jor['id_jornada'] }}">{{ $jor['jo_nombre'] }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="row">
                            <div class="form-group col-md-8">
                                <label for="par_nombre">Paralelo (Letra / Código) <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" name="pa_nombre"
                                    id="par_nombre" placeholder="Ej: A, B, C..." required maxlength="5">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="par_orden">Orden</label>
                                <input type="number" class="form-control" name="pa_orden" id="par_orden"
                                    value="1" min="0">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-sm pull-left"
                            data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fa fa-save" style="margin-right: 4px;"></i> Guardar Paralelo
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
            // 1. BÚSQUEDA RÁPIDA EN VIVO
            $('#inputBuscarParalelo').on('keyup input', function() {
                const texto = $(this).val().toLowerCase().trim();

                $('#tablaParalelos tbody tr').each(function() {
                    const fila = $(this);
                    if (fila.find('td').length === 1) return;
                    fila.toggle(texto === '' || fila.text().toLowerCase().includes(texto));
                });

                if (typeof $.fn.sortable === 'function' && $('#tablaParalelos tbody').data('ui-sortable')) {
                    if (texto !== '') {
                        $('#tablaParalelos tbody').sortable('disable');
                        $('.col-orden').css('cursor', 'not-allowed');
                    } else {
                        $('#tablaParalelos tbody').sortable('enable');
                        $('.col-orden').css('cursor', 'move');
                    }
                }
            });

            // 2. NUEVO PARALELO
            $(document).on('click', '.btn-nuevo-paralelo', function() {
                const form = document.getElementById('form-paralelo');
                if (form) form.reset();

                $('#paralelo_id').val('');
                const totalFilas = $('#tablaParalelos tbody tr[data-id]').length;
                $('#par_orden').val(totalFilas + 1);
                $('#modalParaleloLabel').html(
                    '<i class="fa fa-plus-circle" style="margin-right: 6px;"></i> Nuevo Paralelo');
            });

            // 3. EDITAR PARALELO
            $(document).on('click', '.btn-editar-paralelo', function() {
                const btn = $(this);

                $('#paralelo_id').val(btn.data('id'));
                $('#par_curso').val(btn.data('curso-id'));
                $('#par_jornada').val(btn.data('jornada-id'));
                $('#par_nombre').val(btn.data('nombre'));
                $('#par_orden').val(btn.data('orden') ?? 1);

                $('#modalParaleloLabel').html(
                    '<i class="fa fa-pencil" style="margin-right: 6px;"></i> Editar Paralelo');
            });

            // 4. GUARDAR (CREAR / ACTUALIZAR)
            $('#form-paralelo').on('submit', function(e) {
                e.preventDefault();
                const form = this;
                const formData = new FormData(form);
                const baseUrl = $(form).attr('action').replace(/\/$/, '');
                const id = $('#paralelo_id').val();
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
                            console.error(`HTTP ${res.status}:`, texto);
                            Swal.fire('Error', `Error del servidor (HTTP ${res.status})`, 'error');
                            return null;
                        }
                    })
                    .then(data => {
                        if (!data) return;
                        if (data.ok) {
                            $('#modalParalelo').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: '¡Completado!',
                                text: data.mensaje,
                                timer: 1400,
                                showConfirmButton: false
                            }).then(() => location.reload());
                        } else if (data.errors) {
                            Swal.fire('Validación', Object.values(data.errors)[0], 'warning');
                        } else {
                            Swal.fire('Atención', data.mensaje || 'Verifica los datos.', 'warning');
                        }
                    });
            });

            // 5. ELIMINAR
            $(document).on('click', '.btn-eliminar-paralelo', function() {
                const baseUrl = $('#form-paralelo').attr('action').replace(/\/$/, '');
                const id = $(this).data('id');

                Swal.fire({
                    title: '¿Eliminar paralelo?',
                    text: 'Esta acción no se puede deshacer si no tiene matrículas asociadas.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch(`${baseUrl}/${id}/delete`, {
                                method: 'POST',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(res => res.json())
                            .then(data => {
                                if (data.ok) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: '¡Eliminado!',
                                        text: data.mensaje,
                                        timer: 1300,
                                        showConfirmButton: false
                                    }).then(() => location.reload());
                                } else {
                                    Swal.fire('No se puede eliminar', data.mensaje, 'error');
                                }
                            });
                    }
                });
            });

            // 6. REORDENAMIENTO DRAG & DROP CON JQUERY UI SORTABLE
            if (typeof $.fn.sortable === 'function') {
                $('#tablaParalelos tbody').sortable({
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

                        const baseUrl = $('#form-paralelo').attr('action').replace(/\/$/, '');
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
                            .then(res => res.json())
                            .then(data => {
                                if (!data.ok) {
                                    Swal.fire('Error', data.mensaje ||
                                        'No se pudo guardar el nuevo orden.', 'error');
                                }
                            })
                            .catch(err => console.error('Error al reordenar:', err));
                    }
                });
            }
        });
    </script>
@endsection
