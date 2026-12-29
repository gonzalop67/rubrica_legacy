<?php

namespace App\Models\Reportes;

use App\Models\Model;

class ReporteSubperiodoModel extends Model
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

    public function obtenerPeriodosPrincipales(int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT id_periodo_evaluacion, pe_nombre
               FROM sw_periodo_evaluacion
              WHERE id_periodo_lectivo = ?
                AND id_tipo_periodo = 1
              ORDER BY id_periodo_evaluacion ASC",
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
                    pl.pe_fecha_inicio, 
                    pl.pe_fecha_fin,
                    LOWER(qc.nombre) AS quien_inserta_comp
               FROM sw_periodo_lectivo pl
              INNER JOIN sw_quien_inserta_comp qc ON qc.id = pl.quien_inserta_comp_id
              WHERE pl.id_periodo_lectivo = ?",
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

    public function obtenerNombrePeriodoEvaluacion(int $idPeriodoEvaluacion): string
    {
        $row = $this->query(
            "SELECT pe_nombre FROM sw_periodo_evaluacion WHERE id_periodo_evaluacion = ?",
            [$idPeriodoEvaluacion],
            'i'
        )->first();

        return $row['pe_nombre'] ?? '';
    }

    public function obtenerAsignaturasParalelo(int $idParalelo, int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT a.id_asignatura, 
                    a.id_tipo_asignatura, 
                    a.as_nombre
               FROM sw_asignatura_curso ac
              INNER JOIN sw_paralelo p ON ac.id_curso = p.id_curso
              INNER JOIN sw_asignatura a ON ac.id_asignatura = a.id_asignatura
              WHERE p.id_paralelo = ?
                AND ac.id_periodo_lectivo = ?
              ORDER BY ac.ac_orden ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();
    }

    public function obtenerEstudiantesParalelo(int $idParalelo, int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT e.id_estudiante, 
                    e.es_apellidos, 
                    e.es_nombres,
                    ep.es_retirado, 
                    dg.dg_abreviatura
               FROM sw_estudiante e
              INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
              INNER JOIN sw_def_genero dg ON dg.id_def_genero = e.id_def_genero
              WHERE ep.activo = 1
                AND ep.id_paralelo = ?
                AND ep.id_periodo_lectivo = ?
              ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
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

    public function obtenerCalificacionCualitativaSubperiodo(int $idPeriodoEvaluacion, int $idEstudiante, int $idParalelo, int $idAsignatura): string
    {
        $row = $this->query(
            "SELECT calc_prom_subperiodo_cualitativa(?, ?, ?, ?) AS promedio_sub_periodo",
            [$idPeriodoEvaluacion, $idEstudiante, $idParalelo, $idAsignatura],
            'iiii'
        )->first();

        $notaCuantitativa = (int) ($row['promedio_sub_periodo'] ?? 0);

        $escala = $this->query(
            "SELECT ref_cualitativa FROM sw_escala_referencial WHERE nota_cuantitativa = ?",
            [$notaCuantitativa],
            'i'
        )->first();

        return $escala['ref_cualitativa'] ?? '';
    }

    public function obtenerComportamientoSubperiodo(int $idPeriodoEvaluacion, int $idEstudiante, int $idParalelo, string $quienInserta): string
    {
        if ($quienInserta === 'docente') {
            $row = $this->query(
                "SELECT calcular_comp_sub_periodo(?, ?, ?) AS comportamiento",
                [$idPeriodoEvaluacion, $idEstudiante, $idParalelo],
                'iii'
            )->first();
        } else {
            $row = $this->query(
                "SELECT calcular_comp_tutor(?, ?, ?) AS comportamiento",
                [$idPeriodoEvaluacion, $idEstudiante, $idParalelo],
                'iii'
            )->first();
        }

        $correlativa = (int) ceil((float) ($row['comportamiento'] ?? 0));

        $escala = $this->query(
            "SELECT ec_equivalencia FROM sw_escala_comportamiento WHERE ec_correlativa = ?",
            [$correlativa],
            'i'
        )->first();

        $equivalencia = $escala['ec_equivalencia'] ?? '';
        return ($equivalencia === 'S/N') ? '' : $equivalencia;
    }

    public function obtenerDocentesParalelo(int $idPeriodoLectivo, int $idCurso, int $idParalelo): array
    {
        return $this->query(
            "SELECT pe.titulo AS us_titulo, 
                    CONCAT_WS(' ', pe.primer_apellido, pe.segundo_apellido) AS us_apellidos, 
                    CONCAT_WS(' ', pe.primer_nombre, pe.segundo_nombre) AS us_nombres, 
                    a.as_nombre
               FROM sw_distributivo di
              INNER JOIN sw_asignatura_curso ac ON ac.id_asignatura = di.id_asignatura
              INNER JOIN sw_usuario u ON u.id_usuario = di.id_usuario
              INNER JOIN sw_persona pe ON pe.id_persona = u.persona_id
              INNER JOIN sw_asignatura a ON a.id_asignatura = di.id_asignatura
              WHERE ac.id_periodo_lectivo = ?
                AND ac.id_curso = ?
                AND di.id_paralelo = ?
              ORDER BY ac.ac_orden ASC",
            [$idPeriodoLectivo, $idCurso, $idParalelo],
            'iii'
        )->get();
    }
}
