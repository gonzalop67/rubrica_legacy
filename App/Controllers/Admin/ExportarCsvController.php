<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\Admin\ExportarCsv;

class ExportarCsvController extends Controller
{
    protected ExportarCsv $exportarModel;

    public function __construct()
    {
        parent::__construct();
        $this->exportarModel = new ExportarCsv();
    }

    /**
     * Muestra la vista de selección de paralelo para exportar a CSV.
     */
    public function index()
    {
        $title = "Exportar Nómina a CSV";
        $idPeriodoLectivo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        $paralelos = $this->exportarModel->obtenerParalelos($idPeriodoLectivo);

        return $this->view('admin.matriculacion.exportar_csv', compact('title', 'paralelos'));
    }

    /**
     * Genera y descarga el archivo CSV con los estudiantes del paralelo seleccionado.
     */
    public function descargar()
    {
        $idParalelo = (int) ($_POST['id_paralelo'] ?? 0);

        if ($idParalelo <= 0) {
            http_response_code(422);
            exit('Debe seleccionar un paralelo válido.');
        }

        $infoParalelo = $this->exportarModel->obtenerInfoParalelo($idParalelo);
        if (!$infoParalelo) {
            http_response_code(404);
            exit('Paralelo no encontrado.');
        }

        $estudiantes = $this->exportarModel->obtenerEstudiantesParalelo($idParalelo);

        @ini_set('display_errors', '0');
        if (ob_get_length()) {
            ob_end_clean();
        }

        $nombreLimpio = preg_replace('/[^A-Za-z0-9_\-]/', '_', $infoParalelo['cu_nombre'] . '_' . $infoParalelo['pa_nombre']);
        $filename = "Estudiantes_{$nombreLimpio}.csv";

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');

        // BOM UTF-8 para que Microsoft Excel reconozca tildes y ñ automáticamente
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // Encabezados de columnas (delimitador ; ideal para Excel en español, 5to parámetro '' requerido en PHP 8.4)
        fputcsv($output, [
            'Nro.',
            'Matrícula',
            'Cédula',
            'Apellidos',
            'Nombres',
            'Correo Electrónico',
            'Teléfono',
            'Dirección',
            'Sector',
            'Fecha Nacimiento',
            'Estado'
        ], ';', '"', '');

        $contador = 1;
        foreach ($estudiantes as $est) {
            fputcsv($output, [
                $contador++,
                $est['nro_matricula'] ?? '',
                $est['es_cedula'] ?? '',
                $est['es_apellidos'] ?? '',
                $est['es_nombres'] ?? '',
                $est['es_email'] ?? '',
                $est['es_telefono'] ?? '',
                $est['es_direccion'] ?? '',
                $est['es_sector'] ?? '',
                $est['es_fec_nacim'] ?? '',
                (($est['es_retirado'] ?? 'N') === 'S') ? 'Retirado' : 'Activo'
            ], ';', '"', '');
        }

        fclose($output);
        exit;
    }
}
