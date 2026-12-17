@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Reporte
            <small>Matriculados</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-header with-border">
                <div style="margin-top: 10px;">
                    <form id="form_reporte_matriculados" action="{{ $assetBase }}/reporte-matriculados/pdf"
                        target="_blank" method="POST" class="form-horizontal">
                        <div class="form-group">
                            <label for="cboParalelos" class="col-sm-1 control-label text-right">Paralelo:</label>

                            <div class="col-sm-9">
                                <select class="form-control fuente9" name="cboParalelos" id="cboParalelos">
                                    <option value="">-- Seleccione un paralelo --</option>
                                    @if (!empty($paralelos))
                                        @foreach ($paralelos as $p)
                                            <option value="{{ $p['id_paralelo'] }}">
                                                {{ $p['cu_nombre'] }} "{{ $p['pa_nombre'] }}" - {{ $p['es_figura'] }} - {{ $p['jo_nombre'] }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <div class="col-sm-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-file-pdf-o"></i> Ver Reporte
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
            $('#form_reporte_matriculados').on('submit', function(e) {
                const idParalelo = $('#cboParalelos').val();
                if (!idParalelo) {
                    e.preventDefault();
                    Swal.fire('Atención', 'Debe seleccionar un paralelo para generar el reporte.', 'warning');
                }
            });
        });
    </script>
@endsection
