@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <section class="content-header" style="padding: 15px;">
        <div class="row">
            <div class="col-sm-8 col-xs-12">
                <h1 style="margin: 0; font-size: 24px; font-weight: 600; color: #333;">
                    Estructura Académica Institucional
                    <small style="font-size: 13px; color: #777; display: block; margin-top: 5px;">Administración integral de
                        los años lectivos, trimestres y parciales de evaluación.</small>
                </h1>
            </div>
        </div>
    </section>

    <section class="content" style="padding: 15px;">
        <div class="row">
            <div class="col-xs-12">
                <div class="nav-tabs-custom">
                    <ul class="nav nav-tabs" id="academicTabs">
                        <li class="active">
                            <a href="#tab-lectivos" data-toggle="tab">
                                <i class="fa fa-calendar" style="margin-right: 5px;"></i> 1. Años Lectivos
                            </a>
                        </li>
                        <li>
                            <a href="#tab-academicos" data-toggle="tab">
                                <i class="fa fa-th-large" style="margin-right: 5px;"></i> 2. Trimestres / Bimestres
                            </a>
                        </li>
                        <li>
                            <a href="#tab-parciales" data-toggle="tab">
                                <i class="fa fa-cubes" style="margin-right: 5px;"></i> 3. Parciales y Bloques
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content" id="academicTabsContent">
                        <!-- TAB 1: Años Lectivos -->
                        <div class="tab-pane active" id="tab-lectivos">
                            <div class="well well-sm"
                                style="background-color: #fcfcfc; border: 1px solid #f4f4f4; margin-bottom: 15px; padding: 10px;">
                                <div class="row">
                                    <div class="col-sm-8 col-xs-12">
                                        <div class="form-group"
                                            style="margin-bottom: 0; display: inline-block; vertical-align: middle;">
                                            <label for="id_subnivel_educacion"
                                                style="margin-right: 10px; color: #555;">Filtrar por Subnivel de
                                                Educación:</label>
                                            <select class="form-control input-sm" id="id_subnivel_educacion"
                                                style="display: inline-block; width: auto; background-color: #fff;">
                                                <option value="">-- Seleccione un Subnivel de Educación --</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-4 col-xs-12 text-right">
                                        <button type="button" class="btn btn-primary btn-sm" id="btn-nuevo-lectivo"
                                            data-toggle="modal" data-target="#nuevoPeriodoLectivoModal" disabled>
                                            <i class="fa fa-plus" style="margin-right: 5px;"></i> Nuevo Año Lectivo
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive" style="border: none; margin: 0;">
                                <table class="table table-hover table-striped" style="margin-bottom: 0;">
                                    <thead>
                                        <tr style="background-color: #f9f9f9;">
                                            <th style="width: 50px;">#</th>
                                            <th>Nombre del Ciclo</th>
                                            <th>Fecha Inicio</th>
                                            <th>Fecha Fin</th>
                                            <th>Estado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-lectivos">
                                        <tr>
                                            <td colspan="6" class="text-center text-muted"
                                                style="padding: 20px; color: #999;">
                                                Selecciona un subnivel de educación en el filtro superior.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 2: Periodos Académicos -->
                        <div class="tab-pane" id="tab-academicos">
                            <div class="well well-sm"
                                style="background-color: #fcfcfc; border: 1px solid #f4f4f4; margin-bottom: 15px; padding: 10px;">
                                <div class="row">
                                    <div class="col-sm-8 col-xs-12">
                                        <div class="form-group"
                                            style="margin-bottom: 0; display: inline-block; vertical-align: middle;">
                                            <label for="select-lectivos-filtro"
                                                style="margin-right: 10px; color: #555;">Filtrar por Año Lectivo:</label>
                                            <select class="form-control input-sm" id="select-lectivos-filtro"
                                                onchange="alCambiarLectivo(this.value)"
                                                style="display: inline-block; width: auto; background-color: #fff;">
                                                <option value="">-- Seleccione un Año Lectivo --</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-4 col-xs-12 text-right">
                                        <button type="button" class="btn btn-primary btn-sm" id="btn-nuevo-academico"
                                            data-toggle="modal" data-target="#modalAcademico" disabled>
                                            <i class="fa fa-plus" style="margin-right: 5px;"></i> Nuevo Bloque Académico
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive" style="border: none; margin: 0;">
                                <table class="table table-hover table-striped" style="margin-bottom: 0;">
                                    <thead>
                                        <tr style="background-color: #f9f9f9;">
                                            <th style="width: 50px;">#</th>
                                            <th>Nombre del Bloque</th>
                                            <th>Tipo</th>
                                            <th class="text-center">Orden Secuencial</th>
                                            <th>Rango de Fechas</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-academicos">
                                        <tr>
                                            <td colspan="6" class="text-center text-muted"
                                                style="padding: 20px; color: #999;">Selecciona un año lectivo en el filtro
                                                superior.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 3: Parciales de Evaluación -->
                        <div class="tab-pane" id="tab-parciales">
                            <div class="well well-sm"
                                style="background-color: #fcfcfc; border: 1px solid #f4f4f4; margin-bottom: 15px; padding: 10px;">
                                <div class="row">
                                    <div class="col-sm-8 col-xs-12">
                                        <div class="form-group"
                                            style="margin-bottom: 0; display: inline-block; vertical-align: middle;">
                                            <label for="select-academicos-filtro"
                                                style="margin-right: 10px; color: #555;">Filtrar por Bloque
                                                Académico:</label>
                                            <select class="form-control input-sm" id="select-academicos-filtro"
                                                onchange="alCambiarAcademico(this.value)"
                                                style="display: inline-block; width: auto; background-color: #fff;">
                                                <option value="">-- Seleccione un Bloque Académico --</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-4 col-xs-12 text-right">
                                        <button type="button" class="btn btn-primary btn-sm" id="btn-nuevo-parcial"
                                            data-toggle="modal" data-target="#modalParcial" disabled>
                                            <i class="fa fa-plus" style="margin-right: 5px;"></i> Nuevo Parcial
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive" style="border: none; margin: 0;">
                                <table class="table table-hover table-striped" style="margin-bottom: 0;">
                                    <thead>
                                        <tr style="background-color: #f9f9f9;">
                                            <th style="width: 50px;">#</th>
                                            <th>Descripción del Parcial</th>
                                            <th class="text-center">Peso Nota</th>
                                            <th>Rango Cronológico</th>
                                            <th>Cierre de Plataforma</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-parciales">
                                        <tr>
                                            <td colspan="6" class="text-center text-muted"
                                                style="padding: 20px; color: #999;">Selecciona un bloque académico en el
                                                filtro superior.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('admin.panel_periodos.modalInsert')
    @include('admin.panel_periodos.modalPeriodo')
    @include('admin.panel_periodos.modalParciales')
@endsection

@section('scripts')
    <script>
        const API_SUBNIVELES = `${base_url}/panel_periodos/api/subniveles`;
        const API_LECTIVOS = `${base_url}/panel_periodos/api/lectivos`;
        const API_GUARDAR_LECTIVO = `${base_url}/panel_periodos/guardar-lectivo`;
        const API_ELIMINAR_LECTIVOS = `${base_url}/panel_periodos/eliminar-lectivo`;

        $(document).ready(function() {
            // 1. Al iniciar, cargar ÚNICAMENTE los subniveles de educación activos
            cargarSubnivelesEducacion();

            // 2. Escuchar el cambio en el selector de Subnivel
            $('#id_subnivel_educacion').on('change', function() {
                const subnivelId = $(this).val();
                const btnNuevo = $('#btn-nuevo-lectivo');
                const tbody = $('#tbody-lectivos');

                if (subnivelId === '') {
                    btnNuevo.prop('disabled', true);
                    tbody.html(`
                        <tr>
                            <td colspan="6" class="text-center text-muted" style="padding: 20px; color: #999;">
                                Selecciona un subnivel de educación en el filtro superior.
                            </td>
                        </tr>
                    `);
                    $('#select-lectivos-filtro').html(
                        '<option value="">-- Seleccione un Año Lectivo --</option>');
                } else {
                    btnNuevo.prop('disabled', false);
                    cargarTablaLectivos(subnivelId);
                }
            });

            // 3. Inyectar automáticamente el subnivel_id al abrir el modal de Nuevo Año Lectivo
            $('#btn-nuevo-lectivo').on('click', function() {
                const subnivelId = $('#id_subnivel_educacion').val();
                const subnivelTexto = $('#id_subnivel_educacion option:selected').text();

                $('#form-nuevo-lectivo')[0].reset();
                $('#modal_lectivo_subnivel_id').val(subnivelId);
                $('#modal_lectivo_subnivel_nombre').text(subnivelTexto);
            });

            // 4. Envío AJAX del formulario Nuevo Año Lectivo
            $('#form-nuevo-lectivo').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);

                fetch(`${base_url}/panel_periodos/guardar-lectivo`, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            $('#nuevoPeriodoLectivoModal').modal('hide');
                            this.reset();
                            Swal.fire('¡Guardado!', data.message, 'success');

                            const subnivelActual = $('#id_subnivel_educacion').val();
                            if (subnivelActual) cargarTablaLectivos(subnivelActual);
                        } else {
                            Swal.fire('Atención', data.message || 'No se pudo guardar el registro.',
                                'warning');
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        Swal.fire('Error', 'Ocurrió un problema al intentar guardar.', 'error');
                    });
            });

            // 5. Escuchador global para eliminar registros
            $(document).on('click', '.btn-eliminar-registro', function() {
                const urlEliminar = $(this).data('url');
                const tipo = $(this).data('tipo');

                Swal.fire({
                    title: '¿Estás seguro?',
                    text: 'Esta acción eliminará el registro permanentemente.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch(urlEliminar, {
                                method: 'POST',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(res => res.json())
                            .then(data => {
                                if (data.success || data.status === 'ok') {
                                    Swal.fire('¡Eliminado!', data.message ||
                                        'El registro fue eliminado.', 'success');
                                    if (tipo === 'lectivo') {
                                        const subnivelActual = $('#id_subnivel_educacion')
                                    .val();
                                        if (subnivelActual) cargarTablaLectivos(subnivelActual);
                                    }
                                } else {
                                    Swal.fire('Error', data.message ||
                                        'No se pudo eliminar el registro.', 'error');
                                }
                            })
                            .catch(err => {
                                console.error(err);
                                Swal.fire('Error',
                                    'Ocurrió un problema de conexión con el servidor.',
                                    'error');
                            });
                    }
                });
            });
        });

        // ==========================================
        // 1. CARGAR SUBNIVELES DE EDUCACIÓN
        // ==========================================
        function cargarSubnivelesEducacion() {
            fetch(API_SUBNIVELES)
                .then(res => {
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    return res.json();
                })
                .then(data => {
                    const selectSubnivel = document.getElementById('id_subnivel_educacion');
                    if (!selectSubnivel) return;

                    let opciones = '<option value="">-- Seleccione un Subnivel de Educación --</option>';
                    data.forEach(subnivel => {
                        opciones += `<option value="${subnivel.id}">${subnivel.nombre}</option>`;
                    });
                    selectSubnivel.innerHTML = opciones;
                })
                .catch(err => {
                    console.error("Error al cargar subniveles de educación:", err);
                });
        }

        // ==========================================
        // 2. CARGAR AÑOS LECTIVOS POR SUBNIVEL
        // ==========================================
        function cargarTablaLectivos(subnivelId) {
            const tbody = document.getElementById('tbody-lectivos');
            if (tbody) {
                tbody.innerHTML =
                    `<tr><td colspan="6" class="text-center text-muted" style="padding: 20px;"><i class="fa fa-spinner fa-spin"></i> Cargando años lectivos...</td></tr>`;
            }

            fetch(`${API_LECTIVOS}/${subnivelId}`)
                .then(res => {
                    if (!res.ok) throw new Error('Error al obtener años lectivos');
                    return res.json();
                })
                .then(data => {
                    const selectFiltro = document.getElementById('select-lectivos-filtro');
                    if (!tbody) return;

                    if (data.length === 0) {
                        tbody.innerHTML =
                            `<tr><td colspan="6" class="text-center text-muted" style="padding: 20px;">No hay años lectivos registrados para este subnivel.</td></tr>`;
                        if (selectFiltro) {
                            selectFiltro.innerHTML = '<option value="">-- Seleccione un Año Lectivo --</option>';
                        }
                        return;
                    }

                    let htmlFilas = '';
                    let htmlOpciones = '<option value="">-- Seleccione un Año Lectivo --</option>';

                    data.forEach((item, index) => {
                        const estadoBadge = item.estado == 'A' ?
                            '<span class="label label-success">Actual</span>' :
                            '<span class="label label-default">Terminado</span>';

                        htmlFilas += `
                            <tr>
                                <td>${index + 1}</td>
                                <td style="font-weight: bold;">${item.nombre}</td>
                                <td>${item.fecha_inicio}</td>
                                <td>${item.fecha_fin}</td>
                                <td>${estadoBadge}</td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-xs btn-warning btn-editar-registro" 
                                                data-id="${item.id}" 
                                                data-tipo="lectivo"
                                                data-nombre="${item.nombre}"
                                                data-inicio="${item.fecha_inicio}"
                                                data-fin="${item.fecha_fin}"
                                                title="Editar">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-danger btn-eliminar-registro" 
                                                data-url="${API_ELIMINAR_LECTIVOS}/${item.id}" 
                                                data-id="${item.id}" 
                                                data-tipo="lectivo" 
                                                title="Eliminar">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        `;

                        htmlOpciones += `<option value="${item.id}">${item.nombre}</option>`;
                    });

                    tbody.innerHTML = htmlFilas;
                    if (selectFiltro) {
                        selectFiltro.innerHTML = htmlOpciones;
                    }
                })
                .catch(err => {
                    console.error("Error al cargar años lectivos:", err);
                    if (tbody) {
                        tbody.innerHTML =
                            `<tr><td colspan="6" class="text-center text-danger" style="padding: 20px;">Error al cargar los años lectivos de este subnivel.</td></tr>`;
                    }
                });
        }

        // Funciones placeholder para evitar errores mientras se implementan pestañas 2 y 3
        function alCambiarLectivo(idLectivo) {
            $('#btn-nuevo-academico').prop('disabled', idLectivo === '');
        }

        function alCambiarAcademico(idAcademico) {
            $('#btn-nuevo-parcial').prop('disabled', idAcademico === '');
        }
    </script>
@endsection
