<?php

namespace App\Controllers\Reportes;

use App\Controllers\Controller;
use App\Models\Reportes\InformeParcialModel;
use App\Reports\InformeParcialReport;

class InformeParcialController extends Controller
{
    public function index()
    {
        $title            = $_SESSION['titulo_pagina'] ?? 'Informes Parciales';
        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $model       = new InformeParcialModel();
        $periodos    = $model->obtenerPeriodosPrincipales($idPeriodoLectivo);
        $asignaturas = $model->obtenerAsignaturasDocente($idUsuario, $idPeriodoLectivo);

        return $this->view('reportes.informe_parciales.index', compact(
            'title',
            'periodos',
            'asignaturas'
        ));
    }

    public function listarAportes()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idPeriodoEvaluacion = (int) ($_POST['id_periodo_evaluacion'] ?? 0);
        if ($idPeriodoEvaluacion <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'mensaje' => 'Periodo de evaluación inválido.']);
            exit;
        }

        $model   = new InformeParcialModel();
        $aportes = $model->obtenerAportesPrincipales($idPeriodoEvaluacion);

        echo json_encode([
            'ok'      => true,
            'aportes' => $aportes,
        ]);
        exit;
    }

    public function obtenerEscala()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idParalelo         = (int) ($_POST['id_paralelo'] ?? 0);
        $idAsignatura       = (int) ($_POST['id_asignatura'] ?? 0);
        $idAporteEvaluacion = (int) ($_POST['id_aporte_evaluacion'] ?? 0);
        $idPeriodoLectivo   = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idAsignatura <= 0 || $idAporteEvaluacion <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'mensaje' => 'Parámetros incompletos para calcular la estadística.']);
            exit;
        }

        $model   = new InformeParcialModel();
        $datos   = $model->calcularEstadisticaEscala($idAporteEvaluacion, $idParalelo, $idAsignatura, $idPeriodoLectivo);
        $detalle = $model->obtenerDetalleCalificacionesEstudiantes($idAporteEvaluacion, $idParalelo, $idAsignatura, $idPeriodoLectivo);

        echo json_encode([
            'ok'          => true,
            'datos'       => $datos,
            'insumos'     => $detalle['insumos'],
            'estudiantes' => $detalle['estudiantes'],
        ]);
        exit;
    }

    public function generarExcel()
    {
        date_default_timezone_set('America/Guayaquil');

        $idAsignatura       = (int) ($_POST['id_asignatura'] ?? 0);
        $idParalelo         = (int) ($_POST['id_paralelo'] ?? 0);
        $idAporteEvaluacion = (int) ($_POST['id_aporte_evaluacion'] ?? 0);
        $idPeriodoLectivo   = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idUsuario          = (int) ($_SESSION['id_usuario'] ?? 0);

        if ($idAsignatura <= 0 || $idParalelo <= 0 || $idAporteEvaluacion <= 0 || $idPeriodoLectivo <= 0 || $idUsuario <= 0) {
            http_response_code(422);
            exit('Faltan parámetros obligatorios para generar el informe parcial.');
        }

        $model       = new InformeParcialModel();
        $institucion = $model->obtenerInstitucion();
        $cabecera    = $model->obtenerDatosCabeceraInforme($idUsuario, $idPeriodoLectivo, $idParalelo, $idAporteEvaluacion, $idAsignatura);

        if (!$institucion || !$cabecera) {
            http_response_code(404);
            exit('No se encontraron los datos necesarios para generar el informe parcial.');
        }

        $datosReporte = $model->obtenerDatosReporteExcel($idAporteEvaluacion, $idParalelo, $idAsignatura, $idPeriodoLectivo);

        $reporte = new InformeParcialReport($institucion);
        $reporte->generar([
            'cabecera'      => $cabecera,
            'escalas'       => $datosReporte['escalas'],
            'menores_siete' => $datosReporte['menores_siete'],
        ]);
    }
}
