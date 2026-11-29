<?php

namespace App\Models\Admin;

use App\Models\Model;

class TipoPeriodo extends Model
{
    protected string $table = 'sw_tipo_periodo';
    protected string $primaryKey = 'id_tipo_periodo';

    // Define los campos que se pueden llenar masivamente
    protected array $fillable = [
        'tp_descripcion',
        'tp_slug',
        'tipo_periodo'
    ];

    // Activa o desactiva el Soft Delete según tus necesidades en la tabla
    protected bool $useSoftDeletes = true;

    public array $errors = [];

    public function validate(array $data, ?int $ignoreId = null): bool
    {
        $this->errors = [];

        $descripcion = trim($data['descripcion'] ?? '');
        $slug        = trim($data['slug'] ?? '');

        if ($descripcion === '') {
            $this->errors['descripcion'] = 'La descripción es obligatoria.';
        } elseif (mb_strlen($descripcion) > 64) {
            $this->errors['descripcion'] = 'La descripción no puede superar los 64 caracteres.';
        }

        if ($slug === '') {
            $this->errors['slug'] = 'El slug es obligatorio.';
        } elseif (mb_strlen($slug) > 64) {
            $this->errors['slug'] = 'El slug no puede superar los 64 caracteres.';
        } else {
            // Validar unicidad del slug
            $sql = "SELECT id_tipo_periodo FROM {$this->table} WHERE tp_slug = ?";
            $params = [$slug];
            $types = 's';

            if ($ignoreId !== null) {
                $sql .= " AND id_tipo_periodo != ?";
                $params[] = $ignoreId;
                $types .= 'i';
            }

            $existe = $this->query($sql, $params, $types)->first();
            if ($existe) {
                $this->errors['tp_slug'] = 'Este slug ya está registrado en otro tipo de periodo.';
            }
        }

        return empty($this->errors);
    }
}
