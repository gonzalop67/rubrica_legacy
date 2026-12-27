<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\ConfigurarInsumo;

class ConfigurarInsumosController extends Controller
{
    protected ConfigurarInsumo $insumoModel;

    public function __construct()
    {
        parent::__construct();
        $this->insumoModel = new ConfigurarInsumo();
    }

    /**
     * Vista principal de Configuración de Insumos.
     */
    public function index()
    {
        $title = "Configurar Insumos de Evaluación";
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $periodo = $this->insumoModel->query(
            "SELECT pe_nombre, pe_insumos_por_asignatura FROM sw_periodo_lectivo WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();

        $porAsignatura = (int) ($periodo['pe_insumos_por_asignatura'] ?? 0) === 1;

        // Cargar solo aportes parciales (id_tipo_aporte = 1) del período lectivo actual
        $aportes = $this->insumoModel->query(
            "SELECT a.id_aporte_evaluacion, a.ap_nombre, p.pe_nombre
               FROM sw_aporte_evaluacion a
         INNER JOIN sw_periodo_evaluacion p ON p.id_periodo_evaluacion = a.id_periodo_evaluacion
              WHERE p.id_periodo_lectivo = ?
                AND a.id_tipo_aporte = 1
           ORDER BY p.pe_orden ASC, a.ap_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        // Si trabaja por asignatura, cargamos las asignaturas únicas de la malla del período lectivo
        $asignaturas = [];
        if ($porAsignatura) {
            $asignaturas = $this->insumoModel->query(
                "SELECT DISTINCT a.id_asignatura, a.as_nombre, a.id_tipo_asignatura
                   FROM sw_malla_curricular m
             INNER JOIN sw_asignatura a ON a.id_asignatura = m.id_asignatura
                  WHERE m.id_periodo_lectivo = ?
                    AND a.id_tipo_asignatura = 1
               ORDER BY a.as_nombre ASC",
                [$idPeriodoLectivo],
                'i'
            )->get();
        }

        return $this->view('admin.configurar_insumos.index', compact(
            'title',
            'porAsignatura',
            'aportes',
            'asignaturas'
        ));
    }

    /**
     * Lista los insumos vía AJAX junto con el mínimo normativo según horas semanales.
     */
    public function listar()
    {
        header('Content-Type: application/json');

        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idAporte         = (int) ($_POST['id_aporte_evaluacion'] ?? 0);
        $idAsignatura     = (int) ($_POST['id_asignatura'] ?? 0);
        $idTipoAsignatura = (int) ($_POST['id_tipo_asignatura'] ?? 1);

        $periodo = $this->insumoModel->query(
            "SELECT pe_insumos_por_asignatura FROM sw_periodo_lectivo WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();
        $porAsignatura = (int) ($periodo['pe_insumos_por_asignatura'] ?? 0) === 1;

        if ($idAporte <= 0 || ($porAsignatura && $idAsignatura <= 0)) {
            return json_encode(['ok' => false, 'mensaje' => 'Seleccione los filtros requeridos.']);
        }

        $items = $this->insumoModel->obtenerInsumos($idAporte, $porAsignatura, $idAsignatura, $idTipoAsignatura);
        $regla = $this->insumoModel->obtenerReglaMinimoInsumos($idPeriodoLectivo, $porAsignatura, $idAsignatura);

        return json_encode([
            'ok'              => true,
            'items'           => $items,
            'total_insumos'   => count($items),
            'minimo_insumos'  => $regla['minimo'],
            'horas_semanales' => $regla['horas_semanales']
        ]);
    }

    /**
     * Agrega un nuevo insumo y recalcula ponderaciones equitativamente.
     */
    public function store()
    {
        header('Content-Type: application/json');

        $input = $_POST ?? [];
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $periodo = $this->insumoModel->query(
            "SELECT pe_insumos_por_asignatura FROM sw_periodo_lectivo WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();
        $porAsignatura = (int) ($periodo['pe_insumos_por_asignatura'] ?? 0) === 1;

        if (!$this->insumoModel->validate($input, $porAsignatura)) {
            return json_encode(['ok' => false, 'errors' => $this->insumoModel->errors]);
        }

        $idAporte     = (int) $input['id_aporte_evaluacion'];
        $idAsignatura = $porAsignatura ? (int) $input['id_asignatura'] : 0;
        $idTipoAsig   = (int) ($input['id_tipo_asignatura'] ?? 1);

        if ($porAsignatura && $idAsignatura > 0) {
            $asig = $this->insumoModel->query(
                "SELECT id_tipo_asignatura FROM sw_asignatura WHERE id_asignatura = ?",
                [$idAsignatura],
                'i'
            )->first();
            $idTipoAsig = (int) ($asig['id_tipo_asignatura'] ?? 1);
        }

        $datos = [
            'id_aporte_evaluacion' => $idAporte,
            'id_tipo_asignatura'   => $idTipoAsig,
            'id_asignatura'        => $porAsignatura ? $idAsignatura : null,
            'ru_nombre'            => mb_strtoupper(trim($input['ru_nombre']), 'UTF-8'),
            'ru_abreviatura'       => mb_strtoupper(trim($input['ru_abreviatura']), 'UTF-8'),
            'ru_ponderacion'       => 1,
            'ru_descripcion'       => trim($input['ru_descripcion'])
        ];

        try {
            $this->insumoModel->beginTransaction();

            $this->insumoModel->create($datos);
            $this->insumoModel->recalcularPonderaciones($idAporte, $porAsignatura, $idAsignatura, $idTipoAsig);

            $this->insumoModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Insumo agregado y ponderaciones recalculadas correctamente.'
            ]);
        } catch (\Throwable $e) {
            $this->insumoModel->rollBack();
            return json_encode(['ok' => false, 'mensaje' => 'Error al guardar: ' . $e->getMessage()]);
        }
    }

    /**
     * Obtiene datos para edición.
     */
    public function show(int $id)
    {
        header('Content-Type: application/json');
        $item = $this->insumoModel->find($id);

        if (!$item) {
            return json_encode(['ok' => false, 'mensaje' => 'Insumo no encontrado.']);
        }

        return json_encode(['ok' => true, 'item' => $item]);
    }

    /**
     * Actualiza nombre, abreviatura y descripción de un insumo.
     */
    public function update(int $id)
    {
        header('Content-Type: application/json');

        $input = $_POST ?? [];
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $periodo = $this->insumoModel->query(
            "SELECT pe_insumos_por_asignatura FROM sw_periodo_lectivo WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();
        $porAsignatura = (int) ($periodo['pe_insumos_por_asignatura'] ?? 0) === 1;

        if (!$this->insumoModel->validate($input, $porAsignatura, $id)) {
            return json_encode(['ok' => false, 'errors' => $this->insumoModel->errors]);
        }

        try {
            $this->insumoModel->update($id, [
                'ru_nombre'      => mb_strtoupper(trim($input['ru_nombre']), 'UTF-8'),
                'ru_abreviatura' => mb_strtoupper(trim($input['ru_abreviatura']), 'UTF-8'),
                'ru_descripcion' => trim($input['ru_descripcion'])
            ]);

            return json_encode(['ok' => true, 'mensaje' => 'Insumo actualizado con éxito.']);
        } catch (\Throwable $e) {
            return json_encode(['ok' => false, 'mensaje' => 'Error al actualizar: ' . $e->getMessage()]);
        }
    }

    /**
     * Elimina un insumo validando el mínimo normativo (3, 5 o 9 según carga horaria)
     * y que no existan notas registradas.
     */
    public function destroy(int $id)
    {
        header('Content-Type: application/json');

        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $item = $this->insumoModel->find($id);

        if (!$item) {
            return json_encode([
                'success' => false,
                'titulo'  => 'Atención',
                'mensaje' => 'El insumo no existe.',
                'estado'  => 'warning'
            ]);
        }

        $idAporte      = (int) $item['id_aporte_evaluacion'];
        $idAsignatura  = (int) ($item['id_asignatura'] ?? 0);
        $idTipoAsig    = (int) $item['id_tipo_asignatura'];
        $porAsignatura = ($idAsignatura > 0);

        // 1. Validar regla normativa de número mínimo de insumos
        $regla = $this->insumoModel->obtenerReglaMinimoInsumos($idPeriodoLectivo, $porAsignatura, $idAsignatura);
        $minimoRequerido = $regla['minimo'];
        $totalActual = $this->insumoModel->contarInsumos($idAporte, $porAsignatura, $idAsignatura, $idTipoAsig);

        if ($totalActual <= $minimoRequerido) {
            $detalleHoras = $porAsignatura ? " (carga horaria de {$regla['horas_semanales']} horas semanales)" : "";
            return json_encode([
                'success' => false,
                'titulo'  => 'Mínimo normativo requerido',
                'mensaje' => "No se puede eliminar. Esta asignatura exige al menos {$minimoRequerido} insumos por aporte{$detalleHoras}.",
                'estado'  => 'warning'
            ]);
        }

        // 2. Validar que no tenga notas ya registradas en sw_rubrica_estudiante
        $notas = $this->insumoModel->query(
            "SELECT COUNT(*) AS total FROM sw_rubrica_estudiante WHERE id_rubrica_personalizada = ?",
            [$id],
            'i'
        )->first();

        if ((int) ($notas['total'] ?? 0) > 0) {
            return json_encode([
                'success' => false,
                'titulo'  => 'No se puede eliminar',
                'mensaje' => 'Este insumo ya tiene calificaciones registradas por los docentes.',
                'estado'  => 'error'
            ]);
        }

        try {
            $this->insumoModel->beginTransaction();

            $this->insumoModel->delete($id);
            $this->insumoModel->recalcularPonderaciones($idAporte, $porAsignatura, $idAsignatura, $idTipoAsig);

            $this->insumoModel->commit();

            return json_encode([
                'success' => true,
                'titulo'  => '¡Eliminado!',
                'mensaje' => 'El insumo fue eliminado y las ponderaciones se ajustaron automáticamente.',
                'estado'  => 'success'
            ]);
        } catch (\Throwable $e) {
            $this->insumoModel->rollBack();
            return json_encode([
                'success' => false,
                'titulo'  => 'Error',
                'mensaje' => $e->getMessage(),
                'estado'  => 'error'
            ]);
        }
    }
}
