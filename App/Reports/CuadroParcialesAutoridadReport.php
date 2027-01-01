<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class CuadroParcialesAutoridadReport
{
    public function generar(array $meta, array $datos): void
    {
        if (ob_get_length()) {
            ob_end_clean();
        }

        $inst            = $meta['institucion'] ?? [];
        $nombreParalelo  = $meta['nombre_paralelo'] ?? '';
        $nombrePeriodo   = $meta['nombre_periodo_lectivo'] ?? '';
        $nombreAporte    = $meta['nombre_aporte_eval'] ?? '';
        $asignaturas     = $datos['asignaturas'] ?? [];
        $filas           = $datos['filas'] ?? [];
        $docentes        = $datos['docentes'] ?? [];

        $plantillaPath = dirname(__DIR__, 2) . '/legacy/plantillas/CUADRO PARCIALES.xls';
        if (!file_exists($plantillaPath)) {
            $plantillaPath = dirname(__DIR__, 2) . '/public/plantillas/CUADRO PARCIALES.xls';
        }

        $reader = IOFactory::createReader('Xls');
        $spreadsheet = $reader->load($plantillaPath);
        $spreadsheet->setActiveSheetIndex(0);
        $sheet = $spreadsheet->getActiveSheet();

        $logoPath = dirname(__DIR__, 2) . '/legacy/php_excel/logo-presidencia-noboa.jpg';
        if (!file_exists($logoPath)) {
            $logoPath = dirname(__DIR__, 2) . '/public/uploads/' . ($inst['in_logo'] ?? '');
        }
        if (!empty($logoPath) && file_exists($logoPath)) {
            $drawing = new Drawing();
            $drawing->setName('Logo');
            $drawing->setPath($logoPath);
            $drawing->setHeight(50);
            $drawing->setCoordinates('A1');
            $drawing->setWorksheet($sheet);
        }

        $nombreInstitucion = $inst['in_nombre'] ?? '';
        $nombreRector      = $inst['in_nombre_rector'] ?? ($inst['in_rector'] ?? '');
        $nombreSecretario  = $inst['in_nombre_secretario'] ?? ($inst['in_secretario'] ?? '');

        $sheet->setCellValue('A1', $nombreInstitucion)
            ->setCellValue('A2', 'REPORTE CONSOLIDADO DEL ' . mb_strtoupper($nombreAporte, 'UTF-8'))
            ->setCellValue('A3', 'CURSO ' . $nombreParalelo . ' (' . $nombrePeriodo . ')')
            ->setCellValue('B59', $nombreRector)
            ->setCellValue('G59', $nombreSecretario);

        // Cabecera de asignaturas (Fila 6, desde columna C = índice 3)
        $rowAsignatura   = 6;
        $contAsignaturas = 0;
        $colIndex        = 3;

        foreach ($asignaturas as $asig) {
            $colStr = Coordinate::stringFromColumnIndex($colIndex);
            $sheet->getStyle($colStr . $rowAsignatura)->applyFromArray([
                'borders' => [
                    'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']],
                ],
            ]);
            $sheet->setCellValue($colStr . $rowAsignatura, $asig['as_nombre']);
            $contAsignaturas++;
            $colIndex++;
        }

        $colPromedio    = Coordinate::stringFromColumnIndex($contAsignaturas + 3);
        $colObservacion = Coordinate::stringFromColumnIndex($contAsignaturas + 4);

        $sheet->mergeCells('A1:' . $colObservacion . '1');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->mergeCells('A2:' . $colObservacion . '2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->mergeCells('A3:' . $colObservacion . '3');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle($colPromedio . $rowAsignatura)->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']],
            ],
        ]);
        $sheet->setCellValue($colPromedio . $rowAsignatura, 'PROMEDIO');

        // Rellenar estudiantes desde Fila 7
        $filaBase = 7;
        $row = $filaBase;
        $numEstudiantes = count($filas);
        $cuantitativas = 0;

        foreach ($filas as $est) {
            $sheet->setCellValue('B' . $row, $est['nombre_completo']);

            $colIdx = 3;
            $cuantitativas = 0;
            foreach ($est['calificaciones'] as $cal) {
                $colStr = Coordinate::stringFromColumnIndex($colIdx);
                $sheet->getStyle($colStr . $row)->applyFromArray([
                    'borders' => [
                        'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']],
                    ],
                ]);
                $sheet->setCellValue($colStr . $row, $cal['valor']);
                if ($cal['es_cuantitativa']) {
                    $cuantitativas++;
                }
                $colIdx++;
            }

            $sheet->getStyle($colPromedio . $row)->applyFromArray([
                'borders' => [
                    'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']],
                ],
            ]);
            $sheet->setCellValue($colPromedio . $row, $est['promedio_general']);
            $row++;
        }

        if ($numEstudiantes > 0) {
            if ($numEstudiantes < 50) {
                $sheet->removeRow($row, $filaBase + 50 - $row);
            }

            for ($c = 0; $c < $cuantitativas; $c++) {
                $colStr = Coordinate::stringFromColumnIndex($c + 3);
                $sheet->getStyle($colStr . $row)->applyFromArray([
                    'borders' => [
                        'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']],
                    ],
                ]);
                $sheet->setCellValue($colStr . $row, "=SUM({$colStr}{$filaBase}:{$colStr}" . ($row - 1) . ")/{$numEstudiantes}");
            }
        }

        // Hoja 2: Nómina de Docentes del Paralelo
        $spreadsheet->setActiveSheetIndex(1);
        $sheetDoc = $spreadsheet->getActiveSheet();

        if (!empty($docentes)) {
            $filaBaseDoc = 4;
            $rowDoc = $filaBaseDoc;

            foreach ($docentes as $doc) {
                $profesor = trim(($doc['titulo'] ?? '') . ' ' . ($doc['docente'] ?? ''));

                $sheetDoc->setCellValue('B' . $rowDoc, $doc['as_nombre']);
                $sheetDoc->mergeCells("B{$rowDoc}:C{$rowDoc}");
                $sheetDoc->getStyle("B{$rowDoc}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetDoc->getStyle("B{$rowDoc}:C{$rowDoc}")->applyFromArray([
                    'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']]],
                ]);

                $sheetDoc->setCellValue('D' . $rowDoc, $profesor);
                $sheetDoc->mergeCells("D{$rowDoc}:E{$rowDoc}");
                $sheetDoc->getStyle("D{$rowDoc}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetDoc->getStyle("D{$rowDoc}:E{$rowDoc}")->applyFromArray([
                    'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']]],
                ]);

                $rowDoc++;
            }

            $ultimaFilaDoc = $rowDoc - 1;
            $bordeGrueso = ['borders' => ['outline' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['argb' => '000000']]]];
            $sheetDoc->getStyle('B2:E2')->applyFromArray($bordeGrueso);
            $sheetDoc->getStyle('B3:C3')->applyFromArray($bordeGrueso);
            $sheetDoc->getStyle('D3:E3')->applyFromArray($bordeGrueso);
            $sheetDoc->getStyle("B{$filaBaseDoc}:C{$ultimaFilaDoc}")->applyFromArray($bordeGrueso);
            $sheetDoc->getStyle("D{$filaBaseDoc}:E{$ultimaFilaDoc}")->applyFromArray($bordeGrueso);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'CUADRO PARCIALES ' . str_replace('"', '', $nombreParalelo) . ' ' . $nombreAporte . ' (' . $nombrePeriodo . ').xls';

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($spreadsheet, 'Xls');
        $writer->save('php://output');
        exit;
    }
}
