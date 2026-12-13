<?php

namespace App\Models\Admin;

use App\Models\Model;

class AsignaturaCurso extends Model
{
    protected string $table = 'sw_asignatura_curso';
    protected string $primaryKey = 'id_asignatura_curso';

    protected array $fillable = [
        'id_periodo_lectivo',
        'id_curso',
        'id_asignatura',
        'ac_orden'
    ];

    /**
     * Lista las asignaturas asociadas a un curso en un período lectivo específico.
     */
    public function getPorCursoYPeriodo(int $idCurso, int $idPeriodoLectivo): array
    {
        $sql = "
            SELECT 
                ac.id_asignatura_curso,
                ac.id_periodo_lectivo,
                ac.id_curso,
                ac.id_asignatura,
                ac.ac_orden,
                c.cu_nombre,
                e.es_figura,
                a.as_nombre,
                ar.ar_nombre
            FROM sw_asignatura_curso ac
            INNER JOIN sw_curso c ON c.id_curso = ac.id_curso
            INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
            INNER JOIN sw_asignatura a ON a.id_asignatura = ac.id_asignatura
            LEFT JOIN sw_area ar ON ar.id_area = a.id_area
            WHERE ac.id_curso = ? 
            AND ac.id_periodo_lectivo = ?
            ORDER BY ac.ac_orden ASC, ac.id_asignatura_curso ASC
        ";

        return $this->query($sql, [$idCurso, $idPeriodoLectivo], 'ii')->get();
    }

    /**
     * Verifica si una asignatura ya está asociada a un curso en el período dado.
     */
    public function existeAsociacion(int $idCurso, int $idAsignatura, int $idPeriodoLectivo): bool
    {
        $sql = "
            SELECT COUNT(*) AS total 
            FROM sw_asignatura_curso 
            WHERE id_curso = ? 
              AND id_asignatura = ? 
              AND id_periodo_lectivo = ?
        ";

        $row = $this->query($sql, [$idCurso, $idAsignatura, $idPeriodoLectivo], 'iii')->first();
        return (int) ($row['total'] ?? 0) > 0;
    }

    /**
     * Obtiene el siguiente número de orden correlativo para el curso y período.
     */
    public function obtenerSiguienteOrden(int $idCurso, int $idPeriodoLectivo): int
    {
        $sql = "
            SELECT COALESCE(MAX(ac_orden), 0) + 1 AS siguiente 
            FROM sw_asignatura_curso 
            WHERE id_curso = ? 
              AND id_periodo_lectivo = ?
        ";

        $row = $this->query($sql, [$idCurso, $idPeriodoLectivo], 'ii')->first();
        return (int) ($row['siguiente'] ?? 1);
    }

    /**
     * Clona la malla curricular de un curso desde un período anterior hacia el período actual.
     */
    public function clonarDesdePeriodo(int $idCurso, int $idPeriodoOrigen, int $idPeriodoDestino): array
    {
        // 1. Verificar que el curso tenga paralelos habilitados en el período destino
        $paralelo = $this->query(
            "SELECT COUNT(*) AS total FROM sw_paralelo WHERE id_curso = ? AND id_periodo_lectivo = ?",
            [$idCurso, $idPeriodoDestino],
            'ii'
        )->first();

        if ((int) ($paralelo['total'] ?? 0) === 0) {
            return [
                'ok'      => false,
                'message' => 'El curso seleccionado no tiene paralelos creados en el período lectivo actual.'
            ];
        }

        // 2. Obtener la malla del curso en el período de origen
        $mallaOrigen = $this->query(
            "SELECT id_asignatura, ac_orden 
             FROM sw_asignatura_curso 
             WHERE id_curso = ? AND id_periodo_lectivo = ? 
             ORDER BY ac_orden ASC, id_asignatura_curso ASC",
            [$idCurso, $idPeriodoOrigen],
            'ii'
        )->get();

        if (empty($mallaOrigen)) {
            return [
                'ok'      => false,
                'message' => 'El curso no tiene asignaturas registradas en el período de origen seleccionado.'
            ];
        }

        // 3. Ejecutar clonación dentro de una transacción usando tus métodos nativos
        $this->beginTransaction();

        try {
            $clonadas = 0;
            $omitidas = 0;
            $ordenActual = $this->obtenerSiguienteOrden($idCurso, $idPeriodoDestino);

            foreach ($mallaOrigen as $item) {
                $idAsignatura = (int) $item['id_asignatura'];

                if ($this->existeAsociacion($idCurso, $idAsignatura, $idPeriodoDestino)) {
                    $omitidas++;
                    continue;
                }

                $this->create([
                    'id_periodo_lectivo' => $idPeriodoDestino,
                    'id_curso'           => $idCurso,
                    'id_asignatura'      => $idAsignatura,
                    'ac_orden'           => $ordenActual
                ]);

                $ordenActual++;
                $clonadas++;
            }

            if ($clonadas === 0) {
                $this->rollBack();
                return [
                    'ok'      => false,
                    'message' => 'Todas las asignaturas del período anterior ya estaban asociadas en el período actual.'
                ];
            }

            $this->commit();

            $mensaje = "Se clonaron {$clonadas} asignatura(s) correctamente.";
            if ($omitidas > 0) {
                $mensaje .= " ({$omitidas} ya existían y fueron omitidas).";
            }

            return [
                'ok'      => true,
                'message' => $mensaje
            ];
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
