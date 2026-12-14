<?php

namespace App\Models\Admin;

use App\Models\Model;

class ParaleloTutor extends Model
{
    protected string $table = 'sw_paralelo_tutor';
    protected string $primaryKey = 'id_paralelo_tutor';

    protected array $fillable = [
        'id_periodo_lectivo',
        'id_paralelo',
        'id_usuario'
    ];

    /**
     * Lista todos los paralelos asociados a tutores en el período lectivo actual.
     */
    public function getPorPeriodo(int $idPeriodoLectivo): array
    {
        $sql = "
            SELECT 
                pt.id_paralelo_tutor,
                pt.id_periodo_lectivo,
                pt.id_paralelo,
                pt.id_usuario,
                CONCAT(c.cu_nombre, ' ', p.pa_nombre, ' - [', e.es_figura, ']') AS paralelo_nombre,
                CONCAT(per.primer_apellido, ' ', COALESCE(per.segundo_apellido, ''), ' ', per.primer_nombre, ' ', COALESCE(per.segundo_nombre, '')) AS tutor_nombre
            FROM sw_paralelo_tutor pt
            INNER JOIN sw_paralelo p ON p.id_paralelo = pt.id_paralelo
            INNER JOIN sw_curso c ON c.id_curso = p.id_curso
            INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
            INNER JOIN sw_usuario u ON u.id_usuario = pt.id_usuario
            INNER JOIN sw_persona per ON per.id_persona = u.persona_id
            WHERE pt.id_periodo_lectivo = ?
            ORDER BY p.pa_orden ASC, pt.id_paralelo_tutor ASC
        ";

        return $this->query($sql, [$idPeriodoLectivo], 'i')->get();
    }

    /**
     * Verifica si el paralelo ya tiene un tutor asignado en el período lectivo.
     */
    public function existeAsociacion(int $idParalelo, int $idPeriodoLectivo): bool
    {
        $sql = "
            SELECT COUNT(*) AS total 
            FROM sw_paralelo_tutor 
            WHERE id_paralelo = ? 
              AND id_periodo_lectivo = ?
        ";

        $row = $this->query($sql, [$idParalelo, $idPeriodoLectivo], 'ii')->first();
        return (int) ($row['total'] ?? 0) > 0;
    }
}
