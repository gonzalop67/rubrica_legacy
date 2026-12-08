<?php

namespace App\Models\Admin;

use App\Models\Model;

class Curso extends Model
{
    protected string $table = 'sw_curso';
    protected string $primaryKey = 'id_curso';

    protected array $fillable = [
        'id_especialidad',
        'cu_nombre',
        'cu_shortname',
        'cu_abreviatura',
        'cu_orden',
        'id_curso_superior'
    ];

    protected bool $useSoftDeletes = false;

    /**
     * Obtiene todos los cursos con su especialidad y subnivel educativo.
     */
    public function obtenerCursosCompletos(): array
    {
        $sql = "SELECT 
                    c.id_curso,
                    c.id_especialidad,
                    c.cu_nombre,
                    c.cu_shortname,
                    c.cu_abreviatura,
                    c.cu_orden,
                    c.id_curso_superior,
                    e.es_nombre AS especialidad_nombre,
                    e.es_figura AS especialidad_figura,
                    e.subnivel_id,
                    sn.nombre AS subnivel_nombre
                FROM sw_curso c
                INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
                LEFT JOIN sw_sub_nivel_educacion sn ON sn.id = e.subnivel_id
                ORDER BY c.cu_orden ASC, c.id_curso ASC";

        $stmt = $this->connection->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->execute();
        $resultado = $stmt->get_result();

        return ($resultado instanceof \mysqli_result) ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Obtiene las especialidades agrupadas con su subnivel para el select.
     */
    public function obtenerEspecialidadesActivas(): array
    {
        $sql = "SELECT 
                    e.id_especialidad,
                    e.subnivel_id,
                    e.es_nombre,
                    e.es_figura,
                    sn.nombre AS subnivel_nombre
                FROM sw_especialidad e
                INNER JOIN sw_sub_nivel_educacion sn ON sn.id = e.subnivel_id
                WHERE sn.deleted_at IS NULL
                ORDER BY sn.orden ASC, e.es_orden ASC, e.es_figura ASC";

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

        $especialidadId = (int) ($data['id_especialidad'] ?? 0);
        $nombre         = preg_replace('/\s+/', ' ', trim($data['nombre'] ?? ''));
        $shortname      = preg_replace('/\s+/', ' ', trim($data['shortname'] ?? ''));
        $abreviatura    = trim($data['abreviatura'] ?? '');

        if ($especialidadId <= 0) {
            $this->errors['id_especialidad'] = 'Debe seleccionar una Especialidad / Figura Profesional.';
        }

        if ($nombre === '') {
            $this->errors['nombre'] = 'El nombre del curso es obligatorio.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 64) {
            $this->errors['nombre'] = 'El nombre del curso no puede superar los 64 caracteres.';
        } elseif ($this->existeCursoEnEspecialidad($especialidadId, $nombre, $id)) {
            $this->errors['nombre'] = 'Ya existe ese curso dentro de la especialidad seleccionada.';
        }

        if ($shortname === '') {
            $this->errors['shortname'] = 'El nombre corto es obligatorio.';
        } elseif (mb_strlen($shortname, 'UTF-8') > 64) {
            $this->errors['shortname'] = 'El nombre corto no puede superar los 64 caracteres.';
        }

        if ($abreviatura === '') {
            $this->errors['abreviatura'] = 'La abreviatura es obligatoria.';
        } elseif (mb_strlen($abreviatura, 'UTF-8') > 24) {
            $this->errors['abreviatura'] = 'La abreviatura no puede superar los 24 caracteres.';
        }

        return empty($this->errors);
    }

    private function existeCursoEnEspecialidad(int $especialidadId, string $nombre, ?int $ignoreId = null): bool
    {
        $sql = "SELECT COUNT(*) AS total FROM sw_curso WHERE id_especialidad = ? AND cu_nombre = ?";
        $params = [$especialidadId, $nombre];
        $types  = "is";

        if ($ignoreId !== null) {
            $sql .= " AND id_curso != ?";
            $params[] = $ignoreId;
            $types   .= "i";
        }

        $res = $this->query($sql, $params, $types)->get();
        return !empty($res) && (int) $res[0]['total'] > 0;
    }
}
