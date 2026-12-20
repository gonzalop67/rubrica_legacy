@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Reportes
            <small>{{ $title }}</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-header with-border">
                <div style="margin-top: 10px;">
                    <form id="form_reporte_cuadro_final" action="{{ $assetBase }}/reporte-cuadro-final/excel"
                        target="_self" method="POST" class="form-horizontal">
                        <div class="form-group">
                            <label for="id_paralelo" class="col-sm-1 control-label text-right">Paralelo:</label>
                            <div class="col-sm-5">
                                <select class="form-control fuente9" name="id_paralelo" id="id_paralelo" required>
                                    <option value="">-- Seleccione un paralelo --</option>
                                    @if (!empty($paralelos))
                                        @foreach ($paralelos as $p)
                                            <option value="{{ $p['id_paralelo'] }}">
                                                {{ $p['cu_nombre'] }} "{{ $p['pa_nombre'] }}" - {{ $p['es_figura'] }}{{ !empty($p['jo_nombre']) ? ' - ' . $p['jo_nombre'] : '' }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <div class="col-sm-2">
                                <button type="submit" id="export_to_excel" class="btn btn-primary">
                                    <i class="fa fa-file-excel-o"></i> Exportar a Excel
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            $('#form_reporte_cuadro_final').on('submit', function(e) {
                const idParalelo = $('#id_paralelo').val();

                if (!idParalelo) {
                    e.preventDefault();
                    Swal.fire('Atención', 'Debe seleccionar un paralelo para exportar el reporte.', 'warning');
                }
            });
        });
    </script>
@endsection
