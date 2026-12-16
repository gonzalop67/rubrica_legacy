<?php
// Desactiva la impresión de avisos en pantalla para no corromper el binario PDF
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', '0');

require(__DIR__ . '/../fpdf186/fpdf.php');
require(__DIR__ . '/../scripts/clases/class.mysql.php');
require(__DIR__ . '/../scripts/clases/class.institucion.php');

// Reemplazo limpio para utf8_decode() en PHP 8.2+
function toIso(?string $texto): string
{
    return mb_convert_encoding($texto ?? '', 'ISO-8859-1', 'UTF-8');
}

function fecha_actual($ciudad)
{
    $meses = [
        1 => "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio",
        "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"
    ];
    $mes = $meses[(int) date("n")];
    return "$ciudad, " . date("j") . " de $mes, " . date("Y");
}

// Variables enviadas mediante POST (casteadas a entero por seguridad)
$id_paralelo = (int) ($_POST["id_paralelo_certificado"] ?? 0);
$id_estudiante = (int) ($_POST["id_estudiante"] ?? 0);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$id_periodo_lectivo = (int) ($_SESSION["id_periodo_lectivo"] ?? 0);

$institucion = new institucion();
$nombreInstitucion = toIso($institucion->obtenerNombreInstitucion());
$direccionInstitucion = toIso($institucion->obtenerDireccionInstitucion());
$telefonoInstitucion = toIso($institucion->obtenerTelefonoInstitucion());
$AMIEInstitucion = $institucion->obtenerAMIEInstitucion();
$ciudadInstitucion = toIso($institucion->obtenerCiudadInstitucion());
$nombreRector = toIso($institucion->obtenerNombreRector());
$logoInstitucion = $institucion->obtenerLogoInstitucion();

// Creación del objeto FPDF
$pdf = new FPDF();
$pdf->AddPage();

// Logo Izquierda
$rutaMinisterio = __DIR__ . '/ministerio.png';
if (file_exists($rutaMinisterio)) {
    $pdf->Image($rutaMinisterio, 10, 18, 33);
}

// Logo Derecha
$rutaLogo = __DIR__ . '/../../public/uploads/' . $logoInstitucion;
if (!empty($logoInstitucion) && file_exists($rutaLogo)) {
    $pdf->Image($rutaLogo, 210 - 40, 5, 23);
}

$pdf->SetFont('Times', 'B', 14);
$title = $nombreInstitucion;
$w = $pdf->GetStringWidth($title);
$pdf->SetX((210 - $w) / 2);
$pdf->Cell($w, 10, $title, 0, 0, 'C');
$pdf->Ln(5);

$pdf->SetFont('Arial', 'I', 12);
$title = $direccionInstitucion;
$w = $pdf->GetStringWidth($title);
$pdf->SetX((210 - $w) / 2);
$pdf->Cell($w, 10, $title, 0, 0, 'C');
$pdf->Ln(5);

$pdf->SetFont('Arial', 'I', 11);
$title = toIso("Teléfono: ") . $telefonoInstitucion;
$w = $pdf->GetStringWidth($title);
$pdf->SetX((210 - $w) / 2);
$pdf->Cell($w, 10, $title, 0, 0, 'C');
$pdf->Ln(5);

$pdf->SetFont('Arial', 'I', 11);
$title = "AMIE: " . $AMIEInstitucion;
$w = $pdf->GetStringWidth($title);
$pdf->SetX((210 - $w) / 2);
$pdf->Cell($w, 10, $title, 0, 0, 'C');
$pdf->Ln(15);

$pdf->Line(10, 35, 210 - 10, 35);

$pdf->SetFont('Times', 'B', 14);
$title = "CERTIFICADO DE MATRICULA";
$w = $pdf->GetStringWidth($title);
$pdf->SetX((210 - $w) / 2);
$pdf->Cell($w, 10, $title, 0, 0, 'C');
$pdf->Ln();

$pdf->SetFont('Times', '', 12);
$text = toIso("El Rector(a) de la Institución, previo cumplimiento de las respectivas disposiciones de la Ley Orgánica");
$pdf->Cell(200, 10, $text, 0, 0, 'L');
$pdf->Ln(5);

$text = toIso("de Educación Intercultural y su Reglamento vigentes.");
$pdf->Cell(200, 10, $text, 0, 0, 'L');
$pdf->Ln();

$pdf->SetFont('Times', 'B', 12);
$pdf->Cell(200, 10, "CERTIFICA:", 0, 0, 'L');
$pdf->Ln();

$pdf->SetFont('Times', '', 12);
$pdf->Cell(200, 10, toIso("Que en los archivos de Secretaría, está inscrita la siguiente MATRICULA:"), 0, 0, 'L');
$pdf->Ln();
$pdf->Ln();

$pdf->SetFont('Times', '', 12);
$pdf->Cell(50, 10, "ESTUDIANTE:", 0, 0, 'L');

// Datos del estudiante
$db = new mysql();
$qry = $db->consulta("SELECT es_apellidos, 
                             es_nombres, 
                             nro_matricula
                        FROM sw_estudiante e, 
                             sw_estudiante_periodo_lectivo ep 
                       WHERE e.id_estudiante = ep.id_estudiante 
                         AND ep.id_estudiante = $id_estudiante 
                         AND ep.id_periodo_lectivo = $id_periodo_lectivo");
$res = $db->fetch_assoc($qry);
$nombreEstudiante = toIso(($res["es_apellidos"] ?? '') . " " . ($res["es_nombres"] ?? ''));
$matricula = str_pad($res["nro_matricula"] ?? '0', 4, "0", STR_PAD_LEFT);

$pdf->SetFont('Times', 'B', 12);
$pdf->Cell(150, 10, $nombreEstudiante, 0, 0, 'L');
$pdf->Ln();

$pdf->SetFont('Times', '', 12);
$pdf->Cell(50, 10, "NIVEL DE EDUCACION:", 0, 0, 'L');

// Nivel de educación
$qry = $db->consulta("SELECT te_nombre, 
                             te_bachillerato 
                        FROM sw_tipo_educacion t, 
                             sw_especialidad e, 
                             sw_curso c, 
                             sw_paralelo p 
                       WHERE t.id_tipo_educacion = e.id_tipo_educacion 
                         AND e.id_especialidad = c.id_especialidad 
                         AND c.id_curso = p.id_curso 
                         AND id_paralelo = $id_paralelo");
$res = $db->fetch_assoc($qry);
$nivelEducacion = toIso($res["te_nombre"] ?? '');
$es_bachillerato = $res["te_bachillerato"] ?? '';

$pdf->SetFont('Times', 'B', 12);
$pdf->Cell(150, 10, $nivelEducacion, 0, 0, 'L');
$pdf->Ln();

$pdf->SetFont('Times', '', 12);
$pdf->Cell(50, 10, "JORNADA:", 0, 0, 'L');

// Jornada, curso y paralelo
$qry = $db->consulta("SELECT jo_nombre, 
                             cu_nombre,
                             pa_nombre
                        FROM sw_jornada j, 
                             sw_curso c, 
                             sw_paralelo p
                       WHERE c.id_curso = p.id_curso 
                         AND j.id_jornada = p.id_jornada 
                         AND id_paralelo = $id_paralelo");
$res = $db->fetch_assoc($qry);
$jornada = toIso($res["jo_nombre"] ?? '');
$curso = toIso($res["cu_nombre"] ?? '');
$paralelo = toIso($res["pa_nombre"] ?? '');

$pdf->SetFont('Times', 'B', 12);
$pdf->Cell(30, 10, $jornada, 0, 0, 'L');

$pdf->SetFont('Times', '', 12);
$pdf->Cell(35, 10, toIso("AÑO LECTIVO: "), 0, 0, 'L');

// Año lectivo
$qry = $db->consulta("SELECT pe_anio_inicio, 
                             pe_anio_fin 
                        FROM sw_periodo_lectivo pl, 
                             sw_estudiante_periodo_lectivo ep 
                       WHERE pl.id_periodo_lectivo = ep.id_periodo_lectivo 
                         AND ep.id_estudiante = $id_estudiante 
                         AND ep.id_periodo_lectivo = $id_periodo_lectivo");
$res = $db->fetch_assoc($qry);
$anio_lectivo = ($res["pe_anio_inicio"] ?? '') . "-" . ($res["pe_anio_fin"] ?? '');

$pdf->SetFont('Times', 'B', 12);
$pdf->Cell(30, 10, $anio_lectivo, 0, 0, 'L');
$pdf->Ln();

$pdf->SetFont('Times', '', 12);
$pdf->Cell(50, 10, toIso("MATRÍCULA:"), 0, 0, 'L');

$pdf->SetFont('Times', 'B', 12);
$pdf->Cell(30, 10, $matricula, 0, 0, 'L');
$pdf->Ln();

$pdf->SetFont('Times', '', 12);
$pdf->Cell(50, 10, toIso("GRADO/CURSO:"), 0, 0, 'L');

$pdf->SetFont('Times', 'B', 12);
$pdf->Cell(30, 10, $curso, 0, 0, 'L');
$pdf->Ln();

$pdf->SetFont('Times', '', 12);
$pdf->Cell(50, 10, toIso("PARALELO:"), 0, 0, 'L');

$pdf->SetFont('Times', 'B', 12);
$pdf->Cell(30, 10, "\"" . $paralelo . "\"", 0, 0, 'L');
$pdf->Ln();
$pdf->Ln();

$pdf->SetFont('Times', '', 12);
$title = fecha_actual($ciudadInstitucion);
$w = $pdf->GetStringWidth($title);
$pdf->SetX((210 - $w) / 2);
$pdf->Cell($w, 10, $title, 0, 0, 'C');
$pdf->Ln();
$pdf->Ln();
$pdf->Ln();
$pdf->Ln();

$pdf->SetFont('Times', '', 14);
$title = $nombreRector;
$w = $pdf->GetStringWidth($title);
$pdf->SetX((210 - $w) / 2);
$pdf->Cell($w, 10, $title, 0, 0, 'C');
$pdf->Ln(5);

$pdf->SetFont('Times', 'B', 14);
$title = "RECTOR(A) DEL PLANTEL";
$w = $pdf->GetStringWidth($title);
$pdf->SetX((210 - $w) / 2);
$pdf->Cell($w, 10, $title, 0, 0, 'C');
$pdf->Ln();

// Limpia cualquier salida previa en el búfer antes de entregar el PDF
while (ob_get_level() > 0) {
    ob_end_clean();
}

$pdf->Output("I", $nombreEstudiante . ".pdf");
