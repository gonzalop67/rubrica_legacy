<?php

namespace App\Controllers\Autoridad;

use App\Controllers\Controller;
use App\Models\Autoridad\HorarioSemanal;

class HorarioSemanalController extends Controller
{
    protected HorarioSemanal $horarioModel;

    public function __construct()
    {
        parent::__construct();
        $this->horarioModel = new HorarioSemanal();
    }

    /**
     * Vista principal del Diseñador Visual de Horarios Semanales.
     */
    public function index()
    {
        $title = "Definir Horario Semanal";
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $horarios  = $this->horarioModel->obtenerHorariosPeriodo($idPeriodoLectivo);
        $paralelos = $this->horarioModel->obtenerParalelosPeriodo($idPeriodoLectivo);

        return $this->view('autoridad.horarios.tablero', compact('title', 'horarios', 'paralelos'));
    }

    /**
     * Devuelve los bloques de horas de una definición de horario (para armar la cuadrícula vacía).
     */
    public function horas()
    {
        header('Content-Type: application/json; charset=utf-8');
        $idHorarioDef = (int) ($_POST['id_horario_def'] ?? 0);

        if ($idHorarioDef <= 0) {
            return json_encode(['ok' => false, 'horas' => []]);
        }

        $horas = $this->horarioModel->obtenerBloquesHoras($idHorarioDef);
        return json_encode(['ok' => true, 'horas' => $horas], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Devuelve las asignaturas arrastrables del paralelo y la matriz completa de clases.
     */
    public function cargarTablero()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idParalelo   = (int) ($_POST['id_paralelo'] ?? 0);
        $idHorarioDef = (int) ($_POST['id_horario_def'] ?? 0);

        if ($idParalelo <= 0 || $idHorarioDef <= 0) {
            return json_encode(['ok' => false]);
        }

        $asignaturas = $this->horarioModel->obtenerAsignaturasParalelo($idParalelo);
        $matriz      = $this->horarioModel->obtenerMatriz($idParalelo, $idHorarioDef);

        return json_encode([
            'ok'          => true,
            'asignaturas' => $asignaturas,
            'horas'       => $matriz['horas'],
            'clases'      => $matriz['clases']
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Valida cruce de docente y asocia la asignatura arrastrada a la celda.
     */
    public function asociar()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idAsignatura     = (int) ($_POST['id_asignatura'] ?? 0);
        $diaSemana        = (int) ($_POST['id_dia_semana'] ?? 0);
        $idHorarioDetalle = (int) ($_POST['id_hora_clase'] ?? 0);
        $idHorarioDef     = (int) ($_POST['id_horario_def'] ?? 0);
        $forzarCruce      = (($_POST['forzar_cruce'] ?? '0') === '1');

        if ($idParalelo <= 0 || $idAsignatura <= 0 || $diaSemana <= 0 || $idHorarioDetalle <= 0 || $idHorarioDef <= 0) {
            return json_encode(['ok' => false, 'codigo' => 'PARAMS', 'mensaje' => 'Parámetros incompletos.']);
        }

        try {
            $res = $this->horarioModel->validarYAsociar(
                $idParalelo,
                $idAsignatura,
                $diaSemana,
                $idHorarioDetalle,
                $idHorarioDef,
                $forzarCruce
            );
            return json_encode($res, JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            return json_encode(['ok' => false, 'codigo' => 'ERROR', 'mensaje' => 'Error interno: ' . $e->getMessage()]);
        }
    }

    /**
     * Retira la asignatura de una celda del tablero.
     */
    public function eliminarCelda()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $diaSemana        = (int) ($_POST['id_dia_semana'] ?? 0);
        $idHorarioDetalle = (int) ($_POST['id_hora_clase'] ?? 0);
        $idHorarioDef     = (int) ($_POST['id_horario_def'] ?? 0);

        if ($idParalelo <= 0 || $diaSemana <= 0 || $idHorarioDetalle <= 0 || $idHorarioDef <= 0) {
            return json_encode(['ok' => false, 'mensaje' => 'Parámetros incompletos.']);
        }

        try {
            $this->horarioModel->eliminarCelda($idParalelo, $diaSemana, $idHorarioDetalle, $idHorarioDef);
            return json_encode(['ok' => true, 'mensaje' => 'Asignatura retirada correctamente.']);
        } catch (\Throwable $e) {
            return json_encode(['ok' => false, 'mensaje' => 'Error al eliminar: ' . $e->getMessage()]);
        }
    }
}
