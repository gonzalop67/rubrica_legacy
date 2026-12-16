<?php

use App\Controllers\Admin\AporteParaleloCierreController;
use App\Controllers\Admin\AreaController;
use App\Controllers\Admin\AsignaturaController;
use App\Controllers\Admin\AsignaturaCursoController;
use App\Controllers\Admin\AsociarCursoSuperiorController;
use App\Controllers\Admin\CursoController;
use App\Controllers\Admin\DefinicionesController;
use App\Controllers\Admin\EscalaController;
use App\Controllers\Admin\EspecialidadController;
use App\Controllers\Admin\InstitucionController;
use App\Controllers\Admin\MallaController;
use App\Controllers\Admin\MatriculacionController;
use App\Controllers\Admin\MenuController;
use App\Controllers\Admin\NivelEducacionController;
use App\Controllers\Admin\OfertasEducativasController;
use App\Controllers\Admin\ParaleloController;
use App\Controllers\Admin\ParaleloInspectorController;
use App\Controllers\Admin\ParaleloTutorController;
use App\Controllers\Admin\PermisoController;
use App\Controllers\Admin\PromocionParaleloController;
use App\Controllers\Admin\RolController;
use App\Controllers\Admin\SubnivelEducacionController;
use App\Controllers\Admin\TareaController;
use App\Controllers\Admin\TipoAporteController;
use App\Controllers\Admin\TipoPeriodoController;
use App\Controllers\Admin\UserController;
use App\Controllers\LoginController;
use Core\Route;

require_once RAIZ_PROYECTO . '/Core/middlewares.php';

// =========================================================================
// 1. RUTAS PÚBLICAS / AUTENTICACIÓN
// =========================================================================
// IMPORTANTE: Mientras sigas usando el login antiguo de legacy/index.php,
// mantén comentada la ruta '/' para que el Router caiga en legacy/index.php.
// Cuando quieras activar el login moderno, simplemente descoméntala:
// Route::get('/', [LoginController::class, 'showLoginForm']);

Route::post('auth/login', [LoginController::class, 'login']);
Route::get('auth/logout', [LoginController::class, 'logout']);

// =========================================================================
// 2. MÓDULOS PROTEGIDOS (Todos comparten $authMiddleware automáticamente)
// =========================================================================
Route::group(['middleware' => [$authMiddleware, $permissionMiddleware]], function () {

    // --- Módulo de Permisos ---
    Route::group(['prefix' => 'permisos'], function () {
        Route::get('/', [PermisoController::class, 'index']);
        Route::get('create', [PermisoController::class, 'create']);
        Route::post('/', [PermisoController::class, 'store']);
        Route::get('wastebasket', [PermisoController::class, 'wastebasket']);
        Route::get(':id/edit', [PermisoController::class, 'edit']);
        Route::post(':id/update', [PermisoController::class, 'update']);
        Route::post(':id/delete', [PermisoController::class, 'delete']);
        Route::post(':id/restore', [PermisoController::class, 'restore']);
        Route::post(':id/destroy', [PermisoController::class, 'destroy']);
    });

    // --- Módulo de Roles ---
    Route::group(['prefix' => 'roles'], function () {
        Route::get('/', [RolController::class, 'index']);
        Route::get('create', [RolController::class, 'create']);
        Route::post('/', [RolController::class, 'store']);
        Route::get('wastebasket', [RolController::class, 'wastebasket']);
        Route::get(':id/edit', [RolController::class, 'edit']);
        Route::post(':id/update', [RolController::class, 'update']);
        Route::post(':id/delete', [RolController::class, 'delete']);
        Route::post(':id/restore', [RolController::class, 'restore']);
        Route::post(':id/destroy', [RolController::class, 'destroy']);
        Route::get(':id/permisos', [RolController::class, 'permissions']);
        Route::post(':id/permisos', [RolController::class, 'savePermissions']);
    });

    // --- Módulo de Menús ---
    Route::group(['prefix' => 'menus'], function () {
        Route::get('/', [MenuController::class, 'index']);
        Route::post('get_menu_ajax', [MenuController::class, 'get_menu_ajax']);
        Route::post('guardar-orden', [MenuController::class, 'guardarOrden']);
        Route::get(':id/edit', [MenuController::class, 'edit']);
        Route::post('/', [MenuController::class, 'store']);
        Route::post(':id/update', [MenuController::class, 'update']);
        Route::post(':id/delete', [MenuController::class, 'destroy']);
    });

    // --- Módulo de Tareas (Por Hacer) ---
    Route::group(['prefix' => 'tareas'], function () {
        Route::get('/', [TareaController::class, 'index']);
        Route::get('create', [TareaController::class, 'create']);
        Route::post('/', [TareaController::class, 'store']);
        Route::get('wastebasket', [TareaController::class, 'wastebasket']);
        Route::get(':id/edit', [TareaController::class, 'edit']);
        Route::post(':id/update', [TareaController::class, 'update']);
        Route::post(':id/check', [TareaController::class, 'check']);
        Route::post(':id/delete', [TareaController::class, 'delete']);
        Route::post(':id/restore', [TareaController::class, 'restore']);
        Route::post(':id/destroy', [TareaController::class, 'destroy']);
    });

    // --- Módulo de Usuarios ---
    Route::group(['prefix' => 'usuarios'], function () {
        Route::get('/', [UserController::class, 'index']);
        Route::get('create', [UserController::class, 'create']);
        Route::get('wastebasket', [UserController::class, 'wastebasket']);
        Route::post('/', [UserController::class, 'store']);
        Route::get(':id/edit', [UserController::class, 'edit']);
        Route::post(':id/update', [UserController::class, 'update']);
        Route::post(':id/delete', [UserController::class, 'delete']);
        Route::post(':id/restore', [UserController::class, 'restore']);
        Route::post(':id/destroy', [UserController::class, 'destroy']);
    });

    // --- Módulo Datos de la Institución ---
    Route::group(['prefix' => 'institucion'], function () {
        Route::get('/', [InstitucionController::class, 'index']);
        Route::post('update', [InstitucionController::class, 'update']);
    });

    // --- Módulo Ofertas Educativas ---
    Route::group(['prefix' => 'ofertas_educativas'], function () {
        Route::get('/', [OfertasEducativasController::class, 'index']);
        Route::get('create', [OfertasEducativasController::class, 'create']);
        Route::get('wastebasket', [OfertasEducativasController::class, 'wastebasket']);
        Route::post('/', [OfertasEducativasController::class, 'store']);
        Route::get(':id/edit', [OfertasEducativasController::class, 'edit']);
        Route::post(':id/update', [OfertasEducativasController::class, 'update']);
        Route::post(':id/delete', [OfertasEducativasController::class, 'delete']);
        Route::post(':id/restore', [OfertasEducativasController::class, 'restore']);
        Route::post(':id/destroy', [OfertasEducativasController::class, 'destroy']);
    });

    // --- Módulo Niveles de Educación ---
    Route::group(['prefix' => 'niveles_educacion'], function () {
        Route::get('/', [NivelEducacionController::class, 'index']);
        Route::get('create', [NivelEducacionController::class, 'create']);
        Route::get('wastebasket', [NivelEducacionController::class, 'wastebasket']);
        Route::post('/', [NivelEducacionController::class, 'store']);
        Route::get(':id/edit', [NivelEducacionController::class, 'edit']);
        Route::post(':id/update', [NivelEducacionController::class, 'update']);
        Route::post(':id/delete', [NivelEducacionController::class, 'delete']);
        Route::post(':id/restore', [NivelEducacionController::class, 'restore']);
        Route::post(':id/destroy', [NivelEducacionController::class, 'destroy']);
    });

    // --- Módulo Subniveles de Educación ---
    Route::group(['prefix' => 'subniveles_educacion'], function () {
        Route::get('/', [SubnivelEducacionController::class, 'index']);
        Route::get('create', [SubnivelEducacionController::class, 'create']);
        Route::get('wastebasket', [SubnivelEducacionController::class, 'wastebasket']);
        Route::post('/', [SubnivelEducacionController::class, 'store']);
        Route::get(':id/edit', [SubnivelEducacionController::class, 'edit']);
        Route::post(':id/update', [SubnivelEducacionController::class, 'update']);
        Route::post(':id/delete', [SubnivelEducacionController::class, 'delete']);
        Route::post(':id/restore', [SubnivelEducacionController::class, 'restore']);
        Route::post(':id/destroy', [SubnivelEducacionController::class, 'destroy']);
    });

    // --- Módulo Tipos de Periodos ---
    Route::group(['prefix' => 'tipos_periodo'], function () {
        Route::get('/', [TipoPeriodoController::class, 'index']);
        Route::get('create', [TipoPeriodoController::class, 'create']);
        Route::get('wastebasket', [TipoPeriodoController::class, 'wastebasket']);
        Route::post('/', [TipoPeriodoController::class, 'store']);
        Route::get(':id/edit', [TipoPeriodoController::class, 'edit']);
        Route::post(':id/update', [TipoPeriodoController::class, 'update']);
        Route::post(':id/delete', [TipoPeriodoController::class, 'delete']);
        Route::post(':id/restore', [TipoPeriodoController::class, 'restore']);
        Route::post(':id/destroy', [TipoPeriodoController::class, 'destroy']);
    });

    // --- Módulo Tipos de Aporte ---
    Route::group(['prefix' => 'tipos_aporte'], function () {
        Route::get('/', [TipoAporteController::class, 'index']);
        Route::get('create', [TipoAporteController::class, 'create']);
        Route::get('wastebasket', [TipoAporteController::class, 'wastebasket']);
        Route::post('/', [TipoAporteController::class, 'store']);
        Route::get(':id/edit', [TipoAporteController::class, 'edit']);
        Route::post(':id/update', [TipoAporteController::class, 'update']);
        Route::post(':id/delete', [TipoAporteController::class, 'delete']);
        Route::post(':id/restore', [TipoAporteController::class, 'restore']);
        Route::post(':id/destroy', [TipoAporteController::class, 'destroy']);
    });

    // -- Estructura Académica Institucional --
    Route::group(['prefix' => 'panel_periodos'], function () {
        Route::get('/', [DefinicionesController::class, 'index']);

        // Pestaña 1: Subniveles y Años Lectivos
        Route::get('api/subniveles', [DefinicionesController::class, 'getSubniveles']);
        Route::get('api/ofertas', [DefinicionesController::class, 'getOfertasEducativas']);
        Route::get('api/lectivos/:id', [DefinicionesController::class, 'getLectivosPorSubnivel']);
        Route::post('guardar-lectivo', [DefinicionesController::class, 'storeLectivo']);
        Route::post('eliminar-lectivo/:id', [DefinicionesController::class, 'eliminarLectivo']);

        // Pestaña 2: Trimestres / Bimestres (Periodos de Evaluación)
        Route::get('api/tipos-periodo', [DefinicionesController::class, 'getTiposPeriodo']);
        Route::get('api/periodos/:id', [DefinicionesController::class, 'getPeriodosPorLectivo']);
        Route::post('guardar-periodo', [DefinicionesController::class, 'storeOrUpdatePeriodo']);
        Route::post('eliminar-periodo/:id', [DefinicionesController::class, 'eliminarPeriodo']);

        // Pestaña 3: Parciales y Bloques (Aportes de Evaluación)
        Route::get('api/tipos-aporte', [DefinicionesController::class, 'getTiposAporte']);
        Route::get('api/parciales/:id', [DefinicionesController::class, 'getParcialesPorPeriodo']);
        Route::post('guardar-parcial', [DefinicionesController::class, 'storeOrUpdateParcial']);
        Route::post('eliminar-parcial/:id', [DefinicionesController::class, 'eliminarParcial']);
    });

    // -- Módulo Áreas del Conocimiento
    Route::group(['prefix' => 'areas'], function () {
        Route::get('/', [AreaController::class, 'index']);
        Route::get('create', [AreaController::class, 'create']);
        Route::get('wastebasket', [AreaController::class, 'wastebasket']);
        Route::post('/', [AreaController::class, 'store']);
        Route::get(':id/edit', [AreaController::class, 'edit']);
        Route::post(':id/update', [AreaController::class, 'update']);
        Route::post(':id/delete', [AreaController::class, 'delete']);
        Route::post(':id/restore', [AreaController::class, 'restore']);
        Route::post(':id/destroy', [AreaController::class, 'destroy']);
    });

    // --- Módulo Asignaturas ---
    Route::group(['prefix' => 'gestion-asignaturas'], function () {
        Route::get('/', [AsignaturaController::class, 'index']);
        Route::post('/', [AsignaturaController::class, 'store']);
        Route::post(':id/update', [AsignaturaController::class, 'update']);
        Route::post(':id/delete', [AsignaturaController::class, 'destroy']);
    });

    // --- Módulo Especialidades ---
    Route::group(['prefix' => 'gestion-especialidades'], function () {
        Route::get('/', [EspecialidadController::class, 'index']);
        Route::post('/', [EspecialidadController::class, 'store']);
        Route::post(':id/update', [EspecialidadController::class, 'update']);
        Route::post(':id/delete', [EspecialidadController::class, 'destroy']);
    });

    // --- Módulo Cursos ---
    Route::group(['prefix' => 'gestion-cursos'], function () {
        Route::get('/', [CursoController::class, 'index']);
        Route::post('/', [CursoController::class, 'store']);
        Route::post('reordenar', [CursoController::class, 'reordenar']);
        Route::post(':id/update', [CursoController::class, 'update']);
        Route::post(':id/delete', [CursoController::class, 'destroy']);
    });

    // --- Módulo Paralelos ---
    Route::group(['prefix' => 'gestion-paralelos'], function () {
        Route::get('/', [ParaleloController::class, 'index']);
        Route::post('/', [ParaleloController::class, 'store']);
        Route::post('reordenar', [ParaleloController::class, 'reordenar']);
        Route::post(':id/update', [ParaleloController::class, 'update']);
        Route::post(':id/delete', [ParaleloController::class, 'destroy']);
    });

    // --- Módulo Malla Curricular ---
    Route::group(['prefix' => 'gestion-mallas'], function () {
        Route::get('/', [MallaController::class, 'index']);
        Route::post('listar', [MallaController::class, 'listar']);
        Route::post('asignaturas', [MallaController::class, 'asignaturasPorCurso']);
        Route::post('/', [MallaController::class, 'store']);
        Route::get(':id/edit', [MallaController::class, 'show']);
        Route::post(':id/update', [MallaController::class, 'update']);
        Route::post(':id/delete', [MallaController::class, 'destroy']);
    });

    // --- Módulo Escala de Calificaciones ---
    Route::group(['prefix' => 'gestion-escalas'], function () {
        Route::get('/', [EscalaController::class, 'index']);
        Route::get(':id/detalles', [EscalaController::class, 'listarDetalles']);
        Route::post('cabecera', [EscalaController::class, 'storeCabecera']);
        Route::post('cabecera/:id/update', [EscalaController::class, 'updateCabecera']);
        Route::post('cabecera/:id/delete', [EscalaController::class, 'destroyCabecera']);
        Route::post('detalle', [EscalaController::class, 'storeDetalle']);
        Route::post('detalle/:id/update', [EscalaController::class, 'updateDetalle']);
        Route::post('detalle/:id/delete', [EscalaController::class, 'destroyDetalle']);
    });

    // --- Módulo Asociar Asignaturas con Cursos ---
    Route::group(['prefix' => 'asignaturas-cursos'], function () {
        Route::get('/', [AsignaturaCursoController::class, 'index']);
        Route::get('curso/:id', [AsignaturaCursoController::class, 'listarPorCurso']);
        Route::post('store', [AsignaturaCursoController::class, 'store']);
        Route::post('clonar', [AsignaturaCursoController::class, 'clonar']); // <-- Nueva ruta
        Route::post(':id/delete', [AsignaturaCursoController::class, 'destroy']);
        Route::post('reordenar', [AsignaturaCursoController::class, 'reordenar']);
    });

    // --- Módulo Asociar Cursos Superiores ---
    Route::group(['prefix' => 'asociar-curso-superior'], function () {
        Route::get('/', [AsociarCursoSuperiorController::class, 'index']);
        Route::get('listar', [AsociarCursoSuperiorController::class, 'listar']);
        Route::post('store', [AsociarCursoSuperiorController::class, 'store']);
        Route::post('clonar', [AsociarCursoSuperiorController::class, 'clonar']);
        Route::post(':id/delete', [AsociarCursoSuperiorController::class, 'destroy']);
    });

    // --- Módulo Asociar Paralelos con Inspectores ---
    Route::group(['prefix' => 'paralelos-inspectores'], function () {
        Route::get('/', [ParaleloInspectorController::class, 'index']);
        Route::get('listar', [ParaleloInspectorController::class, 'listar']);
        Route::post('store', [ParaleloInspectorController::class, 'store']);
        Route::post(':id/delete', [ParaleloInspectorController::class, 'destroy']);
    });

    // --- Módulo Asociar Paralelos con Tutores ---
    Route::group(['prefix' => 'paralelos-tutores'], function () {
        Route::get('/', [ParaleloTutorController::class, 'index']);
        Route::get('listar', [ParaleloTutorController::class, 'listar']);
        Route::post('store', [ParaleloTutorController::class, 'store']);
        Route::post(':id/delete', [ParaleloTutorController::class, 'destroy']);
    });

    // --- Módulo Asociar Paralelos para Promoción Automática ---
    Route::group(['prefix' => 'promocion-paralelos'], function () {
        Route::get('/', [PromocionParaleloController::class, 'index']);
        Route::get('listar', [PromocionParaleloController::class, 'listar']);
        Route::post('store', [PromocionParaleloController::class, 'store']);
        Route::post(':id/delete', [PromocionParaleloController::class, 'destroy']);
    });

    // --- Módulo Abrir / Cerrar Periodos de Evaluación ---
    Route::group(['prefix' => 'cierres-periodos'], function () {
        Route::get('/', [AporteParaleloCierreController::class, 'index']);
        Route::post('listar', [AporteParaleloCierreController::class, 'listar']);
        Route::post('actualizar', [AporteParaleloCierreController::class, 'actualizar']);
        Route::post('procesar-masivo', [AporteParaleloCierreController::class, 'procesarMasivo']);
    });

    // --- Módulo de Matriculación ---
    Route::group(['prefix' => 'gestion-matriculacion'], function () {
        Route::get('/', [MatriculacionController::class, 'index']);
        
        // Consultas dinámicas por paralelo y validaciones
        Route::post('listar', [MatriculacionController::class, 'listarPorParalelo']);
        Route::post('desmatriculados', [MatriculacionController::class, 'listarDesmatriculados']);
        Route::post('verificar-cedula', [MatriculacionController::class, 'verificarCedula']);

        // CRUD Estudiante en Matriculación
        Route::post('store', [MatriculacionController::class, 'store']);
        Route::get(':id/edit', [MatriculacionController::class, 'edit']);
        Route::post(':id/update', [MatriculacionController::class, 'update']);
        Route::post(':id/quitar', [MatriculacionController::class, 'quitar']);
        Route::post(':id/reintegrar', [MatriculacionController::class, 'reintegrar']);
        Route::post(':id/destroy', [MatriculacionController::class, 'destroy']);
        Route::post(':id/estado-retirado', [MatriculacionController::class, 'cambiarEstadoRetirado']);

        // Representante (si lo sigues usando desde este modal)
        Route::get(':id/representante', [MatriculacionController::class, 'obtenerRepresentante']);
        Route::post('representante/update', [MatriculacionController::class, 'actualizarRepresentante']);

        // Histórico y Estudiantes Antiguos
        Route::post('buscar-antiguos', [MatriculacionController::class, 'buscarAntiguos']);
        Route::post('historial', [MatriculacionController::class, 'historial']);
        Route::post('matricular-antiguo', [MatriculacionController::class, 'matricularAntiguo']);

        // Reporte Certificado
        Route::post('certificado', [MatriculacionController::class, 'certificado']);
    });
});

// Ejecutar el despachador (si ninguna ruta coincide, pasará automáticamente a /legacy)
Route::dispatch();
