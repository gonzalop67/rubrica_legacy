@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('styles')
    <style>
        .ui-state-highlight {
            height: 38px;
            background-color: #fcf8e3 !important;
            border: 2px dashed #f39c12 !important;
        }
    </style>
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
                                <i class="fa fa-calendar" style="margin-right: 5px;"></i> 1. Periodos Lectivos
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
                                                style="display: inline-block; width: auto; background-color: #fff;">
                                                <option value="">-- Seleccione un Año Lectivo --</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-4 col-xs-12 text-right">
                                        <button type="button" class="btn btn-primary btn-sm" id="btn-nuevo-academico"
                                            disabled>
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
        const API_OFERTAS = `${base_url}/panel_periodos/api/ofertas`;

        const API_LECTIVOS = `${base_url}/panel_periodos/api/lectivos`;
        const API_GUARDAR_LECTIVO = `${base_url}/panel_periodos/guardar-lectivo`;
        const API_ELIMINAR_LECTIVOS = `${base_url}/panel_periodos/eliminar-lectivo`;

        const API_TIPOS_PERIODO = `${base_url}/panel_periodos/api/tipos-periodo`;
        const API_PERIODOS = `${base_url}/panel_periodos/api/periodos`;
        const API_GUARDAR_PERIODO = `${base_url}/panel_periodos/guardar-periodo`;
        const API_ELIMINAR_PERIODO = `${base_url}/panel_periodos/eliminar-periodo`;

        const API_TIPOS_APORTE = `${base_url}/panel_periodos/api/tipos-aporte`;
        const API_PARCIALES = `${base_url}/panel_periodos/api/parciales`;
        const API_GUARDAR_PARCIAL = `${base_url}/panel_periodos/guardar-parcial`;
        const API_ELIMINAR_PARCIAL = `${base_url}/panel_periodos/eliminar-parcial`;

        $(document).ready(function() {
            // 1. Al iniciar, cargar ÚNICAMENTE los subniveles de educación activos
            cargarSubnivelesEducacion();
            cargarOfertasEducativas();
            cargarTiposPeriodo();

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
                $('#modal_lectivo_id').val('');
                $('#modal_lectivo_subnivel_id').val(subnivelId);
                $('#modal_lectivo_subnivel_nombre').text(subnivelTexto);
                $('#lectivo_insumos_por_asignatura').prop('checked', false);
                $('#tituloModalLectivo').html(
                    '<i class="fa fa-calendar-plus-o"></i> Nuevo Periodo Lectivo');
            });

            $(document).on('click', '.btn-editar-registro[data-tipo="lectivo"]', function() {
                const btn = $(this);
                const subnivelId = $('#id_subnivel_educacion').val();
                const subnivelTexto = $('#id_subnivel_educacion option:selected').text();

                $('#form-nuevo-lectivo')[0].reset();
                $('#modal_lectivo_id').val(btn.data('id'));
                $('#modal_lectivo_subnivel_id').val(subnivelId);
                $('#modal_lectivo_subnivel_nombre').text(subnivelTexto);

                $('#lectivo_oferta_id').val(btn.data('oferta'));
                $('#lectivo_nombre').val(btn.data('nombre'));
                $('#lectivo_fecha_inicio').val(btn.data('inicio'));
                $('#lectivo_fecha_fin').val(btn.data('fin'));
                $('#lectivo_estado').val(btn.data('estado'));
                $('#lectivo_insumos_por_asignatura').prop('checked', Number(btn.data('insumos-asig')) ===
                    1);

                $('#tituloModalLectivo').html('<i class="fa fa-edit"></i> Editar Periodo Lectivo');
                $('#nuevoPeriodoLectivoModal').modal('show');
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
                                    } else if (tipo === 'periodo') {
                                        const lectivoActual = $('#select-lectivos-filtro')
                                            .val();
                                        if (lectivoActual) cargarTablaAcademicos(lectivoActual);
                                    } else if (tipo === 'parcial') {
                                        const academicoActual = $('#select-academicos-filtro')
                                            .val();
                                        if (academicoActual && typeof cargarTablaParciales ===
                                            'function') {
                                            cargarTablaParciales(academicoActual);
                                        }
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

            $('#select-lectivos-filtro').on('change', function() {
                const idLectivo = $(this).val();
                alCambiarLectivo(idLectivo);
            });

            // Preparar modal limpio al hacer clic en "+ Nuevo Bloque Académico"
            $(document).on('click', '#btn-nuevo-academico', function() {
                const idLectivo = $('#select-lectivos-filtro').val();
                const formAcademico = document.getElementById('form-academico');

                if (formAcademico) {
                    formAcademico.reset();
                }

                $('#hidden-lectivo-id').val(idLectivo);
                $('#edit-academico-id').val('');
                $('#modalAcademicoTitle').html('<strong>Registrar Bloque Académico</strong>');
                $('#btnGuardarAcademico').text('Guardar Bloque');

                $('#modalAcademico').modal('show');
            });

            // Cargar datos en #modalAcademico al hacer clic en el botón amarillo de editar
            $(document).on('click', '.btn-editar-registro[data-tipo="periodo"]', function() {
                const btn = $(this);
                const idLectivo = $('#select-lectivos-filtro').val();

                $('#hidden-lectivo-id').val(idLectivo);
                $('#edit-academico-id').val(btn.data('id'));
                $('#pe_nombre').val(btn.data('nombre'));
                $('#pe_abreviatura').val(btn.data('abreviatura'));
                $('#id_tipo_periodo').val(btn.data('tipo-periodo'));
                $('#pe_ponderacion').val(btn.data('ponderacion'));
                $('#pe_fecha_inicio').val(btn.data('inicio'));
                $('#pe_fecha_fin').val(btn.data('fin'));

                $('#modalAcademicoTitle').html('<strong>Editar Bloque Académico</strong>');
                $('#btnGuardarAcademico').text('Actualizar Bloque');
                $('#modalAcademico').modal('show');
            });

            // 1. Abrir modal limpio al hacer clic en "+ Nuevo Parcial"
            $(document).on('click', '#btn-nuevo-parcial', function() {
                const idAcademico = $('#select-academicos-filtro').val();
                const tipoPeriodo = $('#select-academicos-filtro option:selected').data('tipo') || 1;
                const formParcial = document.getElementById('form-parcial');
                if (formParcial) formParcial.reset();

                $('#hidden-academico-id').val(idAcademico);
                $('#edit-parcial-id').val('');
                $('#modalParcialTitle').html('<strong>Registrar Parcial de Evaluación</strong>');
                $('#btnGuardarParcial').text('Guardar Parcial');

                configurarCamposModalParcial(tipoPeriodo);
                $('#modalParcial').modal('show');
            });

            // 2. Cargar datos en #modalParcial al hacer clic en el botón amarillo de editar
            $(document).on('click', '.btn-editar-registro[data-tipo="parcial"]', function() {
                const btn = $(this);
                const idAcademico = $('#select-academicos-filtro').val();
                const tipoPeriodo = $('#select-academicos-filtro option:selected').data('tipo') || 1;

                $('#hidden-academico-id').val(idAcademico);
                $('#edit-parcial-id').val(btn.data('id'));
                $('#parcial_nombre').val(btn.data('nombre'));
                $('#parcial_peso_nota').val(btn.data('peso'));
                $('#parcial_fecha_inicio').val(btn.data('inicio'));
                $('#parcial_fecha_fin').val(btn.data('fin'));
                $('#parcial_fecha_cierre').val(btn.data('cierre'));
                $('#parcial_abreviatura').val(btn.data('abreviatura'));

                $('#modalParcialTitle').html('<strong>Editar Parcial de Evaluación</strong>');
                $('#btnGuardarParcial').text('Actualizar Parcial');

                configurarCamposModalParcial(tipoPeriodo);
                $('#modalParcial').modal('show');
            });

            // Hacer sortable la tabla del TAB 2 (Trimestres / Bimestres)
            $('#tbody-academicos').sortable({
                placeholder: 'ui-state-highlight',
                axis: 'y',
                cursor: 'move',
                helper: function(e, tr) {
                    const $originals = tr.children();
                    const $helper = tr.clone();
                    $helper.children().each(function(index) {
                        $(this).width($originals.eq(index).width());
                    });
                    return $helper;
                },
                update: function(event, ui) {
                    const ordenIds = [];

                    // Actualizar visualmente los números y recolectar los IDs en el nuevo orden
                    $('#tbody-academicos tr[data-id]').each(function(index) {
                        const nuevoOrden = index + 1;
                        $(this).find('.orden-visual').html(
                            `<i class="fa fa-bars text-muted" style="margin-right: 5px;"></i> ${nuevoOrden}`
                        );
                        $(this).find('.badge-orden').text(nuevoOrden);
                        $(this).find('.btn-editar-registro').data('orden', nuevoOrden);
                        ordenIds.push($(this).data('id'));
                    });

                    // Guardar nuevo orden en el servidor
                    fetch(`${base_url}/panel_periodos/reordenar-periodos`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                orden: ordenIds
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                const idLectivoActual = $('#select-lectivos-filtro').val();
                                if (idLectivoActual) cargarTablaAcademicos(idLectivoActual);
                            } else {
                                Swal.fire('Error', data.message ||
                                    'No se pudo actualizar el orden.', 'error');
                            }
                        })
                        .catch(err => {
                            console.error('Error al reordenar periodos:', err);
                            Swal.fire('Error', 'Error de conexión al guardar el orden.', 'error');
                        });
                }
            }).disableSelection();

            $('#tbody-parciales').sortable({
                placeholder: 'ui-state-highlight',
                axis: 'y',
                cursor: 'move',
                helper: function(e, tr) {
                    const $originals = tr.children();
                    const $helper = tr.clone();
                    $helper.children().each(function(index) {
                        $(this).width($originals.eq(index).width());
                    });
                    return $helper;
                },
                update: function() {
                    const ordenIds = [];
                    $('#tbody-parciales tr[data-id]').each(function(index) {
                        const nuevoOrden = index + 1;
                        $(this).find('.orden-visual').html(
                            `<i class="fa fa-bars text-muted" style="margin-right: 5px;"></i> ${nuevoOrden}`
                        );
                        ordenIds.push($(this).data('id'));
                    });

                    fetch(`${base_url}/panel_periodos/reordenar-parciales`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                orden: ordenIds
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (!data.success) {
                                Swal.fire('Error', data.message ||
                                    'No se pudo actualizar el orden.', 'error');
                            }
                        })
                        .catch(() => Swal.fire('Error', 'Error de conexión al guardar el orden.',
                            'error'));
                }
            }).disableSelection();
        });

        function cargarTiposPeriodo() {
            fetch(API_TIPOS_PERIODO)
                .then(res => res.json())
                .then(data => {
                    const selectTipo = document.getElementById('id_tipo_periodo');
                    if (!selectTipo) return;
                    let opciones = '<option value="">-- Seleccione --</option>';
                    data.forEach(tipo => {
                        opciones += `<option value="${tipo.id}">${tipo.nombre}</option>`;
                    });
                    selectTipo.innerHTML = opciones;
                })
                .catch(err => console.error('Error al cargar tipos de periodo:', err));
        }

        function cargarOfertasEducativas() {
            fetch(API_OFERTAS)
                .then(res => res.json())
                .then(data => {
                    const selectOferta = document.getElementById('lectivo_oferta_id');
                    if (!selectOferta) return;
                    let opciones = '<option value="">-- Seleccione una Oferta Educativa --</option>';
                    data.forEach(oferta => {
                        opciones += `<option value="${oferta.id}">${oferta.nombre}</option>`;
                    });
                    selectOferta.innerHTML = opciones;
                })
                .catch(err => console.error('Error al cargar ofertas educativas:', err));
        }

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
                                                data-oferta="${item.oferta_educativa_id || ''}"
                                                data-nombre="${item.nombre}"
                                                data-inicio="${item.fecha_inicio}"
                                                data-fin="${item.fecha_fin}"
                                                data-estado="${item.estado}"
                                                data-insumos-asig="${item.pe_insumos_por_asignatura || 0}"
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

        // ==========================================
        // 3. CAMBIO DE AÑO LECTIVO EN PESTAÑA 2
        // ==========================================
        function alCambiarLectivo(idLectivo) {
            const btnNuevo = $('#btn-nuevo-academico');
            const tbody = $('#tbody-academicos');
            const selectParciales = $('#select-academicos-filtro');

            if (!idLectivo || idLectivo === '') {
                btnNuevo.prop('disabled', true);
                tbody.html(`
                    <tr>
                        <td colspan="6" class="text-center text-muted" style="padding: 20px; color: #999;">
                            Selecciona un año lectivo en el filtro superior.
                        </td>
                    </tr>
                `);
                if (selectParciales.length) {
                    selectParciales.html('<option value="">-- Seleccione un Bloque Académico --</option>');
                }
                return;
            }

            btnNuevo.prop('disabled', false);
            cargarTablaAcademicos(idLectivo);
        }

        // ==========================================
        // 4. CARGAR TABLA TRIMESTRES / BIMESTRES
        // ==========================================
        function cargarTablaAcademicos(idLectivo) {
            const tbody = document.getElementById('tbody-academicos');
            const selectParciales = document.getElementById('select-academicos-filtro');

            if (tbody) {
                tbody.innerHTML =
                    `<tr><td colspan="6" class="text-center text-muted" style="padding: 20px;"><i class="fa fa-spinner fa-spin"></i> Cargando bloques académicos...</td></tr>`;
            }

            fetch(`${API_PERIODOS}/${idLectivo}`)
                .then(res => {
                    if (!res.ok) throw new Error('Error al obtener periodos académicos');
                    return res.json();
                })
                .then(data => {
                    if (!tbody) return;

                    if (data.length === 0) {
                        tbody.innerHTML =
                            `<tr><td colspan="6" class="text-center text-muted" style="padding: 20px;">No hay trimestres o bimestres registrados para este año lectivo.</td></tr>`;
                        if (selectParciales) {
                            selectParciales.innerHTML =
                                '<option value="">-- Seleccione un Bloque Académico --</option>';
                        }
                        return;
                    }

                    let htmlFilas = '';
                    let htmlOpciones = '<option value="">-- Seleccione un Bloque Académico --</option>';

                    data.forEach((item, index) => {
                        htmlFilas += `
                            <tr data-id="${item.id}" style="cursor: move;">
                                <td class="orden-visual"><i class="fa fa-bars text-muted" style="margin-right: 5px;"></i> ${index + 1}</td>
                                <td style="font-weight: bold;">${item.nombre} <small class="text-muted">(${item.abreviatura})</small></td>
                                <td><span class="label label-info">${item.tipo_nombre || 'Ordinario'}</span></td>
                                <td class="text-center"><span class="badge bg-blue badge-orden">${item.orden}</span></td>
                                <td>${item.fecha_inicio} al ${item.fecha_fin}</td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-xs btn-warning btn-editar-registro" 
                                                data-id="${item.id}" 
                                                data-tipo="periodo"
                                                data-tipo-periodo="${item.id_tipo_periodo}"
                                                data-nombre="${item.nombre}"
                                                data-abreviatura="${item.abreviatura}"
                                                data-ponderacion="${item.ponderacion}"
                                                data-orden="${item.orden}"
                                                data-inicio="${item.fecha_inicio}"
                                                data-fin="${item.fecha_fin}"
                                                title="Editar">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-danger btn-eliminar-registro" 
                                                data-url="${API_ELIMINAR_PERIODO}/${item.id}" 
                                                data-id="${item.id}" 
                                                data-tipo="periodo" 
                                                title="Eliminar">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        `;

                        htmlOpciones +=
                            `<option value="${item.id}" data-tipo="${item.id_tipo_periodo}">${item.nombre}</option>`;
                    });

                    tbody.innerHTML = htmlFilas;
                    if (selectParciales) {
                        selectParciales.innerHTML = htmlOpciones;
                    }
                })
                .catch(err => {
                    console.error("Error al cargar bloques académicos:", err);
                    if (tbody) {
                        tbody.innerHTML =
                            `<tr><td colspan="6" class="text-center text-danger" style="padding: 20px;">Error al cargar los trimestres / bimestres.</td></tr>`;
                    }
                });
        }

        function configurarCamposModalParcial(tipoPeriodo) {
            const grupoPeso = $('#grupo_peso_nota');
            const inputPeso = $('#parcial_peso_nota');

            if (String(tipoPeriodo) === '2') { // SUPLETORIO
                grupoPeso.hide();
                inputPeso.prop('required', false).val(0);
            } else {
                grupoPeso.show();
                inputPeso.prop('required', true);
            }
        }

        function alCambiarAcademico(idAcademico) {
            const btnNuevo = $('#btn-nuevo-parcial');
            const tbody = $('#tbody-parciales');

            if (!idAcademico || idAcademico === '') {
                btnNuevo.prop('disabled', true);
                tbody.html(`
                    <tr>
                        <td colspan="6" class="text-center text-muted" style="padding: 20px; color: #999;">
                            Selecciona un bloque académico en el filtro superior.
                        </td>
                    </tr>
                `);
                return;
            }

            btnNuevo.prop('disabled', false);
            cargarTablaParciales(idAcademico);
        }

        // Función onsubmit="guardarAcademico(event)" definida en tu modalPeriodo.php
        function guardarAcademico(event) {
            event.preventDefault();
            const form = document.getElementById('form-academico');
            const btnSubmit = form.querySelector('button[type="submit"]');
            const formData = new FormData(form);

            // Evitar doble envío
            if (btnSubmit) btnSubmit.disabled = true;

            fetch(API_GUARDAR_PERIODO, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(async res => {
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data) {
                        throw new Error(data?.message || `Error HTTP ${res.status}`);
                    }
                    return data;
                })
                .then(data => {
                    if (data.success || data.ok) {
                        $('#modalAcademico').modal('hide');
                        form.reset();

                        const inputId = form.querySelector('input[type="hidden"][name*="id"]');
                        if (inputId) inputId.value = '';

                        Swal.fire('¡Completado!', data.message || data.mensaje, 'success');

                        const idLectivoActual = $('#select-lectivos-filtro').val();
                        if (idLectivoActual) cargarTablaAcademicos(idLectivoActual);
                    } else {
                        const detalleErrores = data.errors ?
                            Object.values(data.errors).join('<br>') :
                            (data.message || data.mensaje || 'No se pudo guardar el bloque.');

                        Swal.fire({
                            icon: 'warning',
                            title: 'Atención',
                            html: detalleErrores
                        });
                    }
                })
                .catch(err => {
                    console.error('Error en guardarAcademico:', err);
                    Swal.fire('Error', err.message || 'Ocurrió un problema de conexión con el servidor.', 'error');
                })
                .finally(() => {
                    if (btnSubmit) btnSubmit.disabled = false;
                });
        }

        // Renderizar filas en #tbody-parciales
        function cargarTablaParciales(idAcademico) {
            const tbody = document.getElementById('tbody-parciales');
            if (tbody) {
                tbody.innerHTML =
                    `<tr><td colspan="6" class="text-center text-muted" style="padding: 20px;"><i class="fa fa-spinner fa-spin"></i> Cargando parciales...</td></tr>`;
            }

            fetch(`${API_PARCIALES}/${idAcademico}`)
                .then(res => {
                    if (!res.ok) throw new Error('Error al obtener parciales');
                    return res.json();
                })
                .then(data => {
                    if (!tbody) return;

                    if (data.length === 0) {
                        tbody.innerHTML =
                            `<tr><td colspan="6" class="text-center text-muted" style="padding: 20px;">No hay parciales registrados para este bloque académico.</td></tr>`;
                        return;
                    }

                    let htmlFilas = '';
                    data.forEach((item, index) => {
                        const peso = Number(item.peso_nota);
                        const pesoTexto = peso > 0 ? `${peso < 1 ? peso * 100 : peso}%` : '-';

                        htmlFilas += `
                        <tr data-id="${item.id}" style="cursor: move;">
                            <td class="orden-visual"><i class="fa fa-bars text-muted" style="margin-right: 5px;"></i> ${index + 1}</td>
                            <td style="font-weight: bold;">${item.nombre}</td>
                            <td class="text-center"><span class="badge bg-green">${pesoTexto}</span></td>
                            <td>${item.fecha_inicio || '-'} al ${item.fecha_fin || '-'}</td>
                            <td><span class="text-danger"><i class="fa fa-clock-o"></i> ${item.fecha_cierre_notas || 'Sin definir'}</span></td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-xs btn-warning btn-editar-registro" 
                                            data-id="${item.id}" 
                                            data-tipo="parcial"
                                            data-nombre="${item.nombre}"
                                            data-abreviatura="${item.abreviatura || ''}"
                                            data-peso="${item.peso_nota || ''}"
                                            data-inicio="${item.fecha_inicio || ''}"
                                            data-fin="${item.fecha_fin || ''}"
                                            data-cierre="${item.fecha_cierre_notas || ''}"
                                            title="Editar">
                                        <i class="fa fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-danger btn-eliminar-registro" 
                                            data-url="${API_ELIMINAR_PARCIAL}/${item.id}" 
                                            data-id="${item.id}" 
                                            data-tipo="parcial" 
                                            title="Eliminar">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        `;
                    });

                    tbody.innerHTML = htmlFilas;
                })
                .catch(err => {
                    console.error("Error al cargar parciales:", err);
                    if (tbody) {
                        tbody.innerHTML =
                            `<tr><td colspan="6" class="text-center text-danger" style="padding: 20px;">Error al cargar los parciales del bloque académico.</td></tr>`;
                    }
                });
        }

        // Función onsubmit="guardarParcial(event)" de tu modalParciales.view.php
        function guardarParcial(event) {
            event.preventDefault();
            const form = document.getElementById('form-parcial');
            const formData = new FormData(form);

            fetch(API_GUARDAR_PARCIAL, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        $('#modalParcial').modal('hide');
                        form.reset();
                        Swal.fire('¡Completado!', data.message, 'success');

                        const idAcademicoActual = $('#select-academicos-filtro').val();
                        if (idAcademicoActual) cargarTablaParciales(idAcademicoActual);
                    } else {
                        Swal.fire('Atención', data.message || 'No se pudo guardar el parcial.', 'warning');
                    }
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire('Error', 'Ocurrió un problema de conexión con el servidor.', 'error');
                });
        }
    </script>
@endsection
