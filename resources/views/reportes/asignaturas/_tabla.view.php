<table>
    <thead>
        <tr class="fila-cabecera-1">
            <th scope="col" rowspan="3" class="col-fija-1">Nro.</th>
            <th scope="col" rowspan="3" class="col-fija-2">Nómina</th>
            @foreach ($estructura as $p)
                <th scope="col" colspan="{{ $p['total_columnas'] }}">{{ mb_strtoupper($p['nombre'], 'UTF-8') }}</th>
            @endforeach
            <th scope="col" rowspan="3">PROMEDIO FINAL</th>
            <th scope="col" rowspan="3">SUPLETORIO</th>
        </tr>
        <tr class="fila-cabecera-2">
            @foreach ($estructura as $p)
                @foreach ($p['aportes'] as $a)
                    @php
                        $colspanAporte = count($a['insumos']) + ($a['tipo'] === 1 ? 1 : 0);
                    @endphp
                    <th colspan="{{ $colspanAporte }}">{{ mb_strtoupper($a['nombre'], 'UTF-8') }}</th>
                @endforeach
                <th rowspan="2">PROMEDIO</th>
            @endforeach
        </tr>
        <tr class="fila-cabecera-3">
            @foreach ($estructura as $p)
                @foreach ($p['aportes'] as $a)
                    @foreach ($a['insumos'] as $insumo)
                        <th>{{ mb_strtoupper($insumo['nombre'], 'UTF-8') }}</th>
                    @endforeach
                    @if ($a['tipo'] === 1)
                        <th>PROM.</th>
                    @endif
                @endforeach
            @endforeach
        </tr>
    </thead>

    <tbody>
        @foreach ($filas as $idx => $fila)
            <tr>
                <td class="col-fija-1">{{ $idx + 1 }}</td>
                <th scope="row" class="col-fija-2" style="text-align: left;">{{ $fila['nombre'] }}</th>

                @foreach ($fila['periodos'] as $per)
                    @foreach ($per['aportes'] as $ap)
                        @foreach ($ap['insumos'] as $ins)
                            <td style="{{ $ins['reprobada'] ? 'color: #dd4b39; font-weight: bold;' : '' }}">
                                {{ $ins['texto'] }}
                            </td>
                        @endforeach

                        @if ($ap['tipo'] === 1)
                            <td style="{{ $ap['reprobada'] ? 'color: #dd4b39;' : '' }}">
                                <b>{{ $ap['promedio_texto'] }}</b>
                            </td>
                        @endif
                    @endforeach

                    <td style="font-weight: bold; background-color: #f9f9f9; {{ $per['reprobada'] ? 'color: #dd4b39;' : '' }}">
                        {{ $per['promedio_texto'] }}
                    </td>
                @endforeach

                @php
                    $pf = $fila['promedio_final'];
                    if ($pf >= 0 && $pf <= 4) {
                        $estiloFinal = 'color: #ffffff; background-color: #dd4b39;';
                    } elseif ($pf > 4 && $pf < 7) {
                        $estiloFinal = 'color: #ffffff; background-color: #ff9800;';
                    } else {
                        $estiloFinal = 'color: #ffffff; background-color: #4caf50;';
                    }
                @endphp

                <td style="{{ $estiloFinal }}"><b>{{ $fila['promedio_texto'] }}</b></td>
                <td style="{{ ($fila['supletorio_valor'] > 0 && $fila['supletorio_valor'] < 7) ? 'color: #dd4b39; font-weight: bold;' : '' }}">
                    {{ $fila['supletorio_texto'] }}
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
