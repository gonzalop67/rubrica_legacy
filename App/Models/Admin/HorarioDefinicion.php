<?php

namespace App\Models\Admin;

use App\Models\Model;

class HorarioDefinicion extends Model
{
    protected string $table = 'sw_horario_def';
    protected string $primaryKey = 'id_horario_def';
    protected bool $useSoftDeletes = false;

    /**
     * Obtiene los períodos lectivos vigentes (ACTUAL) agrupados por subnivel/oferta educativa.
     */
    public function obtenerPeriodosLectivosVigentes(): array
    {
        $sql = "SELECT p.id_periodo_lectivo,
                       p.pe_fecha_inicio,
                       p.pe_fecha_fin,
                       pe.pe_descripcion,
                       COALESCE(s.nombre, o.nombre, 'General') AS grupo_nombre
                  FROM sw_periodo_lectivo p
            INNER JOIN sw_periodo_estado pe ON pe.id_periodo_estado = p.id_periodo_estado
             LEFT JOIN sw_sub_nivel_educacion s ON s.id = p.subnivel_id
             LEFT JOIN sw_ofertas_educativas o ON o.id = p.oferta_educativa_id
                 WHERE pe.pe_descripcion = 'ACTUAL'
              ORDER BY s.orden ASC, p.pe_fecha_inicio DESC";

        $rows = $this->query($sql)->get();
        $meses = [0, 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

        $resultado = [];
        foreach ($rows as $r) {
            $fi = explode('-', $r['pe_fecha_inicio']);
            $ff = explode('-', $r['pe_fecha_fin']);
            $etiqueta = $r['grupo_nombre'] . ' - '
                . ($meses[(int)($fi[1] ?? 0)] ?? '') . ' ' . ($fi[0] ?? '') . ' - '
                . ($meses[(int)($ff[1] ?? 0)] ?? '') . ' ' . ($ff[0] ?? '')
                . ' [' . $r['pe_descripcion'] . ']';

            $resultado[] = [
                'id_periodo_lectivo' => (int) $r['id_periodo_lectivo'],
                'etiqueta'           => $etiqueta
            ];
        }

        return $resultado;
    }

    /**
     * Lista paginada de definiciones de horario de un período lectivo.
     */
    public function paginarPorPeriodo(int $idPeriodoLectivo, int $pagina = 1, int $porPagina = 5): array
    {
        $pagina = max(1, $pagina);
        $countRow = $this->query(
            "SELECT COUNT(*) AS total FROM sw_horario_def WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();

        $totalRegistros = (int) ($countRow['total'] ?? 0);
        $totalPaginas   = max(1, (int) ceil($totalRegistros / $porPagina));
        $offset         = ($pagina - 1) * $porPagina;

        $items = $this->query(
            "SELECT id_horario_def, ho_titulo, fecha_creacion, fecha_inicial, fecha_final, estado 
               FROM sw_horario_def 
              WHERE id_periodo_lectivo = ? 
           ORDER BY fecha_inicial DESC 
              LIMIT ?, ?",
            [$idPeriodoLectivo, $offset, $porPagina],
            'iii'
        )->get();

        return [
            'items'           => $items,
            'pagina_actual'   => $pagina,
            'total_paginas'   => $totalPaginas,
            'total_registros' => $totalRegistros,
            'offset'          => $offset
        ];
    }

    /**
     * Obtiene la cabecera de una definición de horario y sus bloques de horas ordenados.
     */
    public function obtenerConDetalles(int $idHorarioDef): ?array
    {
        $maestro = $this->query(
            "SELECT * FROM sw_horario_def WHERE id_horario_def = ? LIMIT 1",
            [$idHorarioDef],
            'i'
        )->first();

        if (!$maestro) {
            return null;
        }

        $detalles = $this->query(
            "SELECT nombre, hora_inicio, hora_fin 
               FROM sw_horario_detalles 
              WHERE id_horario_def = ? 
           ORDER BY hora_inicio ASC",
            [$idHorarioDef],
            'i'
        )->get();

        $maestro['detalles'] = $detalles;
        return $maestro;
    }

    /**
     * Crea una definición de horario y sus bloques de horas en una transacción.
     */
    public function crearConDetalles(array $cabecera, array $nombres, array $inicios, array $fines): void
    {
        $this->beginTransaction();
        try {
            $this->query(
                "INSERT INTO sw_horario_def 
                    (id_periodo_lectivo, ho_titulo, fecha_creacion, fecha_inicial, fecha_final, estado, hora_entrada, nro_horas, duracion) 
                 VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, ?)",
                [
                    (int) $cabecera['id_periodo_lectivo'],
                    $cabecera['ho_titulo'],
                    $cabecera['fecha_inicial'],
                    $cabecera['fecha_final'],
                    (int) $cabecera['estado'],
                    $cabecera['hora_entrada'],
                    (int) $cabecera['nro_horas'],
                    (int) $cabecera['duracion']
                ],
                'isssisii'
            );

            $rowId = $this->query("SELECT LAST_INSERT_ID() AS id")->first();
            $idHorarioDef = (int) ($rowId['id'] ?? 0);

            for ($i = 0; $i < count($nombres); $i++) {
                $this->query(
                    "INSERT INTO sw_horario_detalles (id_horario_def, nombre, hora_inicio, hora_fin) 
                     VALUES (?, ?, ?, ?)",
                    [
                        $idHorarioDef,
                        trim((string) $nombres[$i]),
                        trim((string) $inicios[$i]),
                        trim((string) $fines[$i])
                    ],
                    'isss'
                );
            }

            $this->commit();
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Actualiza una definición de horario y regenera sus bloques de horas en una transacción.
     */
    public function actualizarConDetalles(int $idHorarioDef, array $cabecera, array $nombres, array $inicios, array $fines): void
    {
        $this->beginTransaction();
        try {
            $this->query(
                "UPDATE sw_horario_def 
                    SET id_periodo_lectivo = ?,
                        ho_titulo          = ?,
                        fecha_inicial      = ?,
                        fecha_final        = ?,
                        estado             = ?,
                        hora_entrada       = ?,
                        nro_horas          = ?,
                        duracion           = ?
                  WHERE id_horario_def     = ?",
                [
                    (int) $cabecera['id_periodo_lectivo'],
                    $cabecera['ho_titulo'],
                    $cabecera['fecha_inicial'],
                    $cabecera['fecha_final'],
                    (int) $cabecera['estado'],
                    $cabecera['hora_entrada'],
                    (int) $cabecera['nro_horas'],
                    (int) $cabecera['duracion'],
                    $idHorarioDef
                ],
                'isssisiii'
            );

            $this->query(
                "DELETE FROM sw_horario_detalles WHERE id_horario_def = ?",
                [$idHorarioDef],
                'i'
            );

            for ($i = 0; $i < count($nombres); $i++) {
                $this->query(
                    "INSERT INTO sw_horario_detalles (id_horario_def, nombre, hora_inicio, hora_fin) 
                     VALUES (?, ?, ?, ?)",
                    [
                        $idHorarioDef,
                        trim((string) $nombres[$i]),
                        trim((string) $inicios[$i]),
                        trim((string) $fines[$i])
                    ],
                    'isss'
                );
            }

            $this->commit();
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Elimina una definición de horario y sus detalles asociados.
     */
    public function eliminarConDetalles(int $idHorarioDef): void
    {
        $this->beginTransaction();
        try {
            $this->query("DELETE FROM sw_horario_detalles WHERE id_horario_def = ?", [$idHorarioDef], 'i');
            $this->query("DELETE FROM sw_horario_def WHERE id_horario_def = ?", [$idHorarioDef], 'i');
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
