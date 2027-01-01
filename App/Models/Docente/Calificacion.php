<?php

namespace App\Models\Docente;

use App\Models\Model;

class Calificacion extends Model
{
    protected string $table = 'sw_rubrica_estudiante';
    protected string $primaryKey = 'id_rubrica_estudiante';
    protected bool $useSoftDeletes = false;

    /**
     * Obtiene si la institución permite copiar y pegar calificaciones.
     */
    public function obtenerEstadoCopiarPegar(): int
    {
        $row = $this->query("SELECT in_copiar_y_pegar FROM sw_institucion WHERE id_institucion = 1 LIMIT 1")->first();
        return (int) ($row['in_copiar_y_pegar'] ?? 0);
    }

    /**
     * Obtiene los paralelos y asignaturas agrupados para el docente en el período lectivo activo.
     */
    public function obtenerParalelosYAsignaturasDocente(int $idUsuario, int $idPeriodoLectivo): array
    {
        $sql = "SELECT d.id_paralelo,
                       c.cu_nombre, 
                       pa.pa_nombre, 
                       e.es_figura,
                       a.id_asignatura,
                       a.as_nombre AS nombre_asignatura,
                       a.id_tipo_asignatura AS tipo_asignatura
                  FROM sw_distributivo d
            INNER JOIN sw_paralelo pa ON d.id_paralelo = pa.id_paralelo
            INNER JOIN sw_curso c ON pa.id_curso = c.id_curso
            INNER JOIN sw_especialidad e ON c.id_especialidad = e.id_especialidad
            INNER JOIN sw_asignatura a ON d.id_asignatura = a.id_asignatura
                 WHERE d.id_usuario = ?
                   AND d.id_periodo_lectivo = ?
              ORDER BY c.id_curso ASC, pa.pa_orden ASC, a.as_nombre ASC";

        $rows = $this->query($sql, [$idUsuario, $idPeriodoLectivo], 'ii')->get();
        if (empty($rows)) {
            return [];
        }

        $agrupados = [];
        foreach ($rows as $row) {
            $idParalelo = (int) $row['id_paralelo'];
            if (!isset($agrupados[$idParalelo])) {
                $agrupados[$idParalelo] = [
                    'id_paralelo'     => $idParalelo,
                    'nombre_paralelo' => $row['cu_nombre'] . ' ' . $row['pa_nombre'] . ' - ' . $row['es_figura'],
                    'asignaturas'     => []
                ];
            }

            $agrupados[$idParalelo]['asignaturas'][] = [
                'id_asignatura'     => (int) $row['id_asignatura'],
                'nombre_asignatura' => $row['nombre_asignatura'],
                'tipo_asignatura'   => (int) $row['tipo_asignatura']
            ];
        }

        return array_values($agrupados);
    }

    /**
     * Verifica si el período lectivo trabaja con insumos propios por paralelo/asignatura.
     */
    public function usaInsumosPorAsignatura(int $idPeriodoLectivo): bool
    {
        $row = $this->query(
            "SELECT pe_insumos_por_asignatura FROM sw_periodo_lectivo WHERE id_periodo_lectivo = ? LIMIT 1",
            [$idPeriodoLectivo],
            'i'
        )->first();

        return (int) ($row['pe_insumos_por_asignatura'] ?? 0) === 1;
    }

    /**
     * Obtiene metadatos institucionales, curso, paralelo, asignatura y docente para reportes.
     */
    public function obtenerMetadatosSabana(int $idParalelo, int $idAsignatura, int $idUsuario): array
    {
        $inst = $this->query("SELECT in_nombre, in_direccion, in_logo FROM sw_institucion LIMIT 1")->first() ?? [];

        $info = $this->query(
            "SELECT c.cu_nombre, p.pa_nombre, e.es_figura, j.jo_nombre, pl.pe_anio_inicio, pl.pe_anio_fin 
               FROM sw_paralelo p 
         INNER JOIN sw_curso c ON p.id_curso = c.id_curso 
         INNER JOIN sw_especialidad e ON c.id_especialidad = e.id_especialidad 
         INNER JOIN sw_jornada j ON p.id_jornada = j.id_jornada 
         INNER JOIN sw_periodo_lectivo pl ON p.id_periodo_lectivo = pl.id_periodo_lectivo 
              WHERE p.id_paralelo = ?",
            [$idParalelo],
            'i'
        )->first() ?? [];

        $asig = $this->query(
            "SELECT as_nombre, id_tipo_asignatura FROM sw_asignatura WHERE id_asignatura = ?",
            [$idAsignatura],
            'i'
        )->first() ?? [];

        $doc = $this->query(
            "SELECT us_titulo, us_nombres, us_apellidos FROM sw_usuario WHERE id_usuario = ?",
            [$idUsuario],
            'i'
        )->first() ?? [];

        return [
            'institucion' => $inst,
            'paralelo'    => $info,
            'asignatura'  => $asig,
            'docente'     => trim(($doc['us_titulo'] ?? '') . ' ' . ($doc['us_apellidos'] ?? '') . ' ' . ($doc['us_nombres'] ?? ''))
        ];
    }

    /**
     * Construye la estructura jerárquica (Periodos -> Aportes -> Insumos) para cuantitativa o cualitativa.
     */
    public function obtenerEstructuraAcademica(int $idPeriodoLectivo, int $idParalelo, int $idAsignatura, int $idTipoAsignatura, bool $insumosPorAsignatura): array
    {
        date_default_timezone_set('America/Guayaquil');
        $hoy = date('Y-m-d');

        // 1. Cerrar automáticamente en BD los aportes abiertos cuya fecha de cierre ya venció
        $this->query(
            "UPDATE sw_aporte_paralelo_cierre apc
         INNER JOIN sw_aporte_evaluacion a ON a.id_aporte_evaluacion = apc.id_aporte_evaluacion
         INNER JOIN sw_periodo_evaluacion pe ON pe.id_periodo_evaluacion = a.id_periodo_evaluacion
                SET apc.ap_estado = 'C'
              WHERE pe.id_periodo_lectivo = ?
                AND apc.id_paralelo = ?
                AND apc.ap_estado = 'A'
                AND DATE(apc.ap_fecha_cierre) < ?",
            [$idPeriodoLectivo, $idParalelo, $hoy],
            'iis'
        );

        $esCualitativa = ($idTipoAsignatura !== 1);
        $estructura = [];

        $periodos = $this->query(
            "SELECT id_periodo_evaluacion, pe_nombre, pe_ponderacion 
               FROM sw_periodo_evaluacion 
              WHERE id_periodo_lectivo = ? AND id_tipo_periodo IN (1, 7) 
           ORDER BY pe_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        foreach ($periodos as $p) {
            $idPe = (int) $p['id_periodo_evaluacion'];
            $condTipo = $esCualitativa ? "AND a.id_tipo_aporte = 1" : "";

            $aportesRows = $this->query(
                "SELECT a.id_aporte_evaluacion, a.ap_nombre, a.id_tipo_aporte, a.ap_ponderacion,
                        IFNULL(apc.ap_estado, a.ap_estado) AS estado_cierre
                   FROM sw_aporte_evaluacion a
              LEFT JOIN sw_aporte_paralelo_cierre apc 
                     ON apc.id_aporte_evaluacion = a.id_aporte_evaluacion AND apc.id_paralelo = ?
                  WHERE a.id_periodo_evaluacion = ? {$condTipo}
               ORDER BY a.ap_orden ASC",
                [$idParalelo, $idPe],
                'ii'
            )->get();

            $aportes = [];
            foreach ($aportesRows as $a) {
                $idAp = (int) $a['id_aporte_evaluacion'];
                $tipoAp = (int) $a['id_tipo_aporte'];

                if ($esCualitativa) {
                    $insumosRows = $this->query(
                        "SELECT id_rubrica_evaluacion AS id, ru_nombre AS nombre, ru_abreviatura AS abreviatura, ru_ponderacion AS ponderacion
                           FROM sw_rubrica_evaluacion
                          WHERE id_aporte_evaluacion = ? AND id_tipo_asignatura = ?
                       ORDER BY id_rubrica_evaluacion ASC",
                        [$idAp, $idTipoAsignatura],
                        'ii'
                    )->get();
                } else {
                    if ($insumosPorAsignatura && $tipoAp === 1) {
                        $insumosRows = $this->query(
                            "SELECT id_rubrica_evaluacion AS id, ru_nombre AS nombre, ru_abreviatura AS abreviatura, ru_ponderacion AS ponderacion
                               FROM sw_rubrica_evaluacion
                              WHERE id_aporte_evaluacion = ? AND id_paralelo = ? AND id_asignatura = ?
                           ORDER BY id_rubrica_evaluacion ASC",
                            [$idAp, $idParalelo, $idAsignatura],
                            'iii'
                        )->get();
                    } else {
                        $insumosRows = $this->query(
                            "SELECT id_rubrica_evaluacion AS id, ru_nombre AS nombre, ru_abreviatura AS abreviatura, ru_ponderacion AS ponderacion
                               FROM sw_rubrica_evaluacion
                              WHERE id_aporte_evaluacion = ? AND id_tipo_asignatura = 1 AND id_asignatura IS NULL AND id_paralelo IS NULL
                           ORDER BY id_rubrica_evaluacion ASC",
                            [$idAp],
                            'i'
                        )->get();
                    }
                }

                if (!empty($insumosRows)) {
                    $aportes[] = [
                        'id'          => $idAp,
                        'nombre'      => $a['ap_nombre'],
                        'tipo'        => $tipoAp,
                        'ponderacion' => (float) $a['ap_ponderacion'],
                        'estado'      => $a['estado_cierre'],
                        'insumos'     => $insumosRows
                    ];
                }
            }

            if (!empty($aportes)) {
                $estructura[] = [
                    'id'          => $idPe,
                    'nombre'      => $p['pe_nombre'],
                    'ponderacion' => (float) $p['pe_ponderacion'],
                    'aportes'     => $aportes
                ];
            }
        }

        return $estructura;
    }

    /**
     * Obtiene estudiantes matriculados activos y precarga sus calificaciones en caché.
     */
    /**
     * Obtiene estudiantes matriculados activos y precarga sus calificaciones, comportamiento y autorizaciones en caché.
     */
    public function obtenerEstudiantesYNotas(int $idParalelo, int $idAsignatura, int $idTipoAsignatura): array
    {
        $estudiantes = $this->query(
            "SELECT e.id_estudiante, 
                    CONCAT(e.es_apellidos, ' ', e.es_nombres) AS nombre_completo, 
                    ep.es_retirado
               FROM sw_estudiante e
         INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
              WHERE ep.id_paralelo = ? AND ep.activo = 1
           ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idParalelo],
            'i'
        )->get();

        $cacheNotas = [];
        if ($idTipoAsignatura !== 1) {
            $notas = $this->query(
                "SELECT id_estudiante, id_rubrica_personalizada, rc_calificacion 
                   FROM sw_rubrica_cualitativa 
                  WHERE id_paralelo = ? AND id_asignatura = ?",
                [$idParalelo, $idAsignatura],
                'ii'
            )->get();

            foreach ($notas as $n) {
                $cacheNotas[(int)$n['id_estudiante']][(int)$n['id_rubrica_personalizada']] = $n['rc_calificacion'];
            }
        } else {
            $notas = $this->query(
                "SELECT id_estudiante, id_rubrica_personalizada, re_calificacion 
                   FROM sw_rubrica_estudiante 
                  WHERE id_paralelo = ? AND id_asignatura = ?",
                [$idParalelo, $idAsignatura],
                'ii'
            )->get();

            foreach ($notas as $n) {
                $cacheNotas[(int)$n['id_estudiante']][(int)$n['id_rubrica_personalizada']] = $n['re_calificacion'];
            }
        }

        // Precargar comportamiento si aplica
        $cacheComportamiento = [];
        $compRows = $this->query(
            "SELECT id_estudiante, id_aporte_evaluacion, co_cualitativa 
               FROM sw_calificacion_comportamiento 
              WHERE id_paralelo = ? AND id_asignatura = ?",
            [$idParalelo, $idAsignatura],
            'ii'
        )->get();

        foreach ($compRows as $c) {
            $cacheComportamiento[(int)$c['id_estudiante']][(int)$c['id_aporte_evaluacion']] = $c['co_cualitativa'];
        }

        // Precargar autorizaciones extraordinarias concedidas por la Autoridad para este paralelo
        $cacheAutorizaciones = [];
        $authRows = $this->query(
            "SELECT id_estudiante, id_aporte_evaluacion 
               FROM sw_autorizacion 
              WHERE id_paralelo = ?",
            [$idParalelo],
            'i'
        )->get();

        foreach ($authRows as $au) {
            $cacheAutorizaciones[(int)$au['id_estudiante']][(int)$au['id_aporte_evaluacion']] = true;
        }

        return [
            'estudiantes'    => $estudiantes,
            'notas'          => $cacheNotas,
            'comportamiento' => $cacheComportamiento,
            'autorizaciones' => $cacheAutorizaciones
        ];
    }

    /**
     * Obtiene el ID de rúbrica del examen supletorio del período lectivo.
     */
    public function obtenerIdRubricaSupletorio(int $idPeriodoLectivo): int
    {
        $row = $this->query(
            "SELECT r.id_rubrica_evaluacion 
               FROM sw_rubrica_evaluacion r 
         INNER JOIN sw_aporte_evaluacion a ON r.id_aporte_evaluacion = a.id_aporte_evaluacion 
         INNER JOIN sw_periodo_evaluacion p ON a.id_periodo_evaluacion = p.id_periodo_evaluacion 
              WHERE p.id_periodo_lectivo = ? AND a.id_tipo_aporte = 3 AND r.id_asignatura IS NULL AND r.id_paralelo IS NULL 
              LIMIT 1",
            [$idPeriodoLectivo],
            'i'
        )->first();

        return (int) ($row['id_rubrica_evaluacion'] ?? 0);
    }

    /**
     * Guarda o elimina una calificación individual (académica cuantitativa, cualitativa o comportamiento).
     */
    public function guardarNotaIndividual(array $data): string
    {
        $idEstudiante     = (int) ($data['id_estudiante'] ?? 0);
        $idRubrica        = (int) ($data['id_rubrica'] ?? 0);
        $idAsignatura     = (int) ($data['id_asignatura'] ?? 0);
        $idParalelo       = (int) ($data['id_paralelo'] ?? 0);
        $idAporte         = (int) ($data['id_aporte'] ?? 0);
        $idTipoAsignatura = (int) ($data['id_tipo_asignatura'] ?? 1);
        $tipoNota         = trim($data['tipo_nota'] ?? 'academica');
        $calificacionRaw  = trim((string) ($data['calificacion'] ?? ''));

        if ($tipoNota === 'comportamiento') {
            if ($calificacionRaw === '' || $calificacionRaw === '-') {
                $this->query(
                    "DELETE FROM sw_calificacion_comportamiento 
                      WHERE id_estudiante = ? AND id_paralelo = ? AND id_asignatura = ? AND id_aporte_evaluacion = ?",
                    [$idEstudiante, $idParalelo, $idAsignatura, $idAporte],
                    'iiii'
                );
                return "Nota de comportamiento removida.";
            }

            $letra = strtoupper($calificacionRaw);
            $mapaEscala = ['S' => 5, 'F' => 4, 'O' => 3, 'M' => 2, 'N' => 1];
            if (!isset($mapaEscala[$letra])) {
                throw new \Exception("Letra de comportamiento '{$letra}' no válida en la escala institucional.");
            }

            $correlativa = $mapaEscala[$letra];
            $this->query(
                "INSERT INTO sw_calificacion_comportamiento 
                             (id_paralelo, id_estudiante, id_aporte_evaluacion, id_asignatura, co_calificacion, co_cualitativa) 
                      VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE co_calificacion = VALUES(co_calificacion), co_cualitativa = VALUES(co_cualitativa)",
                [$idParalelo, $idEstudiante, $idAporte, $idAsignatura, $correlativa, $letra],
                'iiiiis'
            );
            return "Nota de comportamiento [{$letra}] guardada correctamente.";
        }

        // Camino Académico Cuantitativo
        if ($idTipoAsignatura === 1) {
            if ($calificacionRaw === '' || $calificacionRaw === '-') {
                $this->query(
                    "DELETE FROM sw_rubrica_estudiante 
                      WHERE id_estudiante = ? AND id_rubrica_personalizada = ? AND id_paralelo = ? AND id_asignatura = ?",
                    [$idEstudiante, $idRubrica, $idParalelo, $idAsignatura],
                    'iiii'
                );
                return "Calificación numérica removida.";
            }

            $notaNum = (float) $calificacionRaw;
            if ($notaNum < 0 || $notaNum > 10) {
                throw new \Exception("La calificación está fuera del rango permitido (0 - 10).");
            }

            $this->query(
                "INSERT INTO sw_rubrica_estudiante 
                             (id_estudiante, id_paralelo, id_asignatura, id_rubrica_personalizada, re_calificacion, fecha_registro) 
                      VALUES (?, ?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE re_calificacion = VALUES(re_calificacion), fecha_registro = NOW()",
                [$idEstudiante, $idParalelo, $idAsignatura, $idRubrica, $notaNum],
                'iiiid'
            );
            return "Calificación numérica guardada con éxito.";
        }

        // Camino Académico Cualitativo
        if ($calificacionRaw === '' || $calificacionRaw === '-') {
            $this->query(
                "DELETE FROM sw_rubrica_cualitativa 
                  WHERE id_estudiante = ? AND id_rubrica_personalizada = ? AND id_asignatura = ? AND id_aporte_evaluacion = ?",
                [$idEstudiante, $idRubrica, $idAsignatura, $idAporte],
                'iiii'
            );
            return "Calificación cualitativa removida.";
        }

        $letra = strtoupper($calificacionRaw);
        $this->query(
            "INSERT INTO sw_rubrica_cualitativa 
                         (id_estudiante, id_paralelo, id_aporte_evaluacion, id_asignatura, id_rubrica_personalizada, rc_calificacion, fecha_registro) 
                  VALUES (?, ?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE rc_calificacion = VALUES(rc_calificacion), fecha_registro = NOW()",
            [$idEstudiante, $idParalelo, $idAporte, $idAsignatura, $idRubrica, $letra],
            'iiiiis'
        );
        return "Calificación cualitativa guardada con éxito.";
    }

    /**
     * Procesa un lote de calificaciones modificadas (soporta cuantitativas y cualitativas).
     */
    public function guardarLoteNotas(int $idParalelo, int $idAsignatura, array $lote): array
    {
        $asig = $this->query("SELECT id_tipo_asignatura FROM sw_asignatura WHERE id_asignatura = ?", [$idAsignatura], 'i')->first();
        $idTipoAsignatura = (int) ($asig['id_tipo_asignatura'] ?? 1);

        $guardados = 0;
        $eliminados = 0;

        $this->beginTransaction();
        try {
            foreach ($lote as $item) {
                $val = trim((string) ($item['calificacion'] ?? ''));
                $this->guardarNotaIndividual([
                    'id_estudiante'      => (int) ($item['id_estudiante'] ?? 0),
                    'id_rubrica'         => (int) ($item['id_rubrica'] ?? 0),
                    'id_aporte'          => (int) ($item['id_aporte'] ?? 0),
                    'id_paralelo'        => $idParalelo,
                    'id_asignatura'      => $idAsignatura,
                    'id_tipo_asignatura' => $idTipoAsignatura,
                    'tipo_nota'          => 'academica',
                    'calificacion'       => $val
                ]);

                if ($val === '' || $val === '-') {
                    $eliminados++;
                } else {
                    $guardados++;
                }
            }

            $this->commit();
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }

        return ['guardados' => $guardados, 'eliminados' => $eliminados];
    }
}
