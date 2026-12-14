document.addEventListener('DOMContentLoaded', () => {
    const URL_BASE = `${base_url}/asociar-curso-superior`;
    const cboCursos = $('#cboCursos');
    const cboCursoSuperior = $('#cboCursoSuperior');
    const tbody = document.getElementById('lista_items');

    const ajaxHeaders = {
        'X-Requested-With': 'XMLHttpRequest'
    };

    if ($.fn.select2) {
        cboCursos.select2({ placeholder: '-- Seleccione un Curso Inferior --', width: '100%' });
        cboCursoSuperior.select2({ placeholder: '-- Seleccione un Curso Superior --', width: '100%' });
    }

    cargarAsociaciones();

    async function cargarAsociaciones() {
        try {
            const res = await fetch(`${URL_BASE}/listar`, { headers: ajaxHeaders });
            const data = await res.json();

            if (!data.items || data.items.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="4" class="text-center text-muted" style="padding: 20px;">
                            No existen asociaciones registradas en el período lectivo actual.
                        </td>
                    </tr>`;
                return;
            }

            let html = '';
            data.items.forEach((item) => {
                html += `
                    <tr>
                        <td class="text-center" style="vertical-align: middle;">${item.id_asociar_curso_superior}</td>
                        <td style="vertical-align: middle;">${item.curso_inferior}</td>
                        <td style="vertical-align: middle;"><strong>${item.curso_superior}</strong></td>
                        <td class="text-center" style="vertical-align: middle;">
                            <button type="button" class="btn btn-danger btn-xs btn-eliminar"
                                data-id="${item.id_asociar_curso_superior}" title="Eliminar asociación">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>`;
            });

            tbody.innerHTML = html;

            document.querySelectorAll('.btn-eliminar').forEach((btn) => {
                btn.addEventListener('click', () => eliminarAsociacion(btn.dataset.id));
            });
        } catch (error) {
            console.error('Error al cargar:', error);
            Swal.fire('Error', 'No se pudieron cargar las asociaciones.', 'error');
        }
    }

    document.getElementById('formAsociar').addEventListener('submit', async (e) => {
        e.preventDefault();
        const idCursoInferior = cboCursos.val();
        const idCursoSuperior = cboCursoSuperior.val();

        if (!idCursoInferior || !idCursoSuperior) {
            Swal.fire('Atención', 'Debe seleccionar el curso inferior y el curso superior.', 'warning');
            return;
        }

        const btnSubmit = document.getElementById('btnAsociar');
        btnSubmit.disabled = true;

        try {
            const formData = new FormData();
            formData.append('id_curso_inferior', idCursoInferior);
            formData.append('id_curso_superior', idCursoSuperior);

            const res = await fetch(`${URL_BASE}/store`, {
                method: 'POST',
                headers: ajaxHeaders,
                body: formData
            });
            const data = await res.json();

            if (data.ok) {
                Swal.fire({
                    icon: 'success',
                    title: '¡Asociado!',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                });
                cboCursos.val('').trigger('change');
                cboCursoSuperior.val('').trigger('change');
                await cargarAsociaciones();
            } else {
                Swal.fire('Atención', data.message || 'No se pudo realizar la asociación.', 'warning');
            }
        } catch (error) {
            console.error('Error al guardar:', error);
            Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
        } finally {
            btnSubmit.disabled = false;
        }
    });

    document.getElementById('btnAbrirClonar')?.addEventListener('click', () => {
        document.getElementById('formClonar').reset();
        $('#modalClonar').modal('show');
    });

    document.getElementById('formClonar')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btnSubmit = document.getElementById('btnConfirmarClonar');
        btnSubmit.disabled = true;

        try {
            const res = await fetch(`${URL_BASE}/clonar`, {
                method: 'POST',
                headers: ajaxHeaders,
                body: new FormData(e.target)
            });
            const data = await res.json();

            if (data.ok) {
                $('#modalClonar').modal('hide');
                Swal.fire('¡Clonado!', data.message, 'success');
                await cargarAsociaciones();
            } else {
                Swal.fire('Atención', data.message || 'No se pudo clonar.', 'warning');
            }
        } catch (error) {
            console.error('Error al clonar:', error);
            Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
        } finally {
            btnSubmit.disabled = false;
        }
    });

    async function eliminarAsociacion(id) {
        const result = await Swal.fire({
            title: '¿Eliminar asociación?',
            text: 'Se quitará la vinculación entre el curso inferior y el curso superior.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        });

        if (!result.isConfirmed) return;

        try {
            const res = await fetch(`${URL_BASE}/${id}/delete`, {
                method: 'POST',
                headers: ajaxHeaders
            });
            const data = await res.json();

            if (data.ok) {
                Swal.fire({
                    icon: 'success',
                    title: '¡Eliminado!',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                });
                await cargarAsociaciones();
            } else {
                Swal.fire('Error', data.message || 'No se pudo eliminar.', 'error');
            }
        } catch (error) {
            console.error('Error al eliminar:', error);
            Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
        }
    }
});
