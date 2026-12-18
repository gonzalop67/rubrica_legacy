@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Reporte
            <small>Consolidado por Parcial</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-header with-border">
                <div style="margin-top: 10px;">
                    <form id="form_reporte_parciales" action="{{ $assetBase }}/reporte-parciales/excel" target="_blank"
                        method="POST" class="form-horizontal">
                        <div class="form-group">
                            <label for="cboPeriodos" class="col-sm-2 control-label text-right">Periodo:</label>
                            <div class="col-sm-10">
                                <select class="form-control fuente9" name="id_periodo_evaluacion" id="cboPeriodos" required>
                                    <option value="">-- Seleccione un periodo --</option>
                                    @if (!empty($periodos))
                                        @foreach ($periodos as $periodo)
                                            <option value="{{ $periodo['id_periodo_evaluacion'] }}">
                                                {{ $periodo['pe_nombre'] }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="cboAportes" class="col-sm-2 control-label text-right">Aporte:</label>
                            <div class="col-sm-10">
                                <select class="form-control fuente9" name="id_aporte_evaluacion" id="cboAportes" required
                                    disabled>
                                    <option value="">-- Seleccione un aporte --</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="cboParalelos" class="col-sm-2 control-label text-right">Paralelo:</label>
                            <div class="col-sm-10">
                                <select class="form-control fuente9" name="id_paralelo" id="cboParalelos" required>
                                    <option value="">-- Seleccione un paralelo --</option>
                                    @if (!empty($paralelos))
                                        @foreach ($paralelos as $p)
                                            <option value="{{ $p['id_paralelo'] }}">
                                                {{ $p['cu_nombre'] }} "{{ $p['pa_nombre'] }}" - {{ $p['es_figura'] }}
                                                @if (!empty($p['jo_nombre']))
                                                    - {{ $p['jo_nombre'] }}
                                                @endif
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="col-sm-offset-2 col-sm-10">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-file-excel-o"></i> Ver Reporte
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
            $('#cboPeriodos').on('change', function() {
                const idPeriodo = $(this).val();
                const $cboAportes = $('#cboAportes');

                $cboAportes.html('<option value="">-- Seleccione un aporte --</option>').prop('disabled',
                    true);

                if (!idPeriodo) {
                    return;
                }

                $.post('{{ $assetBase }}/reporte-parciales/aportes', {
                    id_periodo_evaluacion: idPeriodo
                }, function(res) {
                    if (res.ok && res.aportes) {
                        let opciones = '<option value="">-- Seleccione un aporte --</option>';
                        res.aportes.forEach(function(item) {
                            opciones +=
                                `<option value="${item.id_aporte_evaluacion}">${item.ap_nombre}</option>`;
                        });
                        $cboAportes.html(opciones).prop('disabled', false);
                    } else {
                        Swal.fire('Atención',
                            'No se encontraron aportes para el periodo seleccionado.', 'warning'
                            );
                    }
                }, 'json').fail(function() {
                    Swal.fire('Error', 'No se pudieron cargar los aportes de evaluación.', 'error');
                });
            });

            $('#form_reporte_parciales').on('submit', function(e) {
                const idPeriodo = $('#cboPeriodos').val();
                const idAporte = $('#cboAportes').val();
                const idParalelo = $('#cboParalelos').val();

                if (!idPeriodo) {
                    e.preventDefault();
                    Swal.fire('Atención', 'Debe seleccionar un periodo de evaluación.', 'warning');
                    return;
                }

                if (!idAporte) {
                    e.preventDefault();
                    Swal.fire('Atención', 'Debe seleccionar un aporte de evaluación.', 'warning');
                    return;
                }

                if (!idParalelo) {
                    e.preventDefault();
                    Swal.fire('Atención', 'Debe seleccionar un paralelo para generar el reporte.',
                        'warning');
                }
            });
        });
    </script>
@endsection
