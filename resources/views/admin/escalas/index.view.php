@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header">
        <h1>
            {{ $title }}
            <small>Configuración del período lectivo</small>
        </h1>
    </section>

    <section class="content">
        <div class="row">
            {{-- COLUMNA IZQUIERDA: CABECERAS DE ESCALAS --}}
            <div class="col-md-5">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">
                            <i class="fa fa-list-alt"></i> Escalas del Período
                        </h3>
                        <div class="box-tools pull-right">
                            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal"
                                data-target="#modalNuevaEscala">
                                <i class="fa fa-plus"></i> Nueva Escala
                            </button>
                        </div>
                    </div>
                    <div class="box-body table-responsive no-padding">
                        <table class="table table-hover table-striped" id="tablaEscalas">
                            <thead>
                                <tr>
                                    <th style="vertical-align: middle;">Nombre</th>
                                    <th style="vertical-align: middle;">Subnivel</th>
                                    <th style="vertical-align: middle;">Tipo</th>
                                    <th class="text-right" width="90px" style="vertical-align: middle;">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if (!empty($escalas) && count($escalas) > 0)
                                    @foreach ($escalas as $esc)
                                        <tr class="fila-escala" data-id="{{ $esc['id_escala'] }}" style="cursor: pointer;">
                                            <td style="vertical-align: middle;"><strong>{{ $esc['es_nombre'] }}</strong>
                                            </td>
                                            <td style="vertical-align: middle;">
                                                <span class="label label-default">
                                                    {{ $esc['subnivel_nombre'] ?? 'General / Todos' }}
                                                </span>
                                            </td>
                                            <td style="vertical-align: middle;">
                                                <span
                                                    class="label {{ $esc['es_tipo'] === 'CUANTITATIVA' ? 'label-info' : 'label-warning' }}">
                                                    {{ $esc['es_tipo'] }}
                                                </span>
                                            </td>
                                            <td class="text-right" style="vertical-align: middle; white-space: nowrap;">
                                                <div class="btn-group">
                                                    <button type="button" class="btn btn-default btn-xs btn-ver-detalles"
                                                        data-id="{{ $esc['id_escala'] }}"
                                                        data-nombre="{{ $esc['es_nombre'] }}" title="Ver Rangos">
                                                        <i class="fa fa-list-ol"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-warning btn-xs btn-editar-escala"
                                                        data-id="{{ $esc['id_escala'] }}"
                                                        data-nombre="{{ $esc['es_nombre'] }}"
                                                        data-subnivel="{{ $esc['subnivel_id'] ?? '' }}"
                                                        data-tipo="{{ $esc['es_tipo'] }}" title="Editar Escala">
                                                        <i class="fa fa-pencil"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-danger btn-xs btn-eliminar-escala"
                                                        data-id="{{ $esc['id_escala'] }}"
                                                        data-nombre="{{ $esc['es_nombre'] }}" title="Eliminar Escala">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="4" class="text-center text-muted" style="padding: 20px;">
                                            No hay escalas registradas en este período lectivo.
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- COLUMNA DERECHA: DETALLES / RANGOS DE LA ESCALA SELECCIONADA --}}
            <div class="col-md-7">
                <div class="box box-info">
                    <div class="box-header with-border">
                        <h3 class="box-title" id="tituloDetalleEscala">
                            <i class="fa fa-sliders"></i> Rangos de Calificación
                        </h3>
                        <div class="box-tools pull-right">
                            <button type="button" class="btn btn-success btn-sm hide" id="btnAbrirModalDetalle"
                                data-toggle="modal" data-target="#modalNuevoDetalle">
                                <i class="fa fa-plus"></i> Agregar Rango
                            </button>
                        </div>
                    </div>
                    <div class="box-body">
                        <div id="mensajeSeleccioneEscala" class="text-center text-muted" style="padding: 40px 10px;">
                            <i class="fa fa-arrow-left fa-2x" style="display: block; margin-bottom: 10px;"></i>
                            Selecciona una escala de la izquierda para ver o configurar sus rangos.
                        </div>

                        <div id="contenedorTablaDetalles" class="table-responsive hide">
                            <table class="table table-bordered table-condensed table-hover">
                                <thead>
                                    <tr class="active">
                                        <th class="text-center" style="width: 55px; vertical-align: middle;">Orden</th>
                                        <th class="text-center" style="width: 80px; vertical-align: middle;">Equiv.</th>
                                        <th style="vertical-align: middle;">Descripción Cualitativa</th>
                                        <th class="text-center" style="vertical-align: middle;">Rango Cuantitativo</th>
                                        <th class="text-center" style="width: 75px; vertical-align: middle;">Color</th>
                                        <th class="text-center" style="width: 70px; vertical-align: middle;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyDetalles"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('admin.escalas.modals')
@endsection

@section('scripts')
    <script src="{{ $assetBase }}/assets/js/admin/escalas.js"></script>
@endsection
