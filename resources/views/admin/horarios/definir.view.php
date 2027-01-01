@extends('layout.app')

@section('title')
    {{ $title ?? 'Definir Horarios' }}
@endsection

@section('styles')
    <style>
        .ui-datepicker {
            z-index: 9999 !important;
        }
    </style>
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Definir Horarios
            <small>Configuración de bloques horarios por período lectivo</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-solid box-primary">
            <div class="box-body">
                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-md-8">
                        <div class="form-group" style="margin-bottom: 0;">
                            <select name="cboPeriodos" id="cboPeriodos" class="form-control select2" style="width: 100%;">
                                <option value="0">-- Seleccione un período lectivo --</option>
                                @foreach ($periodos as $per)
                                    <option value="{{ $per['id_periodo_lectivo'] }}"
                                        {{ $per['id_periodo_lectivo'] == $idPeriodoActual ? 'selected' : '' }}>
                                        {{ $per['etiqueta'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4 text-right">
                        <button type="button" class="btn btn-success" data-toggle="modal" data-target="#modal-horario"
                            id="btn-nuevo-horario">
                            <i class="fa fa-plus" aria-hidden="true"></i> Crear Horario
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr class="bg-primary">
                                <th style="width: 50px;" class="text-center">#</th>
                                <th style="width: 60px;" class="text-center">ID</th>
                                <th>Título</th>
                                <th class="text-center">Fecha de Creación</th>
                                <th class="text-center">Fecha Inicial</th>
                                <th class="text-center">Fecha Final</th>
                                <th class="text-center">Estado</th>
                                <th style="width: 110px;" class="text-center">Opciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbody_horarios">
                            <tr>
                                <td colspan="8" class="text-center text-muted">Seleccione un período lectivo...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="text-center">
                    <ul class="pagination" id="pagination" style="margin: 10px 0 0 0;"></ul>
                </div>
                <input type="hidden" id="pagina_actual" value="1">
            </div>
        </div>
    </section>

    <!-- MODAL DE DEFINICIÓN DE HORARIO -->
    <div class="modal fade" id="modal-horario" tabindex="-1" role="dialog" aria-labelledby="titulo">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-green">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"
                        style="color: white; opacity: 0.8;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="titulo" style="font-weight: bold;">Nuevo Horario</h4>
                </div>
                <div class="modal-body">
                    <form id="frm-horario" action="{{ $assetBase }}/definir-horarios" method="post">
                        <input type="hidden" name="id_horario_def" id="id_horario_def" value="0">

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="ho_titulo">Título <span class="text-danger">*</span></label>
                                    <input type="text" name="ho_titulo" id="ho_titulo" class="form-control"
                                        placeholder="Ej: Horario Matutino / Nocturno" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="fecha_inicial">Fecha Inicial <span class="text-danger">*</span></label>
                                    <div class="input-group date">
                                        <input type="text" name="fecha_inicial" id="fecha_inicial" class="form-control"
                                            autocomplete="off" required>
                                        <label class="input-group-addon" style="cursor: pointer;"
                                            onclick="$('#fecha_inicial').datepicker('show');">
                                            <i class="fa fa-calendar" aria-hidden="true"></i>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="fecha_final">Fecha Final <span class="text-danger">*</span></label>
                                    <div class="input-group date">
                                        <input type="text" name="fecha_final" id="fecha_final" class="form-control"
                                            autocomplete="off" required>
                                        <label class="input-group-addon" style="cursor: pointer;"
                                            onclick="$('#fecha_final').datepicker('show');">
                                            <i class="fa fa-calendar" aria-hidden="true"></i>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="status">Estado</label>
                                    <select name="status" id="status" class="form-control">
                                        <option value="1">Activo</option>
                                        <option value="0">Inactivo</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="hora_entrada">Hora de entrada <span class="text-danger">*</span></label>
                                    <input type="time" name="hora_entrada" id="hora_entrada" class="form-control"
                                        required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="nro_horas">Nro. de Horas <span class="text-danger">*</span></label>
                                    <input type="number" name="nro_horas" id="nro_horas" class="form-control"
                                        min="1" max="20" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="duracion">Duración (min) <span class="text-danger">*</span></label>
                                    <input type="number" name="duracion" id="duracion" class="form-control"
                                        min="1" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div id="contenedor-bloques-horas"
                                    style="margin-top: 10px; max-height: 250px; overflow-y: auto;"></div>
                            </div>
                        </div>

                        <div class="form-group text-right" style="margin-top: 20px; margin-bottom: 0;">
                            <button id="btn-cancel" type="button" class="btn btn-default"
                                data-dismiss="modal">Cancelar</button>
                            <button id="btn-save" type="submit" class="btn btn-success">Guardar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const baseUrl = $('#frm-horario').attr('action').replace(/\/$/, '');

            window.cargarPaginacion = function(pagina, idPeriodoLectivo) {
                $('#pagina_actual').val(pagina);

                const params = new URLSearchParams();
                params.append('pagina', pagina);
                params.append('id_periodo_lectivo', idPeriodoLectivo);

                fetch(`${baseUrl}/paginar`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: params
                    })
                    .then(res => res.json())
                    .then(data => {
                        const $tbody = $('#tbody_horarios');
                        const $pag = $('#pagination');
                        $tbody.empty();
                        $pag.empty();

                        if (!data.items || data.items.length === 0) {
                            $tbody.html(
                                '<tr><td colspan="8" class="text-center text-muted">Aún no se han definido horarios para este período...</td></tr>'
                            );
                            return;
                        }

                        data.items.forEach((h, idx) => {
                            const nro = data.offset + idx + 1;
                            const badgeEstado = parseInt(h.estado, 10) === 1 ?
                                '<span class="label label-success">ACTIVO</span>' :
                                '<span class="label label-default">INACTIVO</span>';

                            $tbody.append(`
                    <tr>
                        <td class="text-center">${nro}</td>
                        <td class="text-center">${h.id_horario_def}</td>
                        <td><strong>${h.ho_titulo}</strong></td>
                        <td class="text-center">${h.fecha_creacion}</td>
                        <td class="text-center">${h.fecha_inicial}</td>
                        <td class="text-center">${h.fecha_final}</td>
                        <td class="text-center">${badgeEstado}</td>
                        <td class="text-center">
                            <div class="btn-group">
                                <button type="button" class="btn btn-warning btn-xs item-edit" data-id="${h.id_horario_def}" title="Editar">
                                    <i class="fa fa-pencil"></i>
                                </button>
                                <button type="button" class="btn btn-danger btn-xs item-delete" data-id="${h.id_horario_def}" title="Eliminar">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `);
                        });

                        if (data.total_paginas > 1) {
                            for (let i = 1; i <= data.total_paginas; i++) {
                                const active = (i === data.pagina_actual) ? 'class="active"' : '';
                                $pag.append(
                                    `<li ${active}><a href="javascript:;" onclick="cargarPaginacion(${i}, ${idPeriodoLectivo})">${i}</a></li>`
                                );
                            }
                        }
                    });
            };

            $('.select2').select2();

            // Delegación segura para Select2 y select nativo
            $(document).on('change select2:select', '#cboPeriodos', function() {
                const idPeriodo = $(this).val();
                if (!idPeriodo || idPeriodo === '0') {
                    $('#tbody_horarios').html(
                        '<tr><td colspan="8" class="text-center text-muted">Debe seleccionar un período lectivo...</td></tr>'
                        );
                    $('#pagination').empty();
                } else {
                    cargarPaginacion(1, idPeriodo);
                }
            });

            // Carga inicial automática si ya viene un período seleccionado (o si solo hay uno disponible)
            const periodoInicial = $('#cboPeriodos').val();
            if (periodoInicial && periodoInicial !== '0') {
                cargarPaginacion(1, periodoInicial);
            } else if ($('#cboPeriodos option').length === 2) {
                const unicoId = $('#cboPeriodos option').eq(1).val();
                $('#cboPeriodos').val(unicoId).trigger('change');
            }

            $('#fecha_inicial, #fecha_final').datepicker({
                dateFormat: 'yy-mm-dd',
                firstDay: 1
            });

            // Cargar tabla inicial si ya viene un período seleccionado
            if ($('#cboPeriodos').val() && $('#cboPeriodos').val() !== '0') {
                cargarPaginacion(1, $('#cboPeriodos').val());
            }

            $('#cboPeriodos').on('change', function() {
                const idPeriodo = $(this).val();
                if (!idPeriodo || idPeriodo === '0') {
                    $('#tbody_horarios').html(
                        '<tr><td colspan="8" class="text-center text-muted">Debe seleccionar un período lectivo...</td></tr>'
                    );
                    $('#pagination').empty();
                } else {
                    cargarPaginacion(1, idPeriodo);
                }
            });

            $('#nro_horas, #hora_entrada, #duracion').on('input change', function() {
                if ($('#btn-save').text().trim() !== 'Actualizar') {
                    generarCamposHoras();
                }
            });

            $('#btn-nuevo-horario').on('click', function() {
                $('#frm-horario')[0].reset();
                $('#id_horario_def').val('0');
                $('#contenedor-bloques-horas').empty();
                $('#btn-save').text('Guardar');
                $('#titulo').text('Nuevo Horario');
            });

            $('#tbody_horarios').on('click', '.item-edit', function() {
                const idHorarioDef = $(this).data('id');

                $('#titulo').text('Editar Horario');
                $('#btn-save').text('Actualizar');
                $('#contenedor-bloques-horas').html(
                    '<div class="text-center" style="padding:10px;"><i class="fa fa-spinner fa-spin"></i> Cargando bloques...</div>'
                );
                $('#modal-horario').modal('show');

                fetch(`${baseUrl}/${idHorarioDef}/edit`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(resp => {
                        if (!resp.ok) {
                            Swal.fire('Error', resp.mensaje || 'No se pudo cargar el horario.',
                                'error');
                            return;
                        }

                        const data = resp.data;
                        $('#id_horario_def').val(data.id_horario_def);
                        $('#ho_titulo').val(data.ho_titulo);
                        $('#fecha_inicial').val(data.fecha_inicial);
                        $('#fecha_final').val(data.fecha_final);
                        $('#hora_entrada').val((data.hora_entrada || '').substring(0, 5));
                        $('#nro_horas').val(data.nro_horas);
                        $('#duracion').val(data.duracion);
                        $('#status').val(data.estado);

                        const $contenedor = $('#contenedor-bloques-horas');
                        $contenedor.empty();

                        if (data.detalles && data.detalles.length > 0) {
                            $contenedor.append(
                                '<h5 style="font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #ddd; padding-bottom: 5px;">Configuración de cada Bloque:</h5>'
                            );
                            data.detalles.forEach(bloque => {
                                const ini = (bloque.hora_inicio || '').substring(0, 5);
                                const fin = (bloque.hora_fin || '').substring(0, 5);

                                $contenedor.append(`
                        <div class="row" style="margin-bottom: 8px; background: #fdfdfd; padding: 6px; border: 1px solid #e3e3e3; border-radius: 4px; display: flex; align-items: center;">
                            <div class="col-xs-4">
                                <input type="text" name="detalle_hora_nombre[]" class="form-control input-sm" value="${bloque.nombre}" placeholder="Nombre" required style="font-weight: bold;">
                            </div>
                            <div class="col-xs-4">
                                <input type="time" name="detalle_hora_inicio[]" class="form-control input-sm" value="${ini}" required>
                            </div>
                            <div class="col-xs-4">
                                <input type="time" name="detalle_hora_fin[]" class="form-control input-sm" value="${fin}" required>
                            </div>
                        </div>
                    `);
                            });
                        }
                    });
            });

            $('#frm-horario').on('submit', function(e) {
                e.preventDefault();

                const idHorarioDef = $('#id_horario_def').val();
                const idPeriodoLectivo = $('#cboPeriodos').val();
                const esEdicion = ($('#btn-save').text().trim() === 'Actualizar');

                if (!idPeriodoLectivo || idPeriodoLectivo === '0') {
                    Swal.fire('Atención', 'Debe seleccionar un período lectivo.', 'warning');
                    return;
                }

                if ($("input[name='detalle_hora_nombre[]']").length === 0) {
                    Swal.fire('Atención', 'Debe configurar al menos un bloque de horas.', 'warning');
                    return;
                }

                const formData = new FormData(this);
                formData.append('id_periodo_lectivo', idPeriodoLectivo);

                const endpoint = esEdicion ? `${baseUrl}/${idHorarioDef}/update` : baseUrl;
                const $btnSave = $('#btn-save').prop('disabled', true);

                fetch(endpoint, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(resp => {
                        Swal.fire({
                            title: resp.titulo || 'Proceso',
                            text: resp.mensaje,
                            icon: resp.tipo_mensaje || (resp.ok ? 'success' : 'error')
                        });

                        if (resp.ok) {
                            $('#modal-horario').modal('hide');
                            cargarPaginacion($('#pagina_actual').val(), idPeriodoLectivo);
                        }
                    })
                    .finally(() => $btnSave.prop('disabled', false));
            });

            $('#tbody_horarios').on('click', '.item-delete', function(e) {
                e.preventDefault();
                const id = $(this).data('id');
                const idPeriodoLectivo = $('#cboPeriodos').val();

                Swal.fire({
                    title: '¿Eliminar este horario?',
                    text: 'Se eliminará la definición y todos sus bloques horarios.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then(result => {
                    if (result.isConfirmed) {
                        fetch(`${baseUrl}/${id}/delete`, {
                                method: 'POST',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(res => res.json())
                            .then(resp => {
                                Swal.fire(resp.titulo, resp.mensaje, resp.tipo_mensaje);
                                if (resp.ok) {
                                    cargarPaginacion($('#pagina_actual').val(),
                                        idPeriodoLectivo);
                                }
                            });
                    }
                });
            });

            function generarCamposHoras() {
                const nroHoras = parseInt($('#nro_horas').val(), 10) || 0;
                const horaEntrada = $('#hora_entrada').val();
                const duracionMinutos = parseInt($('#duracion').val(), 10) || 0;
                const $contenedor = $('#contenedor-bloques-horas');

                $contenedor.empty();
                if (nroHoras <= 0 || !horaEntrada || duracionMinutos <= 0) return;

                $contenedor.append(
                    '<h5 style="font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #ddd; padding-bottom: 5px;">Configuración de cada Bloque:</h5>'
                );

                const partesHora = horaEntrada.split(':');
                let minutosActuales = ((parseInt(partesHora[0], 10) || 0) * 60) + (parseInt(partesHora[1], 10) ||
                    0);

                for (let i = 1; i <= nroHoras; i++) {
                    const ini = minutosAHoraTexto(minutosActuales);
                    minutosActuales += duracionMinutos;
                    const fin = minutosAHoraTexto(minutosActuales);

                    $contenedor.append(`
                <div class="row" style="margin-bottom: 8px; background: #fdfdfd; padding: 6px; border: 1px solid #e3e3e3; border-radius: 4px; display: flex; align-items: center;">
                    <div class="col-xs-4">
                        <input type="text" name="detalle_hora_nombre[]" class="form-control input-sm" value="Hora ${i}" placeholder="Nombre" required style="font-weight: bold;">
                    </div>
                    <div class="col-xs-4">
                        <input type="time" name="detalle_hora_inicio[]" class="form-control input-sm" value="${ini}" required>
                    </div>
                    <div class="col-xs-4">
                        <input type="time" name="detalle_hora_fin[]" class="form-control input-sm" value="${fin}" required>
                    </div>
                </div>
            `);
                }
            }

            function minutosAHoraTexto(totalMinutos) {
                const horas = Math.floor(totalMinutos / 60) % 24;
                const minutos = totalMinutos % 60;
                return (horas < 10 ? '0' : '') + horas + ':' + (minutos < 10 ? '0' : '') + minutos;
            }
        });
    </script>
@endsection
