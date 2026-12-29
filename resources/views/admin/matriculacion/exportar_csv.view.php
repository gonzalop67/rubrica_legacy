@extends('layout.app')

@section('title')
    {{ $title ?? 'Exportar a CSV' }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Exportar a CSV
            <small>Nómina de estudiantes por paralelo</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-file-excel-o"></i> Seleccione el Paralelo</h3>
            </div>

            <div class="box-body">
                <form id="form_exportar_csv" action="{{ $assetBase }}/exportar-csv/descargar" method="POST"
                    class="form-horizontal">
                    <div class="form-group">
                        <label for="id_paralelo" class="col-sm-2 control-label">Paralelo <span
                                class="text-danger">*</span></label>

                        <div class="col-sm-7">
                            <select class="form-control select2" name="id_paralelo" id="id_paralelo" style="width: 100%;"
                                required>
                                <option value="">-- Seleccione un paralelo --</option>
                                @foreach ($paralelos as $par)
                                    <option value="{{ $par['id_paralelo'] }}">
                                        {{ $par['cu_nombre'] }} "{{ $par['pa_nombre'] }}" - {{ $par['es_figura'] }}
                                        ({{ $par['jo_nombre'] }})
                                    </option>
                                @endforeach
                            </select>
                            <span class="help-block text-danger" id="mensaje_error" style="display:none;">Debe seleccionar
                                un paralelo de la lista.</span>
                        </div>

                        <div class="col-sm-3">
                            <button type="submit" id="export_csv" class="btn btn-info btn-block">
                                <i class="fa fa-download"></i> Exportar a CSV
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            $('.select2').select2();

            $('#form_exportar_csv').on('submit', function(e) {
                const idParalelo = $('#id_paralelo').val();
                if (!idParalelo || idParalelo === '') {
                    e.preventDefault();
                    $('#mensaje_error').fadeIn();
                    return false;
                }
                $('#mensaje_error').hide();
            });
        });
    </script>
@endsection
