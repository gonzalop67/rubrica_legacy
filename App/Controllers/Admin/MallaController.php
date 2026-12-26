<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\Malla;

class MallaController extends Controller
{
    protected Malla $mallaModel;

    public function __construct()
    {
        parent::__construct();
        $this->mallaModel = new Malla();
    }

    /**
     * Muestra la vista principal de Mallas Curriculares.
     */
    public function index()
    {
        $title = "Malla Curricular";
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        // Verificar si el período lectivo actual trabaja con insumos propios por asignatura
        $periodo = $this->mallaModel->query(
            "SELECT pe_insumos_por_asignatura FROM sw_periodo_lectivo WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();
        $insumosPorAsignatura = (int) ($periodo['pe_insumos_por_asignatura'] ?? 0) === 1;

        // Cargar los cursos asociados al periodo lectivo actual para el <select>
        $cursos = $this->mallaModel->query(
            "SELECT DISTINCT c.id_curso, c.cu_nombre, e.es_figura
               FROM sw_curso c
         INNER JOIN sw_paralelo p ON c.id_curso = p.id_curso
         INNER JOIN sw_especialidad e ON c.id_especialidad = e.id_especialidad
              WHERE p.id_periodo_lectivo = ?
           ORDER BY c.id_especialidad, c.cu_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        return $this->view('admin.mallas.index', compact('title', 'cursos', 'insumosPorAsignatura'));
    }

    /**
     * Devuelve el listado de asignaturas de la malla para un curso específico (AJAX).
     */
    public function listar()
    {
        header('Content-Type: application/json');

        $idCurso = (int) ($_POST['id_curso'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idCurso <= 0 || $idPeriodoLectivo <= 0) {
            return json_encode([
                'ok' => false,
                'mensaje' => 'Debe seleccionar un curso válido.'
            ]);
        }

        try {
            $items = $this->mallaModel->obtenerPorCursoYPeriodo($idCurso, $idPeriodoLectivo);

            $sumaHoras = 0;
            foreach ($items as $item) {
                $sumaHoras += (int) $item['ma_horas_presenciales'] + (int) $item['ma_horas_tutorias'];
            }

            return json_encode([
                'ok' => true,
                'items' => $items,
                'total_horas' => $sumaHoras
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'ok' => false,
                'mensaje' => 'Error al consultar la malla: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Devuelve las asignaturas vinculadas a un curso en sw_asignatura_curso (para llenar el combo del modal).
     */
    public function asignaturasPorCurso()
    {
        header('Content-Type: application/json');

        $idCurso = (int) ($_POST['id_curso'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $asignaturas = $this->mallaModel->query(
            "SELECT a.id_asignatura, a.as_nombre
               FROM sw_asignatura a
         INNER JOIN sw_asignatura_curso ac ON a.id_asignatura = ac.id_asignatura
              WHERE ac.id_curso = ? 
                AND ac.id_periodo_lectivo = ?
           ORDER BY ac.ac_orden ASC",
            [$idCurso, $idPeriodoLectivo],
            'ii'
        )->get();

        return json_encode([
            'ok' => true,
            'asignaturas' => $asignaturas
        ]);
    }

    /**
     * Almacena un nuevo ítem en la malla curricular y genera automáticamente los insumos base.
     */
    public function store()
    {
        header('Content-Type: application/json');

        $input = $_POST ?? [];
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $input['id_periodo_lectivo'] = $idPeriodoLectivo;

        if (!$this->mallaModel->validate($input)) {
            return json_encode([
                'ok' => false,
                'errors' => $this->mallaModel->errors
            ]);
        }

        $idAsignatura    = (int) $input['id_asignatura'];
        $cantidadInsumos = (int) ($input['cantidad_insumos'] ?? 2);
        $presenciales    = (int) $input['ma_horas_presenciales'];
        $autonomas       = (int) $input['ma_horas_autonomas'];
        $tutorias        = (int) $input['ma_horas_tutorias'];

        $datos = [
            'id_periodo_lectivo'    => $idPeriodoLectivo,
            'id_curso'              => (int) $input['id_curso'],
            'id_paralelo'           => 0, // 0 porque la malla es a nivel de curso/especialidad
            'id_asignatura'         => $idAsignatura,
            'ma_horas_presenciales' => $presenciales,
            'ma_horas_autonomas'    => $autonomas,
            'ma_horas_tutorias'     => $tutorias,
            'ma_subtotal'           => $presenciales + $tutorias
        ];

        try {
            $this->mallaModel->beginTransaction();

            // 1. Insertar el ítem en sw_malla_curricular
            $this->mallaModel->create($datos);

            // 2. Generar insumos base en sw_rubrica_evaluacion según la configuración del periodo lectivo
            $insumosCreados = $this->mallaModel->generarInsumosAlCrearMalla($idPeriodoLectivo, $idAsignatura, $cantidadInsumos);

            $this->mallaModel->commit();

            $mensaje = 'Ítem agregado a la malla curricular con éxito.';
            if ($insumosCreados > 0) {
                $mensaje .= " Además, se generaron {$insumosCreados} insumos base en los aportes parciales del periodo.";
            }

            return json_encode([
                'ok' => true,
                'mensaje' => $mensaje
            ]);
        } catch (\Throwable $e) {
            $this->mallaModel->rollBack();
            return json_encode([
                'ok' => false,
                'mensaje' => 'Ocurrió un error inesperado: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene los datos de un ítem específico para el modal de edición.
     */
    public function show(int $id)
    {
        header('Content-Type: application/json');

        $item = $this->mallaModel->find($id);

        if (!$item) {
            return json_encode([
                'ok' => false,
                'mensaje' => 'No se encontró el registro solicitado.'
            ]);
        }

        return json_encode([
            'ok' => true,
            'item' => $item
        ]);
    }

    /**
     * Actualiza un ítem de la malla curricular.
     */
    public function update(int $id)
    {
        header('Content-Type: application/json');

        $input = $_POST ?? [];
        $input['id_periodo_lectivo'] = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if (!$this->mallaModel->validate($input, $id)) {
            return json_encode([
                'ok' => false,
                'errors' => $this->mallaModel->errors
            ]);
        }

        $presenciales = (int) $input['ma_horas_presenciales'];
        $autonomas    = (int) $input['ma_horas_autonomas'];
        $tutorias     = (int) $input['ma_horas_tutorias'];

        $datos = [
            'id_asignatura'         => (int) $input['id_asignatura'],
            'ma_horas_presenciales' => $presenciales,
            'ma_horas_autonomas'    => $autonomas,
            'ma_horas_tutorias'     => $tutorias,
            'ma_subtotal'           => $presenciales + $tutorias
        ];

        try {
            $this->mallaModel->beginTransaction();
            $this->mallaModel->update($id, $datos);
            $this->mallaModel->commit();

            return json_encode([
                'ok' => true,
                'mensaje' => 'Ítem de malla actualizado con éxito.'
            ]);
        } catch (\Throwable $e) {
            $this->mallaModel->rollBack();
            return json_encode([
                'ok' => false,
                'mensaje' => 'Ocurrió un error inesperado: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Elimina físicamente un ítem de la malla curricular.
     */
    public function destroy(int $id)
    {
        header('Content-Type: application/json');

        try {
            $item = $this->mallaModel->find($id);

            if (!$item) {
                echo json_encode([
                    'success' => false,
                    'titulo'  => 'Atención',
                    'mensaje' => 'El ítem no existe en el sistema.',
                    'estado'  => 'warning'
                ]);
                exit;
            }

            $resultado = $this->mallaModel->delete($id);

            if ($resultado) {
                echo json_encode([
                    'success' => true,
                    'titulo'  => '¡Completado!',
                    'mensaje' => 'El ítem ha sido eliminado de la malla curricular.',
                    'estado'  => 'success'
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'titulo'  => 'Error',
                    'mensaje' => 'No se pudo eliminar el registro.',
                    'estado'  => 'error'
                ]);
            }
        } catch (\mysqli_sql_exception $e) {
            if ($e->getCode() === 1451) {
                echo json_encode([
                    'success' => false,
                    'titulo'  => 'No se puede eliminar',
                    'mensaje' => 'Este registro tiene dependencias vinculadas en el sistema.',
                    'estado'  => 'error'
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'titulo'  => 'Error de Base de Datos',
                    'mensaje' => 'Fallo en la consulta: ' . $e->getMessage(),
                    'estado'  => 'error'
                ]);
            }
        } catch (\Throwable $e) {
            echo json_encode([
                'success' => false,
                'titulo'  => 'Error inesperado',
                'mensaje' => $e->getMessage(),
                'estado'  => 'error'
            ]);
        }
        exit;
    }
}
