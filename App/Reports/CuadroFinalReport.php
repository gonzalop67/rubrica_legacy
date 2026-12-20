<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class CuadroFinalReport
{
    protected array $institucion;

    public function __construct(array $institucion)
    {
        $this->institucion = $institucion;
    }

    public function generar(array $data): void
    {
        $nombreInstitucion    = $this->institucion['in_nombre'] ?? '';
        $nombreRector         = $this->institucion['in_nom_rector'] ?? '';
        $nombreSecretario     = $this->institucion['in_nom_secretario'] ?? '';
        $inLogo               = $this->institucion['in_logo'] ?? '';
        $generoRector         = (($this->institucion['in_genero_rector'] ?? 'M') === 'M') ? 'RECTOR' : 'RECTORA';
        $generoSecretario     = (($this->institucion['in_genero_secretario'] ?? 'M') === 'M') ? 'SECRETARIO' : 'SECRETARIA';

        $nombreCurso          = $data['nombre_curso'];
        $nomParalelo          = $data['nom_paralelo'];
        $nombreParaleloComp   = $data['nombre_paralelo_completo'];
        $nombrePeriodoLectivo = $data['nombre_periodo_lectivo'];
        $jornada              = $data['jornada'] ?? '';
        $asignaturas          = $data['asignaturas'];
        $filasEstudiantes     = $data['filas_estudiantes'];

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('CUADRO FINAL Y SUPLETORIOS');

        // Configuración de página horizontal ajustada a 1 página de ancho
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);

        $numAsignaturas   = count($asignaturas);
        $colInicioAsigIdx = 4; // Columna D (B=Nº, C=Nómina)
        $colsPorMateria   = 3; // P.A., SUP., P.F.

        // Columnas finales
        $colPromGenIdx = $colInicioAsigIdx + ($numAsignaturas * $colsPorMateria);
        $colCompIdx    = $colPromGenIdx + 1;
        $colObsIdx     = $colPromGenIdx + 2;

        $colPromGenLetra = Coordinate::stringFromColumnIndex($colPromGenIdx);
        $colCompLetra    = Coordinate::stringFromColumnIndex($colCompIdx);
        $colObsLetra     = Coordinate::stringFromColumnIndex($colObsIdx);

        // 1. Logos (Gobierno en B1 e Institución en la penúltima columna)
        $logoGobierno = RAIZ_PROYECTO . '/public/img/logo-presidencia-noboa.jpg';
        if (file_exists($logoGobierno)) {
            $drawingGob = new Drawing();
            $drawingGob->setName('Logo del Gobierno');
            $drawingGob->setPath($logoGobierno);
            $drawingGob->setHeight(45);
            $drawingGob->setCoordinates('B1');
            $drawingGob->setWorksheet($sheet);
        }

        $logoInstitucionPath = RAIZ_PROYECTO . '/public/uploads/' . $inLogo;
        if ($inLogo !== '' && file_exists($logoInstitucionPath)) {
            $drawingInst = new Drawing();
            $drawingInst->setName('Logo de la Institucion');
            $drawingInst->setPath($logoInstitucionPath);
            $drawingInst->setHeight(55);
            $colLogoDerLetra = Coordinate::stringFromColumnIndex(max(4, $colObsIdx - 1));
            $drawingInst->setCoordinates($colLogoDerLetra . '1');
            $drawingInst->setWorksheet($sheet);
        }

        // 2. Encabezados principales (Filas 1 a 4)
        $sheet->setCellValue('B1', $nombreInstitucion)
              ->setCellValue('B2', 'CUADRO FINAL DE CALIFICACIONES Y SUPLETORIOS')
              ->setCellValue('B3', 'AÑO LECTIVO ' . $nombrePeriodoLectivo . ($jornada !== '' ? ' - JORNADA ' . mb_strtoupper($jornada, 'UTF-8') : ''))
              ->setCellValue('B4', $nombreCurso . ' - PARALELO "' . $nomParalelo . '"');

        $sheet->getStyle('B1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('B2')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('B3')->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle('B4')->getFont()->setBold(true)->setSize(10);

        foreach ([1, 2, 3, 4] as $filaTitulo) {
            $sheet->mergeCells("B{$filaTitulo}:{$colObsLetra}{$filaTitulo}");
            $sheet->getStyle("B{$filaTitulo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Estilos
        $estiloCabecera = [
            'font'      => ['bold' => true, 'size' => 8],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E9EDF4']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'borders'   => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000']],
            ],
        ];

        $estiloCelda = [
            'font'      => ['size' => 8],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000']],
            ],
        ];

        // 3. Cabeceras fijas Nº y NÓMINA (Filas 5 y 6)
        $sheet->mergeCells('B5:B6');
        $sheet->setCellValue('B5', 'Nº');
        $sheet->getStyle('B5:B6')->applyFromArray($estiloCabecera);
        $sheet->getColumnDimension('B')->setWidth(5);

        $sheet->mergeCells('C5:C6');
        $sheet->setCellValue('C5', 'APELLIDOS Y NOMBRES');
        $sheet->getStyle('C5:C6')->applyFromArray($estiloCabecera);

        // 4. Cabeceras dinámicas de asignaturas (Fila 5) y subcolumnas P.A., SUP., P.F. (Fila 6)
        $colActualIdx      = $colInicioAsigIdx;
        $maxLongitudNombre = 0;

        foreach ($asignaturas as $asig) {
            $nombreAsig = (string) $asig['as_nombre'];
            $len        = mb_strlen($nombreAsig, 'UTF-8');
            if ($len > $maxLongitudNombre) {
                $maxLongitudNombre = $len;
            }

            $colIniLetra = Coordinate::stringFromColumnIndex($colActualIdx);
            $colSupLetra = Coordinate::stringFromColumnIndex($colActualIdx + 1);
            $colFinLetra = Coordinate::stringFromColumnIndex($colActualIdx + 2);

            $sheet->mergeCells("{$colIniLetra}5:{$colFinLetra}5");
            $sheet->setCellValue("{$colIniLetra}5", $nombreAsig);
            $sheet->getStyle("{$colIniLetra}5:{$colFinLetra}5")->applyFromArray($estiloCabecera);

            $sheet->setCellValue("{$colIniLetra}6", 'P.A.');
            $sheet->setCellValue("{$colSupLetra}6", 'SUP.');
            $sheet->setCellValue("{$colFinLetra}6", 'P.F.');

            $sheet->getStyle("{$colIniLetra}6:{$colFinLetra}6")->applyFromArray($estiloCabecera);

            $sheet->getColumnDimension($colIniLetra)->setWidth(5.5);
            $sheet->getColumnDimension($colSupLetra)->setWidth(5.5);
            $sheet->getColumnDimension($colFinLetra)->setWidth(5.5);

            $colActualIdx += $colsPorMateria;
        }

        // Alto dinámico de fila 5 según longitud del nombre de asignatura
        $altoFila5 = 24;
        if ($maxLongitudNombre > 35) {
            $altoFila5 = 44;
        } elseif ($maxLongitudNombre > 20) {
            $altoFila5 = 34;
        }
        $sheet->getRowDimension(5)->setRowHeight($altoFila5);
        $sheet->getRowDimension(6)->setRowHeight(20);

        // 5. Cabeceras finales: PROMEDIO GENERAL, COMPORTAMIENTO y OBSERVACIONES (Filas 5 y 6)
        $sheet->mergeCells("{$colPromGenLetra}5:{$colPromGenLetra}6");
        $sheet->setCellValue("{$colPromGenLetra}5", 'PROMEDIO GENERAL');
        $sheet->getStyle("{$colPromGenLetra}5:{$colPromGenLetra}6")->applyFromArray($estiloCabecera);
        $sheet->getColumnDimension($colPromGenLetra)->setWidth(10);

        $sheet->mergeCells("{$colCompLetra}5:{$colCompLetra}6");
        $sheet->setCellValue("{$colCompLetra}5", 'COMPORT.');
        $sheet->getStyle("{$colCompLetra}5:{$colCompLetra}6")->applyFromArray($estiloCabecera);
        $sheet->getColumnDimension($colCompLetra)->setWidth(10);

        $sheet->mergeCells("{$colObsLetra}5:{$colObsLetra}6");
        $sheet->setCellValue("{$colObsLetra}5", 'OBSERVACIONES');
        $sheet->getStyle("{$colObsLetra}5:{$colObsLetra}6")->applyFromArray($estiloCabecera);
        $sheet->getColumnDimension($colObsLetra)->setWidth(14);

        // 6. Llenado de estudiantes (desde fila 7)
        $filaBase = 7;
        $row      = $filaBase;

        foreach ($filasEstudiantes as $idx => $fila) {
            $sheet->setCellValue('B' . $row, $idx + 1);
            $sheet->setCellValue('C' . $row, $fila['nombre']);

            $sheet->getStyle('B' . $row)->applyFromArray($estiloCelda)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $row)->applyFromArray($estiloCelda);

            $colDatoIdx = $colInicioAsigIdx;
            foreach ($fila['notas'] as $nota) {
                $colAnual = Coordinate::stringFromColumnIndex($colDatoIdx);
                $colSup   = Coordinate::stringFromColumnIndex($colDatoIdx + 1);
                $colFinal = Coordinate::stringFromColumnIndex($colDatoIdx + 2);

                $sheet->setCellValue($colAnual . $row, $nota['anual']);
                $sheet->setCellValue($colSup . $row, $nota['supletorio']);
                $sheet->setCellValue($colFinal . $row, $nota['final']);

                foreach ([$colAnual, $colSup, $colFinal] as $cLetra) {
                    $sheet->getStyle($cLetra . $row)->applyFromArray($estiloCelda)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                if ($nota['anual'] !== '') {
                    $sheet->getStyle($colAnual . $row)->getNumberFormat()->setFormatCode('0.00');
                }
                if (is_numeric($nota['supletorio'])) {
                    $sheet->getStyle($colSup . $row)->getNumberFormat()->setFormatCode('0.00');
                }
                if ($nota['final'] !== '') {
                    $sheet->getStyle($colFinal . $row)->getNumberFormat()->setFormatCode('0.00');
                    $sheet->getStyle($colFinal . $row)->getFont()->setBold(true);
                }

                $colDatoIdx += $colsPorMateria;
            }

            // Promedio General
            $sheet->setCellValue($colPromGenLetra . $row, $fila['promedio_general']);
            $sheet->getStyle($colPromGenLetra . $row)->applyFromArray($estiloCelda)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            if ($fila['promedio_general'] !== '') {
                $sheet->getStyle($colPromGenLetra . $row)->getNumberFormat()->setFormatCode('0.00');
                $sheet->getStyle($colPromGenLetra . $row)->getFont()->setBold(true);
            }

            // Comportamiento
            $sheet->setCellValue($colCompLetra . $row, $fila['comportamiento']);
            $sheet->getStyle($colCompLetra . $row)->applyFromArray($estiloCelda)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Observaciones
            $sheet->setCellValue($colObsLetra . $row, $fila['observaciones']);
            $sheet->getStyle($colObsLetra . $row)->applyFromArray($estiloCelda)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $row++;
        }

        $sheet->getColumnDimension('C')->setAutoSize(true);

        // 7. Bloque de firmas alineado debajo de la tabla
        $filaFirmasNombre = $row + 4;
        $filaFirmasCargo  = $filaFirmasNombre + 1;

        $estiloTextoFirma = [
            'font'      => ['bold' => true, 'size' => 9],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ];

        $estiloLineaFirma = [
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000']],
            ],
        ];

        // Firma Rector(a) (Columnas D a H)
        $sheet->mergeCells("D{$filaFirmasNombre}:H{$filaFirmasNombre}");
        $sheet->mergeCells("D{$filaFirmasCargo}:H{$filaFirmasCargo}");
        $sheet->setCellValue("D{$filaFirmasNombre}", $nombreRector);
        $sheet->setCellValue("D{$filaFirmasCargo}", $generoRector);
        $sheet->getStyle("D{$filaFirmasNombre}:H{$filaFirmasCargo}")->applyFromArray($estiloTextoFirma);
        $sheet->getStyle("D{$filaFirmasNombre}:H{$filaFirmasNombre}")->applyFromArray($estiloLineaFirma);

        // Firma Secretario(a) (5 columnas al extremo derecho, o desde J si hay pocas materias)
        $colSecIniIdx = max(10, $colObsIdx - 5);
        $colSecFinIdx = $colSecIniIdx + 4;
        $colSecIni    = Coordinate::stringFromColumnIndex($colSecIniIdx);
        $colSecFin    = Coordinate::stringFromColumnIndex($colSecFinIdx);

        $sheet->mergeCells("{$colSecIni}{$filaFirmasNombre}:{$colSecFin}{$filaFirmasNombre}");
        $sheet->mergeCells("{$colSecIni}{$filaFirmasCargo}:{$colSecFin}{$filaFirmasCargo}");
        $sheet->setCellValue("{$colSecIni}{$filaFirmasNombre}", $nombreSecretario);
        $sheet->setCellValue("{$colSecIni}{$filaFirmasCargo}", $generoSecretario);
        $sheet->getStyle("{$colSecIni}{$filaFirmasNombre}:{$colSecFin}{$filaFirmasCargo}")->applyFromArray($estiloTextoFirma);
        $sheet->getStyle("{$colSecIni}{$filaFirmasNombre}:{$colSecFin}{$filaFirmasNombre}")->applyFromArray($estiloLineaFirma);

        // 8. Congelar paneles desde D7 (mantiene fijas filas 1-6 y columnas B-C)
        $sheet->freezePane('D7');

        $filename = 'CUADRO FINAL - ' . str_replace('"', '', $nombreParaleloComp) . ' ' . $nombrePeriodoLectivo . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
}
