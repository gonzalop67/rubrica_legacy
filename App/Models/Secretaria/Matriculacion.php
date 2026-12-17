<?php

namespace App\Models\Secretaria;

use App\Models\Model;

class Matriculacion extends Model
{
    protected string $table = 'sw_estudiante_periodo_lectivo';
    protected string $primaryKey = 'id_estudiante_periodo_lectivo';

    public function getParalelosPorPeriodo(int $idPeriodoLectivo): array
    {
        return $this->query("
            SELECT 
                p.id_paralelo,
                p.pa_nombre,
                c.cu_nombre,
                e.es_figura
            FROM sw_paralelo p
            INNER JOIN sw_curso c ON c.id_curso = p.id_curso
            INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
            WHERE p.id_periodo_lectivo = ?
            ORDER BY e.id_especialidad ASC, c.cu_orden ASC, p.pa_orden ASC
        ", [$idPeriodoLectivo], 'i')->get();
    }

    public function getEstudiantesPorParalelo(int $idParalelo, int $idPeriodoLectivo): array
    {
        return $this->query("
            SELECT 
                e.id_estudiante,
                ep.id_estudiante_periodo_lectivo,
                ep.nro_matricula,
                e.es_apellidos,
                e.es_nombres,
                e.es_cedula,
                e.es_fec_nacim,
                ep.es_retirado,
                g.dg_nombre AS genero,
                g.dg_abreviatura
            FROM sw_estudiante e
            INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
            LEFT JOIN sw_def_genero g ON g.id_def_genero = e.id_def_genero
            WHERE ep.id_paralelo = ? 
              AND ep.id_periodo_lectivo = ? 
              AND ep.activo = 1
            ORDER BY e.es_apellidos ASC, e.es_nombres ASC
        ", [$idParalelo, $idPeriodoLectivo], 'ii')->get();
    }

    public function getDesmatriculadosPorParalelo(int $idParalelo, int $idPeriodoLectivo): array
    {
        return $this->query("
            SELECT 
                e.id_estudiante,
                ep.id_estudiante_periodo_lectivo,
                ep.nro_matricula,
                e.es_apellidos,
                e.es_nombres
            FROM sw_estudiante e
            INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
            WHERE ep.id_paralelo = ? 
              AND ep.id_periodo_lectivo = ? 
              AND ep.activo = 0
            ORDER BY e.es_apellidos ASC, e.es_nombres ASC
        ", [$idParalelo, $idPeriodoLectivo], 'ii')->get();
    }

    public function existeCedula(string $cedula, int $excluirIdEstudiante = 0): bool
    {
        if ($excluirIdEstudiante > 0) {
            $row = $this->query(
                "SELECT id_estudiante FROM sw_estudiante WHERE es_cedula = ? AND id_estudiante <> ?",
                [$cedula, $excluirIdEstudiante],
                'si'
            )->first();
        } else {
            $row = $this->query(
                "SELECT id_estudiante FROM sw_estudiante WHERE es_cedula = ?",
                [$cedula],
                's'
            )->first();
        }
        return !empty($row);
    }

    public function obtenerSiguienteNumeroMatricula(int $idPeriodoLectivo): int
    {
        $row = $this->query(
            "SELECT COALESCE(MAX(nro_matricula), 0) + 1 AS siguiente FROM sw_estudiante_periodo_lectivo WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();
        return (int) ($row['siguiente'] ?? 1);
    }

    public function tieneCalificaciones(int $idEstudiante): bool
    {
        $row = $this->query(
            "SELECT COUNT(*) AS total FROM sw_rubrica_estudiante WHERE id_estudiante = ?",
            [$idEstudiante],
            'i'
        )->first();
        return ((int) ($row['total'] ?? 0)) > 0;
    }

    public function buscarAntiguos(string $termino): array
    {
        $like = '%' . $termino . '%';
        return $this->query("
            SELECT 
                id_estudiante AS id,
                CONCAT(es_apellidos, ' ', es_nombres, ' (', es_cedula, ')') AS label,
                CONCAT(es_apellidos, ' ', es_nombres) AS value
            FROM sw_estudiante
            WHERE es_apellidos LIKE ? OR es_nombres LIKE ? OR es_nombre_completo LIKE ? OR es_cedula LIKE ?
            ORDER BY es_apellidos ASC, es_nombres ASC
            LIMIT 20
        ", [$like, $like, $like, $like], 'ssss')->get();
    }

    public function obtenerHistorial(int $idEstudiante): array
    {
        return $this->query("
            SELECT 
                ep.id_estudiante_periodo_lectivo,
                sn.nombre AS modalidad,
                CONCAT(pl.pe_anio_inicio, ' - ', pl.pe_anio_fin) AS periodo_lectivo,
                c.cu_nombre AS curso,
                p.pa_nombre AS paralelo,
                ep.es_estado
            FROM sw_estudiante_periodo_lectivo ep
            INNER JOIN sw_periodo_lectivo pl ON pl.id_periodo_lectivo = ep.id_periodo_lectivo
            LEFT JOIN sw_sub_nivel_educacion sn ON sn.id = pl.subnivel_id
            INNER JOIN sw_paralelo p ON p.id_paralelo = ep.id_paralelo
            INNER JOIN sw_curso c ON c.id_curso = p.id_curso
            WHERE ep.id_estudiante = ?
            ORDER BY pl.pe_fecha_inicio DESC
        ", [$idEstudiante], 'i')->get();
    }
}
