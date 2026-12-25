@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('styles')
    <link rel="stylesheet" href="https://jquery.com">
    <style>
        #num_asignaturas {
            padding-left: 3px;
        }

        /* Bordes estilo table-bordered para ambas tablas */
        #cabeceraAsignaturas,
        #lista_asignaturas,
        #cabeceraNomina,
        #lista_estudiantes_paralelo {
            border-collapse: collapse;
        }

        #cabeceraAsignaturas {
            border: 1px solid #222d32;
        }

        #cabeceraAsignaturas>div,
        #cabeceraNomina>div>div {
            border-right: 1px solid #3b4b54;
            padding: 8px 10px !important;
        }

        #cabeceraAsignaturas>div:last-child,
        #cabeceraNomina>div>div:last-child {
            border-right: none;
        }

        #lista_asignaturas,
        #lista_estudiantes_paralelo {
            border-left: 1px solid #d2d6de;
            border-right: 1px solid #d2d6de;
            border-bottom: 1px solid #d2d6de;
        }

        .fila-asignatura-item,
        .fila-estudiante-item {
            border-bottom: 1px solid #d2d6de !important;
        }

        .fila-asignatura-item:last-child,
        .fila-estudiante-item:last-child {
            border-bottom: none !important;
        }

        .fila-asignatura-item>div,
        .fila-estudiante-item>div {
            border-right: 1px solid #d2d6de;
            padding: 8px 10px !important;
        }

        .fila-asignatura-item>div:last-child,
        .fila-estudiante-item>div:last-child {
            border-right: none;
        }
    </style>
@endsection

@section('content')
    <section class="content-header">
        <h1>
            {{ $title }}
            <small>Listado</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-solid">
            <div class="box-body">
                <!-- Filtro Fecha -->
                <div class="well"
                    style="background: #fdfdfd; padding: 15px; border: 1px solid #d2d6de; border-radius: 4px; margin-bottom: 20px; overflow: hidden; display: block; width: 100%;">
                    <div class="row">
                        <div class="col-xs-12 col-sm-6 col-md-4" style="margin-bottom: 5px;">
                            <div style="display: table; width: 100%;">
                                <span
                                    style="display: table-cell; width: 1%; white-space: nowrap; padding-right: 10px; font-weight: bold; color: #555; font-size: 13px; vertical-align: middle;">
                                    <i class="fa fa-calendar text-blue"></i> Fecha:
                                </span>
                                <div style="display: table-cell; vertical-align: middle;">
                                    <div class="input-group date" style="width: 100%; max-width: 160px; margin-bottom: 0;">
                                        <input id="fecha_asistencia" class="form-control input-sm" type="text" readonly
                                            style="background: #fff; cursor: pointer; font-weight: bold; text-align: center;" />
                                        <label class="input-group-addon generic-btn"
                                            style="cursor: pointer; background: #eee; color: #333; padding: 5px 10px;"
                                            onclick="$('#fecha_asistencia').datepicker('show');">
                                            <i class="fa fa-calendar" aria-hidden="true"></i>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xs-12 col-sm-6 col-md-8 text-right" style="margin-bottom: 5px;">
                            <div id="mensaje_asistencia"
                                style="font-weight: bold; font-size: 13px; color: #333; padding-top: 5px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Asignaturas del Día -->
                <div id="pag_asignaturas">
                    <div id="total_registros" class="paginacion">
                        <table class="fuente8" width="100%">
                            <tr>
                                <td>
                                    <div id="num_asignaturas">
                                        N&uacute;mero de Asignaturas encontradas:&nbsp; <b>0</b>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Cabecera de la tabla de Asignaturas -->
                    <div id="cabeceraAsignaturas"
                        style="display: table; width: 100%; border-collapse: collapse; background: #222d32; font-weight: bold; color: #fff; font-size: 11px; text-transform: uppercase; border-radius: 3px 3px 0 0; margin-top: 5px;">
                        <div style="display: table-cell; width: 5%; text-align: center; vertical-align: middle;">Nro.</div>
                        <div style="display: table-cell; width: 18%; text-align: left; vertical-align: middle;">Hora /
                            Bloque</div>
                        <div style="display: table-cell; width: 27%; text-align: left; vertical-align: middle;">Asignatura
                        </div>
                        <div style="display: table-cell; width: 32%; text-align: left; vertical-align: middle;">Curso /
                            Paralelo</div>
                        <div style="display: table-cell; width: 18%; text-align: center; vertical-align: middle;">
                            Acci&oacute;n</div>
                    </div>

                    <div id="lista_asignaturas" class="text-center" style="margin-bottom: 20px;"></div>
                </div>

                <!-- Nómina de Estudiantes -->
                <div id="tituloNomina" class="header2"> N&Oacute;MINA DE ESTUDIANTES </div>
                <div id="cabeceraNomina"></div>

                <form id="formulario_asistencia" action="{{ $assetBase }}/asistencia-docente/pdf" method="POST"
                    target="_blank">
                    <div id="lista_estudiantes_paralelo" style="text-align:center; overflow:auto"></div>

                    <div id="ver_reporte" style="text-align:center; margin-top:15px; display:none">
                        <input id="id_asignatura" name="id_asignatura" type="hidden" />
                        <input id="id_paralelo" name="id_paralelo" type="hidden" />
                        <input id="id_dia_semana" name="id_dia_semana" type="hidden" />
                        <input id="id_hora_clase" name="id_hora_clase" type="hidden" />
                        <input id="id_horario_detalle" name="id_horario_detalle" type="hidden" />
                        <input id="id_horario_def" name="id_horario_def" type="hidden" />
                        <input id="ae_fecha" name="ae_fecha" type="hidden" />

                        <button type="submit" class="btn btn-danger btn-sm" style="font-weight: bold; padding: 6px 15px;">
                            <i class="fa fa-file-pdf-o"></i> Imprimir Reporte de Asistencia
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script src="https://jquery.com"></script>
    <script>
        $(document).ready(function() {
            const baseUrl = "{{ $assetBase }}/asistencia-docente";

            $("#fecha_asistencia").datepicker({
                dateFormat: 'yy-mm-dd',
                firstDay: 1,
                onSelect: function(fechaTexto) {
                    $("#ae_fecha").val(fechaTexto);
                    procesarCambioFecha();
                }
            });

            const fechaHoyDatepicker = $.datepicker.formatDate('yy-mm-dd', new Date());
            $("#fecha_asistencia").val(fechaHoyDatepicker);
            $("#ae_fecha").val(fechaHoyDatepicker);

            function procesarCambioFecha() {
                const fechaSeleccionada = $("#fecha_asistencia").val();

                $("#lista_estudiantes_paralelo").html('');
                $("#cabeceraNomina").html('');
                $("#ver_reporte").hide();

                if (!fechaSeleccionada) {
                    $("#lista_asignaturas").html('');
                    $("#num_asignaturas").html('N&uacute;mero de Asignaturas encontradas: &nbsp; <b>0</b>');
                    return;
                }

                const objetoFecha = new Date(fechaSeleccionada + 'T00:00:00');
                const diaSemanaNumero = objetoFecha.getDay();

                $("#id_dia_semana").val(diaSemanaNumero);

                if (diaSemanaNumero === 0 || diaSemanaNumero === 6) {
                    Swal.fire("Atención",
                        "La fecha seleccionada corresponde a un fin de semana. No hay asignaturas registradas.",
                        "info");
                    $("#lista_asignaturas").html(
                        '<p class="text-muted text-center" style="padding:10px;"><small>Fin de semana sin clases.</small></p>'
                        );
                    $("#num_asignaturas").html('N&uacute;mero de Asignaturas encontradas: &nbsp; <b>0</b>');
                    return;
                }

                listarAsignaturasDocenteFecha(diaSemanaNumero, fechaSeleccionada);
            }

            function listarAsignaturasDocenteFecha(diaSemana, fecha) {
                const $contenedor = $('#lista_asignaturas');

                $contenedor.html(
                    '<p class="text-muted text-center" style="padding:10px;">' +
                    '<i class="fa fa-refresh fa-spin"></i> <small>Buscando todas tus asignaturas para este día...</small>' +
                    '</p>'
                );

                $.ajax({
                    type: "POST",
                    url: `${baseUrl}/asignaturas`,
                    dataType: "json",
                    data: {
                        dia_semana: diaSemana,
                        fecha: fecha
                    },
                    success: function(response) {
                        $contenedor.empty();
                        $("#num_asignaturas").html(
                            `N&uacute;mero de Asignaturas encontradas: &nbsp; <b>${response.length}</b>`
                            );

                        if (!response || response.length === 0) {
                            $contenedor.html(
                                '<p class="text-muted text-center" style="padding:10px;"><small>No tienes asignaturas configuradas para este día de la semana.</small></p>'
                                );
                            return;
                        }

                        $.each(response, function(index, item) {
                            const nro = index + 1;
                            const inicio = item.hora_inicio.substring(0, 5);
                            const fin = item.hora_fin.substring(0, 5);

                            let detalleCurso =
                                `<b>${item.curso_nombre || 'N/A'}</b> '${item.paralelo_nombre || 'N/A'}'`;
                            if (item.es_figura) {
                                detalleCurso +=
                                    ` <span class="text-muted" style="font-size: 11px; display:block; margin-top:2px;"><i class="fa fa-graduation-cap"></i> ${item.es_figura}</span>`;
                            }

                            const filaMateria = `
                            <div class="fila-asignatura-item" style="border-bottom: 1px solid #f4f4f4; display: table; width: 100%; background: ${index % 2 === 0 ? '#fff' : '#f9f9f9'}">
                                <div style="display: table-cell; width: 5%; text-align: center; vertical-align: middle; font-weight: bold; color: #777;">${nro}</div>
                                <div style="display: table-cell; width: 18%; text-align: left; vertical-align: middle;">
                                    <div style="margin-bottom: 3px; line-height: 1;">
                                        <span class="label label-primary" style="font-size: 10px; font-weight: bold; padding: 2px 6px; display: inline-block;">${item.hora_nombre}</span>
                                    </div>
                                    <div style="line-height: 1; margin-bottom: 2px;">
                                        <small class="text-muted" style="font-weight: 600; font-size: 11px; white-space: nowrap;">
                                            <i class="fa fa-clock-o text-blue" style="font-size: 11px;"></i> ${inicio} - ${fin}
                                        </small>
                                    </div>
                                    <span class="label label-default" style="font-size: 9px;">${item.horario_titulo}</span>
                                </div>
                                <div style="display: table-cell; width: 27%; text-align: left; font-size: 12px; color: #333; vertical-align: middle;">
                                    <b>${item.as_nombre}</b>
                                </div>
                                <div style="display: table-cell; width: 32%; text-align: left; color: #555; font-size: 12px; vertical-align: middle;">
                                    ${detalleCurso}
                                </div>
                                <div style="display: table-cell; width: 18%; text-align: center; vertical-align: middle;">
                                    <button type="button" class="btn btn-success btn-xs btn-cargar-nomina" 
                                            data-materia="${item.id_asignatura}" 
                                            data-paralelo="${item.id_paralelo}" 
                                            data-hora="${item.id_horario_detalle}"
                                            data-horario="${item.id_horario_def}"
                                            style="padding: 3px 8px; font-weight: bold;">
                                        <i class="fa fa-users"></i> Tomar Asistencia
                                    </button>
                                </div>
                            </div>`;
                            $contenedor.append(filaMateria);
                        });
                    },
                    error: function() {
                        $contenedor.html(
                            '<p class="text-danger text-center" style="padding:10px;"><small>Error al conectar con el servidor para traer las asignaturas.</small></p>'
                            );
                    }
                });
            }

            $(document).on('click', '.btn-cargar-nomina', function(e) {
                e.preventDefault();

                const $boton = $(this);
                $('.fila-asignatura-item').css('background', '');
                $boton.closest('.fila-asignatura-item').css('background', '#e0f2fe');

                const idAsignatura = $boton.attr('data-materia');
                const idParalelo = $boton.attr('data-paralelo');
                const idHoraClase = $boton.attr('data-hora');
                const idHorarioDef = $boton.attr('data-horario');
                const fecha = $("#fecha_asistencia").val();
                const diaSemana = $("#id_dia_semana").val();

                $("#id_asignatura").val(idAsignatura);
                $("#id_paralelo").val(idParalelo);
                $("#id_hora_clase").val(idHoraClase);
                $("#id_horario_detalle").val(idHoraClase);
                $("#id_horario_def").val(idHorarioDef);
                $("#id_dia_semana").val(diaSemana);
                $("#ae_fecha").val(fecha);

                $("#lista_estudiantes_paralelo").html(
                    '<div style="padding:20px;"><i class="fa fa-refresh fa-spin fa-2x text-blue"></i><br><small>Cargando nómina...</small></div>'
                    );
                $("#ver_reporte").hide();

                $.ajax({
                    type: "POST",
                    url: `${baseUrl}/nomina`,
                    dataType: "json",
                    data: {
                        id_paralelo: idParalelo,
                        id_asignatura: idAsignatura,
                        id_horario_detalle: idHoraClase,
                        fecha: fecha,
                        id_horario_def: idHorarioDef
                    },
                    success: function(response) {
                        const $contenedor = $("#lista_estudiantes_paralelo");
                        const $cabecera = $("#cabeceraNomina");

                        $contenedor.empty();
                        $cabecera.empty();

                        if (!response.nomina || response.nomina.length === 0) {
                            $contenedor.html(
                                '<div class="alert alert-warning" style="margin:10px;"><small>No se encontraron estudiantes matriculados en este paralelo.</small></div>'
                                );
                            return;
                        }

                        $("#ver_reporte").show();

                        const estructuraCabecera = `
                        <div style="display: table; width: 100%; border-collapse: collapse; background: #222d32; font-weight: bold; color: #fff; font-size: 11px; text-transform: uppercase; border-radius: 3px 3px 0 0;">
                            <div style="display: table-cell; width: 5%; text-align: center; vertical-align: middle;">Nro.</div>
                            <div style="display: table-cell; width: 5%; text-align: center; vertical-align: middle;">Id.</div>
                            <div style="display: table-cell; width: 40%; text-align: left; vertical-align: middle;">N&oacute;mina del Estudiante</div>
                            <div style="display: table-cell; width: 50%; text-align: left; vertical-align: middle;">Asistencia / Novedad</div>
                        </div>`;
                        $cabecera.html(estructuraCabecera);

                        $.each(response.nomina, function(index, estudiante) {
                            const nro = index + 1;
                            let opcionesSelect = "";

                            $.each(response.tipos || [], function(i, tipo) {
                                const marcado = (estudiante
                                    .id_tipo_inasistencia == tipo
                                    .id_tipo_inasistencia) ? 'selected' : '';
                                opcionesSelect +=
                                    `<option value="${tipo.id_tipo_inasistencia}" ${marcado}>${tipo.ti_nombre}</option>`;
                            });

                            const colorFondo = (estudiante.id_tipo_inasistencia == 1) ?
                                '#edfbd8' : '#fce4e4';

                            const filaEstudiante = `
                            <div class="fila-estudiante-item" style="display: table; width: 100%; border-bottom: 1px solid #f4f4f4; background: ${index % 2 === 0 ? '#fff' : '#fafdff'}">
                                <div style="display: table-cell; width: 5%; text-align: center; vertical-align: middle; font-weight: bold; color: #777;">${nro}</div>
                                <div style="display: table-cell; width: 5%; text-align: center; vertical-align: middle; color: #777; font-size: 11px;">${estudiante.id_estudiante}</div>
                                <div style="display: table-cell; width: 40%; text-align: left; vertical-align: middle; color: #333; font-size: 13px;">
                                    <b>${estudiante.apellidos_nombres}</b>
                                </div>
                                <div style="display: table-cell; width: 50%; text-align: left; vertical-align: middle;">
                                    <select class="cbo-asistencia-individual form-control input-sm" 
                                            data-estudiante="${estudiante.id_estudiante}" 
                                            style="width: 100%; max-width: 180px; display: inline-block; font-weight: bold; background-color: ${colorFondo}; cursor: pointer; border-radius: 3px;">
                                        ${opcionesSelect}
                                    </select>
                                </div>
                            </div>`;
                            $contenedor.append(filaEstudiante);
                        });
                    },
                    error: function() {
                        $("#lista_estudiantes_paralelo").html(
                            '<div class="text-danger" style="padding:10px;"><small>Error al traer la nómina.</small></div>'
                            );
                    }
                });
            });

            $(document).on('change', '.cbo-asistencia-individual', function() {
                const $select = $(this);
                const idEstudiante = $select.attr('data-estudiante');
                const idTipoInasistencia = $select.val();

                $.ajax({
                    type: "POST",
                    url: `${baseUrl}/guardar`,
                    dataType: "json",
                    data: {
                        id_estudiante: idEstudiante,
                        id_horario_def: $("#id_horario_def").val(),
                        id_paralelo: $("#id_paralelo").val(),
                        id_asignatura: $("#id_asignatura").val(),
                        id_horario_detalle: $("#id_horario_detalle").val(),
                        fecha: $("#fecha_asistencia").val(),
                        id_tipo_inasistencia: idTipoInasistencia
                    },
                    success: function(response) {
                        if (response.success) {
                            $select.css('background-color', idTipoInasistencia == 1 ?
                                '#edfbd8' : '#fce4e4');
                        } else {
                            Swal.fire("Error", response.mensaje ||
                                "No se pudo actualizar el estado.", "error");
                        }
                    },
                    error: function() {
                        Swal.fire("Error", "Error de conexión al guardar la asistencia.",
                            "error");
                    }
                });
            });

            procesarCambioFecha();
        });
    </script>
@endsection
