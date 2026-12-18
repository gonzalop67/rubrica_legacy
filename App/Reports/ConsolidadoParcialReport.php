<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class ConsolidadoParcialReport
{
    protected array $institucion;

    public function __construct(array $institucion)
    {
        $this->institucion = $institucion;
    }

    public function generar(array $data): void
    {
        $nombreInstitucion      = $this->institucion['in_nombre'] ?? '';
        $nombreRector           = $this->institucion['in_nom_rector'] ?? '';
        $nombreSecretario       = $this->institucion['in_nom_secretario'] ?? '';
        $inLogo                 = $this->institucion['in_logo'] ?? '';

        $nombreAporteEvaluacion = $data['nombre_aporte'];
        $nombreParalelo         = $data['nombre_paralelo'];
        $nombrePeriodoLectivo   = $data['nombre_periodo_lectivo'];
        $jornada                = $data['jornada'];
        $ciclo                  = $data['ciclo'];
        $asignaturas            = $data['asignaturas'];
        $filasEstudiantes       = $data['filas_estudiantes'];
        $contNotasValidas       = $data['cont_notas_validas'];
        $docentes               = $data['docentes'];

        $numAsignaturas       = count($asignaturas);
        $colInicioAsignaturas = 3; // Columna C

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Consolidado');

        $estiloCabeceraMatriz = [
            'borders'   => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'font'      => ['bold' => true, 'size' => 9]
        ];

        $estiloBordeDelgado = [
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']]]
        ];

        // Logos
        $logoGobierno = RAIZ_PROYECTO . '/public/img/logo-presidencia-noboa.jpg';
        if (!file_exists($logoGobierno)) {
            $logoGobierno = RAIZ_PROYECTO . '/legacy/php_excel/logo-presidencia-noboa.jpg';
        }
        if (file_exists($logoGobierno)) {
            $drawing = new Drawing();
            $drawing->setName('Logo del Gobierno');
            $drawing->setPath($logoGobierno);
            $drawing->setHeight(50);
            $drawing->setCoordinates('A1');
            $drawing->setWorksheet($sheet);
        }

        $logoInstitucionPath = RAIZ_PROYECTO . '/public/uploads/' . $inLogo;
        if ($inLogo !== '' && file_exists($logoInstitucionPath) && $numAsignaturas > 0) {
            $drawing2 = new Drawing();
            $drawing2->setName('Logo de la Institucion');
            $drawing2->setPath($logoInstitucionPath);
            $drawing2->setHeight(100);
            $colUltimaLetra = Coordinate::stringFromColumnIndex($colInicioAsignaturas + $numAsignaturas - 1);
            $drawing2->setCoordinates($colUltimaLetra . '1');
            $drawing2->setWorksheet($sheet);
        }

        // Encabezados principales
        $sheet->setCellValue('A1', $nombreInstitucion)
              ->setCellValue('A2', 'REPORTE CONSOLIDADO DEL ' . $nombreAporteEvaluacion)
              ->setCellValue('A3', 'CURSO: ' . $nombreParalelo . ' (' . $nombrePeriodoLectivo . ')')
              ->setCellValue('C5', 'JORNADA ' . $jornada)
              ->setCellValue('G5', 'CICLO: ' . $ciclo);

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(18);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('C5')->getFont()->setBold(true);
        $sheet->getStyle('G5')->getFont()->setBold(true);

        // Cabecera de matriz (Fila 6)
        $rowAsignatura = 6;
        $sheet->setCellValue('A' . $rowAsignatura, 'Nro.');
        $sheet->setCellValue('B' . $rowAsignatura, 'Nómina');
        $sheet->getStyle('A' . $rowAsignatura)->applyFromArray($estiloCabeceraMatriz);
        $sheet->getStyle('B' . $rowAsignatura)->applyFromArray($estiloCabeceraMatriz);

        foreach ($asignaturas as $idx => $asig) {
            $colLetra = Coordinate::stringFromColumnIndex($colInicioAsignaturas + $idx);
            $sheet->setCellValue($colLetra . $rowAsignatura, $asig['as_nombre']);
            $sheet->getStyle($colLetra . $rowAsignatura)->applyFromArray($estiloCabeceraMatriz);
            $sheet->getStyle($colLetra . $rowAsignatura)->getAlignment()->setTextRotation(90);
        }

        $sheet->getRowDimension($rowAsignatura)->setRowHeight(90);

        $colPromedioNum   = $colInicioAsignaturas + $numAsignaturas;
        $colPromedioLetra = Coordinate::stringFromColumnIndex($colPromedioNum);

        $sheet->getStyle($colPromedioLetra . $rowAsignatura)->applyFromArray($estiloCabeceraMatriz);
        $sheet->setCellValue($colPromedioLetra . $rowAsignatura, 'PROMEDIO');
        $sheet->getStyle($colPromedioLetra . $rowAsignatura)->getAlignment()->setTextRotation(90);

        foreach ([1, 2, 3] as $filaTitulo) {
            $sheet->mergeCells("A{$filaTitulo}:{$colPromedioLetra}{$filaTitulo}");
            $sheet->getStyle("A{$filaTitulo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Nómina de estudiantes
        $filaBase = 7;
        $row = $filaBase;

        foreach ($filasEstudiantes as $fila) {
            $sheet->setCellValue('A' . $row, $row - $filaBase + 1);
            $sheet->setCellValue('B' . $row, $fila['nombre']);
            $sheet->getStyle('A' . $row)->applyFromArray($estiloBordeDelgado);
            $sheet->getStyle('B' . $row)->applyFromArray($estiloBordeDelgado);

            foreach ($fila['notas'] as $idx => $valorCelda) {
                $colLetraActual = Coordinate::stringFromColumnIndex($colInicioAsignaturas + $idx);
                $sheet->getStyle($colLetraActual . $row)->applyFromArray($estiloBordeDelgado);
                $sheet->setCellValue($colLetraActual . $row, $valorCelda);
            }

            $sheet->getStyle($colPromedioLetra . $row)->applyFromArray($estiloBordeDelgado);
            $sheet->setCellValue($colPromedioLetra . $row, $fila['promedio']);

            $row++;
        }

        // Fila final PROMEDIOS
        if (count($filasEstudiantes) > 0) {
            $sheet->setCellValue('B' . $row, 'PROMEDIOS');
            $sheet->getStyle('A' . $row)->applyFromArray($estiloBordeDelgado);
            $sheet->getStyle('B' . $row)->applyFromArray([
                'font'      => ['bold' => true, 'size' => 11],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']]]
            ]);

            for ($col = 0; $col < $numAsignaturas; $col++) {
                $colLetraActual = Coordinate::stringFromColumnIndex($colInicioAsignaturas + $col);
                if (($contNotasValidas[$col] ?? 0) > 0) {
                    $sheet->getStyle($colLetraActual . $row)->applyFromArray($estiloBordeDelgado);
                    $formula = "SUM({$colLetraActual}{$filaBase}:{$colLetraActual}" . ($row - 1) . ")/" . $contNotasValidas[$col];
                    $sheet->setCellValue($colLetraActual . $row, "=TRUNC({$formula}, 4)");
                    $sheet->getStyle($colLetraActual . $row)->getNumberFormat()->setFormatCode('0.0000');
                }
            }
        }

        // Firmas
        $filaFirmasNombres = $row + 6;
        $filaFirmasCargos  = $filaFirmasNombres + 1;

        $sheet->setCellValue("C{$filaFirmasNombres}", $nombreRector);
        $sheet->setCellValue("C{$filaFirmasCargos}", 'RECTOR(A)');
        $sheet->mergeCells("C{$filaFirmasNombres}:E{$filaFirmasNombres}");
        $sheet->mergeCells("C{$filaFirmasCargos}:E{$filaFirmasCargos}");

        $sheet->setCellValue("I{$filaFirmasNombres}", $nombreSecretario);
        $sheet->setCellValue("I{$filaFirmasCargos}", 'SECRETARIO(A)');
        $sheet->mergeCells("I{$filaFirmasNombres}:K{$filaFirmasNombres}");
        $sheet->mergeCells("I{$filaFirmasCargos}:K{$filaFirmasCargos}");

        $estiloTextosFirmas = [
            'font'      => ['bold' => true, 'size' => 10],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER]
        ];
        $estiloLineaFirma = [
            'borders' => ['top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']]]
        ];

        $sheet->getStyle("C{$filaFirmasNombres}:E{$filaFirmasCargos}")->applyFromArray($estiloTextosFirmas);
        $sheet->getStyle("I{$filaFirmasNombres}:K{$filaFirmasCargos}")->applyFromArray($estiloTextosFirmas);
        $sheet->getStyle("C{$filaFirmasNombres}:E{$filaFirmasNombres}")->applyFromArray($estiloLineaFirma);
        $sheet->getStyle("I{$filaFirmasNombres}:K{$filaFirmasNombres}")->applyFromArray($estiloLineaFirma);

        // Segunda hoja: Docentes
        $spreadsheet->createSheet();
        $spreadsheet->setActiveSheetIndex(1);
        $sheetDocentes = $spreadsheet->getActiveSheet();
        $sheetDocentes->setTitle('Docentes');

        $filaBaseDoc = 4;
        $rowDoc      = $filaBaseDoc;

        foreach ($docentes as $doc) {
            $profesor = trim(($doc['us_titulo'] ?? '') . ' ' . ($doc['us_apellidos'] ?? '') . ' ' . ($doc['us_nombres'] ?? ''));
            $sheetDocentes->setCellValue('B' . $rowDoc, $doc['as_nombre']);
            $sheetDocentes->setCellValue('C' . $rowDoc, $profesor);

            foreach (['B', 'C'] as $colDoc) {
                $sheetDocentes->getStyle($colDoc . $rowDoc)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetDocentes->getStyle($colDoc . $rowDoc)->applyFromArray($estiloBordeDelgado);
                $sheetDocentes->getColumnDimension($colDoc)->setAutoSize(true);
            }
            $rowDoc++;
        }

        $estiloBordeGrueso = [
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['argb' => '000000']]]
        ];

        $sheetDocentes->setCellValue('B2', 'LISTA DE DOCENTES');
        $sheetDocentes->mergeCells('B2:C2');
        $sheetDocentes->getStyle('B2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheetDocentes->getStyle('B2')->getFont()->setName('Arial')->setSize(12)->setBold(true);

        $sheetDocentes->setCellValue('B3', 'ASIGNATURA');
        $sheetDocentes->setCellValue('C3', 'DOCENTE');
        $sheetDocentes->getStyle('B3:C3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheetDocentes->getStyle('B3:C3')->getFont()->setName('Arial')->setSize(11)->setBold(true);

        $sheetDocentes->getStyle('B2:C2')->applyFromArray($estiloBordeGrueso);
        $sheetDocentes->getStyle('B3')->applyFromArray($estiloBordeGrueso);
        $sheetDocentes->getStyle('C3')->applyFromArray($estiloBordeGrueso);

        if (count($docentes) > 0) {
            $ultimaFilaDoc = $rowDoc - 1;
            $sheetDocentes->getStyle("B{$filaBaseDoc}:B{$ultimaFilaDoc}")->applyFromArray($estiloBordeGrueso);
            $sheetDocentes->getStyle("C{$filaBaseDoc}:C{$ultimaFilaDoc}")->applyFromArray($estiloBordeGrueso);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $sheet->getColumnDimension('B')->setAutoSize(true);

        $filename = 'CUADRO PARCIALES ' . str_replace('"', '', $nombreParalelo) . ' ' . $nombreAporteEvaluacion . ' (' . $nombrePeriodoLectivo . ').xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
}
