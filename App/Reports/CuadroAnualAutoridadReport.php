<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class CuadroAnualAutoridadReport
{
    public function generar(array $meta, array $datos): void
    {
        if (ob_get_length()) {
            ob_end_clean();
        }

        $inst           = $meta['institucion'] ?? [];
        $nombreParalelo = $meta['nombre_paralelo'] ?? '';
        $nombrePeriodo  = $meta['nombre_periodo_lectivo'] ?? '';
        $asignaturas    = $datos['asignaturas'] ?? [];
        $filas          = $datos['filas'] ?? [];

        $plantillaPath = dirname(__DIR__, 2) . '/legacy/plantillas/CUADRO ANUAL.xls';
        if (!file_exists($plantillaPath)) {
            $plantillaPath = dirname(__DIR__, 2) . '/public/plantillas/CUADRO ANUAL.xls';
        }

        $reader = IOFactory::createReader('Xls');
        $spreadsheet = $reader->load($plantillaPath);
        $spreadsheet->setActiveSheetIndex(0);
        $sheet = $spreadsheet->getActiveSheet();

        $nombreInstitucion = $inst['in_nombre'] ?? '';

        $sheet->setCellValue('A1', $nombreInstitucion)
            ->setCellValue('A2', 'REPORTE DEL PERIODO LECTIVO ' . $nombrePeriodo)
            ->setCellValue('A3', 'CURSO: ' . $nombreParalelo);

        // Cabecera de asignaturas en Fila 5 (desde columna C = índice 3)
        $rowAsignatura = 5;
        $colIdx = 3;
        foreach ($asignaturas as $asig) {
            $colStr = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->setCellValue($colStr . $rowAsignatura, $asig['as_abreviatura']);
            $colIdx++;
        }
        $colPromedioStr = Coordinate::stringFromColumnIndex($colIdx);
        $sheet->setCellValue($colPromedioStr . $rowAsignatura, 'PROM.');

        // Rellenado de estudiantes desde Fila 6
        $row = 6;
        $contador = 1;

        foreach ($filas as $est) {
            $sheet->setCellValue('A' . $row, $contador++)
                ->setCellValue('B' . $row, $est['nombre_completo']);

            $cIdx = 3;
            foreach ($est['promedios_asignaturas'] as $promAsig) {
                $colStr = Coordinate::stringFromColumnIndex($cIdx);
                $sheet->setCellValue($colStr . $row, $promAsig);
                $cIdx++;
            }

            $sheet->setCellValue($colPromedioStr . $row, $est['promedio_anual_general']);
            $row++;
        }

        $filename = 'CUADRO ANUAL EXCEL ' . str_replace('"', '', $nombreParalelo) . ' ' . $nombrePeriodo . '.xls';

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($spreadsheet, 'Xls');
        $writer->save('php://output');
        exit;
    }
}
