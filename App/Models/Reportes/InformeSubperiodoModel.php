<?php

namespace App\Models\Reportes;

use App\Models\Model;

class InformeSubperiodoModel extends Model
{
    public function obtenerSubperiodos(int $idPeriodoLectivo): array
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

    public function calcularEstadisticaEscala(int $idPeriodoEvaluacion, int $idParalelo, int $idAsignatura, int $idPeriodoLectivo): array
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

        // 3. Calcular promedio por estudiante usando sentencia preparada reutilizable
        $stmtProm = $this->connection->prepare(
            "SELECT calcular_promedio_sub_periodo(?, ?, ?, ?) AS calificacion"
        );
        if (!$stmtProm) {
            throw new \mysqli_sql_exception('Error en preparación SQL: ' . $this->connection->error, $this->connection->errno);
        }

        $idEst = 0;
        $stmtProm->bind_param('iiii', $idPeriodoEvaluacion, $idEst, $idParalelo, $idAsignatura);

        foreach ($estudiantes as $est) {
            $idEst = (int) $est['id_estudiante'];
            $stmtProm->execute();
            $res      = $stmtProm->get_result()->fetch_assoc();
            $promedio = (float) ($res['calificacion'] ?? 0);

            foreach ($escalas as &$esc) {
                if ($promedio >= $esc['minima'] && $promedio <= $esc['maxima']) {
                    $esc['contador']++;
                }
            }
            unset($esc);
        }
        $stmtProm->close();

        // 4. Formatear salida para Plotly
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

    public function obtenerDatosCabeceraInforme(int $idUsuario, int $idPeriodoLectivo, int $idParalelo, int $idPeriodoEvaluacion, int $idAsignatura): ?array
    {
        return $this->query(
            "SELECT TRIM(CONCAT(COALESCE(u.us_titulo, ''), ' ', COALESCE(u.us_apellidos, ''), ' ', COALESCE(u.us_nombres, ''))) AS docente,
                    CONCAT(pl.pe_anio_inicio, ' - ', pl.pe_anio_fin) AS periodo_lectivo,
                    CONCAT(c.cu_nombre, ' \"', p.pa_nombre, '\" - ', e.es_figura) AS paralelo_completo,
                    pe.pe_nombre AS subperiodo,
                    a.as_nombre AS asignatura,
                    ar.ar_nombre AS area
               FROM sw_usuario u
              INNER JOIN sw_periodo_lectivo pl ON pl.id_periodo_lectivo = ?
              INNER JOIN sw_paralelo p ON p.id_paralelo = ?
              INNER JOIN sw_curso c ON c.id_curso = p.id_curso
              INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
              INNER JOIN sw_periodo_evaluacion pe ON pe.id_periodo_evaluacion = ?
              INNER JOIN sw_asignatura a ON a.id_asignatura = ?
              INNER JOIN sw_area ar ON ar.id_area = a.id_area
              WHERE u.id_usuario = ?
              LIMIT 1",
            [$idPeriodoLectivo, $idParalelo, $idPeriodoEvaluacion, $idAsignatura, $idUsuario],
            'iiiii'
        )->first();
    }

    public function obtenerDatosReporteExcel(int $idPeriodoEvaluacion, int $idParalelo, int $idAsignatura, int $idPeriodoLectivo): array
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
                'escalas'           => $escalas,
                'menores_siete'     => [],
                'total_estudiantes' => 0,
            ];
        }

        // 3. Calcular promedio por estudiante en una sola pasada
        $stmtProm = $this->connection->prepare(
            "SELECT calcular_promedio_sub_periodo(?, ?, ?, ?) AS calificacion"
        );
        if (!$stmtProm) {
            throw new \mysqli_sql_exception('Error en preparación SQL: ' . $this->connection->error, $this->connection->errno);
        }

        $idEst = 0;
        $stmtProm->bind_param('iiii', $idPeriodoEvaluacion, $idEst, $idParalelo, $idAsignatura);

        $menoresSiete = [];

        foreach ($estudiantes as $est) {
            $idEst    = (int) $est['id_estudiante'];
            $stmtProm->execute();
            $res      = $stmtProm->get_result()->fetch_assoc();
            $promedio = $this->truncar((float) ($res['calificacion'] ?? 0), 2);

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
        $stmtProm->close();

        // 4. Calcular porcentajes finales de cada escala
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

    private function truncar(float $numero, int $digitos): float
    {
        $factor = 10 ** $digitos;
        return floor($numero * $factor) / $factor;
    }

    public function obtenerDetalleCalificacionesEstudiantes(int $idPeriodoEvaluacion, int $idParalelo, int $idAsignatura, int $idPeriodoLectivo): array
    {
        // 1. Escalas de calificación para equivalencia cualitativa
        $escalas = $this->query(
            "SELECT ec_cuantitativa, ec_cualitativa, ec_nota_minima, ec_nota_maxima 
               FROM sw_escala_calificaciones 
              WHERE id_periodo_lectivo = ? 
              ORDER BY ec_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        // 2. Aportes del subperíodo (Parciales/Fases y Examen) con su ponderación
        $aportes = $this->query(
            "SELECT a.id_aporte_evaluacion,
                    a.ap_nombre,
                    a.ap_abreviatura,
                    a.id_tipo_aporte,
                    ta.ta_descripcion,
                    a.ap_ponderacion
               FROM sw_aporte_evaluacion a
              INNER JOIN sw_tipo_aporte ta ON ta.id_tipo_aporte = a.id_tipo_aporte
              WHERE a.id_periodo_evaluacion = ?
              ORDER BY a.ap_orden ASC, a.id_aporte_evaluacion ASC",
            [$idPeriodoEvaluacion],
            'i'
        )->get();

        if (empty($aportes)) {
            return [
                'aportes'     => [],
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

        if (empty($estudiantesRows)) {
            return [
                'aportes'     => $aportes,
                'estudiantes' => [],
            ];
        }

        // 4. Sentencia preparada reutilizable para calcular el promedio de cada aporte
        $stmtAporte = $this->connection->prepare(
            "SELECT calcular_promedio_aporte(?, ?, ?, ?) AS promedio"
        );
        if (!$stmtAporte) {
            throw new \mysqli_sql_exception('Error en preparación SQL: ' . $this->connection->error, $this->connection->errno);
        }

        $idAporte = 0;
        $idEst    = 0;
        $stmtAporte->bind_param('iiii', $idAporte, $idEst, $idParalelo, $idAsignatura);

        $listaEstudiantes = [];

        foreach ($estudiantesRows as $est) {
            $idEst          = (int) $est['id_estudiante'];
            $columnas       = [];
            $sumaPonderados = 0.0;

            foreach ($aportes as $ap) {
                $idAporte    = (int) $ap['id_aporte_evaluacion'];
                $ponderacion = (float) $ap['ap_ponderacion'];

                $stmtAporte->execute();
                $res      = $stmtAporte->get_result()->fetch_assoc();
                $promedio = (float) ($res['promedio'] ?? 0.0);

                $ponderado = $promedio * $ponderacion;
                $sumaPonderados += $ponderado;

                // Truncar a 2 decimales el promedio y a 3 decimales el ponderado (igual que en el legado)
                $promTrunc = $this->truncar($promedio, 2);
                $pondTrunc = $this->truncar($ponderado, 3);

                $columnas[] = [
                    'nota'      => ($promTrunc > 0.0) ? number_format($promTrunc, 2, '.', '') : '-',
                    'ponderado' => ($pondTrunc > 0.0) ? number_format($pondTrunc, 3, '.', '') : '-',
                ];
            }

            $notaFinal = $this->truncar($sumaPonderados, 2);

            $equivalencia = 'Sin calificaciones';
            if ($notaFinal > 0.0) {
                foreach ($escalas as $esc) {
                    if ($notaFinal >= (float) $esc['ec_nota_minima'] && $notaFinal <= (float) $esc['ec_nota_maxima']) {
                        $equivalencia = $esc['ec_cuantitativa'] . ' - ' . $esc['ec_cualitativa'];
                        break;
                    }
                }
            }

            $listaEstudiantes[] = [
                'nombre'        => trim($est['es_apellidos'] . ' ' . $est['es_nombres']),
                'columnas'      => $columnas,
                'nota_final'    => ($notaFinal > 0.0) ? number_format($notaFinal, 2, '.', '') : '-',
                'nota_final_num' => $notaFinal,
                'equivalencia'  => $equivalencia,
            ];
        }

        $stmtAporte->close();

        return [
            'aportes'     => $aportes,
            'estudiantes' => $listaEstudiantes,
        ];
    }
}
