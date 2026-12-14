<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\ParaleloInspector;

class ParaleloInspectorController extends Controller
{
    protected ParaleloInspector $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new ParaleloInspector();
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
        $title = 'Asociar Paralelos con Inspectores';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        // 1. Paralelos del período lectivo actual (adaptado a sw_sub_nivel_educacion)
        $paralelos = $this->model->query("
            SELECT 
                p.id_paralelo,
                CONCAT(c.cu_nombre, ' ', p.pa_nombre, ' - ', e.es_figura, ' - ', j.jo_nombre) AS nombre_completo
            FROM sw_paralelo p
            INNER JOIN sw_curso c ON c.id_curso = p.id_curso
            INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
            INNER JOIN sw_sub_nivel_educacion s ON s.id = e.subnivel_id
            INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
            WHERE p.id_periodo_lectivo = ?
              AND s.deleted_at IS NULL
            ORDER BY p.pa_orden ASC
        ", [$idPeriodoLectivo], 'i')->get();

        // 2. Usuarios con perfil INSPECTOR activos
        $inspectores = $this->model->query("
            SELECT DISTINCT
                u.id_usuario,
                CONCAT(per.primer_apellido, ' ', COALESCE(per.segundo_apellido, ''), ' ', per.primer_nombre, ' ', COALESCE(per.segundo_nombre, '')) AS nombre_completo
            FROM sw_usuario u
            INNER JOIN sw_persona per ON per.id_persona = u.persona_id
            INNER JOIN sw_usuario_perfil up ON up.id_usuario = u.id_usuario
            INNER JOIN sw_perfil pf ON pf.id_perfil = up.id_perfil
            WHERE UPPER(pf.pe_nombre) = 'INSPECCION'
              AND u.us_activo = 1
            ORDER BY per.primer_apellido ASC, per.primer_nombre ASC
        ")->get();

        return $this->view('admin.paralelos_inspectores.index', compact(
            'title',
            'paralelos',
            'inspectores'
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
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idUsuario        = (int) ($_POST['id_usuario'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idPeriodoLectivo <= 0) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Tu sesión ha expirado. Vuelve a iniciar sesión.'
            ], 401);
        }

        if ($idParalelo <= 0 || $idUsuario <= 0) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Debe seleccionar un paralelo y un inspector.'
            ], 422);
        }

        if ($this->model->existeAsociacion($idParalelo, $idPeriodoLectivo)) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'El paralelo seleccionado ya tiene un inspector asociado en este período.'
            ], 422);
        }

        try {
            $this->model->create([
                'id_periodo_lectivo' => $idPeriodoLectivo,
                'id_paralelo'        => $idParalelo,
                'id_usuario'         => $idUsuario
            ]);

            return $this->jsonResponse([
                'ok'      => true,
                'message' => 'Inspector asociado al paralelo correctamente.'
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Error al asociar: ' . $e->getMessage()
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
