<?php
	require_once("../scripts/clases/class.mysql.php");
	require_once("../scripts/clases/class.combos.php");
	session_start();
	$asignaturas = new selects();
	$id_paralelo = $_POST["id_paralelo"];
	$asignaturas->id_periodo_lectivo = $_SESSION["id_periodo_lectivo"]; 
	echo $asignaturas->cargarAsignaturasSupletorio($id_paralelo);
?>