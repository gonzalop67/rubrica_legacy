<?php

namespace App\Controllers\Reportes;

use App\Controllers\Controller;
use App\Models\Reportes\ReporteParcialModel;
use App\Reports\ConsolidadoParcialReport;

class ReporteParcialController extends Controller
{
    private function truncarDosDecimales(float $valor): float
    {
        if ($valor == 0.0) {
            return 0.0;
        }
        $comprobacion = $valor + 0.000001;
        return floor($comprobacion * 100) / 100;
    }

    public function index()
    {
        $title            = $_SESSION['titulo_pagina'] ?? 'Reporte Consolidado por Parcial';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $model     = new ReporteParcialModel();
        $paralelos = $model->obtenerParalelosEspecialidad($idPeriodoLectivo);
        $periodos  = $model->obtenerPeriodosPrincipales($idPeriodoLectivo);

        return $this->view('reportes.parciales.index', compact(
            'title',
            'paralelos',
            'periodos'
        ));
    }

    public function listarAportes()
    {
        $idPeriodoEvaluacion = (int) ($_POST['id_periodo_evaluacion'] ?? 0);

        if ($idPeriodoEvaluacion <= 0) {
            $this->json(['ok' => false, 'aportes' => []], 422);
        }

        $model   = new ReporteParcialModel();
        $aportes = $model->obtenerAportesEvaluacion($idPeriodoEvaluacion);

        $this->json([
            'ok'      => true,
            'aportes' => $aportes
        ]);
    }

    public function generarExcel()
    {
        date_default_timezone_set('America/Guayaquil');

        $idParalelo          = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoEvaluacion = (int) ($_POST['id_periodo_evaluacion'] ?? 0);
        $idAporteEvaluacion  = (int) ($_POST['id_aporte_evaluacion'] ?? 0);
        $idPeriodoLectivo    = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idPeriodoEvaluacion <= 0 || $idAporteEvaluacion <= 0) {
            http_response_code(422);
            exit('Faltan parámetros obligatorios para generar el reporte.');
        }

        $model = new ReporteParcialModel();

        $institucion    = $model->obtenerInstitucion();
        $periodoLectivo = $model->obtenerPeriodoLectivo($idPeriodoLectivo);
        $infoParalelo   = $model->obtenerInfoParalelo($idParalelo);
        $nombreAporte   = $model->obtenerNombreAporte($idAporteEvaluacion);

        if (!$institucion || !$periodoLectivo || !$infoParalelo) {
            http_response_code(404);
            exit('No se encontraron los datos necesarios para generar el reporte.');
        }

        $mesesAbrev   = [0, "ENE", "FEB", "MAR", "ABR", "MAY", "JUN", "JUL", "AGO", "SEP", "OCT", "NOV", "DIC"];
        $fechaInicial = explode("-", (string) ($periodoLectivo['pe_fecha_inicio'] ?? ''));
        $fechaFinal   = explode("-", (string) ($periodoLectivo['pe_fecha_fin'] ?? ''));
        $ciclo        = '';

        if (count($fechaInicial) >= 2 && count($fechaFinal) >= 2) {
            $ciclo = ($mesesAbrev[(int) $fechaInicial[1]] ?? '') . ' ' . $fechaInicial[0]
                   . ' - ' . ($mesesAbrev[(int) $fechaFinal[1]] ?? '') . ' ' . $fechaFinal[0];
        }

        $asignaturas      = $model->obtenerAsignaturasParalelo($idParalelo, $idPeriodoLectivo);
        $estudiantes      = $model->obtenerEstudiantesActivos($idParalelo, $idPeriodoLectivo);
        $contNotasValidas = array_fill(0, count($asignaturas), 0);
        $filasEstudiantes = [];

        foreach ($estudiantes as $est) {
            $idEstudiante  = (int) $est['id_estudiante'];
            $notasFila     = [];
            $sumaPromedios = 0.0;
            $cuantitativas = 0;

            foreach ($asignaturas as $idx => $asig) {
                $idAsignatura     = (int) $asig['id_asignatura'];
                $idTipoAsignatura = (int) $asig['id_tipo_asignatura'];

                if ($idTipoAsignatura === 1) {
                    $promedio = $model->calcularPromedioAporte($idAporteEvaluacion, $idEstudiante, $idParalelo, $idAsignatura);
                    $sumaPromedios += $promedio;

                    if ($promedio == 0.0) {
                        $notasFila[] = ' ';
                    } else {
                        $notasFila[] = $this->truncarDosDecimales($promedio);
                        $contNotasValidas[$idx]++;
                    }
                    $cuantitativas++;
                } else {
                    $notasFila[] = $model->obtenerCalificacionCualitativa($idAporteEvaluacion, $idEstudiante, $idParalelo, $idAsignatura);
                }
            }

            $promedioEstudiante = $cuantitativas > 0 ? ($sumaPromedios / $cuantitativas) : 0.0;

            $filasEstudiantes[] = [
                'nombre'   => trim($est['es_apellidos'] . ' ' . $est['es_nombres']),
                'notas'    => $notasFila,
                'promedio' => $promedioEstudiante == 0.0 ? '' : $this->truncarDosDecimales($promedioEstudiante),
            ];
        }

        $docentes = $model->obtenerDocentesParalelo($idPeriodoLectivo, (int) $infoParalelo['id_curso'], $idParalelo);

        $nombreParalelo = $infoParalelo['cu_nombre'] . ' "' . $infoParalelo['pa_nombre'] . '" - ' . $infoParalelo['es_figura'];
        $nombreLectivo  = $periodoLectivo['pe_anio_inicio'] . ' - ' . $periodoLectivo['pe_anio_fin'];

        $reporte = new ConsolidadoParcialReport($institucion);
        $reporte->generar([
            'nombre_aporte'          => $nombreAporte,
            'nombre_paralelo'        => $nombreParalelo,
            'nombre_periodo_lectivo' => $nombreLectivo,
            'jornada'                => $infoParalelo['jo_nombre'] ?? '',
            'ciclo'                  => $ciclo,
            'asignaturas'            => $asignaturas,
            'filas_estudiantes'      => $filasEstudiantes,
            'cont_notas_validas'     => $contNotasValidas,
            'docentes'               => $docentes,
        ]);
    }
}
