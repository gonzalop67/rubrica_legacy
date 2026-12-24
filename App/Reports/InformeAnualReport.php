<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class InformeAnualReport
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
        $menoresSiete = $data['menores_siete'];

        $plantillaPath = RAIZ_PROYECTO . '/resources/templates/INFORME ANUAL DE APRENDIZAJES.xls';
        if (!file_exists($plantillaPath)) {
            $plantillaPath = RAIZ_PROYECTO . '/resources/templates/INFORME ANUAL DE LOS APRENDIZAJES.xls';
        }
        if (!file_exists($plantillaPath)) {
            http_response_code(500);
            exit('Error: No se encontró la plantilla INFORME ANUAL DE APRENDIZAJES.xls en resources/templates.');
        }

        $reader      = IOFactory::createReader('Xls');
        $spreadsheet = $reader->load($plantillaPath);
        $spreadsheet->setActiveSheetIndex(0);
        $sheet       = $spreadsheet->getActiveSheet();

        // 1. Detectar dinámicamente en qué fila inicia el encabezado ("INFORME ANUAL") y la tabla ("Nro.")
        $filaTitulo = 1;
        $filaTabla  = 23;
        $maxRow     = $sheet->getHighestRow();

        for ($r = 1; $r <= $maxRow; $r++) {
            $valB = trim((string) $sheet->getCell('B' . $r)->getValue());
            if (stripos($valB, 'INFORME ANUAL') !== false) {
                $filaTitulo = $r;
            }
            if ($valB === 'Nro.') {
                $filaTabla = $r;
                break;
            }
        }

        // Si existen filas basura antes del bloque institucional (ej. filas 1 a 51), las vaciamos
        $filaInstitucion = max(1, $filaTitulo - 4);
        if ($filaInstitucion > 1) {
            for ($r = 1; $r < $filaInstitucion; $r++) {
                foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'] as $col) {
                    $sheet->setCellValue($col . $r, '');
                }
            }
        }

        // Coordenadas relativas exactas a partir de $filaInstitucion
        $fNombreInst = $filaInstitucion;
        $fDireccion  = $filaInstitucion + 1;
        $fAmie       = $filaInstitucion + 2;
        $fLectivo    = $filaTitulo + 1;
        $fArea       = $filaTitulo + 3;
        $fProf       = $filaTitulo + 4;
        $fAsig       = $filaTitulo + 5;
        $filaBase    = $filaTabla + 1; // Primera fila de estudiantes (donde está el 1)
        $filaFirma   = $filaBase + 59; // Fila de "Profesor" debajo de las 50 filas + acciones

        // 2. Llenar datos institucionales y de cabecera
        $sheet->setCellValue('B' . $fNombreInst, $nombreInstitucion)
            ->setCellValue('F' . $fNombreInst, '')
            ->setCellValue('B' . $fDireccion, $direccionInstitucion)
            ->setCellValue('B' . $fAmie, 'AMIE: ' . $amie . ' - Teléfono: ' . $telefonoInstitucion)
            ->setCellValue('B' . $fLectivo, $cabecera['periodo_lectivo'])
            ->setCellValue('C' . $fArea, $cabecera['area'])
            ->setCellValue('C' . $fProf, $cabecera['docente'])
            ->setCellValue('C' . $fAsig, $cabecera['asignatura']);

        // Descombinar cualquier celda combinada previa en la fila $fProf (ej. E9:F9 o F9:G9)
        foreach ($sheet->getMergeCells() as $mergeRange) {
            if (preg_match('/^[A-Z]+' . $fProf . ':[A-Z]+' . $fProf . '$/', $mergeRange)) {
                $sheet->unmergeCells($mergeRange);
            }
        }

        // Limpiar G y H de esa fila, escribir paralelo en F y combinar F:H
        $sheet->setCellValue('F' . $fProf, $cabecera['paralelo_completo'])
            ->setCellValue('G' . $fProf, '')
            ->setCellValue('H' . $fProf, '');

        $rangoParalelo = 'F' . $fProf . ':H' . $fProf;
        $sheet->mergeCells($rangoParalelo);

        // Logos (Gobierno a la izquierda en B, Institución a la derecha en G)
        $inLogo       = $this->institucion['in_logo'] ?? '';
        $logoGobierno = RAIZ_PROYECTO . '/public/img/logo-presidencia-noboa.jpg';

        if (file_exists($logoGobierno)) {
            $drawing = new Drawing();
            $drawing->setName('Logo del Gobierno');
            $drawing->setPath($logoGobierno);
            $drawing->setHeight(50);
            $drawing->setCoordinates('B' . $fNombreInst);
            $drawing->setWorksheet($sheet);
        }

        $logoInstitucionPath = RAIZ_PROYECTO . '/public/uploads/' . $inLogo;
        if ($inLogo !== '' && file_exists($logoInstitucionPath)) {
            $drawing2 = new Drawing();
            $drawing2->setName('Logo de la Institucion');
            $drawing2->setPath($logoInstitucionPath);
            $drawing2->setHeight(65);
            $drawing2->setCoordinates('G' . $fNombreInst);
            $drawing2->setWorksheet($sheet);
        }

        // Ajuste de fila del docente / paralelo: disminuir fuente, centrar y autoajustar alto
        $sheet->getStyle($rangoParalelo)->getFont()->setSize(8);
        $sheet->getStyle($rangoParalelo)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        $sheet->getStyle('B' . $fProf . ':E' . $fProf)
            ->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('C' . $fProf)->getAlignment()->setWrapText(true);

        $textoParalelo = (string) ($cabecera['paralelo_completo'] ?? '');
        $textoDocente  = (string) ($cabecera['docente'] ?? '');

        $lineasParalelo = ceil(mb_strlen($textoParalelo, 'UTF-8') / 48);
        $lineasDocente  = ceil(mb_strlen($textoDocente, 'UTF-8') / 35);
        $lineasTotales  = max(1, $lineasParalelo, $lineasDocente);

        $sheet->getRowDimension($fProf)->setRowHeight($lineasTotales * 15);

        // En lugar de insertNewRowBefore, usamos la celda ya combinada y con línea de firma de $filaFirma:
        // 1. Escribimos el nombre del docente en la fila de firma ($filaFirma)
        $sheet->setCellValue('C' . $filaFirma, $cabecera['docente']);
        $sheet->getStyle('C' . $filaFirma)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 2. Colocamos "Profesor" justo debajo ($filaFirma + 1), combinando las mismas columnas (C:D) y centrándolo
        $filaCargo = $filaFirma + 1;
        $sheet->mergeCells('C' . $filaCargo . ':D' . $filaCargo);
        $sheet->setCellValue('C' . $filaCargo, 'Profesor');
        $sheet->getStyle('C' . $filaCargo)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 3. Nómina de estudiantes con promedio menor a 7 puntos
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

        $nombreArchivo = 'INFORME ANUAL DE APRENDIZAJES '
            . str_replace('"', '', $cabecera['paralelo_completo']) . ' '
            . $cabecera['asignatura'] . ' '
            . $cabecera['periodo_lectivo'] . '.xls';

        $nombreArchivo = preg_replace('/[\/\\\\:*?"<>|]/', '', $nombreArchivo);

        header('Content-Type: application/x-msexcel');
        header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($spreadsheet, 'Xls');
        $writer->save('php://output');
        exit;
    }
}
