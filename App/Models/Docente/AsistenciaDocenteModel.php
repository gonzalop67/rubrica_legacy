<?php

namespace App\Models\Docente;

use App\Models\Model;

class AsistenciaDocenteModel extends Model
{
    public function obtenerHorariosDefinidos(int $idPeriodoLectivo): array
    {
        return $this->query(
            "SELECT id_horario_def, ho_titulo 
               FROM sw_horario_def 
              WHERE id_periodo_lectivo = ? 
              ORDER BY fecha_inicial DESC",
            [$idPeriodoLectivo],
            'i'
        )->get();
    }

    public function obtenerTodasLasAsignaturasPorFecha(int $idUsuario, int $diaSemana, string $fecha): array
    {
        return $this->query(
                        "SELECT c.id_horario_def,
                    hdef.ho_titulo AS horario_titulo,
                    c.id_paralelo, 
                    c.id_asignatura, 
                    c.id_horario_detalle,
                    a.as_nombre,
                    e.es_figura, 
                    p.pa_nombre AS paralelo_nombre,
                    cur.cu_nombre AS curso_nombre,
                    hd.nombre AS hora_nombre,
                    hd.hora_inicio,
                    hd.hora_fin
               FROM sw_horario_clases c
              INNER JOIN sw_horario_def hdef     ON c.id_horario_def = hdef.id_horario_def
              INNER JOIN sw_periodo_lectivo pl   ON hdef.id_periodo_lectivo = pl.id_periodo_lectivo
              INNER JOIN sw_asignatura a         ON c.id_asignatura = a.id_asignatura
              INNER JOIN sw_horario_detalles hd  ON c.id_horario_detalle = hd.id_horario_detalle 
               LEFT JOIN sw_paralelo p           ON c.id_paralelo = p.id_paralelo
               LEFT JOIN sw_curso cur            ON p.id_curso = cur.id_curso
               LEFT JOIN sw_especialidad e       ON e.id_especialidad = cur.id_especialidad 
              WHERE c.id_usuario = ? 
                AND pl.pe_estado = 'A'
                AND c.dia_semana = ?
                AND ? >= hdef.fecha_inicial
                AND (hdef.fecha_final IS NULL OR hdef.fecha_final = '0000-00-00' OR ? <= hdef.fecha_final)
              ORDER BY hd.hora_inicio ASC, hd.hora_fin ASC",
            [$idUsuario, $diaSemana, $fecha, $fecha],
            'iiss'
        )->get();
    }

    public function inicializarYListarNomina(
        int $idParalelo,
        int $idAsignatura,
        int $idHorarioDetalle,
        string $fecha,
        int $idHorarioDef,
        int $idPeriodoLectivo
    ): array {
        // 1. Verificar si ya existe registro de asistencia para ese bloque y fecha
        $check = $this->query(
            "SELECT COUNT(*) AS total 
               FROM sw_asistencia_estudiante 
              WHERE id_paralelo = ? 
                AND id_asignatura = ? 
                AND id_horario_detalle = ? 
                AND ae_fecha = ?",
            [$idParalelo, $idAsignatura, $idHorarioDetalle, $fecha],
            'iiis'
        )->first();

        // 2. Si es la primera vez que se abre este bloque hoy, pre-guardar a todos con estado 1 (Asiste)
        if ((int) ($check['total'] ?? 0) === 0) {
            $alumnos = $this->query(
                "SELECT id_estudiante 
                   FROM sw_estudiante_periodo_lectivo 
                  WHERE id_paralelo = ? 
                    AND id_periodo_lectivo = ? 
                    AND es_retirado = 'N' 
                    AND activo = 1",
                [$idParalelo, $idPeriodoLectivo],
                'ii'
            )->get();

            if (!empty($alumnos)) {
                $stmtInsert = $this->connection->prepare(
                    "INSERT INTO sw_asistencia_estudiante (
                        id_estudiante, id_horario_def, id_paralelo, id_asignatura, id_horario_detalle, ae_fecha, id_tipo_inasistencia
                     ) VALUES (?, ?, ?, ?, ?, ?, 1)
                     ON DUPLICATE KEY UPDATE id_tipo_inasistencia = id_tipo_inasistencia"
                );

                if (!$stmtInsert) {
                    throw new \mysqli_sql_exception('Error en preparación SQL: ' . $this->connection->error, $this->connection->errno);
                }

                $idEst = 0;
                $stmtInsert->bind_param('iiiiis', $idEst, $idHorarioDef, $idParalelo, $idAsignatura, $idHorarioDetalle, $fecha);

                foreach ($alumnos as $al) {
                    $idEst = (int) $al['id_estudiante'];
                    $stmtInsert->execute();
                }

                $stmtInsert->close();
            }
        }

        // 3. Consultar la nómina actualizada con su estado
        $nomina = $this->query(
            "SELECT e.id_estudiante, 
                    CONCAT(e.es_apellidos, ' ', e.es_nombres) AS apellidos_nombres,
                    IFNULL(a.id_tipo_inasistencia, 1) AS id_tipo_inasistencia
               FROM sw_estudiante_periodo_lectivo m
              INNER JOIN sw_estudiante e ON m.id_estudiante = e.id_estudiante
               LEFT JOIN sw_asistencia_estudiante a 
                      ON e.id_estudiante = a.id_estudiante 
                     AND a.id_asignatura = ?
                     AND a.id_horario_detalle = ?
                     AND a.ae_fecha = ?
              WHERE m.id_paralelo = ? 
                AND m.id_periodo_lectivo = ?
                AND m.es_retirado = 'N'
                AND m.activo = 1
              ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idAsignatura, $idHorarioDetalle, $fecha, $idParalelo, $idPeriodoLectivo],
            'iisii'
        )->get();

        // 4. Obtener los tipos de inasistencia
        $tipos = $this->query(
            "SELECT id_tipo_inasistencia, ti_nombre 
               FROM sw_tipo_inasistencia 
              ORDER BY id_tipo_inasistencia ASC"
        )->get();

        return [
            'nomina' => $nomina,
            'tipos'  => $tipos,
        ];
    }

    public function guardarAsistenciaIndividual(
        int $idEstudiante,
        int $idHorarioDef,
        int $idParalelo,
        int $idAsignatura,
        int $idHorarioDetalle,
        string $fecha,
        int $idTipoInasistencia
    ): bool {
        $stmt = $this->connection->prepare(
            "INSERT INTO sw_asistencia_estudiante (
                id_estudiante, id_horario_def, id_paralelo, id_asignatura, id_horario_detalle, ae_fecha, id_tipo_inasistencia
             ) VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id_tipo_inasistencia = VALUES(id_tipo_inasistencia)"
        );

        if (!$stmt) {
            throw new \mysqli_sql_exception('Error en preparación SQL: ' . $this->connection->error, $this->connection->errno);
        }

        $stmt->bind_param(
            'iiiiisi',
            $idEstudiante,
            $idHorarioDef,
            $idParalelo,
            $idAsignatura,
            $idHorarioDetalle,
            $fecha,
            $idTipoInasistencia
        );

        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    public function obtenerDatosReportePdf(
        int $idUsuario,
        int $idPeriodoLectivo,
        int $idParalelo,
        int $idAsignatura,
        int $idHorarioDetalle,
        string $fecha
    ): ?array {
        // 1. Datos de la institución para BasePdfReport
        $institucion = $this->query(
            "SELECT * FROM sw_institucion WHERE id_institucion = 1 LIMIT 1"
        )->first();

        // 2. Cabecera: docente, periodo lectivo, asignatura, curso/paralelo y bloque horario
        $cabecera = $this->query(
            "SELECT TRIM(CONCAT(COALESCE(u.us_titulo, ''), ' ', COALESCE(u.us_apellidos, ''), ' ', COALESCE(u.us_nombres, ''))) AS docente,
                    CONCAT(pl.pe_anio_inicio, ' - ', pl.pe_anio_fin) AS periodo_lectivo,
                    a.as_nombre AS asignatura,
                    CONCAT(c.cu_nombre, ' \"', p.pa_nombre, '\" - ', e.es_figura) AS paralelo_completo,
                    hd.nombre AS hora_nombre,
                    hd.hora_inicio,
                    hd.hora_fin
               FROM sw_usuario u
              INNER JOIN sw_periodo_lectivo pl ON pl.id_periodo_lectivo = ?
              INNER JOIN sw_paralelo p ON p.id_paralelo = ?
              INNER JOIN sw_curso c ON c.id_curso = p.id_curso
              INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
              INNER JOIN sw_asignatura a ON a.id_asignatura = ?
               LEFT JOIN sw_horario_detalles hd ON hd.id_horario_detalle = ?
              WHERE u.id_usuario = ?
              LIMIT 1",
            [$idPeriodoLectivo, $idParalelo, $idAsignatura, $idHorarioDetalle, $idUsuario],
            'iiiii'
        )->first();

        if (!$institucion || !$cabecera) {
            return null;
        }

        // 3. Tipos de inasistencia (para glosario y columnas dinámicas)
        $tipos = $this->query(
            "SELECT id_tipo_inasistencia, ti_sigla, ti_nombre 
               FROM sw_tipo_inasistencia 
              ORDER BY id_tipo_inasistencia ASC"
        )->get();

        // 4. Nómina de estudiantes con su estado de asistencia en una sola consulta
        $nomina = $this->query(
            "SELECT e.id_estudiante,
                    CONCAT(e.es_apellidos, ' ', e.es_nombres) AS nombre_completo,
                    IFNULL(a.id_tipo_inasistencia, 1) AS id_tipo_inasistencia
               FROM sw_estudiante_periodo_lectivo m
              INNER JOIN sw_estudiante e ON m.id_estudiante = e.id_estudiante
               LEFT JOIN sw_asistencia_estudiante a
                      ON a.id_estudiante = e.id_estudiante
                     AND a.id_paralelo = ?
                     AND a.id_asignatura = ?
                     AND a.id_horario_detalle = ?
                     AND a.ae_fecha = ?
              WHERE m.id_paralelo = ?
                AND m.id_periodo_lectivo = ?
                AND m.es_retirado = 'N'
                AND m.activo = 1
              ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idParalelo, $idAsignatura, $idHorarioDetalle, $fecha, $idParalelo, $idPeriodoLectivo],
            'iiisii'
        )->get();

        return [
            'institucion' => $institucion,
            'cabecera'    => $cabecera,
            'tipos'       => $tipos,
            'nomina'      => $nomina,
            'fecha'       => $fecha,
        ];
    }
}
