<?php

namespace App\Controllers\Reportes;

use App\Controllers\Controller;
use App\Models\Reportes\InformeSubperiodoModel;
use App\Reports\InformeSubperiodoReport;

class InformeSubperiodoController extends Controller
{
    public function index()
    {
        $title            = $_SESSION['titulo_pagina'] ?? 'Informe por Subperíodo';
        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $model       = new InformeSubperiodoModel();
        $subperiodos = $model->obtenerSubperiodos($idPeriodoLectivo);
        $asignaturas = $model->obtenerAsignaturasDocente($idUsuario, $idPeriodoLectivo);

        return $this->view('reportes.informe_subperiodo.index', compact(
            'title',
            'subperiodos',
            'asignaturas'
        ));
    }

    public function obtenerEscala()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idParalelo          = (int) ($_POST['id_paralelo'] ?? 0);
        $idAsignatura        = (int) ($_POST['id_asignatura'] ?? 0);
        $idPeriodoEvaluacion = (int) ($_POST['id_periodo_evaluacion'] ?? 0);
        $idPeriodoLectivo    = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idAsignatura <= 0 || $idPeriodoEvaluacion <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'mensaje' => 'Parámetros incompletos para calcular la estadística.']);
            exit;
        }

        $model   = new InformeSubperiodoModel();
        $datos   = $model->calcularEstadisticaEscala($idPeriodoEvaluacion, $idParalelo, $idAsignatura, $idPeriodoLectivo);
        $detalle = $model->obtenerDetalleCalificacionesEstudiantes($idPeriodoEvaluacion, $idParalelo, $idAsignatura, $idPeriodoLectivo);

        echo json_encode([
            'ok'          => true,
            'datos'       => $datos,
            'aportes'     => $detalle['aportes'],
            'estudiantes' => $detalle['estudiantes'],
        ]);
        exit;
    }

    public function generarExcel()
    {
        date_default_timezone_set('America/Guayaquil');

        $idAsignatura        = (int) ($_POST['id_asignatura'] ?? 0);
        $idParalelo          = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoEvaluacion = (int) ($_POST['id_periodo_evaluacion'] ?? 0);
        $idPeriodoLectivo    = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idUsuario           = (int) ($_SESSION['id_usuario'] ?? 0);

        if ($idAsignatura <= 0 || $idParalelo <= 0 || $idPeriodoEvaluacion <= 0 || $idPeriodoLectivo <= 0 || $idUsuario <= 0) {
            http_response_code(422);
            exit('Faltan parámetros obligatorios para generar el informe por subperíodo.');
        }

        $model       = new InformeSubperiodoModel();
        $institucion = $model->obtenerInstitucion();
        $cabecera    = $model->obtenerDatosCabeceraInforme($idUsuario, $idPeriodoLectivo, $idParalelo, $idPeriodoEvaluacion, $idAsignatura);

        if (!$institucion || !$cabecera) {
            http_response_code(404);
            exit('No se encontraron los datos necesarios para generar el informe por subperíodo.');
        }

        $datosReporte = $model->obtenerDatosReporteExcel($idPeriodoEvaluacion, $idParalelo, $idAsignatura, $idPeriodoLectivo);

        $reporte = new InformeSubperiodoReport($institucion);
        $reporte->generar([
            'cabecera'      => $cabecera,
            'escalas'       => $datosReporte['escalas'],
            'menores_siete' => $datosReporte['menores_siete'],
        ]);
    }
}
