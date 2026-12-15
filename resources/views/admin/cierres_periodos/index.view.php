@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Administración
            <small>{{ $title }}</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-calendar-check-o"></i> {{ $title }}</h3>
                <div class="box-tools pull-right">
                    <button type="button" id="process_all" class="btn btn-success btn-sm hide" data-toggle="modal" data-target="#procesarCierresModal">
                        <i class="fa fa-check-square-o"></i> Procesar (0)
                    </button>
                </div>
            </div>

            <div class="box-body">
                <form id="formFiltros" class="form-horizontal">
                    <div class="form-group">
                        <label for="cboPeriodosEvaluacion" class="col-sm-2 control-label">Período <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-control select2" id="cboPeriodosEvaluacion" style="width: 100%;">
                                <option value="">-- Seleccione un Período de Evaluación --</option>
                                @foreach ($periodosEvaluacion as $per)
                                    <option value="{{ $per['id_periodo_evaluacion'] }}">{{ $per['pe_nombre'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="cboParalelo" class="col-sm-2 control-label">Paralelo <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-control select2" id="cboParalelo" style="width: 100%;">
                                <option value="">-- Seleccione un Paralelo --</option>
                                @foreach ($paralelos as $par)
                                    <option value="{{ $par['id_paralelo'] }}">{{ $par['nombre_completo'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </form>

                <hr>

                <div class="table-responsive">
                    <table id="tablaCierres" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr class="active">
                                <th class="text-center" style="width: 40px;">
                                    <input id="check_all" type="checkbox" style="vertical-align: middle;">
                                </th>
                                <th class="text-center" style="width: 50px;">Nro.</th>
                                <th class="text-center" style="width: 60px;">Id</th>
                                <th>Nombre del Aporte</th>
                                <th style="width: 180px;">Fecha de Apertura</th>
                                <th style="width: 180px;">Fecha de Cierre</th>
                                <th class="text-center" style="width: 110px;">Estado</th>
                                <th class="text-center" style="width: 110px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="lista_items">
                            <tr>
                                <td colspan="8" class="text-center text-muted" style="padding: 20px;">
                                    Seleccione un período de evaluación y un paralelo para gestionar sus fechas.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    {{-- MODAL: PROCESAR FECHA DE CIERRE MASIVA --}}
    <div class="modal fade" id="procesarCierresModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form id="form_process" class="modal-content" autocomplete="off">
                <div class="modal-header bg-green">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title"><i class="fa fa-calendar-times-o"></i> Procesar Fecha de Cierre Masiva</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="procesar_fecha_cierre">Nueva Fecha de Cierre <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="procesar_fecha_cierre" name="fecha_cierre" required>
                        <span class="help-block">
                            Se aplicará esta fecha de cierre a todos los aportes seleccionados y se actualizará su estado automáticamente.
                        </span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnProcesarMasivo" class="btn btn-success">
                        <i class="fa fa-save"></i> Procesar
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ $assetBase }}/assets/js/admin/cierres_periodos.js"></script>
@endsection
