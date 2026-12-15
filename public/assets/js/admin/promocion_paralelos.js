document.addEventListener('DOMContentLoaded', () => {
    const URL_BASE = `${base_url}/promocion-paralelos`;
    const cboActuales = $('#cboParalelosActuales');
    const cboAnteriores = $('#cboParalelosAnteriores');
    const tbody = document.getElementById('lista_items');

    const ajaxHeaders = {
        'X-Requested-With': 'XMLHttpRequest'
    };

    if ($.fn.select2) {
        cboActuales.select2({ placeholder: '-- Seleccione un Paralelo Actual --', width: '100%' });
        cboAnteriores.select2({ placeholder: '-- Seleccione un Paralelo Anterior --', width: '100%' });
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
                            No se han asociado paralelos para promoción todavía.
                        </td>
                    </tr>`;
                return;
            }

            let html = '';
            data.items.forEach((item) => {
                html += `
                    <tr>
                        <td class="text-center" style="vertical-align: middle;">${item.id_promocion_automatica}</td>
                        <td style="vertical-align: middle;"><strong>${item.paralelo_actual_nombre}</strong></td>
                        <td style="vertical-align: middle;">${item.paralelo_anterior_nombre}</td>
                        <td class="text-center" style="vertical-align: middle;">
                            <button type="button" class="btn btn-danger btn-xs btn-eliminar"
                                data-id="${item.id_promocion_automatica}" title="Eliminar asociación">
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
            Swal.fire('Error', 'No se pudieron cargar las asociaciones de promoción.', 'error');
        }
    }

    document.getElementById('formAsociar').addEventListener('submit', async (e) => {
        e.preventDefault();
        const idParaleloActual = cboActuales.val();
        const idParaleloAnterior = cboAnteriores.val();

        if (!idParaleloActual || !idParaleloAnterior) {
            Swal.fire('Atención', 'Debe seleccionar el paralelo actual y el paralelo anterior.', 'warning');
            return;
        }

        const btnSubmit = document.getElementById('btnAsociar');
        btnSubmit.disabled = true;

        try {
            const formData = new FormData();
            formData.append('id_paralelo_actual', idParaleloActual);
            formData.append('id_paralelo_anterior', idParaleloAnterior);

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
                cboActuales.val('').trigger('change');
                cboAnteriores.val('').trigger('change');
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
            title: '¿Está seguro que quiere eliminar el registro?',
            text: 'No podrá recuperar la asociación eliminada.',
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
