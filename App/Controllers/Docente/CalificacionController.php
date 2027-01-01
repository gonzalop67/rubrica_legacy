<?php

namespace App\Controllers\Docente;

use App\Controllers\Controller;
use App\Models\Docente\Calificacion;
use App\Reports\SabanaCalificacionesReport;

class CalificacionController extends Controller
{
    protected Calificacion $calificacionModel;

    public function __construct()
    {
        parent::__construct();
        $this->calificacionModel = new Calificacion();
    }

    /**
     * Vista principal de Ingreso de Calificaciones.
     */
    public function index()
    {
        $title = "Ingreso de Calificaciones";
        return $this->view('docente.calificaciones.index', compact('title'));
    }

    /**
     * Devuelve el estado institucional de copiar y pegar notas.
     */
    public function estadoCopiarPegar()
    {
        header('Content-Type: application/json; charset=utf-8');
        $estado = $this->calificacionModel->obtenerEstadoCopiarPegar();
        return json_encode(['in_copiar_y_pegar' => $estado]);
    }

    /**
     * Devuelve los paralelos y asignaturas agrupados del docente en sesión.
     */
    public function paralelosDocente()
    {
        header('Content-Type: application/json; charset=utf-8');
        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $data = $this->calificacionModel->obtenerParalelosYAsignaturasDocente($idUsuario, $idPeriodoLectivo);
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Renderiza el HTML parcial de la sábana de calificaciones (Cuantitativa o Cualitativa).
     */
    public function cargarEstudiantes()
    {
        header('Content-Type: text/html; charset=utf-8');

        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idAsignatura     = (int) ($_POST['id_asignatura'] ?? 0);
        $idTipoAsignatura = (int) ($_POST['id_tipo_asignatura'] ?? 1);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idPeriodoLectivo === 0 || $idParalelo === 0 || $idAsignatura === 0) {
            return "<div class='alert alert-warning'><i class='icon fa fa-warning'></i> Faltan parámetros obligatorios para cargar la sábana.</div>";
        }

        $insumosPorAsignatura = $this->calificacionModel->usaInsumosPorAsignatura($idPeriodoLectivo);
        $estructura = $this->calificacionModel->obtenerEstructuraAcademica(
            $idPeriodoLectivo,
            $idParalelo,
            $idAsignatura,
            $idTipoAsignatura,
            $insumosPorAsignatura
        );

        if (empty($estructura)) {
            return "<div class='alert alert-info'><i class='icon fa fa-info-circle'></i> No existen aportes o rúbricas configuradas para esta asignatura en el período lectivo actual.</div>";
        }

        $datos = $this->calificacionModel->obtenerEstudiantesYNotas($idParalelo, $idAsignatura, $idTipoAsignatura);
        $estudiantes = $datos['estudiantes'];
        $cacheNotas  = $datos['notas'];
        $cacheAutorizaciones = $datos['autorizaciones'] ?? [];

        if (empty($estudiantes)) {
            return "false";
        }

        $idRubricaSupletorio = ($idTipoAsignatura === 1)
            ? $this->calificacionModel->obtenerIdRubricaSupletorio($idPeriodoLectivo)
            : 0;

        // Renderizar la vista parcial HTML de la tabla sin layout
        return $this->view('docente.calificaciones._tabla_sabana', compact(
            'idTipoAsignatura',
            'estructura',
            'estudiantes',
            'cacheNotas',
            'cacheAutorizaciones',
            'idRubricaSupletorio'
        ));
    }

    /**
     * Guarda una calificación individual vía AJAX.
     */
    public function guardarIndividual()
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $idEstudiante = (int) ($_POST['id_estudiante'] ?? 0);
            $idRubrica    = (int) ($_POST['id_rubrica'] ?? 0);
            $tipoNota     = trim($_POST['tipo_nota'] ?? 'academica');

            if ($idEstudiante <= 0 || ($tipoNota === 'academica' && $idRubrica <= 0)) {
                return json_encode([
                    'status'  => 'error',
                    'message' => 'Parámetros obligatorios faltantes o inválidos.'
                ]);
            }

            $mensaje = $this->calificacionModel->guardarNotaIndividual($_POST);

            return json_encode([
                'status'  => 'success',
                'message' => $mensaje
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'status'  => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Guarda un lote de calificaciones modificadas vía AJAX.
     */
    public function guardarMasivo()
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $idParalelo   = (int) ($_POST['id_paralelo'] ?? 0);
            $idAsignatura = (int) ($_POST['id_asignatura'] ?? 0);
            $notasJson    = $_POST['notas'] ?? '';

            if ($idParalelo <= 0 || $idAsignatura <= 0 || empty($notasJson)) {
                throw new \Exception("No se recibieron calificaciones válidas para almacenar.");
            }

            $lote = json_decode($notasJson, true);
            if (!is_array($lote)) {
                throw new \Exception("El formato de los datos de calificaciones es incorrecto.");
            }

            $res = $this->calificacionModel->guardarLoteNotas($idParalelo, $idAsignatura, $lote);

            $msg = "Se procesaron los cambios con éxito.";
            if ($res['guardados'] > 0) $msg .= " Almacenadas: {$res['guardados']}.";
            if ($res['eliminados'] > 0) $msg .= " Limpiadas: {$res['eliminados']}.";

            return json_encode([
                'status'  => 'success',
                'message' => $msg
            ]);
        } catch (\Throwable $e) {
            http_response_code(400);
            return json_encode([
                'status'  => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Exporta la sábana matricial a Excel (.xlsx) delegando a SabanaCalificacionesReport.
     */
    public function reporteExcel()
    {
        date_default_timezone_set('America/Guayaquil');

        $idParalelo       = (int) ($_POST['id_paralelo_excel'] ?? 0);
        $idAsignatura     = (int) ($_POST['id_asignatura_excel'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);

        if ($idParalelo <= 0 || $idAsignatura <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            exit('Error: Faltan parámetros obligatorios (Paralelo, Asignatura o Período Lectivo).');
        }

        $meta = $this->calificacionModel->obtenerMetadatosSabana($idParalelo, $idAsignatura, $idUsuario);
        if (empty($meta['paralelo']) || empty($meta['asignatura'])) {
            http_response_code(404);
            exit('No se encontraron los datos necesarios para generar la sábana de calificaciones.');
        }

        $idTipoAsignatura     = (int) ($meta['asignatura']['id_tipo_asignatura'] ?? 1);
        $insumosPorAsignatura = $this->calificacionModel->usaInsumosPorAsignatura($idPeriodoLectivo);

        $estructura = $this->calificacionModel->obtenerEstructuraAcademica(
            $idPeriodoLectivo,
            $idParalelo,
            $idAsignatura,
            $idTipoAsignatura,
            $insumosPorAsignatura
        );

        $datos = $this->calificacionModel->obtenerEstudiantesYNotas($idParalelo, $idAsignatura, $idTipoAsignatura);
        $idRubricaSupletorio = ($idTipoAsignatura === 1)
            ? $this->calificacionModel->obtenerIdRubricaSupletorio($idPeriodoLectivo)
            : 0;

        $reporte = new SabanaCalificacionesReport($meta['institucion']);
        $reporte->generar([
            'paralelo'              => $meta['paralelo'],
            'asignatura'            => $meta['asignatura'],
            'docente'               => $meta['docente'],
            'estructura'            => $estructura,
            'estudiantes'           => $datos['estudiantes'],
            'cache_notas'           => $datos['notas'],
            'id_rubrica_supletorio' => $idRubricaSupletorio,
        ]);
    }

    private function letraANumero(string $letra): ?float
    {
        $mapa = [
            'A+' => 10.00,
            'A-' => 9.00,
            'B+' => 8.50,
            'B-' => 8.00,
            'C+' => 7.50,
            'C-' => 7.00,
            'D+' => 6.00,
            'D-' => 5.00,
            'E+' => 4.00,
            'E-' => 3.00,
        ];
        return $mapa[strtoupper(trim($letra))] ?? null;
    }
}
