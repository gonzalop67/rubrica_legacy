<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\Area;
use App\Models\Admin\Asignatura;

class AsignaturaController extends Controller
{
    protected Area $areaModel;
    protected Asignatura $asignaturaModel;

    public function __construct()
    {
        parent::__construct();
        $this->areaModel = new Area;
        $this->asignaturaModel = new Asignatura;
    }

    public function index()
    {
        $title = 'Listado de Asignaturas';
        $buscar = $_GET['buscar'] ?? '';
        $asignaturas = $this->asignaturaModel->obtenerAsignaturasPlanas($buscar);
        $areas = $this->areaModel->orderBy('ar_nombre', 'ASC')->get();

        return $this->view('admin.asignaturas.index', compact('title', 'areas', 'asignaturas', 'buscar'));
    }

    public function store()
    {
        header('Content-Type: application/json');
        $input = $_POST ?? [];

        if (!$this->asignaturaModel->validate($input)) {
            return json_encode([
                'ok'     => false,
                'errors' => $this->asignaturaModel->errors
            ]);
        }

        $nombreLimpio = mb_substr(preg_replace('/\s+/', ' ', trim($input['nombre'] ?? '')), 0, 84, 'UTF-8');
        $codigoLimpio = mb_substr(mb_strtoupper(trim($input['codigo'] ?? ''), 'UTF-8'), 0, 12, 'UTF-8');
        $shortName    = mb_substr(preg_replace('/\s+/', ' ', trim($input['shortname'] ?? $nombreLimpio)), 0, 45, 'UTF-8');

        $datos = [
            'id_area'            => (int) ($input['area_id'] ?? 0),
            'id_tipo_asignatura' => (int) ($input['tipo_asignatura_id'] ?? 1),
            'as_nombre'          => $nombreLimpio,
            'as_abreviatura'     => $codigoLimpio,
            'as_shortname'       => $shortName,
            'as_curricular'      => isset($input['curricular']) ? (int) $input['curricular'] : 0
        ];

        try {
            $this->asignaturaModel->beginTransaction();
            $this->asignaturaModel->create($datos);
            $this->asignaturaModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Asignatura registrada con éxito.'
            ]);
        } catch (\Throwable $e) {
            $this->asignaturaModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Ocurrió un error inesperado: ' . $e->getMessage()
            ]);
        }
    }

    public function update(int $id)
    {
        header('Content-Type: application/json');
        $input = $_POST ?? [];

        if (!$this->asignaturaModel->validate($input, $id)) {
            return json_encode([
                'ok'     => false,
                'errors' => $this->asignaturaModel->errors
            ]);
        }

        $nombreLimpio = mb_substr(preg_replace('/\s+/', ' ', trim($input['nombre'] ?? '')), 0, 84, 'UTF-8');
        $codigoLimpio = mb_substr(mb_strtoupper(trim($input['codigo'] ?? ''), 'UTF-8'), 0, 12, 'UTF-8');
        $shortName    = mb_substr(preg_replace('/\s+/', ' ', trim($input['shortname'] ?? $nombreLimpio)), 0, 45, 'UTF-8');
        $areaId       = (int) ($input['area_id'] ?? 0);
        $tipoId       = (int) ($input['tipo_asignatura_id'] ?? 1);
        $curricular   = isset($input['curricular']) ? (int) $input['curricular'] : 0;

        try {
            $this->asignaturaModel->beginTransaction();

            $sql = "UPDATE sw_asignatura 
                    SET id_area = ?, id_tipo_asignatura = ?, as_nombre = ?, 
                        as_abreviatura = ?, as_shortname = ?, as_curricular = ?
                    WHERE id_asignatura = ?";
            $this->asignaturaModel->query($sql, [
                $areaId, $tipoId, $nombreLimpio, $codigoLimpio, $shortName, $curricular, $id
            ], 'iisssii');

            $this->asignaturaModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Asignatura actualizada con éxito.'
            ]);
        } catch (\Throwable $e) {
            $this->asignaturaModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Error al actualizar: ' . $e->getMessage()
            ]);
        }
    }

    public function destroy(int $id)
    {
        header('Content-Type: application/json');
        try {
            $this->asignaturaModel->beginTransaction();
            $this->asignaturaModel->delete($id);
            $this->asignaturaModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Asignatura eliminada correctamente.'
            ]);
        } catch (\Throwable $e) {
            $this->asignaturaModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'No se puede eliminar esta asignatura porque ya está asociada a cursos o calificaciones.'
            ]);
        }
    }
}
