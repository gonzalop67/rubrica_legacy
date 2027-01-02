@extends('layout.app')

@section('title')
    {{ $title ?? 'Reporte Anual' }}
@endsection

@section('content')
<section class="content-header">
    <h1>
        Reporte Consolidado del Período Lectivo
        <small>Cuadro general de promedios finales anuales por paralelo</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-file-excel-o"></i> Seleccione el Paralelo</h3>
        </div>

        <div class="box-body">
            <form id="formulario_anual" action="{{ $assetBase }}/reporte-anual-autoridad/excel" method="post" class="form-horizontal">
                <div class="form-group">
                    <label for="cboParalelos" class="col-sm-2 control-label">Paralelo <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <select class="form-control select2" id="cboParalelos" name="id_paralelo" style="width: 100%;" required>
                            <option value="">-- Seleccione un paralelo --</option>
                            @foreach($paralelos as $par)
                                <option value="{{ $par['id_paralelo'] }}">
                                    {{ $par['cu_nombre'] }} "{{ $par['pa_nombre'] }}" - {{ $par['es_figura'] }} ({{ $par['jo_nombre'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group" id="ver_reporte" style="display: none; margin-top: 15px;">
                    <div class="col-sm-offset-2 col-sm-10">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-download"></i> Generar Reporte Excel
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

    $(document).on('change select2:select', '#cboParalelos', function() {
        const idParalelo = $(this).val();
        if (idParalelo) {
            $('#ver_reporte').fadeIn();
        } else {
            $('#ver_reporte').fadeOut();
        }
    });
});
</script>
@endsection
