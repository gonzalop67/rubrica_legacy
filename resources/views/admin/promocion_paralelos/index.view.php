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
                <h3 class="box-title"><i class="fa fa-exchange"></i> {{ $title }}</h3>
            </div>

            <div class="box-body">
                <form id="formAsociar" class="form-horizontal">
                    <div class="form-group">
                        <label for="cboParalelosActuales" class="col-sm-2 control-label">Paralelo Actual <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-control select2" id="cboParalelosActuales" name="id_paralelo_actual" style="width: 100%;" required>
                                <option value="">-- Seleccione un Paralelo Actual --</option>
                                @foreach ($paralelosActuales as $par)
                                    <option value="{{ $par['id_paralelo'] }}">{{ $par['nombre_completo'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="cboParalelosAnteriores" class="col-sm-2 control-label">Paralelo Anterior <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-control select2" id="cboParalelosAnteriores" name="id_paralelo_anterior" style="width: 100%;" required>
                                <option value="">-- Seleccione un Paralelo Anterior --</option>
                                @foreach ($paralelosAnteriores as $par)
                                    <option value="{{ $par['id_paralelo'] }}">{{ $par['nombre_completo'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <div class="col-sm-offset-2 col-sm-10">
                            <button type="submit" id="btnAsociar" class="btn btn-primary btn-block">
                                <i class="fa fa-plus-circle"></i> Asociar Paralelos
                            </button>
                        </div>
                    </div>
                </form>

                <hr>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr class="active">
                                <th class="text-center" style="width: 70px;">Id</th>
                                <th>Paralelo Actual</th>
                                <th>Paralelo Anterior</th>
                                <th class="text-center" style="width: 100px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="lista_items">
                            <tr>
                                <td colspan="4" class="text-center text-muted" style="padding: 20px;">
                                    <i class="fa fa-spinner fa-spin"></i> Cargando asociaciones...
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
    <script src="{{ $assetBase }}/assets/js/admin/promocion_paralelos.js"></script>
@endsection
