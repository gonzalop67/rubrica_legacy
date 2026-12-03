<?php

namespace App\Models\Admin;

use App\Models\Model;

class Area extends Model
{
    protected string $table = 'sw_area';
    protected string $primaryKey = 'id_area';
    
    // Define los campos que se pueden llenar masivamente
    protected array $fillable = [
        'ar_nombre'
    ];

    // Activa o desactiva el Soft Delete según tus necesidades en la tabla
    protected bool $useSoftDeletes = true;
    
    public function validate(array $data, ?int $id = null): bool
    {
        $this->errors = [];

        // Limpiar espacios múltiples en el nombre
        $nombre = preg_replace('/\s+/', ' ', trim($data['nombre'] ?? ''));

        // -------------------------------------------------------------
        // VALIDACIÓN: NOMBRE
        // -------------------------------------------------------------
        if (empty($nombre)) {
            $this->errors['nombre'] = "El campo Nombre es obligatorio.";
        } elseif (!preg_match('/^[a-zA-ZÀ-ÿ.\s]{4,64}$/u', $nombre)) {
            // Nota: Se agrega el modificador 'u' (Unicode) para soportar acentos correctamente en PHP
            $this->errors['nombre'] = "El nombre del área tiene que ser de 4 a 64 caracteres (alfabéticos con acentos y espacio).";
        } elseif ($this->exists('ar_nombre', $nombre, $id)) {
            $this->errors['nombre'] = "Ya existe el Nombre de Área en la base de datos.";
        }

        return empty($this->errors);
    }
}
