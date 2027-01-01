<?php

namespace App\Controllers;

use App\Models\Mensaje;

class MensajeController extends Controller
{
    protected Mensaje $mensajeModel;

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('America/Guayaquil');
        $this->mensajeModel = new Mensaje();
    }

    /**
     * Muestra la vista principal del chat interno.
     */
    public function index()
    {
        $idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);
        if ($idUsuario <= 0) {
            header('Location: index.php');
            exit;
        }

        $title = "Mensajes";
        $receptorPreseleccionado = isset($_GET['id_receptor']) ? (int) $_GET['id_receptor'] : '';
        $usuarios = $this->mensajeModel->obtenerDestinatarios($idUsuario);

        return $this->view('mensajes.index', compact('title', 'receptorPreseleccionado', 'usuarios'));
    }

    /**
     * Devuelve el HTML de las burbujas del chat entre el usuario en sesión y el receptor.
     */
    public function listarConversacion()
    {
        header('Content-Type: text/html; charset=utf-8');

        $emisorId   = (int) ($_SESSION['id_usuario'] ?? 0);
        $receptorId = (int) ($_POST['receptor_id'] ?? 0);

        if ($emisorId <= 0 || $receptorId <= 0) {
            return '';
        }

        $mensajes = $this->mensajeModel->obtenerConversacion($emisorId, $receptorId);
        if (empty($mensajes)) {
            return '<div class="text-center text-muted" style="padding: 30px 10px;"><i class="fa fa-comments-o fa-2x"></i><p style="margin-top:8px;">Aún no hay mensajes en esta conversación. ¡Escribe el primero!</p></div>';
        }

        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $assetBase = rtrim(preg_replace('#/(public|admin|usuarios|vistas).*$#', '', $scriptDir), '/');

        $html = '';
        foreach ($mensajes as $m) {
            $esPropio   = ((int) $m['emisor_id'] === $emisorId);
            $claseRight = $esPropio ? ' right' : '';
            $pullNombre = $esPropio ? 'pull-right' : 'pull-left';
            $pullFecha  = $esPropio ? 'pull-left' : 'pull-right';
            $nombre     = htmlspecialchars($m['emisor_nombre'] ?? 'Usuario', ENT_QUOTES, 'UTF-8');
            $perfil     = htmlspecialchars($m['perfil_emisor'] ?? '', ENT_QUOTES, 'UTF-8');
            $texto      = nl2br(htmlspecialchars($m['mensaje'] ?? '', ENT_QUOTES, 'UTF-8'));
            $fechaFmt   = date('d/m/Y H:i', strtotime($m['fecha']));
            $fotoUrl    = $assetBase . '/public/uploads/' . ltrim($m['emisor_foto'], '/');

            $etiquetaPerfil = $perfil !== '' ? " <small class='text-muted'>({$perfil})</small>" : '';

            $html .= "
                <div class='direct-chat-msg{$claseRight}'>
                    <div class='direct-chat-info clearfix'>
                        <span class='direct-chat-name {$pullNombre}'>{$nombre}{$etiquetaPerfil}</span>
                        <span class='direct-chat-timestamp {$pullFecha}'>{$fechaFmt}</span>
                    </div>
                    <img class='direct-chat-img' src='{$fotoUrl}' alt='Avatar'>
                    <div class='direct-chat-text'>{$texto}</div>
                </div>
            ";
        }

        return $html;
    }

    /**
     * Registra un nuevo mensaje enviado por el usuario en sesión.
     */
    public function enviar()
    {
        header('Content-Type: application/json; charset=utf-8');

        $emisorId   = (int) ($_SESSION['id_usuario'] ?? 0);
        $receptorId = (int) ($_POST['receptor_id'] ?? 0);
        $mensaje    = trim((string) ($_POST['mensaje'] ?? ''));

        if ($emisorId <= 0 || $receptorId <= 0 || $mensaje === '') {
            return json_encode([
                'status'  => 'error',
                'message' => 'Destinatario o mensaje no válidos.'
            ]);
        }

        $nombreUsuario = $_SESSION['nombre_usuario'] ?? ($_SESSION['us_login'] ?? 'Usuario');
        $perfilEmisor  = $_SESSION['nombre_perfil'] ?? 'Usuario';

        try {
            $this->mensajeModel->enviarMensaje($emisorId, $receptorId, $mensaje, $nombreUsuario, $perfilEmisor);

            return json_encode([
                'status'  => 'success',
                'message' => 'Mensaje enviado.'
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'status'  => 'error',
                'message' => 'Error al enviar el mensaje: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Devuelve el HTML del dropdown superior de notificaciones de mensajes.
     */
    public function navbarMessages()
    {
        header('Content-Type: text/html; charset=utf-8');

        $idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);
        if ($idUsuario <= 0) {
            return '';
        }

        $resumen     = $this->mensajeModel->obtenerResumenBarraSuperior($idUsuario);
        $numMensajes = $resumen['total'];
        $items       = $resumen['items'];
        $terminacion = ($numMensajes === 1) ? '' : 's';

        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $assetBase = rtrim(preg_replace('#/(public|admin|usuarios|vistas).*$#', '', $scriptDir), '/');

        $badge = $numMensajes > 0 ? "<span class='label label-danger'>{$numMensajes}</span>" : '';

        $html = "
            <a href='#' class='dropdown-toggle' data-toggle='dropdown' title='{$numMensajes} mensaje{$terminacion}'>
                <i class='fa fa-comments-o'></i>
                {$badge}
            </a>
            <ul class='dropdown-menu'>
                <li class='header'>Tienes {$numMensajes} mensaje{$terminacion}</li>
                <li>
                    <ul class='menu'>";

        foreach ($items as $row) {
            $foto       = htmlspecialchars($row['us_foto'] ?? 'default.png', ENT_QUOTES, 'UTF-8');
            $perfil     = htmlspecialchars($row['perfil_emisor'] ?? '', ENT_QUOTES, 'UTF-8');
            $emisorId   = (int) $row['emisor_id'];
            $tiempo     = $this->tiempoTranscurrido($row['fecha']);
            $mensajeRaw = $row['mensaje'] ?? '';
            $textoCorto = (mb_strlen($mensajeRaw, 'UTF-8') > 32)
                ? mb_substr($mensajeRaw, 0, 32, 'UTF-8') . '...'
                : $mensajeRaw;
            $textoEsc   = htmlspecialchars($textoCorto, ENT_QUOTES, 'UTF-8');

            $html .= "
                <li>
                    <a href='{$assetBase}/mensajes?id_receptor={$emisorId}'>
                        <div class='pull-left'>
                            <img src='{$assetBase}/public/uploads/{$foto}' class='img-circle' alt='User Image'>
                        </div>
                        <h4>
                            {$perfil}
                            <small><i class='fa fa-clock-o'></i> {$tiempo}</small>
                        </h4>
                        <p>{$textoEsc}</p>
                    </a>
                </li>";
        }

        $html .= "
                    </ul>
                </li>
                <li class='footer'><a href='{$assetBase}/mensajes'>Ver todos los mensajes</a></li>
            </ul>";

        return $html;
    }

    private function tiempoTranscurrido(string $fecha): string
    {
        $timestamp  = strtotime($fecha);
        $diferencia = time() - $timestamp;

        if ($diferencia < 60) {
            return 'Ahora mismo';
        }
        if ($diferencia < 3600) {
            return 'Hace ' . floor($diferencia / 60) . ' min';
        }
        if ($diferencia < 86400) {
            return 'Hace ' . floor($diferencia / 3600) . ' hr';
        }
        return date('d/m/Y', $timestamp);
    }
}
