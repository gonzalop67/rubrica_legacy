<?php

namespace App\Controllers\Reportes;

use App\Controllers\Controller;
use App\Models\Reportes\InformeAnualModel;
use App\Reports\InformeAnualReport;

class InformeAnualController extends Controller
{
    public function index()
    {
        $title            = $_SESSION['titulo_pagina'] ?? 'Informe Anual de Aprendizajes';
        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $model       = new InformeAnualModel();
        $asignaturas = $model->obtenerAsignaturasDocente($idUsuario, $idPeriodoLectivo);

        return $this->view('reportes.informe_anual.index', compact(
            'title',
            'asignaturas'
        ));
    }

    public function obtenerEscala()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idAsignatura     = (int) ($_POST['id_asignatura'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idAsignatura <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'mensaje' => 'Parámetros incompletos para calcular la estadística.']);
            exit;
        }

        $model   = new InformeAnualModel();
        $datos   = $model->calcularEstadisticaEscala($idParalelo, $idAsignatura, $idPeriodoLectivo);
        $detalle = $model->obtenerDetalleCalificacionesEstudiantes($idParalelo, $idAsignatura, $idPeriodoLectivo);

        echo json_encode([
            'ok'          => true,
            'datos'       => $datos,
            'subperiodos' => $detalle['subperiodos'],
            'estudiantes' => $detalle['estudiantes'],
        ]);
        exit;
    }

    public function generarExcel()
    {
        date_default_timezone_set('America/Guayaquil');

        $idAsignatura     = (int) ($_POST['id_asignatura'] ?? 0);
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);

        if ($idAsignatura <= 0 || $idParalelo <= 0 || $idPeriodoLectivo <= 0 || $idUsuario <= 0) {
            http_response_code(422);
            exit('Faltan parámetros obligatorios para generar el informe anual.');
        }

        $model       = new InformeAnualModel();
        $institucion = $model->obtenerInstitucion();
        $cabecera    = $model->obtenerDatosCabeceraInforme($idUsuario, $idPeriodoLectivo, $idParalelo, $idAsignatura);

        if (!$institucion || !$cabecera) {
            http_response_code(404);
            exit('No se encontraron los datos necesarios para generar el informe anual.');
        }

        $datosReporte = $model->obtenerDatosReporteExcel($idParalelo, $idAsignatura, $idPeriodoLectivo);

        $reporte = new InformeAnualReport($institucion);
        $reporte->generar([
            'cabecera'      => $cabecera,
            'escalas'       => $datosReporte['escalas'],
            'menores_siete' => $datosReporte['menores_siete'],
        ]);
    }
}
