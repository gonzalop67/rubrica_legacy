<?php

namespace App\Controllers\Reportes;

use App\Controllers\Controller;
use App\Models\Reportes\ReporteCuadroFinalModel;
use App\Reports\CuadroFinalReport;

class ReporteCuadroFinalController extends Controller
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
        $title            = $_SESSION['titulo_pagina'] ?? 'Reportes Cuadro Final a Excel';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $model     = new ReporteCuadroFinalModel();
        $paralelos = $model->obtenerParalelosEspecialidad($idPeriodoLectivo);

        return $this->view('reportes.cuadro_final.index', compact(
            'title',
            'paralelos'
        ));
    }

    public function generarExcel()
    {
        date_default_timezone_set('America/Guayaquil');
        set_time_limit(0);

        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            exit('Faltan parámetros obligatorios (paralelo o periodo lectivo).');
        }

        $model = new ReporteCuadroFinalModel();

        $institucion    = $model->obtenerInstitucion();
        $periodoLectivo = $model->obtenerPeriodoLectivo($idPeriodoLectivo);
        $infoParalelo   = $model->obtenerInfoParalelo($idParalelo);

        if (!$institucion || !$periodoLectivo || !$infoParalelo) {
            http_response_code(404);
            exit('No se encontraron los datos necesarios para generar el reporte.');
        }

        $asignaturas    = $model->obtenerAsignaturasCuantitativas($idParalelo, $idPeriodoLectivo);
        $numAsignaturas = count($asignaturas);

        if ($numAsignaturas === 0) {
            http_response_code(422);
            exit('El paralelo seleccionado no tiene asignaturas cuantitativas asociadas.');
        }

        $supEquiv = $model->obtenerEquivalenciaPorTipoPeriodo($idPeriodoLectivo, 2);
        $remEquiv = $model->obtenerEquivalenciaPorTipoPeriodo($idPeriodoLectivo, 3);

        $rangoDesdeSup = (float) ($supEquiv['rango_desde'] ?? 0);
        $rangoHastaSup = (float) ($supEquiv['rango_hasta'] ?? 0);
        $rangoDesdeRem = (float) ($remEquiv['rango_desde'] ?? 0);
        $rangoHastaRem = (float) ($remEquiv['rango_hasta'] ?? 0);

        $notaAprobacion   = (float) ($periodoLectivo['pe_nota_aprobacion'] ?? 7);
        $peAnioInicio     = (int) ($periodoLectivo['pe_anio_inicio'] ?? 0);
        $quienInsertaComp = (int) ($periodoLectivo['quien_inserta_comp_id'] ?? 1);

        $estudiantes      = $model->obtenerEstudiantesParalelo($idParalelo, $idPeriodoLectivo);
        $filasEstudiantes = [];

        foreach ($estudiantes as $est) {
            $idEstudiante = (int) $est['id_estudiante'];
            $retirado     = ($est['es_retirado'] === 'S');
            $terminacion  = ($est['dg_abreviatura'] === 'M') ? '' : 'A';
            $textoDesertor = 'DESERTOR' . $terminacion;

            $notasAsignaturas     = [];
            $sumaPromediosFinales = 0.0;
            $contAprobadas        = 0;
            $numSupletorios       = 0;
            $numRemediales        = 0;
            $contNoAprobadas      = 0;

            foreach ($asignaturas as $asig) {
                $idAsignatura = (int) $asig['id_asignatura'];

                if (!$retirado) {
                    $promedioAnual         = $model->calcularPromedioAnual($idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura);
                    $promedioAnualTruncado = $this->truncarDosDecimales($promedioAnual);
                    $promedioFinal         = $model->calcularPromedioFinal($idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura);
                    $promedioFinalTruncado = $this->truncarDosDecimales($promedioFinal);

                    $celdaSupletorio = '';

                    if ($promedioAnualTruncado >= $notaAprobacion) {
                        $contAprobadas++;
                    } else {
                        if ($peAnioInicio < 2023) {
                            if ($promedioAnual >= $rangoDesdeSup && $promedioAnual <= $rangoHastaSup) {
                                $supletorio = $model->obtenerCalificacionSupRemGracia($idEstudiante, $idParalelo, $idAsignatura, 2, $idPeriodoLectivo);
                                if ($supletorio !== null) {
                                    if ($supletorio >= $notaAprobacion) {
                                        $contAprobadas++;
                                    }
                                    $supTruncado     = $this->truncarDosDecimales($supletorio);
                                    $celdaSupletorio = ($supTruncado == 0.0) ? '' : $supTruncado;
                                } else {
                                    $numSupletorios++;
                                }
                            } elseif ($remEquiv && $promedioAnual >= $rangoDesdeRem && $promedioAnual <= $rangoHastaRem) {
                                $celdaSupletorio = 'R';
                                $numRemediales++;
                            } else {
                                $contNoAprobadas++;
                            }
                        } else {
                            if ($promedioAnual >= $rangoDesdeSup && $promedioAnualTruncado <= $rangoHastaSup) {
                                $supletorio = $model->obtenerCalificacionSupRemGracia($idEstudiante, $idParalelo, $idAsignatura, 2, $idPeriodoLectivo);
                                if ($supletorio !== null) {
                                    if ($supletorio >= $notaAprobacion) {
                                        $contAprobadas++;
                                    } else {
                                        $contNoAprobadas++;
                                    }
                                    $supTruncado     = $this->truncarDosDecimales($supletorio);
                                    $celdaSupletorio = ($supTruncado == 0.0) ? '' : $supTruncado;
                                } else {
                                    $numSupletorios++;
                                }
                            } else {
                                $contNoAprobadas++;
                            }
                        }
                    }

                    $sumaPromediosFinales += $promedioFinal;

                    $notasAsignaturas[] = [
                        'anual'      => ($promedioAnualTruncado == 0.0) ? '' : $promedioAnualTruncado,
                        'supletorio' => $celdaSupletorio,
                        'final'      => ($promedioFinalTruncado == 0.0) ? '' : $promedioFinalTruncado,
                    ];
                } else {
                    $notasAsignaturas[] = [
                        'anual'      => '',
                        'supletorio' => '',
                        'final'      => '',
                    ];
                }
            }

            // Promedio General y Observaciones
            if (!$retirado) {
                $promGeneralVal  = ($numAsignaturas > 0) ? $this->truncarDosDecimales($sumaPromediosFinales / $numAsignaturas) : 0.0;
                $promedioGeneral = ($promGeneralVal == 0.0) ? '' : $promGeneralVal;

                if ($contNoAprobadas > 0) {
                    $observaciones = 'NO APRUEBA';
                } elseif ($contAprobadas === $numAsignaturas) {
                    $observaciones = 'APROBADO';
                } elseif ($numSupletorios > 0 && $numRemediales === 0) {
                    $observaciones = 'SUPLETORIO';
                } elseif ($numSupletorios === 0 && $numRemediales > 0) {
                    $observaciones = 'REMEDIAL';
                } elseif ($numSupletorios > 0 && $numRemediales > 0) {
                    $observaciones = 'SUPLE./REME.';
                } else {
                    $observaciones = $textoDesertor;
                }

                $comportamiento = ($quienInsertaComp === 2)
                    ? $model->obtenerComportamientoAnualDocentes($idPeriodoLectivo, $idParalelo, $idEstudiante, $asignaturas)
                    : $model->obtenerComportamientoAnualTutor($idPeriodoLectivo, $idParalelo, $idEstudiante);
            } else {
                $promedioGeneral = '';
                $observaciones   = $textoDesertor;
                $comportamiento  = '';
            }

            $filasEstudiantes[] = [
                'nombre'           => trim($est['es_apellidos'] . ' ' . $est['es_nombres']),
                'notas'            => $notasAsignaturas,
                'promedio_general' => $promedioGeneral,
                'comportamiento'   => $comportamiento,
                'observaciones'    => $observaciones,
            ];
        }

        $nombreCurso            = $infoParalelo['cu_nombre'] . ' - ' . $infoParalelo['es_figura'];
        $nombreParaleloCompleto = $infoParalelo['cu_nombre'] . ' "' . $infoParalelo['pa_nombre'] . '" - ' . $infoParalelo['es_figura'];
        $nombrePeriodoLectivo   = $periodoLectivo['pe_anio_inicio'] . ' - ' . $periodoLectivo['pe_anio_fin'];

        $reporte = new CuadroFinalReport($institucion);
        $reporte->generar([
            'nombre_curso'             => $nombreCurso,
            'nom_paralelo'             => $infoParalelo['pa_nombre'],
            'nombre_paralelo_completo' => $nombreParaleloCompleto,
            'nombre_periodo_lectivo'   => $nombrePeriodoLectivo,
            'jornada'                  => $infoParalelo['jo_nombre'] ?? '',
            'asignaturas'              => $asignaturas,
            'filas_estudiantes'        => $filasEstudiantes,
        ]);
    }
}
