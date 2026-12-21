<?php

namespace App\Controllers\Reportes;

use App\Controllers\Controller;
use App\Models\Reportes\ReporteAsignaturaModel;
use App\Reports\CalificacionesAsignaturaReport;

class ReporteAsignaturaController extends Controller
{
    private function truncarDosDecimales(float $valor): float
    {
        if ($valor == 0.0) {
            return 0.0;
        }
        $comprobacion = $valor + 0.000001;
        return floor($comprobacion * 100) / 100;
    }

    private function construirMatrizCalificaciones(ReporteAsignaturaModel $model, int $idParalelo, int $idAsignatura, int $idPeriodoLectivo): array
    {
        $estructura  = $model->obtenerEstructuraEvaluacion($idPeriodoLectivo);
        $estudiantes = $model->obtenerEstudiantesActivos($idParalelo, $idPeriodoLectivo);
        $notasMapa   = $model->obtenerNotasParaleloAsignatura($idParalelo, $idAsignatura);

        $filas = [];

        foreach ($estudiantes as $est) {
            $idEst                 = (int) $est['id_estudiante'];
            $sumaPromediosPeriodos = 0.0;
            $totalPeriodosContados = 0;
            $periodosEstudiante    = [];

            foreach ($estructura as $p) {
                $promedioPonderadoBimestre  = 0.0;
                $sumaPonderacionesEfectivas = 0.0;
                $aportesEstudiante          = [];

                foreach ($p['aportes'] as $a) {
                    $sumaInsumos     = 0.0;
                    $cantidadInsumos = 0;
                    $insumosNotas    = [];

                    foreach ($a['insumos'] as $insumo) {
                        $cantidadInsumos++;
                        $idRubrica = (int) $insumo['id'];

                        if (isset($notasMapa[$idEst][$idRubrica])) {
                            $nota = $notasMapa[$idEst][$idRubrica];
                            $insumosNotas[] = [
                                'valor'    => $nota,
                                'texto'    => number_format($nota, 2, '.', ''),
                                'reprobada'=> ($nota < 7.0),
                            ];
                            $sumaInsumos += $nota;
                        } else {
                            $insumosNotas[] = [
                                'valor'    => null,
                                'texto'    => '-',
                                'reprobada'=> true,
                            ];
                        }
                    }

                    $promedioAporte = ($cantidadInsumos > 0)
                        ? $this->truncarDosDecimales($sumaInsumos / $cantidadInsumos)
                        : 0.0;

                    $aportesEstudiante[] = [
                        'tipo'            => $a['tipo'],
                        'insumos'         => $insumosNotas,
                        'promedio_valor'  => $promedioAporte,
                        'promedio_texto'  => ($promedioAporte == 0.0) ? '-' : number_format($promedioAporte, 2, '.', ''),
                        'reprobada'       => ($promedioAporte < 7.0),
                    ];

                    $factorPonderacion           = ($a['ponderacion'] > 1) ? ($a['ponderacion'] / 100) : $a['ponderacion'];
                    $promedioPonderadoBimestre  += ($promedioAporte * $factorPonderacion);
                    $sumaPonderacionesEfectivas += $factorPonderacion;
                }

                $promedioPeriodo = ($sumaPonderacionesEfectivas > 0)
                    ? $this->truncarDosDecimales($promedioPonderadoBimestre / $sumaPonderacionesEfectivas)
                    : 0.0;

                $periodosEstudiante[] = [
                    'aportes'        => $aportesEstudiante,
                    'promedio_valor' => $promedioPeriodo,
                    'promedio_texto' => ($promedioPeriodo == 0.0) ? '-' : number_format($promedioPeriodo, 2, '.', ''),
                    'reprobada'      => ($promedioPeriodo < 7.0),
                ];

                $sumaPromediosPeriodos += $promedioPeriodo;
                $totalPeriodosContados++;
            }

            $promedioFinal = ($totalPeriodosContados > 0)
                ? $this->truncarDosDecimales($sumaPromediosPeriodos / $totalPeriodosContados)
                : 0.0;

            $supletorioVal = $model->calcularExamenSupletorio($idPeriodoLectivo, $idEst, $idParalelo, $idAsignatura);

            $filas[] = [
                'nombre'           => $est['nombre_completo'],
                'periodos'         => $periodosEstudiante,
                'promedio_final'   => $promedioFinal,
                'promedio_texto'   => ($promedioFinal == 0.0) ? '-' : number_format($promedioFinal, 2, '.', ''),
                'supletorio_valor' => $supletorioVal,
                'supletorio_texto' => ($supletorioVal == 0.0) ? '' : number_format($supletorioVal, 2, '.', ''),
            ];
        }

        return [
            'estructura' => $estructura,
            'filas'      => $filas,
        ];
    }

    public function index()
    {
        $title            = $_SESSION['titulo_pagina'] ?? 'Reporte por Asignaturas';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $model     = new ReporteAsignaturaModel();
        $paralelos = $model->obtenerParalelosEspecialidad($idPeriodoLectivo);

        return $this->view('reportes.asignaturas.index', compact(
            'title',
            'paralelos'
        ));
    }

    public function listarAsignaturas()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'mensaje' => 'Parámetros inválidos.']);
            exit;
        }

        $model       = new ReporteAsignaturaModel();
        $asignaturas = $model->obtenerAsignaturasPorParalelo($idParalelo, $idPeriodoLectivo);

        $data = [];
        foreach ($asignaturas as $a) {
            $data[] = [
                'id_asignatura' => (int) $a['id_asignatura'],
                'as_nombre'     => $a['as_nombre'],
                'docente'       => !empty($a['us_shortname']) ? $a['us_shortname'] : 'Por asignar',
            ];
        }

        echo json_encode(['ok' => true, 'asignaturas' => $data]);
        exit;
    }

    public function obtenerTabla()
    {
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idAsignatura     = (int) ($_POST['id_asignatura'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idAsignatura <= 0 || $idPeriodoLectivo <= 0) {
            echo "<p style='color: #dd4b39; text-align: center; padding: 15px;'>Acceso directo no permitido o datos incompletos.</p>";
            exit;
        }

        $model  = new ReporteAsignaturaModel();
        $matriz = $this->construirMatrizCalificaciones($model, $idParalelo, $idAsignatura, $idPeriodoLectivo);

        if (empty($matriz['filas'])) {
            echo "<p style='color: #666; text-align: center; padding: 15px;'>No existen estudiantes matriculados o activos en este paralelo.</p>";
            exit;
        }

        return $this->view('reportes.asignaturas._tabla', [
            'estructura' => $matriz['estructura'],
            'filas'      => $matriz['filas'],
        ]);
    }

    public function exportarExcel()
    {
        date_default_timezone_set('America/Guayaquil');

        $idParalelo       = (int) ($_GET['id_paralelo'] ?? 0);
        $idAsignatura     = (int) ($_GET['id_asignatura'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idAsignatura <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            exit('Acceso directo no permitido o datos incompletos.');
        }

        $model       = new ReporteAsignaturaModel();
        $institucion = $model->obtenerInstitucion() ?? [];
        $info        = $model->obtenerInfoParaleloAsignatura($idParalelo, $idAsignatura, $idPeriodoLectivo);
        $matriz      = $this->construirMatrizCalificaciones($model, $idParalelo, $idAsignatura, $idPeriodoLectivo);

        if (empty($matriz['filas'])) {
            http_response_code(404);
            exit('No existen estudiantes matriculados o activos en este paralelo.');
        }

        $reporte = new CalificacionesAsignaturaReport($institucion);
        $reporte->generar([
            'info'       => $info,
            'estructura' => $matriz['estructura'],
            'filas'      => $matriz['filas'],
        ]);
    }
}
