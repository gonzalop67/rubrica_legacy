<?php

namespace App\Models\Docente;

use App\Models\Model;

class HorarioDocenteModel extends Model
{
    /**
     * Obtiene los títulos únicos de horarios pertenecientes a períodos lectivos vigentes (pe_estado = 'A').
     */
    public function obtenerHorariosVigentes(): array
    {
        return $this->query(
            "SELECT TRIM(h.ho_titulo) AS ho_titulo,
                    MIN(h.fecha_inicial) AS fecha_ref
               FROM sw_horario_def h
              INNER JOIN sw_periodo_lectivo p ON p.id_periodo_lectivo = h.id_periodo_lectivo
              WHERE p.pe_estado = 'A'
              GROUP BY TRIM(h.ho_titulo)
              ORDER BY fecha_ref DESC, ho_titulo ASC"
        )->get();
    }

    /**
     * Construye una sola tabla con todas las horas clase del docente para el horario elegido
     * a través de todos los períodos lectivos vigentes asociados.
     */
    public function obtenerMatrizHorarioUnificado(int $idUsuario, string $tituloHorario): array
    {
        $tituloLimpio = trim($tituloHorario);
        if ($idUsuario <= 0 || $tituloLimpio === '') {
            return [
                'dias'    => [],
                'bloques' => [],
            ];
        }

        $sql = "SELECT c.dia_semana,
                       hd.id_horario_detalle,
                       hd.nombre AS hora_nombre,
                       hd.hora_inicio,
                       hd.hora_fin,
                       CONCAT(pl.pe_anio_inicio, ' - ', pl.pe_anio_fin) AS periodo_lectivo,
                       a.as_nombre AS asignatura,
                       cur.cu_nombre AS curso,
                       p.pa_nombre AS paralelo,
                       e.es_figura AS especialidad
                  FROM sw_horario_clases c
                 INNER JOIN sw_horario_def hdef     ON c.id_horario_def = hdef.id_horario_def
                 INNER JOIN sw_periodo_lectivo pl   ON hdef.id_periodo_lectivo = pl.id_periodo_lectivo
                 INNER JOIN sw_horario_detalles hd  ON c.id_horario_detalle = hd.id_horario_detalle
                 INNER JOIN sw_asignatura a         ON c.id_asignatura = a.id_asignatura
                  LEFT JOIN sw_paralelo p           ON c.id_paralelo = p.id_paralelo
                  LEFT JOIN sw_curso cur            ON p.id_curso = cur.id_curso
                  LEFT JOIN sw_especialidad e       ON cur.id_especialidad = e.id_especialidad
                 WHERE c.id_usuario = ?
                   AND pl.pe_estado = 'A'
                   AND TRIM(hdef.ho_titulo) = ?
                 ORDER BY hd.hora_inicio ASC, hd.hora_fin ASC, c.dia_semana ASC";

        $clases = $this->query($sql, [$idUsuario, $tituloLimpio], 'is')->get();

        $diasBase = [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            7 => 'Domingo',
        ];

        $tieneFinSemana = false;
        foreach ($clases as $row) {
            if ((int) $row['dia_semana'] >= 6) {
                $tieneFinSemana = true;
                break;
            }
        }

        $limiteDia = $tieneFinSemana ? 7 : 5;
        $dias = [];
        for ($d = 1; $d <= $limiteDia; $d++) {
            $dias[] = ['id' => $d, 'nombre' => $diasBase[$d]];
        }

        $bloquesMap = [];
        foreach ($clases as $row) {
            $inicio = substr((string) $row['hora_inicio'], 0, 5);
            $fin    = substr((string) $row['hora_fin'], 0, 5);
            $clave  = $inicio . '-' . $fin . '|' . $row['hora_nombre'];

            if (!isset($bloquesMap[$clave])) {
                $celdasVacias = [];
                for ($d = 1; $d <= $limiteDia; $d++) {
                    $celdasVacias[$d] = [];
                }

                $bloquesMap[$clave] = [
                    'hora_nombre' => $row['hora_nombre'],
                    'rango'       => "{$inicio} - {$fin}",
                    'celdas'      => $celdasVacias,
                ];
            }

            $dia = (int) $row['dia_semana'];
            if (isset($bloquesMap[$clave]['celdas'][$dia])) {
                $bloquesMap[$clave]['celdas'][$dia][] = [
                    'asignatura'   => $row['asignatura'],
                    'curso'        => trim(($row['curso'] ?? '') . ' "' . ($row['paralelo'] ?? '') . '"'),
                    'especialidad' => $row['especialidad'] ?? '',
                    'periodo'      => $row['periodo_lectivo'] ?? '',
                ];
            }
        }

        return [
            'dias'    => $dias,
            'bloques' => array_values($bloquesMap),
        ];
    }
}
