<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class CuadroSubperiodoReport
{
    protected array $institucion;

    public function __construct(array $institucion)
    {
        $this->institucion = $institucion;
    }

    public function generar(array $data): void
    {
        $nombreInstitucion       = $this->institucion['in_nombre'] ?? '';
        $nombreRector            = $this->institucion['in_nom_rector'] ?? '';
        $nombreSecretario        = $this->institucion['in_nom_secretario'] ?? '';
        $inLogo                  = $this->institucion['in_logo'] ?? '';

        $nombrePeriodoEvaluacion = $data['nombre_periodo_eval'];
        $nombreCurso             = $data['nombre_curso'];
        $nombreParalelo          = $data['nombre_paralelo'];
        $nombrePeriodoLectivo    = $data['nombre_periodo_lectivo'];
        $jornada                 = $data['jornada'];
        $ciclo                   = $data['ciclo'];
        $asignaturas             = $data['asignaturas'];
        $filasEstudiantes        = $data['filas_estudiantes'];
        $contNotasValidas        = $data['cont_notas_validas'];
        $cuantitativas           = $data['cuantitativas'];
        $docentes                = $data['docentes'];

        $plantillaPath = RAIZ_PROYECTO . '/resources/templates/CUADRO SUBPERIODO.xls';

        if (!file_exists($plantillaPath)) {
            http_response_code(500);
            exit('Error: No se encontró la plantilla del reporte en resources/templates.');
        }

        $objReader   = IOFactory::createReader('Xls');
        $objPHPExcel = $objReader->load($plantillaPath);

        $objPHPExcel->setActiveSheetIndex(0);
        $sheet = $objPHPExcel->getActiveSheet();

        // Logo del Gobierno
        $logoGobierno = RAIZ_PROYECTO . '/public/img/logo-presidencia-noboa.jpg';
        if (file_exists($logoGobierno)) {
            $drawing = new Drawing();
            $drawing->setName('Logo del Gobierno');
            $drawing->setPath($logoGobierno);
            $drawing->setHeight(50);
            $drawing->setCoordinates('A1');
            $drawing->setWorksheet($sheet);
        }

        // Logo de la Institución
        $logoInstitucionPath = RAIZ_PROYECTO . '/public/uploads/' . $inLogo;
        if ($inLogo !== '' && file_exists($logoInstitucionPath)) {
            $drawing2 = new Drawing();
            $drawing2->setName('Logo de la Institucion');
            $drawing2->setDescription('Logo Institucion');
            $drawing2->setPath($logoInstitucionPath);
            $drawing2->setHeight(80);
            $drawing2->setCoordinates('W1');
            $drawing2->setWorksheet($sheet);
        }

        $sheet->setCellValue('A1', $nombreInstitucion)
            ->setCellValue('A3', 'CUADRO DE CALIFICACIONES - ' . $nombrePeriodoEvaluacion)
            ->setCellValue('B62', $nombreRector)
            ->setCellValue('W62', $nombreSecretario)
            ->setCellValue('A4', $nombreCurso)
            ->setCellValue('A5', 'AÑO LECTIVO: ' . $nombrePeriodoLectivo)
            ->setCellValue('W7', $jornada)
            ->setCellValue('B7', 'CICLO: ' . $ciclo);

        $sheet->setTitle(mb_substr($nombrePeriodoEvaluacion, 0, 31));

        $colAsignaturas = ['C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V'];

        // Nombres de asignaturas
        $rowAsignatura   = 8;
        $contAsignaturas = 0;
        foreach ($asignaturas as $asig) {
            if (!isset($colAsignaturas[$contAsignaturas])) {
                break;
            }
            $sheet->setCellValue($colAsignaturas[$contAsignaturas] . $rowAsignatura, $asig['as_nombre']);
            $contAsignaturas++;
        }

        // Nómina de estudiantes
        $numTotalEstudiantes = count($filasEstudiantes);
        $filaBase            = 10;
        $row                 = $filaBase;

        foreach ($filasEstudiantes as $fila) {
            $sheet->setCellValue('B' . $row, $fila['nombre']);

            if ($fila['observacion'] !== '') {
                $sheet->setCellValue('Y' . $row, $fila['observacion']);
            }

            foreach ($fila['notas'] as $idx => $valorNota) {
                if (isset($colAsignaturas[$idx])) {
                    $sheet->setCellValue($colAsignaturas[$idx] . $row, $valorNota);
                }
            }

            // Promedio general del estudiante en la columna W
            $sheet->setCellValue('W' . $row, $fila['promedio']);
            $sheet->setCellValue('X' . $row, $fila['comportamiento']);
            $row++;
        }

        // Eliminar filas excedentes
        if ($numTotalEstudiantes < 50) {
            $sheet->removeRow($row, $filaBase + 50 - $row);
        }

        // Fórmulas de promedios generales por asignatura
        $sumaPromedios = 0.0;
        for ($col = 0; $col < $contAsignaturas; $col++) {
            if (($contNotasValidas[$col] ?? 0) > 0 && isset($colAsignaturas[$col])) {
                $celda = $colAsignaturas[$col] . $row;
                $sheet->setCellValue(
                    $celda,
                    "=SUM(" . $colAsignaturas[$col] . $filaBase . ":" . $colAsignaturas[$col] . ($row - 1) . ")/" . $contNotasValidas[$col]
                );
                $cellValue = (float) $sheet->getCell($celda)->getCalculatedValue();
                $sumaPromedios += $cellValue;
            }
        }

        // Promedio general del curso en la columna W antes de eliminar columnas sobrantes
        if ($cuantitativas > 0) {
            $promedioCurso = floor((($sumaPromedios / $cuantitativas) + 0.000001) * 100) / 100;
            $sheet->setCellValue('W' . $row, $promedioCurso);
        }

        // Eliminar columnas excedentes
        if ($contAsignaturas < 20 && isset($colAsignaturas[$contAsignaturas])) {
            $sheet->removeColumn($colAsignaturas[$contAsignaturas], 20 - $contAsignaturas);
        }

        // Hoja 2: Lista de Docentes
        $objPHPExcel->setActiveSheetIndex(1);
        $sheetDocentes = $objPHPExcel->getActiveSheet();

        $numTotalDocentes = count($docentes);
        if ($numTotalDocentes > 0) {
            $filaBaseDoc = 4;
            $rowDoc      = $filaBaseDoc;

            $estiloBordeDelgado = [
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']]]
            ];
            $estiloBordeGrueso = [
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['argb' => '000000']]]
            ];

            foreach ($docentes as $doc) {
                $profesor = trim(($doc['us_titulo'] ?? '') . ' ' . ($doc['us_apellidos'] ?? '') . ' ' . ($doc['us_nombres'] ?? ''));

                $sheetDocentes->setCellValue('B' . $rowDoc, $doc['as_nombre']);
                $sheetDocentes->mergeCells("B{$rowDoc}:C{$rowDoc}");
                $sheetDocentes->getStyle('B' . $rowDoc)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetDocentes->getStyle("B{$rowDoc}:C{$rowDoc}")->applyFromArray($estiloBordeDelgado);

                $sheetDocentes->setCellValue('D' . $rowDoc, $profesor);
                $sheetDocentes->mergeCells("D{$rowDoc}:E{$rowDoc}");
                $sheetDocentes->getStyle('D' . $rowDoc)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetDocentes->getStyle("D{$rowDoc}:E{$rowDoc}")->applyFromArray($estiloBordeDelgado);

                $rowDoc++;
            }

            $ultimaFilaDoc = $rowDoc - 1;
            $sheetDocentes->getStyle('B2:E2')->applyFromArray($estiloBordeGrueso);
            $sheetDocentes->getStyle('B3:C3')->applyFromArray($estiloBordeGrueso);
            $sheetDocentes->getStyle('D3:E3')->applyFromArray($estiloBordeGrueso);
            $sheetDocentes->getStyle("B{$filaBaseDoc}:C{$ultimaFilaDoc}")->applyFromArray($estiloBordeGrueso);
            $sheetDocentes->getStyle("D{$filaBaseDoc}:E{$ultimaFilaDoc}")->applyFromArray($estiloBordeGrueso);
        }

        $objPHPExcel->setActiveSheetIndex(0);

        $filename = "CUADRO {$nombrePeriodoEvaluacion} {$nombreCurso} - {$nombrePeriodoLectivo}.xls";

        header('Content-Type: application/x-msexcel');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($objPHPExcel, 'Xls');
        $writer->save('php://output');
        exit;
    }
}
