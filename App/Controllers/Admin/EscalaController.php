<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\EscalaCabecera;
use App\Models\Admin\EscalaDetalle;

class EscalaController extends Controller
{
    protected EscalaCabecera $cabeceraModel;
    protected EscalaDetalle $detalleModel;

    public function __construct()
    {
        parent::__construct();
        $this->cabeceraModel = new EscalaCabecera();
        $this->detalleModel = new EscalaDetalle();
    }

    public function index()
    {
        $title = "Escalas de Calificaciones";
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $escalas = $this->cabeceraModel->obtenerPorPeriodo($idPeriodoLectivo);
        $subniveles = $this->cabeceraModel->query("SELECT id, nombre FROM sw_sub_nivel_educacion ORDER BY id ASC")->get();

        return $this->view('admin.escalas.index', compact('title', 'escalas', 'subniveles'));
    }

    public function listarDetalles(int $idEscala)
    {
        header('Content-Type: application/json');
        $detalles = $this->detalleModel->obtenerPorEscala($idEscala);
        return json_encode(['ok' => true, 'detalles' => $detalles]);
    }

    public function storeCabecera()
    {
        header('Content-Type: application/json');
        $input = $_POST ?? [];
        $input['id_periodo_lectivo'] = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if (!$this->cabeceraModel->validate($input)) {
            return json_encode(['ok' => false, 'errors' => $this->cabeceraModel->errors]);
        }

        $this->cabeceraModel->create([
            'id_periodo_lectivo' => $input['id_periodo_lectivo'],
            'subnivel_id'        => !empty($input['subnivel_id']) ? (int) $input['subnivel_id'] : null,
            'es_nombre'          => trim($input['es_nombre']),
            'es_tipo'            => $input['es_tipo'],
            'es_activo'          => 1
        ]);

        return json_encode(['ok' => true, 'mensaje' => 'Escala creada correctamente.']);
    }

    public function storeDetalle()
    {
        header('Content-Type: application/json');
        $input = $_POST ?? [];

        if (!$this->detalleModel->validate($input)) {
            return json_encode(['ok' => false, 'errors' => $this->detalleModel->errors]);
        }

        $min = number_format((float) $input['ec_nota_minima'], 2, '.', '');
        $max = number_format((float) $input['ec_nota_maxima'], 2, '.', '');

        $this->detalleModel->create([
            'id_escala'       => (int) $input['id_escala'],
            'ec_cualitativa'  => trim($input['ec_cualitativa']),
            'ec_cuantitativa' => trim($input['ec_cuantitativa'] ?? "{$min} - {$max}"),
            'ec_equivalencia' => strtoupper(trim($input['ec_equivalencia'])),
            'ec_nota_minima'  => $min,
            'ec_nota_maxima'  => $max,
            'ec_color'        => trim($input['ec_color'] ?? '#333333'),
            'ec_orden'        => (int) ($input['ec_orden'] ?? 1)
        ]);

        return json_encode(['ok' => true, 'mensaje' => 'Rango de calificación agregado con éxito.']);
    }

    public function destroyDetalle(int $id)
    {
        header('Content-Type: application/json');
        $ok = $this->detalleModel->delete($id);
        return json_encode([
            'success' => (bool) $ok,
            'mensaje' => $ok ? 'Rango eliminado correctamente.' : 'No se pudo eliminar el registro.'
        ]);
    }

    public function updateCabecera(int $id)
    {
        header('Content-Type: application/json');
        $input = $_POST ?? [];

        if (!$this->cabeceraModel->validate($input, $id)) {
            return json_encode(['ok' => false, 'errors' => $this->cabeceraModel->errors]);
        }

        $this->cabeceraModel->update($id, [
            'subnivel_id' => !empty($input['subnivel_id']) ? (int) $input['subnivel_id'] : null,
            'es_nombre'   => trim($input['es_nombre']),
            'es_tipo'     => $input['es_tipo'],
            'es_activo'   => isset($input['es_activo']) ? (int) $input['es_activo'] : 1
        ]);

        return json_encode(['ok' => true, 'mensaje' => 'Escala actualizada correctamente.']);
    }

    public function destroyCabecera(int $id)
    {
        header('Content-Type: application/json');
        // Elimina primero los detalles asociados (si no hay ON DELETE CASCADE en BD)
        $this->detalleModel->query("DELETE FROM sw_escala_detalle WHERE id_escala = ?", [$id], 'i');
        $ok = $this->cabeceraModel->delete($id);

        return json_encode([
            'ok'      => (bool) $ok,
            'mensaje' => $ok ? 'Escala eliminada correctamente.' : 'No se pudo eliminar la escala.'
        ]);
    }

    public function updateDetalle(int $id)
    {
        header('Content-Type: application/json');
        $input = $_POST ?? [];

        if (!$this->detalleModel->validate($input, $id)) {
            return json_encode(['ok' => false, 'errors' => $this->detalleModel->errors]);
        }

        $min = number_format((float) $input['ec_nota_minima'], 2, '.', '');
        $max = number_format((float) $input['ec_nota_maxima'], 2, '.', '');

        $this->detalleModel->update($id, [
            'ec_cualitativa'  => trim($input['ec_cualitativa']),
            'ec_cuantitativa' => trim($input['ec_cuantitativa'] ?? "{$min} - {$max}"),
            'ec_equivalencia' => strtoupper(trim($input['ec_equivalencia'])),
            'ec_nota_minima'  => $min,
            'ec_nota_maxima'  => $max,
            'ec_color'        => trim($input['ec_color'] ?? '#333333'),
            'ec_orden'        => (int) ($input['ec_orden'] ?? 1)
        ]);

        return json_encode(['ok' => true, 'mensaje' => 'Rango actualizado con éxito.']);
    }
}
