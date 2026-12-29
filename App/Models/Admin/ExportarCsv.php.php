<?php

namespace App\Models\Admin;

use App\Models\Model;

class ExportarCsv extends Model
{
    protected string $table = 'sw_estudiante';
    protected string $primaryKey = 'id_estudiante';
    protected bool $useSoftDeletes = false;

    /**
     * Obtiene los paralelos del período lectivo con curso, especialidad y jornada.
     */
    public function obtenerParalelos(int $idPeriodoLectivo): array
    {
        $sql = "SELECT p.id_paralelo,
                       c.cu_nombre,
                       p.pa_nombre,
                       e.es_figura,
                       j.jo_nombre
                  FROM sw_paralelo p
            INNER JOIN sw_curso c ON p.id_curso = c.id_curso
            INNER JOIN sw_especialidad e ON c.id_especialidad = e.id_especialidad
            INNER JOIN sw_jornada j ON p.id_jornada = j.id_jornada
                 WHERE p.id_periodo_lectivo = ?
              ORDER BY c.cu_orden ASC, p.pa_orden ASC";

        return $this->query($sql, [$idPeriodoLectivo], 'i')->get();
    }

    /**
     * Obtiene la información del paralelo para nombrar el archivo CSV.
     */
    public function obtenerInfoParalelo(int $idParalelo): ?array
    {
        $sql = "SELECT c.cu_nombre, p.pa_nombre, e.es_figura
                  FROM sw_paralelo p
            INNER JOIN sw_curso c ON p.id_curso = c.id_curso
            INNER JOIN sw_especialidad e ON c.id_especialidad = e.id_especialidad
                 WHERE p.id_paralelo = ?
                 LIMIT 1";

        return $this->query($sql, [$idParalelo], 'i')->first();
    }

    /**
     * Obtiene la nómina de estudiantes matriculados activos en el paralelo.
     */
    public function obtenerEstudiantesParalelo(int $idParalelo): array
    {
        $sql = "SELECT ep.nro_matricula,
                       e.es_cedula,
                       e.es_apellidos,
                       e.es_nombres,
                       e.es_email,
                       e.es_telefono,
                       e.es_direccion,
                       e.es_sector,
                       e.es_fec_nacim,
                       ep.es_retirado
                  FROM sw_estudiante e
            INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
                 WHERE ep.id_paralelo = ?
                   AND ep.activo = 1
              ORDER BY e.es_apellidos ASC, e.es_nombres ASC";

        return $this->query($sql, [$idParalelo], 'i')->get();
    }
}
