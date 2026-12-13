<?php

namespace App\Models\Admin;

use App\Models\Model;

class EscalaCabecera extends Model
{
    protected string $table = 'sw_escala_cabecera';
    protected string $primaryKey = 'id_escala';

    protected array $fillable = [
        'id_periodo_lectivo',
        'subnivel_id',
        'es_nombre',
        'es_tipo',
        'es_activo'
    ];

    protected bool $useSoftDeletes = false;

    public function obtenerPorPeriodo(int $idPeriodoLectivo): array
    {
        $sql = "SELECT c.*, s.nombre AS subnivel_nombre
                  FROM {$this->table} c
             LEFT JOIN sw_sub_nivel_educacion s ON s.id = c.subnivel_id
                 WHERE c.id_periodo_lectivo = ?
              ORDER BY c.id_escala ASC";

        return $this->query($sql, [$idPeriodoLectivo], 'i')->get();
    }

    public function validate(array $data, ?int $id = null): bool
    {
        $this->errors = [];

        if (empty(trim($data['es_nombre'] ?? ''))) {
            $this->errors['es_nombre'] = "El nombre de la escala es obligatorio.";
        }

        if (!in_array($data['es_tipo'] ?? '', ['CUANTITATIVA', 'CUALITATIVA'])) {
            $this->errors['es_tipo'] = "El tipo de escala no es válido.";
        }

        return empty($this->errors);
    }
}
