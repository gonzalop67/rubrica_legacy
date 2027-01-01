<?php

namespace App\Controllers\Autoridad;

use App\Controllers\Controller;
use App\Models\Autoridad\ReporteParcialAutoridadModel;
use App\Reports\CuadroParcialesAutoridadReport;

class ReporteParcialAutoridadController extends Controller
{
    protected ReporteParcialAutoridadModel $reporteModel;

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('America/Guayaquil');
        $this->reporteModel = new ReporteParcialAutoridadModel();
    }

    /**
     * Vista de selección de Período, Aporte y Paralelo para el reporte consolidado.
     */
    public function index()
    {
        $title = "Reporte Consolidado de Parciales";
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $periodos  = $this->reporteModel->obtenerPeriodosEvaluacion($idPeriodoLectivo);
        $paralelos = $this->reporteModel->obtenerParalelosPeriodo($idPeriodoLectivo);

        return $this->view('autoridad.reportes.parciales', compact('title', 'periodos', 'paralelos'));
    }

    /**
     * Devuelve los aportes del período de evaluación seleccionado vía AJAX.
     */
    public function aportes()
    {
        header('Content-Type: application/json; charset=utf-8');
        $idPeriodoEvaluacion = (int) ($_POST['id_periodo_evaluacion'] ?? 0);

        if ($idPeriodoEvaluacion <= 0) {
            return json_encode(['ok' => false, 'aportes' => []]);
        }

        $aportes = $this->reporteModel->obtenerAportesPorPeriodo($idPeriodoEvaluacion);
        return json_encode(['ok' => true, 'aportes' => $aportes], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Genera y descarga el reporte consolidado en Excel (.xls).
     */
    public function exportarExcel()
    {
        $idParalelo          = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoEvaluacion = (int) ($_POST['id_periodo_evaluacion'] ?? 0);
        $idAporteEvaluacion  = (int) ($_POST['id_aporte_evaluacion'] ?? 0);
        $idPeriodoLectivo    = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idPeriodoEvaluacion <= 0 || $idAporteEvaluacion <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            exit('Error: Faltan parámetros obligatorios para generar el reporte.');
        }

        $meta = $this->reporteModel->obtenerMetadatosReporte($idPeriodoLectivo, $idParalelo, $idPeriodoEvaluacion, $idAporteEvaluacion);
        $datos = $this->reporteModel->construirDatosConsolidado(
            $idPeriodoLectivo,
            $idParalelo,
            $idAporteEvaluacion,
            $meta['id_tipo_aporte'],
            $meta['insumos_por_asignatura']
        );

        $reporte = new CuadroParcialesAutoridadReport();
        $reporte->generar($meta, $datos);
    }
}
