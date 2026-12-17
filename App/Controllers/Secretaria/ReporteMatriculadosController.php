<?php

namespace App\Controllers\Secretaria;

use App\Controllers\Controller;
use App\Models\Model;
use App\Reports\NominaMatriculadosReport;

class ReporteMatriculadosController extends Controller
{
    public function index()
    {
        $title = 'Reporte de Matriculados';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $db = new Model();
        $paralelos = $db->query(
            "SELECT p.id_paralelo, p.pa_nombre, c.cu_nombre, e.es_figura, j.jo_nombre
             FROM sw_paralelo p
             INNER JOIN sw_curso c ON c.id_curso = p.id_curso
             INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
             INNER JOIN sw_sub_nivel_educacion s ON s.id = e.subnivel_id 
             INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
             WHERE p.id_periodo_lectivo = ?
             ORDER BY c.cu_orden ASC, p.pa_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        return $this->view('secretaria.reportes.matriculados', compact('title', 'paralelos'));
    }

    public function generarPdf()
    {
        $idParalelo       = (int) ($_POST['cboParalelos'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0) {
            http_response_code(422);
            exit('Debe seleccionar un paralelo válido.');
        }

        $db = new Model();

        // 1. Datos de la institución
        $institucion = $db->query("SELECT * FROM sw_institucion LIMIT 1")->first();

        // 2. Periodo lectivo
        $periodo = $db->query(
            "SELECT pe_anio_inicio, pe_anio_fin FROM sw_periodo_lectivo WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();
        $nombrePeriodo = $periodo ? ($periodo['pe_anio_inicio'] . ' - ' . $periodo['pe_anio_fin']) : '';

        // 3. Datos del curso, especialidad, jornada y paralelo
        $infoParalelo = $db->query(
            "SELECT c.cu_nombre, e.es_nombre, e.es_figura, c.es_bach_tecnico,
                    j.jo_nombre, p.pa_nombre
             FROM sw_paralelo p
             INNER JOIN sw_curso c ON c.id_curso = p.id_curso
             INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
             INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
             WHERE p.id_paralelo = ?",
            [$idParalelo],
            'i'
        )->first();

        if (!$institucion || !$infoParalelo) {
            http_response_code(404);
            exit('No se encontraron los datos del paralelo o institución.');
        }

        if ((int) ($infoParalelo['es_bach_tecnico'] ?? 0) === 0) {
            $nombreCurso = $infoParalelo['cu_nombre'] . ' DE ' . $infoParalelo['es_figura'];
        } else {
            $nombreCurso = $infoParalelo['cu_nombre'] . ' DE ' . $infoParalelo['es_nombre'] . ': ' . $infoParalelo['es_figura'];
        }

        // 4. Listado de estudiantes matriculados activos
        $estudiantes = $db->query(
            "SELECT e.es_apellidos, e.es_nombres, ep.nro_matricula, e.es_cedula
             FROM sw_estudiante e
             INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
             WHERE ep.id_paralelo = ?
               AND ep.id_periodo_lectivo = ?
               AND ep.activo = 1
             ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();

        // 5. Generar PDF
        $reporte = new NominaMatriculadosReport($institucion);
        $reporte->generar([
            'nombre_periodo' => $nombrePeriodo,
            'nombre_curso'   => $nombreCurso,
            'jornada'        => $infoParalelo['jo_nombre'],
            'paralelo'       => $infoParalelo['pa_nombre'],
            'estudiantes'    => $estudiantes,
        ]);
    }
}
