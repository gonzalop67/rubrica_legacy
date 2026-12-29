<?php
session_start();
ob_start();

require_once '../scripts/clases/class.mysql.php';
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

// =========================================================================
// FUNCIONES AUXILIARES PARA ESCALA CUALITATIVA
// =========================================================================
function letraANumeroCualitativoExcel(string $letra): ?float
{
    $mapa = [
        'A+' => 10.00,
        'A-' => 9.00,
        'B+' => 8.50,
        'B-' => 8.00,
        'C+' => 7.50,
        'C-' => 7.00,
        'D+' => 6.00,
        'D-' => 5.00,
        'E+' => 4.00,
        'E-' => 3.00,
    ];
    $clave = strtoupper(trim($letra));
    return $mapa[$clave] ?? null;
}

function numeroALetraCualitativoExcel(float $promedio): string
{
    if ($promedio <= 0) return '-';
    if ($promedio >= 9.50) return 'A+';
    if ($promedio >= 9.00) return 'A-';
    if ($promedio >= 8.50) return 'B+';
    if ($promedio >= 8.00) return 'B-';
    if ($promedio >= 7.50) return 'C+';
    if ($promedio >= 7.00) return 'C-';
    if ($promedio >= 6.00) return 'D+';
    if ($promedio >= 5.00) return 'D-';
    if ($promedio >= 4.00) return 'E+';
    return 'E-';
}

function truncarDosDecimalesExcel(float $valor): float
{
    if ($valor == 0) return 0;
    return floor(($valor + 0.000001) * 100) / 100;
}

$db = new MySQL();

// 1. Validar variables recibidas por POST
$idParalelo       = isset($_POST['id_paralelo_excel']) ? (int)$_POST['id_paralelo_excel'] : 0;
$idAsignatura     = isset($_POST['id_asignatura_excel']) ? (int)$_POST['id_asignatura_excel'] : 0;
$idPeriodoLectivo = isset($_SESSION['id_periodo_lectivo']) ? (int)$_SESSION['id_periodo_lectivo'] : 0;
$idUsuario        = isset($_SESSION['id_usuario']) ? (int)$_SESSION['id_usuario'] : 0;

if ($idParalelo === 0 || $idAsignatura === 0 || $idPeriodoLectivo === 0) {
    die("Error: Faltan parámetros obligatorios (Paralelo, Asignatura o Periodo Lectivo).");
}

// Consultar modalidad de insumos del período lectivo activo
$sql_pl_cfg = "SELECT pe_insumos_por_asignatura FROM sw_periodo_lectivo WHERE id_periodo_lectivo = $idPeriodoLectivo LIMIT 1";
$res_pl_cfg = $db->consulta($sql_pl_cfg);
$dat_pl_cfg = $db->fetch_object($res_pl_cfg);
$insumos_por_asignatura = (isset($dat_pl_cfg->pe_insumos_por_asignatura) && (int)$dat_pl_cfg->pe_insumos_por_asignatura === 1);

// 2. Obtener Metadatos Institucionales y Académicos
$sql_inst = "SELECT in_nombre, in_direccion, in_logo FROM sw_institucion LIMIT 1";
$res_inst = $db->consulta($sql_inst);
$inst     = $db->fetch_object($res_inst);

$sql_info = "SELECT c.cu_nombre, p.pa_nombre, e.es_figura, j.jo_nombre, pl.pe_anio_inicio, pl.pe_anio_fin 
             FROM sw_paralelo p 
             INNER JOIN sw_curso c ON p.id_curso = c.id_curso 
             INNER JOIN sw_especialidad e ON c.id_especialidad = e.id_especialidad 
             INNER JOIN sw_jornada j ON p.id_jornada = j.id_jornada 
             INNER JOIN sw_periodo_lectivo pl ON p.id_periodo_lectivo = pl.id_periodo_lectivo 
             WHERE p.id_paralelo = $idParalelo";
$res_info = $db->consulta($sql_info);
$info     = $db->fetch_object($res_info);

$sql_asig = "SELECT as_nombre, id_tipo_asignatura FROM sw_asignatura WHERE id_asignatura = $idAsignatura";
$res_asig = $db->consulta($sql_asig);
$dat_asig = $db->fetch_object($res_asig);
$nombreAsignatura = $dat_asig->as_nombre ?? '';
$idTipoAsignatura = isset($dat_asig->id_tipo_asignatura) ? (int)$dat_asig->id_tipo_asignatura : 1;
$esCualitativa    = ($idTipoAsignatura !== 1);

$sql_doc = "SELECT us_titulo, us_nombres, us_apellidos FROM sw_usuario WHERE id_usuario = $idUsuario";
$res_doc = $db->consulta($sql_doc);
$doc     = $db->fetch_object($res_doc);
$nombreDocente = trim(($doc->us_titulo ?? '') . ' ' . ($doc->us_apellidos ?? '') . ' ' . ($doc->us_nombres ?? ''));

// 3. Construir la Estructura Académica Dinámica (Periodos -> Aportes -> Insumos)
$estructura = [];
$sql_per = "SELECT id_periodo_evaluacion, pe_nombre, pe_ponderacion 
            FROM sw_periodo_evaluacion 
            WHERE id_periodo_lectivo = $idPeriodoLectivo AND id_tipo_periodo IN (1, 7) 
            ORDER BY pe_orden ASC";
$res_per = $db->consulta($sql_per);

while ($p = $db->fetch_object($res_per)) {
    $aportes = [];
    $condicionTipoAporte = $esCualitativa ? "AND id_tipo_aporte = 1" : "";

    $sql_ap = "SELECT id_aporte_evaluacion, ap_nombre, id_tipo_aporte, ap_ponderacion 
               FROM sw_aporte_evaluacion 
               WHERE id_periodo_evaluacion = {$p->id_periodo_evaluacion} {$condicionTipoAporte}
               ORDER BY ap_orden ASC";
    $res_ap = $db->consulta($sql_ap);

    while ($a = $db->fetch_object($res_ap)) {
        $insumos = [];

        if ($esCualitativa) {
            // Insumos cualitativos (id_tipo_asignatura = 2 o el correspondiente)
            $sql_rub = "SELECT id_rubrica_evaluacion, ru_nombre, ru_abreviatura, ru_ponderacion 
                        FROM sw_rubrica_evaluacion 
                        WHERE id_aporte_evaluacion = {$a->id_aporte_evaluacion} 
                          AND id_tipo_asignatura = {$idTipoAsignatura}
                        ORDER BY id_rubrica_evaluacion ASC";
        } else {
            // Insumos cuantitativos (Parciales vs Exámenes según modalidad del período)
            $filtro_insumo = $insumos_por_asignatura
                ? (($a->id_tipo_aporte == 1)
                    ? "AND id_paralelo = {$idParalelo} AND id_asignatura = {$idAsignatura}"
                    : "AND id_tipo_asignatura = 1 AND id_asignatura IS NULL AND id_paralelo IS NULL")
                : "AND id_tipo_asignatura = 1 AND id_asignatura IS NULL AND id_paralelo IS NULL";

            $sql_rub = "SELECT id_rubrica_evaluacion, ru_nombre, ru_abreviatura, ru_ponderacion 
                        FROM sw_rubrica_evaluacion 
                        WHERE id_aporte_evaluacion = {$a->id_aporte_evaluacion} 
                        {$filtro_insumo}
                        ORDER BY id_rubrica_evaluacion ASC";
        }

        $res_rub = $db->consulta($sql_rub);
        while ($r = $db->fetch_object($res_rub)) {
            $insumos[] = [
                'id'          => $r->id_rubrica_evaluacion,
                'nombre'      => $r->ru_nombre,
                'abreviatura' => $r->ru_abreviatura,
                'ponderacion' => $r->ru_ponderacion
            ];
        }

        if (count($insumos) > 0) {
            $aportes[] = [
                'id'          => $a->id_aporte_evaluacion,
                'nombre'      => $a->ap_nombre,
                'tipo'        => $a->id_tipo_aporte,
                'ponderacion' => $a->ap_ponderacion,
                'insumos'     => $insumos
            ];
        }
    }

    if (count($aportes) > 0) {
        $estructura[] = [
            'id'          => $p->id_periodo_evaluacion,
            'nombre'      => $p->pe_nombre,
            'ponderacion' => $p->pe_ponderacion,
            'aportes'     => $aportes
        ];
    }
}

// 4. Obtener Estudiantes Matriculados Activos
$sql_est = "SELECT e.id_estudiante, e.es_apellidos, e.es_nombres, ep.es_retirado 
            FROM sw_estudiante e 
            INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante 
            WHERE ep.id_paralelo = $idParalelo AND ep.activo = 1 
            ORDER BY e.es_apellidos ASC, e.es_nombres ASC";
$res_est = $db->consulta($sql_est);

// 5. Precargar Caché de Calificaciones según el tipo de asignatura
$cache_notas = [];
if ($esCualitativa) {
    $sql_notas = "SELECT id_estudiante, id_rubrica_personalizada, rc_calificacion 
                  FROM sw_rubrica_cualitativa 
                  WHERE id_paralelo = $idParalelo AND id_asignatura = $idAsignatura";
    $res_notas = $db->consulta($sql_notas);
    while ($n = $db->fetch_object($res_notas)) {
        $cache_notas[$n->id_estudiante][$n->id_rubrica_personalizada] = $n->rc_calificacion;
    }
} else {
    $sql_notas = "SELECT id_estudiante, id_rubrica_personalizada, re_calificacion 
                  FROM sw_rubrica_estudiante 
                  WHERE id_paralelo = $idParalelo AND id_asignatura = $idAsignatura";
    $res_notas = $db->consulta($sql_notas);
    while ($n = $db->fetch_object($res_notas)) {
        $cache_notas[$n->id_estudiante][$n->id_rubrica_personalizada] = $n->re_calificacion;
    }
}

// =========================================================================
// INICIALIZAR PHPSPREADSHEET Y GENERAR DISEÑO INSTITUCIONAL
// =========================================================================
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Sabana_Calificaciones');

$sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
$sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
$sheet->getPageSetup()->setFitToWidth(1);
$sheet->getPageSetup()->setFitToHeight(0);

// Logo Institucional
$logoPath = dirname(__DIR__, 2) . '/public/uploads/' . ($inst->in_logo ?? '');
if (!empty($inst->in_logo) && file_exists($logoPath)) {
    $drawing = new Drawing();
    $drawing->setName('Logo');
    $drawing->setDescription('Logo Institucional');
    $drawing->setPath($logoPath);
    $drawing->setHeight(65);
    $drawing->setCoordinates('A1');
    $drawing->setWorksheet($sheet);
}

$sheet->mergeCells('C1:N1');
$sheet->setCellValue('C1', strtoupper($inst->in_nombre ?? 'INSTITUCIÓN EDUCATIVA'));
$sheet->getStyle('C1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF1A3A5C');
$sheet->getStyle('C1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->mergeCells('C2:N2');
$sheet->setCellValue('C2', 'REPORTE MATRICIAL DE CALIFICACIONES' . ($esCualitativa ? ' (ESCALA CUALITATIVA)' : '') . ' - AÑO LECTIVO ' . ($info->pe_anio_inicio ?? '') . ' - ' . ($info->pe_anio_fin ?? ''));
$sheet->getStyle('C2')->getFont()->setBold(true)->setSize(11)->getColor()->setARGB('FF3C8DBC');
$sheet->getStyle('C2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->mergeCells('C3:N3');
$subtitulo = "CURSO: {$info->cu_nombre} \"{$info->pa_nombre}\" ({$info->es_figura})   |   JORNADA: {$info->jo_nombre}   |   ASIGNATURA: {$nombreAsignatura}";
$sheet->setCellValue('C3', $subtitulo);
$sheet->getStyle('C3')->getFont()->setBold(true)->setSize(10);
$sheet->getStyle('C3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->mergeCells('C4:N4');
$sheet->setCellValue('C4', "DOCENTE: {$nombreDocente}   |   FECHA DE EMISIÓN: " . date('d/m/Y H:i'));
$sheet->getStyle('C4')->getFont()->setItalic(true)->setSize(9)->getColor()->setARGB('FF555555');
$sheet->getStyle('C4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// =========================================================================
// CONSTRUCCIÓN DE CABECERAS DE 3 NIVELES (FILAS 6, 7 Y 8)
// =========================================================================
$sheet->mergeCells('A6:A8');
$sheet->setCellValue('A6', 'Nro.');
$sheet->mergeCells('B6:B8');
$sheet->setCellValue('B6', 'NÓMINA DE ESTUDIANTES');

$colIndex = 3;

foreach ($estructura as $p) {
    $colInicioPeriodo = $colIndex;

    foreach ($p['aportes'] as $a) {
        $colInicioAporte = $colIndex;
        $cantInsumos = count($a['insumos']);

        foreach ($a['insumos'] as $insumo) {
            $colStr = Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colStr . '8', strtoupper($insumo['abreviatura']));
            $sheet->getColumnDimension($colStr)->setWidth(9);
            $colIndex++;
        }

        if ($a['tipo'] == 1 && $cantInsumos > 1) {
            $colStr = Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colStr . '8', 'PROM.');
            $sheet->getColumnDimension($colStr)->setWidth(10);
            $sheet->getStyle($colStr . '8')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE8EEF5');
            $colIndex++;
        }

        $colFinAporte = $colIndex - 1;
        $colInicioAporteStr = Coordinate::stringFromColumnIndex($colInicioAporte);
        $colFinAporteStr    = Coordinate::stringFromColumnIndex($colFinAporte);

        if ($colInicioAporteStr !== $colFinAporteStr) {
            $sheet->mergeCells("{$colInicioAporteStr}7:{$colFinAporteStr}7");
        }
        $sheet->setCellValue("{$colInicioAporteStr}7", strtoupper($a['nombre']));
    }

    $colStr = Coordinate::stringFromColumnIndex($colIndex);
    $sheet->setCellValue($colStr . '7', 'PROM.');
    $sheet->setCellValue($colStr . '8', 'PERIODO');
    $sheet->getColumnDimension($colStr)->setWidth(11);
    $sheet->getStyle($colStr . '7:' . $colStr . '8')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFD9E1F2');
    $colIndex++;

    $colFinPeriodo = $colIndex - 1;
    $colInicioPeriodoStr = Coordinate::stringFromColumnIndex($colInicioPeriodo);
    $colFinPeriodoStr    = Coordinate::stringFromColumnIndex($colFinPeriodo);

    if ($colInicioPeriodoStr !== $colFinPeriodoStr) {
        $sheet->mergeCells("{$colInicioPeriodoStr}6:{$colFinPeriodoStr}6");
    }
    $sheet->setCellValue("{$colInicioPeriodoStr}6", strtoupper($p['nombre']));
}

// Columnas Finales: En cualitativa solo Evaluación Final; en cuantitativa Final + Supletorio + Estado
$colFinalStr = Coordinate::stringFromColumnIndex($colIndex);
$sheet->mergeCells("{$colFinalStr}6:{$colFinalStr}8");
$sheet->setCellValue("{$colFinalStr}6", "PROMEDIO\nFINAL");
$sheet->getColumnDimension($colFinalStr)->setWidth(13);

if (!$esCualitativa) {
    $colIndex++;
    $colSupStr = Coordinate::stringFromColumnIndex($colIndex);
    $sheet->mergeCells("{$colSupStr}6:{$colSupStr}8");
    $sheet->setCellValue("{$colSupStr}6", "EXAMEN\nSUPLET.");
    $sheet->getColumnDimension($colSupStr)->setWidth(11);

    $colIndex++;
    $colEstStr = Coordinate::stringFromColumnIndex($colIndex);
    $sheet->mergeCells("{$colEstStr}6:{$colEstStr}8");
    $sheet->setCellValue("{$colEstStr}6", "ESTADO");
    $sheet->getColumnDimension($colEstStr)->setWidth(14);
}

$ultimaColumnaStr = Coordinate::stringFromColumnIndex($colIndex);

$estiloCabecera = [
    'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 9],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1A3A5C']],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCCCCCC']]]
];
$sheet->getStyle("A6:{$ultimaColumnaStr}8")->applyFromArray($estiloCabecera);
$sheet->getRowDimension(6)->setRowHeight(22);
$sheet->getRowDimension(7)->setRowHeight(20);
$sheet->getRowDimension(8)->setRowHeight(22);

// =========================================================================
// RELLENADO DE DATOS POR ESTUDIANTE
// =========================================================================
$filaActual = 9;
$contador   = 1;

// Obtener ID de Rúbrica de Supletorio si existe (solo cuantitativa)
$idRubricaSupletorio = 0;
if (!$esCualitativa) {
    $sql_sup = "SELECT r.id_rubrica_evaluacion 
                FROM sw_rubrica_evaluacion r 
                INNER JOIN sw_aporte_evaluacion a ON r.id_aporte_evaluacion = a.id_aporte_evaluacion 
                INNER JOIN sw_periodo_evaluacion p ON a.id_periodo_evaluacion = p.id_periodo_evaluacion 
                WHERE p.id_periodo_lectivo = $idPeriodoLectivo AND a.id_tipo_aporte = 3 AND r.id_asignatura IS NULL AND r.id_paralelo IS NULL LIMIT 1";
    $res_sup = $db->consulta($sql_sup);
    if ($db->num_rows($res_sup) > 0) {
        $idRubricaSupletorio = $db->fetch_object($res_sup)->id_rubrica_evaluacion;
    }
}

while ($est = $db->fetch_object($res_est)) {
    $idEst = $est->id_estudiante;
    $nombreCompleto = trim($est->es_apellidos . ' ' . $est->es_nombres);

    $sheet->setCellValue("A{$filaActual}", $contador++);
    $sheet->setCellValue("B{$filaActual}", $nombreCompleto);

    $colIndex = 3;

    if ($esCualitativa) {
        // =====================================================================
        // FLUJO DE RELLENO CUALITATIVO (LETRAS Y ESCALA EQUIVALENTE)
        // =====================================================================
        $sumaPeriodosNum = 0;
        $cantPeriodosNum = 0;

        foreach ($estructura as $p) {
            $sumaPonderadaPeriodo = 0;
            $sumaFactorPeriodo = 0;

            foreach ($p['aportes'] as $a) {
                $cantInsumos = count($a['insumos']);
                $sumaInsumosNum = 0;
                $cantInsumosNum = 0;
                $factor = ($a['ponderacion'] > 1) ? ($a['ponderacion'] / 100) : $a['ponderacion'];

                foreach ($a['insumos'] as $insumo) {
                    $colStr = Coordinate::stringFromColumnIndex($colIndex);
                    $idRub  = $insumo['id'];
                    $letra  = isset($cache_notas[$idEst][$idRub]) ? trim($cache_notas[$idEst][$idRub]) : '-';

                    $sheet->setCellValue("{$colStr}{$filaActual}", $letra);
                    $sheet->getStyle("{$colStr}{$filaActual}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    $valNum = letraANumeroCualitativoExcel($letra);
                    if ($valNum !== null) {
                        $sumaInsumosNum += $valNum;
                        $cantInsumosNum++;
                    }
                    $colIndex++;
                }

                $promAporteNum = ($cantInsumosNum > 0) ? truncarDosDecimalesExcel($sumaInsumosNum / $cantInsumosNum) : 0;
                $letraAporte   = numeroALetraCualitativoExcel($promAporteNum);

                if ($a['tipo'] == 1 && $cantInsumos > 1) {
                    $colPromApStr = Coordinate::stringFromColumnIndex($colIndex);
                    $sheet->setCellValue("{$colPromApStr}{$filaActual}", $letraAporte);
                    $sheet->getStyle("{$colPromApStr}{$filaActual}")->getFont()->setBold(true);
                    $sheet->getStyle("{$colPromApStr}{$filaActual}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("{$colPromApStr}{$filaActual}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF4F7FA');
                    $colIndex++;
                }

                if ($promAporteNum > 0 && $factor > 0) {
                    $sumaPonderadaPeriodo += ($promAporteNum * $factor);
                    $sumaFactorPeriodo += $factor;
                }
            }

            $promPeriodoNum = ($sumaFactorPeriodo > 0) ? truncarDosDecimalesExcel($sumaPonderadaPeriodo / $sumaFactorPeriodo) : 0;
            $letraPeriodo   = numeroALetraCualitativoExcel($promPeriodoNum);

            $colPromPerStr = Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue("{$colPromPerStr}{$filaActual}", $letraPeriodo);
            $sheet->getStyle("{$colPromPerStr}{$filaActual}")->getFont()->setBold(true);
            $sheet->getStyle("{$colPromPerStr}{$filaActual}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("{$colPromPerStr}{$filaActual}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEDF2F8');
            $colIndex++;

            if ($promPeriodoNum > 0) {
                $sumaPeriodosNum += $promPeriodoNum;
                $cantPeriodosNum++;
            }
        }

        // Evaluación Final Anual Cualitativa
        $promFinalNum = ($cantPeriodosNum > 0) ? truncarDosDecimalesExcel($sumaPeriodosNum / $cantPeriodosNum) : 0;
        $letraFinal   = numeroALetraCualitativoExcel($promFinalNum);

        $colFinStr = Coordinate::stringFromColumnIndex($colIndex);
        $sheet->setCellValue("{$colFinStr}{$filaActual}", $letraFinal);
        $sheet->getStyle("{$colFinStr}{$filaActual}")->getFont()->setBold(true);
        $sheet->getStyle("{$colFinStr}{$filaActual}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("{$colFinStr}{$filaActual}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFDFF0D8');
    } else {
        // =====================================================================
        // FLUJO DE RELLENO CUANTITATIVO (NUMÉRICO Y FÓRMULAS EXCEL)
        // =====================================================================
        $celdasPromediosPeriodos = [];

        foreach ($estructura as $p) {
            $formulaPeriodo = "=";
            $primerTermino  = true;

            foreach ($p['aportes'] as $a) {
                $colInicioInsumos = Coordinate::stringFromColumnIndex($colIndex);
                $cantInsumos = count($a['insumos']);

                foreach ($a['insumos'] as $insumo) {
                    $colStr = Coordinate::stringFromColumnIndex($colIndex);
                    $idRub  = $insumo['id'];
                    $nota   = isset($cache_notas[$idEst][$idRub]) ? (float)$cache_notas[$idEst][$idRub] : 0;

                    $sheet->setCellValue("{$colStr}{$filaActual}", $nota > 0 ? $nota : 0);
                    $sheet->getStyle("{$colStr}{$filaActual}")->getNumberFormat()->setFormatCode('0.00');

                    if ($nota > 0 && $nota < 7) {
                        $sheet->getStyle("{$colStr}{$filaActual}")->getFont()->getColor()->setARGB('FFDD4B39');
                    }

                    $colIndex++;
                }

                $colFinInsumos = Coordinate::stringFromColumnIndex($colIndex - 1);
                $pesoAporte = ($a['ponderacion'] > 1) ? ($a['ponderacion'] / 100) : $a['ponderacion'];

                if ($a['tipo'] == 1 && $cantInsumos > 1) {
                    $colPromApStr = Coordinate::stringFromColumnIndex($colIndex);
                    $sheet->setCellValue("{$colPromApStr}{$filaActual}", "=TRUNC(AVERAGE({$colInicioInsumos}{$filaActual}:{$colFinInsumos}{$filaActual}), 2)");
                    $sheet->getStyle("{$colPromApStr}{$filaActual}")->getNumberFormat()->setFormatCode('0.00');
                    $sheet->getStyle("{$colPromApStr}{$filaActual}")->getFont()->setBold(true);
                    $sheet->getStyle("{$colPromApStr}{$filaActual}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF4F7FA');

                    $formulaPeriodo .= ($primerTermino ? "" : "+") . "({$colPromApStr}{$filaActual}*{$pesoAporte})";
                    $primerTermino = false;
                    $colIndex++;
                } else {
                    $formulaPeriodo .= ($primerTermino ? "" : "+") . "({$colInicioInsumos}{$filaActual}*{$pesoAporte})";
                    $primerTermino = false;
                }
            }

            $colPromPerStr = Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue("{$colPromPerStr}{$filaActual}", $formulaPeriodo);
            $sheet->getStyle("{$colPromPerStr}{$filaActual}")->getNumberFormat()->setFormatCode('0.00');
            $sheet->getStyle("{$colPromPerStr}{$filaActual}")->getFont()->setBold(true);
            $sheet->getStyle("{$colPromPerStr}{$filaActual}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEDF2F8');

            $celdasPromediosPeriodos[] = "{$colPromPerStr}{$filaActual}";
            $colIndex++;
        }

        $colFinStr = Coordinate::stringFromColumnIndex($colIndex);
        $listaCeldasPer = implode(',', $celdasPromediosPeriodos);
        $sheet->setCellValue("{$colFinStr}{$filaActual}", "=ROUND(AVERAGE({$listaCeldasPer}), 2)");
        $sheet->getStyle("{$colFinStr}{$filaActual}")->getNumberFormat()->setFormatCode('0.00');
        $sheet->getStyle("{$colFinStr}{$filaActual}")->getFont()->setBold(true);

        $colIndex++;
        $colSupStr = Coordinate::stringFromColumnIndex($colIndex);
        $notaSup = ($idRubricaSupletorio > 0 && isset($cache_notas[$idEst][$idRubricaSupletorio])) ? (float)$cache_notas[$idEst][$idRubricaSupletorio] : 0;
        $sheet->setCellValue("{$colSupStr}{$filaActual}", $notaSup > 0 ? $notaSup : 0);
        $sheet->getStyle("{$colSupStr}{$filaActual}")->getNumberFormat()->setFormatCode('0.00');

        $colIndex++;
        $colEstStr = Coordinate::stringFromColumnIndex($colIndex);

        if ($est->es_retirado === 'S') {
            $sheet->setCellValue("{$colEstStr}{$filaActual}", 'RETIRADO');
            $sheet->getStyle("{$colEstStr}{$filaActual}")->getFont()->setBold(true)->getColor()->setARGB('FF777777');
        } else {
            $formulaEstado = "=IF({$colFinStr}{$filaActual}>=7, \"APROBADO\", IF(AND({$colFinStr}{$filaActual}>=4, {$colFinStr}{$filaActual}<7), IF({$colSupStr}{$filaActual}>=7, \"APROBADO (SUP)\", \"SUPLETORIO\"), \"REPROBADO\"))";
            $sheet->setCellValue("{$colEstStr}{$filaActual}", $formulaEstado);
            $sheet->getStyle("{$colEstStr}{$filaActual}")->getFont()->setBold(true);
        }
    }

    $filaActual++;
}

// =========================================================================
// ESTILOS GENERALES DE LA TABLA Y AJUSTE DE COLUMNAS
// =========================================================================
$ultimaFila = $filaActual - 1;
$sheet->getColumnDimension('A')->setWidth(6);
$sheet->getColumnDimension('B')->setWidth(38);

if ($ultimaFila >= 9) {
    $sheet->getStyle("A9:A{$ultimaFila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("C9:{$ultimaColumnaStr}{$ultimaFila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $estiloBordes = [
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD9D9D9']]],
        'font' => ['size' => 9]
    ];
    $sheet->getStyle("A9:{$ultimaColumnaStr}{$ultimaFila}")->applyFromArray($estiloBordes);

    for ($f = 9; $f <= $ultimaFila; $f++) {
        $sheet->getRowDimension($f)->setRowHeight(18);
    }
}

$filaFirmas = $ultimaFila + 4;
$sheet->mergeCells("B{$filaFirmas}:E{$filaFirmas}");
$sheet->setCellValue("B{$filaFirmas}", "_____________________________________\n{$nombreDocente}\nDOCENTE");
$sheet->getStyle("B{$filaFirmas}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
$sheet->getStyle("B{$filaFirmas}")->getFont()->setBold(true)->setSize(9);

$sheet->mergeCells("H{$filaFirmas}:L{$filaFirmas}");
$sheet->setCellValue("H{$filaFirmas}", "_____________________________________\nVICERRECTORADO / COORDINACIÓN ACADÉMICA\nREVISADO");
$sheet->getStyle("H{$filaFirmas}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
$sheet->getStyle("H{$filaFirmas}")->getFont()->setBold(true)->setSize(9);
$sheet->getRowDimension($filaFirmas)->setRowHeight(42);

// =========================================================================
// DESCARGA LIMPIA DEL ARCHIVO EXCEL (.XLSX)
// =========================================================================
$nombreLimpioAsig = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nombreAsignatura);
$filename = "Sabana_{$info->cu_nombre}_{$info->pa_nombre}_{$nombreLimpioAsig}.xlsx";

ob_end_clean();

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
