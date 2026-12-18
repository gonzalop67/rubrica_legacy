<?php

namespace App\Controllers\Secretaria;

use App\Controllers\Controller;
use App\Models\Model;
use App\Reports\LibretaAnualReport;
use App\Reports\RendimientoAcademicoReport;

class LibretacionController extends Controller
{
    private function truncarDosDecimales(float $valor): float
    {
        if ($valor == 0.0) {
            return 0.0;
        }
        $comprobacion = $valor + 0.000001;
        return floor($comprobacion * 100) / 100;
    }

    private function obtenerEquivalenciaRendimiento(Model $db, int $idPeriodoLectivo, float $calificacion): string
    {
        $escala = $db->query(
            "SELECT ec_cualitativa
             FROM sw_escala_calificaciones
             WHERE id_periodo_lectivo = ?
               AND ? BETWEEN ec_nota_minima AND ec_nota_maxima
             LIMIT 1",
            [$idPeriodoLectivo, $calificacion],
            'id'
        )->first();

        return $escala['ec_cualitativa'] ?? '';
    }

    public function index()
    {
        $title = 'Libretación Académica';
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $db = new Model();

        $paralelos = $db->query(
            "SELECT p.id_paralelo, p.pa_nombre, c.cu_nombre, e.es_figura, j.jo_nombre
             FROM sw_paralelo p
             INNER JOIN sw_curso c ON c.id_curso = p.id_curso
             INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
             INNER JOIN sw_sub_nivel_educacion t ON t.id = e.subnivel_id 
             INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
             WHERE p.id_periodo_lectivo = ?
             ORDER BY c.cu_orden ASC, p.pa_orden ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        $periodosEvaluacion = $db->query(
            "SELECT id_periodo_evaluacion, pe_nombre
             FROM sw_periodo_evaluacion
             WHERE id_periodo_lectivo = ? 
             AND id_tipo_periodo = 1 
             ORDER BY id_periodo_evaluacion ASC",
            [$idPeriodoLectivo],
            'i'
        )->get();

        return $this->view('secretaria.libretacion.index', compact(
            'title',
            'paralelos',
            'periodosEvaluacion'
        ));
    }

    public function listarEstudiantes()
    {
        $idParalelo          = (int) ($_POST['id_paralelo'] ?? 0);
        $idPeriodoEvaluacion = (int) ($_POST['id_periodo_evaluacion'] ?? 0);
        $idPeriodoLectivo    = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0) {
            $this->json(['ok' => false, 'estudiantes' => []], 422);
        }

        $db = new Model();

        $estudiantesDb = $db->query(
            "SELECT e.id_estudiante, e.es_apellidos, e.es_nombres, ep.nro_matricula
             FROM sw_estudiante e
             INNER JOIN sw_estudiante_periodo_lectivo ep ON e.id_estudiante = ep.id_estudiante
             WHERE ep.id_paralelo = ?
               AND ep.id_periodo_lectivo = ?
               AND ep.activo = 1
             ORDER BY e.es_apellidos ASC, e.es_nombres ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();

        $sqlAsignaturas = "SELECT a.id_asignatura
                           FROM sw_asignatura_curso ac
                           INNER JOIN sw_paralelo p ON ac.id_curso = p.id_curso
                           INNER JOIN sw_asignatura a ON ac.id_asignatura = a.id_asignatura
                           WHERE p.id_paralelo = ?
                             AND a.id_tipo_asignatura = 1";
        $paramsAsig = [$idParalelo];
        $typesAsig  = 'i';

        if ($idPeriodoEvaluacion === 0) {
            $sqlAsignaturas .= " AND ac.id_periodo_lectivo = ?";
            $paramsAsig[]    = $idPeriodoLectivo;
            $typesAsig      .= 'i';
        }

        $asignaturas = $db->query($sqlAsignaturas, $paramsAsig, $typesAsig)->get();

        $resultado = [];
        foreach ($estudiantesDb as $est) {
            $idEstudiante  = (int) $est['id_estudiante'];
            $sumaPromedios = 0.0;
            $contador      = 0;

            foreach ($asignaturas as $asig) {
                $idAsignatura = (int) $asig['id_asignatura'];

                if ($idPeriodoEvaluacion > 0) {
                    $rowNota = $db->query(
                        "SELECT calcular_promedio_sub_periodo(?, ?, ?, ?) AS promedio",
                        [$idPeriodoEvaluacion, $idEstudiante, $idParalelo, $idAsignatura],
                        'iiii'
                    )->first();
                } else {
                    $rowNota = $db->query(
                        "SELECT calcular_promedio_final(?, ?, ?, ?) AS promedio",
                        [$idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura],
                        'iiii'
                    )->first();
                }

                $nota = (float) ($rowNota['promedio'] ?? 0);
                $sumaPromedios += $nota;
                $contador++;
            }

            $promedioGeneral  = $contador > 0 ? ($sumaPromedios / $contador) : 0.0;
            $promedioTruncado = $this->truncarDosDecimales($promedioGeneral);
            $promedioTexto    = str_replace('.', ',', number_format($promedioTruncado, 2));

            if ($idPeriodoEvaluacion > 0) {
                $parteEntera = (int) $promedioGeneral;
                $rowEscala   = $db->query(
                    "SELECT equivalencia_subnivel FROM sw_escala_referencial WHERE nota_cuantitativa = ?",
                    [$parteEntera],
                    'i'
                )->first();
                $cualitativa = $rowEscala['equivalencia_subnivel'] ?? '';
            } else {
                $cualitativa = $this->obtenerEquivalenciaRendimiento($db, $idPeriodoLectivo, $promedioTruncado);
            }

            $resultado[] = [
                'id_estudiante' => $idEstudiante,
                'nro_matricula' => str_pad((string) ($est['nro_matricula'] ?? '0'), 4, '0', STR_PAD_LEFT),
                'nombre'        => trim($est['es_apellidos'] . ' ' . $est['es_nombres']),
                'promedio'      => $promedioTexto,
                'cualitativa'   => $cualitativa,
            ];
        }

        $this->json([
            'ok'          => true,
            'estudiantes' => $resultado
        ]);
    }

    public function generarSubperiodoPdf()
    {
        $idParalelo          = (int) ($_POST['id_paralelo'] ?? 0);
        $idEstudiante        = (int) ($_POST['id_estudiante'] ?? 0);
        $idPeriodoEvaluacion = (int) ($_POST['id_periodo_evaluacion'] ?? 0);
        $idPeriodoLectivo    = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idEstudiante <= 0 || $idPeriodoEvaluacion <= 0) {
            http_response_code(422);
            exit('Faltan parámetros obligatorios para generar la libreta.');
        }

        $db = new Model();

        $institucion = $db->query("SELECT * FROM sw_institucion LIMIT 1")->first();

        $periodoEval = $db->query(
            "SELECT pe_nombre FROM sw_periodo_evaluacion WHERE id_periodo_evaluacion = ?",
            [$idPeriodoEvaluacion],
            'i'
        )->first();

        $periodoLectivo = $db->query(
            "SELECT pe_anio_inicio, pe_anio_fin, pe_fecha_inicio, pe_fecha_fin
             FROM sw_periodo_lectivo
             WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();

        $infoParalelo = $db->query(
            "SELECT c.es_intensivo, e.es_figura, c.cu_nombre, p.pa_nombre, j.jo_nombre
             FROM sw_paralelo p
             INNER JOIN sw_curso c ON c.id_curso = p.id_curso
             INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
             INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
             WHERE p.id_paralelo = ?",
            [$idParalelo],
            'i'
        )->first();

        $estudiante = $db->query(
            "SELECT es_apellidos, es_nombres FROM sw_estudiante WHERE id_estudiante = ?",
            [$idEstudiante],
            'i'
        )->first();

        if (!$institucion || !$periodoEval || !$periodoLectivo || !$infoParalelo || !$estudiante) {
            http_response_code(404);
            exit('No se encontraron los datos necesarios para generar el reporte.');
        }

        $mesesAbrev   = [0, "Ene", "Feb", "Mar", "Abr", "May", "Jun", "Jul", "Ago", "Sep", "Oct", "Nov", "Dic"];
        $fechaInicial = explode("-", (string) ($periodoLectivo['pe_fecha_inicio'] ?? ''));
        $fechaFinal   = explode("-", (string) ($periodoLectivo['pe_fecha_fin'] ?? ''));
        $periodoTexto = '';

        if (count($fechaInicial) >= 2 && count($fechaFinal) >= 2) {
            $periodoTexto = ($mesesAbrev[(int) $fechaInicial[1]] ?? '') . ' ' . $fechaInicial[0]
                          . ' - ' . ($mesesAbrev[(int) $fechaFinal[1]] ?? '') . ' ' . $fechaFinal[0];
        }

        $asignaturasDb = $db->query(
            "SELECT a.id_asignatura, a.id_tipo_asignatura, a.as_nombre, ar.ar_nombre
             FROM sw_asignatura_curso ac
             INNER JOIN sw_paralelo p ON ac.id_curso = p.id_curso
             INNER JOIN sw_asignatura a ON ac.id_asignatura = a.id_asignatura
             INNER JOIN sw_area ar ON ar.id_area = a.id_area
             WHERE p.id_paralelo = ? 
             AND ac.id_periodo_lectivo = $idPeriodoLectivo 
             ORDER BY ac.ac_orden ASC",
            [$idParalelo],
            'i'
        )->get();

        $asignaturasProcesadas = [];
        $sumaPromedios         = 0.0;
        $contadorCuantitativas = 0;

        foreach ($asignaturasDb as $asig) {
            $idAsignatura     = (int) $asig['id_asignatura'];
            $idTipoAsignatura = (int) $asig['id_tipo_asignatura'];

            if ($idTipoAsignatura === 1) {
                $resNota = $db->query(
                    "SELECT calcular_promedio_sub_periodo(?, ?, ?, ?) AS promedio_asignatura",
                    [$idPeriodoEvaluacion, $idEstudiante, $idParalelo, $idAsignatura],
                    'iiii'
                )->first();

                $promedio = (float) ($resNota['promedio_asignatura'] ?? 0);
                $sumaPromedios += $promedio;
                $contadorCuantitativas++;

                $notaTexto = str_replace('.', ',', number_format($this->truncarDosDecimales($promedio), 2));

                $parteEntera        = (int) $promedio;
                $parteDecimal       = $promedio - $parteEntera;
                $promedioRedondeado = $parteDecimal >= 0.5 ? $parteEntera + 1 : $parteEntera;

                $resEscala = $db->query(
                    "SELECT ref_cualitativa FROM sw_escala_referencial WHERE nota_cuantitativa = ?",
                    [$promedioRedondeado],
                    'i'
                )->first();

                $cualitativa = $resEscala['ref_cualitativa'] ?? '';
            } else {
                $resCual = $db->query(
                    "SELECT calc_prom_subperiodo_cualitativa(?, ?, ?, ?) AS promedio_sub_periodo",
                    [$idPeriodoEvaluacion, $idEstudiante, $idParalelo, $idAsignatura],
                    'iiii'
                )->first();

                $promCual = (int) ($resCual['promedio_sub_periodo'] ?? 0);

                $resEscala = $db->query(
                    "SELECT ref_cualitativa FROM sw_escala_referencial WHERE nota_cuantitativa = ?",
                    [$promCual],
                    'i'
                )->first();

                $notaTexto   = ' ';
                $cualitativa = $resEscala['ref_cualitativa'] ?? '';
            }

            $asignaturasProcesadas[] = [
                'ar_nombre'   => $asig['ar_nombre'],
                'as_nombre'   => $asig['as_nombre'],
                'nota_texto'  => $notaTexto,
                'cualitativa' => $cualitativa,
            ];
        }

        $promedioGeneral      = $contadorCuantitativas > 0 ? ($sumaPromedios / $contadorCuantitativas) : 0.0;
        $promedioGeneralTexto = str_replace('.', ',', number_format($this->truncarDosDecimales($promedioGeneral), 2));
        $parteEnteraGeneral   = (int) $promedioGeneral;

        $resEscalaGeneral = $db->query(
            "SELECT equivalencia_subnivel FROM sw_escala_referencial WHERE nota_cuantitativa = ?",
            [$parteEnteraGeneral],
            'i'
        )->first();

        $reporte = new RendimientoAcademicoReport($institucion);
        $reporte->generar([
            'nombre_estudiante'      => trim($estudiante['es_apellidos'] . ' ' . $estudiante['es_nombres']),
            'curso'                  => $infoParalelo['cu_nombre'],
            'especialidad'           => $infoParalelo['es_figura'],
            'jornada'                => $infoParalelo['jo_nombre'],
            'paralelo'               => $infoParalelo['pa_nombre'],
            'nombre_periodo_eval'    => $periodoEval['pe_nombre'],
            'nombre_periodo_lectivo' => $periodoLectivo['pe_anio_inicio'] . ' - ' . $periodoLectivo['pe_anio_fin'],
            'es_intensivo'           => (int) ($infoParalelo['es_intensivo'] ?? 0) === 1,
            'periodo_texto'          => $periodoTexto,
            'asignaturas'            => $asignaturasProcesadas,
            'promedio_general_texto' => $promedioGeneralTexto,
            'promedio_cualitativa'   => $resEscalaGeneral['equivalencia_subnivel'] ?? '',
        ]);
    }

    public function generarAnualPdf()
    {
        $idParalelo       = (int) ($_POST['id_paralelo'] ?? 0);
        $idEstudiante     = (int) ($_POST['id_estudiante'] ?? 0);
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        if ($idParalelo <= 0 || $idEstudiante <= 0) {
            http_response_code(422);
            exit('Faltan parámetros obligatorios para generar la libreta anual.');
        }

        $db = new Model();

        $institucion = $db->query("SELECT * FROM sw_institucion LIMIT 1")->first();

        $periodoLectivo = $db->query(
            "SELECT pe_anio_inicio, pe_anio_fin, pe_fecha_inicio, pe_fecha_fin
             FROM sw_periodo_lectivo
             WHERE id_periodo_lectivo = ?",
            [$idPeriodoLectivo],
            'i'
        )->first();

        $infoParalelo = $db->query(
            "SELECT c.es_intensivo, e.es_figura, c.cu_nombre, p.pa_nombre, j.jo_nombre
             FROM sw_paralelo p
             INNER JOIN sw_curso c ON c.id_curso = p.id_curso
             INNER JOIN sw_especialidad e ON e.id_especialidad = c.id_especialidad
             INNER JOIN sw_jornada j ON j.id_jornada = p.id_jornada
             WHERE p.id_paralelo = ?",
            [$idParalelo],
            'i'
        )->first();

        $estudiante = $db->query(
            "SELECT es_apellidos, es_nombres FROM sw_estudiante WHERE id_estudiante = ?",
            [$idEstudiante],
            'i'
        )->first();

        if (!$institucion || !$periodoLectivo || !$infoParalelo || !$estudiante) {
            http_response_code(404);
            exit('No se encontraron los datos necesarios para generar la libreta anual.');
        }

        $mesesAbrev   = [0, "Ene", "Feb", "Mar", "Abr", "May", "Jun", "Jul", "Ago", "Sep", "Oct", "Nov", "Dic"];
        $fechaInicial = explode("-", (string) ($periodoLectivo['pe_fecha_inicio'] ?? ''));
        $fechaFinal   = explode("-", (string) ($periodoLectivo['pe_fecha_fin'] ?? ''));
        $periodoTexto = '';

        if (count($fechaInicial) >= 2 && count($fechaFinal) >= 2) {
            $periodoTexto = ($mesesAbrev[(int) $fechaInicial[1]] ?? '') . ' ' . $fechaInicial[0]
                          . ' - ' . ($mesesAbrev[(int) $fechaFinal[1]] ?? '') . ' ' . $fechaFinal[0];
        }

        $asignaturasDb = $db->query(
            "SELECT a.id_asignatura, a.id_tipo_asignatura, a.as_nombre, ar.ar_nombre
             FROM sw_asignatura_curso ac
             INNER JOIN sw_paralelo p ON ac.id_curso = p.id_curso
             INNER JOIN sw_asignatura a ON ac.id_asignatura = a.id_asignatura
             INNER JOIN sw_area ar ON ar.id_area = a.id_area
             WHERE p.id_paralelo = ?
               AND ac.id_periodo_lectivo = ?
             ORDER BY ac.ac_orden ASC",
            [$idParalelo, $idPeriodoLectivo],
            'ii'
        )->get();

        $asignaturasProcesadas = [];
        $sumaPromedios         = 0.0;
        $contadorCuantitativas = 0;

        foreach ($asignaturasDb as $asig) {
            $idAsignatura     = (int) $asig['id_asignatura'];
            $idTipoAsignatura = (int) $asig['id_tipo_asignatura'];

            if ($idTipoAsignatura === 1) {
                $resNota = $db->query(
                    "SELECT calcular_promedio_final(?, ?, ?, ?) AS promedio_final",
                    [$idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura],
                    'iiii'
                )->first();

                $promedioFinal = (float) ($resNota['promedio_final'] ?? 0);
                $sumaPromedios += $promedioFinal;
                $contadorCuantitativas++;

                $notaTexto   = str_replace('.', ',', number_format($this->truncarDosDecimales($promedioFinal), 2));
                $cualitativa = $this->obtenerEquivalenciaRendimiento($db, $idPeriodoLectivo, $promedioFinal);
            } else {
                $resCual = $db->query(
                    "SELECT calc_prom_periodo_cualitativa(?, ?, ?, ?) AS promedio_final",
                    [$idPeriodoLectivo, $idEstudiante, $idParalelo, $idAsignatura],
                    'iiii'
                )->first();

                $promCual = (int) ($resCual['promedio_final'] ?? 0);

                $resEscala = $db->query(
                    "SELECT ref_cualitativa, equivalencia_subnivel
                     FROM sw_escala_referencial
                     WHERE nota_cuantitativa = ?",
                    [$promCual],
                    'i'
                )->first();

                $notaTexto   = $resEscala['ref_cualitativa'] ?? '';
                $cualitativa = $resEscala['equivalencia_subnivel'] ?? '';
            }

            $asignaturasProcesadas[] = [
                'ar_nombre'   => $asig['ar_nombre'],
                'as_nombre'   => $asig['as_nombre'],
                'nota_texto'  => $notaTexto,
                'cualitativa' => $cualitativa,
            ];
        }

        $promedioGeneral         = $contadorCuantitativas > 0 ? ($sumaPromedios / $contadorCuantitativas) : 0.0;
        $promedioGeneralTruncado = $this->truncarDosDecimales($promedioGeneral);
        $promedioGeneralTexto    = str_replace('.', ',', number_format($promedioGeneralTruncado, 2));
        $cualitativaGeneral      = $this->obtenerEquivalenciaRendimiento($db, $idPeriodoLectivo, $promedioGeneralTruncado);

        $reporte = new LibretaAnualReport($institucion);
        $reporte->generar([
            'nombre_estudiante'      => trim($estudiante['es_apellidos'] . ' ' . $estudiante['es_nombres']),
            'curso'                  => $infoParalelo['cu_nombre'],
            'especialidad'           => $infoParalelo['es_figura'],
            'jornada'                => $infoParalelo['jo_nombre'],
            'paralelo'               => $infoParalelo['pa_nombre'],
            'nombre_periodo_lectivo' => $periodoLectivo['pe_anio_inicio'] . ' - ' . $periodoLectivo['pe_anio_fin'],
            'es_intensivo'           => (int) ($infoParalelo['es_intensivo'] ?? 0) === 1,
            'periodo_texto'          => $periodoTexto,
            'asignaturas'            => $asignaturasProcesadas,
            'promedio_general_texto' => $promedioGeneralTexto,
            'promedio_cualitativa'   => $cualitativaGeneral,
        ]);
    }
}
