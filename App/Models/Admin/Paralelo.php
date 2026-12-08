<?php

namespace App\Models\Admin;

use App\Models\Model;

class Paralelo extends Model
{
    protected string $table = 'sw_paralelo';
    protected string $primaryKey = 'id_paralelo';

    protected array $fillable = [
        'id_periodo_lectivo',
        'id_curso',
        'id_jornada',
        'pa_nombre',
        'pa_orden'
    ];

    protected bool $useSoftDeletes = false;

    /**
     * Obtiene los paralelos del periodo lectivo activo con curso, especialidad, subnivel y jornada.
     */
    public function obtenerParalelosPorPeriodo(int $idPeriodoLectivo): array
    {
        $sql = "SELECT 
                    p.id_paralelo,
                    p.id_periodo_lectivo,
                    p.id_curso,
                    p.id_jornada,
                    p.pa_nombre,
                    p.pa_orden,
                    c.cu_nombre,
                    c.cu_shortname,
                    c.cu_abreviatura,
                    e.es_figura,
                    sn.nombre AS subnivel_nombre,
                    j.jo_nombre AS jornada_nombre
                FROM sw_paralelo p
                INNER JOIN sw_curso c ON c.id_curso = p.id_curso
                INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
                LEFT JOIN sw_sub_nivel_educacion sn ON sn.id = e.subnivel_id
                LEFT JOIN sw_jornada j ON j.id_jornada = p.id_jornada
                WHERE p.id_periodo_lectivo = ?
                ORDER BY p.pa_orden ASC, c.cu_orden ASC, p.pa_nombre ASC";

        $stmt = $this->connection->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param('i', $idPeriodoLectivo);
        $stmt->execute();
        $resultado = $stmt->get_result();

        return ($resultado instanceof \mysqli_result) ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Obtiene los cursos activos del catálogo institucional.
     */
    public function obtenerCursosActivos(): array
    {
        $sql = "SELECT 
                    c.id_curso,
                    c.cu_nombre,
                    c.cu_shortname,
                    e.es_figura,
                    sn.nombre AS subnivel_nombre
                FROM sw_curso c
                INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
                INNER JOIN sw_sub_nivel_educacion sn ON sn.id = e.subnivel_id
                WHERE sn.deleted_at IS NULL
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
     * Obtiene las jornadas educativas disponibles.
     */
    public function obtenerJornadas(): array
    {
        $sql = "SELECT id_jornada, jo_nombre FROM sw_jornada ORDER BY id_jornada ASC";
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

        $idPeriodo = (int) ($data['id_periodo_lectivo'] ?? 0);
        $idCurso   = (int) ($data['id_curso'] ?? 0);
        $idJornada = (int) ($data['id_jornada'] ?? 0);
        $nombre    = mb_strtoupper(trim($data['pa_nombre'] ?? ''), 'UTF-8');

        if ($idPeriodo <= 0) {
            $this->errors['id_periodo_lectivo'] = 'No se detectó un periodo lectivo activo en la sesión.';
        }

        if ($idCurso <= 0) {
            $this->errors['id_curso'] = 'Debe seleccionar un Curso / Grado.';
        }

        if ($idJornada <= 0) {
            $this->errors['id_jornada'] = 'Debe seleccionar una Jornada.';
        }

        if ($nombre === '') {
            $this->errors['pa_nombre'] = 'El nombre/letra del paralelo es obligatorio.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 5) {
            $this->errors['pa_nombre'] = 'El paralelo no puede superar los 5 caracteres.';
        } elseif ($this->existeParaleloEnPeriodo($idPeriodo, $idCurso, $idJornada, $nombre, $id)) {
            $this->errors['pa_nombre'] = 'Ya existe ese paralelo para el curso y jornada seleccionados en este periodo.';
        }

        return empty($this->errors);
    }

    private function existeParaleloEnPeriodo(int $idPeriodo, int $idCurso, int $idJornada, string $nombre, ?int $ignoreId = null): bool
    {
        $sql = "SELECT COUNT(*) AS total 
                FROM sw_paralelo 
                WHERE id_periodo_lectivo = ? AND id_curso = ? AND id_jornada = ? AND pa_nombre = ?";
        $params = [$idPeriodo, $idCurso, $idJornada, $nombre];
        $types  = "iiis";

        if ($ignoreId !== null) {
            $sql .= " AND id_paralelo != ?";
            $params[] = $ignoreId;
            $types   .= "i";
        }

        $res = $this->query($sql, $params, $types)->get();
        return !empty($res) && (int) $res[0]['total'] > 0;
    }
}
