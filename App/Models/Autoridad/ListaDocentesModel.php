<?php

namespace App\Models\Autoridad;

use App\Models\Model;

class ListaDocentesModel extends Model
{
    protected string $table = 'sw_distributivo';
    protected string $primaryKey = 'id_distributivo';
    protected bool $useSoftDeletes = false;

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
     * Obtiene las asignaturas y docentes asignados a un paralelo.
     */
    public function obtenerDocentesPorParalelo(int $idParalelo): array
    {
        $par = $this->query(
            "SELECT id_curso FROM sw_paralelo WHERE id_paralelo = ? LIMIT 1",
            [$idParalelo],
            'i'
        )->first();

        if (!$par) {
            return [];
        }

        $idCurso = (int) $par['id_curso'];

        return $this->query(
            "SELECT TRIM(CONCAT(COALESCE(pe.titulo, ''), ' ', COALESCE(pe.nombre_completo, ''))) AS docente,
                    a.as_nombre
               FROM sw_distributivo di
         INNER JOIN sw_malla_curricular ma ON ma.id_malla_curricular = di.id_malla_curricular
         INNER JOIN sw_usuario u ON u.id_usuario = di.id_usuario
         INNER JOIN sw_persona pe ON pe.id_persona = u.persona_id
         INNER JOIN sw_asignatura a ON a.id_asignatura = di.id_asignatura
              WHERE ma.id_curso = ?
                AND di.id_paralelo = ?
           ORDER BY a.as_nombre ASC",
            [$idCurso, $idParalelo],
            'ii'
        )->get();
    }
}
