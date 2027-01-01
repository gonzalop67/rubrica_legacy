<?php

namespace App\Controllers\Autoridad;

use App\Controllers\Controller;
use App\Models\Autoridad\ReporteSubPeriodoAutoridadModel;
use App\Reports\CuadroSubPeriodoAutoridadReport;

class ReporteSubPeriodoAutoridadController extends Controller
{
    protected ReporteSubPeriodoAutoridadModel $reporteModel;

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('America/Guayaquil');
        $this->reporteModel = new ReporteSubPeriodoAutoridadModel();
    }

    /**
     * Vista de selección de Período de Evaluación (Trimestre/Quimestre) y Paralelo.
     */
    public function index()
    {
        $title = "Reporte Consolidado por Subperíodo";
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $periodos  = $this->reporteModel->obtenerPeriodosEvaluacion($idPeriodoLectivo);
        $paralelos = $this->reporteModel->obtenerParalelosPeriodo($idPeriodoLectivo);

        return $this->view('autoridad.reportes.subperiodo', compact('title', 'periodos', 'paralelos'));
    }

    /**
     * Genera y descarga el cuadro consolidado del subperíodo en Excel (.xls).
     */
    public function exportarExcel()
    {
        $idParalelo          = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoEvaluacion = (int) ($_POST['id_periodo_evaluacion'] ?? 0);
        $idPeriodoLectivo    = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idPeriodoEvaluacion <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            exit('Error: Debe seleccionar el período de evaluación y el paralelo.');
        }

        $meta = $this->reporteModel->obtenerMetadatos($idPeriodoLectivo, $idParalelo, $idPeriodoEvaluacion);
        $datos = $this->reporteModel->construirConsolidadoSubPeriodo(
            $idPeriodoLectivo,
            $idParalelo,
            $idPeriodoEvaluacion,
            $meta['id_curso'],
            $meta['insumos_por_asignatura']
        );

        $reporte = new CuadroSubPeriodoAutoridadReport();
        $reporte->generar($meta, $datos);
    }
}
