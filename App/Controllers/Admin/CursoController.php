<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\Curso;

class CursoController extends Controller
{
    protected Curso $cursoModel;

    public function __construct()
    {
        parent::__construct();
        $this->cursoModel = new Curso();
    }

    public function index()
    {
        $title = 'Gestión de Cursos y Grados';
        $cursos = $this->cursoModel->obtenerCursosCompletos();
        $especialidades = $this->cursoModel->obtenerEspecialidadesActivas();

        return $this->view('admin.cursos.index', compact('title', 'cursos', 'especialidades'));
    }

    public function store()
    {
        header('Content-Type: application/json');
        $input = $_POST ?? [];

        if (!$this->cursoModel->validate($input)) {
            return json_encode([
                'ok'     => false,
                'errors' => $this->cursoModel->errors
            ]);
        }

        // Calcular automáticamente el siguiente secuencial de cu_orden
        $resOrden = $this->cursoModel->query(
            "SELECT IFNULL(MAX(cu_orden), 0) + 1 AS siguiente_orden FROM sw_curso"
        )->first();
        $siguienteOrden = (int) ($resOrden['siguiente_orden'] ?? 1);

        $nombreLimpio = mb_substr(preg_replace('/\s+/', ' ', trim($input['nombre'])), 0, 64, 'UTF-8');
        $shortName    = mb_substr(preg_replace('/\s+/', ' ', trim($input['shortname'] ?? $nombreLimpio)), 0, 64, 'UTF-8');
        $abreviatura  = mb_substr(mb_strtoupper(trim($input['abreviatura']), 'UTF-8'), 0, 24, 'UTF-8');

        $datos = [
            'id_especialidad'   => (int) $input['id_especialidad'],
            'cu_nombre'         => $nombreLimpio,
            'cu_shortname'      => $shortName,
            'cu_abreviatura'    => $abreviatura,
            'cu_orden'          => $siguienteOrden,
            'id_curso_superior' => (int) ($input['id_curso_superior'] ?? 0)
        ];

        try {
            $this->cursoModel->beginTransaction();
            $this->cursoModel->create($datos);
            $this->cursoModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Curso registrado con éxito.'
            ]);
        } catch (\Throwable $e) {
            $this->cursoModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Error al guardar el curso: ' . $e->getMessage()
            ]);
        }
    }

    public function update($id)
    {
        header('Content-Type: application/json');
        $input = $_POST ?? [];
        $idCurso = (int) $id;

        if (!$this->cursoModel->validate($input, $idCurso)) {
            return json_encode([
                'ok'     => false,
                'errors' => $this->cursoModel->errors
            ]);
        }

        $especialidadId = (int) $input['id_especialidad'];
        $nombreLimpio   = mb_substr(preg_replace('/\s+/', ' ', trim($input['nombre'])), 0, 64, 'UTF-8');
        $shortName      = mb_substr(preg_replace('/\s+/', ' ', trim($input['shortname'] ?? $nombreLimpio)), 0, 64, 'UTF-8');
        $abreviatura    = mb_substr(mb_strtoupper(trim($input['abreviatura']), 'UTF-8'), 0, 24, 'UTF-8');
        $cursoSuperior  = (int) ($input['id_curso_superior'] ?? 0);

        try {
            $this->cursoModel->beginTransaction();

            $sql = "UPDATE sw_curso 
                       SET id_especialidad = ?, cu_nombre = ?, cu_shortname = ?, cu_abreviatura = ?, id_curso_superior = ?
                     WHERE id_curso = ?";
            $this->cursoModel->query($sql, [
                $especialidadId,
                $nombreLimpio,
                $shortName,
                $abreviatura,
                $cursoSuperior,
                $idCurso
            ], 'isssii');

            $this->cursoModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Curso actualizado con éxito.'
            ]);
        } catch (\Throwable $e) {
            $this->cursoModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Error al actualizar el curso: ' . $e->getMessage()
            ]);
        }
    }

    public function destroy($id)
    {
        header('Content-Type: application/json');
        $idCurso = (int) $id;

        try {
            $this->cursoModel->beginTransaction();
            $this->cursoModel->delete($idCurso);
            $this->cursoModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Curso eliminado correctamente.'
            ]);
        } catch (\Throwable $e) {
            $this->cursoModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'No se puede eliminar este curso porque tiene paralelos o mallas asociadas.'
            ]);
        }
    }

    public function reordenar()
    {
        header('Content-Type: application/json');
        $payload = json_decode(file_get_contents('php://input'), true);
        $positions = $payload['positions'] ?? [];

        if (empty($positions) || !is_array($positions)) {
            return json_encode(['ok' => false, 'mensaje' => 'No se recibieron posiciones válidas.']);
        }

        try {
            $this->cursoModel->beginTransaction();

            $sql = "UPDATE sw_curso SET cu_orden = ? WHERE id_curso = ?";
            foreach ($positions as $pos) {
                $idCurso = (int) ($pos[0] ?? 0);
                $orden   = (int) ($pos[1] ?? 0);

                if ($idCurso > 0) {
                    $this->cursoModel->query($sql, [$orden, $idCurso], 'ii');
                }
            }

            $this->cursoModel->commit();
            return json_encode(['ok' => true, 'mensaje' => 'Orden actualizado correctamente.']);
        } catch (\Throwable $e) {
            $this->cursoModel->rollBack();
            return json_encode(['ok' => false, 'mensaje' => 'Error al actualizar el orden: ' . $e->getMessage()]);
        }
    }
}
