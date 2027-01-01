<?php

namespace App\Controllers\Autoridad;

use App\Controllers\Controller;
use App\Models\Autoridad\Inasistencia;

class InasistenciaController extends Controller
{
    protected Inasistencia $inasistenciaModel;

    public function __construct()
    {
        parent::__construct();
        $this->inasistenciaModel = new Inasistencia();
    }

    /**
     * Muestra la vista principal de Definición de Inasistencias.
     */
    public function index()
    {
        $title = "Definir Inasistencias";
        $inasistencias = $this->inasistenciaModel->listarOrdenadas();

        return $this->view('autoridad.inasistencias.index', compact('title', 'inasistencias'));
    }

    /**
     * Devuelve el listado actualizado en JSON.
     */
    public function listar()
    {
        header('Content-Type: application/json; charset=utf-8');
        $items = $this->inasistenciaModel->listarOrdenadas();
        return json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Obtiene un registro por ID para editar.
     */
    public function show($id)
    {
        header('Content-Type: application/json; charset=utf-8');
        $item = $this->inasistenciaModel->find((int) $id);

        if (!$item) {
            return json_encode(['ok' => false, 'mensaje' => 'Registro no encontrado.']);
        }

        return json_encode(['ok' => true, 'data' => $item], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Guarda una nueva definición de inasistencia.
     */
    public function store()
    {
        header('Content-Type: application/json; charset=utf-8');

        $nombre      = mb_substr(preg_replace('/\s+/', ' ', trim((string) ($_POST['in_nombre'] ?? ''))), 0, 40, 'UTF-8');
        $abreviatura = mb_substr(mb_strtoupper(trim((string) ($_POST['in_abreviatura'] ?? '')), 'UTF-8'), 0, 10, 'UTF-8');

        if (mb_strlen($nombre, 'UTF-8') < 3) {
            return json_encode(['ok' => false, 'mensaje' => 'El nombre debe contener al menos 3 caracteres.']);
        }
        if ($abreviatura === '') {
            return json_encode(['ok' => false, 'mensaje' => 'Debe ingresar la abreviatura de la inasistencia.']);
        }
        if ($this->inasistenciaModel->existeDuplicado($nombre, $abreviatura)) {
            return json_encode(['ok' => false, 'mensaje' => 'Ya existe una inasistencia con ese nombre o abreviatura.']);
        }

        try {
            $this->inasistenciaModel->create([
                'in_nombre'      => $nombre,
                'in_abreviatura' => $abreviatura
            ]);

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Inasistencia registrada correctamente.'
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Error al guardar: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Actualiza una definición de inasistencia existente.
     */
    public function update($id)
    {
        header('Content-Type: application/json; charset=utf-8');
        $idInasistencia = (int) $id;

        $nombre      = mb_substr(preg_replace('/\s+/', ' ', trim((string) ($_POST['in_nombre'] ?? ''))), 0, 40, 'UTF-8');
        $abreviatura = mb_substr(mb_strtoupper(trim((string) ($_POST['in_abreviatura'] ?? '')), 'UTF-8'), 0, 10, 'UTF-8');

        if ($idInasistencia <= 0 || mb_strlen($nombre, 'UTF-8') < 3 || $abreviatura === '') {
            return json_encode(['ok' => false, 'mensaje' => 'Datos incompletos o inválidos para actualizar.']);
        }

        if ($this->inasistenciaModel->existeDuplicado($nombre, $abreviatura, $idInasistencia)) {
            return json_encode(['ok' => false, 'mensaje' => 'Ya existe otra inasistencia con ese nombre o abreviatura.']);
        }

        try {
            $this->inasistenciaModel->query(
                "UPDATE sw_inasistencia SET in_nombre = ?, in_abreviatura = ? WHERE id_inasistencia = ?",
                [$nombre, $abreviatura, $idInasistencia],
                'ssi'
            );

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Inasistencia actualizada correctamente.'
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Error al actualizar: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Elimina una definición de inasistencia.
     */
    public function destroy($id)
    {
        header('Content-Type: application/json; charset=utf-8');
        $idInasistencia = (int) $id;

        try {
            $this->inasistenciaModel->delete($idInasistencia);

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Inasistencia eliminada correctamente.'
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'ok'      => false,
                'mensaje' => 'No se puede eliminar este registro porque tiene asistencias asociadas.'
            ]);
        }
    }
}
