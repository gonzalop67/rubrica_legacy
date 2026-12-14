@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Configuración
            <small>{{ $title }}</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-graduation-cap"></i> {{ $title }}</h3>
            </div>

            <div class="box-body">
                <form id="formAsociar" class="form-horizontal">
                    <div class="form-group">
                        <label for="cboParalelos" class="col-sm-2 control-label">Paralelo <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-control select2" id="cboParalelos" name="id_paralelo" style="width: 100%;" required>
                                <option value="">-- Seleccione un Paralelo --</option>
                                @foreach ($paralelos as $par)
                                    <option value="{{ $par['id_paralelo'] }}">{{ $par['nombre_completo'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="cboDocentes" class="col-sm-2 control-label">Tutor <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-control select2" id="cboDocentes" name="id_usuario" style="width: 100%;" required>
                                <option value="">-- Seleccione un Tutor --</option>
                                @foreach ($tutores as $tutor)
                                    <option value="{{ $tutor['id_usuario'] }}">{{ trim($tutor['nombre_completo']) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <div class="col-sm-offset-2 col-sm-10">
                            <button type="submit" id="btnAsociar" class="btn btn-primary btn-block">
                                <i class="fa fa-plus-circle"></i> Asociar Tutor
                            </button>
                        </div>
                    </div>
                </form>

                <hr>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr class="active">
                                <th class="text-center" style="width: 60px;">Nro.</th>
                                <th class="text-center" style="width: 70px;">Id</th>
                                <th>Paralelo</th>
                                <th>Tutor</th>
                                <th class="text-center" style="width: 100px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="lista_paralelos_tutores">
                            <tr>
                                <td colspan="5" class="text-center text-muted" style="padding: 20px;">
                                    <i class="fa fa-spinner fa-spin"></i> Cargando asociaciones...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="box-footer">
                <div class="row">
                    <div class="col-sm-10 text-right">
                        <label class="control-label" style="padding-top: 6px;">Total Tutores Asociados:</label>
                    </div>
                    <div class="col-sm-2">
                        <input type="text" class="form-control text-right" id="total_tutores" value="0" readonly style="font-weight: bold;">
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script src="{{ $assetBase }}/assets/js/admin/paralelos_tutores.js"></script>
@endsection
