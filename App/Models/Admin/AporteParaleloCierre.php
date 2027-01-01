<?php

namespace App\Models\Admin;

use App\Models\Model;

class AporteParaleloCierre extends Model
{
    protected string $table = 'sw_aporte_paralelo_cierre';
    protected string $primaryKey = 'id_aporte_paralelo_cierre';

    protected array $fillable = [
        'id_aporte_evaluacion',
        'id_paralelo',
        'ap_estado',
        'ap_fecha_apertura',
        'ap_fecha_cierre'
    ];

    /**
     * Lista los aportes y sus fechas de apertura/cierre para un período de evaluación y paralelo.
     * Cierra automáticamente los aportes abiertos cuya fecha de cierre ya haya vencido.
     */
    public function getPorPeriodoYParalelo(int $idPeriodoEvaluacion, int $idParalelo): array
    {
        date_default_timezone_set('America/Guayaquil');
        $hoy = date('Y-m-d');

        // 1. Cerrar automáticamente en BD los aportes vencidos que sigan marcados como 'A'
        $sqlAutoCierre = "
            UPDATE sw_aporte_paralelo_cierre ac
            INNER JOIN sw_aporte_evaluacion a ON a.id_aporte_evaluacion = ac.id_aporte_evaluacion
               SET ac.ap_estado = 'C'
             WHERE a.id_periodo_evaluacion = ?
               AND ac.id_paralelo = ?
               AND ac.ap_estado = 'A'
               AND DATE(ac.ap_fecha_cierre) < ?
        ";
        $this->query($sqlAutoCierre, [$idPeriodoEvaluacion, $idParalelo, $hoy], 'iis');

        // 2. Consultar y devolver los registros ya sincronizados
        $sql = "
            SELECT 
                a.id_aporte_evaluacion,
                ac.id_aporte_paralelo_cierre,
                a.ap_nombre,
                ac.ap_estado,
                DATE(ac.ap_fecha_apertura) AS ap_fecha_apertura,
                DATE(ac.ap_fecha_cierre) AS ap_fecha_cierre
            FROM sw_aporte_evaluacion a
            INNER JOIN sw_aporte_paralelo_cierre ac ON a.id_aporte_evaluacion = ac.id_aporte_evaluacion
            WHERE a.id_periodo_evaluacion = ?
              AND ac.id_paralelo = ?
            ORDER BY a.ap_orden ASC, a.id_aporte_evaluacion ASC
        ";

        return $this->query($sql, [$idPeriodoEvaluacion, $idParalelo], 'ii')->get();
    }

    /**
     * Actualiza las fechas de apertura y cierre de un aporte en un paralelo y recalcula su estado.
     */
    public function actualizarFechasYEstado(int $idAporteEvaluacion, int $idParalelo, string $fechaApertura, string $fechaCierre): string
    {
        date_default_timezone_set('America/Guayaquil');
        $hoy = date('Y-m-d');

        // Determinar estado automáticamente según el rango de fechas
        $estado = ($hoy >= $fechaApertura && $hoy <= $fechaCierre) ? 'A' : 'C';

        $sql = "
            UPDATE sw_aporte_paralelo_cierre 
               SET ap_fecha_apertura = ?,
                   ap_fecha_cierre = ?,
                   ap_estado = ?
             WHERE id_aporte_evaluacion = ?
               AND id_paralelo = ?
        ";

        $this->query($sql, [
            $fechaApertura,
            $fechaCierre,
            $estado,
            $idAporteEvaluacion,
            $idParalelo
        ], 'sssii');

        return $estado;
    }

    /**
     * Procesa masivamente la fecha de cierre para varios registros seleccionados.
     */
    public function procesarCierreMasivo(array $idsCierre, string $fechaCierre): int
    {
        date_default_timezone_set('America/Guayaquil');
        $hoy = date('Y-m-d');
        $procesados = 0;

        $this->beginTransaction();

        try {
            foreach ($idsCierre as $idRaw) {
                $id = (int) $idRaw;
                if ($id <= 0) {
                    continue;
                }

                $registro = $this->find($id);
                if (!$registro) {
                    continue;
                }

                $fechaApertura = substr((string) $registro['ap_fecha_apertura'], 0, 10);
                $estado = ($hoy >= $fechaApertura && $hoy <= $fechaCierre) ? 'A' : 'C';

                $this->query(
                    "UPDATE sw_aporte_paralelo_cierre 
                        SET ap_fecha_cierre = ?, ap_estado = ? 
                      WHERE id_aporte_paralelo_cierre = ?",
                    [$fechaCierre, $estado, $id],
                    'ssi'
                );

                $procesados++;
            }

            $this->commit();
            return $procesados;
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
