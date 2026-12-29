<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\Paralelo;

class ParaleloController extends Controller
{
    protected Paralelo $paraleloModel;

    public function __construct()
    {
        parent::__construct();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->paraleloModel = new Paralelo();
    }

    public function index()
    {
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $title = 'Gestión de Paralelos';

        $paralelos = $this->paraleloModel->obtenerParalelosPorPeriodo($idPeriodoLectivo);
        $cursos    = $this->paraleloModel->obtenerCursosActivos();
        $jornadas  = $this->paraleloModel->obtenerJornadas();

        return $this->view('admin.paralelos.index', compact('title', 'paralelos', 'cursos', 'jornadas'));
    }

    public function store()
    {
        header('Content-Type: application/json');
        $input = $_POST ?? [];
        $input['id_periodo_lectivo'] = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if (!$this->paraleloModel->validate($input)) {
            return json_encode([
                'ok'     => false,
                'errors' => $this->paraleloModel->errors
            ]);
        }

        // Calcular automáticamente el siguiente secuencial dentro del período lectivo activo
        $resOrden = $this->paraleloModel->query(
            "SELECT IFNULL(MAX(pa_orden), 0) + 1 AS siguiente_orden 
               FROM sw_paralelo 
              WHERE id_periodo_lectivo = ?",
            [$input['id_periodo_lectivo']],
            'i'
        )->first();
        $siguienteOrden = (int) ($resOrden['siguiente_orden'] ?? 1);

        $datos = [
            'id_periodo_lectivo' => $input['id_periodo_lectivo'],
            'id_curso'           => (int) $input['id_curso'],
            'id_jornada'         => (int) $input['id_jornada'],
            'pa_nombre'          => mb_substr(mb_strtoupper(trim($input['pa_nombre']), 'UTF-8'), 0, 5, 'UTF-8'),
            'pa_orden'           => $siguienteOrden
        ];

        try {
            $this->paraleloModel->beginTransaction();
            $this->paraleloModel->create($datos);
            $this->paraleloModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Paralelo registrado con éxito.'
            ]);
        } catch (\Throwable $e) {
            $this->paraleloModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Error al guardar el paralelo: ' . $e->getMessage()
            ]);
        }
    }

    public function update($id)
    {
        header('Content-Type: application/json');
        $input = $_POST ?? [];
        $idParalelo = (int) $id;
        $input['id_periodo_lectivo'] = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if (!$this->paraleloModel->validate($input, $idParalelo)) {
            return json_encode([
                'ok'     => false,
                'errors' => $this->paraleloModel->errors
            ]);
        }

        $idCurso   = (int) $input['id_curso'];
        $idJornada = (int) $input['id_jornada'];
        $nombre    = mb_substr(mb_strtoupper(trim($input['pa_nombre']), 'UTF-8'), 0, 5, 'UTF-8');

        try {
            $this->paraleloModel->beginTransaction();

            // Mantiene el pa_orden actual establecido mediante drag & drop
            $sql = "UPDATE sw_paralelo 
                       SET id_curso = ?, id_jornada = ?, pa_nombre = ?
                     WHERE id_paralelo = ?";
            $this->paraleloModel->query($sql, [
                $idCurso,
                $idJornada,
                $nombre,
                $idParalelo
            ], 'iisi');

            $this->paraleloModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Paralelo actualizado con éxito.'
            ]);
        } catch (\Throwable $e) {
            $this->paraleloModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Error al actualizar el paralelo: ' . $e->getMessage()
            ]);
        }
    }

    public function destroy($id)
    {
        header('Content-Type: application/json');
        $idParalelo = (int) $id;

        try {
            $this->paraleloModel->beginTransaction();
            $this->paraleloModel->delete($idParalelo);
            $this->paraleloModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Paralelo eliminado correctamente.'
            ]);
        } catch (\Throwable $e) {
            $this->paraleloModel->rollBack();
            return json_encode([
                'ok'      => false,
                'mensaje' => 'No se puede eliminar este paralelo porque tiene estudiantes o calificaciones asociadas.'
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
            $this->paraleloModel->beginTransaction();

            $sql = "UPDATE sw_paralelo SET pa_orden = ? WHERE id_paralelo = ?";
            foreach ($positions as $pos) {
                $idParalelo = (int) ($pos[0] ?? 0);
                $orden      = (int) ($pos[1] ?? 0);

                if ($idParalelo > 0) {
                    $this->paraleloModel->query($sql, [$orden, $idParalelo], 'ii');
                }
            }

            $this->paraleloModel->commit();
            return json_encode(['ok' => true, 'mensaje' => 'Orden actualizado correctamente.']);
        } catch (\Throwable $e) {
            $this->paraleloModel->rollBack();
            return json_encode(['ok' => false, 'mensaje' => 'Error al reordenar: ' . $e->getMessage()]);
        }
    }
}
