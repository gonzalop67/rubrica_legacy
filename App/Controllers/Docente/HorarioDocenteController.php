<?php

namespace App\Controllers\Docente;

use App\Controllers\Controller;
use App\Models\Docente\HorarioDocenteModel;

class HorarioDocenteController extends Controller
{
    public function index()
    {
        $title    = $_SESSION['titulo_pagina'] ?? 'Horarios de Clase';
        $model    = new HorarioDocenteModel();
        $horarios = $model->obtenerHorariosVigentes();

        return $this->view('docente.horario.index', compact(
            'title',
            'horarios'
        ));
    }

    public function listarHorarioClases()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idUsuario     = (int) ($_SESSION['id_usuario'] ?? 0);
        $tituloHorario = trim((string) ($_POST['ho_titulo'] ?? ''));

        if ($idUsuario <= 0 || $tituloHorario === '') {
            http_response_code(422);
            echo json_encode(['ok' => false, 'mensaje' => 'Seleccione un horario vigente.']);
            exit;
        }

        $model  = new HorarioDocenteModel();
        $matriz = $model->obtenerMatrizHorarioUnificado($idUsuario, $tituloHorario);

        echo json_encode([
            'ok'      => true,
            'dias'    => $matriz['dias'],
            'bloques' => $matriz['bloques'],
        ]);
        exit;
    }
}
