-- Script para crear la tabla 'auditoria' que falta
-- Ejecutar en phpMyAdmin > pestaña SQL > pegar y ejecutar
-- O desde consola: mysql -u root cin < auditoria.sql

CREATE TABLE IF NOT EXISTS `auditoria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `accion` varchar(150) NOT NULL,
  `detalles` text DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  INDEX `idx_auditoria_usuario` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Mostrar confirmación
SELECT 'Tabla auditoria creada (o ya existía)' as mensaje;
