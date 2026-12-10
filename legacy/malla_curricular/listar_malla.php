<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

require_once __DIR__ . "/../scripts/clases/class.mysql.php";
require_once __DIR__ . "/../scripts/clases/class.mallas.php";

$malla = new mallas();
$malla->id_curso = (int) ($_POST["id_curso"] ?? 0);
$malla->id_periodo_lectivo = (int) ($_SESSION["id_periodo_lectivo"] ?? 0);

echo $malla->listarMalla();
