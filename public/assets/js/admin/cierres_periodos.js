document.addEventListener('DOMContentLoaded', () => {
    const URL_BASE = `${base_url}/cierres-periodos`;
    const cboPeriodos = $('#cboPeriodosEvaluacion');
    const cboParalelo = $('#cboParalelo');
    const tbody = document.getElementById('lista_items');
    const checkAll = document.getElementById('check_all');
    const btnProcessAll = document.getElementById('process_all');

    const ajaxHeaders = {
        'X-Requested-With': 'XMLHttpRequest'
    };

    if ($.fn.select2) {
        cboPeriodos.select2({ placeholder: '-- Seleccione un Período de Evaluación --', width: '100%' });
        cboParalelo.select2({ placeholder: '-- Seleccione un Paralelo --', width: '100%' });
    }

    // Al cambiar período, limpiar tabla y evaluar paralelo
    cboPeriodos.on('change', function () {
        checkAll.checked = false;
        toggleBtnState();

        if (!$(this).val()) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center text-muted" style="padding: 20px;">
                        Seleccione un período de evaluación y un paralelo para gestionar sus fechas.
                    </td>
                </tr>`;
            return;
        }

        if (cboParalelo.val()) {
            cargarAportesEvaluacion();
        } else {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center text-muted" style="padding: 20px;">
                        Ahora seleccione un paralelo en el filtro superior.
                    </td>
                </tr>`;
        }
    });

    // Al cambiar paralelo, cargar tabla si hay período seleccionado
    cboParalelo.on('change', function () {
        checkAll.checked = false;
        toggleBtnState();

        if (!$(this).val()) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center text-muted" style="padding: 20px;">
                        Seleccione un paralelo para visualizar los aportes de evaluación.
                    </td>
                </tr>`;
            return;
        }

        if (!cboPeriodos.val()) {
            Swal.fire('Atención', 'Debe seleccionar primero un Período de Evaluación.', 'warning');
            return;
        }

        cargarAportesEvaluacion();
    });

    async function cargarAportesEvaluacion() {
        const idPeriodo = cboPeriodos.val();
        const idParalelo = cboParalelo.val();

        if (!idPeriodo || !idParalelo) return;

        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center text-muted" style="padding: 20px;">
                    <i class="fa fa-spinner fa-spin"></i> Cargando aportes de evaluación...
                </td>
            </tr>`;

        try {
            const formData = new FormData();
            formData.append('id_periodo_evaluacion', idPeriodo);
            formData.append('id_paralelo', idParalelo);

            const res = await fetch(`${URL_BASE}/listar`, {
                method: 'POST',
                headers: ajaxHeaders,
                body: formData
            });
            const data = await res.json();

            if (!data.items || data.items.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" class="text-center text-muted" style="padding: 20px;">
                            No se han definido cierres para los aportes de evaluación en este paralelo.
                        </td>
                    </tr>`;
                return;
            }

            let html = '';
            data.items.forEach((item, index) => {
                const nro = index + 1;
                const badgeEstado = item.ap_estado === 'A'
                    ? '<span class="label label-success">ABIERTO</span>'
                    : '<span class="label label-danger">CERRADO</span>';

                html += `
                    <tr>
                        <td class="text-center" style="vertical-align: middle;">
                            <input type="checkbox" name="row-check" class="row-check" value="${item.id_aporte_paralelo_cierre}">
                        </td>
                        <td class="text-center" style="vertical-align: middle;">${nro}</td>
                        <td class="text-center" style="vertical-align: middle;">${item.id_aporte_evaluacion}</td>
                        <td style="vertical-align: middle;"><strong>${item.ap_nombre}</strong></td>
                        <td style="vertical-align: middle;">
                            <input type="date" id="fecha_apertura_${nro}" class="form-control input-sm" value="${item.ap_fecha_apertura || ''}">
                        </td>
                        <td style="vertical-align: middle;">
                            <input type="date" id="fecha_cierre_${nro}" class="form-control input-sm" value="${item.ap_fecha_cierre || ''}">
                        </td>
                        <td class="text-center" style="vertical-align: middle;">${badgeEstado}</td>
                        <td class="text-center" style="vertical-align: middle;">
                            <button type="button" class="btn btn-primary btn-xs btn-actualizar"
                                data-id="${item.id_aporte_evaluacion}"
                                data-nombre="${item.ap_nombre}"
                                data-nro="${nro}">
                                <i class="fa fa-refresh"></i> Actualizar
                            </button>
                        </td>
                    </tr>`;
            });

            tbody.innerHTML = html;
            checkAll.checked = false;
            toggleBtnState();

            document.querySelectorAll('.btn-actualizar').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const nro = btn.dataset.nro;
                    const fechaAp = document.getElementById(`fecha_apertura_${nro}`).value;
                    const fechaCi = document.getElementById(`fecha_cierre_${nro}`).value;
                    actualizarAporte(btn.dataset.id, btn.dataset.nombre, fechaAp, fechaCi, btn);
                });
            });
        } catch (error) {
            console.error('Error al cargar aportes:', error);
            Swal.fire('Error', 'No se pudieron cargar los aportes de evaluación.', 'error');
        }
    }

    // Selección masiva de checkboxes
    checkAll.addEventListener('change', function () {
        document.querySelectorAll('.row-check').forEach((chk) => {
            chk.checked = this.checked;
        });
        toggleBtnState();
    });

    document.addEventListener('change', (e) => {
        if (e.target && e.target.classList.contains('row-check')) {
            const total = document.querySelectorAll('.row-check').length;
            const marcados = document.querySelectorAll('.row-check:checked').length;
            checkAll.checked = total > 0 && total === marcados;
            toggleBtnState();
        }
    });

    function toggleBtnState() {
        const seleccionados = document.querySelectorAll('.row-check:checked').length;
        if (seleccionados > 0) {
            btnProcessAll.innerHTML = `<i class="fa fa-check-square-o"></i> Procesar (${seleccionados})`;
            btnProcessAll.classList.remove('hide');
        } else {
            btnProcessAll.classList.add('hide');
        }
    }

    // Actualización individual de un aporte
    async function actualizarAporte(idAporte, nombre, fechaApertura, fechaCierre, btn) {
        const idParalelo = cboParalelo.val();

        if (!fechaApertura || !fechaCierre) {
            Swal.fire('Atención', 'Debe ingresar tanto la fecha de apertura como la de cierre.', 'warning');
            return;
        }

        btn.disabled = true;

        try {
            const formData = new FormData();
            formData.append('id_aporte_evaluacion', idAporte);
            formData.append('id_paralelo', idParalelo);
            formData.append('ap_nombre', nombre);
            formData.append('fecha_apertura', fechaApertura);
            formData.append('fecha_cierre', fechaCierre);

            const res = await fetch(`${URL_BASE}/actualizar`, {
                method: 'POST',
                headers: ajaxHeaders,
                body: formData
            });
            const data = await res.json();

            if (data.ok) {
                Swal.fire({
                    icon: 'success',
                    title: '¡Actualizado!',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                });
                await cargarAportesEvaluacion();
            } else {
                Swal.fire('Atención', data.message || 'No se pudo actualizar.', 'warning');
            }
        } catch (error) {
            console.error('Error al actualizar:', error);
            Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
        } finally {
            btn.disabled = false;
        }
    }

    // Procesamiento masivo desde el modal
    document.getElementById('form_process').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fechaCierre = document.getElementById('procesar_fecha_cierre').value;
        const seleccionados = Array.from(document.querySelectorAll('.row-check:checked')).map((chk) => chk.value);

        if (seleccionados.length === 0) {
            Swal.fire('Atención', 'Selecciona al menos un registro.', 'warning');
            return;
        }

        if (!fechaCierre) {
            Swal.fire('Atención', 'Debes ingresar una fecha de cierre.', 'warning');
            return;
        }

        const btnSubmit = document.getElementById('btnProcesarMasivo');
        btnSubmit.disabled = true;

        try {
            const formData = new FormData();
            formData.append('fecha_cierre', fechaCierre);
            seleccionados.forEach((id) => formData.append('checkbox_value[]', id));

            const res = await fetch(`${URL_BASE}/procesar-masivo`, {
                method: 'POST',
                headers: ajaxHeaders,
                body: formData
            });
            const data = await res.json();

            if (data.ok) {
                $('#procesarCierresModal').modal('hide');
                e.target.reset();
                Swal.fire('¡Muy bien!', data.message, 'success');
                await cargarAportesEvaluacion();
            } else {
                Swal.fire('Atención', data.message || 'No se pudo procesar el cierre.', 'warning');
            }
        } catch (error) {
            console.error('Error al procesar:', error);
            Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
        } finally {
            btnSubmit.disabled = false;
        }
    });
});
