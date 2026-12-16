<?php
require_once __DIR__ . "/../../vendor/autoload.php";
require_once __DIR__ . '/../scripts/clases/class.mysql.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

global $db;
$db = new MySQL();

function truncateFloat($number, $digitos)
{
    $raiz = 10;
    $multiplicador = pow($raiz, $digitos);
    return ((int)($number * $multiplicador)) / $multiplicador;
}

function obtenerFechaCierreSupRemGracia($id_paralelo, $pe_principal, $id_periodo_lectivo)
{
    global $db;
    $qry = $db->consulta("SELECT ac.ap_fecha_cierre 
                            FROM sw_periodo_evaluacion p, 
                                 sw_aporte_evaluacion a, 
                                 sw_aporte_paralelo_cierre ac,  
                                 sw_paralelo pa 
                           WHERE a.id_periodo_evaluacion = p.id_periodo_evaluacion 
                             AND a.id_aporte_evaluacion = ac.id_aporte_evaluacion  
                             AND pa.id_paralelo = ac.id_paralelo 
                             AND pa.id_paralelo = $id_paralelo 
                             AND id_tipo_periodo = $pe_principal 
                             AND p.id_periodo_lectivo = $id_periodo_lectivo");
    $registro = $db->fetch_assoc($qry);
    return $registro["ap_fecha_cierre"] ?? null;
}

function existeExamenSupRemGracia($id_estudiante, $id_paralelo, $id_asignatura, $id_tipo_periodo, $id_periodo_lectivo)
{
    global $db;
    $consulta = $db->consulta("SELECT id_rubrica_evaluacion 
                                 FROM sw_rubrica_evaluacion r, 
                                      sw_aporte_evaluacion a, 
                                      sw_periodo_evaluacion p 
                                WHERE r.id_aporte_evaluacion = a.id_aporte_evaluacion 
                                  AND a.id_periodo_evaluacion = p.id_periodo_evaluacion 
                                  AND p.id_tipo_periodo = $id_tipo_periodo 
                                  AND p.id_periodo_lectivo = $id_periodo_lectivo");
    if (!$consulta || $db->num_rows($consulta) === 0) {
        return false;
    }
    $registro = $db->fetch_assoc($consulta);
    $id_rubrica_personalizada = (int) ($registro["id_rubrica_evaluacion"] ?? 0);

    $qry = $db->consulta("SELECT re_calificacion FROM sw_rubrica_estudiante WHERE id_estudiante = $id_estudiante AND id_paralelo = $id_paralelo AND id_asignatura = $id_asignatura AND id_rubrica_personalizada = $id_rubrica_personalizada");
    return ($qry && $db->num_rows($qry) > 0);
}

function obtenerExamenSupRemGracia($id_estudiante, $id_paralelo, $id_asignatura, $pe_principal, $id_periodo_lectivo)
{
    global $db;
    $qry = $db->consulta("SELECT id_rubrica_evaluacion 
                            FROM sw_rubrica_evaluacion r, 
                                 sw_aporte_evaluacion a, 
                                 sw_periodo_evaluacion p 
                           WHERE r.id_aporte_evaluacion = a.id_aporte_evaluacion 
                             AND a.id_periodo_evaluacion = p.id_periodo_evaluacion 
                             AND p.id_tipo_periodo = $pe_principal 
                             AND p.id_periodo_lectivo = $id_periodo_lectivo");
    if (!$qry || $db->num_rows($qry) === 0) {
        return 0;
    }
    $registro = $db->fetch_assoc($qry);
    $id_rubrica_personalizada = (int) ($registro["id_rubrica_evaluacion"] ?? 0);

    $qry = $db->consulta("SELECT re_calificacion FROM sw_rubrica_estudiante WHERE id_estudiante = $id_estudiante AND id_paralelo = $id_paralelo AND id_asignatura = $id_asignatura AND id_rubrica_personalizada = $id_rubrica_personalizada");
    if ($qry && $db->num_rows($qry) > 0) {
        $rubrica_estudiante = $db->fetch_assoc($qry);
        return (float) ($rubrica_estudiante["re_calificacion"] ?? 0);
    }
    return 0;
}

error_reporting(E_ALL);
ini_set('display_errors', TRUE);
ini_set('display_startup_errors', TRUE);
set_time_limit(0);
date_default_timezone_set('America/Guayaquil');

require_once __DIR__ . '/../scripts/clases/class.cursos.php';
require_once __DIR__ . '/../scripts/clases/class.paralelos.php';
require_once __DIR__ . '/../scripts/clases/class.institucion.php';
require_once __DIR__ . '/../scripts/clases/class.periodos_lectivos.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$id_paralelo = (int) ($_REQUEST["id_paralelo"] ?? 0);
$id_periodo_lectivo = (int) ($_REQUEST["id_periodo_lectivo"] ?? $_SESSION["id_periodo_lectivo"] ?? 0);

if ($id_paralelo <= 0 || $id_periodo_lectivo <= 0) {
    die("Error: Faltan parámetros obligatorios (paralelo o periodo lectivo).");
}

// Rangos de supletorio y remedial
$qry = "SELECT * FROM sw_equivalencia_supletorios WHERE id_periodo_lectivo = $id_periodo_lectivo AND id_tipo_periodo = 2";
$resultado = $db->consulta($qry);
$registro = $db->fetch_object($resultado);
$rango_desde_supletorio = $registro->rango_desde ?? 5;
$rango_hasta_supletorio = $registro->rango_hasta ?? 6.99;

$qry = "SELECT * FROM sw_equivalencia_supletorios WHERE id_periodo_lectivo = $id_periodo_lectivo AND id_tipo_periodo = 3";
$resultado = $db->consulta($qry);
$registro = $db->fetch_object($resultado);
$rango_desde_remedial = $registro->rango_desde ?? 0;
$rango_hasta_remedial = $registro->rango_hasta ?? 0;

// Datos del período lectivo
$qry = "SELECT pe_nota_aprobacion, pe_anio_inicio, quien_inserta_comp_id FROM sw_periodo_lectivo WHERE id_periodo_lectivo = $id_periodo_lectivo";
$resultado = $db->consulta($qry);
$datosLectivo = $db->fetch_object($resultado);
$nota_aprobacion = (float) ($datosLectivo->pe_nota_aprobacion ?? 7);
$pe_anio_inicio = (int) ($datosLectivo->pe_anio_inicio ?? 2024);
$quien_inserta_comp = (int) ($datosLectivo->quien_inserta_comp_id ?? 1);

// Datos institucionales y autoridades
$institucion = new institucion();
$nombreInstitucion = $institucion->obtenerNombreInstitucion();
$nombreRector = $institucion->obtenerNombreRector();
$nombreSecretario = $institucion->obtenerNombreSecretario();

$query = $db->consulta("SELECT in_genero_rector, in_genero_secretario FROM sw_institucion WHERE id_institucion = 1");
$regInst = $db->fetch_object($query);
$genero_rector = 'RECTOR' . (($regInst->in_genero_rector ?? 'M') == 'M' ? '' : 'A');
$genero_secretario = 'SECRETARI' . (($regInst->in_genero_secretario ?? 'M') == 'M' ? 'O' : 'A');

$periodo_lectivo = new periodos_lectivos();
$nombrePeriodoLectivo = $periodo_lectivo->obtenerNombrePeriodoLectivo($id_periodo_lectivo);

$paralelo = new paralelos();
$nomParalelo = $paralelo->obtenerNomParalelo($id_paralelo);
$nombreParalelo = $paralelo->obtenerNombreParalelo($id_paralelo);

$consulta = $db->consulta("SELECT id_curso FROM sw_paralelo WHERE id_paralelo = $id_paralelo");
$id_curso = (int) $db->fetch_object($consulta)->id_curso;

$cursos = new cursos();
$nombreCurso = $cursos->obtenerNombreCurso($id_curso, 1);

// =========================================================================
// 1. OBTENER ASIGNATURAS DEL PARALELO DINÁMICAMENTE (SIN LÍMITE DE CANTIDAD)
// =========================================================================
$resAsignaturas = $db->consulta("
    SELECT DISTINCT a.id_asignatura, a.as_abreviatura, a.as_nombre, ac.ac_orden
      FROM sw_asignatura a
     INNER JOIN sw_asignatura_curso ac ON a.id_asignatura = ac.id_asignatura
     INNER JOIN sw_paralelo p ON p.id_curso = ac.id_curso
     WHERE a.id_tipo_asignatura = 1
       AND ac.id_periodo_lectivo = $id_periodo_lectivo
       AND p.id_paralelo = $id_paralelo
     ORDER BY ac.ac_orden ASC
");

$listaAsignaturas = [];
while ($asig = $db->fetch_assoc($resAsignaturas)) {
    $listaAsignaturas[] = $asig;
}
$numAsignaturas = count($listaAsignaturas);

if ($numAsignaturas === 0) {
    die("Error: No existen asignaturas cuantitativas configuradas para este paralelo.");
}

// =========================================================================
// 2. CREAR LIBRO DE EXCEL DESDE CERO Y CALCULAR COLUMNAS DINÁMICAMENTE
// =========================================================================
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('CUADRO FINAL Y SUPLETORIOS');

// Configurar orientación horizontal y ajuste a 1 página de ancho
$sheet->getPageSetup()
    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
    ->setPaperSize(PageSetup::PAPERSIZE_A4)
    ->setFitToWidth(1)
    ->setFitToHeight(0);

// Columnas dinámicas finales (después de las N asignaturas de 3 cols c/u)
$idxColPromGen   = 4 + ($numAsignaturas * 3);
$idxColComp      = $idxColPromGen + 1;
$idxColObs       = $idxColPromGen + 2;

$colPromedioGeneral = Coordinate::stringFromColumnIndex($idxColPromGen);
$colComportamiento  = Coordinate::stringFromColumnIndex($idxColComp);
$colObservaciones   = Coordinate::stringFromColumnIndex($idxColObs);

// Cabecera del documento
$sheet->mergeCells("A1:{$colObservaciones}1");
$sheet->mergeCells("A2:{$colObservaciones}2");
$sheet->mergeCells("A3:{$colObservaciones}3");
$sheet->mergeCells("A4:G4");
$sheet->mergeCells("H4:{$colObservaciones}4");

$sheet->setCellValue('A1', mb_strtoupper($nombreInstitucion, 'UTF-8'));
$sheet->setCellValue('A2', 'CUADRO FINAL DE CALIFICACIONES Y EXÁMENES SUPLETORIOS');
$sheet->setCellValue('A3', mb_strtoupper($nombreCurso, 'UTF-8'));
$sheet->setCellValue('A4', 'PERÍODO LECTIVO: ' . $nombrePeriodoLectivo);
$sheet->setCellValue('H4', 'PARALELO: ' . $nomParalelo);

$sheet->getStyle('A1:A3')->applyFromArray([
    'font' => ['bold' => true, 'size' => 12],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER]
]);
$sheet->getStyle("A4:{$colObservaciones}4")->applyFromArray([
    'font' => ['bold' => true, 'size' => 10],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT]
]);

// =========================================================================
// 3. DIBUJAR ENCABEZADOS DE TABLA (FILAS 5 Y 6)
// =========================================================================
$sheet->mergeCells('A5:A6')->setCellValue('A5', 'Nro.');
$sheet->mergeCells('B5:B6')->setCellValue('B5', 'Mat.');
$sheet->mergeCells('C5:C6')->setCellValue('C5', 'NÓMINA DE ESTUDIANTES');

$sheet->getColumnDimension('A')->setWidth(5);
$sheet->getColumnDimension('B')->setWidth(7);
$sheet->getColumnDimension('C')->setWidth(36);

$colAsignaturas   = [];
$colSupletorio    = [];
$colPromedioFinal = [];

foreach ($listaAsignaturas as $i => $asig) {
    $idxAnual = 4 + ($i * 3);
    $idxSup   = $idxAnual + 1;
    $idxFinal = $idxAnual + 2;

    $letraAnual = Coordinate::stringFromColumnIndex($idxAnual);
    $letraSup   = Coordinate::stringFromColumnIndex($idxSup);
    $letraFinal = Coordinate::stringFromColumnIndex($idxFinal);

    $colAsignaturas[$i]   = $letraAnual;
    $colSupletorio[$i]    = $letraSup;
    $colPromedioFinal[$i] = $letraFinal;

    // Fila 5: Nombre de asignatura combinado en 3 columnas
    $sheet->mergeCells("{$letraAnual}5:{$letraFinal}5");
    $sheet->setCellValue("{$letraAnual}5", $asig['as_nombre']);

    // Fila 6: Subcolumnas AN., SUP., P.F.
    $sheet->setCellValue("{$letraAnual}6", 'AN.');
    $sheet->setCellValue("{$letraSup}6", 'SUP.');
    $sheet->setCellValue("{$letraFinal}6", 'P.F.');

    $sheet->getColumnDimension($letraAnual)->setWidth(6);
    $sheet->getColumnDimension($letraSup)->setWidth(6);
    $sheet->getColumnDimension($letraFinal)->setWidth(6);
}

// Columnas finales combinadas en filas 5 y 6
$sheet->mergeCells("{$colPromedioGeneral}5:{$colPromedioGeneral}6")->setCellValue("{$colPromedioGeneral}5", 'PROM. GEN.');
$sheet->mergeCells("{$colComportamiento}5:{$colComportamiento}6")->setCellValue("{$colComportamiento}5", 'COMP.');
$sheet->mergeCells("{$colObservaciones}5:{$colObservaciones}6")->setCellValue("{$colObservaciones}5", 'OBSERVACIONES');

$sheet->getColumnDimension($colPromedioGeneral)->setWidth(10);
$sheet->getColumnDimension($colComportamiento)->setWidth(8);
$sheet->getColumnDimension($colObservaciones)->setWidth(18);

$sheet->getRowDimension(5)->setRowHeight(34);
$sheet->getRowDimension(6)->setRowHeight(20);

$sheet->getStyle("A5:{$colObservaciones}6")->applyFromArray([
    'font' => ['bold' => true, 'size' => 8],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical'   => Alignment::VERTICAL_CENTER,
        'wrapText'   => true
    ],
    'fill' => [
        'fillType'   => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'E8EEF5']
    ],
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ]
]);

// =========================================================================
// 4. LLENAR ESTUDIANTES Y CALIFICACIONES DESDE FILA 7
// =========================================================================
$estudiantes = $db->consulta("
    SELECT e.id_estudiante, e.es_apellidos, e.es_nombres, dg.dg_abreviatura, p.es_retirado, p.nro_matricula
      FROM sw_estudiante e
     INNER JOIN sw_estudiante_periodo_lectivo p ON e.id_estudiante = p.id_estudiante
     INNER JOIN sw_def_genero dg ON dg.id_def_genero = e.id_def_genero
     WHERE p.id_paralelo = $id_paralelo
       AND p.activo = 1
     ORDER BY e.es_apellidos, e.es_nombres
");

$row = 7;
$contadorEst = 0;

if ($db->num_rows($estudiantes) > 0) {
    while ($estudiante = $db->fetch_assoc($estudiantes)) {
        $contadorEst++;
        $id_estudiante = (int) $estudiante["id_estudiante"];
        $apellidos = $estudiante["es_apellidos"];
        $nombres = $estudiante["es_nombres"];
        $retirado = $estudiante["es_retirado"];
        $genero = $estudiante["dg_abreviatura"];
        $observacionDesertor = ($genero == "M") ? "DESERTOR" : "DESERTORA";

        $sheet->setCellValue('A' . $row, $contadorEst);
        $sheet->setCellValue('B' . $row, $estudiante["nro_matricula"] ?? '');
        $sheet->setCellValue('C' . $row, $apellidos . " " . $nombres);

        $contAprobadas = 0;
        $num_supletorios = 0;
        $num_remediales = 0;
        $contNoAprobadas = 0;
        $sumaPromediosFinales = 0;
        $contNotasValidas = 0;

        foreach ($listaAsignaturas as $contAsignatura => $asignatura) {
            $id_asignatura = (int) $asignatura["id_asignatura"];

            $query = $db->consulta("SELECT calcular_promedio_final($id_periodo_lectivo,$id_estudiante,$id_paralelo,$id_asignatura) AS promedio_final");
            $registro = $db->fetch_assoc($query);
            $promedio_final = (float) ($registro["promedio_final"] ?? 0);

            if ($retirado != 'S') {
                $query = $db->consulta("SELECT calcular_promedio_periodo_lectivo($id_periodo_lectivo, $id_estudiante, $id_paralelo, $id_asignatura) AS promedio");
                $calificacion = $db->fetch_assoc($query);
                $promedio_anual = (float) ($calificacion["promedio"] ?? 0);

                $promedio_anual_truncado = truncateFloat($promedio_anual, 2);
                $nota_anual_str = $promedio_anual_truncado == 0 ? "" : number_format($promedio_anual_truncado, 2, '.', '');

                $sheet->setCellValue($colAsignaturas[$contAsignatura] . $row, $nota_anual_str);

                if ($promedio_anual_truncado >= $nota_aprobacion) {
                    $contAprobadas++;
                } else {
                    if ($pe_anio_inicio < 2023) {
                        if ($promedio_anual >= $rango_desde_supletorio && $promedio_anual <= $rango_hasta_supletorio) {
                            if (existeExamenSupRemGracia($id_estudiante, $id_paralelo, $id_asignatura, 2, $id_periodo_lectivo)) {
                                $supletorio = obtenerExamenSupRemGracia($id_estudiante, $id_paralelo, $id_asignatura, 2, $id_periodo_lectivo);
                                if ($supletorio >= $nota_aprobacion) {
                                    $contAprobadas++;
                                }
                                $supStr = $supletorio == 0 ? "" : number_format(truncateFloat($supletorio, 2), 2, '.', '');
                                $sheet->setCellValue($colSupletorio[$contAsignatura] . $row, $supStr);
                            } else {
                                $num_supletorios++;
                            }
                        } elseif ($promedio_anual >= $rango_desde_remedial && $promedio_anual <= $rango_hasta_remedial) {
                            $sheet->setCellValue($colSupletorio[$contAsignatura] . $row, "R");
                            $num_remediales++;
                        } else {
                            $contNoAprobadas++;
                        }
                    } else {
                        if ($promedio_anual >= $rango_desde_supletorio && $promedio_anual_truncado <= $rango_hasta_supletorio) {
                            if (existeExamenSupRemGracia($id_estudiante, $id_paralelo, $id_asignatura, 2, $id_periodo_lectivo)) {
                                $supletorio = obtenerExamenSupRemGracia($id_estudiante, $id_paralelo, $id_asignatura, 2, $id_periodo_lectivo);
                                if ($supletorio >= $nota_aprobacion) {
                                    $contAprobadas++;
                                } else {
                                    $contNoAprobadas++;
                                }
                                $supStr = $supletorio == 0 ? "" : number_format(truncateFloat($supletorio, 2), 2, '.', '');
                                $sheet->setCellValue($colSupletorio[$contAsignatura] . $row, $supStr);
                            } else {
                                $num_supletorios++;
                            }
                        } else {
                            $contNoAprobadas++;
                        }
                    }
                }

                $promFinalTrunc = truncateFloat($promedio_final, 2);
                if ($promFinalTrunc > 0) {
                    $sumaPromediosFinales += $promFinalTrunc;
                    $contNotasValidas++;
                    $sheet->setCellValue($colPromedioFinal[$contAsignatura] . $row, number_format($promFinalTrunc, 2, '.', ''));
                }
            }
        }

        // Promedio General y Observaciones
        if ($retirado != 'S') {
            $promGen = $contNotasValidas > 0 ? truncateFloat($sumaPromediosFinales / $contNotasValidas, 2) : 0;
            $sheet->setCellValue($colPromedioGeneral . $row, $promGen > 0 ? number_format($promGen, 2, '.', '') : '');

            if ($contNoAprobadas > 0) {
                $observaciones = "NO APRUEBA";
            } elseif ($contAprobadas == $numAsignaturas) {
                $observaciones = "APROBADO";
            } elseif ($num_supletorios > 0 && $num_remediales == 0) {
                $observaciones = "SUPLETORIO";
            } elseif ($num_supletorios == 0 && $num_remediales > 0) {
                $observaciones = "REMEDIAL";
            } elseif ($num_supletorios > 0 && $num_remediales > 0) {
                $observaciones = "SUPLE./REME.";
            } else {
                $observaciones = $observacionDesertor;
            }
            $sheet->setCellValue($colObservaciones . $row, $observaciones);

            // Cálculo de comportamiento
            $suma_comp_periodos = 0;
            if ($quien_inserta_comp == 2) {
                $periodos_eval_comp = $db->consulta("SELECT id_periodo_evaluacion FROM sw_periodo_evaluacion WHERE id_periodo_lectivo = $id_periodo_lectivo AND id_tipo_periodo = 1");
                $contador_periodos = 0;

                while ($periodo = $db->fetch_object($periodos_eval_comp)) {
                    $aportes_eval_comp = $db->consulta("SELECT id_aporte_evaluacion FROM sw_aporte_evaluacion WHERE id_periodo_evaluacion = {$periodo->id_periodo_evaluacion} AND id_tipo_aporte = 1");
                    $suma_comp_aportes = 0;
                    $contador_aportes = 0;

                    while ($aporte = $db->fetch_object($aportes_eval_comp)) {
                        $suma_comp_asignatura = 0;
                        $contador_asignaturas = 0;

                        foreach ($listaAsignaturas as $asigComp) {
                            $qry = "SELECT co_calificacion FROM sw_calificacion_comportamiento WHERE id_paralelo = $id_paralelo AND id_estudiante = $id_estudiante AND id_aporte_evaluacion = {$aporte->id_aporte_evaluacion} AND id_asignatura = {$asigComp['id_asignatura']}";
                            $regComp = $db->consulta($qry);
                            $numReg = $db->num_rows($regComp);
                            $objComp = $db->fetch_object($regComp);

                            $suma_comp_asignatura += ($numReg == 0 ? 0 : (float) $objComp->co_calificacion);
                            $contador_asignaturas++;
                        }

                        if ($contador_asignaturas > 0) {
                            $suma_comp_aportes += ceil($suma_comp_asignatura / $contador_asignaturas);
                        }
                        $contador_aportes++;
                    }

                    if ($contador_aportes > 0) {
                        $suma_comp_periodos += ceil($suma_comp_aportes / $contador_aportes);
                    }
                    $contador_periodos++;
                }

                if ($contador_periodos > 0) {
                    $suma_comp_periodos = ceil($suma_comp_periodos / $contador_periodos);
                }
            }

            $queryComp = $db->consulta("SELECT ec_equivalencia FROM sw_escala_comportamiento WHERE ec_correlativa = $suma_comp_periodos");
            $regEquiv = $db->fetch_object($queryComp);
            $sheet->setCellValue($colComportamiento . $row, $regEquiv->ec_equivalencia ?? '');
        } else {
            $sheet->setCellValue($colPromedioGeneral . $row, '');
            $sheet->setCellValue($colComportamiento . $row, '');
            $sheet->setCellValue($colObservaciones . $row, $observacionDesertor);
        }

        $row++;
    }

    $ultimaFilaDatos = $row - 1;

    // Aplicar bordes y alineación a toda la tabla generada
    $sheet->getStyle("A7:{$colObservaciones}{$ultimaFilaDatos}")->applyFromArray([
        'font' => ['size' => 8],
        'borders' => [
            'allBorders' => ['borderStyle' => Border::BORDER_THIN]
        ]
    ]);
    $sheet->getStyle("A7:B{$ultimaFilaDatos}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("D7:{$colComportamiento}{$ultimaFilaDatos}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("{$colObservaciones}7:{$colObservaciones}{$ultimaFilaDatos}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

// =========================================================================
// 5. PIE DE FIRMAS DINÁMICO (DEBAJO DEL ÚLTIMO ESTUDIANTE)
// =========================================================================
$filaFirmas = $row + 4;
$colMid = Coordinate::stringFromColumnIndex((int) floor($idxColObs / 2));
$colNext = Coordinate::stringFromColumnIndex((int) floor($idxColObs / 2) + 1);

$sheet->mergeCells("C{$filaFirmas}:{$colMid}{$filaFirmas}")->setCellValue("C{$filaFirmas}", $nombreRector);
$sheet->mergeCells("C" . ($filaFirmas + 1) . ":{$colMid}" . ($filaFirmas + 1))->setCellValue("C" . ($filaFirmas + 1), $genero_rector);

$sheet->mergeCells("{$colNext}{$filaFirmas}:{$colObservaciones}{$filaFirmas}")->setCellValue("{$colNext}{$filaFirmas}", $nombreSecretario);
$sheet->mergeCells("{$colNext}" . ($filaFirmas + 1) . ":{$colObservaciones}" . ($filaFirmas + 1))->setCellValue("{$colNext}" . ($filaFirmas + 1), $genero_secretario);

$sheet->getStyle("C{$filaFirmas}:{$colObservaciones}" . ($filaFirmas + 1))->applyFromArray([
    'font' => ['bold' => true, 'size' => 9],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
]);

// =========================================================================
// 6. DESCARGA DEL ARCHIVO EXCEL (.xlsx)
// =========================================================================
$filename = "CUADRO FINAL - " . str_replace('"', '', $nombreParalelo) . " " . $nombrePeriodoLectivo . ".xlsx";

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
$writer->save('php://output');
exit;
