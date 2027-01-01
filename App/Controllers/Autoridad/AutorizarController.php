<?php

namespace App\Controllers\Autoridad;

use App\Controllers\Controller;
use App\Models\Autoridad\Autorizacion;

class AutorizarController extends Controller
{
    protected Autorizacion $autorizacionModel;

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('America/Guayaquil');
        $this->autorizacionModel = new Autorizacion();
    }

    /**
     * Vista principal del módulo Autorizar cambio de calificación.
     */
    public function index()
    {
        $title = "Autorizar Cambio de Calificación";
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $paralelos = $this->autorizacionModel->obtenerParalelosPeriodo($idPeriodoLectivo);

        return $this->view('autoridad.autorizar.index', compact('title', 'paralelos'));
    }

    /**
     * Retorna los aportes agrupados por período de evaluación para el paralelo seleccionado.
     */
    public function aportesPorParalelo()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);

        if ($idPeriodoLectivo <= 0 || $idParalelo <= 0) {
            return json_encode(['ok' => false, 'periodos' => []]);
        }

        $periodos = $this->autorizacionModel->obtenerAportesPorParalelo($idPeriodoLectivo, $idParalelo);

        return json_encode([
            'ok'       => !empty($periodos),
            'periodos' => $periodos
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Retorna el estado de vigencia del aporte y la nómina de estudiantes para autorizar.
     */
    public function estudiantes()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idParalelo         = (int) ($_POST['id_paralelo'] ?? 0);
        $idAporteEvaluacion = (int) ($_POST['id_aporte_evaluacion'] ?? 0);

        if ($idParalelo <= 0 || $idAporteEvaluacion <= 0) {
            return json_encode(['ok' => false, 'mensaje' => 'Parámetros inválidos.']);
        }

        $resultado = $this->autorizacionModel->obtenerEstudiantesParaAutorizar($idParalelo, $idAporteEvaluacion);

        return json_encode([
            'ok'          => true,
            'vigente'     => $resultado['vigente'],
            'sin_cierre'  => $resultado['sin_cierre'],
            'estudiantes' => $resultado['estudiantes']
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Guarda o elimina la autorización individual del estudiante.
     */
    public function actualizarEstado()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idEstudiante       = (int) ($_POST['id_estudiante'] ?? 0);
        $idParalelo         = (int) ($_POST['id_paralelo'] ?? 0);
        $idAporteEvaluacion = (int) ($_POST['id_aporte_evaluacion'] ?? 0);
        $autorizado         = trim((string) ($_POST['autorizado'] ?? 'N'));
        $idUsuario          = (int) ($_SESSION['id_usuario'] ?? 0);

        if ($idEstudiante <= 0 || $idParalelo <= 0 || $idAporteEvaluacion <= 0 || $idUsuario <= 0) {
            return json_encode(['ok' => false, 'mensaje' => 'Datos incompletos para actualizar la autorización.']);
        }

        try {
            $this->autorizacionModel->actualizarEstado($idEstudiante, $idParalelo, $idAporteEvaluacion, $idUsuario, $autorizado);

            return json_encode([
                'ok'      => true,
                'mensaje' => ($autorizado === 'S') ? 'Autorización concedida.' : 'Autorización revocada.'
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Error al actualizar autorización: ' . $e->getMessage()
            ]);
        }
    }
}
