<?php

use App\Controllers\Admin\AporteParaleloCierreController;
use App\Controllers\Admin\AreaController;
use App\Controllers\Admin\AsignaturaController;
use App\Controllers\Admin\AsignaturaCursoController;
use App\Controllers\Admin\AsociarCursoSuperiorController;
use App\Controllers\Admin\CursoController;
use App\Controllers\Admin\DefinicionesController;
use App\Controllers\Admin\DistributivoController;
use App\Controllers\Admin\EscalaController;
use App\Controllers\Admin\EspecialidadController;
use App\Controllers\Admin\ExportarCsvController;
use App\Controllers\Admin\HorarioDefController;
use App\Controllers\Admin\InstitucionController;
use App\Controllers\Admin\MallaController;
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
use App\Controllers\Autoridad\AutorizarController;
use App\Controllers\Autoridad\HorarioClasesController;
use App\Controllers\Autoridad\HorarioSemanalController;
use App\Controllers\Autoridad\InasistenciaController;
use App\Controllers\Autoridad\ListaDocentesController;
use App\Controllers\Autoridad\ReporteAnualAutoridadController;
use App\Controllers\Autoridad\ReporteParcialAutoridadController;
use App\Controllers\Autoridad\ReporteSubPeriodoAutoridadController;
use App\Controllers\Docente\AsistenciaDocenteController;
use App\Controllers\Docente\CalificacionController;
use App\Controllers\Docente\DocenteInsumosController;
use App\Controllers\Docente\HorarioDocenteController;
use App\Controllers\LoginController;
use App\Controllers\MensajeController;
use App\Controllers\PerfilController;
use App\Controllers\Reportes\InformeAnualController;
use App\Controllers\Reportes\InformeParcialController;
use App\Controllers\Reportes\InformeSubperiodoController;
use App\Controllers\Reportes\ReporteAnualController;
use App\Controllers\Reportes\ReporteAsignaturaController;
use App\Controllers\Reportes\ReporteCuadroFinalController;
use App\Controllers\Reportes\ReporteParcialController;
use App\Controllers\Reportes\ReporteSubperiodoController;
use App\Controllers\Secretaria\LibretacionController;
use App\Controllers\Secretaria\MatriculacionController;
use App\Controllers\Secretaria\PromocionController;
use App\Controllers\Secretaria\ReporteMatriculadosController;

use Core\Route;

require_once RAIZ_PROYECTO . '/Core/middlewares.php';

// =========================================================================
// 1. RUTAS PÚBLICAS / AUTENTICACIÓN
// =========================================================================
// Route::get('/', [LoginController::class, 'showLoginForm']);
Route::post('auth/login', [LoginController::class, 'login']);
Route::get('auth/logout', [LoginController::class, 'logout']);

// =========================================================================
// 1.5. RUTAS DE CUENTA PERSONAL (Solo requieren sesión iniciada, sin menú)
// =========================================================================
Route::group(['middleware' => [$authMiddleware]], function () {
    Route::group(['prefix' => 'mi-perfil'], function () {
        Route::get('/', [PerfilController::class, 'index']);
        Route::post('actualizar-datos', [PerfilController::class, 'updateDatos']);
        Route::post('actualizar-clave', [PerfilController::class, 'updatePassword']);
    });

    Route::group(['prefix' => 'mensajes'], function () {
        Route::get('/', [MensajeController::class, 'index']);
        Route::post('conversacion', [MensajeController::class, 'listarConversacion']);
        Route::post('enviar', [MensajeController::class, 'enviar']);
        Route::post('navbar', [MensajeController::class, 'navbarMessages']);
    });
});

// =========================================================================
// 2. SISTEMA PROTEGIDO (Valida Sesión + Menú asignado en sw_menu_perfil)
// =========================================================================
Route::group(['middleware' => [$authMiddleware, $permissionMiddleware]], function () use ($soloPerfil) {

    // ---------------------------------------------------------------------
    // A. MÓDULOS TRANSVERSALES (Cualquier perfil que tenga el menú asignado)
    // ---------------------------------------------------------------------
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

    Route::group(['prefix' => 'reporte-parciales'], function () {
        Route::get('/', [ReporteParcialController::class, 'index']);
        Route::post('aportes', [ReporteParcialController::class, 'listarAportes']);
        Route::post('excel', [ReporteParcialController::class, 'generarExcel']);
    });

    Route::group(['prefix' => 'reporte-subperiodos'], function () {
        Route::get('/', [ReporteSubperiodoController::class, 'index']);
        Route::post('excel', [ReporteSubperiodoController::class, 'generarExcel']);
    });

    Route::group(['prefix' => 'reporte-anual'], function () {
        Route::get('/', [ReporteAnualController::class, 'index']);
        Route::post('excel', [ReporteAnualController::class, 'generarExcel']);
    });

    Route::group(['prefix' => 'reporte-cuadro-final'], function () {
        Route::get('/', [ReporteCuadroFinalController::class, 'index']);
        Route::post('excel', [ReporteCuadroFinalController::class, 'generarExcel']);
    });

    Route::group(['prefix' => 'reporte-asignaturas'], function () {
        Route::get('/', [ReporteAsignaturaController::class, 'index']);
        Route::post('asignaturas', [ReporteAsignaturaController::class, 'listarAsignaturas']);
        Route::post('tabla', [ReporteAsignaturaController::class, 'obtenerTabla']);
        Route::get('excel', [ReporteAsignaturaController::class, 'exportarExcel']);
    });

    Route::group(['prefix' => 'gestion-mallas'], function () {
        Route::get('/', [MallaController::class, 'index']);
        Route::post('listar', [MallaController::class, 'listar']);
        Route::post('asignaturas', [MallaController::class, 'asignaturasPorCurso']);
        Route::post('/', [MallaController::class, 'store']);
        Route::get(':id/edit', [MallaController::class, 'show']);
        Route::post(':id/update', [MallaController::class, 'update']);
        Route::post(':id/delete', [MallaController::class, 'destroy']);
    });

    Route::group(['prefix' => 'gestionar-distributivo'], function () {
        Route::get('/', [DistributivoController::class, 'index']);
        Route::post('asignaturas-por-paralelo', [DistributivoController::class, 'asignaturasPorParalelo']);
        Route::post('listar', [DistributivoController::class, 'listar']);
        Route::post('/', [DistributivoController::class, 'store']);
        Route::post(':id/delete', [DistributivoController::class, 'destroy']);
    });

    Route::group(['prefix' => 'definir-horarios'], function () {
        Route::get('/', [HorarioDefController::class, 'index']);
        Route::post('paginar', [HorarioDefController::class, 'paginar']);
        Route::get(':id/edit', [HorarioDefController::class, 'show']);
        Route::post('/', [HorarioDefController::class, 'store']);
        Route::post(':id/update', [HorarioDefController::class, 'update']);
        Route::post(':id/delete', [HorarioDefController::class, 'destroy']);
    });

    Route::group(['prefix' => 'lista-docentes'], function () {
        Route::get('/', [ListaDocentesController::class, 'index']);
        Route::post('listar', [ListaDocentesController::class, 'listarPorParalelo']);
    });

    Route::group(['prefix' => 'horarios-clase'], function () {
        Route::get('/', [HorarioClasesController::class, 'index']);
        Route::post('consultar', [HorarioClasesController::class, 'consultar']);
    });

    // ---------------------------------------------------------------------
    // B. PERFIL: ADMINISTRADOR (Seguridad, Estructura Académica y Mallas)
    // ---------------------------------------------------------------------
    Route::group(['middleware' => [$soloPerfil('Administrador')]], function () {

        // Seguridad y Menús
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

        Route::group(['prefix' => 'menus'], function () {
            Route::get('/', [MenuController::class, 'index']);
            Route::post('get_menu_ajax', [MenuController::class, 'get_menu_ajax']);
            Route::post('guardar-orden', [MenuController::class, 'guardarOrden']);
            Route::get(':id/edit', [MenuController::class, 'edit']);
            Route::post('/', [MenuController::class, 'store']);
            Route::post(':id/update', [MenuController::class, 'update']);
            Route::post(':id/delete', [MenuController::class, 'destroy']);
        });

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

        // Configuración Institucional y Periodos
        Route::group(['prefix' => 'institucion'], function () {
            Route::get('/', [InstitucionController::class, 'index']);
            Route::post('update', [InstitucionController::class, 'update']);
        });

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

        Route::group(['prefix' => 'panel_periodos'], function () {
            Route::get('/', [DefinicionesController::class, 'index']);
            Route::get('api/subniveles', [DefinicionesController::class, 'getSubniveles']);
            Route::get('api/ofertas', [DefinicionesController::class, 'getOfertasEducativas']);
            Route::get('api/lectivos/:id', [DefinicionesController::class, 'getLectivosPorSubnivel']);
            Route::post('guardar-lectivo', [DefinicionesController::class, 'storeLectivo']);
            Route::post('eliminar-lectivo/:id', [DefinicionesController::class, 'eliminarLectivo']);
            Route::get('api/tipos-periodo', [DefinicionesController::class, 'getTiposPeriodo']);
            Route::get('api/periodos/:id', [DefinicionesController::class, 'getPeriodosPorLectivo']);
            Route::post('guardar-periodo', [DefinicionesController::class, 'storeOrUpdatePeriodo']);
            Route::post('eliminar-periodo/:id', [DefinicionesController::class, 'eliminarPeriodo']);
            Route::get('api/tipos-aporte', [DefinicionesController::class, 'getTiposAporte']);
            Route::get('api/parciales/:id', [DefinicionesController::class, 'getParcialesPorPeriodo']);
            Route::post('guardar-parcial', [DefinicionesController::class, 'storeOrUpdateParcial']);
            Route::post('eliminar-parcial/:id', [DefinicionesController::class, 'eliminarParcial']);
            Route::post('reordenar-periodos', [DefinicionesController::class, 'reordenarPeriodos']);
            Route::post('reordenar-parciales', [DefinicionesController::class, 'reordenarParciales']);
        });

        // Estructura Académica, Mallas y Asociaciones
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

        Route::group(['prefix' => 'gestion-asignaturas'], function () {
            Route::get('/', [AsignaturaController::class, 'index']);
            Route::post('/', [AsignaturaController::class, 'store']);
            Route::post(':id/update', [AsignaturaController::class, 'update']);
            Route::post(':id/delete', [AsignaturaController::class, 'destroy']);
        });

        Route::group(['prefix' => 'gestion-especialidades'], function () {
            Route::get('/', [EspecialidadController::class, 'index']);
            Route::post('/', [EspecialidadController::class, 'store']);
            Route::post(':id/update', [EspecialidadController::class, 'update']);
            Route::post(':id/delete', [EspecialidadController::class, 'destroy']);
            Route::post('reordenar', [EspecialidadController::class, 'reordenar']);
        });

        Route::group(['prefix' => 'gestion-cursos'], function () {
            Route::get('/', [CursoController::class, 'index']);
            Route::post('/', [CursoController::class, 'store']);
            Route::post('reordenar', [CursoController::class, 'reordenar']);
            Route::post(':id/update', [CursoController::class, 'update']);
            Route::post(':id/delete', [CursoController::class, 'destroy']);
        });

        Route::group(['prefix' => 'gestion-paralelos'], function () {
            Route::get('/', [ParaleloController::class, 'index']);
            Route::post('/', [ParaleloController::class, 'store']);
            Route::post('reordenar', [ParaleloController::class, 'reordenar']);
            Route::post(':id/update', [ParaleloController::class, 'update']);
            Route::post(':id/delete', [ParaleloController::class, 'destroy']);
        });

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

        Route::group(['prefix' => 'asignaturas-cursos'], function () {
            Route::get('/', [AsignaturaCursoController::class, 'index']);
            Route::get('curso/:id', [AsignaturaCursoController::class, 'listarPorCurso']);
            Route::post('store', [AsignaturaCursoController::class, 'store']);
            Route::post('clonar', [AsignaturaCursoController::class, 'clonar']);
            Route::post(':id/delete', [AsignaturaCursoController::class, 'destroy']);
            Route::post('reordenar', [AsignaturaCursoController::class, 'reordenar']);
        });

        Route::group(['prefix' => 'asociar-curso-superior'], function () {
            Route::get('/', [AsociarCursoSuperiorController::class, 'index']);
            Route::get('listar', [AsociarCursoSuperiorController::class, 'listar']);
            Route::post('store', [AsociarCursoSuperiorController::class, 'store']);
            Route::post('clonar', [AsociarCursoSuperiorController::class, 'clonar']);
            Route::post(':id/delete', [AsociarCursoSuperiorController::class, 'destroy']);
        });

        Route::group(['prefix' => 'paralelos-inspectores'], function () {
            Route::get('/', [ParaleloInspectorController::class, 'index']);
            Route::get('listar', [ParaleloInspectorController::class, 'listar']);
            Route::post('store', [ParaleloInspectorController::class, 'store']);
            Route::post(':id/delete', [ParaleloInspectorController::class, 'destroy']);
        });

        Route::group(['prefix' => 'paralelos-tutores'], function () {
            Route::get('/', [ParaleloTutorController::class, 'index']);
            Route::get('listar', [ParaleloTutorController::class, 'listar']);
            Route::post('store', [ParaleloTutorController::class, 'store']);
            Route::post(':id/delete', [ParaleloTutorController::class, 'destroy']);
        });

        Route::group(['prefix' => 'promocion-paralelos'], function () {
            Route::get('/', [PromocionParaleloController::class, 'index']);
            Route::get('listar', [PromocionParaleloController::class, 'listar']);
            Route::post('store', [PromocionParaleloController::class, 'store']);
            Route::post(':id/delete', [PromocionParaleloController::class, 'destroy']);
        });

        Route::group(['prefix' => 'cierres-periodos'], function () {
            Route::get('/', [AporteParaleloCierreController::class, 'index']);
            Route::post('listar', [AporteParaleloCierreController::class, 'listar']);
            Route::post('actualizar', [AporteParaleloCierreController::class, 'actualizar']);
            Route::post('procesar-masivo', [AporteParaleloCierreController::class, 'procesarMasivo']);
        });
    });

    // ---------------------------------------------------------------------
    // C. PERFIL: SECRETARÍA (Matriculación, Certificados y Promociones)
    // ---------------------------------------------------------------------
    Route::group(['middleware' => [$soloPerfil('Secretaría')]], function () {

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

            // Representante
            Route::get(':id/representante', [MatriculacionController::class, 'obtenerRepresentante']);
            Route::post('representante/update', [MatriculacionController::class, 'actualizarRepresentante']);

            // Histórico y Estudiantes Antiguos
            Route::post('buscar-antiguos', [MatriculacionController::class, 'buscarAntiguos']);
            Route::post('historial', [MatriculacionController::class, 'historial']);
            Route::post('matricular-antiguo', [MatriculacionController::class, 'matricularAntiguo']);

            // Reporte Certificado
            Route::post('certificado', [MatriculacionController::class, 'certificado']);
        });

        // Aquí irás agregando los futuros módulos de Secretaría (ej. Libretas, Promoción, Nóminas)
        Route::group(['prefix' => 'reporte-matriculados'], function () {
            Route::get('/', [ReporteMatriculadosController::class, 'index']);
            Route::post('pdf', [ReporteMatriculadosController::class, 'generarPdf']);
        });

        Route::group(['prefix' => 'gestion-libretacion'], function () {
            Route::get('/', [LibretacionController::class, 'index']);
            Route::post('estudiantes', [LibretacionController::class, 'listarEstudiantes']);
            Route::post('subperiodo-pdf', [LibretacionController::class, 'generarSubperiodoPdf']);
            Route::post('anual-pdf', [LibretacionController::class, 'generarAnualPdf']);
        });

        Route::group(['prefix' => 'reporte-promociones'], function () {
            Route::get('/', [PromocionController::class, 'index']);
            Route::post('estudiantes', [PromocionController::class, 'listarEstudiantes']);
            Route::post('pdf', [PromocionController::class, 'generarPdf']);
        });

        Route::group(['prefix' => 'exportar-csv'], function () {
            Route::get('/', [ExportarCsvController::class, 'index']);
            Route::post('descargar', [ExportarCsvController::class, 'descargar']);
        });
    });

    // ---------------------------------------------------------------------
    // D. FUTUROS PERFILES (Ej. Docente, Inspector, Tutor)
    // ---------------------------------------------------------------------
    Route::group(['middleware' => [$soloPerfil('Docente')]], function () {
        Route::group(['prefix' => 'informe-parciales'], function () {
            Route::get('/', [InformeParcialController::class, 'index']);
            Route::post('aportes', [InformeParcialController::class, 'listarAportes']);
            Route::post('escala', [InformeParcialController::class, 'obtenerEscala']);
            Route::post('excel', [InformeParcialController::class, 'generarExcel']);
        });

        Route::group(['prefix' => 'informe-subperiodo'], function () {
            Route::get('/', [InformeSubperiodoController::class, 'index']);
            Route::post('escala', [InformeSubperiodoController::class, 'obtenerEscala']);
            Route::post('excel', [InformeSubperiodoController::class, 'generarExcel']);
        });

        Route::group(['prefix' => 'informe-anual'], function () {
            Route::get('/', [InformeAnualController::class, 'index']);
            Route::post('escala', [InformeAnualController::class, 'obtenerEscala']);
            Route::post('excel', [InformeAnualController::class, 'generarExcel']);
        });

        Route::group(['prefix' => 'asistencia-docente'], function () {
            Route::get('/', [AsistenciaDocenteController::class, 'index']);
            Route::post('asignaturas', [AsistenciaDocenteController::class, 'listarAsignaturasFecha']);
            Route::post('nomina', [AsistenciaDocenteController::class, 'cargarNomina']);
            Route::post('guardar', [AsistenciaDocenteController::class, 'guardarIndividual']);
            Route::post('pdf', [AsistenciaDocenteController::class, 'generarPdf']);
        });

        Route::group(['prefix' => 'horario-docente'], function () {
            Route::get('/', [HorarioDocenteController::class, 'index']);
            Route::post('clases', [HorarioDocenteController::class, 'listarHorarioClases']);
        });

        Route::group(['prefix' => 'mis-insumos'], function () {
            Route::get('/', [DocenteInsumosController::class, 'index']);
            Route::post('listar', [DocenteInsumosController::class, 'listar']);
            Route::post('/', [DocenteInsumosController::class, 'store']);
            Route::get(':id/edit', [DocenteInsumosController::class, 'show']);
            Route::post(':id/update', [DocenteInsumosController::class, 'update']);
            Route::post(':id/delete', [DocenteInsumosController::class, 'destroy']);
            Route::post('clonar', [DocenteInsumosController::class, 'clonar']);
        });

        Route::group(['prefix' => 'gestionar-calificaciones'], function () {
            Route::get('/', [CalificacionController::class, 'index']);
            Route::post('estado-copiar-pegar', [CalificacionController::class, 'estadoCopiarPegar']);
            Route::post('paralelos-docente', [CalificacionController::class, 'paralelosDocente']);
            Route::post('cargar-estudiantes', [CalificacionController::class, 'cargarEstudiantes']);
            Route::post('guardar-individual', [CalificacionController::class, 'guardarIndividual']);
            Route::post('guardar-masivo', [CalificacionController::class, 'guardarMasivo']);
            Route::post('reporte-excel', [CalificacionController::class, 'reporteExcel']);
        });
    });

    // ---------------------------------------------------------------------
    // PERFIL: AUTORIDAD
    // ---------------------------------------------------------------------
    Route::group(['middleware' => [$soloPerfil('Autoridad')]], function () {
        Route::group(['prefix' => 'autorizar'], function () {
            Route::get('/', [AutorizarController::class, 'index']);
            Route::post('aportes', [AutorizarController::class, 'aportesPorParalelo']);
            Route::post('estudiantes', [AutorizarController::class, 'estudiantes']);
            Route::post('actualizar', [AutorizarController::class, 'actualizarEstado']);
        });

        Route::group(['prefix' => 'horario-semanal'], function () {
            Route::get('/', [HorarioSemanalController::class, 'index']);
            Route::post('horas', [HorarioSemanalController::class, 'horas']);
            Route::post('tablero', [HorarioSemanalController::class, 'cargarTablero']);
            Route::post('asociar', [HorarioSemanalController::class, 'asociar']);
            Route::post('eliminar-celda', [HorarioSemanalController::class, 'eliminarCelda']);
        });

        Route::group(['prefix' => 'definir-inasistencias'], function () {
            Route::get('/', [InasistenciaController::class, 'index']);
            Route::get('listar', [InasistenciaController::class, 'listar']);
            Route::get(':id/edit', [InasistenciaController::class, 'show']);
            Route::post('/', [InasistenciaController::class, 'store']);
            Route::post(':id/update', [InasistenciaController::class, 'update']);
            Route::post(':id/delete', [InasistenciaController::class, 'destroy']);
        });

        Route::group(['prefix' => 'reporte-parciales-autoridad'], function () {
            Route::get('/', [ReporteParcialAutoridadController::class, 'index']);
            Route::post('aportes', [ReporteParcialAutoridadController::class, 'aportes']);
            Route::post('excel', [ReporteParcialAutoridadController::class, 'exportarExcel']);
        });

        Route::group(['prefix' => 'reporte-subperiodo-autoridad'], function () {
            Route::get('/', [ReporteSubPeriodoAutoridadController::class, 'index']);
            Route::post('excel', [ReporteSubPeriodoAutoridadController::class, 'exportarExcel']);
        });

        Route::group(['prefix' => 'reporte-anual-autoridad'], function () {
            Route::get('/', [ReporteAnualAutoridadController::class, 'index']);
            Route::post('excel', [ReporteAnualAutoridadController::class, 'exportarExcel']);
        });
    });

    // Route::group(['middleware' => [$soloPerfil('Tutor')]], function () {
    //     // ...rutas...
    // });    
});

// Ejecutar el despachador (si ninguna ruta coincide, pasará automáticamente a /legacy)
Route::dispatch();
