@extends('layout.app')

@section('title')
{{ $title ?? 'Configurar Insumos' }}
@endsection

@section('content')
<section class="content-header">
    <h1>
        Configurar Insumos de Evaluación
        <small>Gestión de insumos por aporte según carga horaria semanal</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <div class="row">
                <div class="{{ $porAsignatura ? 'col-md-5' : 'col-md-8' }}">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="cboAporte">Aporte Parcial:</label>
                        <select id="cboAporte" class="form-control">
                            <option value="">-- Seleccione un Aporte Parcial --</option>
                            @foreach($aportes as $aporte)
                                <option value="{{ $aporte['id_aporte_evaluacion'] }}">
                                    [{{ $aporte['pe_nombre'] }}] {{ $aporte['ap_nombre'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if($porAsignatura)
                <div class="col-md-4">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="cboAsignatura">Asignatura:</label>
                        <select id="cboAsignatura" class="form-control">
                            <option value="">-- Seleccione una Asignatura --</option>
                            @foreach($asignaturas as $asig)
                                <option value="{{ $asig['id_asignatura'] }}">{{ $asig['as_nombre'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @endif

                <div class="{{ $porAsignatura ? 'col-md-3' : 'col-md-4' }} text-right" style="padding-top: 25px;">
                    <button type="button" id="btnNuevoInsumo" class="btn btn-primary" disabled data-toggle="modal" data-target="#nuevoInsumoModal">
                        <i class="fa fa-plus"></i> Agregar Insumo
                    </button>
                </div>
            </div>
        </div>

        <div class="box-body table-responsive">
            <div id="bannerReglaMinimo" class="alert alert-info" style="padding: 8px 15px; margin-bottom: 15px;">
                <i class="fa fa-info-circle"></i>
                Modalidad actual: <strong>{{ $porAsignatura ? 'Insumos independientes por asignatura (Instructivo: 1-3h = 3 insumos, 4-5h = 5 insumos, 6h+ = 9 insumos)' : 'Insumos globales por tipo de asignatura (Mínimo base: 2 insumos)' }}</strong>.
            </div>

            <table class="table table-bordered table-striped table-hover">
                <thead>
                    <tr class="bg-primary">
                        <th style="width: 50px;">#</th>
                        <th>Nombre del Insumo</th>
                        <th class="text-center" style="width: 120px;">Abreviatura</th>
                        <th class="text-center" style="width: 120px;">Ponderación</th>
                        <th>Descripción</th>
                        <th class="text-center" style="width: 110px;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tbody-insumos">
                    <tr>
                        <td colspan="6" class="text-center text-muted">Seleccione los filtros superiores para visualizar los insumos configurados...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- MODAL: NUEVO INSUMO -->
<div class="modal fade" id="nuevoInsumoModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formNuevoInsumo">
                <div class="modal-header bg-primary">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title"><i class="fa fa-plus-circle"></i> Nuevo Insumo de Evaluación</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_aporte_evaluacion" id="new_id_aporte">
                    <input type="hidden" name="id_asignatura" id="new_id_asignatura">

                    <div class="row">
                        <div class="col-sm-8">
                            <div class="form-group">
                                <label>Nombre del Insumo *</label>
                                <input type="text" name="ru_nombre" class="form-control text-uppercase" maxlength="48" placeholder="Ej. TRABAJOS GRUPALES" required>
                                <span class="help-block text-danger error-text" id="err_new_ru_nombre"></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Abreviatura *</label>
                                <input type="text" name="ru_abreviatura" class="form-control text-uppercase" maxlength="6" placeholder="Ej. TRA" required>
                                <span class="help-block text-danger error-text" id="err_new_ru_abreviatura"></span>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Descripción *</label>
                        <textarea name="ru_descripcion" class="form-control" rows="2" maxlength="256" placeholder="Descripción del insumo..." required></textarea>
                        <span class="help-block text-danger error-text" id="err_new_ru_descripcion"></span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: EDITAR INSUMO -->
<div class="modal fade" id="editarInsumoModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formEditarInsumo">
                <div class="modal-header bg-yellow">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title"><i class="fa fa-pencil"></i> Editar Insumo de Evaluación</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="edit_id_rubrica">
                    <input type="hidden" name="id_aporte_evaluacion" id="edit_id_aporte">
                    <input type="hidden" name="id_asignatura" id="edit_id_asignatura">

                    <div class="row">
                        <div class="col-sm-8">
                            <div class="form-group">
                                <label>Nombre del Insumo *</label>
                                <input type="text" name="ru_nombre" id="edit_ru_nombre" class="form-control text-uppercase" maxlength="48" required>
                                <span class="help-block text-danger error-text" id="err_edit_ru_nombre"></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Abreviatura *</label>
                                <input type="text" name="ru_abreviatura" id="edit_ru_abreviatura" class="form-control text-uppercase" maxlength="6" required>
                                <span class="help-block text-danger error-text" id="err_edit_ru_abreviatura"></span>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Descripción *</label>
                        <textarea name="ru_descripcion" id="edit_ru_descripcion" class="form-control" rows="2" maxlength="256" required></textarea>
                        <span class="help-block text-danger error-text" id="err_edit_ru_descripcion"></span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning"><i class="fa fa-refresh"></i> Actualizar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const porAsignatura = {{ $porAsignatura ? 'true' : 'false' }};
    const cboAporte = document.getElementById('cboAporte');
    const cboAsignatura = document.getElementById('cboAsignatura');
    const btnNuevoInsumo = document.getElementById('btnNuevoInsumo');
    const tbody = document.getElementById('tbody-insumos');
    const bannerRegla = document.getElementById('bannerReglaMinimo');

    function verificarFiltros() {
        const idAporte = cboAporte.value;
        const idAsig = porAsignatura && cboAsignatura ? cboAsignatura.value : '0';
        const listo = idAporte !== '' && (!porAsignatura || idAsig !== '');

        btnNuevoInsumo.disabled = !listo;

        if (!listo) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Seleccione los filtros superiores para visualizar los insumos configurados...</td></tr>';
            return;
        }

        document.getElementById('new_id_aporte').value = idAporte;
        document.getElementById('new_id_asignatura').value = idAsig;
        document.getElementById('edit_id_aporte').value = idAporte;
        document.getElementById('edit_id_asignatura').value = idAsig;

        cargarInsumos(idAporte, idAsig);
    }

    cboAporte.addEventListener('change', verificarFiltros);
    if (cboAsignatura) cboAsignatura.addEventListener('change', verificarFiltros);

    window.cargarInsumos = function(idAporte, idAsig) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando insumos...</td></tr>';

        const params = new URLSearchParams();
        params.append('id_aporte_evaluacion', idAporte);
        params.append('id_asignatura', idAsig);

        fetch(`${base_url}/configurar-insumos/listar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: params
        })
        .then(res => res.json())
        .then(data => {
            if (!data.ok) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger">Error al cargar los insumos.</td></tr>';
                return;
            }

            if (porAsignatura) {
                bannerRegla.innerHTML = `<i class="fa fa-info-circle"></i> Carga horaria semanal en malla: <strong>${data.horas_semanales} horas</strong> &rarr; Mínimo normativo exigido: <strong>${data.minimo_insumos} insumos</strong> (Configurados actualmente: <strong>${data.total_insumos}</strong>).`;
            } else {
                bannerRegla.innerHTML = `<i class="fa fa-info-circle"></i> Modalidad global &rarr; Mínimo exigido: <strong>${data.minimo_insumos} insumos</strong> (Configurados actualmente: <strong>${data.total_insumos}</strong>).`;
            }

            if (data.items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center">No hay insumos registrados para este filtro.</td></tr>';
                return;
            }

            const puedeEliminar = data.total_insumos > data.minimo_insumos;
            let html = '';

            data.items.forEach((item, index) => {
                const id = item.id_rubrica_evaluacion;
                const btnEliminar = puedeEliminar
                    ? `<button type="button" class="btn btn-danger btn-sm" onclick="eliminarInsumo(${id})" title="Eliminar"><span class="fa fa-trash"></span></button>`
                    : `<button type="button" class="btn btn-default btn-sm" disabled title="Mínimo normativo de ${data.minimo_insumos} insumos alcanzado"><span class="fa fa-lock text-muted"></span></button>`;

                html += `
                    <tr>
                        <td>${index + 1}</td>
                        <td><strong>${item.ru_nombre}</strong></td>
                        <td class="text-center"><span class="label label-info">${item.ru_abreviatura}</span></td>
                        <td class="text-center">${(parseFloat(item.ru_ponderacion) * 100).toFixed(2)}%</td>
                        <td>${item.ru_descripcion}</td>
                        <td class="text-center">
                            <div class="btn-group">
                                <button type="button" class="btn btn-warning btn-sm" onclick="editarInsumo(${id})" title="Editar">
                                    <span class="fa fa-pencil"></span>
                                </button>
                                ${btnEliminar}
                            </div>
                        </td>
                    </tr>
                `;
            });

            tbody.innerHTML = html;
        });
    };

    document.getElementById('formNuevoInsumo').addEventListener('submit', function(e) {
        e.preventDefault();
        document.querySelectorAll('.error-text').forEach(el => el.textContent = '');

        fetch(`${base_url}/configurar-insumos`, {
            method: 'POST',
            body: new FormData(this)
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                $('#nuevoInsumoModal').modal('hide');
                this.reset();
                verificarFiltros();
                Swal.fire('¡Guardado!', data.mensaje, 'success');
            } else if (data.errors) {
                for (const campo in data.errors) {
                    const el = document.getElementById(`err_new_${campo}`);
                    if (el) el.textContent = data.errors[campo];
                }
            } else {
                Swal.fire('Error', data.mensaje, 'error');
            }
        });
    });

    window.editarInsumo = function(id) {
        document.querySelectorAll('.error-text').forEach(el => el.textContent = '');
        fetch(`${base_url}/configurar-insumos/${id}/edit`)
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                document.getElementById('edit_id_rubrica').value = data.item.id_rubrica_evaluacion;
                document.getElementById('edit_ru_nombre').value = data.item.ru_nombre;
                document.getElementById('edit_ru_abreviatura').value = data.item.ru_abreviatura;
                document.getElementById('edit_ru_descripcion').value = data.item.ru_descripcion;
                $('#editarInsumoModal').modal('show');
            }
        });
    };

    document.getElementById('formEditarInsumo').addEventListener('submit', function(e) {
        e.preventDefault();
        document.querySelectorAll('.error-text').forEach(el => el.textContent = '');
        const id = document.getElementById('edit_id_rubrica').value;

        fetch(`${base_url}/configurar-insumos/${id}/update`, {
            method: 'POST',
            body: new FormData(this)
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                $('#editarInsumoModal').modal('hide');
                verificarFiltros();
                Swal.fire('¡Actualizado!', data.mensaje, 'success');
            } else if (data.errors) {
                for (const campo in data.errors) {
                    const el = document.getElementById(`err_edit_${campo}`);
                    if (el) el.textContent = data.errors[campo];
                }
            } else {
                Swal.fire('Error', data.mensaje, 'error');
            }
        });
    });

    window.eliminarInsumo = function(id) {
        Swal.fire({
            title: '¿Eliminar insumo?',
            text: 'Las ponderaciones de los insumos restantes se recalcularán equitativamente.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`${base_url}/configurar-insumos/${id}/delete`, { method: 'POST' })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        verificarFiltros();
                        Swal.fire(data.titulo, data.mensaje, data.estado);
                    } else {
                        Swal.fire(data.titulo, data.mensaje, data.estado);
                    }
                });
            }
        });
    };
});
</script>
@endsection
