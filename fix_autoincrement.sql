-- ============================================================
-- CIN - Fix completo: Renumerar IDs duplicados + AUTO_INCREMENT
-- ============================================================
-- Ejecutar en phpMyAdmin > seleccionar BD "cin" > pestaña SQL
-- Maneja tablas con registros duplicados (ID = 0) renumerándolos
-- antes de agregar PRIMARY KEY y AUTO_INCREMENT
-- No pierde datos - solo renumera IDs = 0 y agrega AUTO_INCREMENT
-- ============================================================

-- Limpieza previa
DROP PROCEDURE IF EXISTS `fix_table_complete`;

DELIMITER //

-- Procedimiento que:
-- 1. Renumber todos los registros con id = 0 (asigna IDs únicos consecutivos)
-- 2. Agrega PRIMARY KEY (id) si no existe
-- 3. Modifica el campo id a AUTO_INCREMENT
-- 4. Resetea el contador al próximo ID disponible
CREATE PROCEDURE `fix_table_complete`(IN tbl_name VARCHAR(100))
BEGIN
    DECLARE counter_val INT DEFAULT 0;
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
    
    -- 1. Obtener el MAX(id) actual (para empezar a renumerar desde ahí)
    SET @sql_max = CONCAT('SELECT COALESCE(MAX(`id`), 0) INTO @counter_val FROM `', tbl_name, '`');
    PREPARE stmt FROM @sql_max;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
    
    -- 2. Renumber registros con id = 0 (uno a la vez, asignando IDs únicos)
    renumber_loop: LOOP
        -- Verificar si quedan registros con id = 0
        SET @sql_count = CONCAT('SELECT COUNT(*) INTO @zeros_left FROM `', tbl_name, '` WHERE `id` = 0');
        PREPARE stmt FROM @sql_count;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
        
        IF @zeros_left = 0 THEN
            LEAVE renumber_loop;
        END IF;
        
        -- Incrementar el contador
        SET @counter_val = @counter_val + 1;
        
        -- Actualizar UN registro con id = 0 al nuevo ID
        SET @sql_upd = CONCAT('UPDATE `', tbl_name, '` SET `id` = ', @counter_val, ' WHERE `id` = 0 LIMIT 1');
        PREPARE stmt FROM @sql_upd;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END LOOP;
    
    -- 3. Intentar agregar PRIMARY KEY (id) - si ya existe, el handler captura el error
    SET @sql_pk = CONCAT('ALTER TABLE `', tbl_name, '` ADD PRIMARY KEY (`id`)');
    PREPARE stmt FROM @sql_pk;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
    
    -- 4. Modificar el campo id a AUTO_INCREMENT
    SET @sql_modify = CONCAT('ALTER TABLE `', tbl_name, '` MODIFY `id` INT(11) NOT NULL AUTO_INCREMENT');
    PREPARE stmt FROM @sql_modify;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
    
    -- 5. Resetear el contador AUTO_INCREMENT al próximo ID disponible
    SET @sql_max2 = CONCAT('SELECT COALESCE(MAX(`id`), 0) + 1 INTO @next_id FROM `', tbl_name, '`');
    PREPARE stmt FROM @sql_max2;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
    
    SET @sql_reset = CONCAT('ALTER TABLE `', tbl_name, '` AUTO_INCREMENT = ', @next_id);
    PREPARE stmt FROM @sql_reset;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
END //

DELIMITER ;

-- ============================================================
-- APLICAR EL FIX A LAS 25 TABLAS
-- ============================================================

-- Primero la tabla plan_estudios (la que tiene 77 registros con id=0)
CALL fix_table_complete('plan_estudios');

-- Luego las demás tablas
CALL fix_table_complete('acudientes');
CALL fix_table_complete('anio');
CALL fix_table_complete('areas');
CALL fix_table_complete('carga');
CALL fix_table_complete('clase');
CALL fix_table_complete('colegio');
CALL fix_table_complete('directores_grupo');
CALL fix_table_complete('estudiante_acudiente');
CALL fix_table_complete('examview_examen');
CALL fix_table_complete('examview_examen_preguntas');
CALL fix_table_complete('examview_formato_escaner');
CALL fix_table_complete('examview_respuesta_estudiante');
CALL fix_table_complete('examview_resultado_examen');
CALL fix_table_complete('horarios');
CALL fix_table_complete('nivel');
CALL fix_table_complete('notification_queue');
CALL fix_table_complete('notification_template');
CALL fix_table_complete('parcelador');
CALL fix_table_complete('periodo');
CALL fix_table_complete('periodo_configuracion');
CALL fix_table_complete('piar_anexo1');
CALL fix_table_complete('piar_anexo2');
CALL fix_table_complete('psicologia_informes_estudiante');
CALL fix_table_complete('slider_images');

-- Limpiar el procedimiento
DROP PROCEDURE IF EXISTS `fix_table_complete`;

-- ============================================================
-- VERIFICACIÓN
-- ============================================================
-- Verificar plan_estudios específicamente
SELECT 'plan_estudios' AS tabla, COUNT(*) AS total_registros, 
       COUNT(CASE WHEN id = 0 THEN 1 END) AS registros_con_id_cero,
       MAX(id) AS id_maximo
FROM plan_estudios;

-- Verificar otras tablas importantes
SELECT 'acudientes' AS tabla, COUNT(*) AS total, MAX(id) AS max_id FROM acudientes
UNION ALL
SELECT 'areas', COUNT(*), MAX(id) FROM areas
UNION ALL
SELECT 'periodo', COUNT(*), MAX(id) FROM periodo
UNION ALL
SELECT 'nivel', COUNT(*), MAX(id) FROM nivel
UNION ALL
SELECT 'carga', COUNT(*), MAX(id) FROM carga
UNION ALL
SELECT 'clase', COUNT(*), MAX(id) FROM clase;
