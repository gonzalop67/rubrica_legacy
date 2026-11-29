@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Tipos de Aporte de Evaluación
            <small>Editar</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><strong>Editar Aporte de Evaluación</strong></h3>
                <div class="box-tools pull-right">
                    <a href="{{ $assetBase }}/tipos_aporte" class="btn btn-default btn-sm btn-volver">
                        <i class="fa fa-arrow-left"></i> Volver al Listado de Tipo de Aporte de Evaluación
                    </a>
                </div>
            </div>

            <form id="formulario" class="form-horizontal" action="" method="post">
                <input type="hidden" id="id_tipo_aporte" value="{{ $tipo_aporte['id_tipo_aporte'] }}">
                <div class="box-body">
                    <div class="form-group">
                        <label for="descripcion" class="col-sm-2 control-label">Descripcion:</label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="descripcion" id="descripcion" value="{{ $tipo_aporte['ta_descripcion'] }}"
                                placeholder="Descripción del Tipo de Aporte de Evaluación e.g. Supletorio" required autofocus>
                            <span id="error-descripcion" class="help-block text-danger" style="display:none;"></span>
                        </div>
                    </div>
                </div>

                <div class="box-footer">
                    <div class="row">
                        <div class="col-sm-offset-2 col-sm-10">
                            <button id="btn-submit" type="submit" class="btn btn-success">
                                <i class="fa fa-pencil"></i> Actualizar
                            </button>
                            <a href="{{ $assetBase }}/tipos_aporte" class="btn btn-default">
                                Cancelar
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <script src="{{ $assetBase }}/js/pages/admin/tiposaporte/crear.js"></script>
@endsection
