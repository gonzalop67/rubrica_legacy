<?php

namespace App\Models\Reportes;

use App\Models\Model;

class ReporteAnualModel extends Model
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
              INNER JOIN sw_curso c ON c.id_curso = p.id_curso
              INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
              INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
              WHERE p.id_periodo_lectivo = ?
              ORDER BY c.cu_orden ASC, p.pa_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();
    }

    public function obtenerInstitucion(): ?array
    {
        return $this->query("SELECT * FROM sw_institucion LIMIT 1")->first();
    }

    public function obtenerPeriodoLectivo(int $idPeriodoLectivo): ?array
    {
        return $this->query(
            "SELECT pl.pe_anio_inicio, 
                    pl.pe_anio_fin, 
                    pl.pe_nota_aprobacion,
                    LOWER(qc.nombre) AS quien_inserta_comp
               FROM sw_periodo_lectivo pl
              INNER JOIN sw_quien_inserta_comp qc ON qc.id = pl.quien_inserta_comp_id
              WHERE pl.id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();
    }

    public function obtenerEquivalenciaSupletorio(int $idPeriodoLectivo): ?array
    {
        return $this->query(
            "SELECT rango_desde, rango_hasta
               FROM sw_equivalencia_supletorios
              WHERE id_periodo_lectivo = ?
              LIMIT 1",
            [$idPeriodoLectivo],
            'i'
        )->first();
    }

    public function obtenerInfoParalelo(int $idParalelo): ?array
    {
        return $this->query(
            "SELECT p.id_curso, 
                    c.cu_nombre, 
                    p.pa_nombre, 
                    e.es_figura, 
                    j.jo_nombre
               FROM sw_paralelo p
              INNER JOIN sw_curso c ON c.id_curso = p.id_curso
              INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
              INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
              WHERE p.id_paralelo = ?",
            [$idParalelo],
            'i'
        )->first();
    }

    public function obtenerEstudiantesActivos(int $idParalelo, int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT e.id_estudiante, 
                    e.es_apellidos, 
                    e.es_nombres
               FROM sw_estudiante e
              INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
              WHERE ep.activo = 1
                AND ep.es_retirado = 'N'
                AND ep.id_paralelo = ?
                AND ep.id_periodo_lectivo = ?
              ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();
    }

    public function obtenerAsignaturasCuantitativas(int $idParalelo, int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT a.id_asignatura, 
                    a.as_nombre,
                    a.as_abreviatura
               FROM sw_asignatura a
              INNER JOIN sw_asignatura_curso ac ON a.id_asignatura = ac.id_asignatura
              INNER JOIN sw_paralelo p ON p.id_curso = ac.id_curso
              WHERE p.id_paralelo = ?
                AND ac.id_periodo_lectivo = ?
                AND a.id_tipo_asignatura = 1
              ORDER BY ac.ac_orden ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();
    }

    public function obtenerPeriodosPrincipales(int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT id_periodo_evaluacion, 
                    pe_nombre, 
                    pe_abreviatura, 
                    pe_ponderacion
               FROM sw_periodo_evaluacion
              WHERE id_periodo_lectivo = ?
                AND id_tipo_periodo = 1
              ORDER BY pe_orden ASC, id_periodo_evaluacion ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();
    }

    public function calcularPromedioSubperiodo(int $idPeriodoEvaluacion, int $idEstudiante, int $idParalelo, int $idAsignatura): float
    {
        $row = $this->query(
            "SELECT calcular_promedio_sub_periodo(?, ?, ?, ?) AS promedio_sub_periodo",
            [$idPeriodoEvaluacion, $idEstudiante, $idParalelo, $idAsignatura],
            'iiii'
        )->first();

        return (float) ($row['promedio_sub_periodo'] ?? 0);
    }

    public function calcularExamenSupletorio(int $idPeriodoLectivo, int $idEstudiante, int $idParalelo, int $idAsignatura): float
    {
        $row = $this->query(
            "SELECT calcular_examen_supletorio(?, ?, ?, ?, 2) AS examen_supletorio",
            [$idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura],
            'iiii'
        )->first();

        return (float) ($row['examen_supletorio'] ?? 0);
    }

    public function obtenerComportamientoAnual(int $idPeriodoLectivo, int $idEstudiante, int $idParalelo, string $quienInserta): string
    {
        $periodos = $this->obtenerPeriodosPrincipales($idPeriodoLectivo);
        if (empty($periodos)) {
            return '';
        }

        $suma  = 0.0;
        $total = 0;

        foreach ($periodos as $p) {
            $idPeriodoEval = (int) $p['id_periodo_evaluacion'];
            $funcion       = ($quienInserta === 'docente') ? 'calcular_comp_sub_periodo' : 'calcular_comp_tutor';

            $row = $this->query(
                "SELECT {$funcion}(?, ?, ?) AS comportamiento",
                [$idPeriodoEval, $idEstudiante, $idParalelo],
                'iii'
            )->first();

            $valor = (float) ($row['comportamiento'] ?? 0);
            if ($valor > 0) {
                $suma += $valor;
                $total++;
            }
        }

        if ($total === 0) {
            return '';
        }

        $correlativa = (int) ceil($suma / $total);
        $escala      = $this->query(
            "SELECT ec_equivalencia FROM sw_escala_comportamiento WHERE ec_correlativa = ?",
            [$correlativa],
            'i'
        )->first();

        $equivalencia = trim((string) ($escala['ec_equivalencia'] ?? ''));
        return (strtoupper($equivalencia) === 'S/N') ? '' : $equivalencia;
    }
}
