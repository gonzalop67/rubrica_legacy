<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class SabanaCalificacionesReport
{
    protected array $institucion;

    public function __construct(array $institucion)
    {
        $this->institucion = $institucion;
    }

    /**
     * Genera y descarga el archivo Excel (.xlsx) de la sábana de calificaciones.
     */
    public function generar(array $datos): void
    {
        if (ob_get_length()) {
            ob_end_clean();
        }

        $info                = $datos['paralelo'] ?? [];
        $asig                = $datos['asignatura'] ?? [];
        $nombreDocente       = $datos['docente'] ?? '';
        $estructura          = $datos['estructura'] ?? [];
        $estudiantes         = $datos['estudiantes'] ?? [];
        $cacheNotas          = $datos['cache_notas'] ?? [];
        $idRubricaSupletorio = (int) ($datos['id_rubrica_supletorio'] ?? 0);

        $nombreAsignatura = $asig['as_nombre'] ?? '';
        $idTipoAsignatura = (int) ($asig['id_tipo_asignatura'] ?? 1);
        $esCualitativa    = ($idTipoAsignatura !== 1);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sabana_Calificaciones');

        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);

        // Logo Institucional
        $logoPath = dirname(__DIR__, 2) . '/public/uploads/' . ($this->institucion['in_logo'] ?? '');
        if (!empty($this->institucion['in_logo']) && file_exists($logoPath)) {
            $drawing = new Drawing();
            $drawing->setName('Logo');
            $drawing->setPath($logoPath);
            $drawing->setHeight(65);
            $drawing->setCoordinates('A1');
            $drawing->setWorksheet($sheet);
        }

        $sheet->mergeCells('C1:N1');
        $sheet->setCellValue('C1', strtoupper($this->institucion['in_nombre'] ?? 'INSTITUCIÓN EDUCATIVA'));
        $sheet->getStyle('C1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF1A3A5C');
        $sheet->getStyle('C1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('C2:N2');
        $sheet->setCellValue('C2', 'REPORTE MATRICIAL DE CALIFICACIONES' . ($esCualitativa ? ' (ESCALA CUALITATIVA)' : '') . ' - AÑO LECTIVO ' . ($info['pe_anio_inicio'] ?? '') . ' - ' . ($info['pe_anio_fin'] ?? ''));
        $sheet->getStyle('C2')->getFont()->setBold(true)->setSize(11)->getColor()->setARGB('FF3C8DBC');
        $sheet->getStyle('C2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('C3:N3');
        $subtitulo = "CURSO: {$info['cu_nombre']} \"{$info['pa_nombre']}\" ({$info['es_figura']})   |   JORNADA: {$info['jo_nombre']}   |   ASIGNATURA: {$nombreAsignatura}";
        $sheet->setCellValue('C3', $subtitulo);
        $sheet->getStyle('C3')->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle('C3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('C4:N4');
        $sheet->setCellValue('C4', "DOCENTE: {$nombreDocente}   |   FECHA DE EMISIÓN: " . date('d/m/Y H:i'));
        $sheet->getStyle('C4')->getFont()->setItalic(true)->setSize(9)->getColor()->setARGB('FF555555');
        $sheet->getStyle('C4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Cabeceras de 3 niveles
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
        $sheet->getStyle("A6:{$ultimaColumnaStr}8")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 9],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1A3A5C']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCCCCCC']]]
        ]);
        $sheet->getRowDimension(6)->setRowHeight(22);
        $sheet->getRowDimension(7)->setRowHeight(20);
        $sheet->getRowDimension(8)->setRowHeight(22);

        // Rellenado de filas
        $filaActual = 9;
        $contador   = 1;

        foreach ($estudiantes as $est) {
            $idEst = (int) $est['id_estudiante'];
            $sheet->setCellValue("A{$filaActual}", $contador++);
            $sheet->setCellValue("B{$filaActual}", $est['nombre_completo']);

            $colIndex = 3;

            if ($esCualitativa) {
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
                            $idRub  = (int) $insumo['id'];
                            $letra  = isset($cacheNotas[$idEst][$idRub]) ? trim($cacheNotas[$idEst][$idRub]) : '-';

                            $sheet->setCellValue("{$colStr}{$filaActual}", $letra);
                            $valNum = $this->letraANumero($letra);
                            if ($valNum !== null) {
                                $sumaInsumosNum += $valNum;
                                $cantInsumosNum++;
                            }
                            $colIndex++;
                        }

                        $promAporteNum = ($cantInsumosNum > 0) ? $this->truncar($sumaInsumosNum / $cantInsumosNum) : 0;
                        $letraAporte   = $this->numeroALetra($promAporteNum);

                        if ($a['tipo'] == 1 && $cantInsumos > 1) {
                            $colPromApStr = Coordinate::stringFromColumnIndex($colIndex);
                            $sheet->setCellValue("{$colPromApStr}{$filaActual}", $letraAporte);
                            $sheet->getStyle("{$colPromApStr}{$filaActual}")->getFont()->setBold(true);
                            $sheet->getStyle("{$colPromApStr}{$filaActual}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF4F7FA');
                            $colIndex++;
                        }

                        if ($promAporteNum > 0 && $factor > 0) {
                            $sumaPonderadaPeriodo += ($promAporteNum * $factor);
                            $sumaFactorPeriodo += $factor;
                        }
                    }

                    $promPeriodoNum = ($sumaFactorPeriodo > 0) ? $this->truncar($sumaPonderadaPeriodo / $sumaFactorPeriodo) : 0;
                    $letraPeriodo   = $this->numeroALetra($promPeriodoNum);

                    $colPromPerStr = Coordinate::stringFromColumnIndex($colIndex);
                    $sheet->setCellValue("{$colPromPerStr}{$filaActual}", $letraPeriodo);
                    $sheet->getStyle("{$colPromPerStr}{$filaActual}")->getFont()->setBold(true);
                    $sheet->getStyle("{$colPromPerStr}{$filaActual}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEDF2F8');
                    $colIndex++;

                    if ($promPeriodoNum > 0) {
                        $sumaPeriodosNum += $promPeriodoNum;
                        $cantPeriodosNum++;
                    }
                }

                $promFinalNum = ($cantPeriodosNum > 0) ? $this->truncar($sumaPeriodosNum / $cantPeriodosNum) : 0;
                $letraFinal   = $this->numeroALetra($promFinalNum);

                $colFinStr = Coordinate::stringFromColumnIndex($colIndex);
                $sheet->setCellValue("{$colFinStr}{$filaActual}", $letraFinal);
                $sheet->getStyle("{$colFinStr}{$filaActual}")->getFont()->setBold(true);
                $sheet->getStyle("{$colFinStr}{$filaActual}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFDFF0D8');
            } else {
                $celdasPromediosPeriodos = [];

                foreach ($estructura as $p) {
                    $formulaPeriodo = "=";
                    $primerTermino  = true;

                    foreach ($p['aportes'] as $a) {
                        $colInicioInsumos = Coordinate::stringFromColumnIndex($colIndex);
                        $cantInsumos = count($a['insumos']);

                        foreach ($a['insumos'] as $insumo) {
                            $colStr = Coordinate::stringFromColumnIndex($colIndex);
                            $idRub  = (int) $insumo['id'];
                            $nota   = isset($cacheNotas[$idEst][$idRub]) ? (float) $cacheNotas[$idEst][$idRub] : 0;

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
                $notaSup = ($idRubricaSupletorio > 0 && isset($cacheNotas[$idEst][$idRubricaSupletorio])) ? (float) $cacheNotas[$idEst][$idRubricaSupletorio] : 0;
                $sheet->setCellValue("{$colSupStr}{$filaActual}", $notaSup > 0 ? $notaSup : 0);
                $sheet->getStyle("{$colSupStr}{$filaActual}")->getNumberFormat()->setFormatCode('0.00');

                $colIndex++;
                $colEstStr = Coordinate::stringFromColumnIndex($colIndex);

                if (($est['es_retirado'] ?? 'N') === 'S') {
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

        $ultimaFila = $filaActual - 1;
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(38);

        if ($ultimaFila >= 9) {
            $sheet->getStyle("A9:A{$ultimaFila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C9:{$ultimaColumnaStr}{$ultimaFila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A9:{$ultimaColumnaStr}{$ultimaFila}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD9D9D9']]],
                'font'    => ['size' => 9]
            ]);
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

        $nombreLimpioAsig = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nombreAsignatura);
        $filename = "Sabana_{$info['cu_nombre']}_{$info['pa_nombre']}_{$nombreLimpioAsig}.xlsx";

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    private function letraANumero(string $letra): ?float
    {
        $mapa = [
            'A+' => 10.00, 'A-' => 9.00,
            'B+' => 8.50,  'B-' => 8.00,
            'C+' => 7.50,  'C-' => 7.00,
            'D+' => 6.00,  'D-' => 5.00,
            'E+' => 4.00,  'E-' => 3.00,
        ];
        return $mapa[strtoupper(trim($letra))] ?? null;
    }

    private function numeroALetra(float $promedio): string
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

    private function truncar(float $valor): float
    {
        if ($valor == 0) return 0;
        return floor(($valor + 0.000001) * 100) / 100;
    }
}
