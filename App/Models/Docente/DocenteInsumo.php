<?php

namespace App\Models\Docente;

use App\Models\Model;

class DocenteInsumo extends Model
{
    protected string $table = 'sw_rubrica_evaluacion';
    protected string $primaryKey = 'id_rubrica_evaluacion';

    protected array $fillable = [
        'id_aporte_evaluacion',
        'id_tipo_asignatura',
        'id_asignatura',
        'id_paralelo',
        'ru_nombre',
        'ru_abreviatura',
        'ru_ponderacion',
        'ru_descripcion'
    ];

    protected bool $useSoftDeletes = false;

    /**
     * Obtiene las asignaturas y paralelos asignados al docente en el período lectivo actual.
     */
    public function obtenerDistributivoDocente(int $idUsuario, int $idPeriodoLectivo): array
    {
        $sql = "SELECT d.id_paralelo,
                       d.id_asignatura,
                       c.cu_nombre,
                       c.cu_shortname,
                       p.pa_nombre,
                       a.as_nombre,
                       a.as_abreviatura,
                       a.id_tipo_asignatura
                  FROM sw_distributivo d
            INNER JOIN sw_paralelo p ON p.id_paralelo = d.id_paralelo
            INNER JOIN sw_curso c ON c.id_curso = p.id_curso
            INNER JOIN sw_asignatura a ON a.id_asignatura = d.id_asignatura
                 WHERE d.id_usuario = ?
                   AND d.id_periodo_lectivo = ?
                   AND a.id_tipo_asignatura = 1
              ORDER BY c.cu_orden ASC, p.pa_orden ASC, a.as_nombre ASC";

        return $this->query($sql, [$idUsuario, $idPeriodoLectivo], 'ii')->get();
    }

    /**
     * Verifica que el paralelo y asignatura realmente pertenezcan al docente en sesión.
     */
    public function perteneceADocente(int $idUsuario, int $idPeriodoLectivo, int $idParalelo, int $idAsignatura): bool
    {
        $res = $this->query(
            "SELECT COUNT(*) AS total
               FROM sw_distributivo
              WHERE id_usuario = ?
                AND id_periodo_lectivo = ?
                AND id_paralelo = ?
                AND id_asignatura = ?",
            [$idUsuario, $idPeriodoLectivo, $idParalelo, $idAsignatura],
            'iiii'
        )->first();

        return ((int) ($res['total'] ?? 0)) > 0;
    }

    /**
     * Verifica si el aporte está abierto ('A') o cerrado ('C') para el paralelo.
     */
    public function aporteEstaCerrado(int $idAporte, int $idParalelo): bool
    {
        $res = $this->query(
            "SELECT ap_estado 
               FROM sw_aporte_paralelo_cierre 
              WHERE id_aporte_evaluacion = ? 
                AND id_paralelo = ? 
              LIMIT 1",
            [$idAporte, $idParalelo],
            'ii'
        )->first();

        return strtoupper(trim($res['ap_estado'] ?? 'A')) === 'C';
    }

    /**
     * Calcula el mínimo normativo de insumos según horas pedagógicas semanales en la malla curricular:
     * - 1 a 3 horas semanales: mínimo 3 insumos
     * - 4 a 5 horas semanales: mínimo 5 insumos
     * - 6 o más horas semanales: mínimo 9 insumos
     */
    public function obtenerReglaMinimoInsumos(int $idPeriodoLectivo, int $idParalelo, int $idAsignatura): array
    {
        $malla = $this->query(
            "SELECT MAX(m.ma_horas_presenciales + m.ma_horas_autonomas + m.ma_horas_tutorias) AS total_horas
               FROM sw_malla_curricular m
         INNER JOIN sw_paralelo p ON p.id_curso = m.id_curso
              WHERE m.id_periodo_lectivo = ?
                AND p.id_paralelo = ?
                AND m.id_asignatura = ?",
            [$idPeriodoLectivo, $idParalelo, $idAsignatura],
            'iii'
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
     * Inicializa automáticamente los insumos base mínimos si el aporte aún no tiene insumos
     * para este paralelo y asignatura (en periodos con pe_insumos_por_asignatura = 1).
     */
    public function inicializarSiEstaVacio(int $idPeriodoLectivo, int $idAporte, int $idParalelo, int $idAsignatura, int $idTipoAsignatura = 1): void
    {
        $total = $this->contarInsumos($idAporte, $idParalelo, $idAsignatura);
        if ($total > 0) {
            return;
        }

        $regla = $this->obtenerReglaMinimoInsumos($idPeriodoLectivo, $idParalelo, $idAsignatura);
        $cantidad = $regla['minimo'];

        $catalogo = [
            ['ru_nombre' => 'TAREAS',               'ru_abreviatura' => 'TAR', 'ru_descripcion' => 'Tareas y actividades extracurriculares'],
            ['ru_nombre' => 'LECCIONES',            'ru_abreviatura' => 'LEC', 'ru_descripcion' => 'Lecciones orales o escritas'],
            ['ru_nombre' => 'TRABAJOS INDIVIDUALES', 'ru_abreviatura' => 'TIN', 'ru_descripcion' => 'Trabajos y talleres individuales'],
            ['ru_nombre' => 'TRABAJOS GRUPALES',     'ru_abreviatura' => 'TGR', 'ru_descripcion' => 'Actividades colaborativas y grupales'],
            ['ru_nombre' => 'EVALUACIÓN PARCIAL',   'ru_abreviatura' => 'EVA', 'ru_descripcion' => 'Evaluación sumativa del parcial'],
            ['ru_nombre' => 'EXPOSICIONES',         'ru_abreviatura' => 'EXP', 'ru_descripcion' => 'Exposiciones y sustentaciones'],
            ['ru_nombre' => 'INVESTIGACIONES',      'ru_abreviatura' => 'INV', 'ru_descripcion' => 'Consultas e investigaciones'],
            ['ru_nombre' => 'PRÁCTICAS',            'ru_abreviatura' => 'PRA', 'ru_descripcion' => 'Prácticas de laboratorio o taller'],
            ['ru_nombre' => 'PROYECTO',             'ru_abreviatura' => 'PRO', 'ru_descripcion' => 'Avance de proyecto interdisciplinar']
        ];

        $insumosAGenerar = array_slice($catalogo, 0, $cantidad);
        $ponderacion = round(1 / count($insumosAGenerar), 4);

        foreach ($insumosAGenerar as $insumo) {
            $this->query(
                "INSERT INTO {$this->table}
                             (id_aporte_evaluacion, id_tipo_asignatura, id_asignatura, id_paralelo, ru_nombre, ru_abreviatura, ru_ponderacion, ru_descripcion)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $idAporte,
                    $idTipoAsignatura,
                    $idAsignatura,
                    $idParalelo,
                    $insumo['ru_nombre'],
                    $insumo['ru_abreviatura'],
                    $ponderacion,
                    $insumo['ru_descripcion']
                ],
                'iiiissds'
            );
        }
    }

    /**
     * Lista los insumos específicos del paralelo y asignatura en el aporte dado.
     */
    public function obtenerInsumos(int $idAporte, int $idParalelo, int $idAsignatura): array
    {
        $sql = "SELECT *
                  FROM {$this->table}
                 WHERE id_aporte_evaluacion = ?
                   AND id_paralelo = ?
                   AND id_asignatura = ?
              ORDER BY id_rubrica_evaluacion ASC";

        return $this->query($sql, [$idAporte, $idParalelo, $idAsignatura], 'iii')->get();
    }

    /**
     * Cuenta los insumos del paralelo y asignatura.
     */
    public function contarInsumos(int $idAporte, int $idParalelo, int $idAsignatura): int
    {
        $res = $this->query(
            "SELECT COUNT(*) AS total 
               FROM {$this->table} 
              WHERE id_aporte_evaluacion = ? 
                AND id_paralelo = ? 
                AND id_asignatura = ?",
            [$idAporte, $idParalelo, $idAsignatura],
            'iii'
        )->first();

        return (int) ($res['total'] ?? 0);
    }

    /**
     * Verifica nombre duplicado en el mismo aporte, paralelo y asignatura.
     */
    public function existeDuplicado(int $idAporte, int $idParalelo, int $idAsignatura, string $nombre, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) AS total 
                  FROM {$this->table} 
                 WHERE id_aporte_evaluacion = ? 
                   AND id_paralelo = ? 
                   AND id_asignatura = ? 
                   AND UPPER(ru_nombre) = UPPER(?)";
        $params = [$idAporte, $idParalelo, $idAsignatura, trim($nombre)];
        $types = 'iiis';

        if ($excludeId !== null && $excludeId > 0) {
            $sql .= " AND {$this->primaryKey} != ?";
            $params[] = $excludeId;
            $types .= 'i';
        }

        $res = $this->query($sql, $params, $types)->first();
        return ((int) ($res['total'] ?? 0)) > 0;
    }

    /**
     * Recalcula equitativamente la ponderación (1 / N) de los insumos del aporte.
     */
    public function recalcularPonderaciones(int $idAporte, int $idParalelo, int $idAsignatura): void
    {
        $total = $this->contarInsumos($idAporte, $idParalelo, $idAsignatura);
        if ($total <= 0) {
            return;
        }

        $nuevaPonderacion = round(1 / $total, 4);

        $this->query(
            "UPDATE {$this->table} 
                SET ru_ponderacion = ? 
              WHERE id_aporte_evaluacion = ? 
                AND id_paralelo = ? 
                AND id_asignatura = ?",
            [$nuevaPonderacion, $idAporte, $idParalelo, $idAsignatura],
            'diii'
        );
    }

    /**
     * Validación de formulario.
     */
    public function validate(array $data, ?int $id = null): bool
    {
        $this->errors = [];

        $idAporte     = (int) ($data['id_aporte_evaluacion'] ?? 0);
        $idParalelo   = (int) ($data['id_paralelo'] ?? 0);
        $idAsignatura = (int) ($data['id_asignatura'] ?? 0);
        $nombre       = trim($data['ru_nombre'] ?? '');
        $abreviatura  = trim($data['ru_abreviatura'] ?? '');
        $descripcion  = trim($data['ru_descripcion'] ?? '');

        if ($idAporte <= 0 || $idParalelo <= 0 || $idAsignatura <= 0) {
            $this->errors['general'] = "Faltan parámetros de aporte, paralelo o asignatura.";
        }

        if ($nombre === '') {
            $this->errors['ru_nombre'] = "El nombre del insumo es obligatorio.";
        } elseif (mb_strlen($nombre) > 48) {
            $this->errors['ru_nombre'] = "Máximo 48 caracteres.";
        } elseif ($idAporte > 0 && $this->existeDuplicado($idAporte, $idParalelo, $idAsignatura, $nombre, $id)) {
            $this->errors['ru_nombre'] = "Ya existe un insumo con este nombre en este parcial.";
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
