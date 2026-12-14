<?php

namespace App\Models\Admin;

use App\Models\Model;

class ParaleloInspector extends Model
{
    protected string $table = 'sw_paralelo_inspector';
    protected string $primaryKey = 'id_paralelo_inspector';

    protected array $fillable = [
        'id_periodo_lectivo',
        'id_paralelo',
        'id_usuario'
    ];

    /**
     * Lista todos los paralelos asociados a inspectores en el período lectivo actual.
     */
    public function getPorPeriodo(int $idPeriodoLectivo): array
    {
        $sql = "
            SELECT 
                pi.id_paralelo_inspector,
                pi.id_periodo_lectivo,
                pi.id_paralelo,
                pi.id_usuario,
                CONCAT(c.cu_nombre, ' ', p.pa_nombre, ' - ', e.es_figura, ' - ', j.jo_nombre) AS paralelo_nombre,
                CONCAT(per.primer_apellido, ' ', COALESCE(per.segundo_apellido, ''), ' ', per.primer_nombre, ' ', COALESCE(per.segundo_nombre, '')) AS inspector_nombre
            FROM sw_paralelo_inspector pi
            INNER JOIN sw_paralelo p ON p.id_paralelo = pi.id_paralelo
            INNER JOIN sw_curso c ON c.id_curso = p.id_curso
            INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
            INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
            INNER JOIN sw_usuario u ON u.id_usuario = pi.id_usuario
            INNER JOIN sw_persona per ON per.id_persona = u.persona_id
            WHERE pi.id_periodo_lectivo = ?
            ORDER BY p.pa_orden ASC, pi.id_paralelo_inspector ASC
        ";

        return $this->query($sql, [$idPeriodoLectivo], 'i')->get();
    }

    /**
     * Verifica si el paralelo ya tiene asignado un inspector en el período lectivo.
     */
    public function existeAsociacion(int $idParalelo, int $idPeriodoLectivo): bool
    {
        $sql = "
            SELECT COUNT(*) AS total 
            FROM sw_paralelo_inspector 
            WHERE id_paralelo = ? 
              AND id_periodo_lectivo = ?
        ";

        $row = $this->query($sql, [$idParalelo, $idPeriodoLectivo], 'ii')->first();
        return (int) ($row['total'] ?? 0) > 0;
    }
}
