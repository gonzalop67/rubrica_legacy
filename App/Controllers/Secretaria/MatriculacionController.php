<?php

namespace App\Controllers\Secretaria;

use App\Controllers\Controller;
use App\Models\Secretaria\Matriculacion;
use App\Reports\CertificadoMatriculaReport;

class MatriculacionController extends Controller
{
    protected Matriculacion $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new Matriculacion();
    }

    public function index()
    {
        $title = 'Matriculación de Paralelos';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $periodo = $this->model->query(
            "SELECT pe_estado FROM sw_periodo_lectivo WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();
        $periodoTerminado = $periodo['pe_estado'] ?? '';

        $paralelos = $this->model->getParalelosPorPeriodo($idPeriodoLectivo);

        $tiposDocumento = $this->model->query(
            "SELECT id_tipo_documento, td_nombre FROM sw_tipo_documento ORDER BY id_tipo_documento ASC"
        )->get();

        $generos = $this->model->query(
            "SELECT id_def_genero, dg_nombre FROM sw_def_genero ORDER BY id_def_genero ASC"
        )->get();

        $nacionalidades = $this->model->query(
            "SELECT id_def_nacionalidad, dn_nombre FROM sw_def_nacionalidad ORDER BY id_def_nacionalidad ASC"
        )->get();

        return $this->view('secretaria.matriculacion.index', compact(
            'title',
            'periodoTerminado',
            'paralelos',
            'tiposDocumento',
            'generos',
            'nacionalidades'
        ));
    }

    public function listarPorParalelo()
    {
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0) {
            $this->json(['ok' => false, 'message' => 'Debe seleccionar un paralelo.'], 422);
        }

        $estudiantes     = $this->model->getEstudiantesPorParalelo($idParalelo, $idPeriodoLectivo);
        $desmatriculados = $this->model->getDesmatriculadosPorParalelo($idParalelo, $idPeriodoLectivo);

        $mujeres = 0;
        $hombres = 0;
        foreach ($estudiantes as $est) {
            $abrev = strtoupper(trim($est['dg_abreviatura'] ?? ''));
            if ($abrev === 'F' || ($abrev === 'M' && str_starts_with(strtoupper($est['genero'] ?? ''), 'MUJ'))) {
                $mujeres++;
            } else {
                $hombres++;
            }
        }

        $this->json([
            'ok'              => true,
            'estudiantes'     => $estudiantes,
            'desmatriculados' => $desmatriculados,
            'conteo'          => [
                'total'   => count($estudiantes),
                'mujeres' => $mujeres,
                'hombres' => $hombres,
            ]
        ]);
    }

    public function verificarCedula()
    {
        $cedula  = strtoupper(trim($_POST['es_cedula'] ?? ''));
        $excluir = (int) ($_POST['id_estudiante'] ?? 0);

        if ($cedula === '') {
            $this->json(['existe' => false]);
        }

        $existe = $this->model->existeCedula($cedula, $excluir);
        $this->json([
            'existe'  => $existe,
            'message' => $existe ? "El número de documento {$cedula} ya se encuentra registrado en el sistema." : ''
        ]);
    }

    public function store()
    {
        $idPeriodoLectivo  = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idParalelo        = (int) ($_POST['id_paralelo'] ?? 0);
        $idTipoDocumento   = (int) ($_POST['id_tipo_documento'] ?? 1);
        $idDefGenero       = (int) ($_POST['id_def_genero'] ?? 1);
        $idDefNacionalidad = (int) ($_POST['id_def_nacionalidad'] ?? 1);
        $cedula            = strtoupper(trim($_POST['es_cedula'] ?? ''));
        $apellidos         = mb_strtoupper(trim($_POST['es_apellidos'] ?? ''), 'UTF-8');
        $nombres           = mb_strtoupper(trim($_POST['es_nombres'] ?? ''), 'UTF-8');
        $nombreCompleto    = trim($apellidos . ' ' . $nombres);
        $fecNacim          = trim($_POST['es_fec_nacim'] ?? '');
        $direccion         = mb_strtoupper(trim($_POST['es_direccion'] ?? ''), 'UTF-8');
        $sector            = mb_strtoupper(trim($_POST['es_sector'] ?? ''), 'UTF-8');
        $telefono          = trim($_POST['es_telefono'] ?? '');
        $email             = strtolower(trim($_POST['es_email'] ?? ''));

        if ($idParalelo <= 0 || $cedula === '' || $apellidos === '' || $nombres === '' || $fecNacim === '') {
            $this->json(['ok' => false, 'message' => 'Complete todos los campos obligatorios.'], 422);
        }

        if ($this->model->existeCedula($cedula)) {
            $this->json(['ok' => false, 'message' => 'Ya existe un estudiante registrado con ese documento.'], 422);
        }

        try {
            $this->model->query("
                INSERT INTO sw_estudiante (
                    id_tipo_documento, id_def_genero, id_def_nacionalidad,
                    es_apellidos, es_nombres, es_nombre_completo,
                    es_cedula, es_email, es_sector, es_direccion, es_telefono, es_fec_nacim
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $idTipoDocumento,
                $idDefGenero,
                $idDefNacionalidad,
                $apellidos,
                $nombres,
                $nombreCompleto,
                $cedula,
                $email,
                $sector,
                $direccion,
                $telefono,
                $fecNacim
            ], 'iiisssssssss');

            $rowId = $this->model->query("SELECT LAST_INSERT_ID() AS id")->first();
            $idEstudiante = (int) ($rowId['id'] ?? 0);

            $nroMatricula = $this->model->obtenerSiguienteNumeroMatricula($idPeriodoLectivo);

            $this->model->query("
                INSERT INTO sw_estudiante_periodo_lectivo (
                    id_estudiante, id_periodo_lectivo, id_paralelo,
                    es_estado, es_retirado, nro_matricula, activo
                ) VALUES (?, ?, ?, 'N', 'N', ?, 1)
            ", [$idEstudiante, $idPeriodoLectivo, $idParalelo, $nroMatricula], 'iiii');

            $this->json([
                'ok'            => true,
                'id_estudiante' => $idEstudiante,
                'message'       => 'Estudiante matriculado correctamente.'
            ]);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'message' => 'Error al matricular: ' . $e->getMessage()], 500);
        }
    }

    public function edit(int $id)
    {
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $estudiante = $this->model->query("
            SELECT e.*, ep.id_paralelo
            FROM sw_estudiante e
            LEFT JOIN sw_estudiante_periodo_lectivo ep 
              ON ep.id_estudiante = e.id_estudiante AND ep.id_periodo_lectivo = ?
            WHERE e.id_estudiante = ?
        ", [$idPeriodoLectivo, $id], 'ii')->first();

        if (!$estudiante) {
            $this->json(['ok' => false, 'message' => 'Estudiante no encontrado.'], 404);
        }

        $this->json(['ok' => true, 'data' => $estudiante]);
    }

    public function update(int $id)
    {
        $idPeriodoLectivo  = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idTipoDocumento   = (int) ($_POST['id_tipo_documento'] ?? 1);
        $idDefGenero       = (int) ($_POST['id_def_genero'] ?? 1);
        $idDefNacionalidad = (int) ($_POST['id_def_nacionalidad'] ?? 1);
        $cedula            = strtoupper(trim($_POST['es_cedula'] ?? ''));
        $apellidos         = mb_strtoupper(trim($_POST['es_apellidos'] ?? ''), 'UTF-8');
        $nombres           = mb_strtoupper(trim($_POST['es_nombres'] ?? ''), 'UTF-8');
        $nombreCompleto    = trim($apellidos . ' ' . $nombres);
        $fecNacim          = trim($_POST['es_fec_nacim'] ?? '');
        $direccion         = mb_strtoupper(trim($_POST['es_direccion'] ?? ''), 'UTF-8');
        $sector            = mb_strtoupper(trim($_POST['es_sector'] ?? ''), 'UTF-8');
        $telefono          = trim($_POST['es_telefono'] ?? '');
        $email             = strtolower(trim($_POST['es_email'] ?? ''));
        $nuevoParalelo     = (int) ($_POST['id_paralelo'] ?? 0);

        if ($this->model->existeCedula($cedula, $id)) {
            $this->json(['ok' => false, 'message' => 'Ese número de documento pertenece a otro estudiante.'], 422);
        }

        try {
            $this->model->query("
                UPDATE sw_estudiante SET
                    id_tipo_documento = ?,
                    id_def_genero = ?,
                    id_def_nacionalidad = ?,
                    es_apellidos = ?,
                    es_nombres = ?,
                    es_nombre_completo = ?,
                    es_cedula = ?,
                    es_email = ?,
                    es_sector = ?,
                    es_direccion = ?,
                    es_telefono = ?,
                    es_fec_nacim = ?
                WHERE id_estudiante = ?
            ", [
                $idTipoDocumento,
                $idDefGenero,
                $idDefNacionalidad,
                $apellidos,
                $nombres,
                $nombreCompleto,
                $cedula,
                $email,
                $sector,
                $direccion,
                $telefono,
                $fecNacim,
                $id
            ], 'iiisssssssssi');

            if ($nuevoParalelo > 0) {
                $this->model->query("
                    UPDATE sw_estudiante_periodo_lectivo
                    SET id_paralelo = ?
                    WHERE id_estudiante = ? AND id_periodo_lectivo = ?
                ", [$nuevoParalelo, $id, $idPeriodoLectivo], 'iii');
            }

            $this->json(['ok' => true, 'message' => 'Datos del estudiante actualizados correctamente.']);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'message' => 'Error al actualizar: ' . $e->getMessage()], 500);
        }
    }

    public function quitar(int $id)
    {
        $idPeriodoLectivo  = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $forzarEliminar    = (int) ($_POST['eliminar_definitivo'] ?? 0) === 1;
        $soloDesmatricular = (int) ($_POST['solo_desmatricular'] ?? 0) === 1;

        $tieneNotas = $this->model->tieneCalificaciones($id);

        if (!$tieneNotas && !$forzarEliminar && !$soloDesmatricular) {
            $this->json([
                'ok'                    => true,
                'requiere_confirmacion' => true,
                'tiene_notas'           => false,
                'message'               => 'El estudiante no tiene calificaciones asociadas. ¿Desea eliminarlo permanentemente o solo des-matricularlo?'
            ]);
        }

        try {
            if ($forzarEliminar && !$tieneNotas) {
                $this->model->query("DELETE FROM sw_estudiante_periodo_lectivo WHERE id_estudiante = ?", [$id], 'i');
                $this->model->query("DELETE FROM sw_estudiante WHERE id_estudiante = ?", [$id], 'i');
                $this->json(['ok' => true, 'message' => 'Estudiante eliminado permanentemente de la base de datos.']);
            } else {
                $this->model->query("
                    UPDATE sw_estudiante_periodo_lectivo
                    SET activo = 0
                    WHERE id_estudiante = ? AND id_periodo_lectivo = ?
                ", [$id, $idPeriodoLectivo], 'ii');
                $this->json(['ok' => true, 'message' => 'Estudiante des-matriculado del paralelo correctamente.']);
            }
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'message' => 'Error al procesar: ' . $e->getMessage()], 500);
        }
    }

    public function reintegrar(int $idEstudiantePeriodoLectivo)
    {
        try {
            $this->model->query(
                "UPDATE sw_estudiante_periodo_lectivo SET activo = 1 WHERE id_estudiante_periodo_lectivo = ?",
                [$idEstudiantePeriodoLectivo],
                'i'
            );
            $this->json(['ok' => true, 'message' => 'Estudiante reintegrado al paralelo correctamente.']);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'message' => 'Error al reintegrar: ' . $e->getMessage()], 500);
        }
    }

    public function destroy(int $idEstudiantePeriodoLectivo)
    {
        try {
            $this->model->query(
                "DELETE FROM sw_estudiante_periodo_lectivo WHERE id_estudiante_periodo_lectivo = ?",
                [$idEstudiantePeriodoLectivo],
                'i'
            );
            $this->json(['ok' => true, 'message' => 'Matrícula eliminada definitivamente de este periodo lectivo.']);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'message' => 'No se pudo eliminar: ' . $e->getMessage()], 400);
        }
    }

    public function cambiarEstadoRetirado(int $id)
    {
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $retirado = ($_POST['es_retirado'] ?? 'N') === 'S' ? 'S' : 'N';

        $this->model->query("
            UPDATE sw_estudiante_periodo_lectivo
            SET es_retirado = ?
            WHERE id_estudiante = ? AND id_periodo_lectivo = ?
        ", [$retirado, $id, $idPeriodoLectivo], 'sii');

        $this->json(['ok' => true]);
    }

    public function buscarAntiguos()
    {
        $term = trim($_POST['valor'] ?? '');
        if (mb_strlen($term) < 3) {
            $this->json([]);
        }
        $resultados = $this->model->buscarAntiguos($term);
        $this->json($resultados);
    }

    public function historial()
    {
        $idEstudiante = (int) ($_POST['id_estudiante'] ?? 0);
        if ($idEstudiante <= 0) {
            $this->json(['ok' => false, 'items' => []], 422);
        }
        $items = $this->model->obtenerHistorial($idEstudiante);
        $this->json(['ok' => true, 'items' => $items]);
    }

    public function matricularAntiguo()
    {
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);
        $idEstudiante     = (int) ($_POST['id_estudiante'] ?? 0);
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);

        if ($idEstudiante <= 0 || $idParalelo <= 0) {
            $this->json(['ok' => false, 'message' => 'Seleccione un estudiante y un paralelo válido.'], 422);
        }

        $yaMatriculado = $this->model->query("
            SELECT ep.id_estudiante_periodo_lectivo, p.pa_nombre, c.cu_nombre
            FROM sw_estudiante_periodo_lectivo ep
            INNER JOIN sw_paralelo p ON p.id_paralelo = ep.id_paralelo
            INNER JOIN sw_curso c ON c.id_curso = p.id_curso
            WHERE ep.id_estudiante = ? AND ep.id_periodo_lectivo = ?
        ", [$idEstudiante, $idPeriodoLectivo], 'ii')->first();

        if ($yaMatriculado) {
            $this->json([
                'ok'      => false,
                'message' => "El estudiante ya consta matriculado en {$yaMatriculado['cu_nombre']} \"{$yaMatriculado['pa_nombre']}\" en este periodo."
            ], 422);
        }

        $nroMatricula = $this->model->obtenerSiguienteNumeroMatricula($idPeriodoLectivo);

        $this->model->query("
            INSERT INTO sw_estudiante_periodo_lectivo (
                id_estudiante, id_periodo_lectivo, id_paralelo,
                es_estado, es_retirado, nro_matricula, activo
            ) VALUES (?, ?, ?, 'N', 'N', ?, 1)
        ", [$idEstudiante, $idPeriodoLectivo, $idParalelo, $nroMatricula], 'iiii');

        $this->json(['ok' => true, 'message' => 'Estudiante antiguo matriculado correctamente en el paralelo.']);
    }

    public function certificado()
    {
        $idEstudiante = (int) ($_POST['id_estudiante'] ?? 0);
        $idParalelo   = (int) ($_POST['id_paralelo_certificado'] ?? 0);
        $idPeriodo    = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        // 1. Obtener datos de la institución
        $institucion = $this->model->query("SELECT * FROM sw_institucion LIMIT 1")->first();

        // 2. Obtener datos del estudiante y su matrícula
        $datos = $this->model->query(
            "SELECT e.es_apellidos, e.es_nombres, ep.nro_matricula,
                    te.te_nombre, jo.jo_nombre, cu.cu_nombre, pa.pa_nombre,
                    pl.pe_anio_inicio, pl.pe_anio_fin
             FROM sw_estudiante e
             INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
             INNER JOIN sw_paralelo pa ON pa.id_paralelo = ?
             INNER JOIN sw_curso cu ON cu.id_curso = pa.id_curso
             INNER JOIN sw_especialidad es ON es.id_especialidad = cu.id_especialidad
             INNER JOIN sw_tipo_educacion te ON te.id_tipo_educacion = es.id_tipo_educacion
             INNER JOIN sw_jornada jo ON jo.id_jornada = pa.id_jornada
             INNER JOIN sw_periodo_lectivo pl ON pl.id_periodo_lectivo = ep.id_periodo_lectivo
             WHERE ep.id_estudiante = ? AND ep.id_periodo_lectivo = ?",
            [$idParalelo, $idEstudiante, $idPeriodo],
            'iii'
        )->first();

        if (!$institucion || !$datos) {
            http_response_code(404);
            exit('No se encontraron los datos necesarios para generar el certificado.');
        }

        $reporte = new CertificadoMatriculaReport($institucion);
        $reporte->generar($datos);
    }
}
