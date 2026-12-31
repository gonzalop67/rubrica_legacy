<?php

namespace App\Models;

class PerfilUsuario extends Model
{
    protected string $table = 'sw_usuario';
    protected string $primaryKey = 'id_usuario';
    protected bool $useSoftDeletes = false;

    /**
     * Obtiene los datos completos del usuario y su persona asociada.
     */
    public function obtenerPerfilCompleto(int $idUsuario): ?array
    {
        $sql = "SELECT u.id_usuario,
                       u.persona_id,
                       u.us_login,
                       u.us_email,
                       u.us_password,
                       u.us_foto,
                       p.titulo,
                       p.descripcion_titulo,
                       p.primer_apellido,
                       p.segundo_apellido,
                       p.primer_nombre,
                       p.segundo_nombre,
                       p.nombre_completo,
                       p.genero
                  FROM sw_usuario u
            INNER JOIN sw_persona p ON p.id_persona = u.persona_id
                 WHERE u.id_usuario = ?
                 LIMIT 1";

        return $this->query($sql, [$idUsuario], 'i')->first();
    }

    /**
     * Actualiza los datos personales en sw_persona y el correo/foto en sw_usuario.
     */
    public function actualizarDatos(int $idUsuario, array $datos, ?string $nuevaFoto = null): void
    {
        $actual = $this->obtenerPerfilCompleto($idUsuario);
        if (!$actual) {
            throw new \Exception("Usuario no encontrado.");
        }

        $idPersona = (int) $actual['persona_id'];

        $apellidos = trim($datos['apellidos'] ?? '');
        $nombres   = trim($datos['nombres'] ?? '');

        // Separar primer y segundo apellido/nombre si ingresan ambos en el campo
        $partesAp = preg_split('/\s+/', $apellidos, 2);
        $primerAp  = $partesAp[0] ?? '';
        $segundoAp = $partesAp[1] ?? '';

        $partesNom = preg_split('/\s+/', $nombres, 2);
        $primerNom  = $partesNom[0] ?? '';
        $segundoNom = $partesNom[1] ?? '';

        $nombreCompleto = trim($apellidos . ' ' . $nombres);
        $nombreCorto    = trim($primerAp . ' ' . $primerNom);
        $genero         = ($datos['genero'] === 'F' || $datos['genero'] === 'Femenino') ? 'Femenino' : 'Masculino';

        $this->beginTransaction();
        try {
            $this->query(
                "UPDATE sw_persona 
                    SET titulo = ?,
                        descripcion_titulo = ?,
                        primer_apellido = ?,
                        segundo_apellido = ?,
                        primer_nombre = ?,
                        segundo_nombre = ?,
                        nombre_corto = ?,
                        nombre_completo = ?,
                        genero = ?
                  WHERE id_persona = ?",
                [
                    trim($datos['titulo'] ?? ''),
                    trim($datos['descripcion_titulo'] ?? ''),
                    $primerAp,
                    $segundoAp,
                    $primerNom,
                    $segundoNom,
                    $nombreCorto,
                    $nombreCompleto,
                    $genero,
                    $idPersona
                ],
                'sssssssssi'
            );

            if ($nuevaFoto !== null) {
                $this->query(
                    "UPDATE sw_usuario SET us_email = ?, us_foto = ? WHERE id_usuario = ?",
                    [trim($datos['email'] ?? ''), $nuevaFoto, $idUsuario],
                    'ssi'
                );
                $_SESSION['us_avatar'] = $nuevaFoto;
            } else {
                $this->query(
                    "UPDATE sw_usuario SET us_email = ? WHERE id_usuario = ?",
                    [trim($datos['email'] ?? ''), $idUsuario],
                    'si'
                );
            }

            $this->commit();
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Valida la contraseña actual y actualiza la nueva contraseña.
     */
    public function actualizarClave(int $idUsuario, string $claveActual, string $claveNueva): void
    {
        $actual = $this->obtenerPerfilCompleto($idUsuario);
        if (!$actual) {
            throw new \Exception("Usuario no encontrado.");
        }

        $hashGuardado = $actual['us_password'] ?? '';
        $coincide = false;

        // Soportar tanto password_hash() moderno como el encrypter legacy si aún existe
        if (password_verify($claveActual, $hashGuardado)) {
            $coincide = true;
        } elseif (class_exists('\encrypter') && \encrypter::decrypt($hashGuardado) === $claveActual) {
            $coincide = true;
        } elseif (file_exists(dirname(__DIR__, 2) . '/legacy/scripts/clases/class.encrypter.php')) {
            require_once dirname(__DIR__, 2) . '/legacy/scripts/clases/class.encrypter.php';
            if (\encrypter::decrypt($hashGuardado) === $claveActual) {
                $coincide = true;
            }
        }

        if (!$coincide) {
            throw new \Exception("La clave actual ingresada no coincide con la registrada en el sistema.");
        }

        // Guardar con password_hash o encrypter según el formato que use tu login
        $nuevoValorClave = str_starts_with($hashGuardado, '$2y$')
            ? password_hash($claveNueva, PASSWORD_BCRYPT)
            : (class_exists('\encrypter') ? \encrypter::encrypt($claveNueva) : password_hash($claveNueva, PASSWORD_BCRYPT));

        $this->query(
            "UPDATE sw_usuario SET us_password = ? WHERE id_usuario = ?",
            [$nuevoValorClave, $idUsuario],
            'si'
        );
    }
}
