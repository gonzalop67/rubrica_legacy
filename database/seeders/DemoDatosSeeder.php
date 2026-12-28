<?php

class DemoDatosSeeder
{
    public function run(mysqli $mysqli): void
    {
        $mysqli->begin_transaction();

        try {
            echo "    [1/6] Verificando catálogos base (oferta, subnivel, curso, jornada, docente)...\n";

            // 1. Limpiar demo anterior (incluyendo oferta y subnivel demo)
            $this->limpiarDemoAnterior($mysqli);

            // 2. Crear Oferta Educativa y Subnivel propios para la Demo
            require_once __DIR__ . '/OfertaEducativaDemoSeeder.php';
            require_once __DIR__ . '/SubnivelEducacionDemoSeeder.php';

            $ofertaId   = (new OfertaEducativaDemoSeeder())->run($mysqli);
            $subnivelId = (new SubnivelEducacionDemoSeeder())->run($mysqli);

            // Obtener estado y configuración de comportamiento de un período activo real
            $plReal    = $mysqli->query("SELECT id_periodo_estado, quien_inserta_comp_id FROM sw_periodo_lectivo WHERE pe_estado = 'A' LIMIT 1")->fetch_assoc();
            $estadoId  = (int) ($plReal['id_periodo_estado'] ?? 1);
            $quienComp = (int) ($plReal['quien_inserta_comp_id'] ?? 1);
            $jornadaId = (int) ($mysqli->query("SELECT id_jornada FROM sw_jornada LIMIT 1")->fetch_assoc()['id_jornada'] ?? 1);

            // Buscar un usuario docente activo (o el primer usuario disponible)
            $resDocente = $mysqli->query(
                "SELECT u.id_usuario 
                   FROM sw_usuario u
             INNER JOIN sw_usuario_perfil up ON up.id_usuario = u.id_usuario
             INNER JOIN sw_perfil p ON p.id_perfil = up.id_perfil
                  WHERE p.pe_nombre LIKE '%Docente%'
                  LIMIT 1"
            );
            $idDocente = (int) ($resDocente->fetch_assoc()['id_usuario'] ?? 0);
            if ($idDocente === 0) {
                $idDocente = (int) ($mysqli->query("SELECT id_usuario FROM sw_usuario LIMIT 1")->fetch_assoc()['id_usuario'] ?? 1);
            }

            // Buscar hasta 2 cursos existentes
            $cursos = [];
            $resCursos = $mysqli->query("SELECT id_curso, cu_nombre FROM sw_curso ORDER BY cu_orden ASC LIMIT 2");
            while ($row = $resCursos->fetch_assoc()) {
                $cursos[] = $row;
            }
            if (empty($cursos)) {
                throw new \Exception("No existen cursos registrados en sw_curso.");
            }

            // Buscar hasta 3 asignaturas cuantitativas (id_tipo_asignatura = 1) y 1 cualitativa (!= 1)
            $asigCuantitativas = [];
            $resAsig1 = $mysqli->query("SELECT id_asignatura, as_nombre FROM sw_asignatura WHERE id_tipo_asignatura = 1 LIMIT 3");
            while ($row = $resAsig1->fetch_assoc()) {
                $asigCuantitativas[] = $row;
            }

            $asigCualitativa = $mysqli->query("SELECT id_asignatura, as_nombre FROM sw_asignatura WHERE id_tipo_asignatura != 1 LIMIT 1")->fetch_assoc();

            if (empty($asigCuantitativas)) {
                throw new \Exception("No existen asignaturas cuantitativas en sw_asignatura.");
            }

            // -----------------------------------------------------------------
            // 2. CREAR PERÍODO LECTIVO DEMO (Aislado de producción)
            // -----------------------------------------------------------------
            echo "    [2/6] Creando Período Lectivo 2026 - 2027 DEMO...\n";

            $stmtPl = $mysqli->prepare(
                "INSERT INTO sw_periodo_lectivo 
                 (oferta_educativa_id, subnivel_id, id_periodo_estado, pe_nombre, pe_anio_inicio, pe_anio_fin, pe_estado, pe_fecha_inicio, pe_fecha_fin, pe_nota_minima, pe_nota_maxima, pe_nota_aprobacion, quien_inserta_comp_id, pe_insumos_por_asignatura) 
                 VALUES (?, ?, ?, '2026 - 2027 DEMO', 2026, 2027, 'A', '2026-09-01', '2027-06-30', 0, 10, 7, ?, 1)"
            );
            $stmtPl->bind_param('iiii', $ofertaId, $subnivelId, $estadoId, $quienComp);

            $stmtPl->execute();
            $idPeriodoLectivo = $mysqli->insert_id;
            $stmtPl->close();

            // -----------------------------------------------------------------
            // 3. CREAR TRIMESTRES, PARCIALES, EXÁMENES Y SUPLETORIO
            // -----------------------------------------------------------------
            echo "    [3/6] Configurando Trimestres, Parciales y Supletorio...\n";

            $trimestresData = [
                ['nombre' => 'PRIMER TRIMESTRE',  'abrev' => '1TRIM', 'short' => '1er Trim', 'inicio' => '2026-09-01', 'fin' => '2026-12-15', 'orden' => 1],
                ['nombre' => 'SEGUNDO TRIMESTRE', 'abrev' => '2TRIM', 'short' => '2do Trim', 'inicio' => '2027-01-04', 'fin' => '2027-04-30', 'orden' => 2],
            ];

            $aportesParcialesIds = [];
            $aportesExamenIds    = [];

            foreach ($trimestresData as $t) {
                $stmtPe = $mysqli->prepare(
                    "INSERT INTO sw_periodo_evaluacion 
                     (id_periodo_lectivo, id_tipo_periodo, pe_nombre, pe_abreviatura, pe_shortname, pe_principal, pe_ponderacion, pe_fecha_inicio, pe_fecha_fin, pe_orden) 
                     VALUES (?, 1, ?, ?, ?, 1, 0.50, ?, ?, ?)"
                );
                $stmtPe->bind_param('isssssi', $idPeriodoLectivo, $t['nombre'], $t['abrev'], $t['short'], $t['inicio'], $t['fin'], $t['orden']);
                $stmtPe->execute();
                $idPe = $mysqli->insert_id;
                $stmtPe->close();

                // Parcial 1 (70%) + Examen Trimestral (30%)
                $stmtAp1 = $mysqli->prepare(
                    "INSERT INTO sw_aporte_evaluacion 
                     (id_periodo_evaluacion, id_tipo_aporte, ap_nombre, ap_descripcion, ap_abreviatura, ap_tipo, ap_estado, ap_fecha_apertura, ap_fecha_cierre, ap_ponderacion, ap_orden) 
                     VALUES (?, 1, 'PARCIAL 1', 'Aportes formativos del trimestre', 'P1', 1, 'A', ?, ?, 0.7000, 1)"
                );
                $stmtAp1->bind_param('iss', $idPe, $t['inicio'], $t['fin']);
                $stmtAp1->execute();
                $aportesParcialesIds[] = $mysqli->insert_id;
                $stmtAp1->close();

                $stmtAp2 = $mysqli->prepare(
                    "INSERT INTO sw_aporte_evaluacion 
                     (id_periodo_evaluacion, id_tipo_aporte, ap_nombre, ap_descripcion, ap_abreviatura, ap_tipo, ap_estado, ap_fecha_apertura, ap_fecha_cierre, ap_ponderacion, ap_orden) 
                     VALUES (?, 2, 'EXAMEN TRIMESTRAL', 'Evaluación sumativa de fin de trimestre', 'EXA', 2, 'A', ?, ?, 0.3000, 2)"
                );
                $stmtAp2->bind_param('iss', $idPe, $t['inicio'], $t['fin']);
                $stmtAp2->execute();
                $idAporteExa = $mysqli->insert_id;
                $aportesExamenIds[] = $idAporteExa;
                $stmtAp2->close();

                // Rúbrica global del Examen Trimestral
                $mysqli->query(
                    "INSERT INTO sw_rubrica_evaluacion (id_aporte_evaluacion, id_tipo_asignatura, id_asignatura, id_paralelo, ru_nombre, ru_abreviatura, ru_ponderacion, ru_descripcion) 
                     VALUES ($idAporteExa, 1, NULL, NULL, 'EXAMEN TRIMESTRAL', 'EXA', 1, 'Nota del examen trimestral')"
                );
            }

            // Período Supletorio (id_tipo_periodo = 2, id_tipo_aporte = 3)
            $mysqli->query(
                "INSERT INTO sw_periodo_evaluacion (id_periodo_lectivo, id_tipo_periodo, pe_nombre, pe_abreviatura, pe_shortname, pe_principal, pe_ponderacion, pe_fecha_inicio, pe_fecha_fin, pe_orden) 
                 VALUES ($idPeriodoLectivo, 2, 'SUPLETORIO', 'SUP', 'Supletorio', 2, 0, '2027-07-01', '2027-07-15', 3)"
            );
            $idPeSup = $mysqli->insert_id;

            $mysqli->query(
                "INSERT INTO sw_aporte_evaluacion (id_periodo_evaluacion, id_tipo_aporte, ap_nombre, ap_descripcion, ap_abreviatura, ap_tipo, ap_estado, ap_fecha_apertura, ap_fecha_cierre, ap_ponderacion, ap_orden) 
                 VALUES ($idPeSup, 3, 'EXAMEN SUPLETORIO', 'Evaluación de recuperación', 'SUP', 3, 'A', '2027-07-01', '2027-07-15', 0, 1)"
            );
            $idApSup = $mysqli->insert_id;

            $mysqli->query(
                "INSERT INTO sw_rubrica_evaluacion (id_aporte_evaluacion, id_tipo_asignatura, id_asignatura, id_paralelo, ru_nombre, ru_abreviatura, ru_ponderacion, ru_descripcion) 
                 VALUES ($idApSup, 1, NULL, NULL, 'EXAMEN SUPLETORIO', 'SUP', 1, 'Nota examen supletorio')"
            );

            // -----------------------------------------------------------------
            // 4. PARALELOS, MALLA, RÚBRICAS POR PARALELO Y DISTRIBUTIVO DOCENTE
            // -----------------------------------------------------------------
            echo "    [4/6] Creando Paralelos, Malla Curricular, Insumos y Distributivo Docente...\n";

            $paralelosCreados = [];
            $rubricasPorParaleloAsig = []; // [id_paralelo][id_asignatura]['parciales' => [...], 'examenes' => [...]]

            // Obtener IDs de rúbricas globales de exámenes trimestrales
            $rubricasExamenGlobal = [];
            foreach ($aportesExamenIds as $idApEx) {
                $rEx = $mysqli->query("SELECT id_rubrica_evaluacion FROM sw_rubrica_evaluacion WHERE id_aporte_evaluacion = $idApEx LIMIT 1")->fetch_assoc();
                if ($rEx) $rubricasExamenGlobal[] = (int) $rEx['id_rubrica_evaluacion'];
            }

            foreach ($cursos as $idxCurso => $curso) {
                $idCurso = (int) $curso['id_curso'];
                $letraParalelo = ($idxCurso === 0) ? 'A' : 'B';

                $stmtPa = $mysqli->prepare(
                    "INSERT INTO sw_paralelo (id_periodo_lectivo, id_curso, id_jornada, pa_nombre, pa_orden) 
                     VALUES (?, ?, ?, ?, 1)"
                );
                $stmtPa->bind_param('iiis', $idPeriodoLectivo, $idCurso, $jornadaId, $letraParalelo);
                $stmtPa->execute();
                $idParalelo = $mysqli->insert_id;
                $stmtPa->close();

                $paralelosCreados[] = $idParalelo;

                // Abrir cierres de aportes para este paralelo
                $allAportes = array_merge($aportesParcialesIds, $aportesExamenIds, [$idApSup]);
                foreach ($allAportes as $idAp) {
                    $mysqli->query(
                        "INSERT INTO sw_aporte_paralelo_cierre (id_aporte_evaluacion, id_paralelo, ap_estado, ap_fecha_apertura, ap_fecha_cierre) 
                         VALUES ($idAp, $idParalelo, 'A', '2026-09-01', '2027-07-15')"
                    );
                }

                // Asociar asignaturas cuantitativas a la malla, crear 3 insumos por parcial y asignar al docente
                foreach ($asigCuantitativas as $asig) {
                    $idAsig = (int) $asig['id_asignatura'];

                    $mysqli->query(
                        "INSERT INTO sw_malla_curricular (id_periodo_lectivo, id_curso, id_paralelo, id_asignatura, ma_horas_presenciales, ma_horas_autonomas, ma_horas_tutorias, ma_subtotal) 
                         VALUES ($idPeriodoLectivo, $idCurso, 0, $idAsig, 2, 1, 0, 2)"
                    );
                    $idMalla = $mysqli->insert_id;

                    // Asignar al docente en sw_distributivo
                    $mysqli->query(
                        "INSERT INTO sw_distributivo (id_periodo_lectivo, id_malla_curricular, id_paralelo, id_asignatura, id_usuario) 
                         VALUES ($idPeriodoLectivo, $idMalla, $idParalelo, $idAsig, $idDocente)"
                    );

                    // Asociar en sw_asignatura_curso si la tabla existe
                    $mysqli->query(
                        "INSERT IGNORE INTO sw_asignatura_curso (id_periodo_lectivo, id_curso, id_asignatura, ac_orden) 
                         VALUES ($idPeriodoLectivo, $idCurso, $idAsig, 1)"
                    );

                    // Crear 3 insumos base por cada aporte parcial para este paralelo + asignatura
                    $insumosTemplate = [
                        ['TAREAS', 'TAR', 'Tareas y deberes'],
                        ['LECCIONES', 'LEC', 'Lecciones escritas u orales'],
                        ['TRABAJOS', 'TRA', 'Trabajos en clase']
                    ];

                    $rubricasPorParaleloAsig[$idParalelo][$idAsig] = [
                        'tipo'      => 1,
                        'parciales' => [],
                        'examenes'  => $rubricasExamenGlobal
                    ];

                    foreach ($aportesParcialesIds as $idApParcial) {
                        foreach ($insumosTemplate as $ins) {
                            $mysqli->query(
                                "INSERT INTO sw_rubrica_evaluacion (id_aporte_evaluacion, id_tipo_asignatura, id_asignatura, id_paralelo, ru_nombre, ru_abreviatura, ru_ponderacion, ru_descripcion) 
                                 VALUES ($idApParcial, 1, $idAsig, $idParalelo, '{$ins[0]}', '{$ins[1]}', 0.3333, '{$ins[2]}')"
                            );
                            $rubricasPorParaleloAsig[$idParalelo][$idAsig]['parciales'][] = $mysqli->insert_id;
                        }
                    }
                }

                // Si existe asignatura cualitativa, también agregarla al distributivo y crear sus insumos cualitativos
                if ($asigCualitativa) {
                    $idAsigCual = (int) $asigCualitativa['id_asignatura'];
                    $mysqli->query(
                        "INSERT INTO sw_malla_curricular (id_periodo_lectivo, id_curso, id_paralelo, id_asignatura, ma_horas_presenciales, ma_horas_autonomas, ma_horas_tutorias, ma_subtotal) 
                         VALUES ($idPeriodoLectivo, $idCurso, 0, $idAsigCual, 1, 1, 0, 1)"
                    );
                    $idMallaCual = $mysqli->insert_id;

                    $mysqli->query(
                        "INSERT INTO sw_distributivo (id_periodo_lectivo, id_malla_curricular, id_paralelo, id_asignatura, id_usuario) 
                         VALUES ($idPeriodoLectivo, $idMallaCual, $idParalelo, $idAsigCual, $idDocente)"
                    );

                    $rubricasPorParaleloAsig[$idParalelo][$idAsigCual] = [
                        'tipo'    => 2,
                        'aportes' => [] // [id_aporte => [id_rubrica1, id_rubrica2]]
                    ];

                    foreach ($aportesParcialesIds as $idApParcial) {
                        // Verificar si ya existen rúbricas cualitativas globales para este aporte
                        $resRubCual = $mysqli->query("SELECT id_rubrica_evaluacion FROM sw_rubrica_evaluacion WHERE id_aporte_evaluacion = $idApParcial AND id_tipo_asignatura != 1");
                        if ($resRubCual->num_rows === 0) {
                            $mysqli->query(
                                "INSERT INTO sw_rubrica_evaluacion (id_aporte_evaluacion, id_tipo_asignatura, ru_nombre, ru_abreviatura, ru_ponderacion, ru_descripcion) 
                                 VALUES ($idApParcial, 2, 'DESTREZA 1', 'DES1', 0.50, 'Indicador de evaluación 1'),
                                        ($idApParcial, 2, 'DESTREZA 2', 'DES2', 0.50, 'Indicador de evaluación 2')"
                            );
                            $resRubCual = $mysqli->query("SELECT id_rubrica_evaluacion FROM sw_rubrica_evaluacion WHERE id_aporte_evaluacion = $idApParcial AND id_tipo_asignatura != 1");
                        }
                        while ($rc = $resRubCual->fetch_assoc()) {
                            $rubricasPorParaleloAsig[$idParalelo][$idAsigCual]['aportes'][$idApParcial][] = (int) $rc['id_rubrica_evaluacion'];
                        }
                    }
                }
            }

            // -----------------------------------------------------------------
            // 5. CREAR 15 ESTUDIANTES POR PARALELO Y MATRICULARLOS
            // -----------------------------------------------------------------
            echo "    [5/6] Generando Estudiantes ficticios y Matrículas...\n";

            $nombresH = ['Juan Carlos', 'Luis Alberto', 'Carlos Andrés', 'Diego Fernando', 'José Miguel', 'Pedro Pablo', 'Kevin Alexander', 'Mateo Sebastián'];
            $nombresM = ['María Fernanda', 'Ana Sofía', 'Valeria Nicol', 'Camila Alejandra', 'Gabriela Estefanía', 'Daniela Beatriz', 'Nicole Andrea'];
            $apellidosPool = ['Pérez Gómez', 'Rodríguez López', 'Zambrano Vera', 'Cedeño Intriago', 'Mendoza Alcívar', 'Vargas Castro', 'Morales Silva', 'Torres Ortiz', 'Rojas Herrera', 'Chávez Paredes', 'Salazar Núñez', 'Espinoza León', 'Benítez Molina', 'Guerrero Ruiz', 'Paredes Soto'];

            $nroMatricula = 1001;
            $estudiantesPorParalelo = [];

            foreach ($paralelosCreados as $idParalelo) {
                $estudiantesPorParalelo[$idParalelo] = [];

                for ($i = 0; $i < 15; $i++) {
                    $esMujer  = ($i % 2 === 1);
                    $generoId = $esMujer ? 2 : 1;
                    $nombre   = $esMujer ? $nombresM[$i % count($nombresM)] : $nombresH[$i % count($nombresH)];
                    $apellido = $apellidosPool[($i + $idParalelo) % count($apellidosPool)];
                    $completo = $apellido . ' ' . $nombre;
                    $cedula   = $this->generarCedulaEcuatorianaValida();
                    $email    = 'demo.' . strtolower(str_replace(' ', '', explode(' ', $nombre)[0])) . $nroMatricula . '@colegiodemo.edu.ec';
                    $fecNac   = random_int(2008, 2010) . '-' . str_pad((string) random_int(1, 12), 2, '0', STR_PAD_LEFT) . '-15';

                    $stmtEst = $mysqli->prepare(
                        "INSERT INTO sw_estudiante 
                         (id_tipo_documento, id_def_genero, id_def_nacionalidad, es_apellidos, es_nombres, es_nombre_completo, es_cedula, es_email, es_sector, es_direccion, es_telefono, es_fec_nacim) 
                         VALUES (1, ?, 1, ?, ?, ?, ?, ?, 'Norte', 'Av. Amazonas y Naciones Unidas', '0991234567', ?)"
                    );
                    $stmtEst->bind_param('issssss', $generoId, $apellido, $nombre, $completo, $cedula, $email, $fecNac);
                    $stmtEst->execute();
                    $idEstudiante = $mysqli->insert_id;
                    $stmtEst->close();

                    $stmtMat = $mysqli->prepare(
                        "INSERT INTO sw_estudiante_periodo_lectivo 
                         (id_estudiante, id_periodo_lectivo, id_paralelo, es_estado, es_retirado, nro_matricula, activo) 
                         VALUES (?, ?, ?, 'N', 'N', ?, 1)"
                    );
                    $stmtMat->bind_param('iiii', $idEstudiante, $idPeriodoLectivo, $idParalelo, $nroMatricula);
                    $stmtMat->execute();
                    $stmtMat->close();

                    $estudiantesPorParalelo[$idParalelo][] = $idEstudiante;
                    $nroMatricula++;
                }
            }

            // -----------------------------------------------------------------
            // 6. GENERAR CALIFICACIONES REALISTAS (CUANTITATIVAS Y CUALITATIVAS)
            // -----------------------------------------------------------------
            echo "    [6/6] Poblando Calificaciones de prueba en la sábana...\n";

            $letrasCualitativas = ['A+', 'A-', 'B+', 'B-', 'C+'];
            $hoy = date('Y-m-d');

            foreach ($estudiantesPorParalelo as $idParalelo => $listaEstudiantes) {
                foreach ($listaEstudiantes as $idxEst => $idEstudiante) {
                    // Definir perfil académico del estudiante para variedad en los reportes
                    // 0..10: Aprobados (7.50 - 9.90) | 11..13: Supletorio (5.20 - 6.75) | 14: Bajo rendimiento (3.80 - 4.80)
                    if ($idxEst <= 10) {
                        $minNota = 750;
                        $maxNota = 990;
                    } elseif ($idxEst <= 13) {
                        $minNota = 520;
                        $maxNota = 675;
                    } else {
                        $minNota = 380;
                        $maxNota = 480;
                    }

                    foreach ($rubricasPorParaleloAsig[$idParalelo] as $idAsig => $infoRubricas) {
                        if ($infoRubricas['tipo'] === 1) {
                            $todasRubricas = array_merge($infoRubricas['parciales'], $infoRubricas['examenes']);
                            foreach ($todasRubricas as $idRubrica) {
                                $nota = number_format(random_int($minNota, $maxNota) / 100, 2, '.', '');
                                $mysqli->query(
                                    "INSERT INTO sw_rubrica_estudiante (id_estudiante, id_paralelo, id_asignatura, id_rubrica_personalizada, re_calificacion, fecha_registro) 
                                     VALUES ($idEstudiante, $idParalelo, $idAsig, $idRubrica, $nota, '$hoy')"
                                );
                            }
                        } else {
                            // Asignatura cualitativa
                            foreach ($infoRubricas['aportes'] as $idAp => $rubsCual) {
                                foreach ($rubsCual as $idRubCual) {
                                    $letra = $letrasCualitativas[array_rand($letrasCualitativas)];
                                    $mysqli->query(
                                        "INSERT INTO sw_rubrica_cualitativa (id_paralelo, id_estudiante, id_aporte_evaluacion, id_rubrica_personalizada, id_asignatura, rc_calificacion) 
                                         VALUES ($idParalelo, $idEstudiante, $idAp, $idRubCual, $idAsig, '$letra')"
                                    );
                                }
                            }
                        }
                    }
                }
            }

            $mysqli->commit();
            echo "\e[32m    ✅ DEMO creada: Año Lectivo '2026 - 2027 DEMO' (ID: {$idPeriodoLectivo}) con " . count($paralelosCreados) . " paralelos y 30 estudiantes.\e[0m\n";
        } catch (\Throwable $e) {
            $mysqli->rollback();
            throw $e;
        }
    }

    /**
     * Limpia únicamente los datos del período lectivo '2026 - 2027 DEMO' sin tocar registros reales.
     */
    public function limpiarDemoAnterior(mysqli $mysqli): void
    {
        $res = $mysqli->query("SELECT id_periodo_lectivo FROM sw_periodo_lectivo WHERE pe_nombre = '2026 - 2027 DEMO'");
        while ($row = $res->fetch_assoc()) {
            $idPl = (int) $row['id_periodo_lectivo'];

            // 1. Obtener paralelos del período demo
            $paralelos = [];
            $rPa = $mysqli->query("SELECT id_paralelo FROM sw_paralelo WHERE id_periodo_lectivo = $idPl");
            while ($p = $rPa->fetch_assoc()) {
                $paralelos[] = (int) $p['id_paralelo'];
            }

            if (!empty($paralelos)) {
                $inPa = implode(',', $paralelos);
                $mysqli->query("DELETE FROM sw_rubrica_estudiante WHERE id_paralelo IN ($inPa)");
                $mysqli->query("DELETE FROM sw_rubrica_cualitativa WHERE id_paralelo IN ($inPa)");
                $mysqli->query("DELETE FROM sw_aporte_paralelo_cierre WHERE id_paralelo IN ($inPa)");
            }

            // 2. Guardar IDs de estudiantes creados exclusivamente para la demo
            $estudiantesDemoIds = [];
            $rEst = $mysqli->query(
                "SELECT e.id_estudiante 
                   FROM sw_estudiante e 
             INNER JOIN sw_estudiante_periodo_lectivo ep ON ep.id_estudiante = e.id_estudiante 
                  WHERE ep.id_periodo_lectivo = $idPl 
                    AND e.es_email LIKE '%@colegiodemo.edu.ec'"
            );
            while ($e = $rEst->fetch_assoc()) {
                $estudiantesDemoIds[] = (int) $e['id_estudiante'];
            }

            // 3. Eliminar PRIMERO la tabla hija (matrículas) y luego la padre (estudiantes)
            $mysqli->query("DELETE FROM sw_estudiante_periodo_lectivo WHERE id_periodo_lectivo = $idPl");

            if (!empty($estudiantesDemoIds)) {
                $inEst = implode(',', $estudiantesDemoIds);
                $mysqli->query("DELETE FROM sw_estudiante WHERE id_estudiante IN ($inEst)");
            }

            // 4. Eliminar distributivo, malla, asignaturas por curso y paralelos
            $mysqli->query("DELETE FROM sw_distributivo WHERE id_periodo_lectivo = $idPl");
            $mysqli->query("DELETE FROM sw_asignatura_curso WHERE id_periodo_lectivo = $idPl");
            $mysqli->query("DELETE FROM sw_malla_curricular WHERE id_periodo_lectivo = $idPl");
            $mysqli->query("DELETE FROM sw_paralelo WHERE id_periodo_lectivo = $idPl");

            // 5. Eliminar rúbricas, aportes y períodos de evaluación del período demo
            $mysqli->query("DELETE r FROM sw_rubrica_evaluacion r INNER JOIN sw_aporte_evaluacion a ON a.id_aporte_evaluacion = r.id_aporte_evaluacion INNER JOIN sw_periodo_evaluacion p ON p.id_periodo_evaluacion = a.id_periodo_evaluacion WHERE p.id_periodo_lectivo = $idPl");
            $mysqli->query("DELETE a FROM sw_aporte_evaluacion a INNER JOIN sw_periodo_evaluacion p ON p.id_periodo_evaluacion = a.id_periodo_evaluacion WHERE p.id_periodo_lectivo = $idPl");
            $mysqli->query("DELETE FROM sw_periodo_evaluacion WHERE id_periodo_lectivo = $idPl");
            $mysqli->query("DELETE FROM sw_periodo_lectivo WHERE id_periodo_lectivo = $idPl");
        }

        // 6. Limpiar catálogos demo fuera del bucle por si quedaron huérfanos
        $mysqli->query("DELETE FROM sw_sub_nivel_educacion WHERE slug = 'subnivel-bachillerato-demo'");
        $mysqli->query("DELETE FROM sw_ofertas_educativas WHERE slug = 'oferta-educativa-demo'");
    }

    /**
     * Genera una cédula ecuatoriana válida (módulo 10) para pasar validaciones estrictas.
     */
    private function generarCedulaEcuatorianaValida(): string
    {
        $provincia = str_pad((string) random_int(1, 24), 2, '0', STR_PAD_LEFT);
        $tercerDigito = (string) random_int(0, 5);
        $secuencial = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $base = $provincia . $tercerDigito . $secuencial;

        $coeficientes = [2, 1, 2, 1, 2, 1, 2, 1, 2];
        $suma = 0;
        for ($i = 0; $i < 9; $i++) {
            $val = ((int) $base[$i]) * $coeficientes[$i];
            if ($val >= 10) $val -= 9;
            $suma += $val;
        }

        $residuo = $suma % 10;
        $verificador = ($residuo === 0) ? 0 : (10 - $residuo);

        return $base . $verificador;
    }
}
