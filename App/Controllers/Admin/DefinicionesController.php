<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\PeriodoLectivo;
use App\Models\Admin\SubnivelEducacion;

class DefinicionesController extends Controller
{
    protected PeriodoLectivo $lectivoModel;
    protected SubnivelEducacion $subnivelModel;

    public function __construct()
    {
        parent::__construct();
        $this->lectivoModel = new PeriodoLectivo();
        $this->subnivelModel = new SubnivelEducacion();
    }

    public function index()
    {
        $title = 'Panel Periodos Académicos';

        return $this->view('admin.panel_periodos.index', compact('title'));
    }

    /**
     * Helper para retornar respuestas JSON limpias
     */
    private function jsonResponse(mixed $data, int $statusCode = 200): never
    {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($statusCode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Retorna los subniveles de educación activos (para el filtro principal)
     */
    public function getSubniveles()
    {
        $sql = "SELECT * FROM sw_sub_nivel_educacion WHERE deleted_at IS NULL ORDER BY id ASC";
        $subniveles = $this->subnivelModel->query($sql)->get();

        return $this->jsonResponse($subniveles);
    }

    /**
     * Retorna los años lectivos filtrados por subnivel_id
     */
    public function getLectivosPorSubnivel(int $subnivelId)
    {
        $sql = "SELECT 
                id_periodo_lectivo AS id,
                oferta_educativa_id,
                pe_nombre AS nombre,
                pe_fecha_inicio AS fecha_inicio,
                pe_fecha_fin AS fecha_fin,
                pe_estado AS estado,
                pe_insumos_por_asignatura 
            FROM sw_periodo_lectivo 
            WHERE subnivel_id = ? 
            ORDER BY pe_fecha_inicio DESC";

        $lectivos = $this->lectivoModel->query($sql, [$subnivelId])->get();

        return $this->jsonResponse($lectivos);
    }

    /**
     * Obtiene las ofertas educativas
     *
     * @return void
     */
    public function getOfertasEducativas()
    {
        $sql = "SELECT id, nombre FROM sw_ofertas_educativas ORDER BY id ASC";
        $ofertas = $this->lectivoModel->query($sql)->get();

        return $this->jsonResponse($ofertas);
    }

    /**
     * Guarda un nuevo año lectivo vinculado al subnivel seleccionado
     */
    public function storeLectivo()
    {
        $idLectivo   = (int) ($_POST['id_periodo_lectivo'] ?? 0);
        $ofertaId    = (int) ($_POST['oferta_educativa_id'] ?? 0);
        $subnivelId  = (int) ($_POST['subnivel_id'] ?? 0);
        $nombre      = trim($_POST['nombre'] ?? '');
        $fechaInicio = $_POST['fecha_inicio'] ?? '';
        $fechaFin    = $_POST['fecha_fin'] ?? '';
        $estado      = $_POST['estado'] ?? 'A';

        if ($ofertaId <= 0 || $subnivelId <= 0 || empty($nombre) || empty($fechaInicio) || empty($fechaFin)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Todos los campos obligatorios deben estar completos.'
            ], 422);
        }

        if ($fechaInicio >= $fechaFin) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'La fecha de inicio debe ser anterior a la fecha de finalización.'
            ], 422);
        }

        try {
            $datos = [
                'oferta_educativa_id'       => $ofertaId,
                'subnivel_id'               => $subnivelId,
                'pe_nombre'                 => $nombre,
                'pe_anio_inicio'            => (int) date('Y', strtotime($fechaInicio)),
                'pe_anio_fin'               => (int) date('Y', strtotime($fechaFin)),
                'pe_fecha_inicio'           => $fechaInicio,
                'pe_fecha_fin'              => $fechaFin,
                'pe_estado'                 => $estado,
                'id_periodo_estado'         => ($estado === 'A') ? 1 : 2,
                'pe_insumos_por_asignatura' => isset($_POST['pe_insumos_por_asignatura']) ? 1 : 0,
            ];

            if ($idLectivo > 0) {
                $this->lectivoModel->update($idLectivo, $datos);
                $mensaje = 'Año lectivo actualizado correctamente.';
            } else {
                $datos['pe_nota_minima']        = 0;
                $datos['pe_nota_aprobacion']    = 7;
                $datos['quien_inserta_comp_id'] = 1;

                $this->lectivoModel->create($datos);
                $mensaje = 'Año lectivo registrado correctamente.';
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => $mensaje
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Error al guardar: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Elimina un año lectivo por su ID
     */
    public function eliminarLectivo(int $id)
    {
        try {
            $eliminado = $this->lectivoModel->delete($id);

            if (!$eliminado) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'No se encontró el registro o no se pudo eliminar.'
                ], 404);
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => 'Año lectivo eliminado correctamente.'
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'No se puede eliminar este año lectivo porque tiene registros asociados.'
            ], 400);
        }
    }

    /**
     * Retorna los tipos de periodo (sw_tipo_periodo) para el select del modal
     */
    public function getTiposPeriodo()
    {
        $sql = "SELECT id_tipo_periodo AS id, tp_descripcion AS nombre 
                FROM sw_tipo_periodo 
                ORDER BY id_tipo_periodo ASC";
        $tipos = $this->lectivoModel->query($sql)->get();

        return $this->jsonResponse($tipos);
    }

    /**
     * Retorna los periodos de evaluación vinculados a un año lectivo
     */
    public function getPeriodosPorLectivo(int $idPeriodoLectivo)
    {
        $sql = "SELECT 
                    pe.id_periodo_evaluacion AS id,
                    pe.id_tipo_periodo,
                    pe.pe_nombre AS nombre,
                    pe.pe_abreviatura AS abreviatura,
                    pe.pe_ponderacion AS ponderacion,
                    pe.pe_orden AS orden,
                    pe.pe_fecha_inicio AS fecha_inicio,
                    pe.pe_fecha_fin AS fecha_fin,
                    tp.tp_descripcion AS tipo_nombre
                FROM sw_periodo_evaluacion pe
                LEFT JOIN sw_tipo_periodo tp ON tp.id_tipo_periodo = pe.id_tipo_periodo
                WHERE pe.id_periodo_lectivo = ?
                ORDER BY pe.pe_orden ASC, pe.id_periodo_evaluacion ASC";

        $periodos = $this->lectivoModel->query($sql, [$idPeriodoLectivo])->get();

        return $this->jsonResponse($periodos);
    }

    /**
     * Inserta o actualiza un bloque académico en sw_periodo_evaluacion
     */
    public function storeOrUpdatePeriodo()
    {
        header('Content-Type: application/json');

        $idPeriodo   = (int) ($_POST['id_periodo_evaluacion'] ?? 0);
        $idLectivo   = (int) ($_POST['id_periodo_lectivo'] ?? 0);
        $idTipo      = (int) ($_POST['id_tipo_periodo'] ?? 0);
        $nombre      = trim($_POST['pe_nombre'] ?? '');
        $abreviatura = trim($_POST['pe_abreviatura'] ?? '');
        $ponderacion = (float) ($_POST['pe_ponderacion'] ?? 0);
        $fechaInicio = $_POST['pe_fecha_inicio'] ?? '';
        $fechaFin    = $_POST['pe_fecha_fin'] ?? '';

        if ($idLectivo <= 0 || $idTipo <= 0 || $nombre === '' || $fechaInicio === '' || $fechaFin === '') {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Todos los campos del formulario son obligatorios.'
            ], 422);
        }

        if ($fechaInicio >= $fechaFin) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'La fecha de inicio debe ser anterior a la fecha de finalización.'
            ], 422);
        }

        try {
            if ($idPeriodo > 0) {
                // ACTUALIZAR EXISTENTE (mantiene el pe_orden actual)
                $sql = "UPDATE sw_periodo_evaluacion 
                           SET id_tipo_periodo = ?, pe_nombre = ?, pe_abreviatura = ?, 
                               pe_ponderacion = ?, pe_fecha_inicio = ?, pe_fecha_fin = ?
                         WHERE id_periodo_evaluacion = ?";
                $this->lectivoModel->query($sql, [
                    $idTipo,
                    $nombre,
                    $abreviatura,
                    $ponderacion,
                    $fechaInicio,
                    $fechaFin,
                    $idPeriodo
                ]);
                $mensaje = 'Bloque académico actualizado correctamente.';
            } else {
                // CALCULAR AUTOMÁTICAMENTE EL SIGUIENTE SECUENCIAL
                $resOrden = $this->lectivoModel->query(
                    "SELECT IFNULL(MAX(pe_orden), 0) + 1 AS siguiente_orden 
                       FROM sw_periodo_evaluacion 
                      WHERE id_periodo_lectivo = ?",
                    [$idLectivo]
                )->first();

                $orden = (int) ($resOrden['siguiente_orden'] ?? 1);

                // INSERTAR NUEVO
                $sql = "INSERT INTO sw_periodo_evaluacion 
                               (id_periodo_lectivo, id_tipo_periodo, pe_nombre, pe_abreviatura, pe_ponderacion, pe_orden, pe_fecha_inicio, pe_fecha_fin) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $this->lectivoModel->query($sql, [
                    $idLectivo,
                    $idTipo,
                    $nombre,
                    $abreviatura,
                    $ponderacion,
                    $orden,
                    $fechaInicio,
                    $fechaFin
                ]);
                $mensaje = 'Bloque académico registrado correctamente.';
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => $mensaje
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Error al procesar el bloque académico: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Elimina un trimestre o bimestre por su ID
     */
    public function eliminarPeriodo(int $id)
    {
        try {
            $this->lectivoModel->query("DELETE FROM sw_periodo_evaluacion WHERE id_periodo_evaluacion = ?", [$id]);

            return $this->jsonResponse([
                'success' => true,
                'message' => 'Bloque académico eliminado correctamente.'
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'No se puede eliminar este bloque porque ya tiene parciales o notas asociadas.'
            ], 400);
        }
    }

    /**
     * Retorna los tipos de aporte (Parcial, Examen, Supletorio, etc.) para el select
     */
    public function getTiposAporte()
    {
        $sql = "SELECT id_tipo_aporte AS id, ta_descripcion AS nombre 
                FROM sw_tipo_aporte 
                ORDER BY id_tipo_aporte ASC";
        $tipos = $this->lectivoModel->query($sql)->get();

        return $this->jsonResponse($tipos);
    }

    /**
     * Retorna los parciales/aportes vinculados a un bloque académico (trimestre/bimestre)
     */
    public function getParcialesPorPeriodo(int $idPeriodoEvaluacion)
    {
        $sql = "SELECT 
                    a.id_aporte_evaluacion AS id,
                    a.id_tipo_aporte,
                    a.ap_nombre AS nombre,
                    a.ap_abreviatura AS abreviatura,
                    a.ap_ponderacion AS peso_nota,
                    a.ap_fecha_apertura AS fecha_inicio,
                    a.ap_fecha_cierre AS fecha_fin,
                    a.ap_fecha_cierre AS fecha_cierre_notas,
                    ta.ta_descripcion AS tipo_nombre
                FROM sw_aporte_evaluacion a
                LEFT JOIN sw_tipo_aporte ta ON ta.id_tipo_aporte = a.id_tipo_aporte
                WHERE a.id_periodo_evaluacion = ?
                ORDER BY a.ap_orden ASC";

        $parciales = $this->lectivoModel->query($sql, [$idPeriodoEvaluacion])->get();

        return $this->jsonResponse($parciales);
    }

    /**
     * Inserta o actualiza un parcial/aporte desde modalParciales.php
     */
    public function storeOrUpdateParcial()
    {
        $idAporte     = (int) ($_POST['id'] ?? 0);
        $idPeriodo    = (int) ($_POST['periodo_academico_id'] ?? 0);
        $nombre       = trim($_POST['nombre'] ?? '');
        $abreviatura  = strtoupper(trim($_POST['abreviatura'] ?? ''));
        $pesoNota     = (float) ($_POST['peso_nota'] ?? 0);
        $fechaInicio  = $_POST['fecha_inicio'] ?? '';
        $fechaFin     = $_POST['fecha_fin'] ?? '';
        $fechaCierre  = $_POST['fecha_cierre_notas'] ?? $fechaFin;

        if ($idPeriodo <= 0 || $nombre === '' || $fechaInicio === '' || $fechaFin === '') {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Todos los campos obligatorios deben estar completos.'
            ], 422);
        }

        if ($fechaInicio > $fechaFin) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'La fecha de inicio no puede ser posterior a la fecha de finalización.'
            ], 422);
        }

        try {
            // 1. Verificar el tipo de periodo de evaluación (1 = Ordinario, 2 = Supletorio, etc.)
            $periodoInfo = $this->lectivoModel->query(
                "SELECT id_tipo_periodo FROM sw_periodo_evaluacion WHERE id_periodo_evaluacion = ?",
                [$idPeriodo],
                'i'
            )->first();

            $idTipoPeriodo = (int) ($periodoInfo['id_tipo_periodo'] ?? 1);

            // 2. Si es tipo 2 (SUPLETORIO), la ponderación no aplica (0) y el tipo de aporte es 3 (Supletorio)
            if ($idTipoPeriodo === 2) {
                $pesoNota = 0;
                $idTipoAporte = 3;
            } else {
                $idTipoAporte = 1;
            }

            if ($idAporte > 0) {
                // Si no se ingresó abreviatura al editar, conservar o generar
                if ($abreviatura === '') {
                    $abreviatura = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $nombre), 0, 6));
                }

                $sql = "UPDATE sw_aporte_evaluacion 
                           SET ap_nombre = ?, 
                               ap_abreviatura = ?, 
                               ap_ponderacion = ?, 
                               ap_fecha_apertura = ?, 
                               ap_fecha_cierre = ?
                         WHERE id_aporte_evaluacion = ?";
                $this->lectivoModel->query($sql, [
                    $nombre,
                    $abreviatura,
                    $pesoNota,
                    $fechaInicio,
                    $fechaCierre,
                    $idAporte
                ]);
                $mensaje = 'Registro actualizado correctamente.';
            } else {
                // Calcular automáticamente el siguiente secuencial dentro del bloque académico
                $resOrden = $this->lectivoModel->query(
                    "SELECT IFNULL(MAX(ap_orden), 0) + 1 AS siguiente_orden 
                       FROM sw_aporte_evaluacion 
                      WHERE id_periodo_evaluacion = ?",
                    [$idPeriodo]
                )->first();

                $orden = (int) ($resOrden['siguiente_orden'] ?? 1);

                // Generar abreviatura automática usando el nuevo secuencial si viene vacía
                if ($abreviatura === '') {
                    $abreviatura = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $nombre), 0, 4)) . $orden;
                    $abreviatura = substr($abreviatura, 0, 6);
                }

                $sql = "INSERT INTO sw_aporte_evaluacion 
                               (id_periodo_evaluacion, id_tipo_aporte, ap_nombre, ap_abreviatura, ap_ponderacion, ap_fecha_apertura, ap_fecha_cierre, ap_orden) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $this->lectivoModel->query($sql, [
                    $idPeriodo,
                    $idTipoAporte,
                    $nombre,
                    $abreviatura,
                    $pesoNota,
                    $fechaInicio,
                    $fechaFin,
                    $orden
                ]);

                // 1. Obtener el ID del aporte recién insertado
                $nuevoIdAporte = $this->lectivoModel->getInsertId();

                // 2. Crear automáticamente los registros en sw_aporte_paralelo_cierre
                if ($nuevoIdAporte > 0) {
                    $sqlCierres = "INSERT INTO sw_aporte_paralelo_cierre (id_aporte_evaluacion, id_paralelo, ap_estado, ap_fecha_apertura, ap_fecha_cierre)
                                   SELECT ?, p.id_paralelo, 'C', ?, ?
                                     FROM sw_paralelo p
                               INNER JOIN sw_periodo_evaluacion pe ON pe.id_periodo_lectivo = p.id_periodo_lectivo
                                    WHERE pe.id_periodo_evaluacion = ?";
                    $this->lectivoModel->query($sqlCierres, [
                        $nuevoIdAporte,
                        $fechaInicio,
                        $fechaFin,
                        $idPeriodo
                    ]);
                }

                // 3. Si es Examen Supletorio (tipo 2), crear su rúbrica automáticamente en sw_rubrica_evaluacion
                if ($idTipoPeriodo === 2) {
                    $sqlRubrica = "INSERT INTO sw_rubrica_evaluacion 
                                   (id_aporte_evaluacion, id_tipo_asignatura, ru_nombre, ru_abreviatura, ru_ponderacion, ru_descripcion) 
                                   VALUES (?, 1, ?, ?, 1, ?)";
                    $this->lectivoModel->query($sqlRubrica, [
                        $nuevoIdAporte,
                        $nombre,
                        $abreviatura,
                        $nombre
                    ]);
                }

                $mensaje = 'Registro creado y sincronizado con los paralelos correctamente.';
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => $mensaje
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Error al guardar: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualiza el orden secuencial (ap_orden) de los parciales mediante drag & drop.
     */
    public function reordenarParciales()
    {
        header('Content-Type: application/json');

        $payload = json_decode(file_get_contents('php://input'), true);
        $ordenIds = $payload['orden'] ?? [];

        if (empty($ordenIds) || !is_array($ordenIds)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'No se recibió una lista válida de parciales para ordenar.'
            ], 422);
        }

        try {
            $this->lectivoModel->beginTransaction();

            foreach ($ordenIds as $index => $idAporte) {
                $nuevoOrden = $index + 1;
                $id = (int) $idAporte;

                if ($id > 0) {
                    $this->lectivoModel->query(
                        "UPDATE sw_aporte_evaluacion SET ap_orden = ? WHERE id_aporte_evaluacion = ?",
                        [$nuevoOrden, $id]
                    );
                }
            }

            $this->lectivoModel->commit();

            return $this->jsonResponse([
                'success' => true,
                'message' => 'Orden de parciales actualizado correctamente.'
            ]);
        } catch (\Throwable $e) {
            $this->lectivoModel->rollBack();
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Error al actualizar el orden: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Elimina un parcial/aporte por su ID
     */
    public function eliminarParcial(int $id)
    {
        try {
            $this->lectivoModel->query("DELETE FROM sw_aporte_evaluacion WHERE id_aporte_evaluacion = ?", [$id]);

            return $this->jsonResponse([
                'success' => true,
                'message' => 'Parcial eliminado correctamente.'
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'No se puede eliminar este parcial porque tiene insumos o calificaciones asociadas.'
            ], 400);
        }
    }

    /**
     * Actualiza el orden secuencial (pe_orden) de los bloques académicos mediante drag & drop.
     */
    public function reordenarPeriodos()
    {
        header('Content-Type: application/json');

        $payload = json_decode(file_get_contents('php://input'), true);
        $ordenIds = $payload['orden'] ?? [];

        if (empty($ordenIds) || !is_array($ordenIds)) {
            return json_encode([
                'success' => false,
                'message' => 'No se recibió una lista válida de bloques para ordenar.'
            ]);
        }

        try {
            $this->lectivoModel->beginTransaction();

            foreach ($ordenIds as $index => $idPeriodo) {
                $nuevoOrden = $index + 1;
                $id = (int) $idPeriodo;

                if ($id > 0) {
                    $this->lectivoModel->query(
                        "UPDATE sw_periodo_evaluacion SET pe_orden = ? WHERE id_periodo_evaluacion = ?",
                        [$nuevoOrden, $id],
                        'ii'
                    );
                }
            }

            $this->lectivoModel->commit();

            return json_encode([
                'success' => true,
                'message' => 'Orden actualizado correctamente.'
            ]);
        } catch (\Throwable $e) {
            $this->lectivoModel->rollBack();
            return json_encode([
                'success' => false,
                'message' => 'Error al actualizar el orden: ' . $e->getMessage()
            ]);
        }
    }
}
