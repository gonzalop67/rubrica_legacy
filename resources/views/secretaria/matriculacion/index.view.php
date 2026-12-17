@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Matriculación
            <small>Paralelos</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-header with-border">
                <div class="row">
                    <div class="col-md-7 col-sm-12" style="margin-bottom: 5px;">
                        @if ($periodoTerminado !== 'T')
                            <button type="button" id="btn_new_student" class="btn btn-primary btn-sm" style="display: none;"
                                data-toggle="modal" data-target="#newStudentModal">
                                <i class="fa fa-plus-circle"></i> Nuevo Estudiante
                            </button>

                            <button type="button" id="btn_inactive_students" class="btn btn-danger btn-sm"
                                style="display: none;" data-toggle="modal" data-target="#deletedStudentModal">
                                <i class="fa fa-user-times"></i> Estudiantes Inactivos
                                <span class="badge" id="badge_inactivos">0</span>
                            </button>
                        @endif
                    </div>

                    <div class="col-md-5 col-sm-12">
                        <form id="form-search" autocomplete="off">
                            <input type="hidden" id="historico_id_estudiante" value="">
                            <div class="input-group input-group-sm">
                                <input type="text" id="input_search" class="form-control text-uppercase"
                                    placeholder="Buscar estudiante antiguo (nombre o cédula)...">
                                <span class="input-group-btn">
                                    <button type="submit" class="btn btn-default" title="Ver histórico">
                                        <i class="fa fa-search"></i>
                                    </button>
                                </span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="box-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-horizontal">
                            <div class="form-group" style="margin-bottom: 10px;">
                                <label for="id_paralelo" class="col-sm-1 control-label">Paralelo:</label>
                                <div class="col-sm-11">
                                    <select class="form-control" name="id_paralelo" id="id_paralelo">
                                        <option value="">-- Seleccione un paralelo --</option>
                                        @if (!empty($paralelos))
                                            @foreach ($paralelos as $p)
                                                <option value="{{ $p['id_paralelo'] }}">
                                                    {{ $p['cu_nombre'] }} "{{ $p['pa_nombre'] }}" - {{ $p['es_figura'] }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="contar_estudiantes_por_genero" class="alert alert-default"
                    style="background-color: #f9f9f9; border: 1px solid #ddd; padding: 8px 15px; margin-bottom: 12px; display: none;">
                    <strong>Total Estudiantes:</strong> <span id="lbl_total" class="label label-primary">0</span>
                    &nbsp;|&nbsp;
                    <strong>Mujeres:</strong> <span id="lbl_mujeres" class="label label-danger">0</span> &nbsp;|&nbsp;
                    <strong>Hombres:</strong> <span id="lbl_hombres" class="label label-info">0</span>
                </div>

                <div class="table-responsive">
                    <table id="t_estudiantes" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr style="background-color: #f4f4f4;">
                                <th style="width: 40px;">#</th>
                                <th style="width: 60px;">Id</th>
                                <th style="width: 70px;">Mat.</th>
                                <th>Apellidos</th>
                                <th>Nombres</th>
                                <th style="width: 110px;">DNI</th>
                                <th style="width: 100px;">Fec. Nac.</th>
                                <th style="width: 60px;">Edad</th>
                                <th style="width: 100px;">Género</th>
                                <th class="text-center" style="width: 75px;">Retirado</th>
                                <th class="text-right" style="width: 130px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbody_estudiantes">
                            <tr>
                                <td colspan="11" class="text-center text-muted" style="padding: 20px;">
                                    Debe seleccionar un paralelo para visualizar los estudiantes matriculados...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Formulario oculto para certificado legado -->
                <form id="formulario_certificado" action="{{ $assetBase }}/gestion-matriculacion/certificado"
                    method="post" target="_blank" style="display:none;">
                    <input id="id_paralelo_certificado" name="id_paralelo_certificado" type="hidden" />
                    <input id="cert_id_estudiante" name="id_estudiante" type="hidden" />
                </form>
            </div>
        </div>
    </section>

    <!-- MODAL: NUEVO ESTUDIANTE -->
    <div class="modal fade" id="newStudentModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel1">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="myModalLabel1"><i class="fa fa-user-plus"></i> Nuevo Estudiante</h4>
                </div>
                <form id="form_insert" autocomplete="off">
                    <div class="modal-body">
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="new_id_tipo_documento">Tipo de Documento <span
                                        class="text-danger">*</span></label>
                                <select class="form-control" id="new_id_tipo_documento" name="id_tipo_documento"
                                    required>
                                    @foreach ($tiposDocumento as $td)
                                        <option value="{{ $td['id_tipo_documento'] }}">{{ $td['td_nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="new_dni">DNI / Cédula <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" id="new_dni"
                                    name="es_cedula" maxlength="16" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="new_apellidos">Apellidos <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" id="new_apellidos"
                                    name="es_apellidos" maxlength="32" required>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="new_nombres">Nombres <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" id="new_nombres"
                                    name="es_nombres" maxlength="32" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="new_fec_nac">Fecha de Nacimiento <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="new_fec_nac" name="es_fec_nacim"
                                    required>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="new_edad">Edad</label>
                                <input type="text" class="form-control" id="new_edad" readonly>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="new_direccion">Dirección <span class="text-danger">*</span></label>
                            <input type="text" class="form-control text-uppercase" id="new_direccion"
                                name="es_direccion" maxlength="128" required>
                        </div>

                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="new_sector">Sector <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" id="new_sector"
                                    name="es_sector" maxlength="36" required>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="new_telefono">Celular / Teléfono <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="new_telefono" name="es_telefono"
                                    maxlength="32" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="new_email">E-mail</label>
                            <input type="email" class="form-control text-lowercase" id="new_email" name="es_email"
                                maxlength="64">
                        </div>

                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="new_genero">Género <span class="text-danger">*</span></label>
                                <select class="form-control" id="new_genero" name="id_def_genero" required>
                                    @foreach ($generos as $g)
                                        <option value="{{ $g['id_def_genero'] }}">{{ $g['dg_nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="new_nacionalidad">Nacionalidad <span class="text-danger">*</span></label>
                                <select class="form-control" id="new_nacionalidad" name="id_def_nacionalidad" required>
                                    @foreach ($nacionalidades as $n)
                                        <option value="{{ $n['id_def_nacionalidad'] }}">{{ $n['dn_nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Guardar y Matricular
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: EDITAR ESTUDIANTE -->
    <div class="modal fade" id="editStudentModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel2">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="myModalLabel2"><i class="fa fa-pencil"></i> Editar Estudiante</h4>
                </div>
                <form id="form_edit" autocomplete="off">
                    <input type="hidden" id="edit_id_estudiante" name="id_estudiante" value="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="edit_id_tipo_documento">Tipo de Documento <span
                                        class="text-danger">*</span></label>
                                <select class="form-control" id="edit_id_tipo_documento" name="id_tipo_documento"
                                    required>
                                    @foreach ($tiposDocumento as $td)
                                        <option value="{{ $td['id_tipo_documento'] }}">{{ $td['td_nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="edit_dni">DNI / Cédula <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" id="edit_dni"
                                    name="es_cedula" maxlength="16" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="edit_apellidos">Apellidos <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" id="edit_apellidos"
                                    name="es_apellidos" maxlength="32" required>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="edit_nombres">Nombres <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" id="edit_nombres"
                                    name="es_nombres" maxlength="32" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="edit_fec_nac">Fecha de Nacimiento <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="edit_fec_nac" name="es_fec_nacim"
                                    required>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="edit_edad">Edad</label>
                                <input type="text" class="form-control" id="edit_edad" readonly>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="edit_direccion">Dirección <span class="text-danger">*</span></label>
                            <input type="text" class="form-control text-uppercase" id="edit_direccion"
                                name="es_direccion" maxlength="128" required>
                        </div>

                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="edit_sector">Sector <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" id="edit_sector"
                                    name="es_sector" maxlength="36" required>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="edit_telefono">Celular / Teléfono <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_telefono" name="es_telefono"
                                    maxlength="32" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="edit_email">E-mail</label>
                            <input type="email" class="form-control text-lowercase" id="edit_email" name="es_email"
                                maxlength="64">
                        </div>

                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="edit_genero">Género <span class="text-danger">*</span></label>
                                <select class="form-control" id="edit_genero" name="id_def_genero" required>
                                    @foreach ($generos as $g)
                                        <option value="{{ $g['id_def_genero'] }}">{{ $g['dg_nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="edit_nacionalidad">Nacionalidad <span class="text-danger">*</span></label>
                                <select class="form-control" id="edit_nacionalidad" name="id_def_nacionalidad" required>
                                    @foreach ($nacionalidades as $n)
                                        <option value="{{ $n['id_def_nacionalidad'] }}">{{ $n['dn_nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="edit_id_paralelo">Cambiar de Paralelo</label>
                            <select class="form-control" id="edit_id_paralelo" name="id_paralelo">
                                @if (!empty($paralelos))
                                    @foreach ($paralelos as $p)
                                        <option value="{{ $p['id_paralelo'] }}">
                                            {{ $p['cu_nombre'] }} "{{ $p['pa_nombre'] }}" - {{ $p['es_figura'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="fa fa-save"></i> Actualizar Datos
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: ESTUDIANTES DES-MATRICULADOS -->
    <div class="modal fade" id="deletedStudentModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel3">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="myModalLabel3"><i class="fa fa-user-times"></i> Estudiantes
                        Des-matriculados</h4>
                </div>
                <div class="modal-body table-responsive">
                    <table id="t_deleted" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Id</th>
                                <th>Mat.</th>
                                <th>Apellidos</th>
                                <th>Nombres</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbody_deleted">
                            <tr>
                                <td colspan="6" class="text-center text-muted">Sin registros.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: HISTÓRICO DE ESTUDIANTE ANTIGUO -->
    <div class="modal fade" id="storyStudentModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel4">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="myModalLabel4"><i class="fa fa-history"></i> Histórico del Estudiante
                    </h4>
                    <p class="text-muted" style="margin: 4px 0 0;"><strong id="nombre_estudiante_modal"></strong></p>
                </div>
                <div class="modal-body table-responsive">
                    <table id="t_found" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Id</th>
                                <th>Modalidad</th>
                                <th>Periodo Lectivo</th>
                                <th>Curso</th>
                                <th>Paralelo</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody id="tbody_found">
                            <tr>
                                <td colspan="6" class="text-center text-muted">Sin registros previos.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancelar</button>
                    @if ($periodoTerminado !== 'T')
                        <button type="button" id="btn_matricular_antiguo" class="btn btn-success">
                            <i class="fa fa-check-circle"></i> Matricular en el Paralelo Seleccionado
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const baseUrl = '{{ $assetBase }}/gestion-matriculacion';
            const periodoTerminado = '{{ $periodoTerminado }}';

            function calcularEdad(fechaStr) {
                if (!fechaStr) return '';
                const partes = fechaStr.split('-');
                if (partes.length !== 3) return '';
                const hoy = new Date();
                const nac = new Date(parseInt(partes[0], 10), parseInt(partes[1], 10) - 1, parseInt(partes[2], 10));
                let edad = hoy.getFullYear() - nac.getFullYear();
                const m = hoy.getMonth() - nac.getMonth();
                if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) {
                    edad--;
                }
                return isNaN(edad) ? '' : edad;
            }

            function cedulaValida(cedula) {
                if (cedula.length !== 10 || !/^\d+$/.test(cedula)) return false;
                let total = 0;
                for (let i = 0; i < 9; i++) {
                    let num = parseInt(cedula.charAt(i), 10);
                    if (i % 2 === 0) {
                        num *= 2;
                        if (num > 9) num -= 9;
                    }
                    total += num;
                }
                const digitoVerificador = total % 10 ? 10 - (total % 10) : 0;
                return parseInt(cedula.charAt(9), 10) === digitoVerificador;
            }

            function cargarEstudiantesParalelo() {
                const idParalelo = $('#id_paralelo').val();
                if (!idParalelo) {
                    $('#btn_new_student, #btn_inactive_students, #contar_estudiantes_por_genero').hide();
                    $('#tbody_estudiantes').html(
                        '<tr><td colspan="11" class="text-center text-muted" style="padding: 20px;">Debe seleccionar un paralelo para visualizar los estudiantes matriculados...</td></tr>'
                    );
                    return;
                }

                if (periodoTerminado !== 'T') {
                    $('#btn_new_student, #btn_inactive_students').show();
                }

                $.post(`${baseUrl}/listar`, {
                    id_paralelo: idParalelo
                }, function(res) {
                    if (!res.ok) return;

                    // Conteo por género
                    $('#lbl_total').text(res.conteo.total);
                    $('#lbl_mujeres').text(res.conteo.mujeres);
                    $('#lbl_hombres').text(res.conteo.hombres);
                    $('#contar_estudiantes_por_genero').show();

                    // Tabla de estudiantes matriculados
                    let html = '';
                    if (res.estudiantes.length === 0) {
                        html =
                            '<tr><td colspan="11" class="text-center text-muted" style="padding: 20px;">No hay estudiantes matriculados en este paralelo.</td></tr>';
                    } else {
                        res.estudiantes.forEach((est, idx) => {
                            const checked = est.es_retirado === 'S' ? 'checked' : '';
                            const edad = calcularEdad(est.es_fec_nacim);
                            const disabledChk = periodoTerminado === 'T' ? 'disabled' : '';

                            let acciones = `
                                <button type="button" class="btn btn-xs btn-info btn-certificado" data-id="${est.id_estudiante}" title="Certificado de Matrícula">
                                    <i class="fa fa-file-pdf-o"></i>
                                </button>
                            `;

                            if (periodoTerminado !== 'T') {
                                acciones = `
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-xs btn-warning btn-editar" data-id="${est.id_estudiante}" title="Editar">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-info btn-certificado" data-id="${est.id_estudiante}" title="Certificado de Matrícula">
                                            <i class="fa fa-file-pdf-o"></i>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-danger btn-quitar" data-id="${est.id_estudiante}" title="Quitar del paralelo">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </div>
                                `;
                            }

                            html += `
                                <tr>
                                    <td>${idx + 1}</td>
                                    <td>${est.id_estudiante}</td>
                                    <td>${est.nro_matricula}</td>
                                    <td>${est.es_apellidos}</td>
                                    <td>${est.es_nombres}</td>
                                    <td>${est.es_cedula}</td>
                                    <td>${est.es_fec_nacim}</td>
                                    <td>${edad}</td>
                                    <td>${est.genero || ''}</td>
                                    <td class="text-center">
                                        <input type="checkbox" class="chk-retirado" data-id="${est.id_estudiante}" ${checked} ${disabledChk}>
                                    </td>
                                    <td class="text-right">${acciones}</td>
                                </tr>
                            `;
                        });
                    }
                    $('#tbody_estudiantes').html(html);

                    // Tabla de des-matriculados
                    $('#badge_inactivos').text(res.desmatriculados.length);
                    let htmlDel = '';
                    if (res.desmatriculados.length === 0) {
                        htmlDel =
                            '<tr><td colspan="6" class="text-center text-muted">No existen estudiantes des-matriculados en este paralelo.</td></tr>';
                    } else {
                        res.desmatriculados.forEach((d, idx) => {
                            htmlDel += `
                                <tr>
                                    <td>${idx + 1}</td>
                                    <td>${d.id_estudiante}</td>
                                    <td>${d.nro_matricula}</td>
                                    <td>${d.es_apellidos}</td>
                                    <td>${d.es_nombres}</td>
                                    <td class="text-right">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-xs btn-success btn-reintegrar" data-id="${d.id_estudiante_periodo_lectivo}" title="Volver a matricular">
                                                <i class="fa fa-undo"></i> Reintegrar
                                            </button>
                                            <button type="button" class="btn btn-xs btn-danger btn-eliminar-def" data-id="${d.id_estudiante_periodo_lectivo}" title="Eliminar definitivamente">
                                                <i class="fa fa-times"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                    }
                    $('#tbody_deleted').html(htmlDel);
                }, 'json');
            }

            $('#id_paralelo').on('change', cargarEstudiantesParalelo);

            // Cálculo automático de edad
            $('#new_fec_nac').on('change blur', function() {
                $('#new_edad').val(calcularEdad($(this).val()));
            });
            $('#edit_fec_nac').on('change blur', function() {
                $('#edit_edad').val(calcularEdad($(this).val()));
            });

            // Verificar cédula repetida
            $('#new_dni').on('blur', function() {
                const cedula = $(this).val().trim();
                if (!cedula) return;
                $.post(`${baseUrl}/verificar-cedula`, {
                    es_cedula: cedula
                }, function(res) {
                    if (res.existe) {
                        Swal.fire('Documento duplicado', res.message, 'warning');
                    }
                }, 'json');
            });

            // Insertar nuevo estudiante
            $('#form_insert').on('submit', function(e) {
                e.preventDefault();
                const idParalelo = $('#id_paralelo').val();
                const tipoDoc = $('#new_id_tipo_documento').val();
                const cedula = $('#new_dni').val().trim();

                if (tipoDoc == '1' && !cedulaValida(cedula)) {
                    Swal.fire('Cédula inválida', 'El número de cédula ecuatoriana ingresado no es válido.',
                        'warning');
                    return;
                }

                const formData = $(this).serialize() + `&id_paralelo=${idParalelo}`;
                $.post(`${baseUrl}/store`, formData, function(res) {
                    if (res.ok) {
                        $('#newStudentModal').modal('hide');
                        $('#form_insert')[0].reset();
                        $('#new_edad').val('');
                        Swal.fire('¡Matriculado!', res.message, 'success');
                        cargarEstudiantesParalelo();
                    } else {
                        Swal.fire('Atención', res.message, 'warning');
                    }
                }, 'json').fail(xhr => {
                    const msg = xhr.responseJSON?.message || 'Error al registrar el estudiante.';
                    Swal.fire('Error', msg, 'error');
                });
            });

            // Abrir modal editar
            $(document).on('click', '.btn-editar', function() {
                const id = $(this).data('id');
                $.get(`${baseUrl}/${id}/edit`, function(res) {
                    if (!res.ok) return;
                    const d = res.data;
                    $('#edit_id_estudiante').val(d.id_estudiante);
                    $('#edit_id_tipo_documento').val(d.id_tipo_documento);
                    $('#edit_dni').val(d.es_cedula);
                    $('#edit_apellidos').val(d.es_apellidos);
                    $('#edit_nombres').val(d.es_nombres);
                    $('#edit_fec_nac').val(d.es_fec_nacim);
                    $('#edit_edad').val(calcularEdad(d.es_fec_nacim));
                    $('#edit_direccion').val(d.es_direccion);
                    $('#edit_sector').val(d.es_sector);
                    $('#edit_telefono').val(d.es_telefono);
                    $('#edit_email').val(d.es_email);
                    $('#edit_genero').val(d.id_def_genero);
                    $('#edit_nacionalidad').val(d.id_def_nacionalidad);
                    $('#edit_id_paralelo').val(d.id_paralelo || $('#id_paralelo').val());
                    $('#editStudentModal').modal('show');
                }, 'json');
            });

            // Guardar edición
            $('#form_edit').on('submit', function(e) {
                e.preventDefault();
                const id = $('#edit_id_estudiante').val();
                const tipoDoc = $('#edit_id_tipo_documento').val();
                const cedula = $('#edit_dni').val().trim();

                if (tipoDoc == '1' && !cedulaValida(cedula)) {
                    Swal.fire('Cédula inválida', 'El número de cédula ecuatoriana ingresado no es válido.',
                        'warning');
                    return;
                }

                $.post(`${baseUrl}/${id}/update`, $(this).serialize(), function(res) {
                    if (res.ok) {
                        $('#editStudentModal').modal('hide');
                        Swal.fire('¡Actualizado!', res.message, 'success');
                        cargarEstudiantesParalelo();
                    } else {
                        Swal.fire('Atención', res.message, 'warning');
                    }
                }, 'json').fail(xhr => {
                    const msg = xhr.responseJSON?.message || 'Error al actualizar.';
                    Swal.fire('Error', msg, 'error');
                });
            });

            // Quitar estudiante del paralelo
            $(document).on('click', '.btn-quitar', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: '¿Quitar estudiante de este paralelo?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Sí, quitar',
                    cancelButtonText: 'Cancelar'
                }).then(result => {
                    if (!result.isConfirmed) return;

                    $.post(`${baseUrl}/${id}/quitar`, {}, function(res) {
                        if (res.requiere_confirmacion) {
                            Swal.fire({
                                title: 'Estudiante sin calificaciones',
                                text: res.message,
                                icon: 'question',
                                showCancelButton: true,
                                showDenyButton: true,
                                confirmButtonColor: '#d33',
                                denyButtonColor: '#3085d6',
                                confirmButtonText: 'Eliminar permanentemente',
                                denyButtonText: 'Solo des-matricular',
                                cancelButtonText: 'Cancelar'
                            }).then(sub => {
                                if (sub.isConfirmed) {
                                    $.post(`${baseUrl}/${id}/quitar`, {
                                        eliminar_definitivo: 1
                                    }, r => {
                                        Swal.fire('Eliminado', r.message,
                                            'success');
                                        cargarEstudiantesParalelo();
                                    }, 'json');
                                } else if (sub.isDenied) {
                                    $.post(`${baseUrl}/${id}/quitar`, {
                                        solo_desmatricular: 1
                                    }, r => {
                                        Swal.fire('Des-matriculado', r
                                            .message, 'info');
                                        cargarEstudiantesParalelo();
                                    }, 'json');
                                }
                            });
                        } else if (res.ok) {
                            Swal.fire('Listo', res.message, 'success');
                            cargarEstudiantesParalelo();
                        }
                    }, 'json');
                });
            });

            // Reintegrar estudiante des-matriculado
            $(document).on('click', '.btn-reintegrar', function() {
                const idEp = $(this).data('id');
                $.post(`${baseUrl}/${idEp}/reintegrar`, {}, function(res) {
                    if (res.ok) {
                        $('#deletedStudentModal').modal('hide');
                        Swal.fire('Reintegrado', res.message, 'success');
                        cargarEstudiantesParalelo();
                    }
                }, 'json');
            });

            // Eliminar definitivamente de este periodo
            $(document).on('click', '.btn-eliminar-def', function() {
                const idEp = $(this).data('id');
                Swal.fire({
                    title: '¿Eliminar matrícula definitivamente?',
                    text: 'Se quitará por completo de este periodo lectivo.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then(r => {
                    if (r.isConfirmed) {
                        $.post(`${baseUrl}/${idEp}/destroy`, {}, function(res) {
                            if (res.ok) {
                                $('#deletedStudentModal').modal('hide');
                                Swal.fire('Eliminado', res.message, 'success');
                                cargarEstudiantesParalelo();
                            }
                        }, 'json');
                    }
                });
            });

            // Checkbox Retirado / Desertor
            $(document).on('change', '.chk-retirado', function() {
                const id = $(this).data('id');
                const estado = $(this).is(':checked') ? 'S' : 'N';
                $.post(`${baseUrl}/${id}/estado-retirado`, {
                    es_retirado: estado
                });
            });

            // Certificado de matrícula
            $(document).on('click', '.btn-certificado', function() {
                const id = $(this).data('id');
                $('#id_paralelo_certificado').val($('#id_paralelo').val());
                $('#cert_id_estudiante').val(id);
                $('#formulario_certificado').submit();
            });

            // Autocompletado de estudiantes antiguos (jQuery UI)
            if ($.fn.autocomplete) {
                $('#input_search').autocomplete({
                    minLength: 3,
                    source: function(request, response) {
                        $.post(`${baseUrl}/buscar-antiguos`, {
                            valor: request.term
                        }, function(data) {
                            response(data);
                        }, 'json');
                    },
                    select: function(event, ui) {
                        $('#historico_id_estudiante').val(ui.item.id);
                        $('#nombre_estudiante_modal').text(ui.item.value);
                    }
                });
            }

            // Ver histórico del estudiante seleccionado
            $('#form-search').on('submit', function(e) {
                e.preventDefault();
                const idEstudiante = $('#historico_id_estudiante').val();
                if (!idEstudiante) {
                    Swal.fire('Atención',
                        'Escriba al menos 3 letras y seleccione un estudiante de la lista.', 'info');
                    return;
                }
                $.post(`${baseUrl}/historial`, {
                    id_estudiante: idEstudiante
                }, function(res) {
                    let html = '';
                    if (!res.items || res.items.length === 0) {
                        html =
                            '<tr><td colspan="6" class="text-center text-muted">Sin registros previos.</td></tr>';
                    } else {
                        res.items.forEach(item => {
                            html += `
                                <tr>
                                    <td>${item.id_estudiante_periodo_lectivo}</td>
                                    <td>${item.modalidad || ''}</td>
                                    <td>${item.periodo_lectivo || ''}</td>
                                    <td>${item.curso || ''}</td>
                                    <td>${item.paralelo || ''}</td>
                                    <td>${item.es_estado || ''}</td>
                                </tr>
                            `;
                        });
                    }
                    $('#tbody_found').html(html);
                    $('#storyStudentModal').modal('show');
                }, 'json');
            });

            // Matricular estudiante antiguo en el paralelo actual
            $('#btn_matricular_antiguo').on('click', function() {
                const idEstudiante = $('#historico_id_estudiante').val();
                const idParalelo = $('#id_paralelo').val();

                if (!idParalelo) {
                    Swal.fire('Seleccione un paralelo',
                        'Primero debe elegir un paralelo en la pantalla principal.', 'warning');
                    return;
                }

                $.post(`${baseUrl}/matricular-antiguo`, {
                    id_estudiante: idEstudiante,
                    id_paralelo: idParalelo
                }, function(res) {
                    if (res.ok) {
                        $('#storyStudentModal').modal('hide');
                        $('#form-search')[0].reset();
                        $('#historico_id_estudiante').val('');
                        Swal.fire('¡Matriculado!', res.message, 'success');
                        cargarEstudiantesParalelo();
                    } else {
                        Swal.fire('Atención', res.message, 'warning');
                    }
                }, 'json').fail(xhr => {
                    const msg = xhr.responseJSON?.message || 'No se pudo matricular al estudiante.';
                    Swal.fire('Error', msg, 'error');
                });
            });
        });
    </script>
@endsection
