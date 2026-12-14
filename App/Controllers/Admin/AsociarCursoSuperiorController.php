<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\AsociarCursoSuperior;

class AsociarCursoSuperiorController extends Controller
{
    protected AsociarCursoSuperior $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new AsociarCursoSuperior();
    }

    private function jsonResponse(mixed $data, int $statusCode = 200): never
    {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($statusCode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function index()
    {
        $title = 'Asociar Cursos Superiores';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $cursos = $this->model->query("
            SELECT DISTINCT 
                c.id_curso, 
                CONCAT(c.cu_nombre, ' - ', e.es_figura) AS nombre_completo,
                e.id_especialidad,
                c.cu_orden
            FROM sw_curso c
            INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
            INNER JOIN sw_paralelo p ON p.id_curso = c.id_curso
            WHERE p.id_periodo_lectivo = ?
            ORDER BY e.id_especialidad ASC, c.cu_orden ASC, c.id_curso ASC
        ", [$idPeriodoLectivo], 'i')->get();

        $cursosSuperiores = $this->model->query("
            SELECT id_curso_superior, cs_nombre
            FROM sw_curso_superior
            ORDER BY id_curso_superior ASC
        ")->get();

        $periodosAnteriores = $this->model->query("
            SELECT id_periodo_lectivo, pe_nombre
            FROM sw_periodo_lectivo
            WHERE id_periodo_lectivo <> ?
            ORDER BY pe_fecha_inicio DESC
        ", [$idPeriodoLectivo], 'i')->get();

        return $this->view('admin.asociar_curso_superior.index', compact(
            'title',
            'cursos',
            'cursosSuperiores',
            'periodosAnteriores'
        ));
    }

    public function listar()
    {
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $items = $this->model->getPorPeriodo($idPeriodoLectivo);

        return $this->jsonResponse([
            'ok'    => true,
            'items' => $items,
            'total' => count($items)
        ]);
    }

    public function store()
    {
        $idCursoInferior  = (int) ($_POST['id_curso_inferior'] ?? 0);
        $idCursoSuperior  = (int) ($_POST['id_curso_superior'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idPeriodoLectivo <= 0) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Tu sesión ha expirado. Vuelve a iniciar sesión.'
            ], 401);
        }

        if ($idCursoInferior <= 0 || $idCursoSuperior <= 0) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Debe seleccionar el curso inferior y el curso superior.'
            ], 422);
        }

        if ($this->model->existeAsociacion($idCursoInferior, $idPeriodoLectivo)) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'El curso inferior seleccionado ya tiene asignado un curso superior en este período.'
            ], 422);
        }

        try {
            $this->model->create([
                'id_periodo_lectivo' => $idPeriodoLectivo,
                'id_curso_inferior'  => $idCursoInferior,
                'id_curso_superior'  => $idCursoSuperior
            ]);

            return $this->jsonResponse([
                'ok'      => true,
                'message' => 'Curso superior asociado correctamente.'
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Error al asociar: ' . $e->getMessage()
            ], 500);
        }
    }

    public function clonar()
    {
        $idPeriodoOrigen  = (int) ($_POST['id_periodo_origen'] ?? 0);
        $idPeriodoDestino = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idPeriodoDestino <= 0) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Tu sesión ha expirado. Vuelve a iniciar sesión.'
            ], 401);
        }

        if ($idPeriodoOrigen <= 0 || $idPeriodoOrigen === $idPeriodoDestino) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Seleccione un período lectivo de origen válido.'
            ], 422);
        }

        try {
            $resultado = $this->model->clonarDesdePeriodo($idPeriodoOrigen, $idPeriodoDestino);
            return $this->jsonResponse($resultado, $resultado['ok'] ? 200 : 422);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Error al clonar: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy(int $id)
    {
        try {
            $eliminado = $this->model->delete($id);

            return $this->jsonResponse([
                'ok'      => (bool) $eliminado,
                'message' => $eliminado ? 'Asociación eliminada correctamente.' : 'No se pudo eliminar la asociación.'
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'No se puede eliminar este registro porque tiene dependencias.'
            ], 400);
        }
    }
}
