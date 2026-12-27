<?php

namespace App\Models\Admin;

use App\Models\Model;

class ConfigurarInsumo extends Model
{
    protected string $table = 'sw_rubrica_evaluacion';
    protected string $primaryKey = 'id_rubrica_evaluacion';

    protected array $fillable = [
        'id_aporte_evaluacion',
        'id_tipo_asignatura',
        'id_asignatura',
        'ru_nombre',
        'ru_abreviatura',
        'ru_ponderacion',
        'ru_descripcion'
    ];

    protected bool $useSoftDeletes = false;

    /**
     * Calcula el número mínimo de insumos según las horas pedagógicas semanales
     * registradas en sw_malla_curricular (Instructivo de Evaluación):
     * - 1 a 3 horas semanales: mínimo 3 insumos
     * - 4 a 5 horas semanales: mínimo 5 insumos
     * - 6 o más horas semanales: mínimo 9 insumos
     * - Períodos heredados (pe_insumos_por_asignatura = 0): mínimo 2 insumos
     */
    public function obtenerReglaMinimoInsumos(int $idPeriodoLectivo, bool $porAsignatura, int $idAsignatura = 0): array
    {
        if (!$porAsignatura || $idAsignatura <= 0) {
            return [
                'minimo'          => 2,
                'horas_semanales' => 0
            ];
        }

        $malla = $this->query(
            "SELECT MAX(ma_horas_presenciales + ma_horas_autonomas + ma_horas_tutorias) AS total_horas
               FROM sw_malla_curricular
              WHERE id_periodo_lectivo = ?
                AND id_asignatura = ?",
            [$idPeriodoLectivo, $idAsignatura],
            'ii'
        )->first();

        $horasSemanales = (int) ($malla['total_horas'] ?? 0);

        if ($horasSemanales >= 6) {
            $minimo = 9;
        } elseif ($horasSemanales >= 4) {
            $minimo = 5;
        } else {
            $minimo = 3;
        }

        return [
            'minimo'          => $minimo,
            'horas_semanales' => $horasSemanales
        ];
    }

    /**
     * Obtiene los insumos según la modalidad del período lectivo.
     */
    public function obtenerInsumos(int $idAporte, bool $porAsignatura, int $idAsignatura = 0, int $idTipoAsignatura = 1): array
    {
        if ($porAsignatura) {
            $sql = "SELECT r.*, a.ap_nombre, asig.as_nombre
                      FROM {$this->table} r
                INNER JOIN sw_aporte_evaluacion a ON a.id_aporte_evaluacion = r.id_aporte_evaluacion
                INNER JOIN sw_asignatura asig ON asig.id_asignatura = r.id_asignatura
                     WHERE r.id_aporte_evaluacion = ?
                       AND r.id_asignatura = ?
                  ORDER BY r.id_rubrica_evaluacion ASC";

            return $this->query($sql, [$idAporte, $idAsignatura], 'ii')->get();
        }

        $sql = "SELECT r.*, a.ap_nombre, ta.ta_descripcion AS as_nombre
                  FROM {$this->table} r
            INNER JOIN sw_aporte_evaluacion a ON a.id_aporte_evaluacion = r.id_aporte_evaluacion
            INNER JOIN sw_tipo_asignatura ta ON ta.id_tipo_asignatura = r.id_tipo_asignatura
                 WHERE r.id_aporte_evaluacion = ?
                   AND r.id_tipo_asignatura = ?
                   AND r.id_asignatura IS NULL
              ORDER BY r.id_rubrica_evaluacion ASC";

        return $this->query($sql, [$idAporte, $idTipoAsignatura], 'ii')->get();
    }

    /**
     * Cuenta cuántos insumos existen actualmente en el contexto seleccionado.
     */
    public function contarInsumos(int $idAporte, bool $porAsignatura, int $idAsignatura = 0, int $idTipoAsignatura = 1): int
    {
        if ($porAsignatura) {
            $res = $this->query(
                "SELECT COUNT(*) AS total FROM {$this->table} WHERE id_aporte_evaluacion = ? AND id_asignatura = ?",
                [$idAporte, $idAsignatura],
                'ii'
            )->first();
        } else {
            $res = $this->query(
                "SELECT COUNT(*) AS total FROM {$this->table} WHERE id_aporte_evaluacion = ? AND id_tipo_asignatura = ? AND id_asignatura IS NULL",
                [$idAporte, $idTipoAsignatura],
                'ii'
            )->first();
        }

        return (int) ($res['total'] ?? 0);
    }

    /**
     * Verifica duplicados de nombre en el mismo aporte y ámbito.
     */
    public function existeDuplicado(int $idAporte, bool $porAsignatura, int $idAsignatura, int $idTipoAsignatura, string $nombre, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) AS total 
                  FROM {$this->table} 
                 WHERE id_aporte_evaluacion = ? 
                   AND UPPER(ru_nombre) = UPPER(?)";
        $params = [$idAporte, trim($nombre)];
        $types = 'is';

        if ($porAsignatura) {
            $sql .= " AND id_asignatura = ?";
            $params[] = $idAsignatura;
            $types .= 'i';
        } else {
            $sql .= " AND id_tipo_asignatura = ? AND id_asignatura IS NULL";
            $params[] = $idTipoAsignatura;
            $types .= 'i';
        }

        if ($excludeId !== null && $excludeId > 0) {
            $sql .= " AND {$this->primaryKey} != ?";
            $params[] = $excludeId;
            $types .= 'i';
        }

        $res = $this->query($sql, $params, $types)->first();
        return ((int) ($res['total'] ?? 0)) > 0;
    }

    /**
     * Recalcula equitativamente la ponderación (1 / N) de todos los insumos del aporte.
     */
    public function recalcularPonderaciones(int $idAporte, bool $porAsignatura, int $idAsignatura = 0, int $idTipoAsignatura = 1): void
    {
        $total = $this->contarInsumos($idAporte, $porAsignatura, $idAsignatura, $idTipoAsignatura);
        if ($total <= 0) {
            return;
        }

        $nuevaPonderacion = round(1 / $total, 4);

        if ($porAsignatura) {
            $this->query(
                "UPDATE {$this->table} SET ru_ponderacion = ? WHERE id_aporte_evaluacion = ? AND id_asignatura = ?",
                [$nuevaPonderacion, $idAporte, $idAsignatura],
                'dii'
            );
        } else {
            $this->query(
                "UPDATE {$this->table} SET ru_ponderacion = ? WHERE id_aporte_evaluacion = ? AND id_tipo_asignatura = ? AND id_asignatura IS NULL",
                [$nuevaPonderacion, $idAporte, $idTipoAsignatura],
                'dii'
            );
        }
    }

    /**
     * Validación de formulario.
     */
    public function validate(array $data, bool $porAsignatura, ?int $id = null): bool
    {
        $this->errors = [];

        $idAporte         = (int) ($data['id_aporte_evaluacion'] ?? 0);
        $idAsignatura     = (int) ($data['id_asignatura'] ?? 0);
        $idTipoAsignatura = (int) ($data['id_tipo_asignatura'] ?? 1);
        $nombre           = trim($data['ru_nombre'] ?? '');
        $abreviatura      = trim($data['ru_abreviatura'] ?? '');
        $descripcion      = trim($data['ru_descripcion'] ?? '');

        if ($idAporte <= 0) {
            $this->errors['id_aporte_evaluacion'] = "Debe seleccionar un aporte parcial.";
        }

        if ($porAsignatura && $idAsignatura <= 0) {
            $this->errors['id_asignatura'] = "Debe seleccionar una asignatura.";
        }

        if ($nombre === '') {
            $this->errors['ru_nombre'] = "El nombre del insumo es obligatorio.";
        } elseif (mb_strlen($nombre) > 48) {
            $this->errors['ru_nombre'] = "El nombre no puede superar los 48 caracteres.";
        } elseif ($idAporte > 0 && $this->existeDuplicado($idAporte, $porAsignatura, $idAsignatura, $idTipoAsignatura, $nombre, $id)) {
            $this->errors['ru_nombre'] = "Ya existe un insumo con este nombre en el aporte seleccionado.";
        }

        if ($abreviatura === '') {
            $this->errors['ru_abreviatura'] = "La abreviatura es obligatoria.";
        } elseif (mb_strlen($abreviatura) > 6) {
            $this->errors['ru_abreviatura'] = "Máximo 6 caracteres.";
        }

        if ($descripcion === '') {
            $this->errors['ru_descripcion'] = "La descripción es obligatoria.";
        } elseif (mb_strlen($descripcion) > 256) {
            $this->errors['ru_descripcion'] = "Máximo 256 caracteres.";
        }

        return empty($this->errors);
    }
}
