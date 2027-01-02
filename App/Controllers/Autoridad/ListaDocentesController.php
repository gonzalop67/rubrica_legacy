<?php

namespace App\Controllers\Autoridad;

use App\Controllers\Controller;
use App\Models\Autoridad\ListaDocentesModel;

class ListaDocentesController extends Controller
{
    protected ListaDocentesModel $docentesModel;

    public function __construct()
    {
        parent::__construct();
        $this->docentesModel = new ListaDocentesModel();
    }

    /**
     * Vista principal de Lista de Docentes por Paralelo.
     */
    public function index()
    {
        $title = "Lista de Docentes";
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $paralelos = $this->docentesModel->obtenerParalelosPeriodo($idPeriodoLectivo);

        return $this->view('autoridad.docentes.index', compact('title', 'paralelos'));
    }

    /**
     * Devuelve en JSON la nómina de docentes y asignaturas del paralelo seleccionado.
     */
    public function listarPorParalelo()
    {
        header('Content-Type: application/json; charset=utf-8');
        $idParalelo = (int) ($_POST['id_paralelo'] ?? 0);

        if ($idParalelo <= 0) {
            return json_encode(['ok' => false, 'items' => []]);
        }

        $items = $this->docentesModel->obtenerDocentesPorParalelo($idParalelo);

        return json_encode([
            'ok'    => true,
            'items' => $items
        ], JSON_UNESCAPED_UNICODE);
    }
}
