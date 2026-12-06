<?php

namespace App\Models\Admin;

use App\Models\Model;

class Asignatura extends Model
{
    protected string $table = 'sw_asignatura';
    protected string $primaryKey = 'id_asignatura';

    protected array $fillable = [
        'id_area',
        'id_tipo_asignatura',
        'as_nombre',
        'as_abreviatura',
        'as_shortname',
        'as_curricular'
    ];

    protected bool $useSoftDeletes = false;

    public function obtenerAsignaturasPlanas(string $buscar = ''): array
    {
        $sql = "SELECT 
                    asig.id_asignatura, 
                    asig.id_area, 
                    asig.id_tipo_asignatura,
                    asig.as_nombre, 
                    asig.as_abreviatura, 
                    asig.as_shortname,
                    asig.as_curricular,
                    a.ar_nombre AS area_nombre 
                FROM sw_asignatura asig 
                INNER JOIN sw_area a ON asig.id_area = a.id_area";

        if ($buscar !== '') {
            $sql .= " WHERE asig.as_nombre LIKE ? OR asig.as_abreviatura LIKE ?";
        }

        $sql .= " ORDER BY a.ar_nombre ASC, asig.as_nombre ASC";

        $stmt = $this->connection->prepare($sql);
        if (!$stmt) {
            return [];
        }

        if ($buscar !== '') {
            $termino = "%" . $buscar . "%";
            $stmt->bind_param("ss", $termino, $termino);
        }

        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado instanceof \mysqli_result) {
            return $resultado->fetch_all(MYSQLI_ASSOC);
        }

        return [];
    }

    public function validate(array $data, ?int $id = null): bool
    {
        $this->errors = [];

        $areaId    = (int) ($data['area_id'] ?? 0);
        $tipoId    = (int) ($data['tipo_asignatura_id'] ?? 0);
        $nombre    = preg_replace('/\s+/', ' ', trim($data['nombre'] ?? ''));
        $codigo    = trim($data['codigo'] ?? '');
        $shortname = preg_replace('/\s+/', ' ', trim($data['shortname'] ?? ''));

        // 1. Área y Tipo
        if ($areaId <= 0) {
            $this->errors['area_id'] = "Debe seleccionar un Área del Conocimiento.";
        }
        if ($tipoId <= 0) {
            $this->errors['tipo_asignatura_id'] = "Debe seleccionar el Tipo de Asignatura.";
        }

        // 2. Nombre (3 a 84 caracteres según varchar(84) de sw_asignatura)
        if ($nombre === '') {
            $this->errors['nombre'] = "El campo Nombre es obligatorio.";
        } elseif (!preg_match('/^[a-zA-Z0-9À-ÿ.,()\-\s]{3,84}$/u', $nombre)) {
            $this->errors['nombre'] = "El nombre debe tener entre 3 y 84 caracteres válidos.";
        } elseif ($this->exists('as_nombre', $nombre, $id)) {
            $this->errors['nombre'] = "Ya existe ese Nombre de Asignatura en la base de datos.";
        }

        // 3. Abreviatura (2 a 12 caracteres, acepta mayúsculas, minúsculas, números, _ y -)
        if ($codigo === '') {
            $this->errors['codigo'] = "El campo Abreviatura es obligatorio.";
        } elseif (!preg_match('/^[a-z0-9_-]{2,12}$/i', $codigo)) {
            $this->errors['codigo'] = "La abreviatura debe tener de 2 a 12 caracteres (letras, números, guion bajo o medio).";
        } elseif ($this->exists('as_abreviatura', $codigo, $id)) {
            $this->errors['codigo'] = "Ya existe esa Abreviatura en la base de datos.";
        }

        // 4. Nombre Corto (máx 45 caracteres)
        if ($shortname !== '' && mb_strlen($shortname, 'UTF-8') > 45) {
            $this->errors['shortname'] = "El Nombre Corto no puede exceder los 45 caracteres.";
        }

        return empty($this->errors);
    }
}
