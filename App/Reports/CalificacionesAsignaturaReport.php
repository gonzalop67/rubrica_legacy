<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class CalificacionesAsignaturaReport
{
    protected array $institucion;

    public function __construct(array $institucion)
    {
        $this->institucion = $institucion;
    }

    public function generar(array $data): void
    {
        $nombreInstitucion = $this->institucion['in_nombre'] ?? '';
        $inLogo            = $this->institucion['in_logo'] ?? '';

        $info       = $data['info'] ?? [];
        $estructura = $data['estructura'];
        $filas      = $data['filas'];

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Calificaciones');

        $estiloGlobalCabecera = [
            'font'      => ['bold' => true, 'size' => 9, 'name' => 'Arial'],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F2F2']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'AAAAAA']]],
        ];

        $estiloCeldaNormal = [
            'font'      => ['size' => 9, 'name' => 'Arial'],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'AAAAAA']]],
        ];

        $estiloNotaReprobada = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'DD4B39']],
        ];

        $estiloAprobado = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4CAF50']],
        ];

        $estiloSupletorio = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF9800']],
        ];

        $estiloReprobadoFinal = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DD4B39']],
        ];

        // Construcción de cabeceras triples (Filas 7, 8 y 9)
        $filaInicioCabecera = 7;

        $sheet->setCellValue('A' . $filaInicioCabecera, 'Nro.')
            ->mergeCells('A' . $filaInicioCabecera . ':A' . ($filaInicioCabecera + 2));
        $sheet->setCellValue('B' . $filaInicioCabecera, 'Nómina')
            ->mergeCells('B' . $filaInicioCabecera . ':B' . ($filaInicioCabecera + 2));

        $columnaActualNum = 3; // Columna C

        foreach ($estructura as $p) {
            $colInicioBimestre = $columnaActualNum;
            $colFinBimestre    = $colInicioBimestre + $p['total_columnas'] - 1;

            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colInicioBimestre) . $filaInicioCabecera, mb_strtoupper($p['nombre'], 'UTF-8'));
            $sheet->mergeCells(
                Coordinate::stringFromColumnIndex($colInicioBimestre) . $filaInicioCabecera . ':' .
                    Coordinate::stringFromColumnIndex($colFinBimestre) . $filaInicioCabecera
            );

            foreach ($p['aportes'] as $a) {
                $colInicioAporte = $columnaActualNum;
                $colspanAporte   = count($a['insumos']) + ($a['tipo'] === 1 ? 1 : 0);
                $colFinAporte    = $colInicioAporte + $colspanAporte - 1;

                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colInicioAporte) . ($filaInicioCabecera + 1), mb_strtoupper($a['nombre'], 'UTF-8'));
                $sheet->mergeCells(
                    Coordinate::stringFromColumnIndex($colInicioAporte) . ($filaInicioCabecera + 1) . ':' .
                        Coordinate::stringFromColumnIndex($colFinAporte) . ($filaInicioCabecera + 1)
                );

                foreach ($a['insumos'] as $insumo) {
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($columnaActualNum) . ($filaInicioCabecera + 2), mb_strtoupper($insumo['nombre'], 'UTF-8'));
                    $columnaActualNum++;
                }

                if ($a['tipo'] === 1) {
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($columnaActualNum) . ($filaInicioCabecera + 2), 'PROM.');
                    $columnaActualNum++;
                }
            }

            $columnaPromedio = Coordinate::stringFromColumnIndex($columnaActualNum);
            $sheet->setCellValue($columnaPromedio . ($filaInicioCabecera + 1), 'PROMEDIO');
            $sheet->mergeCells($columnaPromedio . ($filaInicioCabecera + 1) . ':' . $columnaPromedio . ($filaInicioCabecera + 2));
            $columnaActualNum++;
        }

        $colPromedioFinal       = $columnaActualNum;
        $colPromedioFinalLetter = Coordinate::stringFromColumnIndex($colPromedioFinal);
        $sheet->setCellValue($colPromedioFinalLetter . $filaInicioCabecera, 'PROMEDIO FINAL');
        $sheet->mergeCells($colPromedioFinalLetter . $filaInicioCabecera . ':' . $colPromedioFinalLetter . ($filaInicioCabecera + 2));

        $colSupletorio       = $columnaActualNum + 1;
        $colSupletorioLetter = Coordinate::stringFromColumnIndex($colSupletorio);
        $sheet->setCellValue($colSupletorioLetter . $filaInicioCabecera, 'SUPLETORIO');
        $sheet->mergeCells($colSupletorioLetter . $filaInicioCabecera . ':' . $colSupletorioLetter . ($filaInicioCabecera + 2));

        $ultimaColumnaLetra = Coordinate::stringFromColumnIndex($colSupletorio);

        // Encabezado Institucional (Filas 1 a 5) y Logos
        $logoGobierno = RAIZ_PROYECTO . '/public/img/logo-presidencia-noboa.jpg';
        if (file_exists($logoGobierno)) {
            $drawingGob = new Drawing();
            $drawingGob->setName('Logo del Gobierno');
            $drawingGob->setPath($logoGobierno);
            $drawingGob->setHeight(45);
            $drawingGob->setCoordinates('A1');
            $drawingGob->setWorksheet($sheet);
        }

        $logoInstPath = RAIZ_PROYECTO . '/public/uploads/' . $inLogo;
        if ($inLogo !== '' && file_exists($logoInstPath)) {
            $drawingInst = new Drawing();
            $drawingInst->setName('Logo de la Institucion');
            $drawingInst->setPath($logoInstPath);
            $drawingInst->setHeight(55);
            $drawingInst->setCoordinates($ultimaColumnaLetra . '1');
            $drawingInst->setWorksheet($sheet);
        }

        $cursoTexto   = !empty($info) ? ($info['cu_nombre'] . ' "' . $info['pa_nombre'] . '" - ' . $info['es_figura']) : '';
        $jornadaTexto = !empty($info['jo_nombre']) ? 'JORNADA ' . mb_strtoupper($info['jo_nombre'], 'UTF-8') : '';
        $periodoTexto = !empty($info) ? ($info['pe_anio_inicio'] . ' - ' . $info['pe_anio_fin']) : '';
        $asigTexto    = $info['as_nombre'] ?? '';
        $docenteTexto = $info['docente'] ?? '';

        $sheet->setCellValue('A1', $nombreInstitucion)
            ->setCellValue('A2', 'REPORTE DE CALIFICACIONES POR ASIGNATURA (' . $periodoTexto . ')')
            ->setCellValue('A3', 'CURSO: ' . $cursoTexto)
            ->setCellValue('A4', 'ASIGNATURA: ' . $asigTexto . ($docenteTexto !== '' ? ' | DOCENTE: ' . $docenteTexto : ''))
            ->setCellValue('A5', $jornadaTexto);

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle('A4')->getFont()->setBold(true)->setSize(9);
        $sheet->getStyle('A5')->getFont()->setBold(true)->setSize(9);

        foreach ([1, 2, 3, 4, 5] as $fTitulo) {
            $sheet->mergeCells("A{$fTitulo}:{$ultimaColumnaLetra}{$fTitulo}");
            $sheet->getStyle("A{$fTitulo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Llenado de estudiantes desde la fila 10
        $filaExcelActual = $filaInicioCabecera + 3;

        foreach ($filas as $idx => $fila) {
            $columnaDataNum = 3;

            $sheet->setCellValue('A' . $filaExcelActual, $idx + 1);
            $sheet->setCellValue('B' . $filaExcelActual, $fila['nombre']);

            foreach ($fila['periodos'] as $per) {
                foreach ($per['aportes'] as $ap) {
                    foreach ($ap['insumos'] as $ins) {
                        $celda = Coordinate::stringFromColumnIndex($columnaDataNum) . $filaExcelActual;
                        $sheet->setCellValue($celda, $ins['texto']);
                        if ($ins['reprobada']) {
                            $sheet->getStyle($celda)->applyFromArray($estiloNotaReprobada);
                        }
                        $columnaDataNum++;
                    }

                    if ($ap['tipo'] === 1) {
                        $celda = Coordinate::stringFromColumnIndex($columnaDataNum) . $filaExcelActual;
                        $sheet->setCellValue($celda, $ap['promedio_texto']);
                        if ($ap['reprobada']) {
                            $sheet->getStyle($celda)->applyFromArray($estiloNotaReprobada);
                        }
                        $columnaDataNum++;
                    }
                }

                $celdaPer = Coordinate::stringFromColumnIndex($columnaDataNum) . $filaExcelActual;
                $sheet->setCellValue($celdaPer, $per['promedio_texto']);
                $sheet->getStyle($celdaPer)->getFont()->setBold(true);
                if ($per['reprobada']) {
                    $sheet->getStyle($celdaPer)->applyFromArray($estiloNotaReprobada);
                }
                $columnaDataNum++;
            }

            // Promedio Final
            $celdaFinal = $colPromedioFinalLetter . $filaExcelActual;
            $sheet->setCellValue($celdaFinal, $fila['promedio_texto']);

            $pf = $fila['promedio_final'];
            if ($pf >= 0 && $pf <= 4) {
                $sheet->getStyle($celdaFinal)->applyFromArray($estiloReprobadoFinal);
            } elseif ($pf > 4 && $pf < 7) {
                $sheet->getStyle($celdaFinal)->applyFromArray($estiloSupletorio);
            } elseif ($pf >= 7) {
                $sheet->getStyle($celdaFinal)->applyFromArray($estiloAprobado);
            }

            // Supletorio
            $celdaSup = $colSupletorioLetter . $filaExcelActual;
            $sheet->setCellValue($celdaSup, $fila['supletorio_texto']);
            if ($fila['supletorio_valor'] > 0 && $fila['supletorio_valor'] < 7) {
                $sheet->getStyle($celdaSup)->applyFromArray($estiloNotaReprobada);
            }

            $filaExcelActual++;
        }

        $ultimaFilaDatos = $filaExcelActual - 1;

        // Aplicar bordes y alineación a toda la tabla
        $sheet->getStyle('A' . ($filaInicioCabecera + 3) . ':' . $ultimaColumnaLetra . $ultimaFilaDatos)->applyFromArray($estiloCeldaNormal);
        $sheet->getStyle('A' . $filaInicioCabecera . ':' . $ultimaColumnaLetra . ($filaInicioCabecera + 2))->applyFromArray($estiloGlobalCabecera);
        $sheet->getStyle('B' . ($filaInicioCabecera + 3) . ':B' . $ultimaFilaDatos)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        // Reaplicar colores de alerta del Promedio Final
        foreach ($filas as $idx => $fila) {
            $filaActual = ($filaInicioCabecera + 3) + $idx;
            $celdaFinal = $colPromedioFinalLetter . $filaActual;
            $pf         = $fila['promedio_final'];

            if ($pf >= 0 && $pf <= 4) {
                $sheet->getStyle($celdaFinal)->applyFromArray($estiloReprobadoFinal);
            } elseif ($pf > 4 && $pf < 7) {
                $sheet->getStyle($celdaFinal)->applyFromArray($estiloSupletorio);
            } elseif ($pf >= 7) {
                $sheet->getStyle($celdaFinal)->applyFromArray($estiloAprobado);
            }
        }

        // ==========================================
        // 5. BLOQUE DE FIRMAS (RECTOR/A Y SECRETARIO/A)
        // ==========================================
        $nombreRector     = $this->institucion['in_nom_rector'] ?? '';
        $nombreSecretario = $this->institucion['in_nom_secretario'] ?? '';
        $cargoRector      = (($this->institucion['in_genero_rector'] ?? 'M') === 'M') ? 'RECTOR' : 'RECTORA';
        $cargoSecretario  = (($this->institucion['in_genero_secretario'] ?? 'M') === 'M') ? 'SECRETARIO' : 'SECRETARIA';

        $filaFirmasNombre = $ultimaFilaDatos + 5;
        $filaFirmasCargo  = $filaFirmasNombre + 1;

        $estiloTextoFirma = [
            'font'      => ['bold' => true, 'size' => 9, 'name' => 'Arial'],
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

        // Firma Rector(a) (Columnas C a F)
        $sheet->mergeCells("C{$filaFirmasNombre}:F{$filaFirmasNombre}");
        $sheet->mergeCells("C{$filaFirmasCargo}:F{$filaFirmasCargo}");
        $sheet->setCellValue("C{$filaFirmasNombre}", $nombreRector);
        $sheet->setCellValue("C{$filaFirmasCargo}", $cargoRector);
        $sheet->getStyle("C{$filaFirmasNombre}:F{$filaFirmasCargo}")->applyFromArray($estiloTextoFirma);
        $sheet->getStyle("C{$filaFirmasNombre}:F{$filaFirmasNombre}")->applyFromArray($estiloLineaFirma);

        // Firma Secretario(a) (4 columnas hacia el extremo derecho, dejando separación mínima)
        $colSecIniIdx = max(8, $colSupletorio - 4);
        $colSecFinIdx = $colSecIniIdx + 3;
        $colSecIni    = Coordinate::stringFromColumnIndex($colSecIniIdx);
        $colSecFin    = Coordinate::stringFromColumnIndex($colSecFinIdx);

        $sheet->mergeCells("{$colSecIni}{$filaFirmasNombre}:{$colSecFin}{$filaFirmasNombre}");
        $sheet->mergeCells("{$colSecIni}{$filaFirmasCargo}:{$colSecFin}{$filaFirmasCargo}");
        $sheet->setCellValue("{$colSecIni}{$filaFirmasNombre}", $nombreSecretario);
        $sheet->setCellValue("{$colSecIni}{$filaFirmasCargo}", $cargoSecretario);
        $sheet->getStyle("{$colSecIni}{$filaFirmasNombre}:{$colSecFin}{$filaFirmasCargo}")->applyFromArray($estiloTextoFirma);
        $sheet->getStyle("{$colSecIni}{$filaFirmasNombre}:{$colSecFin}{$filaFirmasNombre}")->applyFromArray($estiloLineaFirma);

        // Autoancho y congelación de paneles
        for ($i = 1; $i <= $colSupletorio; $i++) {
            $letra = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($letra)->setAutoSize(true);
        }

        $sheet->freezePane('C10');

        // ==========================================
        // 6. NOMBRE DINÁMICO DEL ARCHIVO
        // ==========================================
        $mesesAbrev   = [0, 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $fechaIni     = explode('-', (string) ($info['pe_fecha_inicio'] ?? ''));
        $fechaFin     = explode('-', (string) ($info['pe_fecha_fin'] ?? ''));

        if (count($fechaIni) >= 2 && count($fechaFin) >= 2) {
            $cicloTexto = ($mesesAbrev[(int) $fechaIni[1]] ?? '') . ' ' . $fechaIni[0]
                . ' - ' . ($mesesAbrev[(int) $fechaFin[1]] ?? '') . ' ' . $fechaFin[0];
        } else {
            $cicloTexto = $periodoTexto;
        }

        $partesNombre = array_filter([
            'REPORTE POR ASIGNATURA',
            mb_strtoupper((string) ($info['as_nombre'] ?? ''), 'UTF-8'),
            mb_strtoupper((string) ($info['cu_nombre'] ?? ''), 'UTF-8'),
            mb_strtoupper((string) ($info['es_figura'] ?? ''), 'UTF-8'),
            !empty($info['pa_nombre']) ? 'PARALELO ' . mb_strtoupper((string) $info['pa_nombre'], 'UTF-8') : '',
            $cicloTexto,
        ]);

        // Limpiar caracteres no permitidos en nombres de archivo de Windows/Linux
        $nombreLimpio  = preg_replace('/[\/\\\\:*?"<>|]/', '', implode(' - ', $partesNombre));
        $nombreArchivo = $nombreLimpio . '.xlsx';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
