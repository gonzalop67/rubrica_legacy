<?php

namespace App\Models\Autoridad;

use App\Models\Model;

class HorarioSemanal extends Model
{
    protected string $table = 'sw_horario_clases';
    protected string $primaryKey = 'id_horario_clase';
    protected bool $useSoftDeletes = false;

    /**
     * Obtiene las definiciones de horario del período lectivo activo.
     */
    public function obtenerHorariosPeriodo(int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT id_horario_def, ho_titulo, estado 
               FROM sw_horario_def 
              WHERE id_periodo_lectivo = ? 
           ORDER BY fecha_inicial DESC",
            [$idPeriodoLectivo],
            'i'
        )->get();
    }

    /**
     * Obtiene los paralelos del período lectivo activo.
     */
    public function obtenerParalelosPeriodo(int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT p.id_paralelo,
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
           ORDER BY p.pa_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();
    }

    /**
     * Obtiene las asignaturas asociadas al curso del paralelo seleccionado.
     */
    public function obtenerAsignaturasParalelo(int $idParalelo): array
    {
        return $this->query(
            "SELECT a.id_asignatura, a.as_nombre 
               FROM sw_asignatura_curso ac
         INNER JOIN sw_asignatura a ON ac.id_asignatura = a.id_asignatura
         INNER JOIN sw_paralelo p ON ac.id_curso = p.id_curso AND ac.id_periodo_lectivo = p.id_periodo_lectivo
              WHERE p.id_paralelo = ?
           ORDER BY ac.ac_orden ASC, a.as_nombre ASC",
            [$idParalelo],
            'i'
        )->get();
    }

    /**
     * Obtiene los bloques de horas de una definición de horario.
     */
    public function obtenerBloquesHoras(int $idHorarioDef): array
    {
        return $this->query(
            "SELECT id_horario_detalle, nombre, hora_inicio, hora_fin 
               FROM sw_horario_detalles 
              WHERE id_horario_def = ? 
           ORDER BY hora_inicio ASC",
            [$idHorarioDef],
            'i'
        )->get();
    }

    /**
     * Obtiene tanto los bloques horarios como las clases asignadas al paralelo.
     */
    public function obtenerMatriz(int $idParalelo, int $idHorarioDef): array
    {
        $horas = $this->obtenerBloquesHoras($idHorarioDef);

        $clases = $this->query(
            "SELECT h.id_horario_clase,
                    h.dia_semana AS id_dia_semana,
                    h.id_horario_detalle AS id_hora_clase,
                    h.id_asignatura,
                    a.as_nombre,
                    COALESCE(NULLIF(pe.nombre_corto, ''), pe.nombre_completo, 'Sin docente') AS docente_nombre
               FROM sw_horario_clases h
         INNER JOIN sw_asignatura a ON h.id_asignatura = a.id_asignatura
          LEFT JOIN sw_usuario u ON h.id_usuario = u.id_usuario
          LEFT JOIN sw_persona pe ON u.persona_id = pe.id_persona
              WHERE h.id_paralelo = ?
                AND h.id_horario_def = ?",
            [$idParalelo, $idHorarioDef],
            'ii'
        )->get();

        return [
            'horas'  => $horas,
            'clases' => $clases
        ];
    }

    /**
     * Valida ocupación de celda, asignación de docente y cruce de horario antes de asociar.
     */
    public function validarYAsociar(int $idParalelo, int $idAsignatura, int $diaSemana, int $idHorarioDetalle, int $idHorarioDef, bool $forzarCruce = false): array
    {
        // 1. Verificar si la celda ya está ocupada en este paralelo
        $ocupada = $this->query(
            "SELECT id_horario_clase 
               FROM sw_horario_clases 
              WHERE id_paralelo = ? 
                AND dia_semana = ? 
                AND id_horario_detalle = ? 
                AND id_horario_def = ? 
              LIMIT 1",
            [$idParalelo, $diaSemana, $idHorarioDetalle, $idHorarioDef],
            'iiii'
        )->first();

        if ($ocupada) {
            return ['ok' => false, 'codigo' => 'CELDA_OCUPADA', 'mensaje' => 'Esta celda ya tiene una asignatura asignada.'];
        }

        // 2. Verificar docente designado en el distributivo
        $dist = $this->query(
            "SELECT d.id_usuario, COALESCE(pe.nombre_completo, 'Docente') AS docente
               FROM sw_distributivo d
         INNER JOIN sw_usuario u ON u.id_usuario = d.id_usuario
          LEFT JOIN sw_persona pe ON pe.id_persona = u.persona_id
              WHERE d.id_paralelo = ? 
                AND d.id_asignatura = ? 
              LIMIT 1",
            [$idParalelo, $idAsignatura],
            'ii'
        )->first();

        if (!$dist || empty($dist['id_usuario'])) {
            return ['ok' => false, 'codigo' => 'SIN_DOCENTE', 'mensaje' => 'No se ha designado un docente para esta asignatura en este paralelo.'];
        }

        $idUsuario = (int) $dist['id_usuario'];

        // 3. Verificar cruce de horario del docente en otro paralelo
        if (!$forzarCruce) {
            $cruce = $this->query(
                "SELECT c.cu_nombre, p.pa_nombre 
                   FROM sw_horario_clases hc
             INNER JOIN sw_paralelo p ON p.id_paralelo = hc.id_paralelo
             INNER JOIN sw_curso c ON c.id_curso = p.id_curso
                  WHERE hc.id_usuario = ? 
                    AND hc.dia_semana = ? 
                    AND hc.id_horario_detalle = ? 
                    AND hc.id_horario_def = ? 
                    AND hc.id_paralelo != ? 
                  LIMIT 1",
                [$idUsuario, $diaSemana, $idHorarioDetalle, $idHorarioDef, $idParalelo],
                'iiiii'
            )->first();

            if ($cruce) {
                return [
                    'ok'      => false,
                    'codigo'  => 'CRUCE_DOCENTE',
                    'mensaje' => "El docente ({$dist['docente']}) ya tiene clase en {$cruce['cu_nombre']} \"{$cruce['pa_nombre']}\" a esta misma hora. ¿Desea asociar de todas formas?"
                ];
            }
        }

        // 4. Insertar asociación en sw_horario_clases
        $this->query(
            "INSERT INTO sw_horario_clases (id_paralelo, id_asignatura, dia_semana, id_horario_detalle, id_usuario, id_horario_def) 
             VALUES (?, ?, ?, ?, ?, ?)",
            [$idParalelo, $idAsignatura, $diaSemana, $idHorarioDetalle, $idUsuario, $idHorarioDef],
            'iiiiii'
        );

        return ['ok' => true, 'mensaje' => 'Asignatura colocada correctamente.'];
    }

    /**
     * Elimina una asignatura de una celda específica del tablero.
     */
    public function eliminarCelda(int $idParalelo, int $diaSemana, int $idHorarioDetalle, int $idHorarioDef): void
    {
        $this->query(
            "DELETE FROM sw_horario_clases 
              WHERE id_paralelo = ? 
                AND dia_semana = ? 
                AND id_horario_detalle = ? 
                AND id_horario_def = ?",
            [$idParalelo, $diaSemana, $idHorarioDetalle, $idHorarioDef],
            'iiii'
        );
    }
}
