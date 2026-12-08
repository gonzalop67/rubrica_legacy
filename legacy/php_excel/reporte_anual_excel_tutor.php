<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

error_reporting(E_ALL);
ini_set('display_errors', TRUE);
ini_set('display_startup_errors', TRUE);

define('EOL', (PHP_SAPI == 'cli') ? PHP_EOL : '<br />');

date_default_timezone_set('America/Guayaquil');

require_once __DIR__ . '/../scripts/clases/class.mysql.php';
require_once __DIR__ . '/../scripts/clases/class.periodos_lectivos.php';
require_once __DIR__ . '/../scripts/clases/class.paralelos.php';
require_once __DIR__ . '/../scripts/clases/class.asignaturas.php';
require_once __DIR__ . '/../scripts/clases/class.institucion.php';
require_once __DIR__ . '/../scripts/clases/class.periodos_evaluacion.php';

function truncateFloat($number, $digitos)
{
	if ($digitos == 0) {
		return (int)$number;
	}

	$numberStr = (string)$number;
	$pos = strpos($numberStr, '.');

	if ($pos !== false) {
		return (float)substr($numberStr, 0, $pos + 1 + $digitos);
	}

	return (float)$number;
}

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

$id_paralelo = (int) ($_POST["id_paralelo"] ?? 0);
$id_periodo_lectivo = (int) ($_SESSION["id_periodo_lectivo"] ?? 0);

$periodo_lectivo = new periodos_lectivos();
$nombrePeriodoLectivo = $periodo_lectivo->obtenerNombrePeriodoLectivo($id_periodo_lectivo);

$paralelo = new paralelos();
$nombreParalelo = $paralelo->obtenerNombreParalelo($id_paralelo);

$institucion = new institucion();
$nombreInstitucion = $institucion->obtenerNombreInstitucion();

$objReader = IOFactory::createReader('Xls');

$baseFilename = "CUADRO ANUAL.xls";
$objPHPExcel = $objReader->load(__DIR__ . "/../plantillas/" . $baseFilename);

$objPHPExcel->setActiveSheetIndex(0);
$objPHPExcel->getActiveSheet()->setCellValue('A1', $nombreInstitucion)
	->setCellValue('A2', 'REPORTE DEL PERIODO LECTIVO ' . $nombrePeriodoLectivo)
	->setCellValue('A3', 'CURSO: ' . $nombreParalelo);

$styleHeader = [
	'fill' => [
		'fillType' => Fill::FILL_SOLID,
		'startColor' => ['rgb' => '2F75B5'],
	],
	'font' => [
		'color' => ['rgb' => 'FFFFFF'],
	],
	'borders' => [
		'outline' => [
			'borderStyle' => Border::BORDER_THIN,
			'color' => ['argb' => 'FF000000'],
		],
		'inside' => [
			'borderStyle' => Border::BORDER_THIN,
			'color' => ['argb' => 'FF000000'],
		],
	],
];

$sheet = $objPHPExcel->getActiveSheet();
$sheet->getStyle('A5:B5')->applyFromArray($styleHeader);

// Helper dinámico de columnas (0 -> 'C', 23 -> 'Z', 24 -> 'AA', etc.)
$getCol = function (int $index): string {
	return Coordinate::stringFromColumnIndex($index + 3);
};

$db = new MySQL();

$qry = "SELECT * FROM sw_equivalencia_supletorios WHERE id_periodo_lectivo = $id_periodo_lectivo";
$resultado = $db->consulta($qry);
$registro = $db->fetch_object($resultado);
$rango_desde = $registro->rango_desde ?? 0;
$rango_hasta = $registro->rango_hasta ?? 0;

$qry = "SELECT pe_nota_aprobacion FROM sw_periodo_lectivo WHERE id_periodo_lectivo = $id_periodo_lectivo";
$resultado = $db->consulta($qry);
$registro = $db->fetch_object($resultado);
$nota_aprobacion = $registro->pe_nota_aprobacion ?? 7;

$estudiantes = $db->consulta("SELECT e.id_estudiante, es_apellidos, es_nombres, dg_abreviatura, es_retirado FROM sw_estudiante e, sw_def_genero dg, sw_estudiante_periodo_lectivo p WHERE dg.id_def_genero = e.id_def_genero AND e.id_estudiante = p.id_estudiante AND p.id_paralelo = $id_paralelo AND activo = 1 ORDER BY es_apellidos, es_nombres ASC");
$num_total_estudiantes = $db->num_rows($estudiantes);

if ($num_total_estudiantes > 0) {
	$row = 6;
	$contador = 0;

	$total_aprobados = 0;
	$total_supletorios = 0;
	$total_no_aprobados = 0;
	$total_desertores = 0;

	while ($estudiante = $db->fetch_assoc($estudiantes)) {
		$id_estudiante = $estudiante["id_estudiante"];
		$apellidos = $estudiante["es_apellidos"];
		$nombres = $estudiante["es_nombres"];
		$retirado = $estudiante["es_retirado"];

		$contador++;
		$suma_promedios = 0;

		$bgColorRow = ($contador % 2 !== 0) ? 'D9D9D9' : 'FFFFFF';
		$styleRow = [
			'fill' => [
				'fillType' => Fill::FILL_SOLID,
				'startColor' => ['rgb' => $bgColorRow],
			],
			'borders' => [
				'outline' => [
					'borderStyle' => Border::BORDER_THIN,
					'color' => ['argb' => 'FF000000'],
				],
				'inside' => [
					'borderStyle' => Border::BORDER_THIN,
					'color' => ['argb' => 'FF000000'],
				],
			],
		];

		$sheet->getStyle('A' . $row . ':B' . $row)->applyFromArray($styleRow);
		$sheet->setCellValue('A' . $row, $contador)
			->setCellValue('B' . $row, $apellidos . " " . $nombres);

		$asignaturas = $db->consulta("
			SELECT DISTINCT 
				a.id_asignatura, 
				a.as_abreviatura, 
				ac.ac_orden 
			FROM sw_asignatura a 
			INNER JOIN sw_asignatura_curso ac ON a.id_asignatura = ac.id_asignatura 
			INNER JOIN sw_paralelo p ON p.id_curso = ac.id_curso 
			WHERE p.id_paralelo = $id_paralelo 
			AND a.id_tipo_asignatura = 1 
			AND ac.id_periodo_lectivo = $id_periodo_lectivo 
			ORDER BY ac.ac_orden ASC
		");

		$total_asignaturas = $db->num_rows($asignaturas);

		if ($total_asignaturas > 0) {
			$rowAsignatura = 5;
			$contAsignatura = 0;

			$contador_aprobadas = 0;
			$contador_supletorios = 0;
			$contador_no_aprobadas = 0;

			while ($asigRow = $db->fetch_assoc($asignaturas)) {
				$id_asignatura = $asigRow["id_asignatura"];
				$nombreAsignatura = $asigRow["as_abreviatura"];
				$colLetra = $getCol($contAsignatura);

				$sheet->getStyle($colLetra . $rowAsignatura)->applyFromArray($styleHeader);
				$sheet->setCellValue($colLetra . $rowAsignatura, $nombreAsignatura);

				$periodo_evaluacion = $db->consulta("SELECT id_periodo_evaluacion, pe_ponderacion FROM sw_periodo_evaluacion WHERE id_periodo_lectivo = $id_periodo_lectivo AND id_tipo_periodo IN (1, 7)");
				$num_total_registros = $db->num_rows($periodo_evaluacion);
				$suma_subperiodos = 0;

				if ($num_total_registros > 0) {
					while ($periodo = $db->fetch_assoc($periodo_evaluacion)) {
						$id_periodo_evaluacion = $periodo["id_periodo_evaluacion"];
						$qry = "SELECT calcular_promedio_sub_periodo($id_periodo_evaluacion, $id_estudiante, $id_paralelo, $id_asignatura) AS calificacion";
						$query = $db->consulta($qry);
						$record = $db->fetch_object($query);
						$suma_subperiodos += (float)($record->calificacion ?? 0);
					}
				}

				$puntaje_final = ($num_total_registros > 0) ? ($suma_subperiodos / $num_total_registros) : 0;
				$puntaje_final = truncateFloat($puntaje_final, 2);

				if ($puntaje_final >= $rango_desde && $puntaje_final <= $rango_hasta) {
					$query = $db->consulta("SELECT calcular_examen_supletorio($id_periodo_lectivo, $id_estudiante, $id_paralelo, $id_asignatura, 2) AS examen_supletorio");
					$registro = $db->fetch_object($query);
					$examen_supletorio = (float)($registro->examen_supletorio ?? 0);

					if ($examen_supletorio >= 7) {
						$puntaje_final = 7.00;
					}
				}

				$suma_promedios += $puntaje_final;

				if ($retirado == "S") {
					$styleCell = [
						'borders' => [
							'outline' => [
								'borderStyle' => Border::BORDER_THIN,
								'color' => ['argb' => 'FF000000'],
							],
						],
					];
				} elseif ($puntaje_final >= $nota_aprobacion) {
					$styleCell = [
						'fill' => [
							'fillType' => Fill::FILL_SOLID,
							'startColor' => ['rgb' => '92D050'],
						],
						'borders' => [
							'outline' => [
								'borderStyle' => Border::BORDER_THIN,
								'color' => ['argb' => 'FF000000'],
							],
						],
					];
					$contador_aprobadas++;
				} elseif ($puntaje_final >= $rango_desde) {
					$styleCell = [
						'fill' => [
							'fillType' => Fill::FILL_SOLID,
							'startColor' => ['rgb' => 'FFC000'],
						],
						'borders' => [
							'outline' => [
								'borderStyle' => Border::BORDER_THIN,
								'color' => ['argb' => 'FF000000'],
							],
						],
					];
					$contador_supletorios++;
				} else {
					$styleCell = [
						'fill' => [
							'fillType' => Fill::FILL_SOLID,
							'startColor' => ['rgb' => 'FF0000'],
						],
						'font' => [
							'color' => ['rgb' => 'FFFFFF'],
						],
						'borders' => [
							'outline' => [
								'borderStyle' => Border::BORDER_THIN,
								'color' => ['argb' => 'FF000000'],
							],
						],
					];
					$contador_no_aprobadas++;
				}

				$sheet->getStyle($colLetra . $row)->applyFromArray($styleCell);
				$nota_final = ($puntaje_final == 0) ? "-" : number_format($puntaje_final, 2, '.', '');
				$sheet->setCellValue($colLetra . $row, $nota_final);

				$contAsignatura++;
			}

			$colObs = $getCol($contAsignatura);
			$sheet->getStyle($colObs . $rowAsignatura)->applyFromArray($styleHeader);
			$sheet->setCellValue($colObs . $rowAsignatura, "OBSERVACION");

			if ($retirado == 'S') {
				$observacion = "DESERTOR";
				$styleObs = [
					'fill' => [
						'fillType' => Fill::FILL_SOLID,
						'startColor' => ['rgb' => 'FFFFFF'],
					],
					'borders' => [
						'outline' => [
							'borderStyle' => Border::BORDER_THIN,
							'color' => ['argb' => 'FF000000'],
						],
					],
				];
				$total_desertores++;
			} elseif ($contador_no_aprobadas > 0) {
				$observacion = "NO APRUEBA";
				$styleObs = [
					'fill' => [
						'fillType' => Fill::FILL_SOLID,
						'startColor' => ['rgb' => 'FF0000'],
					],
					'font' => [
						'color' => ['rgb' => 'FFFFFF'],
					],
					'borders' => [
						'outline' => [
							'borderStyle' => Border::BORDER_THIN,
							'color' => ['argb' => 'FF000000'],
						],
					],
				];
				$total_no_aprobados++;
			} elseif ($contador_supletorios > 0) {
				$observacion = "SUPLETORIO";
				$styleObs = [
					'fill' => [
						'fillType' => Fill::FILL_SOLID,
						'startColor' => ['rgb' => 'FFC000'],
					],
					'borders' => [
						'outline' => [
							'borderStyle' => Border::BORDER_THIN,
							'color' => ['argb' => 'FF000000'],
						],
					],
				];
				$total_supletorios++;
			} else {
				$observacion = "APRUEBA";
				$styleObs = [
					'fill' => [
						'fillType' => Fill::FILL_SOLID,
						'startColor' => ['rgb' => '92D050'],
					],
					'borders' => [
						'outline' => [
							'borderStyle' => Border::BORDER_THIN,
							'color' => ['argb' => 'FF000000'],
						],
					],
				];
				$total_aprobados++;
			}

			$sheet->getStyle($colObs . $row)->applyFromArray($styleObs);
			$sheet->setCellValue($colObs . $row, $observacion);
			$sheet->getColumnDimension($colObs)->setAutoSize(true);
		}

		$row++;
	}

	$sheet->setCellValue('B' . ($row + 1), 'TOTAL APROBADOS');
	$sheet->setCellValue('B' . ($row + 2), 'TOTAL SUPLETORIOS');
	$sheet->setCellValue('B' . ($row + 3), 'TOTAL NO APROBADOS');
	$sheet->setCellValue('B' . ($row + 4), 'TOTAL DESERTORES');

	$sheet->setCellValue('C' . ($row + 1), $total_aprobados);
	$sheet->setCellValue('C' . ($row + 2), $total_supletorios);
	$sheet->setCellValue('C' . ($row + 3), $total_no_aprobados);
	$sheet->setCellValue('C' . ($row + 4), $total_desertores);

	$totalesEstilos = [
		1 => ['rgb' => '92D050', 'font' => '000000'],
		2 => ['rgb' => 'FFC000', 'font' => '000000'],
		3 => ['rgb' => 'FF0000', 'font' => 'FFFFFF'],
		4 => ['rgb' => 'FFFFFF', 'font' => '000000'],
	];

	foreach ($totalesEstilos as $offset => $cfg) {
		$st = [
			'fill' => [
				'fillType' => Fill::FILL_SOLID,
				'startColor' => ['rgb' => $cfg['rgb']],
			],
			'font' => [
				'color' => ['rgb' => $cfg['font']],
			],
			'borders' => [
				'outline' => [
					'borderStyle' => Border::BORDER_THIN,
					'color' => ['argb' => 'FF000000'],
				],
				'inside' => [
					'borderStyle' => Border::BORDER_THIN,
					'color' => ['argb' => 'FF000000'],
				],
			],
		];
		$sheet->getStyle('B' . ($row + $offset) . ':C' . ($row + $offset))->applyFromArray($st);
	}

	$meses = [0, "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];
	$fecha_actual = date('j') . " de " . $meses[date('n')] . " de " . date('Y') . ", " . date('H:i');
	$sheet->setCellValue('B' . ($row + 6), $fecha_actual);
}

$objPHPExcel->setActiveSheetIndex(0);

$filename = "CUADRO ANUAL EXCEL " . str_replace('"', '', $nombreParalelo) . " " . $nombrePeriodoLectivo . ".xls";

header("Content-type: application/x-msexcel");
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = IOFactory::createWriter($objPHPExcel, 'Xls');
$writer->save('php://output');
