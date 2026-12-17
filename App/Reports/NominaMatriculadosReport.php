<?php

namespace App\Reports;

class NominaMatriculadosReport extends BasePdfReport
{
    protected array $datos = [];

    public function generar(array $datos): void
    {
        $this->datos = $datos;

        $this->AliasNbPages();
        $this->SetAutoPageBreak(true, 32);
        $this->AddPage();

        $estudiantes = $this->datos['estudiantes'] ?? [];
        $contador    = 0;

        $this->SetFont('Times', '', 9);

        foreach ($estudiantes as $row) {
            $contador++;
            if ($contador > 1 && ($contador - 1) % 28 === 0) {
                $this->AddPage();
            }

            $nombreEstudiante = trim(($row['es_apellidos'] ?? '') . ' ' . ($row['es_nombres'] ?? ''));
            $matricula        = str_pad((string) ($row['nro_matricula'] ?? '0'), 4, '0', STR_PAD_LEFT);
            $cedula           = $row['es_cedula'] ?? '';

            $this->Cell(14, 5.2, (string) $contador, 1, 0, 'C');

            if (mb_strlen($nombreEstudiante, 'UTF-8') > 40) {
                $this->SetFont('Times', '', 8);
            }
            $this->Cell(80, 5.2, $this->toIso($nombreEstudiante), 1, 0, 'L');

            $this->SetFont('Times', '', 9);
            $this->Cell(24, 5.2, $matricula, 1, 0, 'C');
            $this->Cell(62, 5.2, $cedula, 1, 0, 'L');
            $this->Ln();
        }

        // Firmas de Rector(a) y Secretario(a)
        $y = $this->GetY() + 12;
        if ($y > 248) {
            $this->AddPage();
            $y = $this->GetY() + 14;
        }

        $this->Line(24, $y, 94, $y);
        $this->Line(114, $y, 184, $y);

        $this->SetY($y + 1);
        $this->SetFont('Times', '', 9);
        $this->Cell(14, 4.5, '', 0, 0, 'C');
        $this->Cell(70, 4.5, $this->toIso($this->institucion['in_nom_rector'] ?? ''), 0, 0, 'C');
        $this->Cell(20, 4.5, '', 0, 0, 'C');
        $this->Cell(70, 4.5, $this->toIso($this->institucion['in_nom_secretario'] ?? ''), 0, 1, 'C');

        $generoRector     = strtoupper(trim($this->institucion['in_genero_rector'] ?? 'M'));
        $generoSecretario = strtoupper(trim($this->institucion['in_genero_secretario'] ?? 'M'));

        $cargoRector     = ($generoRector === 'M') ? 'RECTOR' : 'RECTORA';
        $cargoSecretario = ($generoSecretario === 'M') ? 'SECRETARIO' : 'SECRETARIA';

        $this->SetFont('Times', 'B', 9);
        $this->Cell(14, 4.5, '', 0, 0, 'C');
        $this->Cell(70, 4.5, $cargoRector, 0, 0, 'C');
        $this->Cell(20, 4.5, '', 0, 0, 'C');
        $this->Cell(70, 4.5, $cargoSecretario, 0, 1, 'C');

        $nombreArchivo = 'Nomina_' . ($this->datos['nombre_curso'] ?? 'Matriculados') . '_' . ($this->datos['paralelo'] ?? '') . '.pdf';
        $this->renderizar($nombreArchivo);
    }

    public function Header(): void
    {
        // Logo Izquierda
        $logoPresidencia = \RAIZ_PROYECTO . '/public/img/logo-presidencia-noboa.jpg';
        if (is_readable($logoPresidencia)) {
            $this->Image($logoPresidencia, 10, 5, 33);
        }

        // Logo Derecha (Plantel)
        $logoArchivo = $this->institucion['in_logo'] ?? '';
        $logoInst    = \RAIZ_PROYECTO . '/public/uploads/' . $logoArchivo;
        if (!empty($logoArchivo) && is_readable($logoInst)) {
            $this->Image($logoInst, $this->GetPageWidth() - 40, 5, 23);
        }

        // Datos de la Institución
        $this->SetFont('Times', 'B', 14);
        $this->Cell(0, 6, $this->toIso($this->institucion['in_nombre'] ?? ''), 0, 1, 'C');

        $this->SetFont('Arial', 'I', 12);
        $this->Cell(0, 6, $this->toIso($this->institucion['in_direccion'] ?? ''), 0, 1, 'C');

        $this->SetFont('Arial', 'I', 11);
        $this->Cell(0, 6, $this->toIso('Teléfono: ' . ($this->institucion['in_telefono'] ?? '')), 0, 1, 'C');

        $this->SetFont('Arial', 'I', 11);
        $this->Cell(0, 6, 'AMIE: ' . ($this->institucion['in_amie'] ?? ''), 0, 1, 'C');

        $this->Ln(6);
        $this->Line(10, 35, $this->GetPageWidth() - 10, 35);

        // Título y detalles del paralelo
        $this->SetFont('Times', 'B', 14);
        $this->Cell(0, 8, 'NOMINA DE MATRICULADOS', 0, 1, 'C');

        $this->SetFont('Times', '', 12);
        $this->Cell(0, 6, $this->toIso('AÑO LECTIVO: ' . ($this->datos['nombre_periodo'] ?? '')), 0, 1, 'C');

        $this->Ln(2);
        $this->SetFont('Times', '', 12);
        $this->Cell(0, 6, $this->toIso($this->datos['nombre_curso'] ?? ''), 0, 1, 'C');
        $this->Ln(3);

        // Jornada y Paralelo
        $this->SetFont('Arial', 'B', 10);
        $this->SetX(15);
        $this->Cell(90, 8, $this->toIso('JORNADA ' . ($this->datos['jornada'] ?? '')), 0, 0, 'L');
        $this->SetX(155);
        $this->Cell(45, 8, $this->toIso('PARALELO "' . ($this->datos['paralelo'] ?? '') . '"'), 0, 1, 'L');

        // Cabeceras de la tabla
        $this->SetFont('Arial', 'B', 9);
        $y = $this->GetY();
        $this->Cell(14, 8, $this->toIso('N°'), 1, 0, 'C');
        $this->MultiCell(80, 4, $this->toIso("NÓMINA DE ESTUDIANTES") . "\n(apellidos y nombres)", 1, 'C');
        $this->SetXY(104, $y);
        $this->MultiCell(24, 4, $this->toIso("N° DE\nMATRÍCULA"), 1, 'C');
        $this->SetXY(128, $y);
        $this->Cell(62, 8, $this->toIso('CÉDULA/PASAPORTE'), 1, 1, 'C');
    }

    public function Footer(): void
    {
        $this->SetY(-30);
        $this->SetFont('Arial', '', 6);
        $this->Cell(0, 3, $this->toIso('Dirección: Av. Amazonas N34-451 y Av. Atahualpa.'), 0, 1, 'L');
        $this->Cell(0, 3, $this->toIso('Código postal: 170507 / Quito-Ecuador'), 0, 1, 'L');
        $this->Cell(0, 3, $this->toIso('Teléfono: 593-2-396-1300 / www.educacion.gob.ec'), 0, 1, 'L');

        $escudoEcuador = \RAIZ_PROYECTO . '/public/img/escudo-ecuador.jpg';
        if (is_readable($escudoEcuador)) {
            $this->Image($escudoEcuador, 145, 258, 36);
        }
    }
}
