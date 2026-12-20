<?php

namespace App\Models\Reportes;

use App\Models\Model;

class ReporteCuadroFinalModel extends Model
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
        return $this->query("SELECT * FROM sw_institucion WHERE id_institucion = 1 LIMIT 1")->first();
    }

    public function obtenerPeriodoLectivo(int $idPeriodoLectivo): ?array
    {
        return $this->query(
            "SELECT pe_anio_inicio, 
                    pe_anio_fin, 
                    pe_nota_aprobacion,
                    quien_inserta_comp_id
               FROM sw_periodo_lectivo
              WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();
    }

    public function obtenerEquivalenciaPorTipoPeriodo(int $idPeriodoLectivo, int $idTipoPeriodo): ?array
    {
        return $this->query(
            "SELECT rango_desde, rango_hasta
               FROM sw_equivalencia_supletorios
              WHERE id_periodo_lectivo = ?
                AND id_tipo_periodo = ?
              LIMIT 1",
            [$idPeriodoLectivo, $idTipoPeriodo],
            'ii'
        )->first();
    }

    public function obtenerInfoParalelo(int $idParalelo): ?array
    {
        return $this->query(
            "SELECT p.id_curso, 
                    p.pa_nombre, 
                    c.cu_nombre, 
                    c.cu_shortname,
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

    public function obtenerAsignaturasCuantitativas(int $idParalelo, int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT a.id_asignatura, 
                    a.as_nombre, 
                    a.as_abreviatura
               FROM sw_asignatura a
              INNER JOIN sw_asignatura_curso ac ON a.id_asignatura = ac.id_asignatura
              INNER JOIN sw_paralelo p ON p.id_curso = ac.id_curso
              WHERE a.id_tipo_asignatura = 1
                AND ac.id_periodo_lectivo = ?
                AND p.id_paralelo = ?
              ORDER BY ac.ac_orden ASC",
            [$idPeriodoLectivo, $idParalelo],
            'ii'
        )->get();
    }

    public function obtenerEstudiantesParalelo(int $idParalelo, int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT e.id_estudiante, 
                    e.es_apellidos, 
                    e.es_nombres, 
                    dg.dg_abreviatura, 
                    p.es_retirado
               FROM sw_estudiante e
              INNER JOIN sw_estudiante_periodo_lectivo p ON e.id_estudiante = p.id_estudiante
              INNER JOIN sw_def_genero dg ON dg.id_def_genero = e.id_def_genero
              WHERE p.id_paralelo = ?
                AND p.id_periodo_lectivo = ?
                AND p.activo = 1
              ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();
    }

    public function calcularPromedioAnual(int $idPeriodoLectivo, int $idEstudiante, int $idParalelo, int $idAsignatura): float
    {
        $row = $this->query(
            "SELECT calcular_promedio_periodo_lectivo(?, ?, ?, ?) AS promedio",
            [$idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura],
            'iiii'
        )->first();

        return (float) ($row['promedio'] ?? 0);
    }

    public function calcularPromedioFinal(int $idPeriodoLectivo, int $idEstudiante, int $idParalelo, int $idAsignatura): float
    {
        $row = $this->query(
            "SELECT calcular_promedio_final(?, ?, ?, ?) AS promedio_final",
            [$idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura],
            'iiii'
        )->first();

        return (float) ($row['promedio_final'] ?? 0);
    }

    public function obtenerCalificacionSupRemGracia(int $idEstudiante, int $idParalelo, int $idAsignatura, int $idTipoPeriodo, int $idPeriodoLectivo): ?float
    {
        $rubrica = $this->query(
            "SELECT r.id_rubrica_evaluacion
               FROM sw_rubrica_evaluacion r
              INNER JOIN sw_aporte_evaluacion a ON r.id_aporte_evaluacion = a.id_aporte_evaluacion
              INNER JOIN sw_periodo_evaluacion p ON a.id_periodo_evaluacion = p.id_periodo_evaluacion
              WHERE p.id_tipo_periodo = ?
                AND p.id_periodo_lectivo = ?
              LIMIT 1",
            [$idTipoPeriodo, $idPeriodoLectivo],
            'ii'
        )->first();

        if (!$rubrica) {
            return null;
        }

        $calificacion = $this->query(
            "SELECT re_calificacion
               FROM sw_rubrica_estudiante
              WHERE id_estudiante = ?
                AND id_paralelo = ?
                AND id_asignatura = ?
                AND id_rubrica_personalizada = ?
              LIMIT 1",
            [$idEstudiante, $idParalelo, $idAsignatura, (int) $rubrica['id_rubrica_evaluacion']],
            'iiii'
        )->first();

        return $calificacion ? (float) $calificacion['re_calificacion'] : null;
    }

    public function obtenerComportamientoAnualDocentes(int $idPeriodoLectivo, int $idParalelo, int $idEstudiante, array $asignaturas): string
    {
        $periodos = $this->query(
            "SELECT id_periodo_evaluacion
               FROM sw_periodo_evaluacion
              WHERE id_periodo_lectivo = ?
                AND id_tipo_periodo = 1",
            [$idPeriodoLectivo],
            'i'
        )->get();

        if (empty($periodos) || empty($asignaturas)) {
            return '';
        }

        $sumaPeriodos = 0;
        $contPeriodos = 0;

        foreach ($periodos as $periodo) {
            $aportes = $this->query(
                "SELECT id_aporte_evaluacion
                   FROM sw_aporte_evaluacion
                  WHERE id_periodo_evaluacion = ?
                    AND id_tipo_aporte = 1",
                [(int) $periodo['id_periodo_evaluacion']],
                'i'
            )->get();

            if (empty($aportes)) {
                continue;
            }

            $sumaAportes = 0;
            $contAportes = 0;

            foreach ($aportes as $aporte) {
                $sumaAsig = 0;
                $contAsig = 0;

                foreach ($asignaturas as $asig) {
                    $reg = $this->query(
                        "SELECT co_calificacion
                           FROM sw_calificacion_comportamiento
                          WHERE id_paralelo = ?
                            AND id_estudiante = ?
                            AND id_aporte_evaluacion = ?
                            AND id_asignatura = ?
                          LIMIT 1",
                        [$idParalelo, $idEstudiante, (int) $aporte['id_aporte_evaluacion'], (int) $asig['id_asignatura']],
                        'iiii'
                    )->first();

                    $sumaAsig += (int) ($reg['co_calificacion'] ?? 0);
                    $contAsig++;
                }

                if ($contAsig > 0) {
                    $sumaAportes += (int) ceil($sumaAsig / $contAsig);
                    $contAportes++;
                }
            }

            if ($contAportes > 0) {
                $sumaPeriodos += (int) ceil($sumaAportes / $contAportes);
                $contPeriodos++;
            }
        }

        $correlativa = ($contPeriodos > 0) ? (int) ceil($sumaPeriodos / $contPeriodos) : 0;

        $escala = $this->query(
            "SELECT ec_equivalencia FROM sw_escala_comportamiento WHERE ec_correlativa = ?",
            [$correlativa],
            'i'
        )->first();

        $equivalencia = trim((string) ($escala['ec_equivalencia'] ?? ''));
        return (strtoupper($equivalencia) === 'S/N') ? '' : $equivalencia;
    }

    public function obtenerComportamientoAnualTutor(int $idPeriodoLectivo, int $idParalelo, int $idEstudiante): string
    {
        $periodos = $this->query(
            "SELECT id_periodo_evaluacion
               FROM sw_periodo_evaluacion
              WHERE id_periodo_lectivo = ?
                AND id_tipo_periodo = 1",
            [$idPeriodoLectivo],
            'i'
        )->get();

        if (empty($periodos)) {
            return '';
        }

        $suma  = 0.0;
        $total = 0;

        foreach ($periodos as $p) {
            $row = $this->query(
                "SELECT calcular_comp_tutor(?, ?, ?) AS comportamiento",
                [(int) $p['id_periodo_evaluacion'], $idEstudiante, $idParalelo],
                'iii'
            )->first();

            $valor = (float) ($row['comportamiento'] ?? 0);
            if ($valor > 0) {
                $suma += $valor;
                $total++;
            }
        }

        $correlativa = ($total > 0) ? (int) ceil($suma / $total) : 0;

        $escala = $this->query(
            "SELECT ec_equivalencia FROM sw_escala_comportamiento WHERE ec_correlativa = ?",
            [$correlativa],
            'i'
        )->first();

        $equivalencia = trim((string) ($escala['ec_equivalencia'] ?? ''));
        return (strtoupper($equivalencia) === 'S/N') ? '' : $equivalencia;
    }
}
