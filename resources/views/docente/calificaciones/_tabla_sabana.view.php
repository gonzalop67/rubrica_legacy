<?php
$truncarDosDecimales = function ($valor) {
    if ($valor == 0) {
        return 0;
    }
    return floor(($valor + 0.000001) * 100) / 100;
};

$letraANumeroCualitativo = function (string $letra): ?float {
    $mapa = [
        'A+' => 10.0,
        'A-' => 9.0,
        'B+' => 8.5,
        'B-' => 8.0,
        'C+' => 7.5,
        'C-' => 7.0,
        'D+' => 6.0,
        'D-' => 5.0,
        'E+' => 4.0,
        'E-' => 3.0,
    ];
    return $mapa[strtoupper(trim($letra))] ?? null;
};

$numeroALetraCualitativo = function (float $promedio): string {
    if ($promedio <= 0) {
        return '-';
    }
    if ($promedio >= 9.5) {
        return 'A+';
    }
    if ($promedio >= 9.0) {
        return 'A-';
    }
    if ($promedio >= 8.5) {
        return 'B+';
    }
    if ($promedio >= 8.0) {
        return 'B-';
    }
    if ($promedio >= 7.5) {
        return 'C+';
    }
    if ($promedio >= 7.0) {
        return 'C-';
    }
    if ($promedio >= 6.0) {
        return 'D+';
    }
    if ($promedio >= 5.0) {
        return 'D-';
    }
    if ($promedio >= 4.0) {
        return 'E+';
    }
    return 'E-';
};
?>

@if ($idTipoAsignatura === 1)
    <!-- =====================================================================
         TABLA CUANTITATIVA NUMÉRICA
         ===================================================================== -->
    <table class="table table-bordered table-condensed text-center"
        style="font-size: 12px; margin-bottom: 0; border-collapse: separate; border-spacing: 0;">
        <thead>
            <tr>
                <th rowspan="3"
                    style="vertical-align: middle; background-color: #1a3a5c; color: white; min-width: 40px; border: 1px solid #122840;">
                    Nro.</th>
                <th rowspan="3"
                    style="vertical-align: middle; background-color: #1a3a5c; color: white; min-width: 240px; text-align: left; padding-left: 10px; border: 1px solid #122840;">
                    NÓMINA DE ESTUDIANTES</th>

                @foreach ($estructura as $p)
                    @php
                        $colspanPeriodo = 0;
                        foreach ($p['aportes'] as $a) {
                            $cantInsumos = count($a['insumos']);
                            $colspanPeriodo += $cantInsumos;
                            if ($a['tipo'] == 1 && $cantInsumos > 1) {
                                $colspanPeriodo += 1;
                            }
                        }
                        $colspanPeriodo += 1;
                    @endphp
                    <th colspan="{{ $colspanPeriodo }}"
                        style="background-color: #245269; color: white; border: 1px solid #1a3a5c; padding: 6px;">
                        {{ mb_strtoupper($p['nombre'], 'UTF-8') }}
                    </th>
                @endforeach

                <th rowspan="3"
                    style="vertical-align: middle; background-color: #1a3a5c; color: white; min-width: 85px; border: 1px solid #122840;">
                    PROMEDIO<br>FINAL</th>
                @if ($idRubricaSupletorio > 0)
                    <th rowspan="3"
                        style="vertical-align: middle; background-color: #8a6d3b; color: white; min-width: 85px; border: 1px solid #66512c;">
                        EXAMEN<br>SUPLET.</th>
                @endif
                <th rowspan="3"
                    style="vertical-align: middle; background-color: #1a3a5c; color: white; min-width: 110px; border: 1px solid #122840;">
                    ESTADO</th>
            </tr>

            <tr>
                @foreach ($estructura as $p)
                    @foreach ($p['aportes'] as $a)
                        @php
                            $cantInsumos = count($a['insumos']);
                            $colspanAporte = $cantInsumos + ($a['tipo'] == 1 && $cantInsumos > 1 ? 1 : 0);
                            $estaCerrado = strtoupper(trim($a['estado'] ?? 'A')) === 'C';
                            $iconoCandado = $estaCerrado
                                ? ' <i class="fa fa-lock text-warning" title="Aporte cerrado"></i>'
                                : '';
                        @endphp
                        <th colspan="{{ $colspanAporte }}"
                            style="background-color: #31708f; color: white; border: 1px solid #245269; padding: 5px; font-size: 11px;">
                            {{ mb_strtoupper($a['nombre'], 'UTF-8') }}{!! $iconoCandado !!}
                        </th>
                    @endforeach
                    <th rowspan="2"
                        style="vertical-align: middle; background-color: #245269; color: #fcf8e3; min-width: 75px; border: 1px solid #1a3a5c; font-size: 11px;">
                        PROM.<br>PERIODO</th>
                @endforeach
            </tr>

            <tr>
                @foreach ($estructura as $p)
                    @foreach ($p['aportes'] as $a)
                        @php $cantInsumos = count($a['insumos']); @endphp
                        @foreach ($a['insumos'] as $insumo)
                            <th title="{{ $insumo['nombre'] }}"
                                style="background-color: #3c8dbc; color: white; min-width: 65px; border: 1px solid #2c6c91; padding: 4px; font-size: 11px;">
                                {{ mb_strtoupper($insumo['abreviatura'], 'UTF-8') }}
                            </th>
                        @endforeach
                        @if ($a['tipo'] == 1 && $cantInsumos > 1)
                            <th
                                style="background-color: #2c6c91; color: #dff0d8; min-width: 65px; border: 1px solid #1f4e69; padding: 4px; font-size: 11px;">
                                PROM.</th>
                        @endif
                    @endforeach
                @endforeach
            </tr>
        </thead>

        <tbody>
            @php $contadorNro = 1; @endphp
            @foreach ($estudiantes as $estudiante)
                @php
                    $idEstActual = (int) $estudiante['id_estudiante'];
                    $esRetirado = ($estudiante['es_retirado'] ?? 'N') === 'S';
                    $sumaPeriodosGeneral = 0;
                    $conteoPeriodosGeneral = 0;
                @endphp
                <tr class="row-alumno-sabana">
                    <td style="font-weight: bold; background-color: #f9f9f9; vertical-align: middle;">
                        {{ $contadorNro++ }}</td>
                    <td style="text-align: left; font-weight: 500; vertical-align: middle; white-space: nowrap;">
                        <span class="text-muted small" style="margin-right: 5px;">[{{ $idEstActual }}]</span>
                        <b>{{ $estudiante['nombre_completo'] }}</b>
                    </td>

                    @foreach ($estructura as $p)
                        @php $promedioPonderadoPeriodo = 0; @endphp

                        @foreach ($p['aportes'] as $a)
                            @php
                                $estaCerrado = strtoupper(trim($a['estado'] ?? 'A')) === 'C';
                                $tieneAutorizacion = isset($cacheAutorizaciones[$idEstActual][(int) $a['id']]);
                                $celdaBloqueada = $estaCerrado && !$tieneAutorizacion;

                                $inputDisabled = $celdaBloqueada ? 'disabled' : '';
                                $fondoBloqueado = $celdaBloqueada
                                    ? 'background-color: #eeeeee; cursor: not-allowed; color: #777 !important;'
                                    : ($tieneAutorizacion && $estaCerrado
                                        ? 'background-color: #fcf8e3; box-shadow: inset 0 0 0 1px #f39c12;'
                                        : 'background: transparent;');
                                $tituloAutorizado =
                                    $tieneAutorizacion && $estaCerrado
                                        ? 'title="Edición autorizada por Autoridad"'
                                        : '';

                                $cantInsumos = count($a['insumos']);
                                $sumaInsumos = 0;
                                $factor = $a['ponderacion'] > 1 ? $a['ponderacion'] / 100 : $a['ponderacion'];
                            @endphp

                            @foreach ($a['insumos'] as $insumo)
                                @php
                                    $idRub = (int) $insumo['id'];
                                    $tieneNota = isset($cacheNotas[$idEstActual][$idRub]);
                                    $notaNum = $tieneNota ? (float) $cacheNotas[$idEstActual][$idRub] : 0;
                                    $textoMostrar =
                                        $tieneNota && $notaNum > 0 ? number_format($notaNum, 2, '.', '') : '-';
                                    $sumaInsumos += $notaNum;
                                    $colorInput =
                                        $notaNum > 0 && $notaNum < 7
                                            ? 'color: #dd4b39; font-weight: bold;'
                                            : ($notaNum >= 7
                                                ? 'color: #3c763d;'
                                                : '');
                                @endphp
                                <td
                                    style="padding: 0; vertical-align: middle; {{ $celdaBloqueada ? 'background-color: #eeeeee;' : '' }}">
                                    <input type="text" class="form-control excel-cell text-center"
                                        value="{{ $textoMostrar }}" data-estudiante="{{ $idEstActual }}"
                                        data-rubrica="{{ $idRub }}" data-aporte="{{ $a['id'] }}"
                                        data-periodo="{{ $p['id'] }}" data-tipo-aporte="{{ $a['tipo'] }}"
                                        data-ponderacion="{{ $factor }}" {!! $tituloAutorizado !!}
                                        {{ $inputDisabled }}
                                        style="width: 100%; height: 34px; border: none; {{ $fondoBloqueado }} {{ $colorInput }}">
                                </td>
                            @endforeach

                            @php
                                $promAporte = $cantInsumos > 0 ? $truncarDosDecimales($sumaInsumos / $cantInsumos) : 0;
                                $promedioPonderadoPeriodo += $promAporte * $factor;
                            @endphp

                            @if ($a['tipo'] == 1 && $cantInsumos > 1)
                                @php
                                    $estiloPromAp =
                                        $sumaInsumos > 0 && $promAporte < 7
                                            ? 'color: #dd4b39; background-color: #f2dede;'
                                            : ($sumaInsumos > 0 && $promAporte >= 7
                                                ? 'color: #3c763d; background-color: #dff0d8;'
                                                : 'color: #333; background-color: #f5f5f5;');
                                @endphp
                                <td class="promedio-aporte-dinamico" data-estudiante="{{ $idEstActual }}"
                                    data-aporte="{{ $a['id'] }}" data-periodo="{{ $p['id'] }}"
                                    style="vertical-align: middle; font-weight: bold; {{ $estiloPromAp }}">
                                    <b>{{ $sumaInsumos == 0 ? '-' : number_format($promAporte, 2, '.', '') }}</b>
                                </td>
                            @endif
                        @endforeach

                        @php
                            $promPeriodo = round($promedioPonderadoPeriodo, 2);
                            if ($promPeriodo > 0) {
                                $sumaPeriodosGeneral += $promPeriodo;
                                $conteoPeriodosGeneral++;
                            }
                            $estiloPromPer =
                                $promPeriodo == 0
                                    ? 'color: #999; background-color: #f5f5f5;'
                                    : ($promPeriodo < 7
                                        ? 'color: #dd4b39; background-color: #f2dede;'
                                        : 'color: #3c763d; background-color: #dff0d8;');
                        @endphp
                        <td class="promedio-periodo-dinamico" data-estudiante="{{ $idEstActual }}"
                            data-periodo="{{ $p['id'] }}"
                            style="vertical-align: middle; font-weight: bold; {{ $estiloPromPer }}">
                            <b>{{ $promPeriodo == 0 ? '-' : number_format($promPeriodo, 2, '.', '') }}</b>
                        </td>
                    @endforeach

                    @php
                        $promFinalBase =
                            $conteoPeriodosGeneral > 0 ? round($sumaPeriodosGeneral / $conteoPeriodosGeneral, 2) : 0;
                        $notaSup =
                            $idRubricaSupletorio > 0 && isset($cacheNotas[$idEstActual][$idRubricaSupletorio])
                                ? (float) $cacheNotas[$idEstActual][$idRubricaSupletorio]
                                : 0;
                        $promFinalMostrar = $promFinalBase;

                        if ($promFinalBase >= 4 && $promFinalBase < 7 && $notaSup >= 7) {
                            $promFinalMostrar = 7.0;
                        }

                        if ($promFinalMostrar == 0) {
                            $estiloFinal = 'color: #999; background-color: #f5f5f5;';
                        } elseif ($promFinalMostrar <= 4) {
                            $estiloFinal = 'color: #dd4b39; background-color: #f2dede;';
                        } elseif ($promFinalMostrar < 7) {
                            $estiloFinal = 'color: #8a6d3b; background-color: #fcf8e3;';
                        } else {
                            $estiloFinal = 'color: #3c763d; background-color: #dff0d8;';
                        }
                    @endphp

                    <td class="promedio-final-dinamico"
                        data-prom-base="{{ number_format($promFinalBase, 2, '.', '') }}"
                        style="vertical-align: middle; font-weight: bold; {{ $estiloFinal }}">
                        <b>{{ $promFinalMostrar == 0 ? '-' : number_format($promFinalMostrar, 2, '.', '') }}</b>
                    </td>

                    @if ($idRubricaSupletorio > 0)
                        @php
                            $habilitaSup = !$esRetirado && $promFinalBase >= 4 && $promFinalBase < 7;
                            $textoSup = $notaSup > 0 ? number_format($notaSup, 2, '.', '') : '-';
                            $estiloTdSup =
                                $notaSup >= 7
                                    ? 'background-color: #dff0d8;'
                                    : ($notaSup > 0
                                        ? 'background-color: #f2dede;'
                                        : (!$habilitaSup
                                            ? 'background-color: #eeeeee;'
                                            : ''));
                        @endphp
                        <td style="padding: 0; vertical-align: middle; {{ $estiloTdSup }}">
                            <input type="text" class="form-control excel-cell text-center"
                                value="{{ $textoSup }}" data-estudiante="{{ $idEstActual }}"
                                data-rubrica="{{ $idRubricaSupletorio }}" data-tipo-aporte="3"
                                {{ $habilitaSup ? '' : 'disabled' }}
                                style="width: 100%; height: 34px; border: none; box-shadow: none; background: transparent; font-weight: bold; {{ !$habilitaSup ? 'cursor: not-allowed; color: #999;' : '' }}">
                        </td>
                    @endif

                    @php
                        if ($esRetirado) {
                            $textoEstado = 'RETIRADO';
                            $estiloEstado = 'color: #777; background-color: #eeeeee;';
                        } elseif ($promFinalMostrar == 0) {
                            $textoEstado = '-';
                            $estiloEstado = 'color: #999; background-color: #f5f5f5;';
                        } elseif ($promFinalMostrar >= 7) {
                            $textoEstado = 'APROBADO';
                            $estiloEstado = 'color: #3c763d; background-color: #dff0d8;';
                        } elseif ($promFinalBase >= 4 && $promFinalBase < 7) {
                            $textoEstado = 'SUPLETORIO';
                            $estiloEstado = 'color: #8a6d3b; background-color: #fcf8e3;';
                        } else {
                            $textoEstado = 'REPROBADO';
                            $estiloEstado = 'color: #dd4b39; background-color: #f2dede;';
                        }
                    @endphp
                    <td class="estado-alumno-dinamico"
                        style="vertical-align: middle; font-weight: bold; font-size: 11px; {{ $estiloEstado }}">
                        <b>{{ $textoEstado }}</b>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <!-- =====================================================================
         TABLA CUALITATIVA DE LETRAS (A+ a E-)
         ===================================================================== -->
    @php
        $escalaEcuador = [
            'A+' => '#2b542c',
            'A-' => '#3c763d',
            'B+' => '#245269',
            'B-' => '#31708f',
            'C+' => '#66512c',
            'C-' => '#8a6d3b',
            'D+' => '#a94442',
            'D-' => '#ce8483',
            'E+' => '#d9534f',
            'E-' => '#dd4b39',
            'S/N' => '#cccccc',
        ];
    @endphp
    <table class="table table-bordered table-condensed text-center"
        style="font-size: 12px; margin-bottom: 0; border-collapse: separate; border-spacing: 0;">
        <thead>
            <tr>
                <th rowspan="3"
                    style="vertical-align: middle; background-color: #1a3a5c; color: white; min-width: 40px; border: 1px solid #122840;">
                    Nro.</th>
                <th rowspan="3"
                    style="vertical-align: middle; background-color: #1a3a5c; color: white; min-width: 240px; text-align: left; padding-left: 10px; border: 1px solid #122840;">
                    NÓMINA DE ESTUDIANTES</th>

                @foreach ($estructura as $p)
                    @php
                        $colspanPeriodo = 0;
                        foreach ($p['aportes'] as $a) {
                            $cantInsumos = count($a['insumos']);
                            $colspanPeriodo += $cantInsumos + ($a['tipo'] == 1 && $cantInsumos > 1 ? 1 : 0);
                        }
                        $colspanPeriodo += 1;
                    @endphp
                    <th colspan="{{ $colspanPeriodo }}"
                        style="background-color: #245269; color: white; border: 1px solid #1a3a5c; padding: 6px;">
                        {{ mb_strtoupper($p['nombre'], 'UTF-8') }}
                    </th>
                @endforeach

                <th rowspan="3"
                    style="vertical-align: middle; background-color: #1a3a5c; color: white; min-width: 90px; border: 1px solid #122840;">
                    PROMEDIO<br>FINAL</th>
            </tr>

            <tr>
                @foreach ($estructura as $p)
                    @foreach ($p['aportes'] as $a)
                        @php
                            $cantInsumos = count($a['insumos']);
                            $colspanAporte = $cantInsumos + ($a['tipo'] == 1 && $cantInsumos > 1 ? 1 : 0);
                            $estaCerrado = strtoupper(trim($a['estado'] ?? 'A')) === 'C';
                            $iconoCandado = $estaCerrado
                                ? ' <i class="fa fa-lock text-warning" title="Aporte cerrado"></i>'
                                : '';
                        @endphp
                        <th colspan="{{ $colspanAporte }}"
                            style="background-color: #31708f; color: white; border: 1px solid #245269; padding: 5px; font-size: 11px;">
                            {{ mb_strtoupper($a['nombre'], 'UTF-8') }}{!! $iconoCandado !!}
                        </th>
                    @endforeach
                    <th rowspan="2"
                        style="vertical-align: middle; background-color: #245269; color: #fcf8e3; min-width: 75px; border: 1px solid #1a3a5c; font-size: 11px;">
                        PROM.<br>PERIODO</th>
                @endforeach
            </tr>

            <tr>
                @foreach ($estructura as $p)
                    @foreach ($p['aportes'] as $a)
                        @php $cantInsumos = count($a['insumos']); @endphp
                        @foreach ($a['insumos'] as $insumo)
                            <th title="{{ $insumo['nombre'] }}"
                                style="background-color: #3c8dbc; color: white; min-width: 65px; border: 1px solid #2c6c91; padding: 4px; font-size: 11px;">
                                {{ mb_strtoupper($insumo['abreviatura'], 'UTF-8') }}
                            </th>
                        @endforeach
                        @if ($a['tipo'] == 1 && $cantInsumos > 1)
                            <th
                                style="background-color: #2c6c91; color: #dff0d8; min-width: 65px; border: 1px solid #1f4e69; padding: 4px; font-size: 11px;">
                                PROM.</th>
                        @endif
                    @endforeach
                @endforeach
            </tr>
        </thead>

        <tbody>
            @php $contadorNro = 1; @endphp
            @foreach ($estudiantes as $estudiante)
                @php
                    $idEstActual = (int) $estudiante['id_estudiante'];
                    $sumaPeriodosNum = 0;
                    $cantPeriodosNum = 0;
                @endphp
                <tr class="row-alumno-sabana">
                    <td style="font-weight: bold; background-color: #f9f9f9; vertical-align: middle;">
                        {{ $contadorNro++ }}</td>
                    <td style="text-align: left; font-weight: 500; vertical-align: middle; white-space: nowrap;">
                        <span class="text-muted small" style="margin-right: 5px;">[{{ $idEstActual }}]</span>
                        <b>{{ $estudiante['nombre_completo'] }}</b>
                    </td>

                    @foreach ($estructura as $p)
                        @php
                            $sumaPonderadaPeriodo = 0;
                            $sumaFactorPeriodo = 0;
                        @endphp

                        @foreach ($p['aportes'] as $a)
                            @php
                                $estaCerrado = strtoupper(trim($a['estado'] ?? 'A')) === 'C';
                                $tieneAutorizacion = isset($cacheAutorizaciones[$idEstActual][(int) $a['id']]);
                                $celdaBloqueada = $estaCerrado && !$tieneAutorizacion;

                                $inputDisabled = $celdaBloqueada ? 'disabled' : '';
                                $fondoBloqueado = $celdaBloqueada
                                    ? 'background-color: #eeeeee; cursor: not-allowed; color: #777 !important;'
                                    : ($tieneAutorizacion && $estaCerrado
                                        ? 'background-color: #fcf8e3; box-shadow: inset 0 0 0 1px #f39c12;'
                                        : 'background: transparent;');
                                $tituloAutorizado =
                                    $tieneAutorizacion && $estaCerrado
                                        ? 'title="Edición autorizada por Autoridad"'
                                        : '';

                                $totalInsumos = count($a['insumos']);
                                $sumaInsumosNum = 0;
                                $cantInsumosNum = 0;
                                $factor = $a['ponderacion'] > 1 ? $a['ponderacion'] / 100 : $a['ponderacion'];
                            @endphp

                            @foreach ($a['insumos'] as $insumo)
                                @php
                                    $idRub = (int) $insumo['id'];
                                    $notaLetra = isset($cacheNotas[$idEstActual][$idRub])
                                        ? trim($cacheNotas[$idEstActual][$idRub])
                                        : '-';
                                    $valorNum = $letraANumeroCualitativo($notaLetra);
                                    if ($valorNum !== null) {
                                        $sumaInsumosNum += $valorNum;
                                        $cantInsumosNum++;
                                    }
                                    $colorLetraActual = $escalaEcuador[$notaLetra] ?? '#333';
                                @endphp
                                <td
                                    style="padding: 0; vertical-align: middle; min-width: 65px; {{ $celdaBloqueada ? 'background-color: #eeeeee;' : '' }}">
                                    <select class="excel-cell text-center" data-estudiante="{{ $idEstActual }}"
                                        data-rubrica="{{ $idRub }}" data-aporte="{{ $a['id'] }}"
                                        data-periodo="{{ $p['id'] }}" data-tipo-aporte="{{ $a['tipo'] }}"
                                        data-ponderacion="{{ $factor }}" {!! $tituloAutorizado !!}
                                        {{ $inputDisabled }}
                                        style="width: 100%; height: 34px; border: none; padding: 2px; outline: none; {{ $fondoBloqueado }} font-weight: bold; color: {{ $colorLetraActual }}; text-align-last: center;">
                                        <option value="-">-</option>
                                        <optgroup label="APRENDIZAJE ALCANZADO (DA)"
                                            style="color:#3c763d; font-style:normal;">
                                            <option value="A+" {{ $notaLetra == 'A+' ? 'selected' : '' }}
                                                style="color:#2b542c; font-weight:bold;">A+ (Alcanzado Superior)
                                            </option>
                                            <option value="A-" {{ $notaLetra == 'A-' ? 'selected' : '' }}
                                                style="color:#3c763d; font-weight:bold;">A- (Alcanzado Alto)</option>
                                        </optgroup>
                                        <optgroup label="APRENDIZAJE EN PROCESO (EP)"
                                            style="color:#31708f; font-style:normal;">
                                            <option value="B+" {{ $notaLetra == 'B+' ? 'selected' : '' }}
                                                style="color:#245269; font-weight:bold;">B+ (En Proceso Superior)
                                            </option>
                                            <option value="B-" {{ $notaLetra == 'B-' ? 'selected' : '' }}
                                                style="color:#31708f; font-weight:bold;">B- (En Proceso Alto)</option>
                                            <option value="C+" {{ $notaLetra == 'C+' ? 'selected' : '' }}
                                                style="color:#66512c; font-weight:bold;">C+ (En Proceso Medio)</option>
                                            <option value="C-" {{ $notaLetra == 'C-' ? 'selected' : '' }}
                                                style="color:#8a6d3b; font-weight:bold;">C- (En Proceso Básico)
                                            </option>
                                        </optgroup>
                                        <optgroup label="APRENDIZAJE INICIADO (EI)"
                                            style="color:#a94442; font-style:normal;">
                                            <option value="D+" {{ $notaLetra == 'D+' ? 'selected' : '' }}
                                                style="color:#a94442; font-weight:bold;">D+ (Iniciado Avanzado)
                                            </option>
                                            <option value="D-" {{ $notaLetra == 'D-' ? 'selected' : '' }}
                                                style="color:#ce8483; font-weight:bold;">D- (Iniciado Medio)</option>
                                            <option value="E+" {{ $notaLetra == 'E+' ? 'selected' : '' }}
                                                style="color:#d9534f; font-weight:bold;">E+ (Iniciado Básico)</option>
                                            <option value="E-" {{ $notaLetra == 'E-' ? 'selected' : '' }}
                                                style="color:#dd4b39; font-weight:bold;">E- (Intervención Urgente)
                                            </option>
                                            <option value="S/N" {{ $notaLetra == 'S/N' ? 'selected' : '' }}
                                                style="color:grey; font-weight:bold;">S/N (Sin Nota)</option>
                                        </optgroup>
                                    </select>
                                </td>
                            @endforeach

                            @php
                                $promAporteNum =
                                    $cantInsumosNum > 0 ? $truncarDosDecimales($sumaInsumosNum / $cantInsumosNum) : 0;
                                $letraPromAporte = $numeroALetraCualitativo($promAporteNum);
                                $colorPromAporte = $escalaEcuador[$letraPromAporte] ?? '#777';
                                if ($promAporteNum > 0 && $factor > 0) {
                                    $sumaPonderadaPeriodo += $promAporteNum * $factor;
                                    $sumaFactorPeriodo += $factor;
                                }
                            @endphp

                            @if ($a['tipo'] == 1 && $totalInsumos > 1)
                                <td class="promedio-aporte-dinamico" data-estudiante="{{ $idEstActual }}"
                                    data-aporte="{{ $a['id'] }}" data-periodo="{{ $p['id'] }}"
                                    style="vertical-align: middle; background-color:#f5f5f5; font-weight: bold; color: {{ $colorPromAporte }};">
                                    <b>{{ $letraPromAporte }}</b>
                                </td>
                            @endif
                        @endforeach

                        @php
                            $promPeriodoNum =
                                $sumaFactorPeriodo > 0
                                    ? $truncarDosDecimales($sumaPonderadaPeriodo / $sumaFactorPeriodo)
                                    : 0;
                            $letraPromPeriodo = $numeroALetraCualitativo($promPeriodoNum);
                            $colorPromPeriodo = $escalaEcuador[$letraPromPeriodo] ?? '#777';
                            if ($promPeriodoNum > 0) {
                                $sumaPeriodosNum += $promPeriodoNum;
                                $cantPeriodosNum++;
                            }
                        @endphp
                        <td class="promedio-periodo-dinamico" data-estudiante="{{ $idEstActual }}"
                            data-periodo="{{ $p['id'] }}"
                            style="vertical-align: middle; background-color:#f5f5f5; font-weight: bold; color: {{ $colorPromPeriodo }};">
                            <b>{{ $letraPromPeriodo }}</b>
                        </td>
                    @endforeach

                    @php
                        $promFinalNum =
                            $cantPeriodosNum > 0 ? $truncarDosDecimales($sumaPeriodosNum / $cantPeriodosNum) : 0;
                        $letraPromFinal = $numeroALetraCualitativo($promFinalNum);
                        $colorPromFinal = $escalaEcuador[$letraPromFinal] ?? '#777';
                    @endphp
                    <td class="promedio-final-dinamico" data-estudiante="{{ $idEstActual }}"
                        style="vertical-align: middle; font-weight: bold; background-color: #f5f5f5; color: {{ $colorPromFinal }};">
                        <b>{{ $letraPromFinal }}</b>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
