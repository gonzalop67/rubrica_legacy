<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\Especialidad;

class EspecialidadController extends Controller
{
    protected Especialidad $especialidadModel;

    public function __construct()
    {
        parent::__construct();
        $this->especialidadModel = new Especialidad();
    }

    public function index()
    {
        $title = 'Gestión de Especialidades';
        $especialidades = $this->especialidadModel->obtenerEspecialidadesConSubnivel();
        $subniveles = $this->especialidadModel->obtenerSubnivelesActivos();

        return $this->view('admin.especialidades.index', compact('title', 'especialidades', 'subniveles'));
    }

    public function store()
    {
        header('Content-Type: application/json');
        $input = $_POST ?? [];

        if (!$this->especialidadModel->validate($input)) {
            return json_encode([
                'ok'     => false,
                'errors' => $this->especialidadModel->errors
            ]);
        }

        // Respaldo para columna legacy id_tipo_educacion si sigue siendo NOT NULL
        $tipoEducacionRespaldo = $this->obtenerTipoEducacionRespaldo();

        $datos = [
            'subnivel_id'       => (int) $input['subnivel_id'],
            'id_tipo_educacion' => $tipoEducacionRespaldo,
            'es_nombre'         => mb_substr(preg_replace('/\s+/', ' ', trim($input['nombre'])), 0, 64, 'UTF-8'),
            'es_figura'         => mb_substr(preg_replace('/\s+/', ' ', trim($input['figura'])), 0, 50, 'UTF-8'),
            'es_abreviatura'    => mb_substr(mb_strtoupper(trim($input['abreviatura']), 'UTF-8'), 0, 50, 'UTF-8'),
            'es_orden'          => (int) ($input['orden'] ?? 0)
        ];

        try {
            $this->especialidadModel->beginTransaction();
            $this->especialidadModel->create($datos);
            $this->especialidadModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Especialidad registrada con éxito.'
            ]);
        } catch (\Throwable $e) {
            $this->especialidadModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Error al guardar: ' . $e->getMessage()
            ]);
        }
    }

    public function update($id)
    {
        header('Content-Type: application/json');
        $input = $_POST ?? [];
        $idEspecialidad = (int) $id;

        if (!$this->especialidadModel->validate($input, $idEspecialidad)) {
            return json_encode([
                'ok'     => false,
                'errors' => $this->especialidadModel->errors
            ]);
        }

        $subnivelId  = (int) $input['subnivel_id'];
        $nombre      = mb_substr(preg_replace('/\s+/', ' ', trim($input['nombre'])), 0, 64, 'UTF-8');
        $figura      = mb_substr(preg_replace('/\s+/', ' ', trim($input['figura'])), 0, 50, 'UTF-8');
        $abreviatura = mb_substr(mb_strtoupper(trim($input['abreviatura']), 'UTF-8'), 0, 50, 'UTF-8');
        $orden       = (int) ($input['orden'] ?? 0);

        try {
            $this->especialidadModel->beginTransaction();

            $sql = "UPDATE sw_especialidad 
                    SET subnivel_id = ?, es_nombre = ?, es_figura = ?, es_abreviatura = ?, es_orden = ?
                    WHERE id_especialidad = ?";
            $this->especialidadModel->query($sql, [
                $subnivelId, $nombre, $figura, $abreviatura, $orden, $idEspecialidad
            ], 'isssii');

            $this->especialidadModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Especialidad actualizada con éxito.'
            ]);
        } catch (\Throwable $e) {
            $this->especialidadModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Error al actualizar: ' . $e->getMessage()
            ]);
        }
    }

    public function destroy($id)
    {
        header('Content-Type: application/json');
        $idEspecialidad = (int) $id;

        try {
            $this->especialidadModel->beginTransaction();
            $this->especialidadModel->delete($idEspecialidad);
            $this->especialidadModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Especialidad eliminada correctamente.'
            ]);
        } catch (\Throwable $e) {
            $this->especialidadModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'No se puede eliminar esta especialidad porque tiene cursos o estudiantes asociados.'
            ]);
        }
    }

    private function obtenerTipoEducacionRespaldo(): int
    {
        $res = $this->especialidadModel->query("SELECT id_tipo_educacion FROM sw_tipo_educacion ORDER BY id_tipo_educacion DESC LIMIT 1")->get();
        return !empty($res) ? (int) $res[0]['id_tipo_educacion'] : 1;
    }
}
