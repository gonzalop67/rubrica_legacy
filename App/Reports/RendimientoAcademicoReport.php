<?php

namespace App\Reports;

class RendimientoAcademicoReport extends BasePdfReport
{
    protected array $datos = [];

    private function truncarDosDecimales(float $valor): float
    {
        if ($valor == 0.0) {
            return 0.0;
        }
        $comprobacion = $valor + 0.000001;
        return floor($comprobacion * 100) / 100;
    }

    public function generar(array $datos): void
    {
        $this->datos = $datos;

        $this->AliasNbPages();
        $this->SetAutoPageBreak(true, 25);
        $this->AddPage();

        // Datos del estudiante
        $this->SetFont('Arial', 'B', 11);
        $textEst = 'ESTUDIANTE: ' . $this->toIso($this->datos['nombre_estudiante'] ?? '');
        $w = $this->GetStringWidth($textEst);
        $this->SetX((210 - $w) / 2);
        $this->Cell(150, 10, $textEst, 0, 1, 'L');

        // Curso y Especialidad
        $this->SetFont('Arial', 'B', 9.5);
        $textCurso = $this->toIso(($this->datos['curso'] ?? '') . ' DE ' . ($this->datos['especialidad'] ?? ''));
        $w = $this->GetStringWidth($textCurso);
        $this->SetX((210 - $w) / 2);
        $this->Cell($w, 8, $textCurso, 0, 1, 'L');

        // Jornada y Paralelo
        $this->SetFont('Arial', 'B', 10);
        $this->SetX(15);
        $this->Cell(90, 8, $this->toIso('JORNADA ' . ($this->datos['jornada'] ?? '')), 0, 0, 'L');
        $this->SetX(155);
        $this->Cell(45, 8, $this->toIso('PARALELO "' . ($this->datos['paralelo'] ?? '') . '"'), 0, 1, 'L');

        // Cabecera de tabla
        $this->SetFont('Arial', 'B', 8);
        $y = $this->GetY();
        $this->Cell(35, 12, $this->toIso('ÁREAS'), 1, 0, 'C');
        $this->Cell(65, 12, 'ASIGNATURAS', 1, 0, 'C');
        $this->Cell(88, 4, $this->toIso('REPORTE ' . ($this->datos['nombre_periodo_eval'] ?? '')), 1, 1, 'C');

        $this->SetFont('Arial', 'B', 7);
        $this->SetX(110);
        $this->MultiCell(23, 4, $this->toIso("CALIFICACIÓN") . "\nCUANTITATIVA", 1, 'C');
        $this->SetXY(133, $y + 4);
        $this->Cell(65, 8, $this->toIso('CALIFICACIÓN CUALITATIVA'), 1, 1, 'C');

        // Filas de asignaturas
        $asignaturas = $this->datos['asignaturas'] ?? [];
        $anchoArea   = 35;
        $anchoAsig   = 65;
        $altoLinea   = 4;

        foreach ($asignaturas as $asig) {
            $nombreArea       = $this->toIso($asig['ar_nombre'] ?? '');
            $nombreAsignatura = $this->toIso($asig['as_nombre'] ?? '');

            $this->SetFont('Arial', '', 7);
            $xInicial = $this->GetX();
            $yInicial = $this->GetY();

            $altoCeldaArea = $this->contarLineas($nombreArea, $anchoArea) * $altoLinea;
            $altoCeldaAsig = $this->contarLineas($nombreAsignatura, $anchoAsig) * $altoLinea;
            $altoFilaReal  = max($altoCeldaArea, $altoCeldaAsig, $altoLinea);

            // Columna Área
            $this->Rect($xInicial, $yInicial, $anchoArea, $altoFilaReal);
            $this->SetXY($xInicial, $yInicial + (($altoFilaReal - $altoCeldaArea) / 2));
            $this->MultiCell($anchoArea, $altoLinea, $nombreArea, 0, 'L');

            // Columna Asignatura
            $xAsig = $xInicial + $anchoArea;
            $this->Rect($xAsig, $yInicial, $anchoAsig, $altoFilaReal);
            $this->SetXY($xAsig, $yInicial + (($altoFilaReal - $altoCeldaAsig) / 2));
            $this->MultiCell($anchoAsig, $altoLinea, $nombreAsignatura, 0, 'L');

            // Calificaciones
            $this->SetXY($xInicial + $anchoArea + $anchoAsig, $yInicial);
            $this->Cell(23, $altoFilaReal, $asig['nota_texto'] ?? ' ', 1, 0, 'C');
            $this->Cell(65, $altoFilaReal, $this->toIso($asig['cualitativa'] ?? ''), 1, 1, 'C');
        }

        // Promedio General
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(100, 6, 'PROMEDIO GENERAL', 1, 0, 'C');
        $this->Cell(23, 6, $this->datos['promedio_general_texto'] ?? '0,00', 1, 0, 'C');
        $this->Cell(65, 6, $this->toIso($this->datos['promedio_cualitativa'] ?? ''), 1, 1, 'C');

        $this->Ln(12);

        // Firmas
        $this->SetFont('Arial', '', 8);
        $lineaFirma = '___________________________';
        $wFirma     = $this->GetStringWidth($lineaFirma);

        $this->SetX(10);
        $this->Cell($wFirma, 6, $lineaFirma, 0, 0, 'C');
        $this->SetX(190 - $wFirma);
        $this->Cell($wFirma, 6, $lineaFirma, 0, 1, 'C');

        $this->SetX(10);
        $this->Cell($wFirma, 5, $this->toIso($this->institucion['in_nom_rector'] ?? ''), 0, 0, 'C');
        $this->SetX(190 - $wFirma);
        $this->Cell($wFirma, 5, $this->toIso($this->institucion['in_nom_secretario'] ?? ''), 0, 1, 'C');

        $cargoRector     = strtoupper(trim($this->institucion['in_genero_rector'] ?? 'M')) === 'M' ? 'RECTOR' : 'RECTORA';
        $cargoSecretario = strtoupper(trim($this->institucion['in_genero_secretario'] ?? 'M')) === 'M' ? 'SECRETARIO' : 'SECRETARIA';

        $this->SetFont('Arial', 'B', 8);
        $this->SetX(10);
        $this->Cell($wFirma, 5, $cargoRector, 0, 0, 'C');
        $this->SetX(190 - $wFirma);
        $this->Cell($wFirma, 5, $cargoSecretario, 0, 1, 'C');

        $nombreArchivo = 'Libreta_' . ($this->datos['nombre_estudiante'] ?? 'Estudiante') . '.pdf';
        $this->renderizar($nombreArchivo);
    }

    private function contarLineas(string $texto, float $anchoMax): int
    {
        $lineas = 0;
        $lineaActual = '';
        foreach (explode(' ', $texto) as $palabra) {
            $test = $lineaActual . ($lineaActual !== '' ? ' ' : '') . $palabra;
            if ($this->GetStringWidth($test) > $anchoMax) {
                $lineas++;
                $lineaActual = $palabra;
            } else {
                $lineaActual = $test;
            }
        }
        return $lineaActual !== '' ? $lineas + 1 : max($lineas, 1);
    }

    public function Header(): void
    {
        $logoPresidencia = \RAIZ_PROYECTO . '/public/img/logo-presidencia-noboa.jpg';
        if (is_readable($logoPresidencia)) {
            $this->Image($logoPresidencia, 10, 5, 33);
        }

        $logoArchivo = $this->institucion['in_logo'] ?? '';
        $logoInst    = \RAIZ_PROYECTO . '/public/uploads/' . $logoArchivo;
        if (!empty($logoArchivo) && is_readable($logoInst)) {
            $this->Image($logoInst, $this->GetPageWidth() - 40, 5, 23);
        }

        $this->SetFont('Times', 'B', 14);
        $this->Cell(0, 6, $this->toIso($this->institucion['in_nombre'] ?? ''), 0, 1, 'C');

        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 5, $this->toIso($this->institucion['in_direccion'] ?? ''), 0, 1, 'C');

        $this->SetFont('Arial', 'I', 9);
        $this->Cell(0, 5, $this->toIso('Teléfono: ' . ($this->institucion['in_telefono'] ?? '')), 0, 1, 'C');

        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 5, 'AMIE: ' . ($this->institucion['in_amie'] ?? ''), 0, 1, 'C');

        $this->Ln(6);
        $this->Line(10, 35, $this->GetPageWidth() - 10, 35);

        $this->SetFont('Times', '', 11);
        $this->Cell(0, 6, $this->toIso('AÑO LECTIVO: ' . ($this->datos['nombre_periodo_lectivo'] ?? '')), 0, 1, 'C');

        if (!empty($this->datos['es_intensivo'])) {
            $this->SetFont('Arial', '', 9);
            $this->Cell(0, 5, $this->toIso('PERIODO: ' . ($this->datos['periodo_texto'] ?? '')), 0, 1, 'C');
        }

        $this->Ln(2);
        $this->SetFont('Times', 'B', 12);
        $this->Cell(0, 6, $this->toIso('RENDIMIENTO ACADÉMICO - ' . ($this->datos['nombre_periodo_eval'] ?? '')), 0, 1, 'C');
        $this->Ln(3);
    }

    public function Footer(): void
    {
        $this->SetY(-20);
        $this->SetFont('Arial', '', 6);
        $this->Cell(0, 3, $this->toIso('Dirección: Av. Amazonas N34-451 y Av. Atahualpa.'), 0, 1, 'L');
        $this->Cell(0, 3, $this->toIso('Código postal: 170507 / Quito-Ecuador'), 0, 1, 'L');
        $this->Cell(0, 3, $this->toIso('Teléfono: 593-2-396-1300 / www.educacion.gob.ec'), 0, 1, 'L');

        $escudoEcuador = \RAIZ_PROYECTO . '/public/img/escudo-ecuador.jpg';
        if (is_readable($escudoEcuador)) {
            $this->Image($escudoEcuador, 155, 268, 36);
        }
    }
}
