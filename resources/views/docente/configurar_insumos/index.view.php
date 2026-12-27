@extends('layout.app')

@section('title')
{{ $title ?? 'Configurar Mis Insumos' }}
@endsection

@section('content')
<section class="content-header">
    <h1>
        Configurar Mis Insumos de Evaluación
        <small>Administración de insumos por curso, paralelo y asignatura</small>
    </h1>
</section>

<section class="content">
    @if(!$habilitado)
        <div class="callout callout-warning">
            <h4><i class="fa fa-info-circle"></i> Configuración institucional estándar</h4>
            <p>El período lectivo actual utiliza insumos globales definidos por la institución. La configuración personalizada por docente estará disponible en los períodos lectivos habilitados bajo modalidad por asignatura.</p>
        </div>
    @else
        <div class="box box-primary">
            <div class="box-header with-border">
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="cboDistributivo">Curso / Paralelo — Asignatura:</label>
                            <select id="cboDistributivo" class="form-control">
                                <option value="">-- Seleccione una Asignatura Asignada --</option>
                                @foreach($distributivo as $item)
                                    <option value="{{ $item['id_paralelo'] }}|{{ $item['id_asignatura'] }}">
                                        {{ $item['cu_shortname'] }} "{{ $item['pa_nombre'] }}" — {{ $item['as_nombre'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-md-4">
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

                    <div class="col-md-3 text-right" style="padding-top: 25px;">
                        <div class="btn-group">
                            <button type="button" id="btnClonarInsumos" class="btn btn-default" disabled data-toggle="modal" data-target="#clonarInsumosModal" title="Copiar estructura a otro parcial">
                                <i class="fa fa-copy"></i> Copiar a...
                            </button>
                            <button type="button" id="btnNuevoInsumo" class="btn btn-primary" disabled data-toggle="modal" data-target="#nuevoInsumoModal">
                                <i class="fa fa-plus"></i> Agregar Insumo
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="box-body table-responsive">
                <div id="bannerReglaMinimo" class="alert alert-info" style="padding: 8px 15px; margin-bottom: 15px;">
                    <i class="fa fa-info-circle"></i>
                    Seleccione una asignatura y un aporte parcial para visualizar o personalizar sus insumos (1–3h: mín. 3 | 4–5h: mín. 5 | 6h+: mín. 9).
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
                            <td colspan="6" class="text-center text-muted">Seleccione su asignatura y aporte parcial en los filtros superiores...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</section>

@if($habilitado)
<!-- MODAL: NUEVO INSUMO -->
<div class="modal fade" id="nuevoInsumoModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formNuevoInsumo">
                <div class="modal-header bg-primary">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title"><i class="fa fa-plus-circle"></i> Agregar Nuevo Insumo</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_aporte_evaluacion" id="new_id_aporte">
                    <input type="hidden" name="id_paralelo" id="new_id_paralelo">
                    <input type="hidden" name="id_asignatura" id="new_id_asignatura">

                    <div class="row">
                        <div class="col-sm-8">
                            <div class="form-group">
                                <label>Nombre del Insumo *</label>
                                <input type="text" name="ru_nombre" class="form-control text-uppercase" maxlength="48" placeholder="Ej. PRÁCTICA DE LABORATORIO" required>
                                <span class="help-block text-danger error-text" id="err_new_ru_nombre"></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Abreviatura *</label>
                                <input type="text" name="ru_abreviatura" class="form-control text-uppercase" maxlength="6" placeholder="Ej. LAB" required>
                                <span class="help-block text-danger error-text" id="err_new_ru_abreviatura"></span>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Descripción *</label>
                        <textarea name="ru_descripcion" class="form-control" rows="2" maxlength="256" placeholder="Descripción breve de la actividad evaluativa..." required></textarea>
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
                    <h4 class="modal-title"><i class="fa fa-pencil"></i> Editar Insumo</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="edit_id_rubrica">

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

<!-- MODAL: CLONAR A OTRO APORTE -->
<div class="modal fade" id="clonarInsumosModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <form id="formClonarInsumos">
                <div class="modal-header bg-primary">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title"><i class="fa fa-copy"></i> Copiar Insumos</h4>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">Copia los insumos actuales hacia otro parcial abierto de esta misma asignatura y paralelo:</p>
                    <div class="form-group">
                        <label>Parcial Destino *</label>
                        <select name="id_aporte_destino" id="cboAporteDestino" class="form-control" required>
                            <option value="">-- Seleccione --</option>
                            @foreach($aportes as $aporte)
                                <option value="{{ $aporte['id_aporte_evaluacion'] }}">
                                    [{{ $aporte['pe_nombre'] }}] {{ $aporte['ap_nombre'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">Copiar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@if($habilitado)
@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const cboDist = document.getElementById('cboDistributivo');
    const cboAporte = document.getElementById('cboAporte');
    const btnNuevo = document.getElementById('btnNuevoInsumo');
    const btnClonar = document.getElementById('btnClonarInsumos');
    const tbody = document.getElementById('tbody-insumos');
    const banner = document.getElementById('bannerReglaMinimo');

    function getSeleccion() {
        const distVal = cboDist.value;
        const idAporte = cboAporte.value;
        if (!distVal || !idAporte) return null;
        const [idParalelo, idAsignatura] = distVal.split('|');
        return { idParalelo, idAsignatura, idAporte };
    }

    function verificarFiltros() {
        const sel = getSeleccion();
        if (!sel) {
            btnNuevo.disabled = true;
            btnClonar.disabled = true;
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Seleccione su asignatura y aporte parcial en los filtros superiores...</td></tr>';
            return;
        }

        document.getElementById('new_id_aporte').value = sel.idAporte;
        document.getElementById('new_id_paralelo').value = sel.idParalelo;
        document.getElementById('new_id_asignatura').value = sel.idAsignatura;

        cargarInsumos(sel);
    }

    cboDist.addEventListener('change', verificarFiltros);
    cboAporte.addEventListener('change', verificarFiltros);

    window.cargarInsumos = function(sel) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando insumos...</td></tr>';

        const params = new URLSearchParams();
        params.append('id_aporte_evaluacion', sel.idAporte);
        params.append('id_paralelo', sel.idParalelo);
        params.append('id_asignatura', sel.idAsignatura);

        fetch(`${base_url}/mis-insumos/listar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: params
        })
        .then(res => res.json())
        .then(data => {
            if (!data.ok) {
                btnNuevo.disabled = true;
                btnClonar.disabled = true;
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">${data.mensaje}</td></tr>`;
                return;
            }

            btnNuevo.disabled = data.cerrado;
            btnClonar.disabled = data.items.length === 0;

            const estadoTexto = data.cerrado
                ? '<span class="label label-danger">PARCIAL CERRADO (Solo lectura)</span>'
                : '<span class="label label-success">PARCIAL ABIERTO</span>';

            banner.innerHTML = `<i class="fa fa-info-circle"></i> Carga horaria: <strong>${data.horas_semanales}h semanales</strong> &rarr; Mínimo normativo: <strong>${data.minimo_insumos} insumos</strong> | Configurados: <strong>${data.total_insumos}</strong> &nbsp; ${estadoTexto}`;

            if (data.items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center">No hay insumos registrados para este parcial.</td></tr>';
                return;
            }

            const puedeEliminar = !data.cerrado && (data.total_insumos > data.minimo_insumos);
            let html = '';

            data.items.forEach((item, index) => {
                const id = item.id_rubrica_evaluacion;
                const btnEditar = data.cerrado
                    ? `<button type="button" class="btn btn-default btn-sm" disabled title="Parcial cerrado"><span class="fa fa-lock text-muted"></span></button>`
                    : `<button type="button" class="btn btn-warning btn-sm" onclick="editarInsumo(${id})" title="Editar"><span class="fa fa-pencil"></span></button>`;

                const btnEliminar = puedeEliminar
                    ? `<button type="button" class="btn btn-danger btn-sm" onclick="eliminarInsumo(${id})" title="Eliminar"><span class="fa fa-trash"></span></button>`
                    : `<button type="button" class="btn btn-default btn-sm" disabled title="Mínimo normativo (${data.minimo_insumos}) o parcial cerrado"><span class="fa fa-lock text-muted"></span></button>`;

                html += `
                    <tr>
                        <td>${index + 1}</td>
                        <td><strong>${item.ru_nombre}</strong></td>
                        <td class="text-center"><span class="label label-info">${item.ru_abreviatura}</span></td>
                        <td class="text-center">${(parseFloat(item.ru_ponderacion) * 100).toFixed(2)}%</td>
                        <td>${item.ru_descripcion}</td>
                        <td class="text-center">
                            <div class="btn-group">${btnEditar}${btnEliminar}</div>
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

        fetch(`${base_url}/mis-insumos`, {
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
                Swal.fire('Atención', data.mensaje, 'warning');
            }
        });
    });

    window.editarInsumo = function(id) {
        document.querySelectorAll('.error-text').forEach(el => el.textContent = '');
        fetch(`${base_url}/mis-insumos/${id}/edit`)
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                document.getElementById('edit_id_rubrica').value = data.item.id_rubrica_evaluacion;
                document.getElementById('edit_ru_nombre').value = data.item.ru_nombre;
                document.getElementById('edit_ru_abreviatura').value = data.item.ru_abreviatura;
                document.getElementById('edit_ru_descripcion').value = data.item.ru_descripcion;
                $('#editarInsumoModal').modal('show');
            } else {
                Swal.fire('Atención', data.mensaje, 'warning');
            }
        });
    };

    document.getElementById('formEditarInsumo').addEventListener('submit', function(e) {
        e.preventDefault();
        document.querySelectorAll('.error-text').forEach(el => el.textContent = '');
        const id = document.getElementById('edit_id_rubrica').value;

        fetch(`${base_url}/mis-insumos/${id}/update`, {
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
                Swal.fire('Atención', data.mensaje, 'warning');
            }
        });
    });

    window.eliminarInsumo = function(id) {
        Swal.fire({
            title: '¿Eliminar insumo?',
            text: 'Las ponderaciones restantes se recalcularán equitativamente.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`${base_url}/mis-insumos/${id}/delete`, { method: 'POST' })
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

    document.getElementById('formClonarInsumos').addEventListener('submit', function(e) {
        e.preventDefault();
        const sel = getSeleccion();
        if (!sel) return;

        const formData = new FormData(this);
        formData.append('id_aporte_origen', sel.idAporte);
        formData.append('id_paralelo', sel.idParalelo);
        formData.append('id_asignatura', sel.idAsignatura);

        fetch(`${base_url}/mis-insumos/clonar`, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                $('#clonarInsumosModal').modal('hide');
                Swal.fire('¡Copiado!', data.mensaje, 'success');
            } else {
                Swal.fire('Atención', data.mensaje, 'warning');
            }
        });
    });
});
</script>
@endsection
@endif
