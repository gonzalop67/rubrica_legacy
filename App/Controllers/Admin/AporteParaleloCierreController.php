<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\AporteParaleloCierre;

class AporteParaleloCierreController extends Controller
{
    protected AporteParaleloCierre $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new AporteParaleloCierre();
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
        $title = 'Abrir / Cerrar Periodos de Evaluación';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        // 1. Períodos de evaluación del período lectivo actual
        $periodosEvaluacion = $this->model->query("
            SELECT id_periodo_evaluacion, pe_nombre 
            FROM sw_periodo_evaluacion 
            WHERE id_periodo_lectivo = ? 
            ORDER BY pe_orden ASC, id_periodo_evaluacion ASC
        ", [$idPeriodoLectivo], 'i')->get();

        // 2. Paralelos del período lectivo actual (adaptado a sw_sub_nivel_educacion)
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

        return $this->view('admin.cierres_periodos.index', compact(
            'title',
            'periodosEvaluacion',
            'paralelos'
        ));
    }

    public function listar()
    {
        $idPeriodoEvaluacion = (int) ($_POST['id_periodo_evaluacion'] ?? $_GET['id_periodo_evaluacion'] ?? 0);
        $idParalelo          = (int) ($_POST['id_paralelo'] ?? $_GET['id_paralelo'] ?? 0);

        if ($idPeriodoEvaluacion <= 0 || $idParalelo <= 0) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Debe seleccionar un período de evaluación y un paralelo.'
            ], 422);
        }

        $items = $this->model->getPorPeriodoYParalelo($idPeriodoEvaluacion, $idParalelo);

        return $this->jsonResponse([
            'ok'    => true,
            'items' => $items
        ]);
    }

    public function actualizar()
    {
        $idAporteEvaluacion = (int) ($_POST['id_aporte_evaluacion'] ?? 0);
        $idParalelo          = (int) ($_POST['id_paralelo'] ?? 0);
        $apNombre            = trim($_POST['ap_nombre'] ?? '');
        $fechaApertura       = trim($_POST['fecha_apertura'] ?? '');
        $fechaCierre         = trim($_POST['fecha_cierre'] ?? '');

        if ($idAporteEvaluacion <= 0 || $idParalelo <= 0 || $fechaApertura === '' || $fechaCierre === '') {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Las fechas de apertura y cierre son obligatorias.'
            ], 422);
        }

        if ($fechaApertura > $fechaCierre) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'La fecha de apertura no puede ser posterior a la fecha de cierre.'
            ], 422);
        }

        try {
            $nuevoEstado = $this->model->actualizarFechasYEstado(
                $idAporteEvaluacion,
                $idParalelo,
                $fechaApertura,
                $fechaCierre
            );

            return $this->jsonResponse([
                'ok'      => true,
                'estado'  => $nuevoEstado,
                'message' => "Aporte de Evaluación {$apNombre} actualizado exitosamente."
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Error al actualizar fechas: ' . $e->getMessage()
            ], 500);
        }
    }

    public function procesarMasivo()
    {
        $idsCierre   = $_POST['checkbox_value'] ?? [];
        $fechaCierre = trim($_POST['fecha_cierre'] ?? '');

        if (!is_array($idsCierre) || empty($idsCierre)) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Debe seleccionar al menos un registro.'
            ], 422);
        }

        if ($fechaCierre === '') {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Debes ingresar una fecha de cierre.'
            ], 422);
        }

        try {
            $contador = $this->model->procesarCierreMasivo($idsCierre, $fechaCierre);

            $texto = ($contador === 1)
                ? "Se procesó {$contador} registro correctamente."
                : "Se procesaron {$contador} registros correctamente.";

            return $this->jsonResponse([
                'ok'       => true,
                'contador' => $contador,
                'message'  => $texto
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'ok'      => false,
                'message' => 'Error al procesar el cierre masivo: ' . $e->getMessage()
            ], 500);
        }
    }
}
