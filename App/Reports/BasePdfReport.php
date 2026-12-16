<?php

namespace App\Reports;

use FPDF;

abstract class BasePdfReport extends FPDF
{
    protected array $institucion;

    public function __construct(
        array $institucion,
        string $orientation = 'P',
        string $unit = 'mm',
        string $size = 'A4'
    ) {
        parent::__construct($orientation, $unit, $size);
        $this->institucion = $institucion;
    }

    /**
     * Convierte texto UTF-8 a ISO-8859-1 para FPDF sin usar utf8_decode() (obsoleto en PHP 8.2+)
     */
    protected function toIso(?string $texto): string
    {
        return mb_convert_encoding($texto ?? '', 'ISO-8859-1', 'UTF-8');
    }

    /**
     * Dibuja el encabezado estándar con logos y datos de la institución
     */
    protected function dibujarEncabezadoInstitucional(): void
    {
        // Logo Izquierda (Ministerio)
        $logoMin = \RAIZ_PROYECTO . '/public/img/ministerio.png';
        if (file_exists($logoMin)) {
            $this->Image($logoMin, 10, 18, 33);
        }

        // Logo Derecha (Plantel)
        $logoArchivo = $this->institucion['in_logo'] ?? '';
        $logoInst    = \RAIZ_PROYECTO . '/public/uploads/' . $logoArchivo;
        if (!empty($logoArchivo) && file_exists($logoInst)) {
            $this->Image($logoInst, $this->GetPageWidth() - 40, 5, 23);
        }

        $this->SetFont('Times', 'B', 14);
        $this->Cell(0, 6, $this->toIso($this->institucion['in_nombre'] ?? ''), 0, 1, 'C');

        $this->SetFont('Arial', 'I', 12);
        $this->Cell(0, 6, $this->toIso($this->institucion['in_direccion'] ?? ''), 0, 1, 'C');

        $this->SetFont('Arial', 'I', 11);
        $this->Cell(0, 6, $this->toIso('Teléfono: ' . ($this->institucion['in_telefono'] ?? '')), 0, 1, 'C');

        $this->SetFont('Arial', 'I', 11);
        $this->Cell(0, 6, 'AMIE: ' . ($this->institucion['in_amie'] ?? ''), 0, 1, 'C');

        $this->Ln(8);
        $this->Line(10, 35, $this->GetPageWidth() - 10, 35);
    }

    /**
     * Formatea la fecha actual en español con la ciudad del plantel
     */
    protected function fechaActual(): string
    {
        $meses = [
            1 => "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio",
            "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"
        ];
        $ciudad = $this->institucion['in_ciudad'] ?? 'Quito D.M.';
        $mes    = $meses[(int) date('n')];

        return "{$ciudad}, " . date('j') . " de {$mes}, " . date('Y');
    }

    /**
     * Limpia el búfer de salida y envía el PDF al navegador
     */
    public function renderizar(string $nombreArchivo = 'reporte.pdf', string $modo = 'I'): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $this->Output($modo, $this->toIso($nombreArchivo));
        exit;
    }
}
