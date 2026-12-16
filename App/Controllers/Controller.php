<?php

namespace App\Controllers;

use App\Models\Model;
use Core\MiniBlade;

class Controller
{
    protected MiniBlade $blade;

    public function __construct()
    {
        $this->blade = new MiniBlade();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Si el usuario viene logueado desde SIAE (legacy o nuevo), compartimos sus datos globales
        if (!empty($_SESSION['id_usuario'])) {
            $this->shareSiaeLayoutData();
        }
    }

    protected function view(string $route, array $data = [])
    {
        $data['menuItems'] = $_SESSION['menuItems'] ?? [];
        return $this->blade->render($route, $data);
    }

    protected function json(array $data, int $statusCode = 200): void
    {
        if (ob_get_length()) {
            ob_clean();
        }
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function shareSiaeLayoutData(): void
    {
        $db = new Model();
        $idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);
        $idPerfil  = (int) ($_SESSION['id_perfil'] ?? 0);
        $idPeriodo = (int) ($_SESSION['id_periodo_lectivo'] ?? 0);

        // Asegurar el ID de usuario encriptado exactamente como lo espera admin.php (legacy)
        $idUsuarioEnc = $_SESSION['id_usuario_enc'] ?? '';
        if (empty($idUsuarioEnc) && $idUsuario > 0) {
            $encrypterPath = dirname(__DIR__, 2) . '/legacy/scripts/clases/class.encrypter.php';
            if (file_exists($encrypterPath)) {
                require_once $encrypterPath;
                $idUsuarioEnc = \encrypter::encrypt($idUsuario);
                $_SESSION['id_usuario_enc'] = $idUsuarioEnc;
            } else {
                $idUsuarioEnc = base64_encode((string) $idUsuario);
            }
        }

        // 1. Usuario
        $usuario = $db->query(
            "SELECT p.primer_nombre, p.primer_apellido, u.us_foto 
         FROM sw_usuario u 
         INNER JOIN sw_persona p ON p.id_persona = u.persona_id 
         WHERE u.id_usuario = ?",
            [$idUsuario],
            'i'
        )->first();

        $nombreUsuario = $usuario ? ($usuario['primer_nombre'] . ' ' . $usuario['primer_apellido']) : 'Usuario';
        $userImage     = \RUTA_URL . '/uploads/' . ($usuario['us_foto'] ?? 'default.png');

        // 2. Perfil activo
        $perfil = $db->query("SELECT pe_nombre FROM sw_perfil WHERE id_perfil = ?", [$idPerfil], 'i')->first();
        $nombrePerfil = strtoupper($perfil['pe_nombre'] ?? '');

        // 3. Periodo lectivo y Subnivel de educación (migrado desde sw_ofertas_educativas)
        $periodo = $db->query(
            "SELECT pl.*, sn.nombre AS subnivel_nombre 
         FROM sw_periodo_lectivo pl 
         LEFT JOIN sw_sub_nivel_educacion sn ON sn.id = pl.subnivel_id 
         WHERE pl.id_periodo_lectivo = ?",
            [$idPeriodo],
            'i'
        )->first();

        $aniosPeriodo = $periodo ? ($periodo['pe_anio_inicio'] . ' - ' . $periodo['pe_anio_fin']) : '';
        $nombreOferta = $periodo['subnivel_nombre'] ?? '';

        // 4. Menú lateral dinámico desde sw_menu
        $menusPadre = $db->query(
            "SELECT m.* FROM sw_menu m 
         INNER JOIN sw_menu_perfil mp ON m.id_menu = mp.id_menu 
         WHERE mp.id_perfil = ? AND m.mnu_padre = 0 AND m.mnu_publicado = 1 
         ORDER BY m.mnu_orden",
            [$idPerfil],
            'i'
        )->get();

        foreach ($menusPadre as &$menu) {
            $menu['submenus'] = $db->query(
                "SELECT * FROM sw_menu WHERE mnu_publicado = 1 AND mnu_padre = ? ORDER BY mnu_orden",
                [(int)$menu['id_menu']],
                'i'
            )->get();
        }
        unset($menu); // Buena práctica tras iterar por referencia

        $assetBase = rtrim(str_replace(['\\', '/public'], ['/', ''], dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

        // 3. Periodo lectivo y Subnivel de educación (migrado desde sw_ofertas_educativas)
        $periodo = $db->query(
            "SELECT pl.*, sn.nombre AS subnivel_nombre 
             FROM sw_periodo_lectivo pl 
             LEFT JOIN sw_sub_nivel_educacion sn ON sn.id = pl.subnivel_id 
             WHERE pl.id_periodo_lectivo = ?",
            [$idPeriodo],
            'i'
        )->first();

        $aniosPeriodo         = '';
        $nombrePeriodoLectivo = 'Sin periodo';
        $nombreOferta         = $periodo['subnivel_nombre'] ?? '';

        if ($periodo) {
            $aniosPeriodo = $periodo['pe_anio_inicio'] . ' - ' . $periodo['pe_anio_fin'];

            $mesesAbrev   = [0, "Ene", "Feb", "Mar", "Abr", "May", "Jun", "Jul", "Ago", "Sep", "Oct", "Nov", "Dic"];
            $fechaInicial = explode("-", (string) ($periodo['pe_fecha_inicio'] ?? ''));
            $fechaFinal   = explode("-", (string) ($periodo['pe_fecha_fin'] ?? ''));

            if (count($fechaInicial) >= 2 && count($fechaFinal) >= 2) {
                $mesIni  = $mesesAbrev[(int) $fechaInicial[1]] ?? '';
                $mesFin  = $mesesAbrev[(int) $fechaFinal[1]] ?? '';
                $nombrePeriodoLectivo = trim("{$mesIni} {$fechaInicial[0]} - {$mesFin} {$fechaFinal[0]}");
            }
        }

        $this->blade->share([
            'nombreUsuario'         => $nombreUsuario,
            'userImage'             => $userImage,
            'nombrePerfil'          => $nombrePerfil,
            'aniosPeriodoLectivo'   => $aniosPeriodo,
            'nombrePeriodoLectivo'  => $nombrePeriodoLectivo,
            'nombreOfertaEducativa' => $nombreOferta,
            'menusSidebar'          => $menusPadre,
            'idUsuarioEnc'          => urlencode($idUsuarioEnc),
            'idPerfil'              => $idPerfil,
            'assetBase'             => $assetBase,
        ]);
    }

    protected function legacyReport(string $archivo): void
    {
        $nombreLimpio = basename($archivo);
        $rutaReporte  = \RAIZ_PROYECTO . '/legacy/reportes/' . $nombreLimpio;

        if (!file_exists($rutaReporte)) {
            http_response_code(404);
            exit('Reporte no encontrado: ' . htmlspecialchars($nombreLimpio));
        }

        error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        chdir(dirname($rutaReporte));
        require $rutaReporte;
        exit;
    }
}
