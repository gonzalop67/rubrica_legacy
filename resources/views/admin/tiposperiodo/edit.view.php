@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            Tipos de Periodo de Evaluación
            <small>Editar</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><strong>Editar Periodo de Evaluación</strong></h3>
                <div class="box-tools pull-right">
                    <a href="{{ $assetBase }}/tipos_periodo" class="btn btn-default btn-sm btn-volver">
                        <i class="fa fa-arrow-left"></i> Volver al Listado de Tipo de Periodo de Evaluación
                    </a>
                </div>
            </div>

            <form id="formulario" class="form-horizontal" action="" method="post">
                <input type="hidden" id="id_tipo_periodo" value="{{ $tipo_periodo['id_tipo_periodo'] }}">
                <div class="box-body">
                    <div class="form-group">
                        <label for="descripcion" class="col-sm-2 control-label">Descripcion:</label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="descripcion" id="descripcion" value="{{ $tipo_periodo['tp_descripcion'] }}"
                                placeholder="Descripción del Tipo de Periodo de Evaluación e.g. Supletorio" required autofocus>
                            <span id="error-descripcion" class="help-block text-danger" style="display:none;"></span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="slug" class="col-sm-2 control-label">Slug:</label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="slug" id="slug" value="{{ $tipo_periodo['tp_slug'] }}"
                                placeholder="Slug del Tipo de Periodo de Evaluación e.g. supletorio" required>
                            <span id="error-slug" class="help-block text-danger" style="display:none;"></span>
                        </div>
                    </div>
                </div>

                <div class="box-footer">
                    <div class="row">
                        <div class="col-sm-offset-2 col-sm-10">
                            <button id="btn-submit" type="submit" class="btn btn-success">
                                <i class="fa fa-pencil"></i> Actualizar
                            </button>
                            <a href="{{ $assetBase }}/tipos_periodo" class="btn btn-default">
                                Cancelar
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <script src="{{ $assetBase }}/js/pages/admin/tiposperiodo/crear.js"></script>
@endsection
