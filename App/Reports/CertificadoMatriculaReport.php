<?php

namespace App\Reports;

class CertificadoMatriculaReport extends BasePdfReport
{
    public function generar(array $datos): void
    {
        $this->AddPage();
        $this->dibujarEncabezadoInstitucional();

        $this->SetFont('Times', 'B', 14);
        $this->Cell(0, 10, 'CERTIFICADO DE MATRICULA', 0, 1, 'C');

        $this->SetFont('Times', '', 12);
        $this->Cell(0, 6, $this->toIso('El Rector(a) de la Institución, previo cumplimiento de las respectivas disposiciones de la Ley Orgánica'), 0, 1, 'L');
        $this->Cell(0, 6, $this->toIso('de Educación Intercultural y su Reglamento vigentes.'), 0, 1, 'L');
        $this->Ln(4);

        $this->SetFont('Times', 'B', 12);
        $this->Cell(0, 8, 'CERTIFICA:', 0, 1, 'L');

        $this->SetFont('Times', '', 12);
        $this->Cell(0, 8, $this->toIso('Que en los archivos de Secretaría, está inscrita la siguiente MATRICULA:'), 0, 1, 'L');
        $this->Ln(6);

        $nombreEstudiante = trim(($datos['es_apellidos'] ?? '') . ' ' . ($datos['es_nombres'] ?? ''));
        $matricula        = str_pad((string) ($datos['nro_matricula'] ?? '0'), 4, '0', STR_PAD_LEFT);
        $anioLectivo      = ($datos['pe_anio_inicio'] ?? '') . '-' . ($datos['pe_anio_fin'] ?? '');

        // Estudiante
        $this->SetFont('Times', '', 12);
        $this->Cell(50, 10, 'ESTUDIANTE:', 0, 0, 'L');
        $this->SetFont('Times', 'B', 12);
        $this->Cell(140, 10, $this->toIso($nombreEstudiante), 0, 1, 'L');

        // Nivel de Educación
        $this->SetFont('Times', '', 12);
        $this->Cell(50, 10, 'NIVEL DE EDUCACION:', 0, 0, 'L');
        $this->SetFont('Times', 'B', 12);
        $this->Cell(140, 10, $this->toIso($datos['te_nombre'] ?? ''), 0, 1, 'L');

        // Jornada y Año Lectivo
        $this->SetFont('Times', '', 12);
        $this->Cell(50, 10, 'JORNADA:', 0, 0, 'L');
        $this->SetFont('Times', 'B', 12);
        $this->Cell(35, 10, $this->toIso($datos['jo_nombre'] ?? ''), 0, 0, 'L');

        $this->SetFont('Times', '', 12);
        $this->Cell(35, 10, $this->toIso('AÑO LECTIVO:'), 0, 0, 'L');
        $this->SetFont('Times', 'B', 12);
        $this->Cell(30, 10, $anioLectivo, 0, 1, 'L');

        // Matrícula
        $this->SetFont('Times', '', 12);
        $this->Cell(50, 10, $this->toIso('MATRÍCULA:'), 0, 0, 'L');
        $this->SetFont('Times', 'B', 12);
        $this->Cell(30, 10, $matricula, 0, 1, 'L');

        // Grado / Curso
        $this->SetFont('Times', '', 12);
        $this->Cell(50, 10, 'GRADO/CURSO:', 0, 0, 'L');
        $this->SetFont('Times', 'B', 12);
        $this->Cell(140, 10, $this->toIso($datos['cu_nombre'] ?? ''), 0, 1, 'L');

        // Paralelo
        $this->SetFont('Times', '', 12);
        $this->Cell(50, 10, 'PARALELO:', 0, 0, 'L');
        $this->SetFont('Times', 'B', 12);
        $this->Cell(30, 10, '"' . $this->toIso($datos['pa_nombre'] ?? '') . '"', 0, 1, 'L');

        $this->Ln(15);

        // Fecha
        $this->SetFont('Times', '', 12);
        $this->Cell(0, 10, $this->toIso($this->fechaActual()), 0, 1, 'C');

        $this->Ln(22);

        // Firma Rector
        $this->SetFont('Times', '', 14);
        $this->Cell(0, 6, $this->toIso($this->institucion['in_nom_rector'] ?? ''), 0, 1, 'C');

        $this->SetFont('Times', 'B', 14);
        $this->Cell(0, 6, 'RECTOR(A) DEL PLANTEL', 0, 1, 'C');

        $this->renderizar($nombreEstudiante . '.pdf');
    }
}
