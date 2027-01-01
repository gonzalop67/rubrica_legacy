<?php

namespace App\Models\Autoridad;

use App\Models\Model;

class Inasistencia extends Model
{
    protected string $table = 'sw_inasistencia';
    protected string $primaryKey = 'id_inasistencia';
    protected bool $useSoftDeletes = false;

    protected array $fillable = [
        'in_nombre',
        'in_abreviatura'
    ];

    /**
     * Lista todas las definiciones de inasistencia ordenadas por abreviatura.
     */
    public function listarOrdenadas(): array
    {
        return $this->query(
            "SELECT id_inasistencia, in_nombre, in_abreviatura 
               FROM sw_inasistencia 
           ORDER BY in_abreviatura ASC"
        )->get();
    }

    /**
     * Verifica si ya existe otra inasistencia con el mismo nombre o abreviatura.
     */
    public function existeDuplicado(string $nombre, string $abreviatura, int $excluirId = 0): bool
    {
        $row = $this->query(
            "SELECT id_inasistencia 
               FROM sw_inasistencia 
              WHERE (UPPER(in_nombre) = UPPER(?) OR UPPER(in_abreviatura) = UPPER(?))
                AND id_inasistencia != ?
              LIMIT 1",
            [$nombre, $abreviatura, $excluirId],
            'ssi'
        )->first();

        return !empty($row);
    }
}
