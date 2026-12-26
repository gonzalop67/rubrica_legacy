<?php

namespace App\Models\Admin;

use App\Models\Model;

class PeriodoLectivo extends Model
{
    protected string $table = 'sw_periodo_lectivo';
    protected string $primaryKey = 'id_periodo_lectivo';

    // Define los campos que se pueden llenar masivamente
    protected array $fillable = [
        'oferta_educativa_id',
        'subnivel_id',
        'pe_nombre',
        'pe_anio_inicio',
        'pe_anio_fin',
        'pe_fecha_inicio',
        'pe_fecha_fin',
        'pe_estado',
        'id_periodo_estado',
        'pe_nota_minima',
        'pe_nota_aprobacion',
        'quien_inserta_comp_id',
        'pe_insumos_por_asignatura'
    ];

    // Activa o desactiva el Soft Delete según tus necesidades en la tabla
    protected bool $useSoftDeletes = false;
}
