<?php

namespace App\Controllers\Reportes;

use App\Controllers\Controller;
use App\Models\Reportes\ReporteAnualModel;
use App\Reports\CuadroAnualReport;

class ReporteAnualController extends Controller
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
        $title            = $_SESSION['titulo_pagina'] ?? 'Reporte Anual a Excel';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $model     = new ReporteAnualModel();
        $paralelos = $model->obtenerParalelosEspecialidad($idPeriodoLectivo);

        return $this->view('reportes.anual.index', compact(
            'title',
            'paralelos'
        ));
    }

    public function generarExcel()
    {
        date_default_timezone_set('America/Guayaquil');

        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            exit('Faltan parámetros obligatorios (paralelo o periodo lectivo).');
        }

        $model = new ReporteAnualModel();

        $institucion    = $model->obtenerInstitucion();
        $periodoLectivo = $model->obtenerPeriodoLectivo($idPeriodoLectivo);
        $infoParalelo   = $model->obtenerInfoParalelo($idParalelo);
        $supletorio     = $model->obtenerEquivalenciaSupletorio($idPeriodoLectivo);

        if (!$institucion || !$periodoLectivo || !$infoParalelo) {
            http_response_code(404);
            exit('No se encontraron los datos necesarios para generar el reporte.');
        }

        $rangoDesde       = (float) ($supletorio['rango_desde'] ?? 0);
        $rangoHasta       = (float) ($supletorio['rango_hasta'] ?? 0);
        $quienInsertaComp = $periodoLectivo['quien_inserta_comp'] ?? 'tutor';

        $estudiantes         = $model->obtenerEstudiantesActivos($idParalelo, $idPeriodoLectivo);
        $asignaturas         = $model->obtenerAsignaturasCuantitativas($idParalelo, $idPeriodoLectivo);
        $periodosPrincipales = $model->obtenerPeriodosPrincipales($idPeriodoLectivo);

        $filasEstudiantes = [];

        foreach ($estudiantes as $est) {
            $idEstudiante       = (int) $est['id_estudiante'];
            $celdasNotas        = [];
            $sumaPromediosFinal = 0.0;
            $contAsignaturas    = count($asignaturas);

            foreach ($asignaturas as $asig) {
                $idAsignatura   = (int) $asig['id_asignatura'];
                $sumaPonderada  = 0.0;

                // 1. Notas de cada periodo principal (id_tipo_periodo = 1)
                foreach ($periodosPrincipales as $periodo) {
                    $idPeriodoEval = (int) $periodo['id_periodo_evaluacion'];
                    $ponderacion   = (float) $periodo['pe_ponderacion'];

                    $notaSubperiodo = $model->calcularPromedioSubperiodo(
                        $idPeriodoEval,
                        $idEstudiante,
                        $idParalelo,
                        $idAsignatura
                    );

                    $notaTruncada  = $this->truncarDosDecimales($notaSubperiodo);
                    $celdasNotas[] = ($notaTruncada > 0.0) ? $notaTruncada : '';

                    $sumaPonderada += ($notaTruncada * $ponderacion);
                }

                // 2. Promedio Final de la asignatura (P. F.)
                $promedioFinalAsig = $this->truncarDosDecimales($sumaPonderada);

                if ($promedioFinalAsig >= $rangoDesde && $promedioFinalAsig <= $rangoHasta && $promedioFinalAsig > 0.0) {
                    $examenSupletorio = $model->calcularExamenSupletorio(
                        $idPeriodoLectivo,
                        $idEstudiante,
                        $idParalelo,
                        $idAsignatura
                    );

                    if ($examenSupletorio >= 7.0) {
                        $promedioFinalAsig = 7.0;
                    }
                }

                $celdasNotas[]       = ($promedioFinalAsig > 0.0) ? $promedioFinalAsig : '';
                $sumaPromediosFinal += $promedioFinalAsig;
            }

            // 3. Promedio General del estudiante (PROM. ANUAL)
            $promedioGeneral = ($contAsignaturas > 0)
                ? $this->truncarDosDecimales($sumaPromediosFinal / $contAsignaturas)
                : 0.0;

            $comportamiento = $model->obtenerComportamientoAnual(
                $idPeriodoLectivo,
                $idEstudiante,
                $idParalelo,
                $quienInsertaComp
            );

            $filasEstudiantes[] = [
                'nombre'         => trim($est['es_apellidos'] . ' ' . $est['es_nombres']),
                'celdas'         => $celdasNotas,
                'promedio_anual' => ($promedioGeneral > 0.0) ? $promedioGeneral : '',
                'comportamiento' => $comportamiento,
            ];
        }

        $nombreCurso          = $infoParalelo['cu_nombre'] . ' "' . $infoParalelo['pa_nombre'] . '" - ' . $infoParalelo['es_figura'];
        $nombrePeriodoLectivo = $periodoLectivo['pe_anio_inicio'] . ' - ' . $periodoLectivo['pe_anio_fin'];

        $reporte = new CuadroAnualReport($institucion);
        $reporte->generar([
            'nombre_curso'           => $nombreCurso,
            'nombre_periodo_lectivo' => $nombrePeriodoLectivo,
            'jornada'                => $infoParalelo['jo_nombre'] ?? '',
            'asignaturas'            => $asignaturas,
            'periodos_principales'   => $periodosPrincipales,
            'filas_estudiantes'      => $filasEstudiantes,
        ]);
    }
}
