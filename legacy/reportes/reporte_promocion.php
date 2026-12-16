<?php
require('../fpdf186/fpdf.php');
require('../scripts/clases/class.mysql.php');
require('../scripts/clases/class.institucion.php');

// Establecer huso horario
date_default_timezone_set('America/Guayaquil');

$meses_abrev = array(0, "Ene", "Feb", "Mar", "Abr", "May", "Jun", "Jul", "Ago", "Sep", "Oct", "Nov", "Dic");

function fecha_actual()
{
     $meses = array(0, "enero", "febrero", "marzo", "abril", "mayo", "junio", "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre");
     $mes = $meses[(int)date("n")];
     return date("j") . " de " . $mes . " de " . date("Y");
}

function truncateFloat($number, $digitos)
{
     $raiz = 10;
     $multiplicador = pow($raiz, $digitos);
     $resultado = ((int)($number * $multiplicador)) / $multiplicador;
     return $resultado;
}

function equiv_rendimiento($id_periodo_lectivo, $calificacion)
{
     $db = new MySQL();
     $calificacion_num = floatval($calificacion);

     $consulta = $db->consulta("SELECT ec_cualitativa 
                                FROM sw_escala_calificaciones 
                                WHERE id_periodo_lectivo = $id_periodo_lectivo 
                                  AND $calificacion_num BETWEEN ec_nota_minima AND ec_nota_maxima 
                                LIMIT 1");

     if ($escala = $db->fetch_object($consulta)) {
          return $escala->ec_cualitativa;
     }

     return "";
}

/**
 * Imprime una celda ajustando automáticamente el tamaño de fuente si el texto excede el ancho disponible,
 * evitando que se trunque o desborde.
 */
function cellAutoFit($pdf, $w, $h, $txt, $border = 1, $ln = 0, $align = 'L', $fill = false, $defaultFontSize = 7.5, $minFontSize = 5.2)
{
     $fontSize = $defaultFontSize;
     $pdf->SetFont('Arial', '', $fontSize);
     // Dejamos un margen interno de 2 mm (1 mm por lado)
     while ($pdf->GetStringWidth($txt) > ($w - 2) && $fontSize > $minFontSize) {
          $fontSize -= 0.2;
          $pdf->SetFont('Arial', '', $fontSize);
     }
     $pdf->Cell($w, $h, $txt, $border, $ln, $align, $fill);
     // Restaurar fuente original
     $pdf->SetFont('Arial', '', $defaultFontSize);
}

/* Error reporting */
error_reporting(E_ALL);
ini_set('display_errors', TRUE);
ini_set('display_startup_errors', TRUE);

define('EOL', (PHP_SAPI == 'cli') ? PHP_EOL : '<br />');

// Variables enviadas mediante POST
$id_paralelo = (int) $_POST["id_paralelo"];
$id_estudiante = (int) $_POST["id_estudiante"];

session_start();
$id_periodo_lectivo = (int) $_SESSION["id_periodo_lectivo"];

//********************************************************************************** */

// Creación del objeto FPDF
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetAutoPageBreak(false); // Evita que las firmas salten a una hoja nueva

// Logo Izquierda
$pdf->Image('logo-presidencia-noboa.jpg', 10, 5, 33);

$pdf->SetFont('Arial', 'B', 6);
$institucion = new institucion();
$AMIEInstitucion = $institucion->obtenerAMIEInstitucion();
$nombreInstitucion = mb_convert_encoding($institucion->obtenerNombreInstitucion(), 'ISO-8859-1', 'UTF-8');
$nombreRector = $institucion->obtenerNombreRector();
$nombreSecretario = $institucion->obtenerNombreSecretario();
$ciudadInstitucion = $institucion->obtenerCiudadInstitucion();
$regimenInstitucion = $institucion->obtenerRegimenInstitucion();

$db = new mysql();

// Comprobar si es intensivo
$query = $db->consulta("SELECT es_intensivo FROM sw_curso c, sw_paralelo p WHERE c.id_curso = p.id_curso AND p.id_paralelo = $id_paralelo");
$registro = $db->fetch_object($query);
$es_intensivo = $registro->es_intensivo;

// Obtener la oferta educativa (slug)
$qry = $db->consulta("SELECT slug FROM sw_ofertas_educativas oe, sw_periodo_lectivo pl WHERE oe.id = pl.oferta_educativa_id AND pl.id_periodo_lectivo = $id_periodo_lectivo");
$slug = $db->fetch_object($qry)->slug;

// Obtener el año lectivo
$qry = $db->consulta("SELECT pe_anio_inicio, 
                             pe_anio_fin, 
                             pe_fecha_inicio,
                             pe_fecha_fin
                        FROM sw_periodo_lectivo pl, 
                             sw_estudiante_periodo_lectivo ep 
                       WHERE pl.id_periodo_lectivo = ep.id_periodo_lectivo 
                         AND ep.id_estudiante = $id_estudiante 
                         AND ep.id_periodo_lectivo = $id_periodo_lectivo");
$res = $db->fetch_object($qry);
$anio_lectivo = $res->pe_anio_inicio . " - " . $res->pe_anio_fin;
$anio_inicial = $res->pe_anio_inicio;
$anio_final = $res->pe_anio_fin;
$fecha_inicio = explode("-", $res->pe_fecha_inicio);
$mes_inicial = $meses_abrev[(int)$fecha_inicio[1]] . " " . $fecha_inicio[0];

$fecha_final = explode("-", $res->pe_fecha_fin);
$mes_final = $meses_abrev[(int)$fecha_final[1]] . " " . $fecha_final[0];

$periodo_educativo = $mes_inicial . " - " . $mes_final;

// Obtener la figura / oferta educativa
$qry = $db->consulta("SELECT es_figura,
                             es_nombre 
                        FROM sw_tipo_educacion t, 
                             sw_especialidad e, 
                             sw_curso c, 
                             sw_paralelo p
                       WHERE t.id_tipo_educacion = e.id_tipo_educacion
                         AND e.id_especialidad = c.id_especialidad
                         AND c.id_curso = p.id_curso 
                         AND p.id_paralelo = $id_paralelo");
$res = $db->fetch_object($qry);
$nivelEducacion = mb_convert_encoding($res->es_figura, 'ISO-8859-1', 'UTF-8');

// Datos superiores
$yLabelSup = ($es_intensivo == 1) ? 12 : 11;
$yValSup   = ($es_intensivo == 1) ? 15 : 14;

$pdf->SetXY(50, $yLabelSup);
$pdf->Cell(20, 5, "CODIGO AMIE:", 0, 0, 'C');

$pdf->SetXY(80, $yLabelSup);
$pdf->Cell(20, 5, mb_convert_encoding("AÑO LECTIVO", 'ISO-8859-1', 'UTF-8'), 0, 0, 'C');

$pdf->SetXY(120, $yLabelSup);
$pdf->Cell(20, 5, "PERIODO EDUCATIVO:", 0, 0, 'C');

$pdf->SetXY(170, $yLabelSup);
$pdf->Cell(20, 5, "OFERTA EDUCATIVA:", 0, 0, 'C');

$pdf->SetFont('Times', '', 6);
$pdf->SetXY(50, $yValSup);
$pdf->Cell(20, 5, $AMIEInstitucion, 0, 0, 'C');

$pdf->SetXY(80, $yValSup);
$pdf->Cell(20, 5, $anio_lectivo, 0, 0, 'C');

$pdf->SetXY(120, $yValSup);
$pdf->Cell(20, 5, $periodo_educativo, 0, 0, 'C');

$pdf->SetXY(170, $yValSup);
$pdf->Cell(20, 5, $nivelEducacion, 0, 0, 'C');

// Título: CERTIFICADO DE PROMOCIÓN
$pdf->SetFont('Helvetica', 'B', 13);
$title = "CERTIFICADO DE PROMOCIÓN";
$w = $pdf->GetStringWidth($title);
$pdf->SetXY((210 - $w) / 2, 23);
$pdf->Cell($w, 7, mb_convert_encoding($title, 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');

$pdf->SetFont('Helvetica', '', 9.5);
$text = mb_convert_encoding("El Rector(a)/Director(a) de la Institución Educativa:", 'ISO-8859-1', 'UTF-8');
$pdf->Cell(0, 5, $text, 0, 1, 'L');

$pdf->Ln(2);

$pdf->SetFont('Times', 'B', 13);
$pdf->Cell(0, 7, $nombreInstitucion, 0, 1, 'C');
$pdf->Ln(1);

// Párrafo legal
$pdf->SetFont('Arial', '', 9);
if ($es_intensivo == 1) {
     $pdf->Cell(0, 4.5, mb_convert_encoding("De conformidad con lo prescrito en el Art. 197 del Reglamento General a la Ley Orgánica de Educación Intercultural, Acuerdo", 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');
     $pdf->Cell(0, 4.5, mb_convert_encoding("Ministerial Nro. MINEDUC-MINEDUC-2017-00040-A de 11-05-2017 codificado a septiembre-2017, y demás normas vigentes,", 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');
     $pdf->Cell(0, 4.5, mb_convert_encoding("certifica que el/la estudiante:", 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');
} else {
     $pdf->Cell(0, 4.5, mb_convert_encoding("De conformidad con lo prescrito en el Art. 197 del Reglamento General a la Ley Orgánica de Educación Intercultural", 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');
     $pdf->Cell(0, 4.5, mb_convert_encoding("y demás normas vigentes, certifica que el/la estudiante:", 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');
}

// Datos del estudiante
$qry = $db->consulta("SELECT es_apellidos, 
                             es_nombres, 
                             nro_matricula, 
                             es_cedula,
                             id_def_genero
                        FROM sw_estudiante e, 
                             sw_estudiante_periodo_lectivo ep 
                       WHERE e.id_estudiante = ep.id_estudiante 
                         AND ep.id_estudiante = $id_estudiante 
                         AND ep.id_periodo_lectivo = $id_periodo_lectivo");
$res = $db->fetch_object($qry);
$nombreEstudiante = $res->es_apellidos . " " . $res->es_nombres;
$cedula = $res->es_cedula;
$id_def_genero = $res->id_def_genero;
$query = $db->consulta("SELECT dg_abreviatura FROM sw_def_genero WHERE id_def_genero = $id_def_genero");
$registro = $db->fetch_object($query);
$terminacion = ($registro->dg_abreviatura == 'M') ? 'o' : 'a';

$pdf->SetFont('Arial', 'BI', 12);
$pdf->Cell(0, 7, mb_convert_encoding($nombreEstudiante, 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');

// Curso y especialidad
$qry = $db->consulta("SELECT es_figura, 
                             cu_nombre,
                             pa_nombre,
                             c.id_curso
                        FROM sw_especialidad e, 
                             sw_curso c, 
                             sw_paralelo p
                       WHERE e.id_especialidad = c.id_especialidad
                         AND c.id_curso = p.id_curso 
                         AND id_paralelo = $id_paralelo");
$res = $db->fetch_object($qry);
$especialidad = mb_convert_encoding($res->es_figura, 'ISO-8859-1', 'UTF-8');
$curso = $res->cu_nombre;
$paralelo = $res->pa_nombre;
$id_curso = $res->id_curso;

$pdf->SetFont('Arial', '', 9.5);
$pdf->Cell(5, 5, "del ", 0, 0, 'L');

$pdf->SetFont('Arial', 'B', 9.5);
$w = $pdf->GetStringWidth(mb_convert_encoding($curso, 'ISO-8859-1', 'UTF-8'));
$pdf->Cell($w, 5, mb_convert_encoding($curso, 'ISO-8859-1', 'UTF-8'), 0, 0, 'L');

$pdf->Cell(6, 5, " DE ", 0, 0, 'L');

$w = $pdf->GetStringWidth($especialidad);
$pdf->Cell($w + 1, 5, $especialidad, 0, 0, 'L');

$pdf->SetFont('Arial', '', 9.5);
$text = 'con documento de identidad Nro. ';
$w = $pdf->GetStringWidth($text);
$pdf->Cell($w + 1, 5, $text, 0, 0, 'L');

$pdf->SetFont('Arial', 'B', 9.5);
$pdf->Cell(0, 5, $cedula, 0, 1, 'L');

$pdf->SetFont('Arial', '', 9.5);
$text = "obtuvo la siguiente calificación durante el presente periodo educativo $anio_lectivo:";
$pdf->Cell(0, 5, mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');
$pdf->Ln(1.5);

$contador_no_aprueba = 0;

if ($es_intensivo == 1) {
     $pdf->SetFont('Arial', 'B', 8);
     $pdf->SetFillColor(200, 200, 200);
     $pdf->Cell(50, 5, "ASIGNATURAS", 1, 0, 'C', 1);
     $pdf->Cell(50, 5, "CALIFICACIONES CUANTITATIVAS", 1, 0, 'C', 1);
     $pdf->Cell(80, 5, "CALIFICACIONES CUALITATIVAS", 1, 0, 'C', 1);
     $pdf->Ln();

     $asignaturas = $db->consulta("SELECT DISTINCT a.id_asignatura, 
                                          a.id_tipo_asignatura,
                                          as_nombre,
                                          ar_nombre,
                                          ac.ac_orden
                                     FROM sw_asignatura_curso ac, 
                                          sw_paralelo p, 
                                          sw_asignatura a,
                                          sw_area ar
                                    WHERE ac.id_curso = p.id_curso 
                                      AND ac.id_asignatura = a.id_asignatura
                                      AND ar.id_area = a.id_area
                                      AND a.id_tipo_asignatura = 1 
                                      AND ac.id_periodo_lectivo = $id_periodo_lectivo
                                      AND p.id_paralelo = $id_paralelo 
                                    ORDER BY ac.ac_orden");
     $numero_asignaturas = $db->num_rows($asignaturas);
     $suma_promedios = 0;
     $contador_no_aprueba = 0;
     $contador = 0; // Contador de asignaturas cuantitativas

     while ($asignatura = $db->fetch_object($asignaturas)) {
          $id_asignatura = $asignatura->id_asignatura;
          $id_tipo_asignatura = $asignatura->id_tipo_asignatura;
          $nombreAsignatura = substr($asignatura->as_nombre, 0, 31);
          $pdf->SetFont('Arial', '', 7);
          $pdf->Cell(50, 6, mb_convert_encoding($nombreAsignatura, 'ISO-8859-1', 'UTF-8'), 1, 0, 'L');

          $query = $db->consulta("SELECT calcular_promedio_final($id_periodo_lectivo,$id_estudiante,$id_paralelo,$id_asignatura) AS promedio_final");
          $registro = $db->fetch_object($query);
          $promedio_final = $registro->promedio_final;
          if ($promedio_final < 7) $contador_no_aprueba++;
          $suma_promedios += $promedio_final;
          $cualitativa = equiv_rendimiento($id_periodo_lectivo, truncateFloat($promedio_final, 2));
          $promedio_final_truncado = number_format(truncateFloat($promedio_final, 2), 2);
          $promedio_final_truncado = str_replace(".", ",", $promedio_final_truncado);
          $pdf->Cell(50, 6, $promedio_final_truncado, 1, 0, 'C');
          $pdf->Cell(80, 6, mb_convert_encoding($cualitativa, 'ISO-8859-1', 'UTF-8'), 1, 0, 'C');

          $pdf->Ln();
     }

     $pdf->SetFont('Arial', 'B', 8);
     $pdf->SetFillColor(204, 204, 204);
     $pdf->Cell(100, 7, "PROMEDIO GENERAL", 1, 0, 'C', 1);

     $promedio_general = $suma_promedios / $numero_asignaturas;
     $promedio_general_truncado = number_format(truncateFloat($promedio_general, 2), 2);
     $promedio_general_truncado = str_replace(".", ",", $promedio_general_truncado);
     $pdf->Cell(80, 7, $promedio_general_truncado, 1, 0, 'C', 1);

     $pdf->Ln();

     $pdf->SetFont('Arial', 'B', 7);
     $text = mb_convert_encoding("EVALUACIÓN DE COMPORTAMIENTO (Cualitativo)", 'ISO-8859-1', 'UTF-8');
     $pdf->Cell(100, 7, $text, 1, 0, 'C', 1);

     // Calculo del comportamiento anual
     $periodo_eval_comp = $db->consulta("SELECT id_periodo_evaluacion FROM sw_periodo_evaluacion WHERE id_periodo_lectivo = $id_periodo_lectivo AND id_tipo_periodo = 1");
     $num_total_registros = $db->num_rows($periodo_eval_comp);
     if ($num_total_registros > 0) {
          $suma_promedio = 0;
          while ($per_comp = $db->fetch_object($periodo_eval_comp)) {
               $id_periodo_evaluacion = $per_comp->id_periodo_evaluacion;

               $asignaturas = $db->consulta("SELECT DISTINCT a.id_asignatura 
                                               FROM sw_asignatura a, 
                                                    sw_asignatura_curso ac, 
                                                    sw_paralelo p 
                                              WHERE a.id_asignatura = ac.id_asignatura 
                                                AND ac.id_periodo_lectivo = $id_periodo_lectivo
                                                AND p.id_curso = ac.id_curso 
                                                AND a.id_tipo_asignatura = 1
                                                AND p.id_paralelo = $id_paralelo 
                                              ORDER BY ac_orden");
               $total_asignaturas = $db->num_rows($asignaturas);

               if ($total_asignaturas > 0) {
                    $suma_comp_asignatura = 0;
                    $contador_asignaturas = 0;

                    while ($asignatura = $db->fetch_object($asignaturas)) {
                         $contador_asignaturas++;
                         $id_asignatura = $asignatura->id_asignatura;

                         // Aqui se consulta la calificacion del comportamiento ingresada por cada docente
                         $calificaciones = $db->consulta("SELECT calcular_comp_asignatura($id_periodo_evaluacion, $id_estudiante, $id_paralelo, $id_asignatura) AS calificacion");
                         $calificaciones = $db->fetch_object($calificaciones);
                         $calificacion = ceil($calificaciones->calificacion);

                         $suma_comp_asignatura += $calificacion;
                    }

                    $promedio_comp = ceil($suma_comp_asignatura / $contador_asignaturas);
               }

               $suma_promedio += $promedio_comp;
          }

          $promedio_anual = ceil($suma_promedio / $num_total_registros);
     }

     $query = $db->consulta("SELECT ec_equivalencia, ec_cualitativa FROM sw_escala_comportamiento WHERE ec_correlativa = $promedio_anual");
     $registro = $db->fetch_object($query);
     $equivalencia = $registro->ec_equivalencia;

     $pdf->Cell(80, 7, $equivalencia, 1, 1, 'C', 1);
} else {
     $asignaturas = $db->consulta("SELECT DISTINCT a.id_asignatura, 
                                          a.id_tipo_asignatura,
                                          as_nombre,
                                          ar_nombre 
                                     FROM sw_asignatura_curso ac, 
                                          sw_paralelo p, 
                                          sw_asignatura a,
                                          sw_area ar
                                    WHERE ac.id_curso = p.id_curso 
                                      AND ac.id_asignatura = a.id_asignatura 
                                      AND ac.id_periodo_lectivo = $id_periodo_lectivo 
                                      AND ar.id_area = a.id_area 
                                      AND id_paralelo = $id_paralelo 
                                    ORDER BY ac_orden");
     $numero_asignaturas = $db->num_rows($asignaturas);
     $hFila = ($numero_asignaturas <= 8) ? 7.0 : (($numero_asignaturas <= 12) ? 5.8 : 4.8);

     $pdf->SetFont('Arial', 'B', 8);

     // Anchos: 30 (Áreas) + 72 (Asignaturas) + 21 (Cuant) + 62 (Cualit) = 185 mm
     $y = $pdf->GetY();
     $pdf->Cell(30, 10, mb_convert_encoding("ÁREAS", 'ISO-8859-1', 'UTF-8'), 1, 0, 'C');
     $pdf->Cell(72, 10, "ASIGNATURAS", 1, 0, 'C');
     $pdf->Cell(83, 3.5, "PROMEDIO ANUAL", 1, 1, 'C');

     $pdf->SetFont('Arial', 'B', 7);
     $pdf->Cell(102, 3.25, " ", 0, 0, 'C');
     $pdf->Multicell(21, 3.25, mb_convert_encoding("CALIFICACIÓN", 'ISO-8859-1', 'UTF-8') . "\nCUANTITATIVA", 1, 'C');
     $pdf->SetXY(133, $y + 3.5);
     $pdf->Cell(62, 6.5, mb_convert_encoding("CALIFICACIÓN CUALITATIVA", 'ISO-8859-1', 'UTF-8'), 1, 1, 'C');

     $suma_promedios = 0;
     $contador_no_aprueba = 0;
     $contador = 0;

     while ($asignatura = $db->fetch_assoc($asignaturas)) {
          $id_asignatura = $asignatura["id_asignatura"];
          $id_tipo_asignatura = $asignatura["id_tipo_asignatura"];
          $nombreAsignaturaISO = mb_convert_encoding($asignatura["as_nombre"], 'ISO-8859-1', 'UTF-8');
          $nombreAreaISO = mb_convert_encoding($asignatura["ar_nombre"], 'ISO-8859-1', 'UTF-8');

          cellAutoFit($pdf, 30, $hFila, $nombreAreaISO, 1, 0, 'L', false, 7.0, 5.2);
          cellAutoFit($pdf, 72, $hFila, $nombreAsignaturaISO, 1, 0, 'L', false, 7.5, 5.2);

          $pdf->SetFont('Arial', '', 7.5);
          if ($id_tipo_asignatura == 1) {
               $query = $db->consulta("SELECT calcular_promedio_final($id_periodo_lectivo,$id_estudiante,$id_paralelo,$id_asignatura) AS promedio_final");
               $registro = $db->fetch_object($query);
               $promedio_final = $registro->promedio_final;
               if ($promedio_final < 7) $contador_no_aprueba++;
               $suma_promedios += $promedio_final;
               $cualitativa = equiv_rendimiento($id_periodo_lectivo, $promedio_final);
               $promedio_final_truncado = str_replace(".", ",", number_format(truncateFloat($promedio_final, 2), 2));
               $pdf->Cell(21, $hFila, $promedio_final_truncado, 1, 0, 'C');
               $pdf->Cell(62, $hFila, mb_convert_encoding($cualitativa, 'ISO-8859-1', 'UTF-8'), 1, 1, 'C');
               $contador++;
          } else {
               $query = $db->consulta("SELECT calc_prom_periodo_cualitativa($id_periodo_lectivo,$id_estudiante,$id_paralelo,$id_asignatura) AS promedio_final");
               $registro = $db->fetch_object($query);
               $promedio_final = $registro->promedio_final;
               $query = $db->consulta("SELECT ref_cualitativa, equivalencia_subnivel FROM sw_escala_referencial WHERE nota_cuantitativa = $promedio_final");
               $registro = $db->fetch_object($query);
               $pdf->Cell(21, $hFila, $registro->ref_cualitativa, 1, 0, 'C');
               $pdf->Cell(62, $hFila, mb_convert_encoding($registro->equivalencia_subnivel, 'ISO-8859-1', 'UTF-8'), 1, 1, 'C');
          }
     }

     $pdf->SetFont('Arial', 'B', 8);
     $pdf->Cell(102, 5.5, "PROMEDIO GENERAL", 1, 0, 'C');

     $promedio_general = $suma_promedios / $contador;
     $promedio_general_truncado = str_replace(".", ",", number_format(truncateFloat($promedio_general, 2), 2));
     $pdf->Cell(21, 5.5, $promedio_general_truncado, 1, 0, 'C');

     $pdf->SetFont('Arial', 'B', 7);
     $cualitativa = equiv_rendimiento($id_periodo_lectivo, number_format(truncateFloat($promedio_general, 2), 2));
     $pdf->Cell(62, 5.5, mb_convert_encoding($cualitativa, 'ISO-8859-1', 'UTF-8'), 1, 1, 'C');

     $pdf->SetFont('Arial', 'B', 8);
     $text = mb_convert_encoding("EVALUACIÓN DE COMPORTAMIENTO", 'ISO-8859-1', 'UTF-8');
     $pdf->Cell(102, 5.5, $text, 1, 0, 'C');

     $periodo_eval_comp = $db->consulta("SELECT id_periodo_evaluacion FROM sw_periodo_evaluacion WHERE id_periodo_lectivo = $id_periodo_lectivo AND id_tipo_periodo = 1");
     $num_total_registros = $db->num_rows($periodo_eval_comp);
     if ($num_total_registros > 0) {
          $suma_promedio = 0;
          while ($per_comp = $db->fetch_object($periodo_eval_comp)) {
               $id_periodo_evaluacion = $per_comp->id_periodo_evaluacion;

               $asignaturas = $db->consulta("SELECT DISTINCT a.id_asignatura 
                                               FROM sw_asignatura a, 
                                                    sw_asignatura_curso ac, 
                                                    sw_paralelo p 
                                              WHERE a.id_asignatura = ac.id_asignatura 
                                                AND p.id_curso = ac.id_curso 
                                                AND a.id_tipo_asignatura = 1 
                                                AND ac.id_periodo_lectivo = $id_periodo_lectivo
                                                AND p.id_paralelo = $id_paralelo 
                                              ORDER BY ac_orden");
               $total_asignaturas = $db->num_rows($asignaturas);

               if ($total_asignaturas > 0) {
                    $suma_comp_asignatura = 0;
                    $contador_asignaturas = 0;

                    while ($asignatura = $db->fetch_object($asignaturas)) {
                         $contador_asignaturas++;
                         $id_asignatura = $asignatura->id_asignatura;
                         $calificaciones = $db->consulta("SELECT calcular_comp_asignatura($id_periodo_evaluacion, $id_estudiante, $id_paralelo, $id_asignatura) AS calificacion");
                         $calificaciones = $db->fetch_object($calificaciones);
                         $suma_comp_asignatura += ceil($calificaciones->calificacion);
                    }

                    $promedio_comp = ceil($suma_comp_asignatura / $contador_asignaturas);
               }

               $suma_promedio += $promedio_comp;
          }

          $promedio_anual = ceil($suma_promedio / $num_total_registros);
     }

     $query = $db->consulta("SELECT ec_equivalencia, ec_cualitativa, ec_relacion FROM sw_escala_comportamiento WHERE ec_correlativa = $promedio_anual");
     $registro = $db->fetch_object($query);
     $equivalencia = $registro->ec_equivalencia;
     $relacion = $registro->ec_relacion;

     $pdf->Cell(21, 5.5, $equivalencia, 1, 0, 'C');
     $pdf->Cell(62, 5.5, $relacion, 1, 1, 'C');
}

// Obtener el nombre del curso superior
$query = $db->consulta("SELECT cs_nombre FROM sw_curso_superior cs, sw_asociar_curso_superior ac WHERE cs.id_curso_superior = ac.id_curso_superior AND ac.id_curso_inferior = $id_curso");
$registro = $db->fetch_object($query);
$curso_superior = ($db->num_rows($query) > 0) ? $registro->cs_nombre : "";

// Párrafos de promoción y suscripción pegados justo debajo de la tabla (3 mm de margen)
$pdf->Ln(3);

if ($curso_superior != "") {
     $pdf->SetFont('Arial', '', 9);
     $cadena_aprueba = ($contador_no_aprueba > 0) ? " NO" : "";
     $text = "Por lo tanto," . $cadena_aprueba . " es promovid" . $terminacion . " al: ";
     $w = $pdf->GetStringWidth($text);
     $pdf->Cell($w, 5.5, $text, 0, 0, 'L', false);

     $pdf->SetFont('Arial', 'B', 9);
     $pdf->Cell(0, 5.5, mb_convert_encoding($curso_superior, 'ISO-8859-1', 'UTF-8'), 0, 1, 'L', false);
}

$pdf->SetFont('Arial', '', 9);
if ($es_intensivo == 1) {
     $text = mb_convert_encoding("Para certificar suscriben el/la Rector/a y Secretaría General del Plantel.", 'ISO-8859-1', 'UTF-8');
} else {
     $text = mb_convert_encoding("Para certificar suscriben en unidad de acto el/la Director/a-Rector/a con el Secretario/a General del plantel.", 'ISO-8859-1', 'UTF-8');
}
$pdf->Cell(0, 5.5, $text, 0, 1, 'L', false);

// Fecha pegada justo debajo de "Para certificar..." alineada a la izquierda y en negrita desde la ciudad
$pdf->SetFont('Arial', '', 9);
$prefijo = mb_convert_encoding("Dado y firmado en: ", 'ISO-8859-1', 'UTF-8');
$wPrefijo = $pdf->GetStringWidth($prefijo);
$pdf->Cell($wPrefijo, 5.5, $prefijo, 0, 0, 'L', false);

$pdf->SetFont('Arial', 'B', 9);
$ciudadYFecha = mb_convert_encoding($ciudadInstitucion . ", " . fecha_actual(), 'ISO-8859-1', 'UTF-8');
$pdf->Cell(0, 5.5, $ciudadYFecha, 0, 1, 'L', false);

// Firmas abajo: si hay pocas materias baja a Y=235; si hay muchas deja 14 mm bajo la fecha sin pisar Y=262
$yFirmas = max($pdf->GetY() + 14, 235);
$pdf->SetY($yFirmas);

// Firmas de Rector/a y Secretaría
$pdf->SetFont('Arial', '', 8);
$lineaFirma = '___________________________';
$w = $pdf->GetStringWidth($lineaFirma);

// Línea de firma
$pdf->SetX(20);
$pdf->Cell($w, 4, $lineaFirma, 0, 0, 'C');
$pdf->SetX(190 - $w);
$pdf->Cell($w, 4, $lineaFirma, 0, 1, 'C');

// Nombres de autoridades
$pdf->SetX(20);
$pdf->Cell($w, 4, mb_convert_encoding($nombreRector, 'ISO-8859-1', 'UTF-8'), 0, 0, 'C');
$pdf->SetX(190 - $w);
$pdf->Cell($w, 4, mb_convert_encoding($nombreSecretario, 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');

// Cargos
$pdf->SetFont('Arial', 'B', 8);
$query = $db->consulta("SELECT in_genero_rector, in_genero_secretario FROM sw_institucion WHERE id_institucion = 1");
$registro = $db->fetch_object($query);
$cargoRector = ($registro->in_genero_rector == 'M') ? 'RECTOR' : 'RECTORA';
$cargoSecretario = ($registro->in_genero_secretario == 'M') ? 'SECRETARIO' : 'SECRETARIA';

$pdf->SetX(20);
$pdf->Cell($w, 4, $cargoRector, 0, 0, 'C');
$pdf->SetX(190 - $w);
$pdf->Cell($w, 4, $cargoSecretario, 0, 1, 'C');

// Escudo derecha
$pdf->Image('escudo-ecuador.jpg', 145, 262, 43);

// Dirección del Ministerio de Educación
$pdf->SetFont('Arial', '', 6);
$pdf->SetXY(10, 262);
$text = "Dirección: Av. Amazonas N34-451 y Av. Atahualpa.";
$w = $pdf->GetStringWidth($text);
$pdf->Cell($w, 7, mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8'), 0, 0, 'L');
$pdf->Ln(3);
$text = "Código postal: 170507 / Quito-Ecuador";
$pdf->Cell($w, 7, mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8'), 0, 0, 'L');
$pdf->Ln(3);
$text = "Teléfono: 593-2-396-1300 / www.educacion.gob.ec";
$pdf->Cell($w, 7, mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8'), 0, 0, 'L');

//********************************************************************************** */
header('Content-Type: application/pdf');
$pdf->Output(mb_convert_encoding($nombreEstudiante, 'ISO-8859-1', 'UTF-8') . ".pdf", "I");
