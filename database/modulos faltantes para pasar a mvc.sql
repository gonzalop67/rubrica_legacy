SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

/*
SELECT m.id_menu, p.pe_nombre AS perfil, m.mnu_texto, m.mnu_enlace FROM sw_menu m LEFT JOIN sw_menu_perfil mp ON mp.id_menu = m.id_menu LEFT JOIN sw_perfil p ON p.id_perfil = mp.id_perfil WHERE m.mnu_enlace IS NOT NULL AND m.mnu_enlace != '' AND m.mnu_enlace NOT LIKE '/%' ORDER BY p.pe_nombre, m.mnu_orden
*/


--INSERT INTO m VALUES(280, 'Autoridad', 'Autorizar', 'autorizar/index.php');
--INSERT INTO m VALUES(201, 'Autoridad', 'Malla Curricular', 'malla_curricular/index.php');
--INSERT INTO m VALUES(202, 'Autoridad', 'Distributivo', 'distributivo/index.php');
-- INSERT INTO m VALUES(264, NULL, 'Definir Horario', 'horario_def/index.php');
-- INSERT INTO m VALUES(130, 'Autoridad', 'Definir Horario Semanal', 'horarios/view_horario_tablero.php');
-- INSERT INTO m VALUES(195, 'Autoridad', 'Definir Inasistencias', 'inasistencias/index2.php');
-- INSERT INTO m VALUES(246, NULL, 'Parciales', 'calificaciones/reporte_parciales_autoridad.php');
-- INSERT INTO m VALUES(134, 'Autoridad', 'Sub Periodo', 'calificaciones/view_reporte_sub_periodo_autoridad.php');
-- INSERT INTO m VALUES(135, 'Autoridad', 'Periodo Lectivo', 'calificaciones/view_promedios_anuales_autoridad.php');
-- INSERT INTO m VALUES(247, NULL, 'Lista de docentes', 'autoridad/lista_docentes.php');
-- INSERT INTO m VALUES(215, 'Autoridad', 'Horarios de clase', 'autoridad/horario_clases.php');

INSERT INTO m VALUES(179, NULL, 'Parciales', 'calificaciones/reporte_parciales.php');
INSERT INTO m VALUES(180, NULL, 'Sub Periodos', 'calificaciones/procesar_promedios.php');


INSERT INTO m VALUES(268, NULL, 'Ingresar Asistencia', 'tutores/view_asistencia.php');
INSERT INTO m VALUES(239, NULL, 'Parciales', 'calificaciones/view_index.php');
INSERT INTO m VALUES(242, NULL, 'Períodos de Evaluación', 'periodos_evaluacion/view_index.php');
INSERT INTO m VALUES(257, NULL, 'Preguntas', 'preguntas/index.php');
INSERT INTO m VALUES(251, NULL, 'Promoción Automática', 'promocion_automatica/index.php');
INSERT INTO m VALUES(243, NULL, 'Aportes de Evaluación', 'aportes_evaluacion/index2.php');
INSERT INTO m VALUES(181, NULL, 'Periodos', 'calificaciones/promedios_anuales.php');
INSERT INTO m VALUES(258, NULL, 'Vista Preliminar', 'cuestionarios/preliminar.php');
INSERT INTO m VALUES(252, NULL, 'Asistencia', 'horarios/view_reporte_asistencia.php');
INSERT INTO m VALUES(259, NULL, 'Asociar Paralelo', 'cuestionarios/asociar_paralelo.php');
INSERT INTO m VALUES(244, NULL, 'Rúbricas de Evaluación', 'rubricas_evaluacion/index2.php');
INSERT INTO m VALUES(254, NULL, 'Cuadro Final BGU Intensivo', 'intensivos/index.php');
INSERT INTO m VALUES(189, NULL, 'Reportes', '#');
INSERT INTO m VALUES(200, 'Administrador', 'Períodos Lectivos', 'periodos_lectivos/view_panel.php');
INSERT INTO m VALUES(207, 'Autoridad', 'Aprobados por Paralelo', 'estadisticas/aprobados_paralelo.php');


INSERT INTO m VALUES(278, 'Autoridad', 'Asistencia', 'autoridad/view_asistencia.php');

INSERT INTO m VALUES(67, 'Docente', 'Supletorios', 'calificaciones/supletorios2.php');
INSERT INTO m VALUES(76, 'Docente', 'Por Parcial', 'listas_estudiantes/view_listas_por_parcial.php');
INSERT INTO m VALUES(13, 'Docente', 'Calificaciones', 'calificaciones/view_calificaciones.php');
INSERT INTO m VALUES(68, 'Docente', 'Remediales', 'calificaciones/remediales.php');
INSERT INTO m VALUES(77, 'Docente', 'Por Sub Periodo', 'listas_estudiantes/por_quimestre.php');
INSERT INTO m VALUES(69, 'Docente', 'De Gracia', 'calificaciones/de_gracia.php');
INSERT INTO m VALUES(220, 'Inspección', 'Lista de docentes', 'autoridad/lista_docentes.php');
INSERT INTO m VALUES(205, 'Inspección', 'Leccionario', 'horarios/leccionario.php');
INSERT INTO m VALUES(144, 'Inspección', 'Parciales', 'inspeccion/comportamiento_parciales.php');
INSERT INTO m VALUES(218, 'Inspección', 'Valor del mes', 'valor_del_mes/index.php');
INSERT INTO m VALUES(78, 'Inspección', 'Sub Periodo', 'inspeccion/comportamiento.php');
INSERT INTO m VALUES(216, 'Inspección', 'Docentes', 'inspeccion/horario_docentes.php');
INSERT INTO m VALUES(222, 'Inspección', 'Feriados', 'feriados/index.php');
INSERT INTO m VALUES(221, 'Inspección', 'Horarios de clase', 'autoridad/horario_clases.php');
INSERT INTO m VALUES(79, 'Inspección', 'Anual', 'inspeccion/comportamiento_anual.php');
INSERT INTO m VALUES(208, 'Secretaría', 'Padrón Electoral', 'padron_electoral/index.php');
INSERT INTO m VALUES(277, 'Secretaría', 'Estudiantes', 'adm_estudiantes/index.php');
INSERT INTO m VALUES(108, 'Secretaría', 'Periodos', 'php_excel/anuales.php');
INSERT INTO m VALUES(103, 'Secretaría', 'De Supletorios', 'calificaciones/reporte_supletorios.php');
INSERT INTO m VALUES(229, 'Tutor', 'Justificar Faltas', 'tutores/view_justificar.php');
INSERT INTO m VALUES(211, 'Tutor', 'Lista de Docentes', 'tutores/lista_docentes.php');
INSERT INTO m VALUES(116, 'Tutor', 'De Parciales', 'tutores/comp_parciales2.php');
INSERT INTO m VALUES(110, 'Tutor', 'Parciales', 'tutores/parciales2.php');
INSERT INTO m VALUES(212, 'Tutor', 'Horario de Clases', 'tutores/horario_clases.php');
INSERT INTO m VALUES(117, 'Tutor', 'De Sub Periodos', 'tutores/comportamiento2.php');
INSERT INTO m VALUES(111, 'Tutor', 'Sub Periodo', 'tutores/quimestrales2.php');
INSERT INTO m VALUES(112, 'Tutor', 'Periodo', 'tutores/anuales2.php');
INSERT INTO m VALUES(270, 'Tutor', 'Cuadro Final Juntas', 'reportes/cuadro_final_juntas.php');
INSERT INTO m VALUES(284, 'Tutor', 'Por Asignatura', 'tutores/por_asignatura.php');
INSERT INTO m VALUES(279, 'Tutor', 'Expedientes', 'expedientes/index.php');
INSERT INTO m VALUES(113, 'Tutor', 'Supletorios', 'tutores/supletorios.php');
INSERT INTO m VALUES(265, 'Tutor', 'Proyectos', 'tutores/view_proyectos.php');

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
