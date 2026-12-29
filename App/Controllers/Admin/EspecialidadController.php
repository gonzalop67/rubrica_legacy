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

        // Calcular automáticamente el siguiente secuencial
        $resOrden = $this->especialidadModel->query(
            "SELECT IFNULL(MAX(es_orden), 0) + 1 AS siguiente_orden FROM sw_especialidad"
        )->first();
        $siguienteOrden = (int) ($resOrden['siguiente_orden'] ?? 1);

        $datos = [
            'subnivel_id'       => (int) $input['subnivel_id'],
            'id_tipo_educacion' => $tipoEducacionRespaldo,
            'es_nombre'         => mb_substr(preg_replace('/\s+/', ' ', trim($input['nombre'])), 0, 64, 'UTF-8'),
            'es_figura'         => mb_substr(preg_replace('/\s+/', ' ', trim($input['figura'])), 0, 50, 'UTF-8'),
            'es_abreviatura'    => mb_substr(mb_strtoupper(trim($input['abreviatura']), 'UTF-8'), 0, 50, 'UTF-8'),
            'es_orden'          => $siguienteOrden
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

        try {
            $this->especialidadModel->beginTransaction();

            // No tocamos es_orden al actualizar para respetar el orden establecido por drag & drop
            $sql = "UPDATE sw_especialidad 
                       SET subnivel_id = ?, es_nombre = ?, es_figura = ?, es_abreviatura = ?
                     WHERE id_especialidad = ?";
            $this->especialidadModel->query($sql, [
                $subnivelId,
                $nombre,
                $figura,
                $abreviatura,
                $idEspecialidad
            ], 'isssi');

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

    /**
     * Actualiza el orden secuencial (es_orden) de las especialidades mediante drag & drop.
     */
    public function reordenar()
    {
        header('Content-Type: application/json; charset=utf-8');

        $payload = json_decode(file_get_contents('php://input'), true);
        $ordenIds = $payload['orden'] ?? [];

        if (empty($ordenIds) || !is_array($ordenIds)) {
            return json_encode([
                'success' => false,
                'mensaje' => 'No se recibió una lista válida de especialidades para ordenar.'
            ]);
        }

        try {
            $this->especialidadModel->beginTransaction();

            foreach ($ordenIds as $index => $idEspecialidad) {
                $nuevoOrden = $index + 1;
                $id = (int) $idEspecialidad;

                if ($id > 0) {
                    $this->especialidadModel->query(
                        "UPDATE sw_especialidad SET es_orden = ? WHERE id_especialidad = ?",
                        [$nuevoOrden, $id],
                        'ii'
                    );
                }
            }

            $this->especialidadModel->commit();

            return json_encode([
                'success' => true,
                'mensaje' => 'Orden de especialidades actualizado correctamente.'
            ]);
        } catch (\Throwable $e) {
            $this->especialidadModel->rollBack();
            return json_encode([
                'success' => false,
                'mensaje' => 'Error al actualizar el orden: ' . $e->getMessage()
            ]);
        }
    }
}
