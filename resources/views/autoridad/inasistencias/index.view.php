@extends('layout.app')

@section('title')
    {{ $title ?? 'Definir Inasistencias' }}
@endsection

@section('content')
<section class="content-header">
    <h1>
        Definir Inasistencias
        <small>Catálogo de tipos de asistencia e inasistencia</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-list-alt"></i> Listado de Inasistencias</h3>
            <div class="box-tools pull-right">
                <button type="button" class="btn btn-success btn-sm" id="btn-nueva-inasistencia">
                    <i class="fa fa-plus"></i> Nueva Inasistencia
                </button>
            </div>
        </div>

        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped table-hover" id="tablaInasistencias">
                <thead>
                    <tr class="bg-primary">
                        <th style="width: 60px;" class="text-center">Nro.</th>
                        <th style="width: 70px;" class="text-center">ID</th>
                        <th>Nombre</th>
                        <th style="width: 160px;" class="text-center">Abreviatura</th>
                        <th style="width: 120px;" class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tbody_inasistencias">
                    @php $nro = 1; @endphp
                    @foreach($inasistencias as $item)
                        <tr>
                            <td class="text-center">{{ $nro++ }}</td>
                            <td class="text-center">{{ $item['id_inasistencia'] }}</td>
                            <td><strong>{{ $item['in_nombre'] }}</strong></td>
                            <td class="text-center"><span class="label label-info" style="font-size: 12px;">{{ $item['in_abreviatura'] }}</span></td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <button type="button" class="btn btn-warning btn-xs btn-editar" data-id="{{ $item['id_inasistencia'] }}" title="Editar">
                                        <i class="fa fa-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-danger btn-xs btn-eliminar" data-id="{{ $item['id_inasistencia'] }}" title="Eliminar">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- MODAL NUEVA / EDITAR INASISTENCIA -->
<div class="modal fade" id="modalInasistencia" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <button type="button" class="close" data-dismiss="modal" style="color: #fff;">&times;</button>
                <h4 class="modal-title" id="modalTituloInasistencia">Nueva Inasistencia</h4>
            </div>
            <form id="form_inasistencia" action="{{ $assetBase }}/definir-inasistencias" method="post">
                <div class="modal-body">
                    <input type="hidden" id="id_inasistencia" name="id_inasistencia" value="0">

                    <div class="form-group">
                        <label for="in_nombre">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="in_nombre" name="in_nombre" placeholder="Ej: Falta Injustificada" maxlength="40" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="in_abreviatura">Abreviatura <span class="text-danger">*</span></label>
                        <input type="text" class="form-control text-uppercase" id="in_abreviatura" name="in_abreviatura" placeholder="Ej: FI" maxlength="10" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success" id="btn-guardar-inasistencia">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    const baseUrl = $('#form_inasistencia').attr('action').replace(/\/$/, '');

    function recargarTabla() {
        fetch(`${baseUrl}/listar`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            const $tbody = $('#tbody_inasistencias');
            $tbody.empty();

            if (!data.items || data.items.length === 0) {
                $tbody.html('<tr><td colspan="5" class="text-center text-muted">No se han definido inasistencias...</td></tr>');
                return;
            }

            data.items.forEach((item, index) => {
                $tbody.append(`
                    <tr>
                        <td class="text-center">${index + 1}</td>
                        <td class="text-center">${item.id_inasistencia}</td>
                        <td><strong>${item.in_nombre}</strong></td>
                        <td class="text-center"><span class="label label-info" style="font-size: 12px;">${item.in_abreviatura}</span></td>
                        <td class="text-center">
                            <div class="btn-group">
                                <button type="button" class="btn btn-warning btn-xs btn-editar" data-id="${item.id_inasistencia}" title="Editar">
                                    <i class="fa fa-pencil"></i>
                                </button>
                                <button type="button" class="btn btn-danger btn-xs btn-eliminar" data-id="${item.id_inasistencia}" title="Eliminar">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `);
            });
        });
    }

    // Abrir modal para crear
    $('#btn-nueva-inasistencia').on('click', function() {
        $('#form_inasistencia')[0].reset();
        $('#id_inasistencia').val('0');
        $('#modalTituloInasistencia').text('Nueva Inasistencia');
        $('#btn-guardar-inasistencia').text('Guardar');
        $('#modalInasistencia').modal('show');
    });

    // Abrir modal para editar
    $(document).on('click', '.btn-editar', function() {
        const id = $(this).data('id');

        fetch(`${baseUrl}/${id}/edit`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(resp => {
            if (!resp.ok) {
                Swal.fire('Error', resp.mensaje || 'No se pudo cargar el registro.', 'error');
                return;
            }
            $('#id_inasistencia').val(resp.data.id_inasistencia);
            $('#in_nombre').val(resp.data.in_nombre);
            $('#in_abreviatura').val(resp.data.in_abreviatura);
            $('#modalTituloInasistencia').text('Editar Inasistencia');
            $('#btn-guardar-inasistencia').text('Actualizar');
            $('#modalInasistencia').modal('show');
        });
    });

    // Guardar o Actualizar
    $('#form_inasistencia').on('submit', function(e) {
        e.preventDefault();
        const id = $('#id_inasistencia').val();
        const esEdicion = (id && id !== '0');
        const endpoint = esEdicion ? `${baseUrl}/${id}/update` : baseUrl;

        const $btn = $('#btn-guardar-inasistencia').prop('disabled', true);

        fetch(endpoint, {
            method: 'POST',
            body: new FormData(this),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(resp => {
            if (resp.ok) {
                $('#modalInasistencia').modal('hide');
                recargarTabla();
                Swal.fire({
                    icon: 'success',
                    title: '¡Éxito!',
                    text: resp.mensaje,
                    timer: 1300,
                    showConfirmButton: false
                });
            } else {
                Swal.fire('Atención', resp.mensaje || 'No se pudo procesar.', 'warning');
            }
        })
        .finally(() => $btn.prop('disabled', false));
    });

    // Eliminar
    $(document).on('click', '.btn-eliminar', function() {
        const id = $(this).data('id');

        Swal.fire({
            title: '¿Eliminar esta inasistencia?',
            text: 'Esta acción no se puede deshacer.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then(result => {
            if (result.isConfirmed) {
                fetch(`${baseUrl}/${id}/delete`, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(resp => {
                    if (resp.ok) {
                        recargarTabla();
                        Swal.fire({
                            icon: 'success',
                            title: '¡Eliminado!',
                            text: resp.mensaje,
                            timer: 1300,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire('Error', resp.mensaje || 'No se pudo eliminar.', 'error');
                    }
                });
            }
        });
    });
});
</script>
@endsection
