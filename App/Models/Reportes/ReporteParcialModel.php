<?php

namespace App\Models\Reportes;

use App\Models\Model;

class ReporteParcialModel extends Model
{
    public function obtenerParalelosEspecialidad(int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT p.id_paralelo, 
                    c.cu_nombre, 
                    p.pa_nombre, 
                    e.es_figura
               FROM sw_paralelo p
              INNER JOIN sw_curso c ON c.id_curso = p.id_curso
              INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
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

    public function obtenerAportesEvaluacion(int $idPeriodoEvaluacion): array
    {
        return $this->query(
            "SELECT id_aporte_evaluacion, ap_nombre
               FROM sw_aporte_evaluacion
              WHERE id_periodo_evaluacion = ?
                AND id_tipo_aporte = 1
              ORDER BY id_aporte_evaluacion ASC",
            [$idPeriodoEvaluacion],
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
            "SELECT pe_anio_inicio, pe_anio_fin, pe_fecha_inicio, pe_fecha_fin, pe_nota_aprobacion
               FROM sw_periodo_lectivo
              WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();
    }

    public function obtenerInfoParalelo(int $idParalelo): ?array
    {
        return $this->query(
            "SELECT p.id_curso, c.cu_nombre, p.pa_nombre, e.es_figura, j.jo_nombre
               FROM sw_paralelo p
              INNER JOIN sw_curso c ON c.id_curso = p.id_curso
              INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
              INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
              WHERE p.id_paralelo = ?",
            [$idParalelo],
            'i'
        )->first();
    }

    public function obtenerNombreAporte(int $idAporteEvaluacion): string
    {
        $row = $this->query(
            "SELECT ap_nombre FROM sw_aporte_evaluacion WHERE id_aporte_evaluacion = ?",
            [$idAporteEvaluacion],
            'i'
        )->first();

        return $row['ap_nombre'] ?? '';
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

    public function obtenerEstudiantesActivos(int $idParalelo, int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT e.id_estudiante, e.es_apellidos, e.es_nombres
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
    }

    public function calcularPromedioAporte(int $idAporte, int $idEstudiante, int $idParalelo, int $idAsignatura): float
    {
        $row = $this->query(
            "SELECT calcular_promedio_aporte(?, ?, ?, ?) AS promedio",
            [$idAporte, $idEstudiante, $idParalelo, $idAsignatura],
            'iiii'
        )->first();

        return (float) ($row['promedio'] ?? 0);
    }

    public function obtenerCalificacionCualitativa(int $idAporte, int $idEstudiante, int $idParalelo, int $idAsignatura): string
    {
        $row = $this->query(
            "SELECT rc_calificacion
               FROM sw_rubrica_cualitativa
              WHERE id_aporte_evaluacion = ?
                AND id_estudiante = ?
                AND id_paralelo = ?
                AND id_asignatura = ?
              LIMIT 1",
            [$idAporte, $idEstudiante, $idParalelo, $idAsignatura],
            'iiii'
        )->first();

        return $row['rc_calificacion'] ?? ' ';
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
