<?php

namespace App\Models\Autoridad;

use App\Models\Model;

class ReporteSubPeriodoAutoridadModel extends Model
{
    protected string $table = 'sw_paralelo';
    protected string $primaryKey = 'id_paralelo';
    protected bool $useSoftDeletes = false;

    /**
     * Obtiene los períodos de evaluación principales (trimestres/quimestres) del período lectivo.
     */
    public function obtenerPeriodosEvaluacion(int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT id_periodo_evaluacion, pe_nombre 
               FROM sw_periodo_evaluacion 
              WHERE id_periodo_lectivo = ? 
                AND id_tipo_periodo IN (1, 7) 
           ORDER BY pe_orden ASC, id_periodo_evaluacion ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();
    }

    /**
     * Obtiene los paralelos del período lectivo activo.
     */
    public function obtenerParalelosPeriodo(int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT p.id_paralelo,
                    c.cu_nombre,
                    p.pa_nombre,
                    e.es_figura,
                    j.jo_nombre
               FROM sw_paralelo p
         INNER JOIN sw_curso c ON c.id_curso = p.id_curso
         INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
         INNER JOIN sw_sub_nivel_educacion s ON s.id = e.subnivel_id
         INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
              WHERE p.id_periodo_lectivo = ?
           ORDER BY p.pa_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();
    }

    /**
     * Obtiene metadatos institucionales y del paralelo/subperíodo.
     */
    public function obtenerMetadatos(int $idPeriodoLectivo, int $idParalelo, int $idPeriodoEvaluacion): array
    {
        $inst = $this->query("SELECT * FROM sw_institucion LIMIT 1")->first() ?? [];

        $pl = $this->query(
            "SELECT pe_anio_inicio, pe_anio_fin, pe_insumos_por_asignatura 
               FROM sw_periodo_lectivo 
              WHERE id_periodo_lectivo = ? LIMIT 1",
            [$idPeriodoLectivo],
            'i'
        )->first() ?? [];

        $par = $this->query(
            "SELECT p.id_curso, c.cu_nombre, p.pa_nombre, e.es_nombre, e.es_figura, j.jo_nombre 
               FROM sw_paralelo p
         INNER JOIN sw_curso c ON c.id_curso = p.id_curso
         INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
         INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
              WHERE p.id_paralelo = ? LIMIT 1",
            [$idParalelo],
            'i'
        )->first() ?? [];

        $pe = $this->query(
            "SELECT pe_nombre FROM sw_periodo_evaluacion WHERE id_periodo_evaluacion = ? LIMIT 1",
            [$idPeriodoEvaluacion],
            'i'
        )->first() ?? [];

        $nombreCurso = trim(($par['cu_nombre'] ?? '') . ' - ' . ($par['es_figura'] ?? '') . ' (' . ($par['jo_nombre'] ?? '') . ')');
        $nomParaleloCompleto = trim(($par['cu_nombre'] ?? '') . ' "' . ($par['pa_nombre'] ?? '') . '" - ' . ($par['es_figura'] ?? '') . ' - ' . ($par['jo_nombre'] ?? ''));

        return [
            'institucion'            => $inst,
            'id_curso'               => (int) ($par['id_curso'] ?? 0),
            'pa_nombre'              => $par['pa_nombre'] ?? '',
            'nombre_curso'           => $nombreCurso,
            'nom_paralelo_completo'  => $nomParaleloCompleto,
            'nombre_periodo_lectivo' => ($pl['pe_anio_inicio'] ?? '') . ' - ' . ($pl['pe_anio_fin'] ?? ''),
            'nombre_periodo_eval'    => $pe['pe_nombre'] ?? '',
            'insumos_por_asignatura' => ((int) ($pl['pe_insumos_por_asignatura'] ?? 0) === 1),
        ];
    }

    /**
     * Construye el consolidado de promedios del subperíodo (trimestre/quimestre) para el paralelo.
     */
    public function construirConsolidadoSubPeriodo(int $idPeriodoLectivo, int $idParalelo, int $idPeriodoEvaluacion, int $idCurso, bool $insumosPorAsignatura): array
    {
        // 1. Asignaturas del curso en el período lectivo
        $asignaturas = $this->query(
            "SELECT a.id_asignatura, a.as_nombre, a.id_tipo_asignatura 
               FROM sw_asignatura_curso ac
         INNER JOIN sw_asignatura a ON a.id_asignatura = ac.id_asignatura
              WHERE ac.id_curso = ? 
                AND ac.id_periodo_lectivo = ? 
           ORDER BY ac.ac_orden ASC",
            [$idCurso, $idPeriodoLectivo],
            'ii'
        )->get();

        // 2. Estudiantes activos del paralelo
        $estudiantes = $this->query(
            "SELECT e.id_estudiante, CONCAT(e.es_apellidos, ' ', e.es_nombres) AS nombre_completo 
               FROM sw_estudiante e
         INNER JOIN sw_estudiante_periodo_lectivo ep ON ep.id_estudiante = e.id_estudiante
              WHERE ep.id_paralelo = ? 
                AND ep.activo = 1 
           ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idParalelo],
            'i'
        )->get();

        // 3. Aportes pertenecientes a este subperíodo
        $aportes = $this->query(
            "SELECT id_aporte_evaluacion, id_tipo_aporte, ap_ponderacion 
               FROM sw_aporte_evaluacion 
              WHERE id_periodo_evaluacion = ? 
           ORDER BY ap_orden ASC",
            [$idPeriodoEvaluacion],
            'i'
        )->get();

        // 4. Precargar todas las calificaciones cuantitativas del paralelo en este subperíodo
        $notasCuant = [];
        $rowsCuant = $this->query(
            "SELECT re.id_estudiante, re.id_asignatura, r.id_aporte_evaluacion, re.id_rubrica_personalizada, re.re_calificacion 
               FROM sw_rubrica_estudiante re
         INNER JOIN sw_rubrica_evaluacion r ON r.id_rubrica_evaluacion = re.id_rubrica_personalizada
         INNER JOIN sw_aporte_evaluacion a ON a.id_aporte_evaluacion = r.id_aporte_evaluacion
              WHERE re.id_paralelo = ? 
                AND a.id_periodo_evaluacion = ?",
            [$idParalelo, $idPeriodoEvaluacion],
            'ii'
        )->get();

        foreach ($rowsCuant as $rc) {
            $notasCuant[(int)$rc['id_estudiante']][(int)$rc['id_asignatura']][(int)$rc['id_aporte_evaluacion']][(int)$rc['id_rubrica_personalizada']] = (float) $rc['re_calificacion'];
        }

        // 5. Precargar calificaciones cualitativas del paralelo en este subperíodo
        $notasCual = [];
        $rowsCual = $this->query(
            "SELECT rc.id_estudiante, rc.id_asignatura, rc.id_aporte_evaluacion, rc.rc_calificacion 
               FROM sw_rubrica_cualitativa rc
         INNER JOIN sw_aporte_evaluacion a ON a.id_aporte_evaluacion = rc.id_aporte_evaluacion
              WHERE rc.id_paralelo = ? 
                AND a.id_periodo_evaluacion = ?",
            [$idParalelo, $idPeriodoEvaluacion],
            'ii'
        )->get();

        foreach ($rowsCual as $ql) {
            $notasCual[(int)$ql['id_estudiante']][(int)$ql['id_asignatura']][(int)$ql['id_aporte_evaluacion']][] = trim((string) $ql['rc_calificacion']);
        }

        // 6. Precargar comportamiento por asignatura en este subperíodo
        $notasComp = [];
        $rowsComp = $this->query(
            "SELECT cc.id_estudiante, cc.id_asignatura, cc.co_calificacion 
               FROM sw_calificacion_comportamiento cc
         INNER JOIN sw_aporte_evaluacion a ON a.id_aporte_evaluacion = cc.id_aporte_evaluacion
              WHERE cc.id_paralelo = ? 
                AND a.id_periodo_evaluacion = ?",
            [$idParalelo, $idPeriodoEvaluacion],
            'ii'
        )->get();

        foreach ($rowsComp as $cp) {
            $notasComp[(int)$cp['id_estudiante']][(int)$cp['id_asignatura']][] = (int) $cp['co_calificacion'];
        }

        // Escala de comportamiento
        $escalaCompRows = $this->query("SELECT ec_correlativa, ec_equivalencia FROM sw_escala_comportamiento")->get();
        $mapaComp = [];
        foreach ($escalaCompRows as $ec) {
            $mapaComp[(int)$ec['ec_correlativa']] = $ec['ec_equivalencia'];
        }

        // 7. Precargar rúbricas por asignatura y aporte
        $rubricasMap = [];
        foreach ($asignaturas as $asig) {
            $idAsig = (int) $asig['id_asignatura'];
            if ((int) $asig['id_tipo_asignatura'] !== 1) {
                continue;
            }
            foreach ($aportes as $ap) {
                $idAp = (int) $ap['id_aporte_evaluacion'];
                $tipoAp = (int) $ap['id_tipo_aporte'];

                if ($insumosPorAsignatura && $tipoAp === 1) {
                    $rubs = $this->query(
                        "SELECT id_rubrica_evaluacion FROM sw_rubrica_evaluacion WHERE id_aporte_evaluacion = ? AND id_paralelo = ? AND id_asignatura = ?",
                        [$idAp, $idParalelo, $idAsig],
                        'iii'
                    )->get();
                } else {
                    $rubs = $this->query(
                        "SELECT id_rubrica_evaluacion FROM sw_rubrica_evaluacion WHERE id_aporte_evaluacion = ? AND id_tipo_asignatura = 1 AND id_asignatura IS NULL AND id_paralelo IS NULL",
                        [$idAp],
                        'i'
                    )->get();
                }
                $rubricasMap[$idAsig][$idAp] = array_column($rubs, 'id_rubrica_evaluacion');
            }
        }

        // 8. Calcular fila por estudiante
        $filas = [];
        $totalAsignaturas = count($asignaturas);

        foreach ($estudiantes as $est) {
            $idEst = (int) $est['id_estudiante'];
            $valoresAsig = [];
            $sumaCuantitativas = 0.0;
            $cantCuantitativas = 0;
            $sumaComportamiento = 0.0;

            foreach ($asignaturas as $asig) {
                $idAsig = (int) $asig['id_asignatura'];
                $esCuant = ((int) $asig['id_tipo_asignatura'] === 1);

                if ($esCuant) {
                    $promPonderado = 0.0;
                    foreach ($aportes as $ap) {
                        $idAp = (int) $ap['id_aporte_evaluacion'];
                        $factor = ($ap['ap_ponderacion'] > 1) ? ((float)$ap['ap_ponderacion'] / 100) : (float)$ap['ap_ponderacion'];
                        $idsRub = $rubricasMap[$idAsig][$idAp] ?? [];
                        $cantRub = count($idsRub);
                        $sumaRub = 0.0;

                        foreach ($idsRub as $idRub) {
                            $sumaRub += $notasCuant[$idEst][$idAsig][$idAp][(int)$idRub] ?? 0.0;
                        }

                        $promAp = ($cantRub > 0) ? (floor((($sumaRub / $cantRub) + 0.000001) * 100) / 100) : 0.0;
                        $promPonderado += ($promAp * $factor);
                    }

                    $promSubPeriodo = round($promPonderado, 2);
                    $sumaCuantitativas += $promSubPeriodo;
                    $cantCuantitativas++;

                    $valoresAsig[] = [
                        'es_cuantitativa' => true,
                        'valor'           => $promSubPeriodo
                    ];
                } else {
                    // Cualitativa del subperíodo
                    $sumaPonderadaCual = 0.0;
                    $sumaFactorCual    = 0.0;

                    foreach ($aportes as $ap) {
                        if ((int)$ap['id_tipo_aporte'] !== 1) continue;
                        $idAp = (int) $ap['id_aporte_evaluacion'];
                        $factor = ($ap['ap_ponderacion'] > 1) ? ((float)$ap['ap_ponderacion'] / 100) : (float)$ap['ap_ponderacion'];
                        $letrasAp = $notasCual[$idEst][$idAsig][$idAp] ?? [];

                        $sumaNum = 0.0;
                        $cantNum = 0;
                        foreach ($letrasAp as $lt) {
                            $v = $this->letraANumero($lt);
                            if ($v !== null) {
                                $sumaNum += $v;
                                $cantNum++;
                            }
                        }

                        if ($cantNum > 0 && $factor > 0) {
                            $promApNum = floor((($sumaNum / $cantNum) + 0.000001) * 100) / 100;
                            $sumaPonderadaCual += ($promApNum * $factor);
                            $sumaFactorCual += $factor;
                        }
                    }

                    $promCualNum = ($sumaFactorCual > 0)
                        ? (floor((($sumaPonderadaCual / $sumaFactorCual) + 0.000001) * 100) / 100)
                        : 0.0;

                    $valoresAsig[] = [
                        'es_cuantitativa' => false,
                        'valor'           => $this->numeroALetra($promCualNum)
                    ];
                }

                // Comportamiento promedio de esta asignatura en el subperíodo
                $listaComp = $notasComp[$idEst][$idAsig] ?? [];
                if (!empty($listaComp)) {
                    $sumaComportamiento += (array_sum($listaComp) / count($listaComp));
                }
            }

            $promGeneral = ($cantCuantitativas > 0)
                ? (floor((($sumaCuantitativas / $cantCuantitativas) + 0.000001) * 100) / 100)
                : 0.0;

            $compEquivalencia = '';
            if ($totalAsignaturas > 0 && $sumaComportamiento > 0) {
                $corr = (int) ceil($sumaComportamiento / $totalAsignaturas);
                $compEquivalencia = $mapaComp[$corr] ?? '';
            }

            $filas[] = [
                'id_estudiante'    => $idEst,
                'nombre_completo'  => $est['nombre_completo'],
                'calificaciones'   => $valoresAsig,
                'promedio_general' => $promGeneral,
                'comportamiento'   => $compEquivalencia
            ];
        }

        // Ordenar descendentemente por promedio general
        usort($filas, function ($a, $b) {
            return $b['promedio_general'] <=> $a['promedio_general'];
        });

        // 9. Docentes del paralelo para la Hoja 2
        $docentes = $this->query(
            "SELECT COALESCE(pe.titulo, '') AS titulo,
                    COALESCE(pe.nombre_completo, 'Sin docente') AS docente,
                    a.as_nombre
               FROM sw_distributivo di
         INNER JOIN sw_asignatura_curso ac ON ac.id_asignatura = di.id_asignatura
         INNER JOIN sw_asignatura a ON a.id_asignatura = di.id_asignatura
         INNER JOIN sw_usuario u ON u.id_usuario = di.id_usuario
          LEFT JOIN sw_persona pe ON pe.id_persona = u.persona_id
              WHERE ac.id_curso = ? 
                AND ac.id_periodo_lectivo = ? 
                AND di.id_paralelo = ?
           ORDER BY ac.ac_orden ASC",
            [$idCurso, $idPeriodoLectivo, $idParalelo],
            'iii'
        )->get();

        return [
            'asignaturas' => $asignaturas,
            'filas'       => $filas,
            'docentes'    => $docentes
        ];
    }

    private function letraANumero(string $letra): ?float
    {
        $mapa = [
            'A+' => 10.00, 'A-' => 9.00,
            'B+' => 8.50,  'B-' => 8.00,
            'C+' => 7.50,  'C-' => 7.00,
            'D+' => 6.00,  'D-' => 5.00,
            'E+' => 4.00,  'E-' => 3.00,
        ];
        return $mapa[strtoupper(trim($letra))] ?? null;
    }

    private function numeroALetra(float $promedio): string
    {
        if ($promedio <= 0) return '';
        if ($promedio >= 9.50) return 'A+';
        if ($promedio >= 9.00) return 'A-';
        if ($promedio >= 8.50) return 'B+';
        if ($promedio >= 8.00) return 'B-';
        if ($promedio >= 7.50) return 'C+';
        if ($promedio >= 7.00) return 'C-';
        if ($promedio >= 6.00) return 'D+';
        if ($promedio >= 5.00) return 'D-';
        if ($promedio >= 4.00) return 'E+';
        return 'E-';
    }
}
