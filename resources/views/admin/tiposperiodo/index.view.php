@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            {{ $title }}
            <small>Panel de Administración</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-primary">
            <div class="box-header with-border">
                <div class="row">
                    <div class="col-sm-6">
                        <a href="{{ $assetBase }}/tipos_periodo/create" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Nuevo Tipo de Periodo
                        </a>
                        <a href="{{ $assetBase }}/tipos_periodo/wastebasket" class="btn btn-danger btn-sm">
                            <i class="fa fa-trash"></i> Papelera
                        </a>
                    </div>
                    <div class="col-sm-6">
                        <form action="{{ $assetBase }}/tipos_periodo" method="GET" role="search" class="pull-right"
                            style="margin: 0;">
                            <div class="input-group input-group-sm" style="width: 250px;">
                                <input type="text" name="search" class="form-control"
                                    value="{{ $_GET['search'] ?? '' }}" placeholder="Tipo de Periodo a buscar...">
                                <span class="input-group-btn">
                                    <button type="submit" class="btn btn-default"><i class="fa fa-search"></i></button>
                                </span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="box-body table-responsive">
                @if (!empty($tipos_periodo['data']) && count($tipos_periodo['data']) > 0)
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width: 50px; vertical-align: middle;">#</th>
                                <th style="vertical-align: middle;">Descripción</th>
                                <th style="vertical-align: middle;">Slug</th>
                                <th class="text-center" style="width: 110px; vertical-align: middle;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $contador = ($tipos_periodo['from'] ?? 1) - 1;
                            @endphp
                            @foreach ($tipos_periodo['data'] as $tipo_periodo)
                                @php
                                    $contador++;
                                @endphp
                                <tr>
                                    <td style="vertical-align: middle;">{{ $contador }}</td>
                                    <td style="vertical-align: middle;">{{ $tipo_periodo['tp_descripcion'] }}</td>
                                    <td style="vertical-align: middle;">{{ $tipo_periodo['tp_slug'] }}</td>
                                    <td class="text-center" style="vertical-align: middle;">
                                        <div class="btn-group">
                                            <a href="{{ $assetBase }}/tipos_periodo/{{ $tipo_periodo['id_tipo_periodo'] }}/edit"
                                                class="btn btn-warning btn-sm" title="Editar Tipo de Periodo">
                                                <i class="fa fa-pencil"></i>
                                            </a>
                                            <button type="button" class="btn btn-danger btn-sm"
                                                onclick="confirmarEliminacion({{ $tipo_periodo['id_tipo_periodo'] }})"
                                                title="Eliminar Tipo de Periodo de Evaluación">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @include('includes.pagination')
                @else
                    <div class="alert alert-info text-center" style="margin-bottom: 0;">
                        Aún no se han registrado Tipos de Periodo de Evaluación.
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script src="{{ $assetBase }}/js/pages/admin/tiposperiodo/index.js"></script>
@endsection