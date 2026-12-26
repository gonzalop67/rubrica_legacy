<?php

namespace App\Models\Admin;

use App\Models\Model;

class Malla extends Model
{
    protected string $table = 'sw_malla_curricular';
    protected string $primaryKey = 'id_malla_curricular';

    protected array $fillable = [
        'id_periodo_lectivo',
        'id_curso',
        'id_paralelo',
        'id_asignatura',
        'ma_horas_presenciales',
        'ma_horas_autonomas',
        'ma_horas_tutorias',
        'ma_subtotal'
    ];

    protected bool $useSoftDeletes = false;

    /**
     * Obtiene la malla curricular única por curso (especialidad) y periodo lectivo
     */
    public function obtenerPorCursoYPeriodo(int $idCurso, int $idPeriodoLectivo): array
    {
        $sql = "SELECT MIN(m.id_malla_curricular) AS id_malla_curricular,
                       m.id_asignatura,
                       m.ma_horas_presenciales,
                       m.ma_horas_autonomas,
                       m.ma_horas_tutorias,
                       m.ma_subtotal,
                       a.as_nombre, 
                       c.cu_nombre,
                       e.es_figura,
                       ac.ac_orden 
                  FROM {$this->table} m
            INNER JOIN sw_curso c ON c.id_curso = m.id_curso
            INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
            INNER JOIN sw_asignatura a ON a.id_asignatura = m.id_asignatura
            INNER JOIN sw_asignatura_curso ac ON ac.id_curso = m.id_curso 
                                             AND ac.id_asignatura = m.id_asignatura
                                             AND ac.id_periodo_lectivo = ?
                 WHERE m.id_curso = ? 
                   AND m.id_periodo_lectivo = ?
              GROUP BY m.id_asignatura,
                       m.ma_horas_presenciales,
                       m.ma_horas_autonomas,
                       m.ma_horas_tutorias,
                       m.ma_subtotal,
                       a.as_nombre, 
                       c.cu_nombre,
                       e.es_figura,
                       ac.ac_orden
              ORDER BY ac.ac_orden ASC";

        return $this->query($sql, [$idPeriodoLectivo, $idCurso, $idPeriodoLectivo], 'iii')->get();
    }

    /**
     * Verifica si una asignatura ya está registrada en la malla de ese curso y periodo
     */
    public function existeAsignaturaEnMalla(int $idCurso, int $idAsignatura, int $idPeriodoLectivo, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) as total 
                  FROM {$this->table} 
                 WHERE id_curso = ? 
                   AND id_asignatura = ? 
                   AND id_periodo_lectivo = ?";
        $params = [$idCurso, $idAsignatura, $idPeriodoLectivo];
        $types = 'iii';

        if ($excludeId !== null && $excludeId > 0) {
            $sql .= " AND {$this->primaryKey} != ?";
            $params[] = $excludeId;
            $types .= 'i';
        }

        $res = $this->query($sql, $params, $types)->first();
        return ((int) ($res['total'] ?? 0)) > 0;
    }

    /**
     * Validación para crear o editar ítems de la malla
     */
    public function validate(array $data, ?int $id = null): bool
    {
        $this->errors = [];

        $idCurso          = (int) ($data['id_curso'] ?? 0);
        $idAsignatura     = (int) ($data['id_asignatura'] ?? 0);
        $idPeriodoLectivo = (int) ($data['id_periodo_lectivo'] ?? 0);
        $presenciales     = (int) ($data['ma_horas_presenciales'] ?? -1);
        $autonomas        = (int) ($data['ma_horas_autonomas'] ?? -1);
        $tutorias         = (int) ($data['ma_horas_tutorias'] ?? -1);

        if ($idCurso <= 0) {
            $this->errors['id_curso'] = "Debe seleccionar un curso válido.";
        }

        if ($idAsignatura <= 0) {
            $this->errors['id_asignatura'] = "Debe seleccionar una asignatura válida.";
        } elseif ($idCurso > 0 && $idPeriodoLectivo > 0 && $this->existeAsignaturaEnMalla($idCurso, $idAsignatura, $idPeriodoLectivo, $id)) {
            $this->errors['id_asignatura'] = "Esta asignatura ya se encuentra registrada en la malla de este curso.";
        }

        if ($presenciales < 0) {
            $this->errors['ma_horas_presenciales'] = "Las horas presenciales no pueden ser negativas.";
        }

        if ($autonomas < 0) {
            $this->errors['ma_horas_autonomas'] = "Las horas autónomas no pueden ser negativas.";
        }

        if ($tutorias < 0) {
            $this->errors['ma_horas_tutorias'] = "Las horas de tutorías no pueden ser negativas.";
        }

        return empty($this->errors);
    }

    /**
     * Punto de entrada desde MallaController::store()
     * Decide si genera insumos globales (modalidad actual) o por asignatura (modalidad nueva).
     */
    public function generarInsumosAlCrearMalla(int $idPeriodoLectivo, int $idAsignatura, int $cantidadInsumos = 2): int
    {
        $periodo = $this->query(
            "SELECT pe_insumos_por_asignatura FROM sw_periodo_lectivo WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();

        $porAsignatura = (int) ($periodo['pe_insumos_por_asignatura'] ?? 0) === 1;

        if ($porAsignatura) {
            return $this->generarInsumosPorAsignatura($idPeriodoLectivo, $idAsignatura, $cantidadInsumos);
        }

        return $this->generarInsumosBasePorPeriodo($idPeriodoLectivo, $idAsignatura);
    }

    /**
     * ESQUEMA ACTUAL (pe_insumos_por_asignatura = 0):
     * Genera TAREAS y LECCIONES globales por tipo de asignatura solo en aportes parciales (id_tipo_aporte = 1).
     */
    public function generarInsumosBasePorPeriodo(int $idPeriodoLectivo, int $idAsignatura): int
    {
        $asig = $this->query(
            "SELECT id_tipo_asignatura FROM sw_asignatura WHERE id_asignatura = ?",
            [$idAsignatura],
            'i'
        )->first();

        $idTipoAsignatura = (int) ($asig['id_tipo_asignatura'] ?? 1);

        // Solo aportes parciales (id_tipo_aporte = 1) del periodo lectivo actual
        $aportes = $this->query(
            "SELECT a.id_aporte_evaluacion
               FROM sw_aporte_evaluacion a
         INNER JOIN sw_periodo_evaluacion p ON p.id_periodo_evaluacion = a.id_periodo_evaluacion
              WHERE p.id_periodo_lectivo = ?
                AND a.id_tipo_aporte = 1
           ORDER BY p.pe_orden ASC, a.ap_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        if (empty($aportes)) {
            return 0;
        }

        $insumosBase = [
            [
                'ru_nombre'      => 'TAREAS',
                'ru_abreviatura' => 'TAR',
                'ru_ponderacion' => 0.50,
                'ru_descripcion' => 'Tareas y actividades extracurriculares'
            ],
            [
                'ru_nombre'      => 'LECCIONES',
                'ru_abreviatura' => 'LEC',
                'ru_ponderacion' => 0.50,
                'ru_descripcion' => 'Lecciones orales o escritas'
            ]
        ];

        $insertados = 0;

        foreach ($aportes as $aporte) {
            $idAporte = (int) $aporte['id_aporte_evaluacion'];

            $check = $this->query(
                "SELECT COUNT(*) AS total 
                   FROM sw_rubrica_evaluacion 
                  WHERE id_aporte_evaluacion = ? 
                    AND id_tipo_asignatura = ?
                    AND id_asignatura IS NULL",
                [$idAporte, $idTipoAsignatura],
                'ii'
            )->first();

            if ((int) ($check['total'] ?? 0) === 0) {
                foreach ($insumosBase as $insumo) {
                    $this->query(
                        "INSERT INTO sw_rubrica_evaluacion 
                                     (id_aporte_evaluacion, id_tipo_asignatura, ru_nombre, ru_abreviatura, ru_ponderacion, ru_descripcion) 
                              VALUES (?, ?, ?, ?, ?, ?)",
                        [
                            $idAporte,
                            $idTipoAsignatura,
                            $insumo['ru_nombre'],
                            $insumo['ru_abreviatura'],
                            $insumo['ru_ponderacion'],
                            $insumo['ru_descripcion']
                        ],
                        'iissds'
                    );
                    $insertados++;
                }
            }
        }

        return $insertados;
    }

    /**
     * ESQUEMA NUEVO (pe_insumos_por_asignatura = 1):
     * Genera N insumos propios por asignatura solo en aportes parciales (id_tipo_aporte = 1).
     */
    public function generarInsumosPorAsignatura(int $idPeriodoLectivo, int $idAsignatura, int $cantidadInsumos = 2): int
    {
        $asig = $this->query(
            "SELECT id_tipo_asignatura FROM sw_asignatura WHERE id_asignatura = ?",
            [$idAsignatura],
            'i'
        )->first();

        $idTipoAsignatura = (int) ($asig['id_tipo_asignatura'] ?? 1);

        $catalogo = [
            ['ru_nombre' => 'TAREAS',     'ru_abreviatura' => 'TAR', 'ru_descripcion' => 'Tareas y actividades'],
            ['ru_nombre' => 'LECCIONES',  'ru_abreviatura' => 'LEC', 'ru_descripcion' => 'Lecciones orales o escritas'],
            ['ru_nombre' => 'TRABAJOS',   'ru_abreviatura' => 'TRA', 'ru_descripcion' => 'Trabajos individuales o grupales'],
            ['ru_nombre' => 'EVALUACIÓN', 'ru_abreviatura' => 'EVA', 'ru_descripcion' => 'Evaluación sumativa del parcial'],
        ];

        $insumosAGenerar = array_slice($catalogo, 0, max(1, min($cantidadInsumos, count($catalogo))));
        $ponderacion = round(1 / count($insumosAGenerar), 4);

        $aportes = $this->query(
            "SELECT a.id_aporte_evaluacion
               FROM sw_aporte_evaluacion a
         INNER JOIN sw_periodo_evaluacion p ON p.id_periodo_evaluacion = a.id_periodo_evaluacion
              WHERE p.id_periodo_lectivo = ?
                AND a.id_tipo_aporte = 1
           ORDER BY p.pe_orden ASC, a.ap_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        if (empty($aportes)) {
            return 0;
        }

        $insertados = 0;

        foreach ($aportes as $aporte) {
            $idAporte = (int) $aporte['id_aporte_evaluacion'];

            $check = $this->query(
                "SELECT COUNT(*) AS total 
                   FROM sw_rubrica_evaluacion 
                  WHERE id_aporte_evaluacion = ? 
                    AND id_asignatura = ?",
                [$idAporte, $idAsignatura],
                'ii'
            )->first();

            if ((int) ($check['total'] ?? 0) === 0) {
                foreach ($insumosAGenerar as $insumo) {
                    $this->query(
                        "INSERT INTO sw_rubrica_evaluacion 
                                     (id_aporte_evaluacion, id_tipo_asignatura, id_asignatura, ru_nombre, ru_abreviatura, ru_ponderacion, ru_descripcion) 
                              VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [
                            $idAporte,
                            $idTipoAsignatura,
                            $idAsignatura,
                            $insumo['ru_nombre'],
                            $insumo['ru_abreviatura'],
                            $ponderacion,
                            $insumo['ru_descripcion']
                        ],
                        'iiissds'
                    );
                    $insertados++;
                }
            }
        }

        return $insertados;
    }
}
