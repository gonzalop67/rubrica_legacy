<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class InformeParcialReport
{
    protected array $institucion;

    public function __construct(array $institucion)
    {
        $this->institucion = $institucion;
    }

    public function generar(array $data): void
    {
        $nombreInstitucion    = $this->institucion['in_nombre'] ?? '';
        $direccionInstitucion = $this->institucion['in_direccion'] ?? '';
        $telefonoInstitucion  = $this->institucion['in_telefono'] ?? '';
        $amie                 = $this->institucion['in_amie'] ?? '';

        $cabecera     = $data['cabecera'];
        $escalas      = $data['escalas'];
        $menoresSiete = $data['menores_siete'];

        $plantillaPath = RAIZ_PROYECTO . '/resources/templates/INFORME PARCIAL DE APRENDIZAJES.xls';
        if (!file_exists($plantillaPath)) {
            http_response_code(500);
            exit('Error: No se encontró la plantilla INFORME PARCIAL DE APRENDIZAJES.xls en resources/templates.');
        }

        $reader      = IOFactory::createReader('Xls');
        $spreadsheet = $reader->load($plantillaPath);
        $spreadsheet->setActiveSheetIndex(0);
        $sheet       = $spreadsheet->getActiveSheet();

        // 1. Datos institucionales y de cabecera
        $sheet->setCellValue('B1', $nombreInstitucion)
            ->setCellValue('B2', $direccionInstitucion)
            ->setCellValue('B3', 'AMIE: ' . $amie . ' - Teléfono: ' . $telefonoInstitucion)
            ->setCellValue('B6', $cabecera['periodo_lectivo'])
            ->setCellValue('C8', $cabecera['area'])
            ->setCellValue('F8', $cabecera['aporte'])
            ->setCellValue('C9', $cabecera['docente'])
            ->setCellValue('F9', $cabecera['paralelo_completo'])
            ->setCellValue('C10', $cabecera['asignatura'])
            ->setCellValue('C91', $cabecera['docente']);

        // Logos (Gobierno a la izquierda en B1, Institución a la derecha en G1/H1)
        $inLogo       = $this->institucion['in_logo'] ?? '';
        $logoGobierno = RAIZ_PROYECTO . '/public/img/logo-presidencia-noboa.jpg';

        if (file_exists($logoGobierno)) {
            $drawing = new Drawing();
            $drawing->setName('Logo del Gobierno');
            $drawing->setPath($logoGobierno);
            $drawing->setHeight(50);
            $drawing->setCoordinates('B1');
            $drawing->setWorksheet($sheet);
        }

        $logoInstitucionPath = RAIZ_PROYECTO . '/public/uploads/' . $inLogo;
        if ($inLogo !== '' && file_exists($logoInstitucionPath)) {
            $drawing2 = new Drawing();
            $drawing2->setName('Logo de la Institucion');
            $drawing2->setPath($logoInstitucionPath);
            $drawing2->setHeight(65); // Ajustado al alto de las filas 1 a 3 de la plantilla
            $drawing2->setCoordinates('G1'); // Posicionado en el extremo derecho (G1:H1)
            $drawing2->setWorksheet($sheet);
        }

        // Ajuste de fila 9: Combinar F9:H9, disminuir fuente, centrar y autoajustar alto
        $sheet->mergeCells('F9:H9');

        // Disminuir el tamaño de fuente en F9:H9 (ajusta el 8 a 8.5 o 9 según veas mejor en tu plantilla)
        $sheet->getStyle('F9:H9')->getFont()->setSize(8);

        // Centrar horizontal y verticalmente el paralelo en F9:H9 con salto de línea
        $sheet->getStyle('F9:H9')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        // Mantener centrado vertical en el resto de la fila 9 (ej. PROF: y nombre del docente)
        $sheet->getStyle('B9:E9')
            ->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('C9')->getAlignment()->setWrapText(true);

        // Calcular alto dinámico según el texto más largo de la fila 9
        $textoParalelo = (string) ($cabecera['paralelo_completo'] ?? '');
        $textoDocente  = (string) ($cabecera['docente'] ?? '');

        $lineasParalelo = ceil(mb_strlen($textoParalelo, 'UTF-8') / 48); // Al bajar la fuente caben ~48 caracteres
        $lineasDocente  = ceil(mb_strlen($textoDocente, 'UTF-8') / 35);
        $lineasTotales  = max(1, $lineasParalelo, $lineasDocente);

        $sheet->getRowDimension(9)->setRowHeight($lineasTotales * 15);

        // 2. Cuadro de logros en la evaluación del aprendizaje (Filas 20 a 23)
        $rowEscala = 20;
        foreach ($escalas as $esc) {
            $sheet->setCellValue('C' . $rowEscala, $esc['cualitativa'] . ' (' . $esc['escala'] . ')');
            $sheet->setCellValue('E' . $rowEscala, $esc['porcentaje']);
            $sheet->setCellValue('F' . $rowEscala, $esc['contador']);
            $rowEscala++;
        }

        // 3. Nómina de estudiantes con promedio menor a 7 puntos (desde fila 32)
        $filaBase = 32;
        $row      = $filaBase;
        $contador = 0;

        foreach ($menoresSiete as $est) {
            $sheet->setCellValue('C' . $row, $est['nombre']);
            $sheet->setCellValue('D' . $row, $est['promedio']);
            $row++;
            $contador++;
        }

        // Eliminar filas sobrantes de las 50 previstas en la plantilla
        if ($contador < 50) {
            $sheet->removeRow($row, $filaBase + 50 - $row);
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $nombreArchivo = 'INFORME PARCIAL DE APRENDIZAJES '
            . str_replace('"', '', $cabecera['paralelo_completo']) . ' '
            . $cabecera['asignatura'] . ' '
            . $cabecera['aporte'] . ' '
            . $cabecera['periodo_lectivo'] . '.xls';

        // Sanitizar posibles caracteres inválidos en nombres de archivo
        $nombreArchivo = preg_replace('/[\/\\\\:*?"<>|]/', '', $nombreArchivo);

        header('Content-Type: application/x-msexcel');
        header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($spreadsheet, 'Xls');
        $writer->save('php://output');
        exit;
    }
}
