<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class CuadroAnualReport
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

        $nombreCurso          = $data['nombre_curso'];
        $nombrePeriodoLectivo = $data['nombre_periodo_lectivo'];
        $jornada              = $data['jornada'];
        $asignaturas          = $data['asignaturas'];
        $periodosPrincipales  = $data['periodos_principales'];
        $filasEstudiantes     = $data['filas_estudiantes'];

        $plantillaPath = RAIZ_PROYECTO . '/resources/templates/CUADRO ANUAL.xls';
        if (!file_exists($plantillaPath)) {
            http_response_code(500);
            exit('Error: No se encontró la plantilla CUADRO ANUAL.xls en resources/templates.');
        }

        $reader      = IOFactory::createReader('Xls');
        $spreadsheet = $reader->load($plantillaPath);
        $spreadsheet->setActiveSheetIndex(0);
        $sheet       = $spreadsheet->getActiveSheet();

        $numAsignaturas  = count($asignaturas);
        $numPeriodos     = count($periodosPrincipales);
        $colsPorMateria  = $numPeriodos + 1; // Periodos principales + P. F.
        $colInicioIdx    = 3; // Columna C

        // Columnas finales: PROM. ANUAL y COMPORT. ANUAL
        $colPromAnualIdx = $colInicioIdx + ($numAsignaturas * $colsPorMateria);
        $colCompAnualIdx = $colPromAnualIdx + 1;
        $colUltimaLetra  = Coordinate::stringFromColumnIndex($colCompAnualIdx);

        // 1. Logos (Gobierno en A1 e Institución en la última columna)
        $logoGobierno = RAIZ_PROYECTO . '/public/img/logo-presidencia-noboa.jpg';
        if (file_exists($logoGobierno)) {
            $drawingGob = new Drawing();
            $drawingGob->setName('Logo del Gobierno');
            $drawingGob->setPath($logoGobierno);
            $drawingGob->setHeight(45);
            $drawingGob->setCoordinates('A1');
            $drawingGob->setWorksheet($sheet);
        }

        $logoInstitucionPath = RAIZ_PROYECTO . '/public/uploads/' . $inLogo;
        if ($inLogo !== '' && file_exists($logoInstitucionPath)) {
            $drawingInst = new Drawing();
            $drawingInst->setName('Logo de la Institucion');
            $drawingInst->setPath($logoInstitucionPath);
            $drawingInst->setHeight(55);
            $drawingInst->setCoordinates($colUltimaLetra . '1');
            $drawingInst->setWorksheet($sheet);
        }

        // 2. Descombinar dinámicamente cualquier celda combinada en las filas 1 a 7 (excepto A6:A7 y B6:B7)
        foreach ($sheet->getMergeCells() as $rango) {
            if (preg_match('/^[A-Z]+([1-7]):[A-Z]+([1-7])$/', $rango) && $rango !== 'A6:A7' && $rango !== 'B6:B7') {
                $sheet->unmergeCells($rango);
            }
        }

        // 3. Encabezados principales (Filas 1 a 5)
        $sheet->setCellValue('A1', $nombreInstitucion)
              ->setCellValue('A2', 'CUADRO DE CALIFICACIONES ANUALES')
              ->setCellValue('A3', 'AÑO LECTIVO ' . $nombrePeriodoLectivo)
              ->setCellValue('A4', 'CURSO: ' . $nombreCurso);

        foreach ([1, 2, 3, 4] as $filaTitulo) {
            $sheet->mergeCells("A{$filaTitulo}:{$colUltimaLetra}{$filaTitulo}");
            $sheet->getStyle("A{$filaTitulo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $colJornadaLetra = Coordinate::stringFromColumnIndex(max(3, $colPromAnualIdx - 4));
        $sheet->setCellValue("{$colJornadaLetra}5", 'JORNADA ' . mb_strtoupper($jornada, 'UTF-8'));

        $estiloCabecera = [
            'font'      => ['bold' => true, 'size' => 8],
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

        // 4. Construir cabeceras de asignaturas (Fila 6) y subperiodos + P. F. (Fila 7)
        $colActualIdx      = $colInicioIdx;
        $maxLongitudNombre = 0;

        foreach ($asignaturas as $asig) {
            $nombreAsig = (string) $asig['as_nombre'];
            $len        = mb_strlen($nombreAsig, 'UTF-8');
            if ($len > $maxLongitudNombre) {
                $maxLongitudNombre = $len;
            }

            $colIniAsigLetra = Coordinate::stringFromColumnIndex($colActualIdx);
            $colFinAsigLetra = Coordinate::stringFromColumnIndex($colActualIdx + $colsPorMateria - 1);

            $sheet->mergeCells("{$colIniAsigLetra}6:{$colFinAsigLetra}6");
            $sheet->setCellValue("{$colIniAsigLetra}6", $nombreAsig);
            $sheet->getStyle("{$colIniAsigLetra}6:{$colFinAsigLetra}6")->applyFromArray($estiloCabecera);

            // Subcolumnas de periodos principales
            foreach ($periodosPrincipales as $pIdx => $periodo) {
                $colSubLetra = Coordinate::stringFromColumnIndex($colActualIdx + $pIdx);
                $etiqueta    = !empty($periodo['pe_abreviatura']) ? $periodo['pe_abreviatura'] : $periodo['pe_nombre'];
                $sheet->setCellValue("{$colSubLetra}7", $etiqueta);
                $sheet->getStyle("{$colSubLetra}7")->applyFromArray($estiloCabecera);
                $sheet->getColumnDimension($colSubLetra)->setWidth(6);
            }

            // Subcolumna Promedio Final de la asignatura (P. F.)
            $colPFLetra = Coordinate::stringFromColumnIndex($colActualIdx + $numPeriodos);
            $sheet->setCellValue("{$colPFLetra}7", 'P. F.');
            $sheet->getStyle("{$colPFLetra}7")->applyFromArray($estiloCabecera);
            $sheet->getColumnDimension($colPFLetra)->setWidth(6);

            $colActualIdx += $colsPorMateria;
        }

        // Ajustar dinámicamente el alto de la fila 6 según la asignatura más larga
        $altoFila6 = 24;
        if ($maxLongitudNombre > 35) {
            $altoFila6 = 46;
        } elseif ($maxLongitudNombre > 20) {
            $altoFila6 = 36;
        }
        $sheet->getRowDimension(6)->setRowHeight($altoFila6);

        // 5. Cabeceras PROM. ANUAL y COMPORT. ANUAL (Filas 6 y 7 combinadas)
        $colPromAnualLetra = Coordinate::stringFromColumnIndex($colPromAnualIdx);
        $colCompAnualLetra = Coordinate::stringFromColumnIndex($colCompAnualIdx);

        $sheet->mergeCells("{$colPromAnualLetra}6:{$colPromAnualLetra}7");
        $sheet->setCellValue("{$colPromAnualLetra}6", 'PROM. ANUAL');
        $sheet->getStyle("{$colPromAnualLetra}6:{$colPromAnualLetra}7")->applyFromArray($estiloCabecera);
        $sheet->getColumnDimension($colPromAnualLetra)->setWidth(9);

        $sheet->mergeCells("{$colCompAnualLetra}6:{$colCompAnualLetra}7");
        $sheet->setCellValue("{$colCompAnualLetra}6", 'COMPORT. ANUAL');
        $sheet->getStyle("{$colCompAnualLetra}6:{$colCompAnualLetra}7")->applyFromArray($estiloCabecera);
        $sheet->getColumnDimension($colCompAnualLetra)->setWidth(11);

        // 6. Llenado de estudiantes (desde fila 8)
        $filaBase          = 8;
        $maxFilasPlantilla = 50;
        $totalEstudiantes  = count($filasEstudiantes);

        foreach ($filasEstudiantes as $idx => $fila) {
            $row = $filaBase + $idx;

            $sheet->setCellValue("A{$row}", $idx + 1);
            $sheet->setCellValue("B{$row}", $fila['nombre']);
            $sheet->getStyle("A{$row}")->applyFromArray($estiloCelda)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}")->applyFromArray($estiloCelda);

            foreach ($fila['celdas'] as $cIdx => $valor) {
                $colLetra = Coordinate::stringFromColumnIndex($colInicioIdx + $cIdx);
                $sheet->setCellValue("{$colLetra}{$row}", $valor);
                $sheet->getStyle("{$colLetra}{$row}")->applyFromArray($estiloCelda)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                if ($valor !== '') {
                    $sheet->getStyle("{$colLetra}{$row}")->getNumberFormat()->setFormatCode('0.00');
                }
            }

            // PROM. ANUAL
            $sheet->setCellValue("{$colPromAnualLetra}{$row}", $fila['promedio_anual']);
            $sheet->getStyle("{$colPromAnualLetra}{$row}")->applyFromArray($estiloCelda)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            if ($fila['promedio_anual'] !== '') {
                $sheet->getStyle("{$colPromAnualLetra}{$row}")->getNumberFormat()->setFormatCode('0.00');
                $sheet->getStyle("{$colPromAnualLetra}{$row}")->getFont()->setBold(true);
            }

            // COMPORT. ANUAL
            $sheet->setCellValue("{$colCompAnualLetra}{$row}", $fila['comportamiento']);
            $sheet->getStyle("{$colCompAnualLetra}{$row}")->applyFromArray($estiloCelda)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // 7. Eliminar filas vacías sobrantes de la plantilla (filas 8 a 57) para acercar las firmas
        if ($totalEstudiantes < $maxFilasPlantilla) {
            $filaInicioBorrar = $filaBase + $totalEstudiantes;
            $cantidadBorrar   = $maxFilasPlantilla - $totalEstudiantes;
            $sheet->removeRow($filaInicioBorrar, $cantidadBorrar);
        }

        // 8. Bloque de firmas (dos filas más abajo + línea superior y cargos centrados)
        $filaFinTabla     = $filaBase + $totalEstudiantes - 1;
        $filaFirmasNombre = $filaFinTabla + 5;
        $filaFirmasCargo  = $filaFirmasNombre + 1;

        // Limpiar cualquier residuo de firmas anteriores de la plantilla entre filaFinTabla + 1 y filaFirmasCargo + 2
        for ($f = $filaFinTabla + 1; $f <= $filaFirmasCargo + 2; $f++) {
            for ($c = 1; $c <= $colCompAnualIdx; $c++) {
                $letraLimpiar = Coordinate::stringFromColumnIndex($c);
                $sheet->setCellValue("{$letraLimpiar}{$f}", '');
            }
        }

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

        // Firma Rector(a) (Columna C a G)
        $sheet->mergeCells("C{$filaFirmasNombre}:G{$filaFirmasNombre}");
        $sheet->mergeCells("C{$filaFirmasCargo}:G{$filaFirmasCargo}");
        $sheet->setCellValue("C{$filaFirmasNombre}", $nombreRector);
        $sheet->setCellValue("C{$filaFirmasCargo}", 'RECTOR/A');
        $sheet->getStyle("C{$filaFirmasNombre}:G{$filaFirmasCargo}")->applyFromArray($estiloTextoFirma);
        $sheet->getStyle("C{$filaFirmasNombre}:G{$filaFirmasNombre}")->applyFromArray($estiloLineaFirma);

        // Firma Secretario(a) (5 columnas antes del final, o desde I si hay pocas materias)
        $colSecIniIdx = max(9, $colCompAnualIdx - 5);
        $colSecFinIdx = $colSecIniIdx + 4;
        $colSecIni    = Coordinate::stringFromColumnIndex($colSecIniIdx);
        $colSecFin    = Coordinate::stringFromColumnIndex($colSecFinIdx);

        $sheet->mergeCells("{$colSecIni}{$filaFirmasNombre}:{$colSecFin}{$filaFirmasNombre}");
        $sheet->mergeCells("{$colSecIni}{$filaFirmasCargo}:{$colSecFin}{$filaFirmasCargo}");
        $sheet->setCellValue("{$colSecIni}{$filaFirmasNombre}", $nombreSecretario);
        $sheet->setCellValue("{$colSecIni}{$filaFirmasCargo}", 'SECRETARIO/A');
        $sheet->getStyle("{$colSecIni}{$filaFirmasNombre}:{$colSecFin}{$filaFirmasCargo}")->applyFromArray($estiloTextoFirma);
        $sheet->getStyle("{$colSecIni}{$filaFirmasNombre}:{$colSecFin}{$filaFirmasNombre}")->applyFromArray($estiloLineaFirma);

        // 9. Congelar paneles desde C8 (mantiene fijas filas 1-7 y columnas A-B)
        $sheet->freezePane('C8');

        $filename = 'CUADRO ANUAL ' . str_replace('"', '', $nombreCurso) . ' (' . $nombrePeriodoLectivo . ').xls';

        header('Content-Type: application/x-msexcel');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($spreadsheet, 'Xls');
        $writer->save('php://output');
        exit;
    }
}
