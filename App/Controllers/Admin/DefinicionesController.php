<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\PeriodoLectivo;
use App\Models\Admin\SubnivelEducacion;

class DefinicionesController extends Controller
{
    protected PeriodoLectivo $lectivoModel;
    protected SubnivelEducacion $subnivelModel;

    public function __construct()
    {
        parent::__construct();
        $this->lectivoModel = new PeriodoLectivo();
        $this->subnivelModel = new SubnivelEducacion();
    }

    public function index()
    {
        $title = 'Panel Periodos Académicos';

        return $this->view('admin.panel_periodos.index', compact('title'));
    }

    /**
     * Helper para retornar respuestas JSON limpias
     */
    private function jsonResponse(mixed $data, int $statusCode = 200): never
    {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($statusCode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Retorna los subniveles de educación activos (para el filtro principal)
     */
    public function getSubniveles()
    {
        $sql = "SELECT * FROM sw_sub_nivel_educacion WHERE deleted_at IS NULL ORDER BY id ASC";
        $subniveles = $this->subnivelModel->query($sql)->get();

        return $this->jsonResponse($subniveles);
    }

    /**
     * Retorna los años lectivos filtrados por subnivel_id
     */
        /**
     * Retorna los años lectivos filtrados por subnivel_id
     */
    public function getLectivosPorSubnivel(int $subnivelId)
    {
        $sql = "SELECT 
                    id_periodo_lectivo AS id,
                    pe_nombre AS nombre,
                    pe_fecha_inicio AS fecha_inicio,
                    pe_fecha_fin AS fecha_fin,
                    pe_estado AS estado
                FROM sw_periodo_lectivo 
                WHERE subnivel_id = ? 
                ORDER BY pe_fecha_inicio DESC";

        $lectivos = $this->lectivoModel->query($sql, [$subnivelId])->get();

        return $this->jsonResponse($lectivos);
    }

    /**
     * Guarda un nuevo año lectivo vinculado al subnivel seleccionado
     */
    public function storeLectivo()
    {
        $subnivelId  = $_POST['subnivel_id'] ?? null;
        $nombre      = trim($_POST['nombre'] ?? '');
        $fechaInicio = $_POST['fecha_inicio'] ?? '';
        $fechaFin    = $_POST['fecha_fin'] ?? '';
        $estado      = $_POST['estado'] ?? 'A';

        if (empty($subnivelId) || empty($nombre) || empty($fechaInicio) || empty($fechaFin)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Todos los campos obligatorios deben estar completos.'
            ], 422);
        }

        if ($fechaInicio >= $fechaFin) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'La fecha de inicio debe ser anterior a la fecha de finalización.'
            ], 422);
        }

        try {
            $this->lectivoModel->create([
                'subnivel_id'     => (int) $subnivelId,
                'pe_nombre'       => $nombre,
                'pe_anio_inicio'  => (int) date('Y', strtotime($fechaInicio)),
                'pe_anio_fin'     => (int) date('Y', strtotime($fechaFin)),
                'pe_fecha_inicio' => $fechaInicio,
                'pe_fecha_fin'    => $fechaFin,
                'pe_estado'       => $estado // Se guarda 'A' o 'T'
            ]);

            return $this->jsonResponse([
                'success' => true,
                'message' => 'Año lectivo registrado correctamente.'
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Error al guardar: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Elimina un año lectivo por su ID
     */
    public function eliminarLectivo(int $id)
    {
        try {
            $eliminado = $this->lectivoModel->delete($id);

            if (!$eliminado) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'No se encontró el registro o no se pudo eliminar.'
                ], 404);
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => 'Año lectivo eliminado correctamente.'
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'No se puede eliminar este año lectivo porque tiene registros asociados.'
            ], 400);
        }
    }
}
