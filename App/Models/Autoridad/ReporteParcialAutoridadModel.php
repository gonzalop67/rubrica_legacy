<?php

namespace App\Models\Autoridad;

use App\Models\Model;

class ReporteParcialAutoridadModel extends Model
{
    protected string $table = 'sw_paralelo';
    protected string $primaryKey = 'id_paralelo';
    protected bool $useSoftDeletes = false;

    /**
     * Obtiene los períodos de evaluación principales (id_tipo_periodo IN (1, 7)) del período lectivo.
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
     * Obtiene los aportes de evaluación pertenecientes a un período de evaluación.
     */
    public function obtenerAportesPorPeriodo(int $idPeriodoEvaluacion): array
    {
        return $this->query(
            "SELECT id_aporte_evaluacion, ap_nombre, id_tipo_aporte 
               FROM sw_aporte_evaluacion 
              WHERE id_periodo_evaluacion = ? 
           ORDER BY ap_orden ASC, id_aporte_evaluacion ASC",
            [$idPeriodoEvaluacion],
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
     * Obtiene los metadatos institucionales y académicos necesarios para el Excel.
     */
    public function obtenerMetadatosReporte(int $idPeriodoLectivo, int $idParalelo, int $idPeriodoEvaluacion, int $idAporteEvaluacion): array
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

        $ap = $this->query(
            "SELECT ap_nombre, id_tipo_aporte FROM sw_aporte_evaluacion WHERE id_aporte_evaluacion = ? LIMIT 1",
            [$idAporteEvaluacion],
            'i'
        )->first() ?? [];

        $nombreParalelo = trim(($par['cu_nombre'] ?? '') . ' "' . ($par['pa_nombre'] ?? '') . '" - ' . ($par['es_figura'] ?? '') . ' - ' . ($par['jo_nombre'] ?? ''));
        $nombrePeriodoLectivo = ($pl['pe_anio_inicio'] ?? '') . ' - ' . ($pl['pe_anio_fin'] ?? '');

        return [
            'institucion'            => $inst,
            'periodo_lectivo'        => $pl,
            'paralelo'               => $par,
            'nombre_paralelo'        => $nombreParalelo,
            'nombre_periodo_lectivo' => $nombrePeriodoLectivo,
            'nombre_periodo_eval'    => $pe['pe_nombre'] ?? '',
            'nombre_aporte_eval'     => $ap['ap_nombre'] ?? '',
            'id_tipo_aporte'         => (int) ($ap['id_tipo_aporte'] ?? 1),
            'insumos_por_asignatura' => ((int) ($pl['pe_insumos_por_asignatura'] ?? 0) === 1),
        ];
    }

    /**
     * Construye la matriz de estudiantes, asignaturas, promedios parciales y docentes del paralelo.
     */
    public function construirDatosConsolidado(int $idPeriodoLectivo, int $idParalelo, int $idAporteEvaluacion, int $idTipoAporte, bool $insumosPorAsignatura): array
    {
        $par = $this->query("SELECT id_curso FROM sw_paralelo WHERE id_paralelo = ? LIMIT 1", [$idParalelo], 'i')->first();
        $idCurso = (int) ($par['id_curso'] ?? 0);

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

        // 3. Precargar todas las notas cuantitativas del paralelo y aporte
        $notasCuant = [];
        $rowsCuant = $this->query(
            "SELECT re.id_estudiante, re.id_asignatura, re.id_rubrica_personalizada, re.re_calificacion 
               FROM sw_rubrica_estudiante re
         INNER JOIN sw_rubrica_evaluacion r ON r.id_rubrica_evaluacion = re.id_rubrica_personalizada
              WHERE re.id_paralelo = ? 
                AND r.id_aporte_evaluacion = ?",
            [$idParalelo, $idAporteEvaluacion],
            'ii'
        )->get();

        foreach ($rowsCuant as $rc) {
            $notasCuant[(int)$rc['id_estudiante']][(int)$rc['id_asignatura']][(int)$rc['id_rubrica_personalizada']] = (float) $rc['re_calificacion'];
        }

        // 4. Precargar notas cualitativas del paralelo y aporte
        $notasCual = [];
        $rowsCual = $this->query(
            "SELECT id_estudiante, id_asignatura, rc_calificacion 
               FROM sw_rubrica_cualitativa 
              WHERE id_paralelo = ? 
                AND id_aporte_evaluacion = ?",
            [$idParalelo, $idAporteEvaluacion],
            'ii'
        )->get();

        foreach ($rowsCual as $ql) {
            $notasCual[(int)$ql['id_estudiante']][(int)$ql['id_asignatura']] = trim((string) $ql['rc_calificacion']);
        }

        // 5. Obtener rúbricas por asignatura según modalidad (Global vs Por Asignatura)
        $rubricasPorAsignatura = [];
        foreach ($asignaturas as $asig) {
            $idAsig = (int) $asig['id_asignatura'];
            if ((int) $asig['id_tipo_asignatura'] !== 1) {
                continue;
            }

            if ($insumosPorAsignatura && $idTipoAporte === 1) {
                $rubs = $this->query(
                    "SELECT id_rubrica_evaluacion 
                       FROM sw_rubrica_evaluacion 
                      WHERE id_aporte_evaluacion = ? AND id_paralelo = ? AND id_asignatura = ?",
                    [$idAporteEvaluacion, $idParalelo, $idAsig],
                    'iii'
                )->get();
            } else {
                $rubs = $this->query(
                    "SELECT id_rubrica_evaluacion 
                       FROM sw_rubrica_evaluacion 
                      WHERE id_aporte_evaluacion = ? AND id_tipo_asignatura = 1 AND id_asignatura IS NULL AND id_paralelo IS NULL",
                    [$idAporteEvaluacion],
                    'i'
                )->get();
            }

            $rubricasPorAsignatura[$idAsig] = array_column($rubs, 'id_rubrica_evaluacion');
        }

        // 6. Calcular promedios por estudiante y ordenar descendentemente por promedio general (igual que el reporte original)
        $filasEstudiantes = [];
        foreach ($estudiantes as $est) {
            $idEst = (int) $est['id_estudiante'];
            $valoresAsignaturas = [];
            $sumaPromedios = 0.0;
            $cantCuantitativas = 0;

            foreach ($asignaturas as $asig) {
                $idAsig = (int) $asig['id_asignatura'];
                $esCuant = ((int) $asig['id_tipo_asignatura'] === 1);

                if ($esCuant) {
                    $idsRubricas = $rubricasPorAsignatura[$idAsig] ?? [];
                    $cantRub = count($idsRubricas);
                    $sumaRub = 0.0;

                    foreach ($idsRubricas as $idRub) {
                        $sumaRub += $notasCuant[$idEst][$idAsig][(int)$idRub] ?? 0.0;
                    }

                    $promAsig = ($cantRub > 0) ? (floor((($sumaRub / $cantRub) + 0.000001) * 100) / 100) : 0.0;
                    $sumaPromedios += $promAsig;
                    $cantCuantitativas++;

                    $valoresAsignaturas[] = [
                        'es_cuantitativa' => true,
                        'valor'           => $promAsig
                    ];
                } else {
                    $letra = $notasCual[$idEst][$idAsig] ?? ' ';
                    $valoresAsignaturas[] = [
                        'es_cuantitativa' => false,
                        'valor'           => $letra
                    ];
                }
            }

            $promedioGeneral = ($cantCuantitativas > 0)
                ? (floor((($sumaPromedios / $cantCuantitativas) + 0.000001) * 100) / 100)
                : 0.0;

            $filasEstudiantes[] = [
                'id_estudiante'    => $idEst,
                'nombre_completo'  => $est['nombre_completo'],
                'calificaciones'   => $valoresAsignaturas,
                'promedio_general' => $promedioGeneral
            ];
        }

        usort($filasEstudiantes, function ($a, $b) {
            return $b['promedio_general'] <=> $a['promedio_general'];
        });

        // 7. Lista de docentes del paralelo para la Hoja 2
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
            'filas'       => $filasEstudiantes,
            'docentes'    => $docentes
        ];
    }
}
