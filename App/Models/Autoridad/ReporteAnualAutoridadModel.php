<?php

namespace App\Models\Autoridad;

use App\Models\Model;

class ReporteAnualAutoridadModel extends Model
{
    protected string $table = 'sw_paralelo';
    protected string $primaryKey = 'id_paralelo';
    protected bool $useSoftDeletes = false;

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
     * Obtiene metadatos institucionales y del paralelo/período lectivo.
     */
    public function obtenerMetadatos(int $idPeriodoLectivo, int $idParalelo): array
    {
        $inst = $this->query("SELECT * FROM sw_institucion LIMIT 1")->first() ?? [];

        $pl = $this->query(
            "SELECT pe_anio_inicio, pe_anio_fin, pe_nota_aprobacion, pe_insumos_por_asignatura 
               FROM sw_periodo_lectivo 
              WHERE id_periodo_lectivo = ? LIMIT 1",
            [$idPeriodoLectivo],
            'i'
        )->first() ?? [];

        $par = $this->query(
            "SELECT p.id_curso, c.cu_nombre, p.pa_nombre, e.es_figura, j.jo_nombre 
               FROM sw_paralelo p
         INNER JOIN sw_curso c ON c.id_curso = p.id_curso
         INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
         INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
              WHERE p.id_paralelo = ? LIMIT 1",
            [$idParalelo],
            'i'
        )->first() ?? [];

        $nombreParalelo = trim(($par['cu_nombre'] ?? '') . ' "' . ($par['pa_nombre'] ?? '') . '" - ' . ($par['es_figura'] ?? '') . ' - ' . ($par['jo_nombre'] ?? ''));

        return [
            'institucion'            => $inst,
            'id_curso'               => (int) ($par['id_curso'] ?? 0),
            'nombre_paralelo'        => $nombreParalelo,
            'nombre_periodo_lectivo' => ($pl['pe_anio_inicio'] ?? '') . ' - ' . ($pl['pe_anio_fin'] ?? ''),
            'nota_aprobacion'        => (float) ($pl['pe_nota_aprobacion'] ?? 7.00),
            'insumos_por_asignatura' => ((int) ($pl['pe_insumos_por_asignatura'] ?? 0) === 1),
        ];
    }

    /**
     * Construye el consolidado de promedios finales anuales (incluyendo supletorios) por estudiante y asignatura.
     */
    public function construirConsolidadoAnual(int $idPeriodoLectivo, int $idParalelo, int $idCurso, bool $insumosPorAsignatura, float $notaAprobacion = 7.00): array
    {
        // 1. Asignaturas cuantitativas del curso en el período lectivo
        $asignaturas = $this->query(
            "SELECT a.id_asignatura, a.as_abreviatura, a.as_nombre, a.id_tipo_asignatura 
               FROM sw_asignatura_curso ac
         INNER JOIN sw_asignatura a ON a.id_asignatura = ac.id_asignatura
              WHERE ac.id_curso = ? 
                AND ac.id_periodo_lectivo = ? 
                AND a.id_tipo_asignatura = 1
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

        // 3. Períodos de evaluación principales (trimestres/quimestres) y sus aportes
        $periodos = $this->query(
            "SELECT id_periodo_evaluacion 
               FROM sw_periodo_evaluacion 
              WHERE id_periodo_lectivo = ? 
                AND id_tipo_periodo IN (1, 7) 
           ORDER BY pe_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        $aportesPorPeriodo = [];
        foreach ($periodos as $pe) {
            $idPe = (int) $pe['id_periodo_evaluacion'];
            $aportesPorPeriodo[$idPe] = $this->query(
                "SELECT id_aporte_evaluacion, id_tipo_aporte, ap_ponderacion 
                   FROM sw_aporte_evaluacion 
                  WHERE id_periodo_evaluacion = ? 
               ORDER BY ap_orden ASC",
                [$idPe],
                'i'
            )->get();
        }

        // 4. ID de rúbrica del examen supletorio (id_tipo_aporte = 3)
        $supRow = $this->query(
            "SELECT r.id_rubrica_evaluacion 
               FROM sw_rubrica_evaluacion r
         INNER JOIN sw_aporte_evaluacion a ON a.id_aporte_evaluacion = r.id_aporte_evaluacion
         INNER JOIN sw_periodo_evaluacion p ON p.id_periodo_evaluacion = a.id_periodo_evaluacion
              WHERE p.id_periodo_lectivo = ? 
                AND a.id_tipo_aporte = 3 
                AND r.id_tipo_asignatura = 1 
                AND r.id_asignatura IS NULL 
              LIMIT 1",
            [$idPeriodoLectivo],
            'i'
        )->first();
        $idRubricaSupletorio = (int) ($supRow['id_rubrica_evaluacion'] ?? 0);

        // 5. Precargar todas las calificaciones del paralelo en caché
        $notasCache = [];
        $rowsNotas = $this->query(
            "SELECT id_estudiante, id_asignatura, id_rubrica_personalizada, re_calificacion 
               FROM sw_rubrica_estudiante 
              WHERE id_paralelo = ?",
            [$idParalelo],
            'i'
        )->get();

        foreach ($rowsNotas as $rn) {
            $notasCache[(int)$rn['id_estudiante']][(int)$rn['id_asignatura']][(int)$rn['id_rubrica_personalizada']] = (float) $rn['re_calificacion'];
        }

        // 6. Precargar rúbricas por asignatura y aporte
        $rubricasMap = [];
        foreach ($asignaturas as $asig) {
            $idAsig = (int) $asig['id_asignatura'];
            foreach ($aportesPorPeriodo as $idPe => $aportes) {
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
        }

        // 7. Calcular promedio final anual por estudiante y asignatura
        $filas = [];
        $totalPeriodosConfig = count($aportesPorPeriodo);

        foreach ($estudiantes as $est) {
            $idEst = (int) $est['id_estudiante'];
            $promediosAsignaturas = [];
            $sumaGeneral = 0.0;
            $cantAsignaturas = count($asignaturas);

            foreach ($asignaturas as $asig) {
                $idAsig = (int) $asig['id_asignatura'];
                $sumaSubPeriodos = 0.0;

                foreach ($aportesPorPeriodo as $idPe => $aportes) {
                    $promPonderadoPe = 0.0;

                    foreach ($aportes as $ap) {
                        $idAp = (int) $ap['id_aporte_evaluacion'];
                        $factor = ($ap['ap_ponderacion'] > 1) ? ((float)$ap['ap_ponderacion'] / 100) : (float)$ap['ap_ponderacion'];
                        $idsRub = $rubricasMap[$idAsig][$idAp] ?? [];
                        $cantRub = count($idsRub);
                        $sumaRub = 0.0;

                        foreach ($idsRub as $idRub) {
                            $sumaRub += $notasCache[$idEst][$idAsig][(int)$idRub] ?? 0.0;
                        }

                        $promAp = ($cantRub > 0) ? (floor((($sumaRub / $cantRub) + 0.000001) * 100) / 100) : 0.0;
                        $promPonderadoPe += ($promAp * $factor);
                    }

                    $sumaSubPeriodos += round($promPonderadoPe, 2);
                }

                $promFinalAsig = ($totalPeriodosConfig > 0)
                    ? round($sumaSubPeriodos / $totalPeriodosConfig, 2)
                    : 0.0;

                // Aplicar examen supletorio si el promedio base está en rango [4.00, notaAprobacion) y aprobó supletorio
                if ($idRubricaSupletorio > 0 && $promFinalAsig >= 4.00 && $promFinalAsig < $notaAprobacion) {
                    $notaSup = $notasCache[$idEst][$idAsig][$idRubricaSupletorio] ?? 0.0;
                    if ($notaSup >= $notaAprobacion) {
                        $promFinalAsig = $notaAprobacion;
                    }
                }

                $promFinalTrunc = floor(($promFinalAsig + 0.000001) * 100) / 100;
                $promediosAsignaturas[] = $promFinalTrunc;
                $sumaGeneral += $promFinalTrunc;
            }

            $promedioAnualGeneral = ($cantAsignaturas > 0)
                ? (floor((($sumaGeneral / $cantAsignaturas) + 0.000001) * 100) / 100)
                : 0.0;

            $filas[] = [
                'id_estudiante'          => $idEst,
                'nombre_completo'        => $est['nombre_completo'],
                'promedios_asignaturas'  => $promediosAsignaturas,
                'promedio_anual_general' => $promedioAnualGeneral
            ];
        }

        // Ordenar descendentemente por promedio anual general (igual que el reporte original)
        usort($filas, function ($a, $b) {
            return $b['promedio_anual_general'] <=> $a['promedio_anual_general'];
        });

        return [
            'asignaturas' => $asignaturas,
            'filas'       => $filas
        ];
    }
}
