<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class CuadroSubPeriodoAutoridadReport
{
    public function generar(array $meta, array $datos): void
    {
        if (ob_get_length()) {
            ob_end_clean();
        }

        $inst                = $meta['institucion'] ?? [];
        $paNombre            = $meta['pa_nombre'] ?? '';
        $nombreCurso         = $meta['nombre_curso'] ?? '';
        $nomParaleloCompleto = $meta['nom_paralelo_completo'] ?? '';
        $nombrePeriodo       = $meta['nombre_periodo_lectivo'] ?? '';
        $nombreSubPeriodo    = $meta['nombre_periodo_eval'] ?? '';
        $asignaturas         = $datos['asignaturas'] ?? [];
        $filas               = $datos['filas'] ?? [];
        $docentes            = $datos['docentes'] ?? [];

        $plantillaPath = dirname(__DIR__, 2) . '/legacy/templates/CUADRO SUBPERIODO AUTORIDAD.xls';
        if (!file_exists($plantillaPath)) {
            $plantillaPath = dirname(__DIR__, 2) . '/public/templates/CUADRO SUBPERIODO AUTORIDAD.xls';
        }

        $reader = IOFactory::createReader('Xls');
        $spreadsheet = $reader->load($plantillaPath);
        $spreadsheet->setActiveSheetIndex(0);
        $sheet = $spreadsheet->getActiveSheet();

        $nombreInstitucion = $inst['in_nombre'] ?? '';
        $nombreRector      = $inst['in_nombre_rector'] ?? ($inst['in_rector'] ?? '');
        $nombreSecretario  = $inst['in_nombre_secretario'] ?? ($inst['in_secretario'] ?? '');

        $sheet->setCellValue('A1', $nombreInstitucion)
            ->setCellValue('A3', 'CUADRO DE CALIFICACIONES - ' . mb_strtoupper($nombreSubPeriodo, 'UTF-8'))
            ->setCellValue('B62', $nombreRector)
            ->setCellValue('F62', $nombreSecretario);

        $tituloHoja = mb_substr(preg_replace('/[\[\]\*\?\/\\\\:]/', '', $nombreSubPeriodo), 0, 31, 'UTF-8');
        if ($tituloHoja !== '') {
            $sheet->setTitle($tituloHoja);
        }

        $numAsignaturas = count($asignaturas);
        $colNomParalelo = Coordinate::stringFromColumnIndex(max(3, $numAsignaturas + 3));

        $sheet->setCellValue('A4', $nombrePeriodo);
        $sheet->setCellValue('A5', $nombreCurso);
        $sheet->setCellValue($colNomParalelo . '7', 'PARALELO "' . $paNombre . '"');

        // Encabezados de asignaturas (Fila 8, desde columna C)
        $rowAsignatura = 8;
        $colIdx = 3;
        foreach ($asignaturas as $asig) {
            $colStr = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->setCellValue($colStr . $rowAsignatura, $asig['as_nombre']);
            $colIdx++;
        }

        $filaBase = 10;
        $row = $filaBase;
        $numEstudiantes = count($filas);
        $contCuantitativas = 0;
        $calificacionesValidasPorCol = array_fill(0, max(1, $numAsignaturas), 0);

        foreach ($filas as $est) {
            $sheet->setCellValue('B' . $row, $est['nombre_completo']);

            $cIdx = 3;
            $contCuantitativas = 0;
            foreach ($est['calificaciones'] as $idx => $cal) {
                $colStr = Coordinate::stringFromColumnIndex($cIdx);
                $sheet->setCellValue($colStr . $row, $cal['valor']);

                if ($cal['es_cuantitativa']) {
                    if ($cal['valor'] > 0) {
                        $calificacionesValidasPorCol[$idx]++;
                    }
                    $contCuantitativas++;
                }
                $cIdx++;
            }

            // Promedio general (Columna W) y Comportamiento (Columna X)
            $sheet->setCellValue('W' . $row, $est['promedio_general']);
            $sheet->setCellValue('X' . $row, $est['comportamiento']);
            $row++;
        }

        if ($numEstudiantes > 0) {
            if ($numEstudiantes < 50) {
                $sheet->removeRow($row, $filaBase + 50 - $row);
            }

            for ($c = 0; $c < $contCuantitativas; $c++) {
                $colStr = Coordinate::stringFromColumnIndex($c + 3);
                $divisor = max(1, $calificacionesValidasPorCol[$c]);
                $sheet->setCellValue($colStr . $row, "=SUM({$colStr}{$filaBase}:{$colStr}" . ($row - 1) . ")/{$divisor}");
            }

            if ($contCuantitativas > 0) {
                $ultimaColCuant = Coordinate::stringFromColumnIndex($contCuantitativas + 2);
                $sheet->setCellValue('W' . $row, "=SUM(C{$row}:{$ultimaColCuant}{$row})/{$contCuantitativas}");
            }
        }

        // Eliminar columnas sobrantes entre la última asignatura y W (20 columnas reservadas C..V)
        if ($numAsignaturas < 20) {
            $primeraColSobrante = Coordinate::stringFromColumnIndex($numAsignaturas + 3);
            $sheet->removeColumn($primeraColSobrante, 20 - $numAsignaturas);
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
                $sheetDoc->getStyle('B' . $rowDoc)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetDoc->getStyle('B' . $rowDoc)->applyFromArray([
                    'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']]],
                ]);

                $sheetDoc->setCellValue('C' . $rowDoc, $profesor);
                $sheetDoc->getStyle('C' . $rowDoc)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetDoc->getStyle('C' . $rowDoc)->applyFromArray([
                    'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']]],
                ]);

                $rowDoc++;
            }

            $ultimaFilaDoc = $rowDoc - 1;
            $bordeGrueso = ['borders' => ['outline' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['argb' => '000000']]]];
            $sheetDoc->getStyle('B2:C2')->applyFromArray($bordeGrueso);
            $sheetDoc->getStyle('B3')->applyFromArray($bordeGrueso);
            $sheetDoc->getStyle('C3')->applyFromArray($bordeGrueso);
            $sheetDoc->getStyle("B{$filaBaseDoc}:B{$ultimaFilaDoc}")->applyFromArray($bordeGrueso);
            $sheetDoc->getStyle("C{$filaBaseDoc}:C{$ultimaFilaDoc}")->applyFromArray($bordeGrueso);
        }

        foreach ($sheetDoc->getColumnIterator() as $column) {
            $sheetDoc->getColumnDimension($column->getColumnIndex())->setAutoSize(true);
        }

        $sheetDoc->mergeCells('B2:C2');
        $sheetDoc->getStyle('B2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'CUADRO SUBPERIODO ' . str_replace('"', '', $nomParaleloCompleto) . ' ' . $nombreSubPeriodo . ' (' . $nombrePeriodo . ').xls';

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($spreadsheet, 'Xls');
        $writer->save('php://output');
        exit;
    }
}
