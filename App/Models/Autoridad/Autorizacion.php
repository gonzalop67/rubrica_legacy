<?php

namespace App\Models\Autoridad;

use App\Models\Model;

class Autorizacion extends Model
{
    protected string $table = 'sw_autorizacion';
    protected string $primaryKey = 'id_autorizacion';
    protected bool $useSoftDeletes = false;

    /**
     * Obtiene los paralelos del período lectivo activo ordenados por pa_orden.
     */
    public function obtenerParalelosPeriodo(int $idPeriodoLectivo): array
    {
        $sql = "SELECT p.id_paralelo,
                       c.cu_nombre,
                       p.pa_nombre,
                       e.es_figura,
                       j.jo_nombre
                  FROM sw_paralelo p
            INNER JOIN sw_curso c ON c.id_curso = p.id_curso
            INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
            INNER JOIN sw_sub_nivel_educacion s ON s.id = e.subnivel_id
            INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
                 WHERE p.id_periodo_lectivo = ?
              ORDER BY p.pa_orden ASC";

        return $this->query($sql, [$idPeriodoLectivo], 'i')->get();
    }

    /**
     * Obtiene los períodos de evaluación y sus aportes asociados al curso del paralelo.
     */
    public function obtenerAportesPorParalelo(int $idPeriodoLectivo, int $idParalelo): array
    {
        $paralelo = $this->query(
            "SELECT id_curso FROM sw_paralelo WHERE id_paralelo = ? LIMIT 1",
            [$idParalelo],
            'i'
        )->first();

        if (!$paralelo) {
            return [];
        }

        $idCurso = (int) $paralelo['id_curso'];

        $periodos = $this->query(
            "SELECT pe.id_periodo_evaluacion, pe.pe_nombre
               FROM sw_periodo_evaluacion_curso pc
         INNER JOIN sw_periodo_evaluacion pe ON pe.id_periodo_evaluacion = pc.id_periodo_evaluacion
              WHERE pc.id_periodo_lectivo = ?
                AND pe.id_tipo_periodo IN (1, 7, 8)
                AND pc.id_curso = ?
           ORDER BY pe.pe_orden ASC",
            [$idPeriodoLectivo, $idCurso],
            'ii'
        )->get();

        $resultado = [];
        foreach ($periodos as $pe) {
            $idPe = (int) $pe['id_periodo_evaluacion'];
            $aportes = $this->query(
                "SELECT id_aporte_evaluacion, ap_nombre
                   FROM sw_aporte_evaluacion
                  WHERE id_periodo_evaluacion = ?
               ORDER BY ap_orden ASC",
                [$idPe],
                'i'
            )->get();

            if (!empty($aportes)) {
                $resultado[] = [
                    'id_periodo_evaluacion' => $idPe,
                    'pe_nombre'             => $pe['pe_nombre'],
                    'aportes'               => $aportes
                ];
            }
        }

        return $resultado;
    }

    /**
     * Verifica la vigencia del aporte y devuelve la nómina de estudiantes con su estado de autorización.
     */
    public function obtenerEstudiantesParaAutorizar(int $idParalelo, int $idAporteEvaluacion): array
    {
        $cierre = $this->query(
            "SELECT ap_fecha_cierre 
               FROM sw_aporte_paralelo_cierre 
              WHERE id_aporte_evaluacion = ? 
                AND id_paralelo = ? 
              LIMIT 1",
            [$idAporteEvaluacion, $idParalelo],
            'ii'
        )->first();

        if (!$cierre || empty($cierre['ap_fecha_cierre'])) {
            return ['vigente' => false, 'sin_cierre' => true, 'estudiantes' => []];
        }

        $fechaActual = new \DateTime('now');
        $fechaCierre = new \DateTime($cierre['ap_fecha_cierre']);

        // Si el aporte aún está vigente (no ha cerrado), no se requiere autorización especial
        if ($fechaCierre >= $fechaActual) {
            return ['vigente' => true, 'sin_cierre' => false, 'estudiantes' => []];
        }

        $sql = "SELECT e.id_estudiante,
                       CONCAT(e.es_apellidos, ' ', e.es_nombres) AS estudiante,
                       CASE WHEN a.id_estudiante IS NOT NULL THEN 1 ELSE 0 END AS autorizado
                  FROM sw_estudiante e
            INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
             LEFT JOIN sw_autorizacion a 
                    ON a.id_estudiante = e.id_estudiante 
                   AND a.id_aporte_evaluacion = ? 
                   AND a.id_paralelo = ?
                 WHERE ep.id_paralelo = ?
                   AND ep.activo = 1
              ORDER BY e.es_apellidos ASC, e.es_nombres ASC";

        $estudiantes = $this->query($sql, [$idAporteEvaluacion, $idParalelo, $idParalelo], 'iii')->get();

        return [
            'vigente'     => false,
            'sin_cierre'  => false,
            'estudiantes' => $estudiantes
        ];
    }

    /**
     * Registra o revoca la autorización de cambio de calificación para un estudiante.
     */
    public function actualizarEstado(int $idEstudiante, int $idParalelo, int $idAporteEvaluacion, int $idUsuario, string $estado): void
    {
        if ($estado === 'S') {
            $existe = $this->query(
                "SELECT 1 FROM sw_autorizacion WHERE id_estudiante = ? AND id_paralelo = ? AND id_aporte_evaluacion = ? LIMIT 1",
                [$idEstudiante, $idParalelo, $idAporteEvaluacion],
                'iii'
            )->first();

            if (!$existe) {
                $fechaActual = date('Y-m-d H:i:s');
                $this->query(
                    "INSERT INTO sw_autorizacion (id_estudiante, id_paralelo, id_aporte_evaluacion, id_usuario, fecha_autorizacion) 
                     VALUES (?, ?, ?, ?, ?)",
                    [$idEstudiante, $idParalelo, $idAporteEvaluacion, $idUsuario, $fechaActual],
                    'iiiis'
                );
            }
        } else {
            $this->query(
                "DELETE FROM sw_autorizacion 
                  WHERE id_estudiante = ? 
                    AND id_paralelo = ? 
                    AND id_aporte_evaluacion = ?",
                [$idEstudiante, $idParalelo, $idAporteEvaluacion],
                'iii'
            );
        }
    }
}
