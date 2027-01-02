<?php

namespace App\Controllers\Autoridad;

use App\Controllers\Controller;
use App\Models\Autoridad\HorarioClasesModel;

class HorarioClasesController extends Controller
{
    protected HorarioClasesModel $horarioModel;

    public function __construct()
    {
        parent::__construct();
        $this->horarioModel = new HorarioClasesModel();
    }

    /**
     * Vista de consulta de Horarios de Clase por Paralelo.
     */
    public function index()
    {
        $title = "Horarios de Clase";
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $horarios  = $this->horarioModel->obtenerHorariosPeriodo($idPeriodoLectivo);
        $paralelos = $this->horarioModel->obtenerParalelosPeriodo($idPeriodoLectivo);

        return $this->view('autoridad.horarios.consulta', compact('title', 'horarios', 'paralelos'));
    }

    /**
     * Devuelve en JSON las horas y clases asignadas para pintar la tabla.
     */
    public function consultar()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idParalelo   = (int) ($_POST['id_paralelo'] ?? 0);
        $idHorarioDef = (int) ($_POST['id_horario_def'] ?? 0);

        if ($idParalelo <= 0 || $idHorarioDef <= 0) {
            return json_encode(['ok' => false, 'horas' => [], 'clases' => []]);
        }

        $data = $this->horarioModel->obtenerHorarioParalelo($idParalelo, $idHorarioDef);
        $data['ok'] = true;

        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
