<?php

namespace App\Controllers\Autoridad;

use App\Controllers\Controller;
use App\Models\Autoridad\ReporteAnualAutoridadModel;
use App\Reports\CuadroAnualAutoridadReport;

class ReporteAnualAutoridadController extends Controller
{
    protected ReporteAnualAutoridadModel $reporteModel;

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('America/Guayaquil');
        $this->reporteModel = new ReporteAnualAutoridadModel();
    }

    /**
     * Vista de selección de Paralelo para el Reporte Consolidado Anual.
     */
    public function index()
    {
        $title = "Reporte Consolidado Anual";
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $paralelos = $this->reporteModel->obtenerParalelosPeriodo($idPeriodoLectivo);

        return $this->view('autoridad.reportes.anual', compact('title', 'paralelos'));
    }

    /**
     * Genera y descarga el cuadro anual consolidado en Excel (.xls).
     */
    public function exportarExcel()
    {
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            exit('Error: Debe seleccionar un paralelo válido.');
        }

        $meta = $this->reporteModel->obtenerMetadatos($idPeriodoLectivo, $idParalelo);
        $datos = $this->reporteModel->construirConsolidadoAnual(
            $idPeriodoLectivo,
            $idParalelo,
            $meta['id_curso'],
            $meta['insumos_por_asignatura'],
            $meta['nota_aprobacion']
        );

        $reporte = new CuadroAnualAutoridadReport();
        $reporte->generar($meta, $datos);
    }
}
