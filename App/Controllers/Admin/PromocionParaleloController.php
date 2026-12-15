<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\PromocionAutomatica;

class PromocionParaleloController extends Controller
{
    protected PromocionAutomatica $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new PromocionAutomatica();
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
        $title = 'Asociar Paralelos para Promoción Automática';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        // 1. Paralelos del período lectivo actual
        $paralelosActuales = $this->consultarParalelosPorPeriodo($idPeriodoLectivo);

        // 2. Paralelos del período lectivo anterior (mismo subnivel y oferta)
        $idPeriodoAnterior = $this->model->obtenerPeriodoAnterior($idPeriodoLectivo);
        $paralelosAnteriores = $idPeriodoAnterior > 0
            ? $this->consultarParalelosPorPeriodo($idPeriodoAnterior)
            : [];

        return $this->view('admin.promocion_paralelos.index', compact(
            'title',
            'paralelosActuales',
            'paralelosAnteriores'
        ));
    }

    private function consultarParalelosPorPeriodo(int $idPeriodo): array
    {
        if ($idPeriodo <= 0) {
            return [];
        }

        return $this->model->query("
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
        ", [$idPeriodo], 'i')->get();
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
        $idParaleloActual   = (int) ($_POST['id_paralelo_actual'] ?? 0);
        $idParaleloAnterior = (int) ($_POST['id_paralelo_anterior'] ?? 0);
        $idPeriodoLectivo   = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idPeriodoLectivo <= 0) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Tu sesión ha expirado. Vuelve a iniciar sesión.'
            ], 401);
        }

        if ($idParaleloActual <= 0 || $idParaleloAnterior <= 0) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Debe seleccionar tanto el paralelo actual como el paralelo anterior.'
            ], 422);
        }

        if ($this->model->existeAsociacion($idParaleloActual, $idParaleloAnterior)) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'El Paralelo Actual ya está asociado con el Paralelo Anterior.'
            ], 422);
        }

        try {
            $this->model->create([
                'id_periodo_lectivo'   => $idPeriodoLectivo,
                'id_paralelo_actual'   => $idParaleloActual,
                'id_paralelo_anterior' => $idParaleloAnterior
            ]);

            return $this->jsonResponse([
                'ok'      => true,
                'message' => 'Asociación entre paralelo actual y anterior registrada correctamente.'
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
