<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\Distributivo;

class DistributivoController extends Controller
{
    protected Distributivo $distributivoModel;

    public function __construct()
    {
        parent::__construct();
        $this->distributivoModel = new Distributivo();
    }

    /**
     * Vista principal del Distributivo Docente.
     */
    public function index()
    {
        $title = "Distributivo Docente";
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $docentes  = $this->distributivoModel->obtenerDocentes();
        $paralelos = $this->distributivoModel->obtenerParalelosPeriodo($idPeriodoLectivo);

        return $this->view('admin.distributivo.index', compact('title', 'docentes', 'paralelos'));
    }

    /**
     * Retorna las asignaturas de la malla curricular correspondientes al paralelo seleccionado.
     */
    public function asignaturasPorParalelo()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);

        if ($idPeriodoLectivo <= 0 || $idParalelo <= 0) {
            return json_encode(['ok' => false, 'items' => []]);
        }

        $items = $this->distributivoModel->obtenerAsignaturasPorParalelo($idPeriodoLectivo, $idParalelo);
        return json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Lista la carga horaria del docente seleccionado.
     */
    public function listar()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idUsuario        = (int) ($_POST['id_usuario'] ?? 0);

        if ($idPeriodoLectivo <= 0 || $idUsuario <= 0) {
            return json_encode([
                'ok'                 => false,
                'items'              => [],
                'horas_presenciales' => 0,
                'horas_tutorias'     => 0,
                'total_horas'        => 0
            ]);
        }

        $resultado = $this->distributivoModel->listarPorDocente($idPeriodoLectivo, $idUsuario);
        $resultado['ok'] = true;

        return json_encode($resultado, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Asocia una asignatura/paralelo a un docente.
     */
    public function store()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idUsuario        = (int) ($_POST['id_usuario'] ?? 0);
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idAsignatura     = (int) ($_POST['id_asignatura'] ?? 0);

        if ($idPeriodoLectivo <= 0 || $idUsuario <= 0 || $idParalelo <= 0 || $idAsignatura <= 0) {
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Debe seleccionar el docente, el paralelo y la asignatura.'
            ]);
        }

        try {
            $this->distributivoModel->asociar($idPeriodoLectivo, $idUsuario, $idParalelo, $idAsignatura);

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Asignatura asociada al distributivo del docente correctamente.'
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'ok'      => false,
                'mensaje' => $e->getMessage()
            ]);
        }
    }

    /**
     * Elimina un ítem del distributivo docente.
     */
    public function destroy($id)
    {
        header('Content-Type: application/json; charset=utf-8');
        $idDistributivo = (int) $id;

        try {
            $this->distributivoModel->beginTransaction();
            $this->distributivoModel->delete($idDistributivo);
            $this->distributivoModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Asignación eliminada del distributivo correctamente.'
            ]);
        } catch (\Throwable $e) {
            $this->distributivoModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'No se pudo eliminar esta asignación: ' . $e->getMessage()
            ]);
        }
    }
}
