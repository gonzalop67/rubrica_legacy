@extends('layout.app')

@section('title')
    {{ $title ?? 'Horarios de Clase' }}
@endsection

@section('content')
<section class="content-header">
    <h1>
        Horarios de Clase
        <small>Consulta del horario semanal por paralelo</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-calendar"></i> Filtros de Consulta</h3>
        </div>

        <div class="box-body">
            <div class="row">
                <div class="col-md-5">
                    <div class="form-group">
                        <label for="cboHorarios">Horario Base <span class="text-danger">*</span></label>
                        <select class="form-control select2" id="cboHorarios" style="width: 100%;">
                            <option value="0">-- Seleccione un horario --</option>
                            @foreach($horarios as $hor)
                                <option value="{{ $hor['id_horario_def'] }}">{{ $hor['ho_titulo'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="form-group">
                        <label for="cboParalelos">Paralelo <span class="text-danger">*</span></label>
                        <select class="form-control select2" id="cboParalelos" style="width: 100%;">
                            <option value="0">-- Seleccione un paralelo --</option>
                            @foreach($paralelos as $par)
                                <option value="{{ $par['id_paralelo'] }}">
                                    {{ $par['cu_nombre'] }} "{{ $par['pa_nombre'] }}" - {{ $par['es_figura'] }} ({{ $par['jo_nombre'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <hr>

            <div class="table-responsive">
                <table class="table table-bordered table-striped text-center" style="table-layout: fixed;">
                    <thead>
                        <tr class="bg-primary">
                            <th style="width: 15%;">HORA</th>
                            <th>LUNES</th>
                            <th>MARTES</th>
                            <th>MIÉRCOLES</th>
                            <th>JUEVES</th>
                            <th>VIERNES</th>
                        </tr>
                    </thead>
                    <tbody id="horario_clases">
                        <tr>
                            <td colspan="6" class="text-center text-muted">Debe seleccionar un horario y un paralelo...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2();

    // Si solo existe un horario base, seleccionarlo automáticamente
    if ($('#cboHorarios option').length === 2) {
        const unicoHorario = $('#cboHorarios option').eq(1).val();
        $('#cboHorarios').val(unicoHorario).trigger('change.select2');
    }

    function consultarHorario() {
        const idHorario  = $('#cboHorarios').val();
        const idParalelo = $('#cboParalelos').val();
        const $tbody     = $('#horario_clases');

        if (!idHorario || idHorario === '0' || !idParalelo || idParalelo === '0') {
            $tbody.html('<tr><td colspan="6" class="text-center text-muted">Debe seleccionar un horario y un paralelo...</td></tr>');
            return;
        }

        $tbody.html('<tr><td colspan="6" class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando horario...</td></tr>');

        const params = new URLSearchParams();
        params.append('id_paralelo', idParalelo);
        params.append('id_horario_def', idHorario);

        fetch(`${base_url}/horarios-clase/consultar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: params
        })
        .then(res => res.json())
        .then(data => {
            $tbody.empty();

            if (!data.horas || data.horas.length === 0) {
                $tbody.html('<tr><td colspan="6" class="text-center text-muted">No existen bloques horarios configurados para este esquema.</td></tr>');
                return;
            }

            if (!data.clases || data.clases.length === 0) {
                $tbody.html('<tr><td colspan="6" class="text-center text-muted">Aún no se han asignado clases para este paralelo en el horario seleccionado.</td></tr>');
                return;
            }

            data.horas.forEach(hora => {
                let fila = `<tr>
                    <td style="vertical-align: middle; background-color: #f9f9f9;">
                        <strong>${hora.nombre}</strong><br>
                        <small class="text-muted">${hora.hora_inicio.substring(0, 5)} - ${hora.hora_fin.substring(0, 5)}</small>
                    </td>`;

                for (let dia = 1; dia <= 5; dia++) {
                    const clase = data.clases.find(c =>
                        parseInt(c.id_horario_detalle, 10) === parseInt(hora.id_horario_detalle, 10) &&
                        parseInt(c.dia_semana, 10) === dia
                    );

                    if (clase) {
                        fila += `
                            <td style="vertical-align: middle;">
                                <p style="margin-bottom: 3px; font-weight: bold; color: #1a3a5c;">${clase.as_nombre}</p>
                                <p style="margin-bottom: 0; font-size: 11px;" class="text-muted"><em>${clase.docente}</em></p>
                            </td>`;
                    } else {
                        fila += `<td>&nbsp;</td>`;
                    }
                }

                fila += `</tr>`;
                $tbody.append(fila);
            });
        })
        .catch(() => {
            $tbody.html('<tr><td colspan="6" class="text-center text-danger">Error al consultar el horario.</td></tr>');
        });
    }

    $(document).on('change select2:select', '#cboHorarios, #cboParalelos', function() {
        consultarHorario();
    });
});
</script>
@endsection
