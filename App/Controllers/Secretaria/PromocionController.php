<?php

namespace App\Controllers\Secretaria;

use App\Controllers\Controller;
use App\Models\Secretaria\PromocionModel;
use App\Reports\CertificadoPromocionReport;

class PromocionController extends Controller
{
    public function index()
    {
        $title            = $_SESSION['titulo_pagina'] ?? 'Reporte de Promociones';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $model     = new PromocionModel();
        $paralelos = $model->obtenerParalelosEspecialidad($idPeriodoLectivo);

        return $this->view('secretaria.promociones.index', compact(
            'title',
            'paralelos'
        ));
    }

    public function listarEstudiantes()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'mensaje' => 'Parámetros inválidos.']);
            exit;
        }

        $model       = new PromocionModel();
        $estudiantes = $model->obtenerEstudiantesPromocion($idParalelo, $idPeriodoLectivo);

        $data = [];
        foreach ($estudiantes as $est) {
            $data[] = [
                'id_estudiante'    => (int) $est['id_estudiante'],
                'apellidos'        => $est['es_apellidos'],
                'nombres'          => $est['es_nombres'],
                'promedio_general' => $est['promedio_general'] !== null ? number_format((float) $est['promedio_general'], 2, '.', '') : '0.00',
                'observacion'      => ((int) $est['aprobado'] === 1) ? 'APRUEBA' : 'NO APRUEBA',
            ];
        }

        echo json_encode([
            'ok'          => true,
            'total'       => count($data),
            'estudiantes' => $data,
        ]);
        exit;
    }

    private function truncarDosDecimales(float $valor): float
    {
        if ($valor == 0.0) {
            return 0.0;
        }
        $comprobacion = $valor + 0.000001;
        return floor($comprobacion * 100) / 100;
    }

    public function generarPdf()
    {
        date_default_timezone_set('America/Guayaquil');

        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idEstudiante     = (int) ($_POST['id_estudiante'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idEstudiante <= 0 || $idPeriodoLectivo <= 0) {
            http_response_code(422);
            exit('Faltan parámetros obligatorios para generar el certificado de promoción.');
        }

        $model = new PromocionModel();

        $institucion = $model->obtenerInstitucion();
        $datosEst    = $model->obtenerDatosCertificadoEstudiante($idEstudiante, $idParalelo, $idPeriodoLectivo);

        if (!$institucion || !$datosEst) {
            http_response_code(404);
            exit('No se encontraron los datos del estudiante o de la institución.');
        }

        $mesesAbrev   = [0, 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $fechaInicio  = explode('-', (string) $datosEst['pe_fecha_inicio']);
        $fechaFin     = explode('-', (string) $datosEst['pe_fecha_fin']);
        $periodoEduc  = ($mesesAbrev[(int) $fechaInicio[1]] ?? '') . ' ' . $fechaInicio[0]
            . ' - ' . ($mesesAbrev[(int) $fechaFin[1]] ?? '') . ' ' . $fechaFin[0];

        $esIntensivo  = ((int) $datosEst['es_intensivo'] === 1);
        $asignaturas  = $model->obtenerAsignaturasCertificado($idParalelo, $idPeriodoLectivo, $esIntensivo);

        $filasNotas        = [];
        $sumaPromedios     = 0.0;
        $contCuantitativas = 0;
        $contNoAprueba     = 0;

        foreach ($asignaturas as $asig) {
            $idAsignatura     = (int) $asig['id_asignatura'];
            $idTipoAsignatura = (int) $asig['id_tipo_asignatura'];

            if ($idTipoAsignatura === 1) {
                $promedioFinal    = $model->calcularPromedioFinalAsignatura($idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura);
                $promedioTruncado = $this->truncarDosDecimales($promedioFinal);

                if ($promedioFinal < 7.0) {
                    $contNoAprueba++;
                }

                $sumaPromedios += $promedioFinal;
                $contCuantitativas++;

                $cualitativa = $model->obtenerEquivalenciaRendimiento($idPeriodoLectivo, $promedioTruncado);
                $notaFormateada = str_replace('.', ',', number_format($promedioTruncado, 2));

                $filasNotas[] = [
                    'tipo'        => 1,
                    'area'        => $asig['ar_nombre'],
                    'asignatura'  => $asig['as_nombre'],
                    'cuantitativa' => $notaFormateada,
                    'cualitativa' => $cualitativa,
                ];
            } else {
                $cualitativaData = $model->obtenerCalificacionCualitativaAnual($idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura);
                $filasNotas[] = [
                    'tipo'        => 2,
                    'area'        => $asig['ar_nombre'],
                    'asignatura'  => $asig['as_nombre'],
                    'cuantitativa' => $cualitativaData['ref_cualitativa'],
                    'cualitativa' => $cualitativaData['equivalencia_subnivel'],
                ];
            }
        }

        $promedioGeneralVal       = ($contCuantitativas > 0) ? ($sumaPromedios / $contCuantitativas) : 0.0;
        $promedioGeneralTruncado  = $this->truncarDosDecimales($promedioGeneralVal);
        $promedioGeneralStr       = str_replace('.', ',', number_format($promedioGeneralTruncado, 2));
        $cualitativaGeneral       = $model->obtenerEquivalenciaRendimiento($idPeriodoLectivo, $promedioGeneralTruncado);

        $comportamiento = $model->obtenerComportamientoCertificado($idPeriodoLectivo, $idEstudiante, $idParalelo);
        $cursoSuperior  = $model->obtenerCursoSuperior((int) $datosEst['id_curso']);

        $reporte = new CertificadoPromocionReport($institucion);
        $reporte->generar([
            'es_intensivo'        => $esIntensivo,
            'anio_lectivo'        => $datosEst['pe_anio_inicio'] . ' - ' . $datosEst['pe_anio_fin'],
            'periodo_educativo'   => $periodoEduc,
            'nivel_educacion'     => $datosEst['es_figura'],
            'nombre_estudiante'   => trim($datosEst['es_apellidos'] . ' ' . $datosEst['es_nombres']),
            'cedula'              => $datosEst['es_cedula'],
            'terminacion_genero'  => ($datosEst['dg_abreviatura'] === 'M') ? 'o' : 'a',
            'curso'               => $datosEst['cu_nombre'],
            'especialidad'        => $datosEst['es_figura'],
            'filas_notas'         => $filasNotas,
            'promedio_general'    => $promedioGeneralStr,
            'cualitativa_general' => $cualitativaGeneral,
            'comportamiento'      => $comportamiento,
            'curso_superior'      => $cursoSuperior,
            'es_promovido'        => ($contNoAprueba === 0),
        ]);
    }
}
