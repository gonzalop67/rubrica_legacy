<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\AsignaturaCurso;

class AsignaturaCursoController extends Controller
{
    protected AsignaturaCurso $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new AsignaturaCurso();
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
        $title = 'Asociar Asignaturas con Cursos';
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
        ", [$idPeriodoLectivo])->get();

        $asignaturas = $this->model->query("
            SELECT a.id_asignatura, a.as_nombre, ar.ar_nombre
            FROM sw_asignatura a
            LEFT JOIN sw_area ar ON ar.id_area = a.id_area
            ORDER BY a.as_nombre ASC
        ")->get();

        $periodosAnteriores = $this->model->query("
            SELECT id_periodo_lectivo, pe_nombre
            FROM sw_periodo_lectivo
            WHERE id_periodo_lectivo <> ?
            ORDER BY pe_fecha_inicio DESC
        ", [$idPeriodoLectivo])->get();

        return $this->view('admin.asignaturas_cursos.index', compact(
            'title',
            'cursos',
            'asignaturas',
            'periodosAnteriores'
        ));
    }

    public function listarPorCurso(int $idCurso)
    {
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $items = $this->model->getPorCursoYPeriodo($idCurso, $idPeriodoLectivo);

        return $this->jsonResponse([
            'ok'    => true,
            'items' => $items,
            'total' => count($items)
        ]);
    }

    public function store()
    {
        $idCurso          = (int) ($_POST['id_curso'] ?? 0);
        $idAsignatura     = (int) ($_POST['id_asignatura'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idCurso <= 0 || $idAsignatura <= 0) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Debe seleccionar un curso y una asignatura.'
            ], 422);
        }

        if ($this->model->existeAsociacion($idCurso, $idAsignatura, $idPeriodoLectivo)) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Esta asignatura ya está asociada al curso seleccionado en el período actual.'
            ], 422);
        }

        try {
            $orden = $this->model->obtenerSiguienteOrden($idCurso, $idPeriodoLectivo);

            $this->model->create([
                'id_periodo_lectivo' => $idPeriodoLectivo,
                'id_curso'           => $idCurso,
                'id_asignatura'      => $idAsignatura,
                'ac_orden'           => $orden
            ]);

            return $this->jsonResponse([
                'ok'      => true,
                'message' => 'Asignatura asociada al curso correctamente.'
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
        $idCurso          = (int) ($_POST['id_curso'] ?? 0);
        $idPeriodoOrigen  = (int) ($_POST['id_periodo_origen'] ?? 0);
        $idPeriodoDestino = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idPeriodoDestino <= 0) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Tu sesión ha expirado. Vuelve a iniciar sesión.'
            ], 401);
        }

        if ($idCurso <= 0 || $idPeriodoOrigen <= 0) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Debe seleccionar un curso y el período lectivo de origen.'
            ], 422);
        }

        if ($idPeriodoOrigen === $idPeriodoDestino) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'El período de origen no puede ser igual al período lectivo actual.'
            ], 422);
        }

        try {
            $resultado = $this->model->clonarDesdePeriodo($idCurso, $idPeriodoOrigen, $idPeriodoDestino);
            return $this->jsonResponse($resultado, $resultado['ok'] ? 200 : 422);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Error al clonar la malla: ' . $e->getMessage()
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
                'message' => 'No se puede eliminar porque ya existen calificaciones o distributivos asociados.'
            ], 400);
        }
    }

    public function reordenar()
    {
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        $positions = $payload['positions'] ?? ($_POST['positions'] ?? []);

        if (empty($positions) || !is_array($positions)) {
            return $this->jsonResponse(['ok' => false, 'message' => 'No se recibieron posiciones.'], 422);
        }

        try {
            foreach ($positions as $pos) {
                $id    = (int) ($pos[0] ?? 0);
                $orden = (int) ($pos[1] ?? 0);
                if ($id > 0 && $orden > 0) {
                    $this->model->query(
                        "UPDATE sw_asignatura_curso SET ac_orden = ? WHERE id_asignatura_curso = ?",
                        [$orden, $id]
                    );
                }
            }

            return $this->jsonResponse([
                'ok'      => true,
                'message' => 'Orden actualizado correctamente.'
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Error al reordenar: ' . $e->getMessage()
            ], 500);
        }
    }
}
