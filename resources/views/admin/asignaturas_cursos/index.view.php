@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('styles')
    <style>
        /* Evita que Bootstrap recorte las filas al arrastrarlas con jQuery UI */
        #tablaAsociaciones tbody tr {
            cursor: move;
        }
        .table-responsive {
            overflow-y: visible !important;
        }
        .ui-sortable-helper {
            background-color: #f9f9f9 !important;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            display: table !important;
        }
        .ui-sortable-placeholder {
            visibility: visible !important;
            background-color: #fcf8e3 !important;
            height: 38px;
        }
    </style>
@endsection

@section('content')
    <section class="content-header">
        <h1>
            {{ $title }}
            <small>Malla curricular por curso (arrastra las filas para reordenar)</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-link"></i> Asignación de Malla Curricular</h3>
                <div class="box-tools pull-right">
                    <button type="button" id="btnAbrirClonar" class="btn btn-info btn-sm" disabled>
                        <i class="fa fa-copy"></i> Clonar desde Período Anterior
                    </button>
                </div>
            </div>

            <div class="box-body">
                <form id="formAsociar" class="form-horizontal">
                    <div class="form-group">
                        <label for="cboCursos" class="col-sm-2 control-label">Curso <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-control select2" id="cboCursos" name="id_curso" style="width: 100%;" required>
                                <option value="">-- Seleccione un Curso --</option>
                                @foreach ($cursos as $curso)
                                    <option value="{{ $curso['id_curso'] }}">{{ $curso['nombre_completo'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="cboAsignaturas" class="col-sm-2 control-label">Asignatura <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-control select2" id="cboAsignaturas" name="id_asignatura" style="width: 100%;" required>
                                <option value="">-- Seleccione una Asignatura --</option>
                                @foreach ($asignaturas as $asig)
                                    <option value="{{ $asig['id_asignatura'] }}">
                                        {{ $asig['as_nombre'] }} {{ !empty($asig['ar_nombre']) ? '(' . $asig['ar_nombre'] . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <div class="col-sm-offset-2 col-sm-10">
                            <button type="submit" id="btnAsociar" class="btn btn-primary btn-block">
                                <i class="fa fa-plus-circle"></i> Asociar Asignatura
                            </button>
                        </div>
                    </div>
                </form>

                <hr>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover" id="tablaAsociaciones">
                        <thead>
                            <tr class="active">
                                <th class="text-center" style="width: 45px;"><i class="fa fa-arrows-v"></i></th>
                                <th class="text-center" style="width: 60px;">Orden</th>
                                <th>Curso</th>
                                <th>Área</th>
                                <th>Asignatura</th>
                                <th class="text-center" style="width: 90px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="lista_items">
                            <tr>
                                <td colspan="6" class="text-center text-muted" style="padding: 20px;">
                                    Selecciona un curso en el selector superior para ver sus asignaturas asociadas.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="box-footer">
                <div class="row">
                    <div class="col-sm-10 text-right">
                        <label class="control-label" style="padding-top: 6px;">Total Asignaturas:</label>
                    </div>
                    <div class="col-sm-2">
                        <input type="text" class="form-control text-right" id="total_asignaturas" value="0" readonly style="font-weight: bold;">
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- MODAL: CLONAR MALLA DESDE PERÍODO ANTERIOR --}}
    <div class="modal fade" id="modalClonarMalla" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form id="formClonarMalla" class="modal-content">
                <div class="modal-header bg-info">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title"><i class="fa fa-copy"></i> Clonar Malla Curricular</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="clonar_id_curso" name="id_curso">

                    <div class="alert alert-info" style="padding: 8px 12px;">
                        <i class="fa fa-graduation-cap"></i> Curso destino:
                        <strong id="clonar_nombre_curso">--</strong>
                    </div>

                    <div class="form-group">
                        <label for="id_periodo_origen">Seleccione el Período Lectivo de Origen <span class="text-danger">*</span></label>
                        <select class="form-control" id="id_periodo_origen" name="id_periodo_origen" required>
                            <option value="">-- Seleccione un Período Lectivo --</option>
                            @foreach ($periodosAnteriores as $per)
                                <option value="{{ $per['id_periodo_lectivo'] }}">{{ $per['pe_nombre'] }}</option>
                            @endforeach
                        </select>
                        <span class="help-block">
                            Se copiarán todas las asignaturas y su orden. Si el curso ya tiene materias cargadas en el período actual, se omitirán los duplicados.
                        </span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnConfirmarClonar" class="btn btn-info">
                        <i class="fa fa-clone"></i> Clonar Asignaturas
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ $assetBase }}/assets/js/admin/asignaturas_cursos.js"></script>
@endsection
