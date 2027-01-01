<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\HorarioDefinicion;

class HorarioDefController extends Controller
{
    protected HorarioDefinicion $horarioModel;

    public function __construct()
    {
        parent::__construct();
        $this->horarioModel = new HorarioDefinicion();
    }

    /**
     * Vista principal de Definición de Horarios.
     */
    public function index()
    {
        $title = "Definir Horarios";
        $periodos = $this->horarioModel->obtenerPeriodosLectivosVigentes();
        $idPeriodoActual = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        return $this->view('admin.horarios.definir', compact('title', 'periodos', 'idPeriodoActual'));
    }

    /**
     * Devuelve el listado paginado en JSON.
     */
    public function paginar()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idPeriodoLectivo = (int) ($_POST['id_periodo_lectivo'] ?? 0);
        $pagina           = (int) ($_POST['pagina'] ?? 1);

        if ($idPeriodoLectivo <= 0) {
            return json_encode(['ok' => false, 'items' => []]);
        }

        $data = $this->horarioModel->paginarPorPeriodo($idPeriodoLectivo, $pagina, 5);
        $data['ok'] = true;

        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Obtiene una definición de horario con sus bloques horarios para edición.
     */
    public function show($id)
    {
        header('Content-Type: application/json; charset=utf-8');
        $idHorarioDef = (int) $id;

        $registro = $this->horarioModel->obtenerConDetalles($idHorarioDef);
        if (!$registro) {
            return json_encode(['ok' => false, 'mensaje' => 'Registro no encontrado.']);
        }

        return json_encode(['ok' => true, 'data' => $registro], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Crea una nueva definición de horario con sus bloques.
     */
    public function store()
    {
        header('Content-Type: application/json; charset=utf-8');

        $validacion = $this->validarPayload($_POST);
        if ($validacion !== null) {
            return json_encode(['ok' => false, 'titulo' => 'Validación', 'mensaje' => $validacion, 'tipo_mensaje' => 'error']);
        }

        try {
            $this->horarioModel->crearConDetalles(
                $this->extraerCabecera($_POST),
                $_POST['detalle_hora_nombre'],
                $_POST['detalle_hora_inicio'],
                $_POST['detalle_hora_fin']
            );

            return json_encode([
                'ok'           => true,
                'titulo'       => '¡Excelente!',
                'mensaje'      => 'El horario y sus bloques de horas fueron guardados con éxito.',
                'tipo_mensaje' => 'success'
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'ok'           => false,
                'titulo'       => 'Error del Sistema',
                'mensaje'      => 'No se pudo registrar: ' . $e->getMessage(),
                'tipo_mensaje' => 'error'
            ]);
        }
    }

    /**
     * Actualiza una definición de horario existente y sus bloques.
     */
    public function update($id)
    {
        header('Content-Type: application/json; charset=utf-8');
        $idHorarioDef = (int) $id;

        if ($idHorarioDef <= 0) {
            return json_encode(['ok' => false, 'titulo' => 'Error', 'mensaje' => 'ID de horario no válido.', 'tipo_mensaje' => 'error']);
        }

        $validacion = $this->validarPayload($_POST);
        if ($validacion !== null) {
            return json_encode(['ok' => false, 'titulo' => 'Validación', 'mensaje' => $validacion, 'tipo_mensaje' => 'error']);
        }

        try {
            $this->horarioModel->actualizarConDetalles(
                $idHorarioDef,
                $this->extraerCabecera($_POST),
                $_POST['detalle_hora_nombre'],
                $_POST['detalle_hora_inicio'],
                $_POST['detalle_hora_fin']
            );

            return json_encode([
                'ok'           => true,
                'titulo'       => '¡Actualizado!',
                'mensaje'      => 'El horario y sus bloques de horas se actualizaron correctamente.',
                'tipo_mensaje' => 'success'
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'ok'           => false,
                'titulo'       => 'Error al actualizar',
                'mensaje'      => 'No se guardaron los cambios: ' . $e->getMessage(),
                'tipo_mensaje' => 'error'
            ]);
        }
    }

    /**
     * Elimina una definición de horario.
     */
    public function destroy($id)
    {
        header('Content-Type: application/json; charset=utf-8');
        $idHorarioDef = (int) $id;

        try {
            $this->horarioModel->eliminarConDetalles($idHorarioDef);

            return json_encode([
                'ok'           => true,
                'titulo'       => '¡Eliminado!',
                'mensaje'      => 'La definición de horario fue eliminada correctamente.',
                'tipo_mensaje' => 'success'
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'ok'           => false,
                'titulo'       => 'No se puede eliminar',
                'mensaje'      => 'Este horario tiene registros asociados (días o clases): ' . $e->getMessage(),
                'tipo_mensaje' => 'error'
            ]);
        }
    }

    private function validarPayload(array $post): ?string
    {
        if ((int) ($post['id_periodo_lectivo'] ?? 0) <= 0) {
            return 'Debe seleccionar un período lectivo.';
        }
        if (trim((string) ($post['ho_titulo'] ?? '')) === '') {
            return 'Debe ingresar el título del horario.';
        }
        if (trim((string) ($post['fecha_inicial'] ?? '')) === '' || trim((string) ($post['fecha_final'] ?? '')) === '') {
            return 'Debe ingresar las fechas inicial y final.';
        }
        if ($post['fecha_inicial'] > $post['fecha_final']) {
            return 'La fecha inicial no puede ser mayor a la fecha final.';
        }
        if (empty($post['detalle_hora_nombre']) || !is_array($post['detalle_hora_nombre'])) {
            return 'Debe configurar al menos un bloque de horas.';
        }
        return null;
    }

    private function extraerCabecera(array $post): array
    {
        return [
            'id_periodo_lectivo' => (int) $post['id_periodo_lectivo'],
            'ho_titulo'          => trim((string) $post['ho_titulo']),
            'fecha_inicial'      => trim((string) $post['fecha_inicial']),
            'fecha_final'        => trim((string) $post['fecha_final']),
            'estado'             => (int) ($post['status'] ?? 1),
            'hora_entrada'       => trim((string) ($post['hora_entrada'] ?? '')),
            'nro_horas'          => (int) ($post['nro_horas'] ?? 0),
            'duracion'           => (int) ($post['duracion'] ?? 0),
        ];
    }
}
