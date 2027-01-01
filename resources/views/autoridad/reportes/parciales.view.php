@extends('layout.app')

@section('title')
    {{ $title ?? 'Reporte de Parciales' }}
@endsection

@section('content')
<section class="content-header">
    <h1>
        Reporte Consolidado de Parciales
        <small>Cuadro general de calificaciones por paralelo y aporte</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-file-excel-o"></i> Parámetros del Reporte</h3>
        </div>

        <div class="box-body">
            <form id="formulario_periodo" action="{{ $assetBase }}/reporte-parciales-autoridad/excel" method="post" class="form-horizontal">
                <div class="form-group">
                    <label for="cboPeriodos" class="col-sm-2 control-label">Período <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <select class="form-control select2" id="cboPeriodos" name="id_periodo_evaluacion" style="width: 100%;" required>
                            <option value="">-- Seleccione un período de evaluación --</option>
                            @foreach($periodos as $pe)
                                <option value="{{ $pe['id_periodo_evaluacion'] }}">{{ $pe['pe_nombre'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="cboAportes" class="col-sm-2 control-label">Aporte <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <select class="form-control select2" id="cboAportes" name="id_aporte_evaluacion" style="width: 100%;" required disabled>
                            <option value="">-- Seleccione un período primero --</option>
                        </select>
                    </div>
                </div>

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
    const baseUrl = $('#formulario_periodo').attr('action').replace(/\/excel$/, '');

    $('.select2').select2();

    function actualizarBotonReporte() {
        const periodo  = $('#cboPeriodos').val();
        const aporte   = $('#cboAportes').val();
        const paralelo = $('#cboParalelos').val();

        if (periodo && aporte && paralelo) {
            $('#ver_reporte').fadeIn();
        } else {
            $('#ver_reporte').fadeOut();
        }
    }

    $(document).on('change select2:select', '#cboPeriodos', function() {
        const idPeriodo = $(this).val();
        const $cboAportes = $('#cboAportes');

        $cboAportes.empty().append('<option value="">-- Cargando aportes... --</option>').prop('disabled', true).trigger('change.select2');
        actualizarBotonReporte();

        if (!idPeriodo) {
            $cboAportes.empty().append('<option value="">-- Seleccione un período primero --</option>').trigger('change.select2');
            return;
        }

        const params = new URLSearchParams();
        params.append('id_periodo_evaluacion', idPeriodo);

        fetch(`${baseUrl}/aportes`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: params
        })
        .then(res => res.json())
        .then(data => {
            $cboAportes.empty().append('<option value="">-- Seleccione un aporte de evaluación --</option>');
            if (data.ok && Array.isArray(data.aportes)) {
                data.aportes.forEach(ap => {
                    $cboAportes.append(`<option value="${ap.id_aporte_evaluacion}">${ap.ap_nombre}</option>`);
                });
            }
            $cboAportes.prop('disabled', false).trigger('change.select2');
        });
    });

    $(document).on('change select2:select', '#cboAportes, #cboParalelos', function() {
        actualizarBotonReporte();
    });
});
</script>
@endsection
