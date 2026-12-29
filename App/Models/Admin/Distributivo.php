<?php

namespace App\Models\Admin;

use App\Models\Model;

class Distributivo extends Model
{
    protected string $table = 'sw_distributivo';
    protected string $primaryKey = 'id_distributivo';
    protected bool $useSoftDeletes = false;

    protected array $fillable = [
        'id_periodo_lectivo',
        'id_malla_curricular',
        'id_paralelo',
        'id_asignatura',
        'id_usuario'
    ];

    /**
     * Obtiene los docentes activos (usuarios con perfil Docente unidos a sw_persona).
     */
    public function obtenerDocentes(): array
    {
        $sql = "SELECT DISTINCT u.id_usuario, 
                       pe.nombre_completo
                  FROM sw_usuario u
            INNER JOIN sw_persona pe ON pe.id_persona = u.persona_id
            INNER JOIN sw_usuario_perfil up ON up.id_usuario = u.id_usuario
            INNER JOIN sw_perfil p ON p.id_perfil = up.id_perfil
                 WHERE (p.pe_nombre LIKE '%Docente%' OR p.pe_slug = 'docente')
                   AND u.us_activo = 1
                   AND u.deleted_at IS NULL
              ORDER BY pe.primer_apellido ASC, pe.segundo_apellido ASC, pe.primer_nombre ASC";

        return $this->query($sql)->get();
    }

    /**
     * Obtiene los paralelos del período lectivo con su curso, especialidad y jornada.
     */
    public function obtenerParalelosPeriodo(int $idPeriodoLectivo): array
    {
        $sql = "SELECT p.id_paralelo,
                       c.cu_nombre,
                       p.pa_nombre,
                       e.es_figura,
                       j.jo_nombre
                  FROM sw_paralelo p
            INNER JOIN sw_curso c ON p.id_curso = c.id_curso
            INNER JOIN sw_especialidad e ON c.id_especialidad = e.id_especialidad
            INNER JOIN sw_jornada j ON p.id_jornada = j.id_jornada
                 WHERE p.id_periodo_lectivo = ?
              ORDER BY c.cu_orden ASC, p.pa_orden ASC";

        return $this->query($sql, [$idPeriodoLectivo], 'i')->get();
    }

    /**
     * Obtiene las asignaturas configuradas en la malla curricular del curso al que pertenece el paralelo.
     */
    public function obtenerAsignaturasPorParalelo(int $idPeriodoLectivo, int $idParalelo): array
    {
        $sql = "SELECT a.id_asignatura,
                       a.as_nombre,
                       m.id_malla_curricular
                  FROM sw_malla_curricular m
            INNER JOIN sw_asignatura a ON m.id_asignatura = a.id_asignatura
            INNER JOIN sw_paralelo p ON p.id_curso = m.id_curso AND p.id_periodo_lectivo = m.id_periodo_lectivo
                 WHERE m.id_periodo_lectivo = ?
                   AND p.id_paralelo = ?
              ORDER BY a.as_nombre ASC";

        return $this->query($sql, [$idPeriodoLectivo, $idParalelo], 'ii')->get();
    }

    /**
     * Lista la carga horaria asignada a un docente en el período lectivo y calcula sus totales.
     */
    public function listarPorDocente(int $idPeriodoLectivo, int $idUsuario): array
    {
        $sql = "SELECT d.id_distributivo,
                       c.cu_nombre,
                       p.pa_nombre,
                       e.es_figura,
                       j.jo_nombre,
                       a.as_nombre,
                       m.ma_horas_presenciales,
                       m.ma_horas_autonomas,
                       m.ma_horas_tutorias,
                       m.ma_subtotal
                  FROM sw_distributivo d
            INNER JOIN sw_paralelo p ON d.id_paralelo = p.id_paralelo
            INNER JOIN sw_curso c ON p.id_curso = c.id_curso
            INNER JOIN sw_especialidad e ON c.id_especialidad = e.id_especialidad
            INNER JOIN sw_jornada j ON p.id_jornada = j.id_jornada
            INNER JOIN sw_asignatura a ON d.id_asignatura = a.id_asignatura
            INNER JOIN sw_malla_curricular m ON d.id_malla_curricular = m.id_malla_curricular
                 WHERE d.id_periodo_lectivo = ?
                   AND d.id_usuario = ?
              ORDER BY c.cu_orden ASC, p.pa_orden ASC, a.as_nombre ASC";

        $items = $this->query($sql, [$idPeriodoLectivo, $idUsuario], 'ii')->get();

        $horasPresenciales = 0;
        $horasTutorias     = 0;
        $totalHoras        = 0;

        foreach ($items as $item) {
            $horasPresenciales += (int) ($item['ma_horas_presenciales'] ?? 0);
            $horasTutorias     += (int) ($item['ma_horas_tutorias'] ?? 0);
            $totalHoras        += (int) ($item['ma_subtotal'] ?? 0);
        }

        return [
            'items'              => $items,
            'horas_presenciales' => $horasPresenciales,
            'horas_tutorias'     => $horasTutorias,
            'total_horas'        => $totalHoras
        ];
    }

    /**
     * Asocia una asignatura y paralelo a un docente, validando duplicados y generando insumos si aplica.
     */
    public function asociar(int $idPeriodoLectivo, int $idUsuario, int $idParalelo, int $idAsignatura): void
    {
        // 1. Verificar que la materia en ese paralelo no esté asignada ya (al mismo u otro docente)
        $existe = $this->query(
            "SELECT d.id_distributivo, pe.nombre_completo AS docente
               FROM sw_distributivo d
         INNER JOIN sw_usuario u ON u.id_usuario = d.id_usuario
         INNER JOIN sw_persona pe ON pe.id_persona = u.persona_id
              WHERE d.id_periodo_lectivo = ?
                AND d.id_paralelo = ?
                AND d.id_asignatura = ?
              LIMIT 1",
            [$idPeriodoLectivo, $idParalelo, $idAsignatura],
            'iii'
        )->first();

        if ($existe) {
            throw new \Exception("Esta asignatura en ese paralelo ya está asignada a: " . $existe['docente'] . ".");
        }

        // 2. Obtener el id_malla_curricular y carga horaria correspondiente
        $malla = $this->query(
            "SELECT m.id_malla_curricular, m.ma_horas_presenciales, m.ma_horas_autonomas, m.ma_horas_tutorias, a.id_tipo_asignatura
               FROM sw_malla_curricular m
         INNER JOIN sw_paralelo p ON p.id_curso = m.id_curso AND p.id_periodo_lectivo = m.id_periodo_lectivo
         INNER JOIN sw_asignatura a ON a.id_asignatura = m.id_asignatura
              WHERE m.id_periodo_lectivo = ?
                AND p.id_paralelo = ?
                AND m.id_asignatura = ?
              LIMIT 1",
            [$idPeriodoLectivo, $idParalelo, $idAsignatura],
            'iii'
        )->first();

        if (!$malla) {
            throw new \Exception("La asignatura seleccionada no consta en la malla curricular de este curso.");
        }

        $idMalla = (int) $malla['id_malla_curricular'];

        $this->beginTransaction();
        try {
            $this->create([
                'id_periodo_lectivo'  => $idPeriodoLectivo,
                'id_malla_curricular' => $idMalla,
                'id_paralelo'         => $idParalelo,
                'id_asignatura'       => $idAsignatura,
                'id_usuario'          => $idUsuario
            ]);

            // 3. Si el período usa insumos independientes por paralelo/asignatura y es cuantitativa, inicializar insumos base si aún no existen
            $pl = $this->query(
                "SELECT pe_insumos_por_asignatura FROM sw_periodo_lectivo WHERE id_periodo_lectivo = ?",
                [$idPeriodoLectivo],
                'i'
            )->first();

            if ((int) ($pl['pe_insumos_por_asignatura'] ?? 0) === 1 && (int) $malla['id_tipo_asignatura'] === 1) {
                $horasSemanales = (int) $malla['ma_horas_presenciales'] + (int) $malla['ma_horas_autonomas'] + (int) $malla['ma_horas_tutorias'];
                $cantidadInsumos = ($horasSemanales >= 6) ? 9 : (($horasSemanales >= 4) ? 5 : 3);

                $this->inicializarInsumosParaleloAsignatura($idPeriodoLectivo, $idParalelo, $idAsignatura, $cantidadInsumos);
            }

            $this->commit();
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Crea los insumos mínimos normativos (3, 5 o 9) en los aportes parciales del período si aún no existen.
     */
    private function inicializarInsumosParaleloAsignatura(int $idPeriodoLectivo, int $idParalelo, int $idAsignatura, int $cantidad): void
    {
        $aportes = $this->query(
            "SELECT a.id_aporte_evaluacion
               FROM sw_aporte_evaluacion a
         INNER JOIN sw_periodo_evaluacion p ON p.id_periodo_evaluacion = a.id_periodo_evaluacion
              WHERE p.id_periodo_lectivo = ?
                AND a.id_tipo_aporte = 1",
            [$idPeriodoLectivo],
            'i'
        )->get();

        $catalogo = [
            ['TAREAS', 'TAR', 'Tareas y deberes'],
            ['LECCIONES', 'LEC', 'Lecciones escritas u orales'],
            ['TRABAJOS INDIVIDUALES', 'TIN', 'Actividades individuales en clase'],
            ['TRABAJOS GRUPALES', 'TGR', 'Actividades colaborativas'],
            ['TALLERES', 'TAL', 'Talleres prácticos'],
            ['EXPOSICIONES', 'EXP', 'Exposiciones y sustentaciones'],
            ['INVESTIGACIONES', 'INV', 'Trabajos de investigación'],
            ['PRÁCTICAS', 'PRA', 'Prácticas de laboratorio o taller'],
            ['EVALUACIÓN PARCIAL', 'EVA', 'Evaluación sumativa del parcial']
        ];

        $ponderacion = round(1 / $cantidad, 4);

        foreach ($aportes as $ap) {
            $idAporte = (int) $ap['id_aporte_evaluacion'];

            $check = $this->query(
                "SELECT COUNT(*) AS total FROM sw_rubrica_evaluacion WHERE id_aporte_evaluacion = ? AND id_paralelo = ? AND id_asignatura = ?",
                [$idAporte, $idParalelo, $idAsignatura],
                'iii'
            )->first();

            if ((int) ($check['total'] ?? 0) === 0) {
                for ($i = 0; $i < $cantidad; $i++) {
                    $ins = $catalogo[$i];
                    $this->query(
                        "INSERT INTO sw_rubrica_evaluacion (id_aporte_evaluacion, id_tipo_asignatura, id_asignatura, id_paralelo, ru_nombre, ru_abreviatura, ru_ponderacion, ru_descripcion) 
                         VALUES (?, 1, ?, ?, ?, ?, ?, ?)",
                        [$idAporte, $idAsignatura, $idParalelo, $ins[0], $ins[1], $ponderacion, $ins[2]],
                        'iiissds'
                    );
                }
            }
        }
    }
}
