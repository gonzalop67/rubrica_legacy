<?php

namespace App\Models\Reportes;

use App\Models\Model;

class InformeParcialModel extends Model
{
    public function obtenerPeriodosPrincipales(int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT id_periodo_evaluacion, pe_nombre 
               FROM sw_periodo_evaluacion 
              WHERE id_periodo_lectivo = ? 
                AND id_tipo_periodo = 1 
              ORDER BY pe_orden ASC, id_periodo_evaluacion ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();
    }

    public function obtenerAportesPrincipales(int $idPeriodoEvaluacion): array
    {
        return $this->query(
            "SELECT id_aporte_evaluacion, ap_nombre 
               FROM sw_aporte_evaluacion 
              WHERE id_periodo_evaluacion = ? 
                AND id_tipo_aporte = 1 
              ORDER BY ap_orden ASC, id_aporte_evaluacion ASC",
            [$idPeriodoEvaluacion],
            'i'
        )->get();
    }

    public function obtenerAsignaturasDocente(int $idUsuario, int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT a.id_asignatura, 
                    a.as_nombre, 
                    d.id_paralelo,
                    es.es_figura, 
                    c.cu_nombre, 
                    pa.pa_nombre 
               FROM sw_asignatura a
              INNER JOIN sw_distributivo d ON a.id_asignatura = d.id_asignatura
              INNER JOIN sw_paralelo pa ON d.id_paralelo = pa.id_paralelo
              INNER JOIN sw_curso c ON pa.id_curso = c.id_curso
              INNER JOIN sw_especialidad es ON c.id_especialidad = es.id_especialidad
              WHERE d.id_usuario = ?
                AND d.id_periodo_lectivo = ?
              ORDER BY c.cu_orden ASC, pa.pa_orden ASC, a.as_nombre ASC",
            [$idUsuario, $idPeriodoLectivo],
            'ii'
        )->get();
    }

    public function calcularEstadisticaEscala(int $idAporteEvaluacion, int $idParalelo, int $idAsignatura, int $idPeriodoLectivo): array
    {
        // 1. Obtener rangos de la escala de calificaciones del periodo lectivo
        $escalasRows = $this->query(
            "SELECT ec_cuantitativa, ec_nota_minima, ec_nota_maxima 
               FROM sw_escala_calificaciones 
              WHERE id_periodo_lectivo = ? 
              ORDER BY ec_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        $escalas = [];
        foreach ($escalasRows as $row) {
            $escalas[] = [
                'escala'   => $row['ec_cuantitativa'],
                'minima'   => (float) $row['ec_nota_minima'],
                'maxima'   => (float) $row['ec_nota_maxima'],
                'contador' => 0,
            ];
        }

        // 2. Obtener estudiantes activos y no retirados del paralelo
        $estudiantes = $this->query(
            "SELECT id_estudiante 
               FROM sw_estudiante_periodo_lectivo 
              WHERE id_paralelo = ? 
                AND id_periodo_lectivo = ? 
                AND es_retirado = 'N' 
                AND activo = 1",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();

        $totalEstudiantes = count($estudiantes);
        if ($totalEstudiantes === 0 || empty($escalas)) {
            return [];
        }

        // 3. Obtener las rúbricas correspondientes al aporte y tipo de asignatura
        $rubricas = $this->query(
            "SELECT r.id_rubrica_evaluacion 
               FROM sw_rubrica_evaluacion r
              INNER JOIN sw_asignatura a ON r.id_tipo_asignatura = a.id_tipo_asignatura
              WHERE a.id_asignatura = ? 
                AND r.id_aporte_evaluacion = ?",
            [$idAsignatura, $idAporteEvaluacion],
            'ii'
        )->get();

        $totalRubricas = count($rubricas);
        if ($totalRubricas === 0) {
            return [];
        }

        // 4. Cargar todas las calificaciones del paralelo/asignatura en una sola consulta
        $califRows = $this->query(
            "SELECT id_estudiante, id_rubrica_personalizada, re_calificacion 
               FROM sw_rubrica_estudiante 
              WHERE id_paralelo = ? 
                AND id_asignatura = ?",
            [$idParalelo, $idAsignatura],
            'ii'
        )->get();

        $mapaCalif = [];
        foreach ($califRows as $c) {
            $mapaCalif[(int) $c['id_estudiante']][(int) $c['id_rubrica_personalizada']] = (float) $c['re_calificacion'];
        }

        // 5. Calcular promedio por estudiante y clasificarlo en la escala
        foreach ($estudiantes as $est) {
            $idEst        = (int) $est['id_estudiante'];
            $sumaRubricas = 0.0;

            foreach ($rubricas as $rub) {
                $idRub         = (int) $rub['id_rubrica_evaluacion'];
                $sumaRubricas += $mapaCalif[$idEst][$idRub] ?? 0.0;
            }

            $promedio = $sumaRubricas / $totalRubricas;

            foreach ($escalas as &$esc) {
                if ($promedio >= $esc['minima'] && $promedio <= $esc['maxima']) {
                    $esc['contador']++;
                }
            }
            unset($esc);
        }

        // 6. Formatear salida para Plotly
        $datos = [];
        foreach ($escalas as $esc) {
            $terminacion = ($esc['contador'] === 1) ? '' : 's';
            $datos[] = [
                'escala'     => $esc['escala'] . ' (' . $esc['contador'] . ' estudiante' . $terminacion . ')',
                'porcentaje' => round(($esc['contador'] / $totalEstudiantes) * 100, 2),
            ];
        }

        return $datos;
    }

    public function obtenerInstitucion(): ?array
    {
        return $this->query("SELECT * FROM sw_institucion WHERE id_institucion = 1 LIMIT 1")->first();
    }

    public function obtenerDatosCabeceraInforme(int $idUsuario, int $idPeriodoLectivo, int $idParalelo, int $idAporteEvaluacion, int $idAsignatura): ?array
    {
        return $this->query(
            "SELECT TRIM(CONCAT(COALESCE(u.us_titulo, ''), ' ', COALESCE(u.us_apellidos, ''), ' ', COALESCE(u.us_nombres, ''))) AS docente,
                    CONCAT(pl.pe_anio_inicio, ' - ', pl.pe_anio_fin) AS periodo_lectivo,
                    CONCAT(c.cu_nombre, ' \"', p.pa_nombre, '\" - ', e.es_figura) AS paralelo_completo,
                    ap.ap_nombre AS aporte,
                    a.as_nombre AS asignatura,
                    ar.ar_nombre AS area
               FROM sw_usuario u
              INNER JOIN sw_periodo_lectivo pl ON pl.id_periodo_lectivo = ?
              INNER JOIN sw_paralelo p ON p.id_paralelo = ?
              INNER JOIN sw_curso c ON c.id_curso = p.id_curso
              INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
              INNER JOIN sw_aporte_evaluacion ap ON ap.id_aporte_evaluacion = ?
              INNER JOIN sw_asignatura a ON a.id_asignatura = ?
              INNER JOIN sw_area ar ON ar.id_area = a.id_area
              WHERE u.id_usuario = ?
              LIMIT 1",
            [$idPeriodoLectivo, $idParalelo, $idAporteEvaluacion, $idAsignatura, $idUsuario],
            'iiiii'
        )->first();
    }

    public function obtenerDatosReporteExcel(int $idAporteEvaluacion, int $idParalelo, int $idAsignatura, int $idPeriodoLectivo): array
    {
        // 1. Escalas de calificaciones
        $escalasRows = $this->query(
            "SELECT ec_cuantitativa, ec_cualitativa, ec_nota_minima, ec_nota_maxima 
               FROM sw_escala_calificaciones 
              WHERE id_periodo_lectivo = ? 
              ORDER BY ec_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        $escalas = [];
        foreach ($escalasRows as $row) {
            $escalas[] = [
                'cualitativa' => $row['ec_cualitativa'],
                'escala'      => $row['ec_cuantitativa'],
                'minima'      => (float) $row['ec_nota_minima'],
                'maxima'      => (float) $row['ec_nota_maxima'],
                'contador'    => 0,
                'porcentaje'  => 0.0,
            ];
        }

        // 2. Estudiantes activos y no retirados ordenados alfabéticamente
        $estudiantes = $this->query(
            "SELECT e.id_estudiante, 
                    e.es_apellidos, 
                    e.es_nombres 
               FROM sw_estudiante e
              INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
              WHERE ep.id_paralelo = ? 
                AND ep.id_periodo_lectivo = ?
                AND ep.es_retirado = 'N' 
                AND ep.activo = 1
              ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();

        $totalEstudiantes = count($estudiantes);
        if ($totalEstudiantes === 0) {
            return [
                'escalas'          => $escalas,
                'menores_siete'    => [],
                'total_estudiantes' => 0,
            ];
        }

        // 3. Rúbricas del aporte
        $rubricas = $this->query(
            "SELECT r.id_rubrica_evaluacion 
               FROM sw_rubrica_evaluacion r
              INNER JOIN sw_asignatura a ON r.id_tipo_asignatura = a.id_tipo_asignatura
              WHERE a.id_asignatura = ? 
                AND r.id_aporte_evaluacion = ?",
            [$idAsignatura, $idAporteEvaluacion],
            'ii'
        )->get();

        $totalRubricas = count($rubricas);

        // 4. Calificaciones en bloque
        $califRows = $this->query(
            "SELECT id_estudiante, id_rubrica_personalizada, re_calificacion 
               FROM sw_rubrica_estudiante 
              WHERE id_paralelo = ? 
                AND id_asignatura = ?",
            [$idParalelo, $idAsignatura],
            'ii'
        )->get();

        $mapaCalif = [];
        foreach ($califRows as $c) {
            $mapaCalif[(int) $c['id_estudiante']][(int) $c['id_rubrica_personalizada']] = (float) $c['re_calificacion'];
        }

        // 5. Procesar cada estudiante
        $menoresSiete = [];

        foreach ($estudiantes as $est) {
            $idEst        = (int) $est['id_estudiante'];
            $sumaRubricas = 0.0;

            if ($totalRubricas > 0) {
                foreach ($rubricas as $rub) {
                    $idRub         = (int) $rub['id_rubrica_evaluacion'];
                    $sumaRubricas += $mapaCalif[$idEst][$idRub] ?? 0.0;
                }
                $promedio = $sumaRubricas / $totalRubricas;

                // Clasificar en escala
                foreach ($escalas as &$esc) {
                    if ($promedio >= $esc['minima'] && $promedio <= $esc['maxima']) {
                        $esc['contador']++;
                    }
                }
                unset($esc);

                // Registrar si el promedio es menor a 7 y mayor a 0
                if ($promedio < 7.0 && $promedio > 0.0) {
                    $menoresSiete[] = [
                        'nombre'   => trim($est['es_apellidos'] . ' ' . $est['es_nombres']),
                        'promedio' => $promedio,
                    ];
                }
            }
        }

        // 6. Calcular porcentajes finales de cada escala
        foreach ($escalas as &$esc) {
            $esc['porcentaje'] = ($esc['contador'] / $totalEstudiantes) * 100;
        }
        unset($esc);

        return [
            'escalas'           => $escalas,
            'menores_siete'     => $menoresSiete,
            'total_estudiantes' => $totalEstudiantes,
        ];
    }

    public function obtenerDetalleCalificacionesEstudiantes(int $idAporteEvaluacion, int $idParalelo, int $idAsignatura, int $idPeriodoLectivo): array
    {
        // 1. Escalas de calificación para obtener la equivalencia cualitativa
        $escalas = $this->query(
            "SELECT ec_cuantitativa, ec_cualitativa, ec_nota_minima, ec_nota_maxima 
               FROM sw_escala_calificaciones 
              WHERE id_periodo_lectivo = ? 
              ORDER BY ec_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        // 2. Rúbricas (insumos) del aporte
        $rubricas = $this->query(
            "SELECT r.id_rubrica_evaluacion, 
                    r.ru_nombre, 
                    r.ru_abreviatura 
               FROM sw_rubrica_evaluacion r
              INNER JOIN sw_asignatura a ON r.id_tipo_asignatura = a.id_tipo_asignatura
              WHERE a.id_asignatura = ? 
                AND r.id_aporte_evaluacion = ?
              ORDER BY r.id_rubrica_evaluacion ASC",
            [$idAsignatura, $idAporteEvaluacion],
            'ii'
        )->get();

        $totalRubricas = count($rubricas);
        if ($totalRubricas === 0) {
            return [
                'insumos'     => [],
                'estudiantes' => [],
            ];
        }

        // 3. Estudiantes activos ordenados alfabéticamente
        $estudiantesRows = $this->query(
            "SELECT e.id_estudiante, 
                    e.es_apellidos, 
                    e.es_nombres 
               FROM sw_estudiante e
              INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
              WHERE ep.id_paralelo = ? 
                AND ep.id_periodo_lectivo = ?
                AND ep.es_retirado = 'N' 
                AND ep.activo = 1
              ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();

        // 4. Calificaciones en bloque
        $califRows = $this->query(
            "SELECT id_estudiante, id_rubrica_personalizada, re_calificacion 
               FROM sw_rubrica_estudiante 
              WHERE id_paralelo = ? 
                AND id_asignatura = ?",
            [$idParalelo, $idAsignatura],
            'ii'
        )->get();

        $mapaCalif = [];
        foreach ($califRows as $c) {
            $mapaCalif[(int) $c['id_estudiante']][(int) $c['id_rubrica_personalizada']] = (float) $c['re_calificacion'];
        }

        // 5. Armar filas por estudiante
        $listaEstudiantes = [];
        foreach ($estudiantesRows as $est) {
            $idEst        = (int) $est['id_estudiante'];
            $notasInsumos = [];
            $suma         = 0.0;

            foreach ($rubricas as $rub) {
                $idRub          = (int) $rub['id_rubrica_evaluacion'];
                $nota           = $mapaCalif[$idEst][$idRub] ?? 0.0;
                $notasInsumos[] = ($nota > 0.0) ? number_format($nota, 2, '.', '') : '-';
                $suma          += $nota;
            }

            // Truncar promedio a 2 decimales
            $promedio = floor(($suma / $totalRubricas) * 100) / 100;

            // Determinar equivalencia cualitativa según la escala
            $equivalencia = 'Sin calificaciones';
            if ($promedio > 0.0) {
                foreach ($escalas as $esc) {
                    if ($promedio >= (float) $esc['ec_nota_minima'] && $promedio <= (float) $esc['ec_nota_maxima']) {
                        $equivalencia = $esc['ec_cuantitativa'] . ' - ' . $esc['ec_cualitativa'];
                        break;
                    }
                }
            }

            $listaEstudiantes[] = [
                'nombre'       => trim($est['es_apellidos'] . ' ' . $est['es_nombres']),
                'notas'        => $notasInsumos,
                'promedio'     => ($promedio > 0.0) ? number_format($promedio, 2, '.', '') : '-',
                'promedio_num' => $promedio,
                'equivalencia' => $equivalencia,
            ];
        }

        return [
            'insumos'     => $rubricas,
            'estudiantes' => $listaEstudiantes,
        ];
    }
}
