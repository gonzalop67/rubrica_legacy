document.addEventListener('DOMContentLoaded', () => {
    const URL_BASE = `${base_url}/paralelos-tutores`;
    const cboParalelos = $('#cboParalelos');
    const cboDocentes = $('#cboDocentes');
    const tbody = document.getElementById('lista_paralelos_tutores');
    const inputTotal = document.getElementById('total_tutores');

    const ajaxHeaders = {
        'X-Requested-With': 'XMLHttpRequest'
    };

    if ($.fn.select2) {
        cboParalelos.select2({ placeholder: '-- Seleccione un Paralelo --', width: '100%' });
        cboDocentes.select2({ placeholder: '-- Seleccione un Tutor --', width: '100%' });
    }

    cargarAsociaciones();

    async function cargarAsociaciones() {
        try {
            const res = await fetch(`${URL_BASE}/listar`, { headers: ajaxHeaders });
            const data = await res.json();

            inputTotal.value = data.total ?? 0;

            if (!data.items || data.items.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="text-center text-muted" style="padding: 20px;">
                            No se han asociado tutores en el período lectivo actual.
                        </td>
                    </tr>`;
                return;
            }

            let html = '';
            data.items.forEach((item, index) => {
                html += `
                    <tr>
                        <td class="text-center" style="vertical-align: middle;">${index + 1}</td>
                        <td class="text-center" style="vertical-align: middle;">${item.id_paralelo_tutor}</td>
                        <td style="vertical-align: middle;">${item.paralelo_nombre}</td>
                        <td style="vertical-align: middle;"><strong>${item.tutor_nombre}</strong></td>
                        <td class="text-center" style="vertical-align: middle;">
                            <button type="button" class="btn btn-danger btn-xs btn-eliminar"
                                data-id="${item.id_paralelo_tutor}" title="Eliminar asociación">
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
            Swal.fire('Error', 'No se pudieron cargar los paralelos asociados a tutores.', 'error');
        }
    }

    document.getElementById('formAsociar').addEventListener('submit', async (e) => {
        e.preventDefault();
        const idParalelo = cboParalelos.val();
        const idUsuario = cboDocentes.val();

        if (!idParalelo || !idUsuario) {
            Swal.fire('Atención', 'Debe seleccionar un paralelo y un tutor.', 'warning');
            return;
        }

        const btnSubmit = document.getElementById('btnAsociar');
        btnSubmit.disabled = true;

        try {
            const formData = new FormData();
            formData.append('id_paralelo', idParalelo);
            formData.append('id_usuario', idUsuario);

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
                cboParalelos.val('').trigger('change');
                cboDocentes.val('').trigger('change');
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

    async function eliminarAsociacion(id) {
        const result = await Swal.fire({
            title: '¿Eliminar asociación?',
            text: 'Se quitará la asignación del tutor a este paralelo.',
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
