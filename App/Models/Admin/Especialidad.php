<?php

namespace App\Models\Admin;

use App\Models\Model;

class Especialidad extends Model
{
    protected string $table = 'sw_especialidad';
    protected string $primaryKey = 'id_especialidad';

    protected array $fillable = [
        'subnivel_id',
        'id_tipo_educacion',
        'es_nombre',
        'es_figura',
        'es_abreviatura',
        'es_orden'
    ];

    protected bool $useSoftDeletes = false;

    /**
     * Obtiene todas las especialidades con el nombre de su subnivel educativo.
     */
    public function obtenerEspecialidadesConSubnivel(): array
    {
        $sql = "SELECT 
                    e.id_especialidad,
                    e.subnivel_id,
                    e.id_tipo_educacion,
                    e.es_nombre,
                    e.es_figura,
                    e.es_abreviatura,
                    e.es_orden,
                    sn.nombre AS subnivel_nombre
                FROM sw_especialidad e
                LEFT JOIN sw_sub_nivel_educacion sn ON sn.id = e.subnivel_id
                ORDER BY sn.orden ASC, e.es_orden ASC, e.es_nombre ASC";

        $stmt = $this->connection->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->execute();
        $resultado = $stmt->get_result();

        return ($resultado instanceof \mysqli_result) ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Obtiene los subniveles activos (deleted_at IS NULL) para el select.
     */
    public function obtenerSubnivelesActivos(): array
    {
        $sql = "SELECT id, nombre, es_bachillerato 
                FROM sw_sub_nivel_educacion 
                WHERE deleted_at IS NULL 
                ORDER BY orden ASC";

        $stmt = $this->connection->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->execute();
        $resultado = $stmt->get_result();

        return ($resultado instanceof \mysqli_result) ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function validate(array $data, ?int $id = null): bool
    {
        $this->errors = [];

        $subnivelId  = (int) ($data['subnivel_id'] ?? 0);
        $nombre      = preg_replace('/\s+/', ' ', trim($data['nombre'] ?? ''));
        $figura      = preg_replace('/\s+/', ' ', trim($data['figura'] ?? ''));
        $abreviatura = trim($data['abreviatura'] ?? '');

        if ($subnivelId <= 0) {
            $this->errors['subnivel_id'] = 'Debe seleccionar un Subnivel Educativo.';
        }

        if ($nombre === '') {
            $this->errors['nombre'] = 'El nombre de la especialidad es obligatorio.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 64) {
            $this->errors['nombre'] = 'El nombre no puede superar los 64 caracteres.';
        }

        if ($figura === '') {
            $this->errors['figura'] = 'La figura profesional / mención es obligatoria.';
        } elseif (mb_strlen($figura, 'UTF-8') > 50) {
            $this->errors['figura'] = 'La figura no puede superar los 50 caracteres.';
        }

        if ($abreviatura === '') {
            $this->errors['abreviatura'] = 'La abreviatura es obligatoria.';
        } elseif (mb_strlen($abreviatura, 'UTF-8') > 50) {
            $this->errors['abreviatura'] = 'La abreviatura no puede superar los 50 caracteres.';
        }

        return empty($this->errors);
    }
}
