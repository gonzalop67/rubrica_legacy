<?php

namespace App\Models\Reportes;

use App\Models\Model;

class InformeAnualModel extends Model
{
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

    public function calcularEstadisticaEscala(int $idParalelo, int $idAsignatura, int $idPeriodoLectivo): array
    {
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

        $stmtProm = $this->connection->prepare(
            "SELECT calcular_promedio_periodo_lectivo(?, ?, ?, ?) AS calificacion"
        );
        if (!$stmtProm) {
            throw new \mysqli_sql_exception('Error en preparación SQL: ' . $this->connection->error, $this->connection->errno);
        }

        $idEst = 0;
        $stmtProm->bind_param('iiii', $idPeriodoLectivo, $idEst, $idParalelo, $idAsignatura);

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

    public function obtenerDatosCabeceraInforme(int $idUsuario, int $idPeriodoLectivo, int $idParalelo, int $idAsignatura): ?array
    {
        return $this->query(
            "SELECT TRIM(CONCAT(COALESCE(u.us_titulo, ''), ' ', COALESCE(u.us_apellidos, ''), ' ', COALESCE(u.us_nombres, ''))) AS docente,
                    CONCAT(pl.pe_anio_inicio, ' - ', pl.pe_anio_fin) AS periodo_lectivo,
                    CONCAT(c.cu_nombre, ' \"', p.pa_nombre, '\" - ', e.es_figura) AS paralelo_completo,
                    a.as_nombre AS asignatura,
                    ar.ar_nombre AS area
               FROM sw_usuario u
              INNER JOIN sw_periodo_lectivo pl ON pl.id_periodo_lectivo = ?
              INNER JOIN sw_paralelo p ON p.id_paralelo = ?
              INNER JOIN sw_curso c ON c.id_curso = p.id_curso
              INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
              INNER JOIN sw_asignatura a ON a.id_asignatura = ?
              INNER JOIN sw_area ar ON ar.id_area = a.id_area
              WHERE u.id_usuario = ?
              LIMIT 1",
            [$idPeriodoLectivo, $idParalelo, $idAsignatura, $idUsuario],
            'iiii'
        )->first();
    }

    public function obtenerDatosReporteExcel(int $idParalelo, int $idAsignatura, int $idPeriodoLectivo): array
    {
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

        $stmtProm = $this->connection->prepare(
            "SELECT calcular_promedio_periodo_lectivo(?, ?, ?, ?) AS calificacion"
        );
        if (!$stmtProm) {
            throw new \mysqli_sql_exception('Error en preparación SQL: ' . $this->connection->error, $this->connection->errno);
        }

        $idEst = 0;
        $stmtProm->bind_param('iiii', $idPeriodoLectivo, $idEst, $idParalelo, $idAsignatura);

        $menoresSiete = [];

        foreach ($estudiantes as $est) {
            $idEst    = (int) $est['id_estudiante'];
            $stmtProm->execute();
            $res      = $stmtProm->get_result()->fetch_assoc();
            $promedio = $this->truncar((float) ($res['calificacion'] ?? 0), 2);

            foreach ($escalas as &$esc) {
                if ($promedio >= $esc['minima'] && $promedio <= $esc['maxima']) {
                    $esc['contador']++;
                }
            }
            unset($esc);

            if ($promedio < 7.0 && $promedio > 0.0) {
                $menoresSiete[] = [
                    'nombre'   => trim($est['es_apellidos'] . ' ' . $est['es_nombres']),
                    'promedio' => $promedio,
                ];
            }
        }
        $stmtProm->close();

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

    public function obtenerDetalleCalificacionesEstudiantes(int $idParalelo, int $idAsignatura, int $idPeriodoLectivo): array
    {
        // 1. Subperíodos configurados para el curso del paralelo
        $subperiodos = $this->query(
            "SELECT pe.id_periodo_evaluacion,
                    pe.pe_nombre,
                    pe.pe_abreviatura,
                    pc.pe_ponderacion
               FROM sw_periodo_evaluacion pe
              INNER JOIN sw_periodo_evaluacion_curso pc 
                      ON pe.id_periodo_evaluacion = pc.id_periodo_evaluacion
                     AND pe.id_periodo_lectivo = pc.id_periodo_lectivo
              WHERE pe.id_tipo_periodo IN (1, 7, 8)
                AND pc.id_periodo_lectivo = ?
                AND pc.id_curso = (SELECT id_curso FROM sw_paralelo WHERE id_paralelo = ? LIMIT 1)
              ORDER BY pc.pc_orden ASC, pe.id_periodo_evaluacion ASC",
            [$idPeriodoLectivo, $idParalelo],
            'ii'
        )->get();

        if (empty($subperiodos)) {
            return [
                'subperiodos' => [],
                'estudiantes' => [],
            ];
        }

        // 2. Estado de cierre del examen supletorio (id_tipo_aporte = 3)
        $cierreSup = $this->query(
            "SELECT ac.ap_estado
               FROM sw_aporte_evaluacion a
              INNER JOIN sw_periodo_evaluacion p ON p.id_periodo_evaluacion = a.id_periodo_evaluacion
              INNER JOIN sw_aporte_paralelo_cierre ac ON ac.id_aporte_evaluacion = a.id_aporte_evaluacion
              WHERE a.id_tipo_aporte = 3
                AND p.id_periodo_lectivo = ?
                AND ac.id_paralelo = ?
              LIMIT 1",
            [$idPeriodoLectivo, $idParalelo],
            'ii'
        )->first();
        $estadoSupletorio = $cierreSup['ap_estado'] ?? 'C';

        // 3. Estudiantes activos ordenados alfabéticamente
        $estudiantesRows = $this->query(
            "SELECT e.id_estudiante,
                    e.es_apellidos,
                    e.es_nombres,
                    ep.es_retirado,
                    dg.dg_abreviatura
               FROM sw_estudiante e
              INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
              INNER JOIN sw_def_genero dg ON dg.id_def_genero = e.id_def_genero
              WHERE ep.id_paralelo = ?
                AND ep.id_periodo_lectivo = ?
                AND ep.es_retirado <> 'S'
                AND ep.activo = 1
              ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();

        if (empty($estudiantesRows)) {
            return [
                'subperiodos' => $subperiodos,
                'estudiantes' => [],
            ];
        }

        // 4. Sentencias preparadas reutilizables
        $stmtSub = $this->connection->prepare(
            "SELECT calcular_promedio_sub_periodo(?, ?, ?, ?) AS calificacion"
        );
        $stmtSup = $this->connection->prepare(
            "SELECT calcular_examen_supletorio(?, ?, ?, ?, 2) AS supletorio"
        );

        if (!$stmtSub || !$stmtSup) {
            throw new \mysqli_sql_exception('Error en preparación SQL: ' . $this->connection->error, $this->connection->errno);
        }

        $idPe  = 0;
        $idEst = 0;
        $stmtSub->bind_param('iiii', $idPe, $idEst, $idParalelo, $idAsignatura);
        $stmtSup->bind_param('iiii', $idPeriodoLectivo, $idEst, $idParalelo, $idAsignatura);

        $listaEstudiantes = [];

        foreach ($estudiantesRows as $est) {
            $idEst          = (int) $est['id_estudiante'];
            $terminacion    = (($est['dg_abreviatura'] ?? 'M') === 'M') ? 'O' : 'A';
            $columnas       = [];
            $sumaPonderados = 0.0;

            foreach ($subperiodos as $sp) {
                $idPe        = (int) $sp['id_periodo_evaluacion'];
                $ponderacion = (float) $sp['pe_ponderacion'];

                $stmtSub->execute();
                $resSub   = $stmtSub->get_result()->fetch_assoc();
                $promSub  = (float) ($resSub['calificacion'] ?? 0.0);

                $pondSub  = $promSub * $ponderacion;
                $sumaPonderados += $pondSub;

                $promTrunc = $this->truncar($promSub, 2);
                $pondTrunc = $this->truncar($pondSub, 3);

                $columnas[] = [
                    'nota'      => ($promTrunc > 0.0) ? number_format($promTrunc, 2, '.', '') : '-',
                    'ponderado' => ($pondTrunc > 0.0) ? number_format($pondTrunc, 3, '.', '') : '-',
                ];
            }

            $puntajeFinal = $this->truncar($sumaPonderados, 2);

            // Supletorio
            $stmtSup->execute();
            $resSup     = $stmtSup->get_result()->fetch_assoc();
            $supTrunc   = $this->truncar((float) ($resSup['supletorio'] ?? 0.0), 2);

            // Determinar Observación y estado visual
            $observacion = 'Sin calificaciones';
            $estadoColor = 'muted'; // muted | success | warning | danger

            if (($est['es_retirado'] ?? 'N') === 'S') {
                $observacion = 'RETIRAD' . $terminacion;
                $estadoColor = 'muted';
            } elseif ($puntajeFinal > 0.0) {
                if ($puntajeFinal >= 7.0) {
                    $observacion = 'APRUEBA';
                    $estadoColor = 'success';
                } elseif ($puntajeFinal > 4.0) {
                    if ($supTrunc > 0.0) {
                        if ($supTrunc >= 7.0) {
                            $observacion = 'APRUEBA';
                            $estadoColor = 'success';
                        } else {
                            $observacion = 'NO APRUEBA';
                            $estadoColor = 'danger';
                        }
                    } else {
                        if ($estadoSupletorio === 'A') {
                            $observacion = 'SUPLETORIO';
                            $estadoColor = 'warning';
                        } else {
                            $observacion = 'NO APRUEBA';
                            $estadoColor = 'danger';
                        }
                    }
                } else {
                    $observacion = 'NO APRUEBA';
                    $estadoColor = 'danger';
                }
            }

            $listaEstudiantes[] = [
                'nombre'        => trim($est['es_apellidos'] . ' ' . $est['es_nombres']),
                'columnas'      => $columnas,
                'prom_final'    => ($puntajeFinal > 0.0) ? number_format($puntajeFinal, 2, '.', '') : '-',
                'prom_final_num' => $puntajeFinal,
                'supletorio'    => ($supTrunc > 0.0) ? number_format($supTrunc, 2, '.', '') : '-',
                'observacion'   => $observacion,
                'estado_color'  => $estadoColor,
            ];
        }

        $stmtSub->close();
        $stmtSup->close();

        return [
            'subperiodos' => $subperiodos,
            'estudiantes' => $listaEstudiantes,
        ];
    }
}
