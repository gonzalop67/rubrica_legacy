<?php

namespace App\Controllers\Docente;

use App\Controllers\Controller;
use App\Models\Docente\DocenteInsumo;

class DocenteInsumosController extends Controller
{
    protected DocenteInsumo $insumoModel;

    public function __construct()
    {
        parent::__construct();
        $this->insumoModel = new DocenteInsumo();
    }

    /**
     * Vista principal para que el docente configure sus insumos por paralelo y asignatura.
     */
    public function index()
    {
        $title = "Configurar Mis Insumos";
        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $periodo = $this->insumoModel->query(
            "SELECT pe_nombre, pe_insumos_por_asignatura FROM sw_periodo_lectivo WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();

        $habilitado = (int) ($periodo['pe_insumos_por_asignatura'] ?? 0) === 1;

        // Cargar asignaturas/paralelos del docente
        $distributivo = $habilitado
            ? $this->insumoModel->obtenerDistributivoDocente($idUsuario, $idPeriodoLectivo)
            : [];

        // Cargar aportes parciales (id_tipo_aporte = 1)
        $aportes = $habilitado
            ? $this->insumoModel->query(
                "SELECT a.id_aporte_evaluacion, a.ap_nombre, p.pe_nombre
                   FROM sw_aporte_evaluacion a
             INNER JOIN sw_periodo_evaluacion p ON p.id_periodo_evaluacion = a.id_periodo_evaluacion
                  WHERE p.id_periodo_lectivo = ?
                    AND a.id_tipo_aporte = 1
               ORDER BY p.pe_orden ASC, a.ap_orden ASC",
                [$idPeriodoLectivo],
                'i'
            )->get()
            : [];

        return $this->view('docente.configurar_insumos.index', compact(
            'title',
            'habilitado',
            'distributivo',
            'aportes'
        ));
    }

    /**
     * Lista los insumos del docente (inicializando los mínimos si el aporte está vacío).
     */
    public function listar()
    {
        header('Content-Type: application/json');

        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idAporte         = (int) ($_POST['id_aporte_evaluacion'] ?? 0);
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idAsignatura     = (int) ($_POST['id_asignatura'] ?? 0);

        if ($idAporte <= 0 || $idParalelo <= 0 || $idAsignatura <= 0) {
            return json_encode(['ok' => false, 'mensaje' => 'Seleccione asignatura/paralelo y aporte parcial.']);
        }

        if (!$this->insumoModel->perteneceADocente($idUsuario, $idPeriodoLectivo, $idParalelo, $idAsignatura)) {
            return json_encode(['ok' => false, 'mensaje' => 'No tiene permisos sobre esta asignatura o paralelo.']);
        }

        $cerrado = $this->insumoModel->aporteEstaCerrado($idAporte, $idParalelo);

        // Si el aporte está abierto y aún no tiene insumos, creamos automáticamente los mínimos normativos (3, 5 o 9)
        if (!$cerrado) {
            $this->insumoModel->inicializarSiEstaVacio($idPeriodoLectivo, $idAporte, $idParalelo, $idAsignatura, 1);
        }

        $items = $this->insumoModel->obtenerInsumos($idAporte, $idParalelo, $idAsignatura);
        $regla = $this->insumoModel->obtenerReglaMinimoInsumos($idPeriodoLectivo, $idParalelo, $idAsignatura);

        return json_encode([
            'ok'              => true,
            'items'           => $items,
            'total_insumos'   => count($items),
            'minimo_insumos'  => $regla['minimo'],
            'horas_semanales' => $regla['horas_semanales'],
            'cerrado'         => $cerrado
        ]);
    }

    /**
     * Agrega un nuevo insumo para el paralelo y asignatura del docente.
     */
    public function store()
    {
        header('Content-Type: application/json');

        $input            = $_POST ?? [];
        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idAporte         = (int) ($input['id_aporte_evaluacion'] ?? 0);
        $idParalelo       = (int) ($input['id_paralelo'] ?? 0);
        $idAsignatura     = (int) ($input['id_asignatura'] ?? 0);

        if (!$this->insumoModel->perteneceADocente($idUsuario, $idPeriodoLectivo, $idParalelo, $idAsignatura)) {
            return json_encode(['ok' => false, 'mensaje' => 'Acceso no autorizado a este paralelo/asignatura.']);
        }

        if ($this->insumoModel->aporteEstaCerrado($idAporte, $idParalelo)) {
            return json_encode(['ok' => false, 'mensaje' => 'El aporte se encuentra CERRADO y no admite modificaciones.']);
        }

        if (!$this->insumoModel->validate($input)) {
            return json_encode(['ok' => false, 'errors' => $this->insumoModel->errors]);
        }

        try {
            $this->insumoModel->beginTransaction();

            $this->insumoModel->create([
                'id_aporte_evaluacion' => $idAporte,
                'id_tipo_asignatura'   => 1,
                'id_asignatura'        => $idAsignatura,
                'id_paralelo'          => $idParalelo,
                'ru_nombre'            => mb_strtoupper(trim($input['ru_nombre']), 'UTF-8'),
                'ru_abreviatura'       => mb_strtoupper(trim($input['ru_abreviatura']), 'UTF-8'),
                'ru_ponderacion'       => 1,
                'ru_descripcion'       => trim($input['ru_descripcion'])
            ]);

            $this->insumoModel->recalcularPonderaciones($idAporte, $idParalelo, $idAsignatura);

            $this->insumoModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Insumo agregado y ponderaciones ajustadas correctamente.'
            ]);
        } catch (\Throwable $e) {
            $this->insumoModel->rollBack();
            return json_encode(['ok' => false, 'mensaje' => 'Error al guardar: ' . $e->getMessage()]);
        }
    }

    /**
     * Obtiene los datos de un insumo para edición.
     */
    public function show(int $id)
    {
        header('Content-Type: application/json');

        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $item = $this->insumoModel->find($id);

        if (!$item) {
            return json_encode(['ok' => false, 'mensaje' => 'Insumo no encontrado.']);
        }

        if (!$this->insumoModel->perteneceADocente($idUsuario, $idPeriodoLectivo, (int)$item['id_paralelo'], (int)$item['id_asignatura'])) {
            return json_encode(['ok' => false, 'mensaje' => 'No tiene permisos para editar este insumo.']);
        }

        return json_encode(['ok' => true, 'item' => $item]);
    }

    /**
     * Actualiza nombre, abreviatura y descripción de un insumo.
     */
    public function update(int $id)
    {
        header('Content-Type: application/json');

        $input            = $_POST ?? [];
        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $item             = $this->insumoModel->find($id);

        if (!$item) {
            return json_encode(['ok' => false, 'mensaje' => 'Insumo no encontrado.']);
        }

        $idAporte     = (int) $item['id_aporte_evaluacion'];
        $idParalelo   = (int) $item['id_paralelo'];
        $idAsignatura = (int) $item['id_asignatura'];

        if (!$this->insumoModel->perteneceADocente($idUsuario, $idPeriodoLectivo, $idParalelo, $idAsignatura)) {
            return json_encode(['ok' => false, 'mensaje' => 'Acceso denegado.']);
        }

        if ($this->insumoModel->aporteEstaCerrado($idAporte, $idParalelo)) {
            return json_encode(['ok' => false, 'mensaje' => 'El aporte está CERRADO y no puede modificarse.']);
        }

        $input['id_aporte_evaluacion'] = $idAporte;
        $input['id_paralelo']          = $idParalelo;
        $input['id_asignatura']        = $idAsignatura;

        if (!$this->insumoModel->validate($input, $id)) {
            return json_encode(['ok' => false, 'errors' => $this->insumoModel->errors]);
        }

        try {
            $this->insumoModel->update($id, [
                'ru_nombre'      => mb_strtoupper(trim($input['ru_nombre']), 'UTF-8'),
                'ru_abreviatura' => mb_strtoupper(trim($input['ru_abreviatura']), 'UTF-8'),
                'ru_descripcion' => trim($input['ru_descripcion'])
            ]);

            return json_encode(['ok' => true, 'mensaje' => 'Insumo actualizado correctamente.']);
        } catch (\Throwable $e) {
            return json_encode(['ok' => false, 'mensaje' => 'Error al actualizar: ' . $e->getMessage()]);
        }
    }

    /**
     * Elimina un insumo validando cierre de aporte, mínimo normativo (3, 5 o 9) y notas registradas.
     */
    public function destroy(int $id)
    {
        header('Content-Type: application/json');

        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $item             = $this->insumoModel->find($id);

        if (!$item) {
            return json_encode(['success' => false, 'titulo' => 'Atención', 'mensaje' => 'El insumo no existe.', 'estado' => 'warning']);
        }

        $idAporte     = (int) $item['id_aporte_evaluacion'];
        $idParalelo   = (int) $item['id_paralelo'];
        $idAsignatura = (int) $item['id_asignatura'];

        if (!$this->insumoModel->perteneceADocente($idUsuario, $idPeriodoLectivo, $idParalelo, $idAsignatura)) {
            return json_encode(['success' => false, 'titulo' => 'Denegado', 'mensaje' => 'No tiene permisos sobre este registro.', 'estado' => 'error']);
        }

        if ($this->insumoModel->aporteEstaCerrado($idAporte, $idParalelo)) {
            return json_encode(['success' => false, 'titulo' => 'Aporte Cerrado', 'mensaje' => 'No se pueden eliminar insumos de un parcial cerrado.', 'estado' => 'warning']);
        }

        // 1. Validar mínimo normativo según carga horaria semanal
        $regla = $this->insumoModel->obtenerReglaMinimoInsumos($idPeriodoLectivo, $idParalelo, $idAsignatura);
        $totalActual = $this->insumoModel->contarInsumos($idAporte, $idParalelo, $idAsignatura);

        if ($totalActual <= $regla['minimo']) {
            return json_encode([
                'success' => false,
                'titulo'  => 'Mínimo normativo requerido',
                'mensaje' => "Esta asignatura ({$regla['horas_semanales']} horas semanales) exige al menos {$regla['minimo']} insumos por parcial.",
                'estado'  => 'warning'
            ]);
        }

        // 2. Validar que no existan calificaciones registradas en ese paralelo y asignatura
        $notas = $this->insumoModel->query(
            "SELECT COUNT(*) AS total 
               FROM sw_rubrica_estudiante 
              WHERE id_rubrica_personalizada = ? 
                AND id_paralelo = ? 
                AND id_asignatura = ?",
            [$id, $idParalelo, $idAsignatura],
            'iii'
        )->first();

        if ((int) ($notas['total'] ?? 0) > 0) {
            return json_encode([
                'success' => false,
                'titulo'  => 'No se puede eliminar',
                'mensaje' => 'Este insumo ya tiene calificaciones registradas en este paralelo.',
                'estado'  => 'error'
            ]);
        }

        try {
            $this->insumoModel->beginTransaction();

            $this->insumoModel->delete($id);
            $this->insumoModel->recalcularPonderaciones($idAporte, $idParalelo, $idAsignatura);

            $this->insumoModel->commit();

            return json_encode([
                'success' => true,
                'titulo'  => '¡Eliminado!',
                'mensaje' => 'Insumo eliminado y ponderaciones recalculadas correctamente.',
                'estado'  => 'success'
            ]);
        } catch (\Throwable $e) {
            $this->insumoModel->rollBack();
            return json_encode(['success' => false, 'titulo' => 'Error', 'mensaje' => $e->getMessage(), 'estado' => 'error']);
        }
    }

    /**
     * Clona los insumos configurados desde un aporte origen hacia otro aporte destino (abierto)
     * del mismo paralelo y asignatura, facilitando al docente replicar su estructura.
     */
    public function clonar()
    {
        header('Content-Type: application/json');

        $idUsuario        = (int) ($_SESSION['id_usuario'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idAporteOrigen   = (int) ($_POST['id_aporte_origen'] ?? 0);
        $idAporteDestino  = (int) ($_POST['id_aporte_destino'] ?? 0);
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idAsignatura     = (int) ($_POST['id_asignatura'] ?? 0);

        if ($idAporteOrigen <= 0 || $idAporteDestino <= 0 || $idAporteOrigen === $idAporteDestino) {
            return json_encode(['ok' => false, 'mensaje' => 'Seleccione un aporte destino diferente al origen.']);
        }

        if (!$this->insumoModel->perteneceADocente($idUsuario, $idPeriodoLectivo, $idParalelo, $idAsignatura)) {
            return json_encode(['ok' => false, 'mensaje' => 'Acceso denegado.']);
        }

        if ($this->insumoModel->aporteEstaCerrado($idAporteDestino, $idParalelo)) {
            return json_encode(['ok' => false, 'mensaje' => 'El aporte destino está CERRADO y no admite cambios.']);
        }

        // Verificar que el aporte destino no tenga notas ya ingresadas
        $notasDestino = $this->insumoModel->query(
            "SELECT COUNT(*) AS total
               FROM sw_rubrica_estudiante re
         INNER JOIN sw_rubrica_evaluacion r ON r.id_rubrica_evaluacion = re.id_rubrica_personalizada
              WHERE r.id_aporte_evaluacion = ?
                AND re.id_paralelo = ?
                AND re.id_asignatura = ?",
            [$idAporteDestino, $idParalelo, $idAsignatura],
            'iii'
        )->first();

        if ((int) ($notasDestino['total'] ?? 0) > 0) {
            return json_encode(['ok' => false, 'mensaje' => 'El aporte destino ya tiene calificaciones registradas y no puede sobrescribirse.']);
        }

        $origenItems = $this->insumoModel->obtenerInsumos($idAporteOrigen, $idParalelo, $idAsignatura);
        if (empty($origenItems)) {
            return json_encode(['ok' => false, 'mensaje' => 'El aporte origen no tiene insumos configurados para copiar.']);
        }

        try {
            $this->insumoModel->beginTransaction();

            // Eliminar insumos vacíos previos del aporte destino
            $this->insumoModel->query(
                "DELETE FROM sw_rubrica_evaluacion 
                  WHERE id_aporte_evaluacion = ? 
                    AND id_paralelo = ? 
                    AND id_asignatura = ?",
                [$idAporteDestino, $idParalelo, $idAsignatura],
                'iii'
            );

            foreach ($origenItems as $item) {
                $this->insumoModel->create([
                    'id_aporte_evaluacion' => $idAporteDestino,
                    'id_tipo_asignatura'   => 1,
                    'id_asignatura'        => $idAsignatura,
                    'id_paralelo'          => $idParalelo,
                    'ru_nombre'            => $item['ru_nombre'],
                    'ru_abreviatura'       => $item['ru_abreviatura'],
                    'ru_ponderacion'       => $item['ru_ponderacion'],
                    'ru_descripcion'       => $item['ru_descripcion']
                ]);
            }

            $this->insumoModel->commit();

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Estructura de insumos copiada correctamente al parcial seleccionado.'
            ]);
        } catch (\Throwable $e) {
            $this->insumoModel->rollBack();
            return json_encode(['ok' => false, 'mensaje' => 'Error al clonar insumos: ' . $e->getMessage()]);
        }
    }
}
