<?php

namespace App\Models\Admin;

use App\Models\Model;

class TipoAporte extends Model
{
    protected string $table = 'sw_tipo_aporte';
    protected string $primaryKey = 'id_tipo_aporte';
    
    // Define los campos que se pueden llenar masivamente
    protected array $fillable = ['ta_descripcion'];

    // Activa o desactiva el Soft Delete según tus necesidades en la tabla
    protected bool $useSoftDeletes = true; 

    public function validate(array $data, ?int $ignoreId = null): bool
    {
        $this->errors = [];

        $descripcion = trim($data['descripcion'] ?? '');

        if ($descripcion === '') {
            $this->errors['descripcion'] = 'La descripción es obligatoria.';
        } elseif (mb_strlen($descripcion) > 45) {
            $this->errors['slug'] = 'El slug no puede superar los 45 caracteres.';
        } else {
            // Validar unicidad de la descripción
            $sql = "SELECT id_tipo_aporte FROM {$this->table} WHERE ta_descripcion = ?";
            $params = [$descripcion];
            $types = 's';

            if ($ignoreId !== null) {
                $sql .= " AND id_tipo_aporte != ?";
                $params[] = $ignoreId;
                $types .= 'i';
            }

            $existe = $this->query($sql, $params, $types)->first();
            if ($existe) {
                $this->errors['descripcion'] = 'Esta descripción ya está registrada en otro tipo de periodo.';
            }
        }

        return empty($this->errors);
    }
}
