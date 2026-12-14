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
                <h3 class="box-title"><i class="fa fa-level-up"></i> {{ $title }}</h3>
                <div class="box-tools pull-right">
                    <button type="button" id="btnAbrirClonar" class="btn btn-info btn-sm">
                        <i class="fa fa-copy"></i> Clonar desde Período Anterior
                    </button>
                </div>
            </div>

            <div class="box-body">
                <form id="formAsociar" class="form-horizontal">
                    <div class="form-group">
                        <label for="cboCursos" class="col-sm-2 control-label">Curso Inferior <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-control select2" id="cboCursos" name="id_curso_inferior" style="width: 100%;" required>
                                <option value="">-- Seleccione un Curso Inferior --</option>
                                @foreach ($cursos as $curso)
                                    <option value="{{ $curso['id_curso'] }}">{{ $curso['nombre_completo'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="cboCursoSuperior" class="col-sm-2 control-label">Curso Superior <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-control select2" id="cboCursoSuperior" name="id_curso_superior" style="width: 100%;" required>
                                <option value="">-- Seleccione un Curso Superior --</option>
                                @foreach ($cursosSuperiores as $cs)
                                    <option value="{{ $cs['id_curso_superior'] }}">{{ $cs['cs_nombre'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <div class="col-sm-offset-2 col-sm-10">
                            <button type="submit" id="btnAsociar" class="btn btn-primary btn-block">
                                <i class="fa fa-plus-circle"></i> Asociar Curso Superior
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
                                <th>Curso Inferior</th>
                                <th>Curso Superior</th>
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

    {{-- MODAL: CLONAR DESDE PERÍODO ANTERIOR --}}
    <div class="modal fade" id="modalClonar" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form id="formClonar" class="modal-content">
                <div class="modal-header bg-info">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title"><i class="fa fa-copy"></i> Clonar Asociaciones de Cursos Superiores</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="id_periodo_origen">Seleccione el Período Lectivo de Origen <span class="text-danger">*</span></label>
                        <select class="form-control" id="id_periodo_origen" name="id_periodo_origen" required>
                            <option value="">-- Seleccione un Período Lectivo --</option>
                            @foreach ($periodosAnteriores as $per)
                                <option value="{{ $per['id_periodo_lectivo'] }}">{{ $per['pe_nombre'] }}</option>
                            @endforeach
                        </select>
                        <span class="help-block">
                            Se copiarán las asociaciones de cursos superiores al período actual omitiendo duplicados.
                        </span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnConfirmarClonar" class="btn btn-info">
                        <i class="fa fa-clone"></i> Clonar
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ $assetBase }}/assets/js/admin/asociar_curso_superior.js"></script>
@endsection
