@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('styles')
    <style>
        .celda-clase {
            background-color: #f0f8ff;
            border-left: 3px solid #3c8dbc;
            padding: 6px 8px;
            margin-bottom: 5px;
            border-radius: 3px;
            text-align: left;
        }
        .celda-clase:last-child {
            margin-bottom: 0;
        }
    </style>
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Docente
            <small>{{ $title }}</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">HORARIOS DE CLASE</h3>
            </div>

            <div class="box-body">
                <form id="form_horario" class="form-horizontal">
                    <div class="form-group">
                        <label for="cboHorarios" class="col-sm-2 control-label">Horario:</label>
                        <div class="col-sm-6">
                            <select class="form-control fuente9" id="cboHorarios">
                                <option value="">Seleccione...</option>
                                @if (!empty($horarios))
                                    @foreach ($horarios as $h)
                                        <option value="{{ $h['ho_titulo'] }}">{{ $h['ho_titulo'] }}</option>
                                    @endforeach
                                @endif
                            </select>
                            <span class="help-block text-danger" id="error_message_horario"></span>
                        </div>
                    </div>
                </form>

                <hr>

                <div id="tituloHorario" class="text-center" style="font-weight: bold; font-size: 14px; margin-bottom: 12px;"></div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover fuente9">
                        <thead id="horario_cabecera"></thead>
                        <tbody id="horario_clases">
                            <tr>
                                <td class="text-center text-muted">
                                    Debes seleccionar un Horario...
                                </td>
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
            const baseUrl = "{{ $assetBase }}/horario-docente";

            $("#cboHorarios").on("change", function() {
                listarHorarioDocente();
            });

            function listarHorarioDocente() {
                const tituloHorario = $("#cboHorarios").val();

                $("#error_message_horario").text("");
                $("#tituloHorario").text("");

                if (!tituloHorario) {
                    $("#horario_cabecera").html("");
                    $("#horario_clases").html('<tr><td class="text-center text-muted">Debes seleccionar un Horario...</td></tr>');
                    return;
                }

                $("#tituloHorario").text(tituloHorario);
                $("#horario_clases").html(
                    '<tr><td colspan="8" class="text-center"><i class="fa fa-spinner fa-spin fa-2x text-primary"></i></td></tr>'
                );

                $.post(`${baseUrl}/clases`, {
                        ho_titulo: tituloHorario
                    })
                    .done(function(res) {
                        if (!res.ok) {
                            $("#horario_clases").html(`<tr><td class="text-center text-danger">${res.mensaje}</td></tr>`);
                            return;
                        }

                        if (!res.bloques || res.bloques.length === 0) {
                            $("#horario_cabecera").html("");
                            $("#horario_clases").html('<tr><td class="text-center text-muted">No tiene horas de clase asignadas en este horario.</td></tr>');
                            return;
                        }

                        const anchoDia = (86 / res.dias.length).toFixed(2);
                        let htmlHead = `
                            <tr class="bg-primary">
                                <th class="text-center" style="width: 14%;">Hora / Bloque</th>`;
                        res.dias.forEach(function(d) {
                            htmlHead += `<th class="text-center" style="width: ${anchoDia}%;">${d.nombre}</th>`;
                        });
                        htmlHead += `</tr>`;
                        $("#horario_cabecera").html(htmlHead);

                        let htmlBody = "";
                        res.bloques.forEach(function(bloque) {
                            htmlBody += `
                                <tr>
                                    <td class="text-center" style="vertical-align: middle; background: #f9f9f9;">
                                        <b>${bloque.hora_nombre}</b><br>
                                        <small class="text-muted"><i class="fa fa-clock-o"></i> ${bloque.rango}</small>
                                    </td>`;

                            res.dias.forEach(function(d) {
                                const items = bloque.celdas[d.id] || [];
                                htmlBody += `<td style="vertical-align: top;">`;

                                items.forEach(function(clase) {
                                    htmlBody += `
                                        <div class="celda-clase">
                                            <div style="font-weight: bold; color: #222;">${clase.asignatura}</div>
                                            <div style="font-size: 11px; color: #444;">${clase.curso}</div>
                                            ${clase.especialidad ? `<div style="font-size: 10px; color: #777;">${clase.especialidad}</div>` : ''}
                                            <span class="label label-info" style="font-size: 9px; margin-top: 2px; display: inline-block;">${clase.periodo}</span>
                                        </div>`;
                                });

                                htmlBody += `</td>`;
                            });

                            htmlBody += `</tr>`;
                        });

                        $("#horario_clases").html(htmlBody);
                    })
                    .fail(function() {
                        $("#horario_clases").html('<tr><td class="text-center text-danger">Error al procesar los datos del servidor.</td></tr>');
                    });
            }
        });
    </script>
@endsection
