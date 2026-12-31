<?php

namespace App\Controllers;

use App\Models\PerfilUsuario;

class PerfilController extends Controller
{
    protected PerfilUsuario $perfilModel;

    public function __construct()
    {
        parent::__construct();
        $this->perfilModel = new PerfilUsuario();
    }

    /**
     * Muestra la vista de edición de perfil del usuario autenticado.
     */
    public function index()
    {
        $idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);
        if ($idUsuario <= 0) {
            header('Location: index.php');
            exit;
        }

        $title  = "Editar Perfil de Usuario";
        $perfil = $this->perfilModel->obtenerPerfilCompleto($idUsuario);

        return $this->view('perfil.index', compact('title', 'perfil'));
    }

    /**
     * Actualiza los datos personales y foto de perfil vía AJAX.
     */
    public function updateDatos()
    {
        header('Content-Type: application/json; charset=utf-8');
        $idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);

        if ($idUsuario <= 0) {
            return json_encode(['ok' => false, 'mensaje' => 'Sesión no válida.']);
        }

        $titulo      = trim($_POST['titulo'] ?? '');
        $descTitulo  = trim($_POST['descripcion_titulo'] ?? '');
        $apellidos   = trim($_POST['apellidos'] ?? '');
        $nombres     = trim($_POST['nombres'] ?? '');
        $genero      = trim($_POST['genero'] ?? 'Masculino');
        $email       = trim($_POST['email'] ?? '');

        if ($titulo === '' || $descTitulo === '' || $apellidos === '' || $nombres === '' || $email === '') {
            return json_encode(['ok' => false, 'mensaje' => 'Todos los campos marcados con * son obligatorios.']);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return json_encode(['ok' => false, 'mensaje' => 'La dirección de correo electrónico no es válida.']);
        }

        $nombreArchivoFoto = null;

        // Procesar subida de avatar si se seleccionó una imagen
        if (isset($_FILES['us_foto']) && $_FILES['us_foto']['error'] === UPLOAD_ERR_OK) {
            $archivo = $_FILES['us_foto'];
            $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            $permitidas = ['jpg', 'jpeg', 'png'];

            if (!in_array($ext, $permitidas, true)) {
                return json_encode(['ok' => false, 'mensaje' => 'Solo se permiten imágenes JPG, JPEG o PNG.']);
            }

            if ($archivo['size'] > 1048576) { // 1 MB
                return json_encode(['ok' => false, 'mensaje' => 'La imagen no puede superar 1 MB de tamaño.']);
            }

            $dirUploads = dirname(__DIR__, 2) . '/public/uploads/';
            if (!is_dir($dirUploads)) {
                mkdir($dirUploads, 0755, true);
            }

            $nombreArchivoFoto = 'avatar_' . $idUsuario . '_' . time() . '.' . $ext;
            if (!move_uploaded_file($archivo['tmp_name'], $dirUploads . $nombreArchivoFoto)) {
                return json_encode(['ok' => false, 'mensaje' => 'No se pudo guardar la imagen en el servidor.']);
            }
        }

        try {
            $this->perfilModel->actualizarDatos($idUsuario, [
                'titulo'             => $titulo,
                'descripcion_titulo' => $descTitulo,
                'apellidos'          => $apellidos,
                'nombres'            => $nombres,
                'genero'             => $genero,
                'email'              => $email
            ], $nombreArchivoFoto);

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Perfil actualizado correctamente.'
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'ok'      => false,
                'mensaje' => 'Error al actualizar el perfil: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Cambia la contraseña del usuario autenticado vía AJAX.
     */
    public function updatePassword()
    {
        header('Content-Type: application/json; charset=utf-8');
        $idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);

        if ($idUsuario <= 0) {
            return json_encode(['ok' => false, 'mensaje' => 'Sesión no válida.']);
        }

        $actual    = $_POST['password_actual'] ?? '';
        $nueva     = $_POST['password_nueva'] ?? '';
        $confirma  = $_POST['password_confirma'] ?? '';

        if (strlen($nueva) < 8 || !preg_match('/[A-Z]/', $nueva) || !preg_match('/[a-z]/', $nueva) || !preg_match('/[0-9]/', $nueva)) {
            return json_encode([
                'ok'      => false,
                'mensaje' => 'La nueva contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número.'
            ]);
        }

        if ($nueva !== $confirma) {
            return json_encode(['ok' => false, 'mensaje' => 'La nueva contraseña y su confirmación no coinciden.']);
        }

        try {
            $this->perfilModel->actualizarClave($idUsuario, $actual, $nueva);

            return json_encode([
                'ok'      => true,
                'mensaje' => 'Contraseña actualizada correctamente.'
            ]);
        } catch (\Throwable $e) {
            return json_encode([
                'ok'      => false,
                'mensaje' => $e->getMessage()
            ]);
        }
    }
}
