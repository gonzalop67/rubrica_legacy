document.addEventListener('DOMContentLoaded', () => {
    const ASOC_URL = `${base_url}/asignaturas-cursos`;
    const cboCursos = $('#cboCursos');
    const cboAsignaturas = $('#cboAsignaturas');
    const tbody = document.getElementById('lista_items');
    const totalInput = document.getElementById('total_asignaturas');
    const btnAbrirClonar = document.getElementById('btnAbrirClonar');

    const ajaxHeaders = {
        'X-Requested-With': 'XMLHttpRequest'
    };

    // Inicializar Select2 si está disponible
    if ($.fn.select2) {
        cboCursos.select2({ placeholder: '-- Seleccione un Curso --' });
        cboAsignaturas.select2({ placeholder: '-- Seleccione una Asignatura --' });
    }

    // Inicializar Drag & Drop (jQuery UI Sortable) para reordenar ac_orden
    function activarOrdenamiento() {
        if (!$.fn.sortable) {
            console.warn('jQuery UI Sortable no está cargado.');
            return;
        }

        const $lista = $('#lista_items');

        // Si ya estaba inicializado, lo destruimos para evitar eventos duplicados
        if ($lista.hasClass('ui-sortable')) {
            $lista.sortable('destroy');
        }

        $lista.sortable({
            items: 'tr[data-index]',
            cursor: 'move',
            axis: 'y',
            helper: function (e, ui) {
                // Mantiene el ancho exacto de las columnas mientras arrastras la fila
                ui.children().each(function () {
                    $(this).width($(this).width());
                });
                return ui;
            },
            update: function () {
                const positions = [];
                $(this).children('tr[data-index]').each(function (index) {
                    const nuevoOrden = index + 1;
                    $(this).attr('data-orden', nuevoOrden);
                    $(this).find('.col-orden').text(nuevoOrden);
                    positions.push([$(this).attr('data-index'), nuevoOrden]);
                });
                guardarNuevasPosiciones(positions);
            }
        });
    }

    // Cargar asignaturas al cambiar de curso
    cboCursos.on('change', function () {
        const idCurso = $(this).val();
        if (btnAbrirClonar) btnAbrirClonar.disabled = !idCurso;

        if (!idCurso) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center text-muted" style="padding: 20px;">
                        Selecciona un curso en el selector superior para ver sus asignaturas asociadas.
                    </td>
                </tr>`;
            totalInput.value = '0';
            return;
        }
        cargarAsignaturasAsociadas(idCurso);
    });

    async function cargarAsignaturasAsociadas(idCurso) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center text-muted" style="padding: 20px;">
                    <i class="fa fa-spinner fa-spin"></i> Cargando malla curricular...
                </td>
            </tr>`;

        try {
            const res = await fetch(`${ASOC_URL}/curso/${idCurso}`, { headers: ajaxHeaders });
            const data = await res.json();

            totalInput.value = data.total ?? 0;

            if (!data.items || data.items.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center text-muted" style="padding: 20px;">
                            Este curso aún no tiene asignaturas asociadas en el período actual.
                        </td>
                    </tr>`;
                return;
            }

            let html = '';
            data.items.forEach((item, index) => {
                html += `
                    <tr data-index="${item.id_asignatura_curso}" data-orden="${item.ac_orden || index + 1}">
                        <td class="text-center drag-handle" style="cursor: move; vertical-align: middle;" title="Arrastrar para reordenar">
                            <i class="fa fa-bars text-muted"></i>
                        </td>
                        <td class="text-center col-orden" style="vertical-align: middle; font-weight: bold;">
                            ${item.ac_orden || index + 1}
                        </td>
                        <td style="vertical-align: middle;">${item.cu_nombre} (${item.es_figura})</td>
                        <td style="vertical-align: middle;"><span class="label label-default">${item.ar_nombre || 'Sin área'}</span></td>
                        <td style="vertical-align: middle;"><strong>${item.as_nombre}</strong></td>
                        <td class="text-center" style="vertical-align: middle;">
                            <button type="button" class="btn btn-danger btn-xs btn-eliminar-asoc"
                                data-id="${item.id_asignatura_curso}" title="Quitar asignatura">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>`;
            });

            tbody.innerHTML = html;

            // Activar drag & drop sobre las filas recién renderizadas
            activarOrdenamiento();

            document.querySelectorAll('.btn-eliminar-asoc').forEach(btn => {
                btn.addEventListener('click', () => eliminarAsociacion(btn.dataset.id));
            });
        } catch (error) {
            console.error('Error al cargar asociaciones:', error);
            Swal.fire('Error', 'No se pudieron cargar las asignaturas del curso.', 'error');
        }
    }

    // Asociar nueva asignatura
    document.getElementById('formAsociar').addEventListener('submit', async (e) => {
        e.preventDefault();
        const idCurso = cboCursos.val();
        const idAsignatura = cboAsignaturas.val();

        if (!idCurso || !idAsignatura) {
            Swal.fire('Atención', 'Debe seleccionar tanto un curso como una asignatura.', 'warning');
            return;
        }

        const btnSubmit = document.getElementById('btnAsociar');
        btnSubmit.disabled = true;

        try {
            const formData = new FormData();
            formData.append('id_curso', idCurso);
            formData.append('id_asignatura', idAsignatura);

            const res = await fetch(`${ASOC_URL}/store`, {
                method: 'POST',
                headers: ajaxHeaders,
                body: formData
            });
            const data = await res.json();

            if (data.ok) {
                Swal.fire({
                    icon: 'success',
                    title: '¡Asociada!',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                });
                cboAsignaturas.val('').trigger('change');
                await cargarAsignaturasAsociadas(idCurso);
            } else {
                Swal.fire('Atención', data.message || 'No se pudo asociar la asignatura.', 'warning');
            }
        } catch (error) {
            console.error('Error al asociar:', error);
            Swal.fire('Error', 'Ocurrió un problema de conexión con el servidor.', 'error');
        } finally {
            btnSubmit.disabled = false;
        }
    });

    // Abrir modal de clonación con el curso actual seleccionado
    btnAbrirClonar?.addEventListener('click', () => {
        const idCurso = cboCursos.val();
        const nombreCurso = $('#cboCursos option:selected').text().trim();
        if (!idCurso) return;

        document.getElementById('formClonarMalla').reset();
        document.getElementById('clonar_id_curso').value = idCurso;
        document.getElementById('clonar_nombre_curso').textContent = nombreCurso;
        $('#modalClonarMalla').modal('show');
    });

    // Ejecutar clonación desde período anterior
    document.getElementById('formClonarMalla')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btnSubmit = document.getElementById('btnConfirmarClonar');
        btnSubmit.disabled = true;

        try {
            const res = await fetch(`${ASOC_URL}/clonar`, {
                method: 'POST',
                headers: ajaxHeaders,
                body: new FormData(e.target)
            });
            const data = await res.json();

            if (data.ok) {
                $('#modalClonarMalla').modal('hide');
                Swal.fire('¡Malla Clonada!', data.message, 'success');
                const idCurso = cboCursos.val();
                if (idCurso) await cargarAsignaturasAsociadas(idCurso);
            } else {
                Swal.fire('Atención', data.message || 'No se pudo clonar la malla.', 'warning');
            }
        } catch (error) {
            console.error('Error al clonar malla:', error);
            Swal.fire('Error', 'Ocurrió un problema de conexión con el servidor.', 'error');
        } finally {
            btnSubmit.disabled = false;
        }
    });

    // Eliminar asociación
    async function eliminarAsociacion(idAsociacion) {
        const result = await Swal.fire({
            title: '¿Quitar asignatura del curso?',
            text: 'Esta acción eliminará la asignatura de la malla del curso.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, quitar',
            cancelButtonText: 'Cancelar'
        });

        if (!result.isConfirmed) return;

        try {
            const res = await fetch(`${ASOC_URL}/${idAsociacion}/delete`, {
                method: 'POST',
                headers: ajaxHeaders
            });
            const data = await res.json();

            if (data.ok) {
                Swal.fire({
                    icon: 'success',
                    title: '¡Eliminada!',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                });
                const idCurso = cboCursos.val();
                if (idCurso) await cargarAsignaturasAsociadas(idCurso);
            } else {
                Swal.fire('Error', data.message || 'No se pudo eliminar.', 'error');
            }
        } catch (error) {
            console.error('Error al eliminar asociación:', error);
            Swal.fire('Error', 'Ocurrió un problema de conexión con el servidor.', 'error');
        }
    }

    // Guardar nuevo orden tras arrastrar filas
    async function guardarNuevasPosiciones(positions) {
        if (positions.length === 0) return;

        try {
            const res = await fetch(`${ASOC_URL}/reordenar`, {
                method: 'POST',
                headers: {
                    ...ajaxHeaders,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ positions })
            });
            const data = await res.json();

            if (!data.ok) {
                Swal.fire('Error', data.message || 'No se pudo guardar el orden.', 'error');
            }
        } catch (error) {
            console.error('Error al guardar orden:', error);
            Swal.fire('Error', 'Error de conexión al reordenar.', 'error');
        }
    }
});
