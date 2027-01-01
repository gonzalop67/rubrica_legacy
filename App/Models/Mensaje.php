<?php

namespace App\Models;

class Mensaje extends Model
{
    protected string $table = 'sw_mensajes';
    protected string $primaryKey = 'id';
    protected bool $useSoftDeletes = false;

    protected array $fillable = [
        'mensaje_id',
        'emisor_id',
        'receptor_id',
        'nombre_usuario',
        'perfil_emisor',
        'mensaje',
        'leido',
        'fecha'
    ];

    /**
     * Obtiene la lista de usuarios activos (excepto el usuario actual) para el selector de destinatarios.
     */
    public function obtenerDestinatarios(int $idUsuarioActual): array
    {
        $sql = "SELECT DISTINCT u.id_usuario,
                       pe.nombre_completo,
                       GROUP_CONCAT(DISTINCT p.pe_nombre ORDER BY p.pe_nombre SEPARATOR ', ') AS perfiles
                  FROM sw_usuario u
            INNER JOIN sw_persona pe ON pe.id_persona = u.persona_id
             LEFT JOIN sw_usuario_perfil up ON up.id_usuario = u.id_usuario
             LEFT JOIN sw_perfil p ON p.id_perfil = up.id_perfil
                 WHERE u.id_usuario != ?
                   AND u.us_activo = 1
                   AND u.deleted_at IS NULL
              GROUP BY u.id_usuario, pe.nombre_completo
              ORDER BY pe.nombre_completo ASC";

        return $this->query($sql, [$idUsuarioActual], 'i')->get();
    }

    /**
     * Obtiene la conversación entre dos usuarios y marca como leídos los mensajes recibidos.
     */
    public function obtenerConversacion(int $emisorId, int $receptorId): array
    {
        // 1. Marcar como leídos los mensajes que el otro usuario nos envió
        $this->query(
            "UPDATE sw_mensajes 
                SET leido = 1 
              WHERE emisor_id = ? 
                AND receptor_id = ? 
                AND leido = 0",
            [$receptorId, $emisorId],
            'ii'
        );

        // 2. Recuperar los últimos 100 mensajes de la conversación en orden cronológico
        $sql = "SELECT m.id,
                       m.emisor_id,
                       m.receptor_id,
                       m.nombre_usuario,
                       m.perfil_emisor,
                       m.mensaje,
                       m.leido,
                       m.fecha,
                       COALESCE(pe.nombre_completo, m.nombre_usuario) AS emisor_nombre,
                       COALESCE(NULLIF(u.us_foto, ''), 'default.png') AS emisor_foto
                  FROM sw_mensajes m
             LEFT JOIN sw_usuario u ON u.id_usuario = m.emisor_id
             LEFT JOIN sw_persona pe ON pe.id_persona = u.persona_id
                 WHERE (m.emisor_id = ? AND m.receptor_id = ?)
                    OR (m.emisor_id = ? AND m.receptor_id = ?)
              ORDER BY m.fecha ASC, m.id ASC
                 LIMIT 100";

        return $this->query($sql, [$emisorId, $receptorId, $receptorId, $emisorId], 'iiii')->get();
    }

    /**
     * Guarda un nuevo mensaje en la base de datos.
     */
    public function enviarMensaje(int $emisorId, int $receptorId, string $texto, string $nombreUsuario, string $perfilEmisor): array
    {
        return $this->create([
            'mensaje_id'     => null,
            'emisor_id'      => $emisorId,
            'receptor_id'    => $receptorId,
            'nombre_usuario' => mb_substr($nombreUsuario, 0, 50, 'UTF-8'),
            'perfil_emisor'  => mb_substr($perfilEmisor, 0, 64, 'UTF-8'),
            'mensaje'        => $texto,
            'leido'          => 0,
            'fecha'          => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Obtiene el total de mensajes recibidos y los últimos 5 para el dropdown de la barra superior.
     */
    public function obtenerResumenBarraSuperior(int $receptorId): array
    {
        $countRow = $this->query(
            "SELECT COUNT(*) AS total FROM sw_mensajes WHERE receptor_id = ?",
            [$receptorId],
            'i'
        )->first();

        $total = (int) ($countRow['total'] ?? 0);

        $sql = "SELECT m.emisor_id,
                       m.perfil_emisor,
                       m.fecha,
                       m.mensaje,
                       COALESCE(NULLIF(u.us_foto, ''), 'default.png') AS us_foto,
                       COALESCE(pe.nombre_completo, m.nombre_usuario) AS emisor_nombre
                  FROM sw_mensajes m
            INNER JOIN sw_usuario u ON u.id_usuario = m.emisor_id
             LEFT JOIN sw_persona pe ON pe.id_persona = u.persona_id
                 WHERE m.receptor_id = ?
              ORDER BY m.fecha DESC
                 LIMIT 5";

        $items = $this->query($sql, [$receptorId], 'i')->get();

        return [
            'total' => $total,
            'items' => $items
        ];
    }
}
