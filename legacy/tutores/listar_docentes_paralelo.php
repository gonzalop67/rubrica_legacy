<?php
require_once '../scripts/clases/class.mysql.php';

$id_paralelo = $_POST["id_paralelo"];

$db = new MySQL();
$consulta = $db->consulta("SELECT cu.id_curso FROM sw_curso cu, sw_paralelo pa WHERE cu.id_curso = pa.id_curso AND pa.id_paralelo = $id_paralelo");
$resultado = $db->fetch_object($consulta);
$id_curso =  $resultado->id_curso;
$docentes = $db->consulta("SELECT pe.titulo AS us_titulo, 
                                  CONCAT_WS(' ', pe.primer_apellido, pe.segundo_apellido) AS us_apellidos, 
                                  CONCAT_WS(' ', pe.primer_nombre, pe.segundo_nombre) AS us_nombres, 
                                  pe.nombre_completo,
                                  a.as_nombre 
                             FROM sw_distributivo di
                       INNER JOIN sw_malla_curricular ma ON ma.id_malla_curricular = di.id_malla_curricular
                       INNER JOIN sw_usuario u ON u.id_usuario = di.id_usuario
                       INNER JOIN sw_persona pe ON pe.id_persona = u.persona_id
                       INNER JOIN sw_asignatura a ON a.id_asignatura = di.id_asignatura
                            WHERE ma.id_curso = $id_curso 
                              AND di.id_paralelo = $id_paralelo
                         ORDER BY a.as_nombre ASC");
$num_total_docentes = $db->num_rows($docentes);
$cadena = "";
if ($num_total_docentes > 0) {
    $contador = 1;
    while ($docente = $db->fetch_object($docentes)) {
        $asignatura = $docente->as_nombre;
        $profesor = $docente->us_titulo . " " . $docente->us_apellidos . " " . $docente->us_nombres;
        $cadena .= "<tr>\n";
        $cadena .= "<td>$contador</td>\n";
        $cadena .= "<td>$asignatura</td>\n";
        $cadena .= "<td>$profesor</td>\n";
        $cadena .= "</tr>\n";
        $contador++;
    }
} else {
    $cadena .= "<tr>\n";
    $cadena .= "<td colspan='3' align='center'>No se han asociado Docentes a este Paralelo...</td>\n";
    $cadena .= "</tr>\n";
}
echo $cadena;
