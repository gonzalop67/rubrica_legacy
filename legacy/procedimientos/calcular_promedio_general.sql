DELIMITER $$

DROP FUNCTION IF EXISTS `calcular_promedio_general`$$

CREATE FUNCTION `calcular_promedio_general` (
    `IdPeriodoLectivo` INT, 
    `IdEstudiante` INT, 
    `IdParalelo` INT
) RETURNS FLOAT
READS SQL DATA
BEGIN
    DECLARE done INT DEFAULT 0;
    DECLARE promedio_general FLOAT DEFAULT 0;
    DECLARE suma FLOAT DEFAULT 0;
    DECLARE contador INT DEFAULT 0;
    DECLARE IdAsignatura INT;
    DECLARE nota_asignatura FLOAT DEFAULT 0;

    DECLARE cAsignaturas CURSOR FOR
        SELECT DISTINCT a.id_asignatura
          FROM sw_asignatura a
         INNER JOIN sw_asignatura_curso ac ON a.id_asignatura = ac.id_asignatura
         INNER JOIN sw_paralelo p ON p.id_curso = ac.id_curso
         WHERE a.id_tipo_asignatura = 1
           AND ac.id_periodo_lectivo = IdPeriodoLectivo
           AND p.id_paralelo = IdParalelo;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

    OPEN cAsignaturas;

    Lazo: LOOP
        FETCH cAsignaturas INTO IdAsignatura;
        IF done THEN
            CLOSE cAsignaturas;
            LEAVE Lazo;
        END IF;

        SET nota_asignatura = COALESCE(
            calcular_promedio_final(IdPeriodoLectivo, IdEstudiante, IdParalelo, IdAsignatura), 
            0
        );
        SET suma = suma + nota_asignatura;
        SET contador = contador + 1;
    END LOOP Lazo;

    IF contador > 0 THEN
        SET promedio_general = suma / contador;
    ELSE
        SET promedio_general = 0;
    END IF;

    RETURN promedio_general;
END$$

DELIMITER ;
