@extends('layout.app')

@section('title')
    {{ $title ?? 'Definir Horario Semanal' }}
@endsection

@section('styles')
<style>
    .celda-horario {
        height: 60px;
        background: #fafafa;
        border: 2px dashed #ddd !important;
        transition: all 0.2s;
        vertical-align: middle !important;
        padding: 4px !important;
    }

    .celda-horario.drag-over {
        background: #e0f2fe;
        border-color: #38bdf8 !important;
    }

    .materia-item {
        background: #3c8dbc;
        color: #fff;
        padding: 8px 10px;
        margin-bottom: 6px;
        cursor: move;
        border-radius: 3px;
        user-select: none;
        font-size: 12px;
        font-weight: 600;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    }

    .materia-item:hover {
        background: #367fa9;
    }

    .contenedor-materias-fijo {
        width: 22%;
        margin-bottom: 0;
        display: flex;
        flex-direction: column;
        background: #f4f4f4;
        border-radius: 5px;
        border: 1px solid #d2d6de;
    }

    .contenedor-materias-fijo .box-header {
        background: #fafafa;
        padding: 12px;
        border-bottom: 1px solid #e4e4e4;
    }

    .lista-materias-scroll {
        padding: 12px;
        overflow-y: auto;
        flex-grow: 1;
        min-height: 280px;
        max-height: calc(100vh - 280px);
    }

    table.tabla-tablero {
        table-layout: fixed !important;
        width: 100% !important;
    }

    .materia-asignada {
        color: #fff;
        background-color: #222d32 !important;
        border-top: 3px solid #3c8dbc;
        border-radius: 4px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.15);
        padding: 6px 14px 6px 6px;
        min-height: 50px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 3px;
        position: relative;
    }

    .materia-asignada:hover {
        background-color: #2c3b41 !important;
    }
</style>
@endsection

@section('content')
<section class="content-header">
    <h1>
        Diseñador de Horarios Visual
        <small>Arrastre y suelte asignaturas en la matriz semanal</small>
    </h1>
</section>

<section class="content">
    <div class="box box-solid box-primary" style="margin-bottom: 15px;">
        <div class="box-body">
            <div class="row">
                <div class="col-md-5">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="cboHorarios">Horario Base <span class="text-danger">*</span></label>
                        <select id="cboHorarios" class="form-control select2" style="width: 100%;">
                            <option value="0">-- Seleccione un horario --</option>
                            @foreach($horarios as $hor)
                                <option value="{{ $hor['id_horario_def'] }}">
                                    {{ $hor['ho_titulo'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="cboParalelos">Paralelo <span class="text-danger">*</span></label>
                        <select id="cboParalelos" class="form-control select2" style="width: 100%;">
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
        </div>
    </div>

    <div style="display: flex; gap: 20px; align-items: stretch;">
        <!-- BARRA LATERAL: Asignaturas arrastrables -->
        <div class="box box-solid contenedor-materias-fijo">
            <div class="box-header with-border">
                <h4 class="box-title" style="font-size: 15px; font-weight: bold;">
                    <i class="fa fa-book text-blue"></i> Asignaturas
                </h4>
                <p class="text-muted" style="margin-bottom: 0; margin-top: 3px;">
                    <small>Arrastra una materia al tablero:</small>
                </p>
            </div>
            <div id="lista-asignaturas" class="lista-materias-scroll">
                <p class="text-muted text-center" style="margin-top: 20px;">
                    <small>Selecciona un paralelo para ver sus materias...</small>
                </p>
            </div>
        </div>

        <!-- TABLERO: Matriz de Días y Horas -->
        <div style="width: 78%; display: flex; flex-direction: column;">
            <div class="box box-solid" style="margin-bottom: 0; flex-grow: 1;">
                <div class="box-body table-responsive" style="padding: 0;">
                    <table class="table table-bordered text-center tabla-tablero" style="background: #fff; margin-bottom: 0;">
                        <thead>
                            <tr style="background: #1a3a5c; color: #fff;">
                                <th width="16%">Hora / Clase</th>
                                <th>Lunes</th>
                                <th>Martes</th>
                                <th>Miércoles</th>
                                <th>Jueves</th>
                                <th>Viernes</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-tablero">
                            <tr>
                                <td colspan="6" class="text-center text-muted" style="padding: 30px;">
                                    Seleccione un horario base para estructurar el tablero...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    let idAsignaturaArrastrada = null;

    $('.select2').select2();

    // 1. Cambio de Horario Base
    $(document).on('change select2:select', '#cboHorarios', function() {
        const idHorario = $(this).val();
        const idParalelo = $('#cboParalelos').val();

        if (!idHorario || idHorario === '0') {
            $('#tbody-tablero').html('<tr><td colspan="6" class="text-center text-muted" style="padding: 30px;">Seleccione un horario base para estructurar el tablero...</td></tr>');
            $('#lista-asignaturas').html('<p class="text-muted text-center" style="margin-top: 20px;"><small>Selecciona un paralelo para ver sus materias...</small></p>');
            $('#cboParalelos').val('0').trigger('change.select2');
            return;
        }

        if (idParalelo && idParalelo !== '0') {
            cargarTableroCompleto(idParalelo, idHorario);
        } else {
            cargarEstructuraVacia(idHorario);
        }
    });

    // 2. Cambio de Paralelo
    $(document).on('change select2:select', '#cboParalelos', function() {
        const idParalelo = $(this).val();
        const idHorario = $('#cboHorarios').val();

        if (!idHorario || idHorario === '0') {
            if (idParalelo && idParalelo !== '0') {
                Swal.fire('Atención', 'Por favor, seleccione primero un Horario Base.', 'warning');
                $('#cboParalelos').val('0').trigger('change.select2');
            }
            return;
        }

        if (!idParalelo || idParalelo === '0') {
            $('#lista-asignaturas').html('<p class="text-muted text-center" style="margin-top: 20px;"><small>Selecciona un paralelo para ver sus materias...</small></p>');
            cargarEstructuraVacia(idHorario);
            return;
        }

        cargarTableroCompleto(idParalelo, idHorario);
    });

    // 3. Eventos Drag & Drop
    $(document).on('dragstart', '.materia-item', function() {
        idAsignaturaArrastrada = $(this).attr('data-id');
        $(this).css('opacity', '0.5');
    });

    $(document).on('dragend', '.materia-item', function() {
        $(this).css('opacity', '1');
    });

    $(document).on('dragover', '.celda-horario', function(e) {
        e.preventDefault();
        $(this).addClass('drag-over');
    });

    $(document).on('dragleave', '.celda-horario', function() {
        $(this).removeClass('drag-over');
    });

    $(document).on('drop', '.celda-horario', function(e) {
        e.preventDefault();
        const $celda = $(this);
        $celda.removeClass('drag-over');

        const idParalelo   = $('#cboParalelos').val();
        const idHorarioDef = $('#cboHorarios').val();
        const idDiaSemana  = $celda.attr('data-dia');
        const idHoraClase  = $celda.attr('data-hora');
        const idAsignatura = idAsignaturaArrastrada;

        if (!idParalelo || idParalelo === '0' || !idHorarioDef || idHorarioDef === '0') {
            Swal.fire('Atención', 'Seleccione Horario Base y Paralelo antes de diseñar.', 'warning');
            return;
        }

        if (!idAsignatura) {
            Swal.fire('Error', 'No se pudo identificar la asignatura arrastrada.', 'error');
            return;
        }

        enviarAsociacion(idParalelo, idAsignatura, idDiaSemana, idHoraClase, idHorarioDef, false);
    });

    // 4. Eliminar celda asignada
    $(document).on('click', '.btn-eliminar-celda', function(e) {
        e.stopPropagation();
        const dia = $(this).data('dia');
        const hora = $(this).data('hora');
        const idParalelo = $('#cboParalelos').val();
        const idHorarioDef = $('#cboHorarios').val();

        Swal.fire({
            title: '¿Retirar asignatura?',
            text: 'Se eliminará la asignatura asignada a este casillero.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sí, quitar',
            cancelButtonText: 'Cancelar'
        }).then(result => {
            if (result.isConfirmed) {
                const params = new URLSearchParams();
                params.append('id_paralelo', idParalelo);
                params.append('id_dia_semana', dia);
                params.append('id_hora_clase', hora);
                params.append('id_horario_def', idHorarioDef);

                fetch(`${base_url}/horario-semanal/eliminar-celda`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                    body: params
                })
                .then(res => res.json())
                .then(resp => {
                    if (resp.ok) {
                        cargarTableroCompleto(idParalelo, idHorarioDef);
                    } else {
                        Swal.fire('Error', resp.mensaje || 'No se pudo retirar.', 'error');
                    }
                });
            }
        });
    });

    function enviarAsociacion(idParalelo, idAsignatura, idDiaSemana, idHoraClase, idHorarioDef, forzarCruce) {
        const params = new URLSearchParams();
        params.append('id_paralelo', idParalelo);
        params.append('id_asignatura', idAsignatura);
        params.append('id_dia_semana', idDiaSemana);
        params.append('id_hora_clase', idHoraClase);
        params.append('id_horario_def', idHorarioDef);
        params.append('forzar_cruce', forzarCruce ? '1' : '0');

        fetch(`${base_url}/horario-semanal/asociar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: params
        })
        .then(res => res.json())
        .then(resp => {
            if (resp.ok) {
                cargarTableroCompleto(idParalelo, idHorarioDef);
                Swal.fire({
                    title: '¡Asociado!',
                    text: resp.mensaje,
                    icon: 'success',
                    timer: 1200,
                    showConfirmButton: false
                });
            } else if (resp.codigo === 'CRUCE_DOCENTE') {
                Swal.fire({
                    title: '¿Existe cruce de horario?',
                    text: resp.mensaje,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, asociar',
                    cancelButtonText: 'Cancelar'
                }).then(result => {
                    if (result.isConfirmed) {
                        enviarAsociacion(idParalelo, idAsignatura, idDiaSemana, idHoraClase, idHorarioDef, true);
                    }
                });
            } else {
                Swal.fire('Atención', resp.mensaje || 'No se pudo asociar la asignatura.', 'error');
            }
        });
    }

    function cargarEstructuraVacia(idHorarioDef) {
        const $tbody = $('#tbody-tablero');
        $tbody.html('<tr><td colspan="6" class="text-center"><i class="fa fa-spinner fa-spin"></i> Estructurando rangos de horas...</td></tr>');

        const params = new URLSearchParams();
        params.append('id_horario_def', idHorarioDef);

        fetch(`${base_url}/horario-semanal/horas`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: params
        })
        .then(res => res.json())
        .then(data => {
            $tbody.empty();
            if (!data.horas || data.horas.length === 0) {
                $tbody.html('<tr><td colspan="6" class="text-warning text-center">Este horario no tiene bloques de horas configurados.</td></tr>');
                return;
            }

            data.horas.forEach(hora => {
                let filaHtml = `<tr>
                    <td style="vertical-align: middle; background: #fafafa; font-weight: bold; border-right: 2px solid #ddd;">
                        ${hora.nombre}<br>
                        <small class="text-muted">${hora.hora_inicio.substring(0, 5)} - ${hora.hora_fin.substring(0, 5)}</small>
                    </td>`;

                for (let dia = 1; dia <= 5; dia++) {
                    filaHtml += `<td class="celda-horario" data-dia="${dia}" data-hora="${hora.id_horario_detalle}"></td>`;
                }

                filaHtml += `</tr>`;
                $tbody.append(filaHtml);
            });
        });
    }

    function cargarTableroCompleto(idParalelo, idHorarioDef) {
        const $tbody = $('#tbody-tablero');
        const $listaAsig = $('#lista-asignaturas');

        $tbody.html('<tr><td colspan="6" class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando matriz visual...</td></tr>');

        const params = new URLSearchParams();
        params.append('id_paralelo', idParalelo);
        params.append('id_horario_def', idHorarioDef);

        fetch(`${base_url}/horario-semanal/tablero`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: params
        })
        .then(res => res.json())
        .then(data => {
            // 1. Pintar barra lateral de asignaturas arrastrables
            $listaAsig.empty();
            if (!data.asignaturas || data.asignaturas.length === 0) {
                $listaAsig.html('<p class="text-muted text-center" style="margin-top: 20px;"><small>No hay asignaturas asociadas a este curso.</small></p>');
            } else {
                data.asignaturas.forEach(asig => {
                    $listaAsig.append(`
                        <div class="materia-item" draggable="true" data-id="${asig.id_asignatura}">
                            ${asig.as_nombre}
                        </div>
                    `);
                });
            }

            // 2. Pintar matriz de horas y clases
            $tbody.empty();
            if (!data.horas || data.horas.length === 0) {
                $tbody.html('<tr><td colspan="6" class="text-warning text-center">Este horario no tiene bloques de horas configurados.</td></tr>');
                return;
            }

            data.horas.forEach(hora => {
                let filaHtml = `<tr>
                    <td style="vertical-align: middle; background: #fafafa; font-weight: bold; border-right: 2px solid #ddd;">
                        ${hora.nombre}<br>
                        <small class="text-muted">${hora.hora_inicio.substring(0, 5)} - ${hora.hora_fin.substring(0, 5)}</small>
                    </td>`;

                for (let dia = 1; dia <= 5; dia++) {
                    let contenidoCelda = '';
                    if (data.clases && data.clases.length > 0) {
                        const clase = data.clases.find(c =>
                            parseInt(c.id_hora_clase, 10) === parseInt(hora.id_horario_detalle, 10) &&
                            parseInt(c.id_dia_semana, 10) === dia
                        );

                        if (clase) {
                            contenidoCelda = `
                                <div class="materia-asignada">
                                    <button type="button" class="btn-eliminar-celda"
                                            data-dia="${dia}"
                                            data-hora="${hora.id_horario_detalle}"
                                            style="position: absolute; top: 2px; right: 5px; background: transparent; border: 0; color: #ff7675; font-size: 13px; font-weight: bold; padding: 0; line-height: 1;"
                                            title="Quitar">&times;</button>
                                    <span style="font-weight: bold; font-size: 11px; line-height: 1.2;">${clase.as_nombre}</span>
                                    <small style="font-size: 9px; display: block; opacity: 0.85;">${clase.docente_nombre}</small>
                                </div>
                            `;
                        }
                    }

                    filaHtml += `<td class="celda-horario" data-dia="${dia}" data-hora="${hora.id_horario_detalle}">${contenidoCelda}</td>`;
                }

                filaHtml += `</tr>`;
                $tbody.append(filaHtml);
            });
        });
    }
});
</script>
@endsection
