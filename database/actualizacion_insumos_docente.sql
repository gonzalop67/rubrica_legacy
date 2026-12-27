-- =========================================================================
-- ACTUALIZACIÓN DE ESQUEMA Y FUNCIONES PARA INSUMOS POR PARALELO Y ASIGNATURA
-- =========================================================================

-- 1. Agregar columna id_paralelo a sw_rubrica_evaluacion (si aún no existe)
ALTER TABLE sw_rubrica_evaluacion
ADD COLUMN id_paralelo INT(11) NULL DEFAULT NULL AFTER id_asignatura,
ADD INDEX idx_rubrica_paralelo_asig (id_paralelo, id_asignatura);

-- 2. Actualizar función calcular_promedio_aporte
DELIMITER $$

DROP FUNCTION IF EXISTS `calcular_promedio_aporte`$$

CREATE FUNCTION `calcular_promedio_aporte` (
    `IdAporteEvaluacion` INT, 
    `IdEstudiante` INT, 
    `IdParalelo` INT, 
    `IdAsignatura` INT
) RETURNS DECIMAL(10,4)
READS SQL DATA
BEGIN
    DECLARE promedio_aporte DECIMAL(10, 4) DEFAULT 0;
    DECLARE v_insumos_por_asig TINYINT(1) DEFAULT 0;
    DECLARE v_tipo_aporte INT DEFAULT 1;

    -- Obtener el tipo de aporte y la configuración del período lectivo
    SELECT ap.id_tipo_aporte,
           IFNULL(pl.pe_insumos_por_asignatura, 0)
      INTO v_tipo_aporte,
           v_insumos_por_asig
      FROM sw_aporte_evaluacion ap
INNER JOIN sw_periodo_evaluacion pe ON pe.id_periodo_evaluacion = ap.id_periodo_evaluacion
INNER JOIN sw_periodo_lectivo pl ON pl.id_periodo_lectivo = pe.id_periodo_lectivo
     WHERE ap.id_aporte_evaluacion = IdAporteEvaluacion
     LIMIT 1;

    -- Calcular promedio según modalidad:
    -- Modalidad nueva (pe_insumos_por_asignatura = 1 y parcial tipo 1): filtra por id_paralelo + id_asignatura
    -- Modalidad 10 meses (pe_insumos_por_asignatura = 0) o exámenes (tipo != 1): filtra global (id_asignatura IS NULL)
    SELECT IFNULL(AVG(IFNULL(re.re_calificacion, 0)), 0)
      INTO promedio_aporte
      FROM sw_rubrica_evaluacion r
INNER JOIN sw_asignatura a 
        ON r.id_tipo_asignatura = a.id_tipo_asignatura
 LEFT JOIN sw_rubrica_estudiante re 
        ON re.id_rubrica_personalizada = r.id_rubrica_evaluacion
       AND re.id_estudiante = IdEstudiante
       AND re.id_paralelo = IdParalelo
       AND re.id_asignatura = IdAsignatura
     WHERE a.id_asignatura = IdAsignatura
       AND r.id_aporte_evaluacion = IdAporteEvaluacion
       AND (
           (v_insumos_por_asig = 1 AND v_tipo_aporte = 1 AND r.id_paralelo = IdParalelo AND r.id_asignatura = IdAsignatura)
           OR
           ((v_insumos_por_asig = 0 OR v_tipo_aporte != 1) AND r.id_asignatura IS NULL AND r.id_paralelo IS NULL)
       );

    RETURN promedio_aporte;
END$$

-- 3. Asegurar función calcular_examen_supletorio
DROP FUNCTION IF EXISTS `calcular_examen_supletorio`$$

CREATE FUNCTION `calcular_examen_supletorio` (
    `IdPeriodoLectivo` INT, 
    `IdEstudiante` INT, 
    `IdParalelo` INT, 
    `IdAsignatura` INT, 
    `PePrincipal` INT
) RETURNS FLOAT
READS SQL DATA
BEGIN
    DECLARE IdRubricaEvaluacion INT DEFAULT 0;
    DECLARE examen_supletorio FLOAT DEFAULT 0; 

    SET IdRubricaEvaluacion = (
        SELECT r.id_rubrica_evaluacion 
          FROM sw_rubrica_evaluacion r
    INNER JOIN sw_aporte_evaluacion a ON r.id_aporte_evaluacion = a.id_aporte_evaluacion
    INNER JOIN sw_periodo_evaluacion p ON a.id_periodo_evaluacion = p.id_periodo_evaluacion
         WHERE p.id_tipo_periodo = PePrincipal 
           AND p.id_periodo_lectivo = IdPeriodoLectivo
           AND r.id_asignatura IS NULL
           AND r.id_paralelo IS NULL
         LIMIT 1
    );

    SET examen_supletorio = (
        SELECT re_calificacion
          FROM sw_rubrica_estudiante 
         WHERE id_estudiante = IdEstudiante 
           AND id_paralelo = IdParalelo 
           AND id_asignatura = IdAsignatura 
           AND id_rubrica_personalizada = IdRubricaEvaluacion
         LIMIT 1
    );
    
    RETURN IFNULL(examen_supletorio, 0);
END$$

DELIMITER ;
