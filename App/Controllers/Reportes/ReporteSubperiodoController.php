<?php

namespace App\Controllers\Reportes;

use App\Controllers\Controller;
use App\Models\Reportes\ReporteSubperiodoModel;
use App\Reports\CuadroSubperiodoReport;

class ReporteSubperiodoController extends Controller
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
        $title            = $_SESSION['titulo_pagina'] ?? 'Reportes de Subperiodo a Excel';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $model     = new ReporteSubperiodoModel();
        $paralelos = $model->obtenerParalelosEspecialidad($idPeriodoLectivo);
        $periodos  = $model->obtenerPeriodosPrincipales($idPeriodoLectivo);

        return $this->view('reportes.subperiodos.index', compact(
            'title',
            'paralelos',
            'periodos'
        ));
    }

    public function generarExcel()
    {
        date_default_timezone_set('America/Guayaquil');

        $idParalelo          = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoEvaluacion = (int) ($_POST['id_periodo_evaluacion'] ?? 0);
        $idPeriodoLectivo    = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idPeriodoEvaluacion <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            exit('Faltan parámetros obligatorios (paralelo, periodo de evaluación o periodo lectivo).');
        }

        $model = new ReporteSubperiodoModel();

        $institucion             = $model->obtenerInstitucion();
        $periodoLectivo          = $model->obtenerPeriodoLectivo($idPeriodoLectivo);
        $infoParalelo            = $model->obtenerInfoParalelo($idParalelo);
        $nombrePeriodoEvaluacion = $model->obtenerNombrePeriodoEvaluacion($idPeriodoEvaluacion);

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
        $estudiantes      = $model->obtenerEstudiantesParalelo($idParalelo, $idPeriodoLectivo);
        $quienInsertaComp = $periodoLectivo['quien_inserta_comp'] ?? 'tutor';

        $contNotasValidas = array_fill(0, count($asignaturas), 0);
        $filasEstudiantes = [];
        $cuantitativas    = 0;

        foreach ($estudiantes as $est) {
            $idEstudiante = (int) $est['id_estudiante'];
            $terminacion  = ($est['dg_abreviatura'] === 'M') ? 'O' : 'A';
            $observacion  = ($est['es_retirado'] === 'S') ? 'RETIRAD' . $terminacion : '';

            $notasFila         = [];
            $sumaPromedios     = 0.0;
            $contCuantitativas = 0;

            foreach ($asignaturas as $idx => $asig) {
                $idAsignatura     = (int) $asig['id_asignatura'];
                $idTipoAsignatura = (int) $asig['id_tipo_asignatura'];

                if ($idTipoAsignatura === 1) {
                    $promedio = $model->calcularPromedioSubperiodo($idPeriodoEvaluacion, $idEstudiante, $idParalelo, $idAsignatura);
                    $sumaPromedios += $promedio;

                    if ($promedio > 0.0) {
                        $contNotasValidas[$idx]++;
                        $notasFila[] = $this->truncarDosDecimales($promedio);
                    } else {
                        $notasFila[] = '';
                    }
                    $contCuantitativas++;
                } else {
                    $cualitativa = trim((string) $model->obtenerCalificacionCualitativaSubperiodo(
                        $idPeriodoEvaluacion,
                        $idEstudiante,
                        $idParalelo,
                        $idAsignatura
                    ));

                    $notasFila[] = (strtoupper($cualitativa) === 'S/N') ? '' : $cualitativa;
                }
            }

            if ($contCuantitativas > 0) {
                $cuantitativas = $contCuantitativas;
            }

            $promedioEstudiante = ($contCuantitativas > 0) ? ($sumaPromedios / $contCuantitativas) : 0.0;
            $promedioCelda      = ($est['es_retirado'] === 'S' || $promedioEstudiante == 0.0)
                ? ''
                : $this->truncarDosDecimales($promedioEstudiante);

            $comportamiento = $model->obtenerComportamientoSubperiodo(
                $idPeriodoEvaluacion,
                $idEstudiante,
                $idParalelo,
                $quienInsertaComp
            );

            $filasEstudiantes[] = [
                'nombre'         => trim($est['es_apellidos'] . ' ' . $est['es_nombres']),
                'observacion'    => $observacion,
                'notas'          => $notasFila,
                'promedio'       => $promedioCelda,
                'comportamiento' => $comportamiento,
            ];
        }

        $docentes = $model->obtenerDocentesParalelo($idPeriodoLectivo, (int) $infoParalelo['id_curso'], $idParalelo);

        $nombreCurso          = $infoParalelo['cu_nombre'] . ' "' . $infoParalelo['pa_nombre'] . '" - ' . $infoParalelo['es_figura'];
        $nombrePeriodoLectivo = $periodoLectivo['pe_anio_inicio'] . ' - ' . $periodoLectivo['pe_anio_fin'];

        $reporte = new CuadroSubperiodoReport($institucion);
        $reporte->generar([
            'nombre_periodo_eval'    => $nombrePeriodoEvaluacion,
            'nombre_curso'           => $nombreCurso,
            'nombre_paralelo'        => $infoParalelo['pa_nombre'],
            'nombre_periodo_lectivo' => $nombrePeriodoLectivo,
            'jornada'                => $infoParalelo['jo_nombre'] ?? '',
            'ciclo'                  => $ciclo,
            'asignaturas'            => $asignaturas,
            'filas_estudiantes'      => $filasEstudiantes,
            'cont_notas_validas'     => $contNotasValidas,
            'cuantitativas'          => $cuantitativas,
            'docentes'               => $docentes,
        ]);
    }
}
