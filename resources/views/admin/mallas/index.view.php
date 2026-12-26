@extends('layout.app')

@section('title')
{{ $title ?? 'Malla Curricular' }}
@endsection

@section('content')
<section class="content-header">
    <h1>
        Malla Curricular
        <small>Administración de carga horaria por curso</small>
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ $assetBase ?? '/rubrica' }}/dashboard"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Malla Curricular</li>
    </ol>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="cboCursos">Seleccione un Curso / Especialidad:</label>
                        <select id="cboCursos" class="form-control">
                            <option value="">-- Seleccione un curso --</option>
                            @foreach($cursos as $curso)
                                <option value="{{ $curso['id_curso'] }}">
                                    [{{ $curso['es_figura'] }}] {{ $curso['cu_nombre'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-6 text-right" style="padding-top: 25px;">
                    <button type="button" id="btnNuevoItem" class="btn btn-primary" disabled data-toggle="modal" data-target="#nuevoItemMallaModal">
                        <i class="fa fa-plus"></i> Nuevo Ítem de Malla
                    </button>
                </div>
            </div>
        </div>

        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead>
                    <tr class="bg-primary">
                        <th style="width: 45px;">#</th>
                        <th style="width: 65px;">ID</th>
                        <th>Asignatura</th>
                        <th>Curso</th>
                        <th class="text-center">Horas Presenciales</th>
                        <th class="text-center">Horas Autónomas</th>
                        <th class="text-center">Horas Tutorías</th>
                        <th class="text-center" style="width: 110px;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tbody-malla">
                    <tr>
                        <td colspan="8" class="text-center text-muted">Seleccione un curso para visualizar su malla curricular...</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="active">
                        <th colspan="4" class="text-right">TOTAL HORAS (Presenciales + Tutorías):</th>
                        <th colspan="4" id="total-horas" class="text-left" style="font-size: 15px;">0</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>

<!-- MODAL: NUEVO ÍTEM DE MALLA -->
<div class="modal fade" id="nuevoItemMallaModal" tabindex="-1" role="dialog" aria-labelledby="nuevoItemLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formNuevoItem">
                <div class="modal-header bg-primary">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="nuevoItemLabel"><i class="fa fa-plus-circle"></i> Agregar Asignatura a la Malla</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_curso" id="new_id_curso">

                    <div class="form-group">
                        <label for="new_id_asignatura">Asignatura *</label>
                        <select name="id_asignatura" id="new_id_asignatura" class="form-control" required>
                            <option value="">-- Seleccione una asignatura --</option>
                        </select>
                        <span class="help-block text-danger error-text" id="err_new_id_asignatura"></span>
                    </div>

                    @if(!empty($insumosPorAsignatura))
                    <div class="form-group">
                        <label for="new_cantidad_insumos">Cantidad de Insumos a Generar (Parciales) *</label>
                        <select name="cantidad_insumos" id="new_cantidad_insumos" class="form-control">
                            <option value="2" selected>2 Insumos (TAR, LEC)</option>
                            <option value="3">3 Insumos (TAR, LEC, TRA)</option>
                            <option value="4">4 Insumos (TAR, LEC, TRA, EVA)</option>
                        </select>
                        <small class="text-muted">Si la asignatura ya tiene rúbricas creadas en este período, no se duplicarán.</small>
                    </div>
                    @endif

                    <div class="row">
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="new_ma_horas_presenciales">Horas Presenciales *</label>
                                <input type="number" name="ma_horas_presenciales" id="new_ma_horas_presenciales" class="form-control" min="0" value="0" required>
                                <span class="help-block text-danger error-text" id="err_new_ma_horas_presenciales"></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="new_ma_horas_autonomas">Horas Autónomas *</label>
                                <input type="number" name="ma_horas_autonomas" id="new_ma_horas_autonomas" class="form-control" min="0" value="0" required>
                                <span class="help-block text-danger error-text" id="err_new_ma_horas_autonomas"></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="new_ma_horas_tutorias">Horas Tutorías *</label>
                                <input type="number" name="ma_horas_tutorias" id="new_ma_horas_tutorias" class="form-control" min="0" value="0" required>
                                <span class="help-block text-danger error-text" id="err_new_ma_horas_tutorias"></span>
                            </div>
                        </div>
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

<!-- MODAL: EDITAR ÍTEM DE MALLA -->
<div class="modal fade" id="editarItemMallaModal" tabindex="-1" role="dialog" aria-labelledby="editarItemLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formEditarItem">
                <div class="modal-header bg-yellow">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="editarItemLabel"><i class="fa fa-pencil"></i> Editar Ítem de Malla</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="edit_id_malla">
                    <input type="hidden" name="id_curso" id="edit_id_curso">

                    <div class="form-group">
                        <label for="edit_id_asignatura">Asignatura *</label>
                        <select name="id_asignatura" id="edit_id_asignatura" class="form-control" required>
                            <option value="">-- Seleccione una asignatura --</option>
                        </select>
                        <span class="help-block text-danger error-text" id="err_edit_id_asignatura"></span>
                    </div>

                    <div class="row">
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="edit_ma_horas_presenciales">Horas Presenciales *</label>
                                <input type="number" name="ma_horas_presenciales" id="edit_ma_horas_presenciales" class="form-control" min="0" required>
                                <span class="help-block text-danger error-text" id="err_edit_ma_horas_presenciales"></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="edit_ma_horas_autonomas">Horas Autónomas *</label>
                                <input type="number" name="ma_horas_autonomas" id="edit_ma_horas_autonomas" class="form-control" min="0" required>
                                <span class="help-block text-danger error-text" id="err_edit_ma_horas_autonomas"></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="edit_ma_horas_tutorias">Horas Tutorías *</label>
                                <input type="number" name="ma_horas_tutorias" id="edit_ma_horas_tutorias" class="form-control" min="0" required>
                                <span class="help-block text-danger error-text" id="err_edit_ma_horas_tutorias"></span>
                            </div>
                        </div>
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
@php
    $basePath = rtrim(str_replace(['\\', '/public'], ['/', ''], dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
@endphp
<script>
document.addEventListener('DOMContentLoaded', () => {
    const baseUrl = "{{ $basePath }}";
    const cboCursos = document.getElementById('cboCursos');
    const btnNuevoItem = document.getElementById('btnNuevoItem');
    const tbodyMalla = document.getElementById('tbody-malla');
    const totalHorasEl = document.getElementById('total-horas');

    // 1. Al cambiar de curso: carga la tabla y rellena los combos de asignaturas de los modales
    cboCursos.addEventListener('change', () => {
        const idCurso = cboCursos.value;
        btnNuevoItem.disabled = !idCurso;

        if (!idCurso) {
            tbodyMalla.innerHTML = '<tr><td colspan="8" class="text-center text-muted">Seleccione un curso para visualizar su malla curricular...</td></tr>';
            totalHorasEl.textContent = '0';
            return;
        }

        document.getElementById('new_id_curso').value = idCurso;
        document.getElementById('edit_id_curso').value = idCurso;

        cargarMalla(idCurso);
        cargarAsignaturasDelCurso(idCurso);
    });

    // Función para listar la malla en la tabla
    window.cargarMalla = function(idCurso) {
        tbodyMalla.innerHTML = '<tr><td colspan="8" class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando malla curricular...</td></tr>';

        const formData = new URLSearchParams();
        formData.append('id_curso', idCurso);

        fetch(`${baseUrl}/gestion-mallas/listar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (!data.ok || data.items.length === 0) {
                tbodyMalla.innerHTML = '<tr><td colspan="8" class="text-center">No se han definido ítems asociados a este curso...</td></tr>';
                totalHorasEl.textContent = '0';
                return;
            }

            let html = '';
            data.items.forEach((item, index) => {
                const code = item.id_malla_curricular;
                html += `
                    <tr>
                        <td>${index + 1}</td>
                        <td>${code}</td>
                        <td>${item.as_nombre}</td>
                        <td>[${item.es_figura}] ${item.cu_nombre}</td>
                        <td class="text-center">${item.ma_horas_presenciales}</td>
                        <td class="text-center">${item.ma_horas_autonomas}</td>
                        <td class="text-center">${item.ma_horas_tutorias}</td>
                        <td class="text-center">
                            <div class="btn-group">
                                <button type="button" class="btn btn-warning btn-sm" onclick="obtenerDatos(${code})" title="Editar">
                                    <span class="fa fa-pencil"></span>
                                </button>
                                <button type="button" class="btn btn-danger btn-sm" onclick="eliminarItemMalla(${code})" title="Eliminar">
                                    <span class="fa fa-trash"></span>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });

            tbodyMalla.innerHTML = html;
            totalHorasEl.textContent = data.total_horas;
        })
        .catch(err => {
            console.error(err);
            tbodyMalla.innerHTML = '<tr><td colspan="8" class="text-center text-danger">Error al cargar los datos.</td></tr>';
        });
    };

    // Función para poblar los <select> de asignaturas de ambos modales
    function cargarAsignaturasDelCurso(idCurso) {
        const formData = new URLSearchParams();
        formData.append('id_curso', idCurso);

        fetch(`${baseUrl}/gestion-mallas/asignaturas`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                let options = '<option value="">-- Seleccione una asignatura --</option>';
                data.asignaturas.forEach(asig => {
                    options += `<option value="${asig.id_asignatura}">${asig.as_nombre}</option>`;
                });
                document.getElementById('new_id_asignatura').innerHTML = options;
                document.getElementById('edit_id_asignatura').innerHTML = options;
            }
        });
    }

    // Limpiar errores de validación
    function limpiarErrores() {
        document.querySelectorAll('.error-text').forEach(el => el.textContent = '');
    }

    function mostrarErrores(errors, prefijo) {
        for (const campo in errors) {
            const span = document.getElementById(`err_${prefijo}_${campo}`);
            if (span) span.textContent = errors[campo];
        }
    }

    // 2. Guardar nuevo ítem (STORE)
    document.getElementById('formNuevoItem').addEventListener('submit', function(e) {
        e.preventDefault();
        limpiarErrores();

        const formData = new FormData(this);

        fetch(`${baseUrl}/gestion-mallas`, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                $('#nuevoItemMallaModal').modal('hide');
                this.reset();
                document.getElementById('new_id_curso').value = cboCursos.value;
                cargarMalla(cboCursos.value);
                Swal.fire('¡Guardado!', data.mensaje, 'success');
            } else if (data.errors) {
                mostrarErrores(data.errors, 'new');
            } else {
                Swal.fire('Error', data.mensaje || 'No se pudo guardar.', 'error');
            }
        })
        .catch(() => Swal.fire('Error', 'Error de conexión con el servidor.', 'error'));
    });

    // 3. Cargar datos en modal de edición (SHOW)
    window.obtenerDatos = function(id) {
        limpiarErrores();
        fetch(`${baseUrl}/gestion-mallas/${id}/edit`)
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                const item = data.item;
                document.getElementById('edit_id_malla').value = item.id_malla_curricular;
                document.getElementById('edit_id_curso').value = item.id_curso;
                document.getElementById('edit_id_asignatura').value = item.id_asignatura;
                document.getElementById('edit_ma_horas_presenciales').value = item.ma_horas_presenciales;
                document.getElementById('edit_ma_horas_autonomas').value = item.ma_horas_autonomas;
                document.getElementById('edit_ma_horas_tutorias').value = item.ma_horas_tutorias;
                $('#editarItemMallaModal').modal('show');
            } else {
                Swal.fire('Atención', data.mensaje, 'warning');
            }
        });
    };

    // 4. Actualizar ítem (UPDATE)
    document.getElementById('formEditarItem').addEventListener('submit', function(e) {
        e.preventDefault();
        limpiarErrores();

        const id = document.getElementById('edit_id_malla').value;
        const formData = new FormData(this);

        fetch(`${baseUrl}/gestion-mallas/${id}/update`, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                $('#editarItemMallaModal').modal('hide');
                cargarMalla(cboCursos.value);
                Swal.fire('¡Actualizado!', data.mensaje, 'success');
            } else if (data.errors) {
                mostrarErrores(data.errors, 'edit');
            } else {
                Swal.fire('Error', data.mensaje || 'No se pudo actualizar.', 'error');
            }
        })
        .catch(() => Swal.fire('Error', 'Error de conexión con el servidor.', 'error'));
    });

    // 5. Eliminar ítem (DESTROY)
    window.eliminarItemMalla = function(id) {
        Swal.fire({
            title: '¿Estás seguro?',
            text: "Este ítem se eliminará de la malla curricular.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`${baseUrl}/gestion-mallas/${id}/delete`, {
                    method: 'POST'
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        cargarMalla(cboCursos.value);
                        Swal.fire(data.titulo, data.mensaje, data.estado);
                    } else {
                        Swal.fire(data.titulo || 'Error', data.mensaje, data.estado || 'error');
                    }
                })
                .catch(() => Swal.fire('Error', 'No se pudo procesar la eliminación.', 'error'));
            }
        });
    };
});
</script>
@endsection
