<?php

namespace App\Controllers\Docente;

use App\Controllers\Controller;
use App\Models\Docente\AsistenciaDocenteModel;
use App\Reports\AsistenciaDocentePdf;

class AsistenciaDocenteController extends Controller
{
    public function index()
    {
        $title            = $_SESSION['titulo_pagina'] ?? 'Asistencia de Estudiantes';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $model    = new AsistenciaDocenteModel();
        $horarios = $model->obtenerHorariosDefinidos($idPeriodoLectivo);

        return $this->view('docente.asistencia.index', compact(
            'title',
            'horarios'
        ));
    }

    public function listarAsignaturasFecha()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idUsuario    = (int) ($_SESSION['id_usuario'] ?? 0);
        $idHorarioDef = (int) ($_POST['id_horario_def'] ?? 0);
        $diaSemana    = (int) ($_POST['dia_semana'] ?? 0);

        if ($idUsuario <= 0 || $idHorarioDef <= 0 || $diaSemana <= 0) {
            echo json_encode([]);
            exit;
        }

        $model       = new AsistenciaDocenteModel();
        $asignaturas = $model->obtenerAsignaturasPorFecha($idUsuario, $idHorarioDef, $diaSemana);

        echo json_encode($asignaturas);
        exit;
    }

    public function cargarNomina()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idAsignatura     = (int) ($_POST['id_asignatura'] ?? 0);
        $idHorarioDetalle = (int) ($_POST['id_horario_detalle'] ?? 0);
        $idHorarioDef     = (int) ($_POST['id_horario_def'] ?? 0);
        $fecha            = trim((string) ($_POST['fecha'] ?? ''));
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idAsignatura <= 0 || $idHorarioDetalle <= 0 || $fecha === '' || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            echo json_encode(['nomina' => [], 'tipos' => []]);
            exit;
        }

        $model     = new AsistenciaDocenteModel();
        $resultado = $model->inicializarYListarNomina(
            $idParalelo,
            $idAsignatura,
            $idHorarioDetalle,
            $fecha,
            $idHorarioDef,
            $idPeriodoLectivo
        );

        echo json_encode($resultado);
        exit;
    }

    public function guardarIndividual()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idEstudiante       = (int) ($_POST['id_estudiante'] ?? 0);
        $idHorarioDef       = (int) ($_POST['id_horario_def'] ?? 0);
        $idParalelo         = (int) ($_POST['id_paralelo'] ?? 0);
        $idAsignatura       = (int) ($_POST['id_asignatura'] ?? 0);
        $idHorarioDetalle   = (int) ($_POST['id_horario_detalle'] ?? 0);
        $fecha              = trim((string) ($_POST['fecha'] ?? ''));
        $idTipoInasistencia = (int) ($_POST['id_tipo_inasistencia'] ?? 0);

        if ($idEstudiante <= 0 || $idParalelo <= 0 || $idAsignatura <= 0 || $idHorarioDetalle <= 0 || $fecha === '' || $idTipoInasistencia <= 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'mensaje' => 'Datos incompletos para registrar la asistencia.']);
            exit;
        }

        try {
            $model = new AsistenciaDocenteModel();
            $model->guardarAsistenciaIndividual(
                $idEstudiante,
                $idHorarioDef,
                $idParalelo,
                $idAsignatura,
                $idHorarioDetalle,
                $fecha,
                $idTipoInasistencia
            );

            echo json_encode(['success' => true, 'mensaje' => 'Asistencia guardada.']);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'mensaje' => 'Error al guardar la asistencia.']);
        }
        exit;
    }

    public function generarPdf()
    {
        date_default_timezone_set('America/Guayaquil');

        $idAsignatura     = (int) ($_POST['id_asignatura'] ?? 0);
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idHorarioDetalle = (int) ($_POST['id_horario_detalle'] ?? 0);
        $fecha            = trim((string) ($_POST['ae_fecha'] ?? ''));
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);

        if ($idAsignatura <= 0 || $idParalelo <= 0 || $idHorarioDetalle <= 0 || $fecha === '' || $idPeriodoLectivo <= 0 || $idUsuario <= 0) {
            http_response_code(422);
            exit('Faltan parámetros obligatorios para generar el reporte de asistencia.');
        }

        $model = new AsistenciaDocenteModel();
        $datos = $model->obtenerDatosReportePdf(
            $idUsuario,
            $idPeriodoLectivo,
            $idParalelo,
            $idAsignatura,
            $idHorarioDetalle,
            $fecha
        );

        if (!$datos) {
            http_response_code(404);
            exit('No se encontraron los datos necesarios para generar el reporte de asistencia.');
        }

        // <-- AQUÍ VAN LAS DOS LÍNEAS -->
        $reporte = new AsistenciaDocentePdf($datos['institucion']);
        $reporte->generar($datos);
    }
}
