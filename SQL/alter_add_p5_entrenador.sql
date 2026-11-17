-- Survey schema upgrade for existing installations.
-- Prerequisites: select the target database and ensure the table exists.
-- This migration preserves existing rows. Historical fecha values remain NULL
-- because the original schema did not record submission timestamps.
-- It is safe to run more than once on MySQL 5.7+ and MySQL 8.0+.

SET @survey_schema := DATABASE();

SET @survey_sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @survey_schema
     AND TABLE_NAME = 'pw_encuesta_de_satisfaccion'
     AND LOWER(COLUMN_NAME) = 'p5_entrenador') = 0,
  'ALTER TABLE `pw_encuesta_de_satisfaccion` ADD COLUMN `p5_entrenador` TINYINT(1) DEFAULT NULL AFTER `p4_recomendacion`',
  'SELECT 1'
);
PREPARE survey_migration FROM @survey_sql;
EXECUTE survey_migration;
DEALLOCATE PREPARE survey_migration;

SET @survey_sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @survey_schema
     AND TABLE_NAME = 'pw_encuesta_de_satisfaccion'
     AND LOWER(COLUMN_NAME) = 'p6_plataforma') = 0,
  'ALTER TABLE `pw_encuesta_de_satisfaccion` ADD COLUMN `p6_plataforma` TINYINT(1) DEFAULT NULL AFTER `p5_entrenador`',
  'SELECT 1'
);
PREPARE survey_migration FROM @survey_sql;
EXECUTE survey_migration;
DEALLOCATE PREPARE survey_migration;

SET @survey_sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @survey_schema
     AND TABLE_NAME = 'pw_encuesta_de_satisfaccion'
     AND LOWER(COLUMN_NAME) = 'fecha') = 0,
  'ALTER TABLE `pw_encuesta_de_satisfaccion` ADD COLUMN `fecha` DATETIME DEFAULT NULL AFTER `id`',
  'SELECT 1'
);
PREPARE survey_migration FROM @survey_sql;
EXECUTE survey_migration;
DEALLOCATE PREPARE survey_migration;

SET @survey_sql := IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = @survey_schema
     AND TABLE_NAME = 'pw_encuesta_de_satisfaccion'
     AND INDEX_NAME = 'idx_survey_fecha_id') = 0,
  'ALTER TABLE `pw_encuesta_de_satisfaccion` ADD INDEX `idx_survey_fecha_id` (`fecha`, `id`)',
  'SELECT 1'
);
PREPARE survey_migration FROM @survey_sql;
EXECUTE survey_migration;
DEALLOCATE PREPARE survey_migration;