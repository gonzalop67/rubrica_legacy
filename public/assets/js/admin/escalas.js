document.addEventListener('DOMContentLoaded', () => {
    const ESCALAS_URL = `${base_url}/gestion-escalas`;
    let escalaActualId = null;
    let detallesCache = [];

    const tituloDetalle = document.getElementById('tituloDetalleEscala');
    const btnAbrirModalDetalle = document.getElementById('btnAbrirModalDetalle');
    const msgSeleccione = document.getElementById('mensajeSeleccioneEscala');
    const contenedorTabla = document.getElementById('contenedorTablaDetalles');
    const tbodyDetalles = document.getElementById('tbodyDetalles');

    const ajaxHeaders = {
        'X-Requested-With': 'XMLHttpRequest'
    };

    // =========================================================
    // 1. SELECCIÓN Y CARGA DE DETALLES (RANGOS)
    // =========================================================
    document.querySelectorAll('.btn-ver-detalles').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            seleccionarEscala(btn.dataset.id, btn.dataset.nombre);
        });
    });

    document.querySelectorAll('.fila-escala').forEach(fila => {
        fila.addEventListener('click', () => {
            const btn = fila.querySelector('.btn-ver-detalles');
            if (btn) seleccionarEscala(btn.dataset.id, btn.dataset.nombre);
        });
    });

    async function seleccionarEscala(id, nombre) {
        escalaActualId = id;
        document.getElementById('detalle_id_escala').value = id;
        tituloDetalle.innerHTML = `<i class="fa fa-sliders"></i> Rangos: <strong>${nombre}</strong>`;
        btnAbrirModalDetalle.classList.remove('hide');

        document.querySelectorAll('.fila-escala').forEach(tr => tr.classList.remove('info'));
        document.querySelector(`.fila-escala[data-id="${id}"]`)?.classList.add('info');

        await cargarDetalles(id);
    }

    async function cargarDetalles(idEscala) {
        try {
            const res = await fetch(`${ESCALAS_URL}/${idEscala}/detalles`, {
                headers: ajaxHeaders
            });
            const data = await res.json();
            detallesCache = data.detalles || [];

            msgSeleccione.classList.add('hide');
            contenedorTabla.classList.remove('hide');
            tbodyDetalles.innerHTML = '';

            if (detallesCache.length === 0) {
                tbodyDetalles.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center text-muted" style="padding: 15px;">
                            Esta escala aún no tiene rangos configurados.
                        </td>
                    </tr>`;
                return;
            }

            detallesCache.forEach(det => {
                tbodyDetalles.innerHTML += `
                    <tr>
                        <td class="text-center" style="vertical-align: middle;">${det.ec_orden}</td>
                        <td class="text-center" style="vertical-align: middle;"><strong>${det.ec_equivalencia}</strong></td>
                        <td style="vertical-align: middle;">${det.ec_cualitativa}</td>
                        <td class="text-center" style="vertical-align: middle;">${det.ec_cuantitativa} <small class="text-muted">(${det.ec_nota_minima} - ${det.ec_nota_maxima})</small></td>
                        <td class="text-center" style="vertical-align: middle;">
                            <span class="label" style="background-color: ${det.ec_color}; color: #fff;">${det.ec_color}</span>
                        </td>
                        <td class="text-center" style="vertical-align: middle; white-space: nowrap;">
                            <div class="btn-group">
                                <button type="button" class="btn btn-warning btn-xs btn-editar-detalle" data-id="${det.id_escala_detalle}" title="Editar Rango">
                                    <i class="fa fa-pencil"></i>
                                </button>
                                <button type="button" class="btn btn-danger btn-xs btn-eliminar-detalle" data-id="${det.id_escala_detalle}" title="Eliminar Rango">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>`;
            });

            document.querySelectorAll('.btn-editar-detalle').forEach(btn => {
                btn.addEventListener('click', () => abrirModalEditarDetalle(btn.dataset.id));
            });

            document.querySelectorAll('.btn-eliminar-detalle').forEach(btn => {
                btn.addEventListener('click', () => eliminarDetalle(btn.dataset.id));
            });

        } catch (error) {
            console.error('Error al cargar detalles:', error);
            Swal.fire('Error', 'No se pudieron cargar los rangos de la escala.', 'error');
        }
    }

    // =========================================================
    // 2. CREAR / EDITAR / ELIMINAR ESCALA (CABECERA)
    // =========================================================
    document.querySelector('[data-target="#modalNuevaEscala"]')?.addEventListener('click', () => {
        document.getElementById('formNuevaEscala').reset();
        document.getElementById('edit_id_escala').value = '';
        document.getElementById('erroresCabecera').classList.add('hide');
        document.getElementById('tituloModalEscala').innerHTML = '<i class="fa fa-plus-circle"></i> Nueva Escala de Calificación';
        document.getElementById('btnGuardarEscala').innerHTML = '<i class="fa fa-save"></i> Guardar Escala';
    });

    document.querySelectorAll('.btn-editar-escala').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            document.getElementById('erroresCabecera').classList.add('hide');
            document.getElementById('edit_id_escala').value = btn.dataset.id;
            document.getElementById('es_nombre').value = btn.dataset.nombre;
            document.getElementById('subnivel_id').value = btn.dataset.subnivel;
            document.getElementById('es_tipo').value = btn.dataset.tipo;

            document.getElementById('tituloModalEscala').innerHTML = '<i class="fa fa-pencil"></i> Editar Escala de Calificación';
            document.getElementById('btnGuardarEscala').innerHTML = '<i class="fa fa-refresh"></i> Actualizar Escala';

            $('#modalNuevaEscala').modal('show');
        });
    });

    document.getElementById('formNuevaEscala')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const boxError = document.getElementById('erroresCabecera');
        boxError.classList.add('hide');

        const idEscala = document.getElementById('edit_id_escala').value;
        const url = idEscala ? `${ESCALAS_URL}/cabecera/${idEscala}/update` : `${ESCALAS_URL}/cabecera`;

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: ajaxHeaders,
                body: new FormData(e.target)
            });
            const data = await res.json();

            if (!data.ok) {
                boxError.innerHTML = Object.values(data.errors).join('<br>');
                boxError.classList.remove('hide');
                return;
            }

            $('#modalNuevaEscala').modal('hide');
            Swal.fire('¡Listo!', data.mensaje, 'success').then(() => {
                location.reload();
            });
        } catch (error) {
            console.error('Error al guardar escala:', error);
            Swal.fire('Error', 'No se pudo comunicar con el servidor.', 'error');
        }
    });

    document.querySelectorAll('.btn-eliminar-escala').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.stopPropagation();
            const idEscala = btn.dataset.id;
            const nombreEscala = btn.dataset.nombre;

            const result = await Swal.fire({
                title: '¿Eliminar escala?',
                text: `Se eliminará "${nombreEscala}" junto con todos sus rangos asociados.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            });

            if (!result.isConfirmed) return;

            try {
                const res = await fetch(`${ESCALAS_URL}/cabecera/${idEscala}/delete`, {
                    method: 'POST',
                    headers: ajaxHeaders
                });
                const data = await res.json();

                if (data.ok || data.success) {
                    Swal.fire('¡Eliminada!', data.mensaje, 'success').then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', data.mensaje || 'No se pudo eliminar la escala.', 'error');
                }
            } catch (error) {
                console.error('Error al eliminar escala:', error);
                Swal.fire('Error', 'No se pudo comunicar con el servidor.', 'error');
            }
        });
    });

    // =========================================================
    // 3. CREAR / EDITAR / ELIMINAR RANGO (DETALLE)
    // =========================================================
    btnAbrirModalDetalle?.addEventListener('click', () => {
        document.getElementById('formNuevoDetalle').reset();
        document.getElementById('detalle_id_escala').value = escalaActualId;
        document.getElementById('edit_id_escala_detalle').value = '';
        document.getElementById('erroresDetalle').classList.add('hide');
        document.getElementById('ec_orden').value = detallesCache.length + 1;
        document.getElementById('tituloModalDetalle').innerHTML = '<i class="fa fa-sliders"></i> Agregar Rango de Calificación';
        document.getElementById('btnGuardarDetalle').innerHTML = '<i class="fa fa-save"></i> Guardar Rango';
    });

    function abrirModalEditarDetalle(idDetalle) {
        const det = detallesCache.find(d => String(d.id_escala_detalle) === String(idDetalle));
        if (!det) return;

        document.getElementById('erroresDetalle').classList.add('hide');
        document.getElementById('detalle_id_escala').value = det.id_escala;
        document.getElementById('edit_id_escala_detalle').value = det.id_escala_detalle;
        document.getElementById('ec_equivalencia').value = det.ec_equivalencia;
        document.getElementById('ec_cualitativa').value = det.ec_cualitativa;
        document.getElementById('ec_nota_minima').value = det.ec_nota_minima;
        document.getElementById('ec_nota_maxima').value = det.ec_nota_maxima;
        document.getElementById('ec_orden').value = det.ec_orden;
        document.getElementById('ec_cuantitativa').value = det.ec_cuantitativa;
        document.getElementById('ec_color').value = det.ec_color || '#00a65a';

        document.getElementById('tituloModalDetalle').innerHTML = '<i class="fa fa-pencil"></i> Editar Rango de Calificación';
        document.getElementById('btnGuardarDetalle').innerHTML = '<i class="fa fa-refresh"></i> Actualizar Rango';

        $('#modalNuevoDetalle').modal('show');
    }

    document.getElementById('formNuevoDetalle')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const boxError = document.getElementById('erroresDetalle');
        boxError.classList.add('hide');

        const idDetalle = document.getElementById('edit_id_escala_detalle').value;
        const url = idDetalle ? `${ESCALAS_URL}/detalle/${idDetalle}/update` : `${ESCALAS_URL}/detalle`;

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: ajaxHeaders,
                body: new FormData(e.target)
            });
            const data = await res.json();

            if (!data.ok) {
                boxError.innerHTML = Object.values(data.errors).join('<br>');
                boxError.classList.remove('hide');
                return;
            }

            $('#modalNuevoDetalle').modal('hide');
            e.target.reset();
            document.getElementById('detalle_id_escala').value = escalaActualId;
            document.getElementById('edit_id_escala_detalle').value = '';

            Swal.fire({
                icon: 'success',
                title: '¡Listo!',
                text: data.mensaje,
                timer: 1800,
                showConfirmButton: false
            });
            await cargarDetalles(escalaActualId);
        } catch (error) {
            console.error('Error al guardar detalle:', error);
            Swal.fire('Error', 'No se pudo comunicar con el servidor.', 'error');
        }
    });

    async function eliminarDetalle(idDetalle) {
        const result = await Swal.fire({
            title: '¿Estás seguro?',
            text: 'El rango de calificación será eliminado.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        });

        if (!result.isConfirmed) return;

        try {
            const res = await fetch(`${ESCALAS_URL}/detalle/${idDetalle}/delete`, {
                method: 'POST',
                headers: ajaxHeaders
            });
            const data = await res.json();

            if (data.success || data.ok) {
                Swal.fire({
                    icon: 'success',
                    title: '¡Eliminado!',
                    text: data.mensaje,
                    timer: 1800,
                    showConfirmButton: false
                });
                await cargarDetalles(escalaActualId);
            } else {
                Swal.fire('Error', data.mensaje || 'No se pudo eliminar el registro.', 'error');
            }
        } catch (error) {
            console.error('Error al eliminar detalle:', error);
            Swal.fire('Error', 'No se pudo comunicar con el servidor.', 'error');
        }
    }
});
