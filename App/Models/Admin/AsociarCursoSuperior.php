<?php

namespace App\Models\Admin;

use App\Models\Model;

class AsociarCursoSuperior extends Model
{
    protected string $table = 'sw_asociar_curso_superior';
    protected string $primaryKey = 'id_asociar_curso_superior';

    protected array $fillable = [
        'id_periodo_lectivo',
        'id_curso_inferior',
        'id_curso_superior'
    ];

    /**
     * Lista todas las asociaciones de curso inferior -> curso superior del período lectivo.
     */
    public function getPorPeriodo(int $idPeriodoLectivo): array
    {
        $sql = "
            SELECT 
                acs.id_asociar_curso_superior,
                acs.id_periodo_lectivo,
                acs.id_curso_inferior,
                acs.id_curso_superior,
                CONCAT(c.cu_nombre, ' - ', e.es_figura) AS curso_inferior,
                cs.cs_nombre AS curso_superior
            FROM sw_asociar_curso_superior acs
            INNER JOIN sw_curso c ON c.id_curso = acs.id_curso_inferior
            INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
            INNER JOIN sw_curso_superior cs ON cs.id_curso_superior = acs.id_curso_superior
            WHERE acs.id_periodo_lectivo = ?
            ORDER BY e.id_especialidad ASC, c.cu_orden ASC, acs.id_asociar_curso_superior ASC
        ";

        return $this->query($sql, [$idPeriodoLectivo], 'i')->get();
    }

    /**
     * Verifica si el curso inferior ya tiene una asociación en el período lectivo actual.
     */
    public function existeAsociacion(int $idCursoInferior, int $idPeriodoLectivo): bool
    {
        $sql = "
            SELECT COUNT(*) AS total 
            FROM sw_asociar_curso_superior 
            WHERE id_curso_inferior = ? 
              AND id_periodo_lectivo = ?
        ";

        $row = $this->query($sql, [$idCursoInferior, $idPeriodoLectivo], 'ii')->first();
        return (int) ($row['total'] ?? 0) > 0;
    }

    /**
     * Clona las asociaciones desde un período lectivo anterior al período actual.
     */
    public function clonarDesdePeriodo(int $idPeriodoOrigen, int $idPeriodoDestino): array
    {
        $origen = $this->query(
            "SELECT id_curso_inferior, id_curso_superior 
             FROM sw_asociar_curso_superior 
             WHERE id_periodo_lectivo = ?",
            [$idPeriodoOrigen],
            'i'
        )->get();

        if (empty($origen)) {
            return [
                'ok'      => false,
                'message' => 'No existen asociaciones de cursos superiores en el período de origen.'
            ];
        }

        $this->beginTransaction();

        try {
            $clonadas = 0;
            $omitidas = 0;

            foreach ($origen as $item) {
                $idCursoInf = (int) $item['id_curso_inferior'];
                $idCursoSup = (int) $item['id_curso_superior'];

                if ($this->existeAsociacion($idCursoInf, $idPeriodoDestino)) {
                    $omitidas++;
                    continue;
                }

                $this->create([
                    'id_periodo_lectivo' => $idPeriodoDestino,
                    'id_curso_inferior'  => $idCursoInf,
                    'id_curso_superior'  => $idCursoSup
                ]);

                $clonadas++;
            }

            if ($clonadas === 0) {
                $this->rollBack();
                return [
                    'ok'      => false,
                    'message' => 'Todas las asociaciones del período anterior ya existen en el período actual.'
                ];
            }

            $this->commit();

            $msg = "Se clonaron {$clonadas} asociación(es) correctamente.";
            if ($omitidas > 0) {
                $msg .= " ({$omitidas} ya existían y fueron omitidas).";
            }

            return ['ok' => true, 'message' => $msg];
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
