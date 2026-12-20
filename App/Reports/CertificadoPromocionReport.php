<?php

namespace App\Reports;

class CertificadoPromocionReport extends BasePdfReport
{
    private function cellAutoFit(float $w, float $h, string $txtISO, int $border = 1, int $ln = 0, string $align = 'L', bool $fill = false, float $defaultFontSize = 7.5, float $minFontSize = 5.2): void
    {
        $fontSize = $defaultFontSize;
        $this->SetFont('Arial', '', $fontSize);

        while ($this->GetStringWidth($txtISO) > ($w - 2) && $fontSize > $minFontSize) {
            $fontSize -= 0.2;
            $this->SetFont('Arial', '', $fontSize);
        }

        $this->Cell($w, $h, $txtISO, $border, $ln, $align, $fill);
        $this->SetFont('Arial', '', $defaultFontSize);
    }

    public function generar(array $data): void
    {
        $amieInstitucion   = $this->institucion['in_amie'] ?? '';
        $nombreInstitucion = $this->toIso($this->institucion['in_nombre'] ?? '');
        $nombreRector      = $this->toIso($this->institucion['in_nom_rector'] ?? '');
        $nombreSecretario  = $this->toIso($this->institucion['in_nom_secretario'] ?? '');
        $ciudadInstitucion = $this->institucion['in_ciudad'] ?? '';
        $cargoRector       = (($this->institucion['in_genero_rector'] ?? 'M') === 'M') ? 'RECTOR' : 'RECTORA';
        $cargoSecretario   = (($this->institucion['in_genero_secretario'] ?? 'M') === 'M') ? 'SECRETARIO' : 'SECRETARIA';

        $esIntensivo       = (bool) $data['es_intensivo'];
        $anioLectivo       = $data['anio_lectivo'];
        $periodoEducativo  = $data['periodo_educativo'];
        $nivelEducacion    = $this->toIso($data['nivel_educacion']);
        $nombreEstudiante  = $data['nombre_estudiante'];
        $cedula            = $data['cedula'];
        $terminacion       = $data['terminacion_genero'];
        $curso             = $this->toIso($data['curso']);
        $especialidad      = $this->toIso($data['especialidad']);
        $filasNotas        = $data['filas_notas'];
        $promedioGeneral   = $data['promedio_general'];
        $cualitativaGen    = $this->toIso($data['cualitativa_general']);
        $comportamiento    = $data['comportamiento'];
        $cursoSuperior     = $this->toIso($data['curso_superior']);
        $esPromovido       = (bool) $data['es_promovido'];

        $this->AddPage();
        $this->SetAutoPageBreak(false);

        // Logo Izquierda
        $logoIzq = RAIZ_PROYECTO . '/public/img/logo-presidencia-noboa.jpg';
        if (file_exists($logoIzq)) {
            $this->Image($logoIzq, 10, 5, 33);
        }

        // Datos superiores
        $this->SetFont('Arial', 'B', 6);
        $yLabelSup = $esIntensivo ? 12 : 11;
        $yValSup   = $esIntensivo ? 15 : 14;

        $this->SetXY(50, $yLabelSup);
        $this->Cell(20, 5, 'CODIGO AMIE:', 0, 0, 'C');

        $this->SetXY(80, $yLabelSup);
        $this->Cell(20, 5, $this->toIso('AÑO LECTIVO'), 0, 0, 'C');

        $this->SetXY(120, $yLabelSup);
        $this->Cell(20, 5, 'PERIODO EDUCATIVO:', 0, 0, 'C');

        $this->SetXY(170, $yLabelSup);
        $this->Cell(20, 5, 'OFERTA EDUCATIVA:', 0, 0, 'C');

        $this->SetFont('Times', '', 6);
        $this->SetXY(50, $yValSup);
        $this->Cell(20, 5, $amieInstitucion, 0, 0, 'C');

        $this->SetXY(80, $yValSup);
        $this->Cell(20, 5, $anioLectivo, 0, 0, 'C');

        $this->SetXY(120, $yValSup);
        $this->Cell(20, 5, $periodoEducativo, 0, 0, 'C');

        $this->SetXY(170, $yValSup);
        $this->Cell(20, 5, $nivelEducacion, 0, 0, 'C');

        // Título
        $this->SetFont('Helvetica', 'B', 13);
        $title = $this->toIso('CERTIFICADO DE PROMOCIÓN');
        $w = $this->GetStringWidth($title);
        $this->SetXY((210 - $w) / 2, 23);
        $this->Cell($w, 7, $title, 0, 1, 'C');

        $this->SetFont('Helvetica', '', 9.5);
        $this->Cell(0, 5, $this->toIso('El Rector(a)/Director(a) de la Institución Educativa:'), 0, 1, 'L');

        $this->Ln(2);

        $this->SetFont('Times', 'B', 13);
        $this->Cell(0, 7, $nombreInstitucion, 0, 1, 'C');
        $this->Ln(1);

        // Párrafo legal
        $this->SetFont('Arial', '', 9);
        if ($esIntensivo) {
            $this->Cell(0, 4.5, $this->toIso('De conformidad con lo prescrito en el Art. 197 del Reglamento General a la Ley Orgánica de Educación Intercultural, Acuerdo'), 0, 1, 'L');
            $this->Cell(0, 4.5, $this->toIso('Ministerial Nro. MINEDUC-MINEDUC-2017-00040-A de 11-05-2017 codificado a septiembre-2017, y demás normas vigentes,'), 0, 1, 'L');
            $this->Cell(0, 4.5, $this->toIso('certifica que el/la estudiante:'), 0, 1, 'L');
        } else {
            $this->Cell(0, 4.5, $this->toIso('De conformidad con lo prescrito en el Art. 197 del Reglamento General a la Ley Orgánica de Educación Intercultural'), 0, 1, 'L');
            $this->Cell(0, 4.5, $this->toIso('y demás normas vigentes, certifica que el/la estudiante:'), 0, 1, 'L');
        }

        // Nombre del estudiante
        $this->SetFont('Arial', 'BI', 12);
        $this->Cell(0, 7, $this->toIso($nombreEstudiante), 0, 1, 'C');

        // Curso, especialidad y cédula
        $this->SetFont('Arial', '', 9.5);
        $this->Cell(5, 5, 'del ', 0, 0, 'L');

        $this->SetFont('Arial', 'B', 9.5);
        $w = $this->GetStringWidth($curso);
        $this->Cell($w, 5, $curso, 0, 0, 'L');

        $this->Cell(6, 5, ' DE ', 0, 0, 'L');

        $w = $this->GetStringWidth($especialidad);
        $this->Cell($w + 1, 5, $especialidad, 0, 0, 'L');

        $this->SetFont('Arial', '', 9.5);
        $textCedula = 'con documento de identidad Nro. ';
        $w = $this->GetStringWidth($textCedula);
        $this->Cell($w + 1, 5, $textCedula, 0, 0, 'L');

        $this->SetFont('Arial', 'B', 9.5);
        $this->Cell(0, 5, $cedula, 0, 1, 'L');

        $this->SetFont('Arial', '', 9.5);
        $this->Cell(0, 5, $this->toIso("obtuvo la siguiente calificación durante el presente periodo educativo {$anioLectivo}:"), 0, 1, 'L');
        $this->Ln(1.5);

        // Tabla de calificaciones
        if ($esIntensivo) {
            $this->SetFont('Arial', 'B', 8);
            $this->SetFillColor(200, 200, 200);
            $this->Cell(50, 5, 'ASIGNATURAS', 1, 0, 'C', true);
            $this->Cell(50, 5, 'CALIFICACIONES CUANTITATIVAS', 1, 0, 'C', true);
            $this->Cell(80, 5, 'CALIFICACIONES CUALITATIVAS', 1, 1, 'C', true);

            foreach ($filasNotas as $fila) {
                $nombreAsig = $this->toIso(mb_substr($fila['asignatura'], 0, 31, 'UTF-8'));
                $this->SetFont('Arial', '', 7);
                $this->Cell(50, 6, $nombreAsig, 1, 0, 'L');
                $this->Cell(50, 6, $fila['cuantitativa'], 1, 0, 'C');
                $this->Cell(80, 6, $this->toIso($fila['cualitativa']), 1, 1, 'C');
            }

            $this->SetFont('Arial', 'B', 8);
            $this->SetFillColor(204, 204, 204);
            $this->Cell(100, 7, 'PROMEDIO GENERAL', 1, 0, 'C', true);
            $this->Cell(80, 7, $promedioGeneral, 1, 1, 'C', true);

            $this->SetFont('Arial', 'B', 7);
            $this->Cell(100, 7, $this->toIso('EVALUACIÓN DE COMPORTAMIENTO (Cualitativo)'), 1, 0, 'C', true);
            $this->Cell(80, 7, $comportamiento['equivalencia'], 1, 1, 'C', true);
        } else {
            $numAsig = count($filasNotas);
            $hFila   = ($numAsig <= 8) ? 7.0 : (($numAsig <= 12) ? 5.8 : 4.8);

            $this->SetFont('Arial', 'B', 8);
            $y = $this->GetY();
            $this->Cell(30, 10, $this->toIso('ÁREAS'), 1, 0, 'C');
            $this->Cell(72, 10, 'ASIGNATURAS', 1, 0, 'C');
            $this->Cell(83, 3.5, 'PROMEDIO ANUAL', 1, 1, 'C');

            $this->SetFont('Arial', 'B', 7);
            $this->Cell(102, 3.25, ' ', 0, 0, 'C');
            $this->MultiCell(21, 3.25, $this->toIso('CALIFICACIÓN') . "\nCUANTITATIVA", 1, 'C');
            $this->SetXY(133, $y + 3.5);
            $this->Cell(62, 6.5, $this->toIso('CALIFICACIÓN CUALITATIVA'), 1, 1, 'C');

            foreach ($filasNotas as $fila) {
                $this->cellAutoFit(30, $hFila, $this->toIso($fila['area']), 1, 0, 'L', false, 7.0, 5.2);
                $this->cellAutoFit(72, $hFila, $this->toIso($fila['asignatura']), 1, 0, 'L', false, 7.5, 5.2);

                $this->SetFont('Arial', '', 7.5);
                $this->Cell(21, $hFila, $this->toIso($fila['cuantitativa']), 1, 0, 'C');
                $this->Cell(62, $hFila, $this->toIso($fila['cualitativa']), 1, 1, 'C');
            }

            $this->SetFont('Arial', 'B', 8);
            $this->Cell(102, 5.5, 'PROMEDIO GENERAL', 1, 0, 'C');
            $this->Cell(21, 5.5, $promedioGeneral, 1, 0, 'C');

            $this->SetFont('Arial', 'B', 7);
            $this->Cell(62, 5.5, $cualitativaGen, 1, 1, 'C');

            $this->SetFont('Arial', 'B', 8);
            $this->Cell(102, 5.5, $this->toIso('EVALUACIÓN DE COMPORTAMIENTO'), 1, 0, 'C');
            $this->Cell(21, 5.5, $comportamiento['equivalencia'], 1, 0, 'C');
            $this->Cell(62, 5.5, $this->toIso($comportamiento['relacion']), 1, 1, 'C');
        }

        // Párrafos de promoción y suscripción
        $this->Ln(3);

        if ($cursoSuperior !== '') {
            $this->SetFont('Arial', '', 9);
            $cadenaAprueba = $esPromovido ? '' : ' NO';
            $textProm      = "Por lo tanto,{$cadenaAprueba} es promovid{$terminacion} al: ";
            $w             = $this->GetStringWidth($textProm);
            $this->Cell($w, 5.5, $textProm, 0, 0, 'L', false);

            $this->SetFont('Arial', 'B', 9);
            $this->Cell(0, 5.5, $cursoSuperior, 0, 1, 'L', false);
        }

        $this->SetFont('Arial', '', 9);
        $textoSuscriben = $esIntensivo
            ? 'Para certificar suscriben el/la Rector/a y Secretaría General del Plantel.'
            : 'Para certificar suscriben en unidad de acto el/la Director/a-Rector/a con el Secretario/a General del plantel.';
        $this->Cell(0, 5.5, $this->toIso($textoSuscriben), 0, 1, 'L', false);

        $this->SetFont('Arial', '', 9);
        $prefijo  = $this->toIso('Dado y firmado en: ');
        $wPrefijo = $this->GetStringWidth($prefijo);
        $this->Cell($wPrefijo, 5.5, $prefijo, 0, 0, 'L', false);

        $this->SetFont('Arial', 'B', 9);
        $this->Cell(0, 5.5, $this->toIso($this->fechaActual()), 0, 1, 'L', false);

        // Firmas
        $yFirmas = max($this->GetY() + 14, 235);
        $this->SetY($yFirmas);

        $this->SetFont('Arial', '', 8);
        $lineaFirma = '___________________________';
        $w          = $this->GetStringWidth($lineaFirma);

        $this->SetX(20);
        $this->Cell($w, 4, $lineaFirma, 0, 0, 'C');
        $this->SetX(190 - $w);
        $this->Cell($w, 4, $lineaFirma, 0, 1, 'C');

        $this->SetX(20);
        $this->Cell($w, 4, $nombreRector, 0, 0, 'C');
        $this->SetX(190 - $w);
        $this->Cell($w, 4, $nombreSecretario, 0, 1, 'C');

        $this->SetFont('Arial', 'B', 8);
        $this->SetX(20);
        $this->Cell($w, 4, $cargoRector, 0, 0, 'C');
        $this->SetX(190 - $w);
        $this->Cell($w, 4, $cargoSecretario, 0, 1, 'C');

        // Escudo derecha y pie institucional
        $escudoDer = RAIZ_PROYECTO . '/public/img/escudo-ecuador.jpg';
        if (file_exists($escudoDer)) {
            $this->Image($escudoDer, 145, 262, 43);
        }

        $this->SetFont('Arial', '', 6);
        $this->SetXY(10, 262);
        $this->Cell(80, 7, $this->toIso('Dirección: Av. Amazonas N34-451 y Av. Atahualpa.'), 0, 0, 'L');
        $this->Ln(3);
        $this->Cell(80, 7, $this->toIso('Código postal: 170507 / Quito-Ecuador'), 0, 0, 'L');
        $this->Ln(3);
        $this->Cell(80, 7, $this->toIso('Teléfono: 593-2-396-1300 / www.educacion.gob.ec'), 0, 0, 'L');

        $this->renderizar($nombreEstudiante . '.pdf');
    }
}
