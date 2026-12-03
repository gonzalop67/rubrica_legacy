<?php
require_once __DIR__ . "/../scripts/clases/class.mysql.php";
$db = new MySQL();

$id_estudiante        = (int) ($_POST["id_estudiante"] ?? 0);
$id_paralelo          = (int) ($_POST["id_paralelo"] ?? 0);
$id_aporte_evaluacion = (int) ($_POST["id_aporte_evaluacion"] ?? 0);
$calificacion         = (float) ($_POST["calificacion"] ?? 0);

function existeCalificacionProyecto($db, $id_estudiante, $id_paralelo, $id_aporte_evaluacion)
{
    $consulta = $db->consulta("SELECT 1 FROM sw_notas_proyectos WHERE id_estudiante = $id_estudiante AND id_paralelo = $id_paralelo AND id_aporte_evaluacion = $id_aporte_evaluacion");
    return $db->num_rows($consulta) > 0;
}

function existeNotaProyectoDocente($db, $id_estudiante, $id_paralelo, $id_rubrica_evaluacion, $id_asignatura)
{
    $consulta = $db->consulta("SELECT 1 FROM sw_rubrica_estudiante WHERE id_estudiante = $id_estudiante AND id_paralelo = $id_paralelo AND id_asignatura = $id_asignatura AND id_rubrica_personalizada = $id_rubrica_evaluacion");
    return $db->num_rows($consulta) > 0;
}

$mensaje = "";

$qry = "SELECT id_rubrica_evaluacion FROM sw_rubrica_evaluacion  
        WHERE id_aporte_evaluacion = $id_aporte_evaluacion LIMIT 1";
$consulta = $db->consulta($qry);
$objRubrica = $db->fetch_object($consulta);
$id_rubrica_evaluacion = $objRubrica ? (int)$objRubrica->id_rubrica_evaluacion : 0;

// Obtener id_curso del paralelo
$qry = "SELECT id_curso FROM sw_paralelo WHERE id_paralelo = $id_paralelo LIMIT 1";
$consulta = $db->consulta($qry);
$objParalelo = $db->fetch_object($consulta);
$id_curso = $objParalelo ? (int)$objParalelo->id_curso : 0;

if (!existeCalificacionProyecto($db, $id_estudiante, $id_paralelo, $id_aporte_evaluacion)) {
    if ($calificacion > 0) {
        $qry = "INSERT INTO sw_notas_proyectos SET 
            id_estudiante = $id_estudiante, 
            id_paralelo = $id_paralelo, 
            id_aporte_evaluacion = $id_aporte_evaluacion, 
            calificacion = $calificacion";

        try {
            $db->consulta($qry);

            $qry = "SELECT id_asignatura FROM sw_asignatura_curso WHERE id_curso = $id_curso";
            $consulta = $db->consulta($qry);

            while ($asignatura = $db->fetch_object($consulta)) {
                $id_asignatura = (int)$asignatura->id_asignatura;

                if (!existeNotaProyectoDocente($db, $id_estudiante, $id_paralelo, $id_rubrica_evaluacion, $id_asignatura)) {
                    $qry = "INSERT INTO sw_rubrica_estudiante SET 
                            id_estudiante = $id_estudiante, 
                            id_paralelo = $id_paralelo, 
                            id_asignatura = $id_asignatura, 
                            id_rubrica_personalizada = $id_rubrica_evaluacion, 
                            re_calificacion = $calificacion";
                    $db->consulta($qry);
                } else {
                    $qry = "UPDATE sw_rubrica_estudiante SET 
                            re_calificacion = $calificacion 
                            WHERE id_estudiante = $id_estudiante  
                            AND id_paralelo = $id_paralelo  
                            AND id_asignatura = $id_asignatura  
                            AND id_rubrica_personalizada = $id_rubrica_evaluacion";
                    $db->consulta($qry);
                }
            }

            $mensaje = "Nota de Proyecto insertada exitosamente.";
        } catch (Exception $e) {
            $mensaje = $e->getMessage();
        }
    }
} else {
    if ($calificacion > 0) {
        $qry = "UPDATE sw_notas_proyectos SET  
            calificacion = $calificacion 
            WHERE id_estudiante = $id_estudiante  
            AND id_paralelo = $id_paralelo 
            AND id_aporte_evaluacion = $id_aporte_evaluacion";

        try {
            $db->consulta($qry);

            $qry = "SELECT id_asignatura FROM sw_asignatura_curso WHERE id_curso = $id_curso";
            $consulta = $db->consulta($qry);

            while ($asignatura = $db->fetch_object($consulta)) {
                $id_asignatura = (int)$asignatura->id_asignatura;

                if (!existeNotaProyectoDocente($db, $id_estudiante, $id_paralelo, $id_rubrica_evaluacion, $id_asignatura)) {
                    $qry = "INSERT INTO sw_rubrica_estudiante SET 
                            id_estudiante = $id_estudiante, 
                            id_paralelo = $id_paralelo, 
                            id_asignatura = $id_asignatura, 
                            id_rubrica_personalizada = $id_rubrica_evaluacion, 
                            re_calificacion = $calificacion";
                    $db->consulta($qry);
                } else {
                    $qry = "UPDATE sw_rubrica_estudiante SET 
                            re_calificacion = $calificacion 
                            WHERE id_estudiante = $id_estudiante  
                            AND id_paralelo = $id_paralelo  
                            AND id_asignatura = $id_asignatura  
                            AND id_rubrica_personalizada = $id_rubrica_evaluacion";
                    $db->consulta($qry);
                }
            }

            $mensaje = "Nota de Proyecto actualizada exitosamente.";
        } catch (Exception $e) {
            $mensaje = $e->getMessage();
        }
    } else {
        $qry = "DELETE FROM sw_notas_proyectos 
            WHERE id_estudiante = $id_estudiante  
            AND id_paralelo = $id_paralelo 
            AND id_aporte_evaluacion = $id_aporte_evaluacion";

        try {
            $db->consulta($qry);

            $qry = "SELECT id_asignatura FROM sw_asignatura_curso WHERE id_curso = $id_curso";
            $consulta = $db->consulta($qry);

            while ($asignatura = $db->fetch_object($consulta)) {
                $id_asignatura = (int)$asignatura->id_asignatura;

                $qry = "DELETE FROM sw_rubrica_estudiante 
                    WHERE id_estudiante = $id_estudiante  
                    AND id_paralelo = $id_paralelo  
                    AND id_asignatura = $id_asignatura  
                    AND id_rubrica_personalizada = $id_rubrica_evaluacion";
                $db->consulta($qry);
            }

            $mensaje = "Nota de Proyecto eliminada exitosamente.";
        } catch (Exception $e) {
            $mensaje = $e->getMessage();
        }
    }
}

echo $mensaje;
