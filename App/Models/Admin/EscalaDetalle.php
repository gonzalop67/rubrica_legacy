<?php

namespace App\Models\Admin;

use App\Models\Model;

class EscalaDetalle extends Model
{
    protected string $table = 'sw_escala_detalle';
    protected string $primaryKey = 'id_escala_detalle';

    protected array $fillable = [
        'id_escala',
        'ec_cualitativa',
        'ec_cuantitativa',
        'ec_equivalencia',
        'ec_nota_minima',
        'ec_nota_maxima',
        'ec_color',
        'ec_orden'
    ];

    protected bool $useSoftDeletes = false;

    public function obtenerPorEscala(int $idEscala): array
    {
        $sql = "SELECT * 
                  FROM {$this->table} 
                 WHERE id_escala = ? 
              ORDER BY ec_orden ASC, ec_nota_maxima DESC";

        return $this->query($sql, [$idEscala], 'i')->get();
    }

    public function validate(array $data, ?int $id = null): bool
    {
        $this->errors = [];

        $min = (float) ($data['ec_nota_minima'] ?? -1);
        $max = (float) ($data['ec_nota_maxima'] ?? -1);

        if (empty(trim($data['ec_cualitativa'] ?? ''))) {
            $this->errors['ec_cualitativa'] = "La descripción cualitativa es obligatoria.";
        }

        if (empty(trim($data['ec_equivalencia'] ?? ''))) {
            $this->errors['ec_equivalencia'] = "La equivalencia (ej. DAR, A+) es obligatoria.";
        }

        if ($min < 0 || $max > 10 || $min > $max) {
            $this->errors['ec_nota_minima'] = "El rango de notas debe estar entre 0.00 y 10.00 (mínima <= máxima).";
        }

        return empty($this->errors);
    }
}
