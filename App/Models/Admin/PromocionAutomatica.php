<?php

namespace App\Models\Admin;

use App\Models\Model;

class PromocionAutomatica extends Model
{
    protected string $table = 'sw_promocion_automatica';
    protected string $primaryKey = 'id_promocion_automatica';

    protected array $fillable = [
        'id_periodo_lectivo',
        'id_paralelo_actual',
        'id_paralelo_anterior',
        'pro_estado'
    ];

    /**
     * Lista las asociaciones de paralelo actual -> paralelo anterior del período lectivo.
     */
    public function getPorPeriodo(int $idPeriodoLectivo): array
    {
        $sql = "
            SELECT 
                pa.id_promocion_automatica,
                pa.id_periodo_lectivo,
                pa.id_paralelo_actual,
                pa.id_paralelo_anterior,
                COALESCE(pa.pro_estado, 0) AS pro_estado,
                CONCAT(cu_act.cu_nombre, ' ', p_act.pa_nombre, ' [', es_act.es_abreviatura, '] - ', jo_act.jo_nombre) AS paralelo_actual_nombre,
                CONCAT(cu_ant.cu_nombre, ' ', p_ant.pa_nombre, ' [', es_ant.es_abreviatura, '] - ', jo_ant.jo_nombre) AS paralelo_anterior_nombre
            FROM sw_promocion_automatica pa
            INNER JOIN sw_paralelo p_act ON p_act.id_paralelo = pa.id_paralelo_actual
            INNER JOIN sw_curso cu_act ON cu_act.id_curso = p_act.id_curso
            INNER JOIN sw_especialidad es_act ON es_act.id_especialidad = cu_act.id_especialidad
            INNER JOIN sw_jornada jo_act ON jo_act.id_jornada = p_act.id_jornada
            INNER JOIN sw_paralelo p_ant ON p_ant.id_paralelo = pa.id_paralelo_anterior
            INNER JOIN sw_curso cu_ant ON cu_ant.id_curso = p_ant.id_curso
            INNER JOIN sw_especialidad es_ant ON es_ant.id_especialidad = cu_ant.id_especialidad
            INNER JOIN sw_jornada jo_ant ON jo_ant.id_jornada = p_ant.id_jornada
            WHERE pa.id_periodo_lectivo = ?
            ORDER BY p_act.pa_orden ASC, pa.id_promocion_automatica ASC
        ";

        return $this->query($sql, [$idPeriodoLectivo], 'i')->get();
    }

    /**
     * Verifica si ya existe la asociación entre el paralelo actual y anterior.
     */
    public function existeAsociacion(int $idParaleloActual, int $idParaleloAnterior): bool
    {
        $sql = "
            SELECT COUNT(*) AS total 
            FROM sw_promocion_automatica 
            WHERE id_paralelo_actual = ? 
              AND id_paralelo_anterior = ?
        ";

        $row = $this->query($sql, [$idParaleloActual, $idParaleloAnterior], 'ii')->first();
        return (int) ($row['total'] ?? 0) > 0;
    }

    /**
     * Obtiene el ID del período lectivo inmediatamente anterior al actual
     * compartiendo el mismo subnivel_id y oferta_educativa_id.
     */
    public function obtenerPeriodoAnterior(int $idPeriodoActual): int
    {
        $actual = $this->query(
            "SELECT subnivel_id, oferta_educativa_id, pe_fecha_inicio 
             FROM sw_periodo_lectivo 
             WHERE id_periodo_lectivo = ?",
            [$idPeriodoActual],
            'i'
        )->first();

        if (!$actual) {
            return 0;
        }

        $anterior = $this->query(
            "SELECT id_periodo_lectivo 
             FROM sw_periodo_lectivo 
             WHERE subnivel_id = ? 
               AND oferta_educativa_id = ? 
               AND id_periodo_lectivo < ? 
             ORDER BY pe_fecha_inicio DESC, id_periodo_lectivo DESC 
             LIMIT 1",
            [
                (int) $actual['subnivel_id'],
                (int) $actual['oferta_educativa_id'],
                $idPeriodoActual
            ],
            'iii'
        )->first();

        return (int) ($anterior['id_periodo_lectivo'] ?? 0);
    }
}
