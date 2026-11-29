@extends('layout.app')

@section('title')
    Papelera de Tipos de Periodos de Evaluación
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Tipos de Periodos de Evaluación Eliminados (Papelera)
            <small>Registros eliminados temporalmente</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-danger">
            <div class="box-header with-border">
                <div class="row">
                    <div class="col-sm-6">
                        <a href="{{ $assetBase }}/tipos_periodo" class="btn btn-default btn-sm">
                            <i class="fa fa-arrow-left"></i> Volver al Listado de Tipos de Periodos de Evaluación
                        </a>
                    </div>
                    <div class="col-sm-6">
                        <form action="{{ $assetBase }}/tipos_periodo/wastebasket" method="GET" role="search"
                            class="pull-right" style="margin: 0;">
                            <div class="input-group input-group-sm" style="width: 250px;">
                                <input type="text" name="search" class="form-control"
                                    value="{{ $_GET['search'] ?? '' }}" placeholder="Buscar en papelera...">
                                <span class="input-group-btn">
                                    <button type="submit" class="btn btn-default"><i class="fa fa-search"></i></button>
                                </span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="box-body table-responsive">
                @if (!empty($tipos_periodo['data']) && count($tipos_periodo['data']) > 0)
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Descripción</th>
                                <th>Slug</th>
                                <th>Eliminado el</th>
                                <th class="text-center" style="width: 110px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $contador = ($roles['from'] ?? 1) - 1;
                            @endphp
                            @foreach ($tipos_periodo['data'] as $tipo_periodo)
                                @php
                                    $contador++;
                                @endphp
                                <tr>
                                    <td>{{ $contador }}</td>
                                    <td>{{ $tipo_periodo['tp_descripcion'] }}</td>
                                    <td><code>{{ $tipo_periodo['tp_slug'] }}</code></td>
                                    <td>{{ $tipo_periodo['deleted_at'] }}</td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-success btn-xs"
                                                onclick="confirmarRestauracion({{ $tipo_periodo['id_tipo_periodo'] }})"
                                                title="Restaurar Tipo de Periodo de Evaluación">
                                                <i class="fa fa-undo"></i>
                                            </button>
                                            <button type="button" class="btn btn-danger btn-xs"
                                                onclick="confirmarEliminacionDefinitiva({{ $tipo_periodo['id_tipo_periodo'] }})"
                                                title="Eliminar Permanentemente">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @include('includes.pagination')
                @else
                    <div class="alert alert-info text-center">
                        La papelera está vacía.
                    </div>
                @endif
            </div>
        </div>
    </section>

    <script>
        function confirmarRestauracion(idTipoPeriodo) {
            Swal.fire({
                title: '¿Restaurar tipo de periodo de evaluación?',
                text: "El tipo de periodo de evaluación volverá a estar activo en la lista principal.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#00a65a',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, restaurar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`${base_url}/tipos_periodo/${idTipoPeriodo}/restore`, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success || data.ok) {
                                Swal.fire('¡Restaurado!', data.message || data.mensaje ||
                                        'El perfil ha sido activado.', 'success')
                                    .then(() => location.reload());
                            } else {
                                Swal.fire('Error', data.message || data.mensaje ||
                                    'No se pudo restaurar el perfil.', 'error');
                            }
                        })
                        .catch(() => {
                            Swal.fire('Error', 'Ocurrió un fallo en la comunicación con el servidor.', 'error');
                        });
                }
            });
        }

        function confirmarEliminacionDefinitiva(idTipoPeriodo) {
            Swal.fire({
                title: '¿Eliminar permanentemente?',
                text: "Esta acción no se puede deshacer de ninguna manera.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar definitivamente',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`${base_url}/tipos_periodo/${idTipoPeriodo}/destroy`, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success || data.ok) {
                                Swal.fire('¡Eliminado!', data.mensaje || data.message ||
                                        'El perfil ha sido borrado para siempre.', 'success')
                                    .then(() => location.reload());
                            } else {
                                Swal.fire({
                                    title: data.titulo || 'No se puede eliminar',
                                    text: data.mensaje || data.message,
                                    icon: 'error'
                                });
                            }
                        })
                        .catch(() => {
                            Swal.fire('Error', 'Ocurrió un fallo en la comunicación con el servidor.', 'error');
                        });
                }
            });
        }
    </script>
@endsection
