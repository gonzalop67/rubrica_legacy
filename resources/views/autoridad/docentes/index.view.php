@extends('layout.app')

@section('title')
    {{ $title ?? 'Lista de Docentes' }}
@endsection

@section('content')
<section class="content-header">
    <h1>
        Lista de Docentes
        <small>Distributivo de docentes por paralelo</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-users"></i> Seleccione el Paralelo</h3>
        </div>

        <div class="box-body">
            <div class="form-horizontal">
                <div class="form-group">
                    <label for="cboParalelos" class="col-sm-2 control-label">Paralelo <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <select class="form-control select2" id="cboParalelos" style="width: 100%;">
                            <option value="0">-- Seleccione un paralelo --</option>
                            @foreach($paralelos as $par)
                                <option value="{{ $par['id_paralelo'] }}">
                                    {{ $par['cu_nombre'] }} "{{ $par['pa_nombre'] }}" - {{ $par['es_figura'] }} ({{ $par['jo_nombre'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <hr>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr class="bg-primary">
                            <th style="width: 70px;" class="text-center">Nro.</th>
                            <th>Asignatura</th>
                            <th>Docente</th>
                        </tr>
                    </thead>
                    <tbody id="lista_docentes">
                        <tr>
                            <td colspan="3" class="text-center text-muted">Debe seleccionar un paralelo...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2();

    $(document).on('change select2:select', '#cboParalelos', function() {
        const idParalelo = $(this).val();
        const $tbody = $('#lista_docentes');

        if (!idParalelo || idParalelo === '0') {
            $tbody.html('<tr><td colspan="3" class="text-center text-muted">Debe seleccionar un paralelo...</td></tr>');
            return;
        }

        $tbody.html('<tr><td colspan="3" class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando docentes...</td></tr>');

        const params = new URLSearchParams();
        params.append('id_paralelo', idParalelo);

        fetch(`${base_url}/lista-docentes/listar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: params
        })
        .then(res => res.json())
        .then(data => {
            $tbody.empty();

            if (!data.ok || !data.items || data.items.length === 0) {
                $tbody.html('<tr><td colspan="3" class="text-center text-muted">No se han asociado docentes a este paralelo...</td></tr>');
                return;
            }

            data.items.forEach((item, index) => {
                $tbody.append(`
                    <tr>
                        <td class="text-center">${index + 1}</td>
                        <td><strong>${item.as_nombre}</strong></td>
                        <td>${item.docente}</td>
                    </tr>
                `);
            });
        })
        .catch(() => {
            $tbody.html('<tr><td colspan="3" class="text-center text-danger">Error al cargar la nómina de docentes.</td></tr>');
        });
    });
});
</script>
@endsection
