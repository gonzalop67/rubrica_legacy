<?php

namespace App\Models\Secretaria;

use App\Models\Model;

class PromocionModel extends Model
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

    public function obtenerEstudiantesPromocion(int $idParalelo, int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT e.id_estudiante, 
                    e.es_apellidos, 
                    e.es_nombres, 
                    p.es_retirado,
                    calcular_promedio_general(?, e.id_estudiante, ?) AS promedio_general,
                    es_promocionado(e.id_estudiante, ?, ?) AS aprobado
               FROM sw_estudiante e
              INNER JOIN sw_estudiante_periodo_lectivo p ON e.id_estudiante = p.id_estudiante
              WHERE p.id_periodo_lectivo = ?
                AND p.id_paralelo = ?
                AND p.activo = 1
              ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idPeriodoLectivo, $idParalelo, $idPeriodoLectivo, $idParalelo, $idPeriodoLectivo, $idParalelo],
            'iiiiii'
        )->get();
    }

    public function obtenerInstitucion(): ?array
    {
        return $this->query("SELECT * FROM sw_institucion WHERE id_institucion = 1 LIMIT 1")->first();
    }

    public function obtenerDatosCertificadoEstudiante(int $idEstudiante, int $idParalelo, int $idPeriodoLectivo): ?array
    {
        return $this->query(
            "SELECT e.es_apellidos, 
                    e.es_nombres, 
                    e.es_cedula, 
                    dg.dg_abreviatura,
                    ep.nro_matricula,
                    pl.pe_anio_inicio, 
                    pl.pe_anio_fin, 
                    pl.pe_fecha_inicio, 
                    pl.pe_fecha_fin,
                    c.id_curso,
                    c.cu_nombre, 
                    c.es_intensivo,
                    p.pa_nombre,
                    es.es_figura, 
                    es.es_nombre
               FROM sw_estudiante e
              INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
              INNER JOIN sw_def_genero dg ON dg.id_def_genero = e.id_def_genero
              INNER JOIN sw_periodo_lectivo pl ON pl.id_periodo_lectivo = ep.id_periodo_lectivo
              INNER JOIN sw_paralelo p ON p.id_paralelo = ep.id_paralelo
              INNER JOIN sw_curso c ON c.id_curso = p.id_curso
              INNER JOIN sw_especialidad es ON es.id_especialidad = c.id_especialidad
              WHERE ep.id_estudiante = ?
                AND ep.id_paralelo = ?
                AND ep.id_periodo_lectivo = ?
              LIMIT 1",
            [$idEstudiante, $idParalelo, $idPeriodoLectivo],
            'iii'
        )->first();
    }

    public function obtenerAsignaturasCertificado(int $idParalelo, int $idPeriodoLectivo, bool $soloCuantitativas = false): array
    {
        $filtroTipo = $soloCuantitativas ? "AND a.id_tipo_asignatura = 1" : "";

        return $this->query(
            "SELECT DISTINCT a.id_asignatura, 
                    a.id_tipo_asignatura,
                    a.as_nombre,
                    ar.ar_nombre,
                    ac.ac_orden
               FROM sw_asignatura_curso ac
              INNER JOIN sw_paralelo p ON ac.id_curso = p.id_curso
              INNER JOIN sw_asignatura a ON ac.id_asignatura = a.id_asignatura
              INNER JOIN sw_area ar ON ar.id_area = a.id_area
              WHERE ac.id_periodo_lectivo = ?
                AND p.id_paralelo = ?
                {$filtroTipo}
              ORDER BY ac.ac_orden ASC",
            [$idPeriodoLectivo, $idParalelo],
            'ii'
        )->get();
    }

    public function calcularPromedioFinalAsignatura(int $idPeriodoLectivo, int $idEstudiante, int $idParalelo, int $idAsignatura): float
    {
        $row = $this->query(
            "SELECT calcular_promedio_final(?, ?, ?, ?) AS promedio_final",
            [$idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura],
            'iiii'
        )->first();

        return (float) ($row['promedio_final'] ?? 0);
    }

    public function obtenerEquivalenciaRendimiento(int $idPeriodoLectivo, float $calificacion): string
    {
        $row = $this->query(
            "SELECT ec_cualitativa 
               FROM sw_escala_calificaciones 
              WHERE id_periodo_lectivo = ? 
                AND ? BETWEEN ec_nota_minima AND ec_nota_maxima 
              LIMIT 1",
            [$idPeriodoLectivo, $calificacion],
            'id'
        )->first();

        return $row['ec_cualitativa'] ?? '';
    }

    public function obtenerCalificacionCualitativaAnual(int $idPeriodoLectivo, int $idEstudiante, int $idParalelo, int $idAsignatura): array
    {
        $row = $this->query(
            "SELECT calc_prom_periodo_cualitativa(?, ?, ?, ?) AS promedio_final",
            [$idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura],
            'iiii'
        )->first();

        $notaCuantitativa = (int) ($row['promedio_final'] ?? 0);

        $escala = $this->query(
            "SELECT ref_cualitativa, equivalencia_subnivel 
               FROM sw_escala_referencial 
              WHERE nota_cuantitativa = ? 
              LIMIT 1",
            [$notaCuantitativa],
            'i'
        )->first();

        return [
            'ref_cualitativa'       => $escala['ref_cualitativa'] ?? '',
            'equivalencia_subnivel' => $escala['equivalencia_subnivel'] ?? '',
        ];
    }

    public function obtenerComportamientoCertificado(int $idPeriodoLectivo, int $idEstudiante, int $idParalelo): array
    {
        $periodos = $this->query(
            "SELECT id_periodo_evaluacion 
               FROM sw_periodo_evaluacion 
              WHERE id_periodo_lectivo = ? 
                AND id_tipo_periodo = 1",
            [$idPeriodoLectivo],
            'i'
        )->get();

        $asignaturas = $this->obtenerAsignaturasCertificado($idParalelo, $idPeriodoLectivo, true);
        $promedioAnual = 0;

        if (!empty($periodos) && !empty($asignaturas)) {
            $sumaPeriodos = 0;
            foreach ($periodos as $per) {
                $idPeriodoEval = (int) $per['id_periodo_evaluacion'];
                $sumaAsig      = 0;

                foreach ($asignaturas as $asig) {
                    $row = $this->query(
                        "SELECT calcular_comp_asignatura(?, ?, ?, ?) AS calificacion",
                        [$idPeriodoEval, $idEstudiante, $idParalelo, (int) $asig['id_asignatura']],
                        'iiii'
                    )->first();

                    $sumaAsig += (int) ceil((float) ($row['calificacion'] ?? 0));
                }

                $promedioComp  = (int) ceil($sumaAsig / count($asignaturas));
                $sumaPeriodos += $promedioComp;
            }

            $promedioAnual = (int) ceil($sumaPeriodos / count($periodos));
        }

        $escala = $this->query(
            "SELECT ec_equivalencia, ec_cualitativa, ec_relacion 
               FROM sw_escala_comportamiento 
              WHERE ec_correlativa = ? 
              LIMIT 1",
            [$promedioAnual],
            'i'
        )->first();

        return [
            'equivalencia' => $escala['ec_equivalencia'] ?? '',
            'cualitativa'  => $escala['ec_cualitativa'] ?? '',
            'relacion'     => $escala['ec_relacion'] ?? '',
        ];
    }

    public function obtenerCursoSuperior(int $idCursoInferior): string
    {
        $row = $this->query(
            "SELECT cs.cs_nombre 
               FROM sw_curso_superior cs
              INNER JOIN sw_asociar_curso_superior ac ON cs.id_curso_superior = ac.id_curso_superior
              WHERE ac.id_curso_inferior = ?
              LIMIT 1",
            [$idCursoInferior],
            'i'
        )->first();

        return $row['cs_nombre'] ?? '';
    }
}
