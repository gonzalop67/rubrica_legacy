<?php

namespace App\Models\Reportes;

use App\Models\Model;

class ReporteAsignaturaModel extends Model
{
    public function obtenerParalelosEspecialidad(int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT p.id_paralelo, 
                    c.cu_nombre, 
                    p.pa_nombre, 
                    e.es_figura,
                    j.jo_nombre
               FROM sw_paralelo p
              INNER JOIN sw_curso c ON p.id_curso = c.id_curso
              INNER JOIN sw_especialidad e ON c.id_especialidad = e.id_especialidad
              INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
              WHERE p.id_periodo_lectivo = ?
              ORDER BY c.cu_orden ASC, p.pa_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();
    }

    public function obtenerInstitucion(): ?array
    {
        return $this->query("SELECT * FROM sw_institucion WHERE id_institucion = 1 LIMIT 1")->first();
    }

    public function obtenerInfoParaleloAsignatura(int $idParalelo, int $idAsignatura, int $idPeriodoLectivo): ?array
    {
        return $this->query(
            "SELECT c.cu_nombre, 
                p.pa_nombre, 
                e.es_figura, 
                j.jo_nombre, 
                a.as_nombre, 
                pl.pe_anio_inicio, 
                pl.pe_anio_fin, 
                pl.pe_fecha_inicio, 
                pl.pe_fecha_fin, 
                TRIM(CONCAT(COALESCE(pe.titulo, ''), ' ', COALESCE(pe.nombre_completo, ''))) AS docente 
            FROM sw_paralelo p 
            INNER JOIN sw_curso c ON p.id_curso = c.id_curso 
            INNER JOIN sw_especialidad e ON c.id_especialidad = e.id_especialidad 
            INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada 
            INNER JOIN sw_periodo_lectivo pl ON pl.id_periodo_lectivo = p.id_periodo_lectivo 
            INNER JOIN sw_asignatura a ON a.id_asignatura = ? 
            LEFT JOIN sw_distributivo d ON (d.id_paralelo = p.id_paralelo AND d.id_asignatura = a.id_asignatura) 
            LEFT JOIN sw_usuario u ON d.id_usuario = u.id_usuario 
            LEFT JOIN sw_persona pe ON u.persona_id = pe.id_persona 
            WHERE p.id_paralelo = ? 
            AND p.id_periodo_lectivo = ? 
            LIMIT 1",
            [$idAsignatura, $idParalelo, $idPeriodoLectivo],
            'iii'
        )->first();
    }

    public function obtenerAsignaturasPorParalelo(int $idParalelo, int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT a.id_asignatura, 
                    a.as_nombre, 
                    COALESCE(NULLIF(pe.nombre_corto, ''), pe.nombre_completo) AS us_shortname
               FROM sw_paralelo p
              INNER JOIN sw_asignatura_curso ac ON p.id_curso = ac.id_curso
              INNER JOIN sw_asignatura a ON ac.id_asignatura = a.id_asignatura
               LEFT JOIN sw_distributivo d ON (d.id_paralelo = p.id_paralelo AND d.id_asignatura = a.id_asignatura)
               LEFT JOIN sw_usuario u ON d.id_usuario = u.id_usuario
               LEFT JOIN sw_persona pe ON u.persona_id = pe.id_persona
              WHERE p.id_paralelo = ?
                AND ac.id_periodo_lectivo = ?
                AND a.id_tipo_asignatura = 1
              ORDER BY ac.ac_orden ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();
    }

    public function obtenerEstructuraEvaluacion(int $idPeriodoLectivo): array
    {
        $estructura = [];

        $periodos = $this->query(
            "SELECT id_periodo_evaluacion, pe_nombre 
               FROM sw_periodo_evaluacion 
              WHERE id_periodo_lectivo = ? 
                AND id_tipo_periodo = 1
              ORDER BY pe_orden ASC, id_periodo_evaluacion ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        foreach ($periodos as $p) {
            $idPeriodo   = (int) $p['id_periodo_evaluacion'];
            $periodoItem = [
                'id'             => $idPeriodo,
                'nombre'         => $p['pe_nombre'],
                'aportes'        => [],
                'total_columnas' => 0,
            ];

            $aportes = $this->query(
                "SELECT id_aporte_evaluacion, ap_nombre, id_tipo_aporte, ap_ponderacion 
                   FROM sw_aporte_evaluacion 
                  WHERE id_periodo_evaluacion = ?
                  ORDER BY ap_orden ASC, id_aporte_evaluacion ASC",
                [$idPeriodo],
                'i'
            )->get();

            foreach ($aportes as $a) {
                $idAporte   = (int) $a['id_aporte_evaluacion'];
                $tipoAporte = (int) $a['id_tipo_aporte'];

                $aporteItem = [
                    'id'          => $idAporte,
                    'nombre'      => $a['ap_nombre'],
                    'tipo'        => $tipoAporte,
                    'ponderacion' => (float) $a['ap_ponderacion'],
                    'insumos'     => [],
                ];

                $rubricas = $this->query(
                    "SELECT id_rubrica_evaluacion, ru_nombre 
                       FROM sw_rubrica_evaluacion 
                      WHERE id_aporte_evaluacion = ? 
                        AND id_tipo_asignatura = 1
                      ORDER BY id_rubrica_evaluacion ASC",
                    [$idAporte],
                    'i'
                )->get();

                foreach ($rubricas as $r) {
                    $aporteItem['insumos'][] = [
                        'id'     => (int) $r['id_rubrica_evaluacion'],
                        'nombre' => $r['ru_nombre'],
                    ];
                    $periodoItem['total_columnas']++;
                }

                if ($tipoAporte === 1) {
                    $periodoItem['total_columnas']++;
                }

                $periodoItem['aportes'][] = $aporteItem;
            }

            $periodoItem['total_columnas']++; // Columna PROMEDIO del periodo
            $estructura[] = $periodoItem;
        }

        return $estructura;
    }

    public function obtenerEstudiantesActivos(int $idParalelo, int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT e.id_estudiante, 
                    CONCAT(e.es_apellidos, ' ', e.es_nombres) AS nombre_completo
               FROM sw_estudiante e
              INNER JOIN sw_estudiante_periodo_lectivo ep ON ep.id_estudiante = e.id_estudiante 
              WHERE ep.activo = 1
                AND ep.id_paralelo = ?
                AND ep.id_periodo_lectivo = ?
              ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();
    }

    public function obtenerNotasParaleloAsignatura(int $idParalelo, int $idAsignatura): array
    {
        $rows = $this->query(
            "SELECT id_estudiante, id_rubrica_personalizada, re_calificacion 
               FROM sw_rubrica_estudiante 
              WHERE id_paralelo = ? 
                AND id_asignatura = ?",
            [$idParalelo, $idAsignatura],
            'ii'
        )->get();

        $mapa = [];
        foreach ($rows as $r) {
            $mapa[(int) $r['id_estudiante']][(int) $r['id_rubrica_personalizada']] = (float) $r['re_calificacion'];
        }

        return $mapa;
    }

    public function calcularExamenSupletorio(int $idPeriodoLectivo, int $idEstudiante, int $idParalelo, int $idAsignatura): float
    {
        $row = $this->query(
            "SELECT calcular_examen_supletorio(?, ?, ?, ?, 2) AS supletorio",
            [$idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura],
            'iiii'
        )->first();

        return (float) ($row['supletorio'] ?? 0);
    }
}
