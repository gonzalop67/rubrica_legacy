<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\TipoPeriodo;

class TipoPeriodoController extends Controller
{
    protected TipoPeriodo $tipoPeriodoModel;

    public function __construct()
    {
        parent::__construct(); // <--- ESTO ES OBLIGATORIO
        $this->tipoPeriodoModel = new TipoPeriodo;
    }

    /**
     * Muestra el listado del recurso.
     */
    public function index()
    {
        $title = 'Listado de Tipos de Periodos';
        $search = isset($_GET['search']) ? trim($_GET['search']) : "";

        $this->tipoPeriodoModel->where = "";
        $this->tipoPeriodoModel->values = [];

        if ($search !== "") {
            $likeSearch = '%' . $search . '%';
            $this->tipoPeriodoModel->where = "tp_descripcion LIKE ? OR tp_slug LIKE ?";
            $this->tipoPeriodoModel->values = [$likeSearch, $likeSearch];
        }

        $tipos_periodo = $this->tipoPeriodoModel->orderBy('id_tipo_periodo')->paginate(10);
        return $this->view('admin.tiposperiodo.index', compact('title', 'tipos_periodo'));
    }

    /**
     * Muestra el formulario para crear un nuevo recurso.
     */
    public function create()
    {
        $title = 'Crear Tipo de Periodo de Evaluación';
        return $this->view('admin.tiposperiodo.create');
    }

    /**
     * Almacena un recurso recién creado en la base de datos.
     */
    public function store()
    {
        // Indicar al navegador/JS que la respuesta siempre será un JSON
        header('Content-Type: application/json');

        // 1. Capturar datos directamente de $_POST (compatible al 100% con FormData de JS)
        $input = $_POST ?? [];

        // 2. Validar datos de entrada
        if (!$this->tipoPeriodoModel->validate($input)) {
            return json_encode([
                'ok' => false,
                'errors' => $this->tipoPeriodoModel->errors
            ]);
        }

        // 3. Preparación del set de datos (limpiando espacios)
        $datos = [
            'tp_descripcion' => preg_replace('/\s+/', ' ', trim($input['descripcion'])),
            'tp_slug'   => trim($input['slug'])
        ];

        // 4. Persistencia con manejo de transacciones
        try {
            // Iniciar transacción SQL
            $this->tipoPeriodoModel->beginTransaction();

            // Ejecutamos la creación en la base de datos
            $this->tipoPeriodoModel->create($datos);

            // Confirmar cambios si todo salió bien
            $this->tipoPeriodoModel->commit();

            return json_encode([
                'ok' => true,
                'mensaje' => 'Tipo de Periodo de Evaluación procesado con éxito.'
            ]);
        } catch (\Throwable $e) {
            // Revertir transacción SQL ante cualquier fallo
            $this->tipoPeriodoModel->rollBack();

            return json_encode([
                'ok' => false,
                'mensaje' => "Ocurrió un error inesperado: " . $e->getMessage()
            ]);
        }
    }

    /**
     * Muestra el formulario para editar un recurso específico.
     */
    public function edit(int $id)
    {
        $tipo_periodo = $this->tipoPeriodoModel->find($id);
        $title = "Editar Tipo de Periodo de Evaluación";

        return $this->view('admin.tiposperiodo.edit', compact('title', 'tipo_periodo'));
    }

    /**
     * Actualiza un recurso específico en la base de datos.
     */
    public function update(int $id)
    {
        // Indicar al navegador/JS que la respuesta siempre será un JSON
        header('Content-Type: application/json');

        // 1. Capturar datos directamente de $_POST (compatible al 100% con FormData de JS)
        $input = $_POST ?? [];

        // 2. Validar datos de entrada
        if (!$this->tipoPeriodoModel->validate($input, $id)) {
            return json_encode([
                'ok' => false,
                'errors' => $this->tipoPeriodoModel->errors
            ]);
        }

        // 3. Preparación del set de datos (limpiando espacios)
        $datos = [
            'tp_descripcion' => preg_replace('/\s+/', ' ', trim($input['descripcion'])),
            'tp_slug'   => trim($input['slug'])
        ];

        // 4. Persistencia con manejo de transacciones atómicas
        try {
            $this->tipoPeriodoModel->beginTransaction();

            // Ejecutar actualización
            $this->tipoPeriodoModel->update($id, $datos);

            // Confirmar cambios en la base de datos
            $this->tipoPeriodoModel->commit();

            return json_encode([
                'ok' => true,
                'mensaje' => 'Tipo de Periodo de Evaluación procesado con éxito.'
            ]);
        } catch (\Throwable $e) {
            // Deshace cualquier cambio si algo falla en el proceso
            $this->tipoPeriodoModel->rollBack();

            return json_encode([
                'ok' => false,
                'mensaje' => "Ocurrió un error inesperado: " . $e->getMessage()
            ]);
        }
    }

    /**
     * Elimina un recurso específico de la base de datos.
     */
    public function delete(int $id)
    {
        header('Content-Type: application/json');

        try {
            $eliminado = $this->tipoPeriodoModel->delete($id);

            if ($eliminado) {
                echo json_encode([
                    'success' => true,
                    'message' => 'El registro ha sido eliminado correctamente.'
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'No se encontró el registro o ya fue eliminado.'
                ]);
            }
        } catch (\Throwable $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Error en el servidor: ' . $e->getMessage()
            ]);
        }
        exit; // Detiene la ejecución para que solo devuelva el JSON
    }

    public function wastebasket()
    {
        $title = "Papelera de Tipos de Periodo de Evaluación";
        $search = isset($_GET['search']) ? $_GET['search'] : "";

        // 1. Iniciamos el filtro de borrados lógicos
        $query = $this->tipoPeriodoModel->onlyTrashed();

        if ($search !== "") {
            // Obtenemos dinámicamente el nombre de la tabla del modelo (ej: usuarios)
            $table = $this->tipoPeriodoModel->getTable() ?? 'sw_tipo_periodo'; // Asegura tener un método getTable o pon el nombre de tu tabla directamente

            // 2. Asignamos el WHERE explícito calificando las columnas con su tabla
            $query->where = "{$table}.deleted_at IS NOT NULL AND ({$table}.tp_descripcion LIKE ? OR {$table}.tp_slug LIKE ?)";

            $query->values = [
                '%' . $search . '%',
                '%' . $search . '%'
            ];
        }

        // 3. Ordenamos y paginamos de forma nativa
        $tipos_periodo = $query->orderBy('deleted_at', 'DESC')->paginate(5);

        // 4. Renderizamos la vista de la papelera
        return $this->view('admin.tiposperiodo.wastebasket', compact('tipos_periodo', 'title'));
    }

    // Método para restaurar un usuario (Botón Verde)
    public function restore(int $id)
    {
        header('Content-Type: application/json');
        try {
            // Llama al método restore() que añadimos en la clase Model
            $restaurado = $this->tipoPeriodoModel->restore($id);

            if ($restaurado) {
                echo json_encode(['success' => true, 'message' => 'El Tipo de Periodo de Evaluación ha sido restaurado con éxito.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'No se pudo restaurar el Tipo de Periodo de Evaluación.']);
            }
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    // Método para eliminación física definitiva (Botón Rojo)
    public function destroy(int $id)
    {
        header('Content-Type: application/json');

        try {
            // 1. Buscamos al usuario en la base de datos antes de borrarlo
            $perfil = $this->tipoPeriodoModel->withTrashed()->find($id);

            if (!$perfil) {
                echo json_encode([
                    'success' => false,
                    'titulo'  => 'Atención',
                    'mensaje' => 'El Tipo de Periodo de Evaluación no existe en el sistema.',
                    'estado'  => 'warning'
                ]);
                exit;
            }

            // 2. Ejecutamos la eliminación física definitiva en la base de datos
            $resultado = $this->tipoPeriodoModel->forceDelete($id);

            if ($resultado) {
                echo json_encode([
                    'success' => true,
                    'titulo'  => '¡Completado!',
                    'mensaje' => 'El Tipo de Periodo de Evaluación ha sido eliminado permanentemente del sistema.',
                    'estado'  => 'success'
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'titulo'  => 'Error',
                    'mensaje' => 'No se pudo eliminar el registro de la base de datos.',
                    'estado'  => 'error'
                ]);
            }
        } catch (\mysqli_sql_exception $e) {
            // CAPTURA EXITOSA: el catch atrapa el error 1451 (Claves foráneas) perfectamente
            if ($e->getCode() === 1451) {
                echo json_encode([
                    'success' => false,
                    'titulo'  => 'No se puede eliminar',
                    'mensaje' => 'El Tipo de Periodo de Evaluación tiene registros vinculados. Debe reasignar o borrar esas dependencias antes de eliminarlo de forma definitiva.',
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
        } catch (\Exception $e) {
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
