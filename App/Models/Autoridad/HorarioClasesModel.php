<?php

namespace App\Models\Autoridad;

use App\Models\Model;

class HorarioClasesModel extends Model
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
            "SELECT id_horario_def, ho_titulo 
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
     * Obtiene la cuadrícula de bloques horarios y asignaciones del paralelo.
     */
    public function obtenerHorarioParalelo(int $idParalelo, int $idHorarioDef): array
    {
        $horas = $this->query(
            "SELECT id_horario_detalle, nombre, hora_inicio, hora_fin 
               FROM sw_horario_detalles 
              WHERE id_horario_def = ? 
           ORDER BY hora_inicio ASC",
            [$idHorarioDef],
            'i'
        )->get();

        $clases = $this->query(
            "SELECT h.dia_semana,
                    h.id_horario_detalle,
                    a.as_nombre,
                    COALESCE(NULLIF(pe.nombre_corto, ''), pe.nombre_completo, 'Sin docente') AS docente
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
}
