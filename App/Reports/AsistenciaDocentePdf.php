<?php

namespace App\Reports;

class AsistenciaDocentePdf extends BasePdfReport
{
    protected array $datos = [];

    public function generar(array $datos): void
    {
        $this->datos = $datos;

        $this->AliasNbPages();
        $this->SetAutoPageBreak(true, 32);
        $this->AddPage();

        $tipos  = $this->datos['tipos'] ?? [];
        $nomina = $this->datos['nomina'] ?? [];
        $fecha  = $this->datos['fecha'] ?? '';

        $cabecera      = $this->datos['cabecera'] ?? [];
        $nombreUsuario = $this->toIso($cabecera['docente'] ?? '');

        // Cuerpo de la tabla
        $this->SetFont('Arial', '', 9);
        $totalTipos = count($tipos);

        if (!empty($nomina)) {
            $contador = 0;
            foreach ($nomina as $alumno) {
                $contador++;
                $idEst          = (int) $alumno['id_estudiante'];
                $idTipoGuardado = (int) $alumno['id_tipo_inasistencia'];

                $this->Cell(12, 6, (string) $contador, 1, 0, 'C');
                $this->Cell(12, 6, (string) $idEst, 1, 0, 'C');
                $this->Cell(96, 6, $this->toIso($alumno['nombre_completo'] ?? ''), 1, 0, 'L');

                foreach ($tipos as $tipoColumna) {
                    $marca = ((int) $tipoColumna['id_tipo_inasistencia'] === $idTipoGuardado) ? '*' : ' ';
                    $this->Cell(14, 6, $marca, 1, 0, 'C');
                }
                $this->Ln();
            }
        } else {
            $this->Cell(120 + ($totalTipos * 14), 7, 'No se encontraron alumnos registrados.', 1, 1, 'C');
        }

        // Firma del docente
        $y = $this->GetY() + 14;
        if ($y > 248) {
            $this->AddPage();
            $y = $this->GetY() + 14;
        }

        $this->SetY($y);
        $this->SetFont('Arial', '', 10);
        $this->Cell(15, 6, 'Prof.: ', 0, 0, 'L');
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(105, 6, $nombreUsuario, 0, 0, 'L');

        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 6, 'f.) ___________________________', 0, 1, 'L');

        $nombreArchivo = 'REPORTE_ASISTENCIA_'
            . str_replace('"', '', $cabecera['paralelo_completo'] ?? '') . '_'
            . ($cabecera['asignatura'] ?? '') . '_'
            . $fecha . '.pdf';
        $nombreArchivo = preg_replace('/[\/\\\\:*?"<>|]/', '', $nombreArchivo);

        $this->renderizar($nombreArchivo);
    }

    public function Header(): void
    {
        $cabecera = $this->datos['cabecera'] ?? [];
        $tipos    = $this->datos['tipos'] ?? [];
        $fecha    = $this->datos['fecha'] ?? '';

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

        $this->SetFont('Arial', 'I', 11);
        $this->Cell(0, 5.5, $this->toIso($this->institucion['in_direccion'] ?? ''), 0, 1, 'C');

        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 5.5, $this->toIso('Teléfono: ' . ($this->institucion['in_telefono'] ?? '')), 0, 1, 'C');

        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 5.5, 'AMIE: ' . ($this->institucion['in_amie'] ?? ''), 0, 1, 'C');

        $this->Ln(4);
        $this->Line(10, $this->GetY(), $this->GetPageWidth() - 10, $this->GetY());
        $this->Ln(3);

        // Título y Período Lectivo
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 6, $this->toIso('REPORTE DE ASISTENCIA DIARIA: ' . $fecha), 0, 1, 'C');

        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, $this->toIso('AÑO LECTIVO: ' . ($cabecera['periodo_lectivo'] ?? '')), 0, 1, 'C');
        $this->Ln(3);

        // Bloque Informativo
        $nombreHoraClase = 'N/A';
        if (!empty($cabecera['hora_nombre'])) {
            $inicio          = substr((string) ($cabecera['hora_inicio'] ?? ''), 0, 5);
            $fin             = substr((string) ($cabecera['hora_fin'] ?? ''), 0, 5);
            $nombreHoraClase = $cabecera['hora_nombre'] . " ({$inicio} - {$fin})";
        }

        $this->SetFont('Arial', '', 9.5);
        $this->Cell(38, 5.5, 'ASIGNATURA:', 0, 0, 'L');
        $this->SetFont('Arial', 'B', 9.5);
        $this->Cell(0, 5.5, $this->toIso($cabecera['asignatura'] ?? ''), 0, 1, 'L');

        $this->SetFont('Arial', '', 9.5);
        $this->Cell(38, 5.5, 'CURSO / PARALELO:', 0, 0, 'L');
        $this->SetFont('Arial', 'B', 9.5);
        $this->Cell(0, 5.5, $this->toIso($cabecera['paralelo_completo'] ?? ''), 0, 1, 'L');

        $this->SetFont('Arial', '', 9.5);
        $this->Cell(38, 5.5, 'BLOQUE HORARIO:', 0, 0, 'L');
        $this->SetFont('Arial', 'B', 9.5);
        $this->Cell(0, 5.5, $this->toIso($nombreHoraClase), 0, 1, 'L');
        $this->Ln(3);

        // Glosario dinámico
        $this->SetFont('Arial', 'B', 8.5);
        $this->Cell(0, 4.5, 'Glosario de Novedades de Asistencia:', 0, 1, 'L');
        $this->SetFont('Arial', '', 8.5);

        $mensajeGlosario = '';
        foreach ($tipos as $tipo) {
            $mensajeGlosario .= ' [' . $tipo['ti_sigla'] . ']: ' . $tipo['ti_nombre'] . '   ';
        }
        $this->MultiCell(0, 4.5, $this->toIso(trim($mensajeGlosario)), 0, 'L');
        $this->Ln(3);

        // Cabeceras de la tabla
        $this->SetFont('Arial', 'B', 9.5);
        $this->Cell(12, 7, 'Nro.', 1, 0, 'C');
        $this->Cell(12, 7, 'ID', 1, 0, 'C');
        $this->Cell(96, 7, 'NOMINA DEL ESTUDIANTE', 1, 0, 'C');

        foreach ($tipos as $tipoCol) {
            $this->Cell(14, 7, $this->toIso($tipoCol['ti_sigla'] ?? ''), 1, 0, 'C');
        }
        $this->Ln();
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
