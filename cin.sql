-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 06-12-2025 a las 21:32:34
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `cin`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `actividad_evaluativa`
--



-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `acudientes`
--

CREATE TABLE `acudientes` (
  `id` int(11) NOT NULL,
  `tipo_identificacion` varchar(50) DEFAULT NULL,
  `identificacion` varchar(50) NOT NULL,
  `primer_apellido` varchar(100) NOT NULL,
  `segundo_apellido` varchar(100) DEFAULT NULL,
  `primer_nombre` varchar(100) NOT NULL,
  `segundo_nombre` varchar(100) DEFAULT NULL,
  `parentesco` varchar(50) DEFAULT NULL,
  `direccion_personal` text DEFAULT NULL,
  `telefono_personal` varchar(50) DEFAULT NULL,
  `celular` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `empresa_labora` varchar(100) DEFAULT NULL,
  `direccion_laboral` text DEFAULT NULL,
  `telefono_laboral` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `acudientes` ADD PRIMARY KEY (`id`);
ALTER TABLE `acudientes` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `anio`
--

CREATE TABLE `anio` (
  `id` int(11) NOT NULL,
  `nombre` varchar(20) NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `estado` enum('Activo','Inactivo') DEFAULT 'Activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `anio` ADD PRIMARY KEY (`id`);
ALTER TABLE `anio` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Volcado de datos para la tabla `anio`
--

INSERT INTO `anio` (`id`, `nombre`, `fecha_inicio`, `fecha_fin`, `estado`, `created_at`) VALUES
(1, '2025', '2025-01-20', '2025-11-30', 'Activo', '2025-10-27 13:34:06');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `areas`
--

CREATE TABLE `areas` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `codigo` varchar(20) DEFAULT NULL,
  `color` varchar(10) DEFAULT NULL,
  `orden` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `areas`
--

INSERT INTO `areas` (`id`, `nombre`, `codigo`, `color`, `orden`) VALUES
(1, 'Matemáticas', 'MAT', '#FF6B6B', 1),
(2, 'Lenguaje', 'LEN', '#4ECDC4', 2),
(3, 'Ciencias Naturales', 'CN', '#45B7D1', 3),
(4, 'Ciencias Sociales', 'CS', '#96CEB4', 4),
(5, 'Filosofia', 'FIL', '#FFEAA7', 5),
(6, 'Estadistica', 'EST', '#DDA0DD', 6),
(7, 'Economia y Politica', 'ECO', '#98d8c8', 7),
(8, 'Contabilidad', 'CONT', '#F7DC6F', 8),
(9, 'Inglés', 'ING', '#BB8FCE', 9),
(10, 'Educación Física', 'EFIS', '#85c1e9', 10),
(11, 'Artistica', 'ART', '#F8C471', 11),
(12, 'SET 21', 'SET21', '#A569BD', 12),
(13, 'Emprendimiento', 'EMP', '#52BE80', 13),
(14, 'Ética', 'ETI', '#e74c3c', 14);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_psicologia`
--

CREATE TABLE `auditoria_psicologia` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `info_confidencial_id` int(11) DEFAULT NULL,
  `accion` varchar(50) NOT NULL,
  `detalles` text DEFAULT NULL,
  `fecha_acceso` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `boletin_periodo`
--



-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `carga`
--

CREATE TABLE `carga` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `grado_id` int(11) DEFAULT NULL,
  `area_id` int(11) DEFAULT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `sede_id` int(11) DEFAULT NULL,
  `jornada_id` int(11) DEFAULT NULL,
  `intensidad_horaria` int(11) DEFAULT NULL,
  `anio_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `carga` ADD PRIMARY KEY (`id`);
ALTER TABLE `carga` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ciudad`
--

CREATE TABLE `ciudad` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `departamento_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ciudad`
--

INSERT INTO `ciudad` (`id`, `nombre`, `departamento_id`) VALUES
(1, 'Leticia', 1),
(2, 'El Encanto', 1),
(3, 'Medellín', 2),
(4, 'Abejorral', 2),
(5, 'Abriaquí', 2),
(6, 'Alejandría', 2),
(7, 'Amagá', 2),
(8, 'Amalfi', 2),
(9, 'Andes', 2),
(10, 'Angelópolis', 2),
(11, 'Angostura', 2),
(12, 'Anorí', 2),
(13, 'Antioquia', 2),
(14, 'Anzá', 2),
(15, 'Apartadó', 2),
(16, 'Arboletes', 2),
(17, 'Argelia', 2),
(18, 'Armenia', 2),
(19, 'Barbosa', 2),
(20, 'Bello', 2),
(21, 'Belmira', 2),
(22, 'Betania', 2),
(23, 'Betulia', 2),
(24, 'Bolívar', 2),
(25, 'Briceño', 2),
(26, 'Buriticá', 2),
(27, 'Cáceres', 2),
(28, 'Caicedo', 2),
(29, 'Caldas', 2),
(30, 'Campamento', 2),
(31, 'Cañasgordas', 2),
(32, 'Caracolí', 2),
(33, 'Caramanta', 2),
(34, 'Carepa', 2),
(35, 'Carolina', 2),
(36, 'Caucasia', 2),
(37, 'Chigorodó', 2),
(38, 'Cisneros', 2),
(39, 'Ciudad Bolívar', 2),
(40, 'Cocorná', 2),
(41, 'Condoto', 2),
(42, 'Copacabana', 2),
(43, 'Dabeiba', 2),
(44, 'Donmatías', 2),
(45, 'Ebéjico', 2),
(46, 'El Bagre', 2),
(47, 'El Carmen de Viboral', 2),
(48, 'El Retiro', 2),
(49, 'Entrerríos', 2),
(50, 'Envigado', 2),
(51, 'Fredonia', 2),
(52, 'Frontino', 2),
(53, 'Gómez Plata', 2),
(54, 'Granada', 2),
(55, 'Guadalupe', 2),
(56, 'Guarne', 2),
(57, 'Guatapé', 2),
(58, 'Heliconia', 2),
(59, 'Hispania', 2),
(60, 'Itagüí', 2),
(61, 'Ituango', 2),
(62, 'Jardín', 2),
(63, 'Jericó', 2),
(64, 'La Ceja', 2),
(65, 'La Estrella', 2),
(66, 'La Pintada', 2),
(67, 'La Unión', 2),
(68, 'Liborina', 2),
(69, 'Maceo', 2),
(70, 'Marinilla', 2),
(71, 'Montebello', 2),
(72, 'Murindó', 2),
(73, 'Mutatá', 2),
(74, 'Nariño', 2),
(75, 'Nechí', 2),
(76, 'Necoclí', 2),
(77, 'Olaya', 2),
(78, 'Peque', 2),
(79, 'Pueblorrico', 2),
(80, 'Puerto Berrío', 2),
(81, 'Puerto Nare', 2),
(82, 'Puerto Triunfo', 2),
(83, 'Remedios', 2),
(84, 'Rionegro', 2),
(85, 'Sabanalarga', 2),
(86, 'Sabaneta', 2),
(87, 'Salgar', 2),
(88, 'San Andrés de Cuerquia', 2),
(89, 'San Carlos', 2),
(90, 'San Félix', 2),
(91, 'San Francisco', 2),
(92, 'San Jerónimo', 2),
(93, 'San José de la Montaña', 2),
(94, 'San Juan de Urabá', 2),
(95, 'San Luis', 2),
(96, 'San Pedro de los Milagros', 2),
(97, 'San Pedro de Urabá', 2),
(98, 'San Rafael', 2),
(99, 'San Roque', 2),
(100, 'Santa Bárbara', 2),
(101, 'Santa Fe de Antioquia', 2),
(102, 'Santa Rosa de Osos', 2),
(103, 'Santo Domingo', 2),
(104, 'Segovia', 2),
(105, 'Sonsón', 2),
(106, 'Sopetrán', 2),
(107, 'Támesis', 2),
(108, 'Tarazá', 2),
(109, 'Tarso', 2),
(110, 'Titiribí', 2),
(111, 'Toledo', 2),
(112, 'Turbo', 2),
(113, 'Uramita', 2),
(114, 'Urrao', 2),
(115, 'Valdivia', 2),
(116, 'Valparaíso', 2),
(117, 'Vegachí', 2),
(118, 'Venecia', 2),
(119, 'Vigía del Fuerte', 2),
(120, 'Yalí', 2),
(121, 'Yarumal', 2),
(122, 'Yolombó', 2),
(123, 'Yondó', 2),
(124, 'Zaragoza', 2),
(125, 'Arauca', 3),
(126, 'Arauquita', 3),
(127, 'Cravo Norte', 3),
(128, 'Fortul', 3),
(129, 'Puerto Rondón', 3),
(130, 'Saravena', 3),
(131, 'Tame', 3),
(132, 'Barranquilla', 4),
(133, 'Baranoa', 4),
(134, 'Campo de la Cruz', 4),
(135, 'Candelaria', 4),
(136, 'Galapa', 4),
(137, 'Juan de Acosta', 4),
(138, 'Luruaco', 4),
(139, 'Malambo', 4),
(140, 'Manatí', 4),
(141, 'Palmar de Varela', 4),
(142, 'Piojó', 4),
(143, 'Polonuevo', 4),
(144, 'Ponedera', 4),
(145, 'Puerto Colombia', 4),
(146, 'Repelón', 4),
(147, 'Sabanagrande', 4),
(148, 'Sabanalarga', 4),
(149, 'Santa Lucía', 4),
(150, 'Santo Tomás', 4),
(151, 'Soledad', 4),
(152, 'Suan', 4),
(153, 'Tubará', 4),
(154, 'Usiacurí', 4),
(155, 'Cartagena de Indias', 5),
(156, 'Achí', 5),
(157, 'Altos del Rosario', 5),
(158, 'Arenal', 5),
(159, 'Arjona', 5),
(160, 'Arroyohondo', 5),
(161, 'Barranco de Loba', 5),
(162, 'Calamar', 5),
(163, 'Cantagallo', 5),
(164, 'Cicuco', 5),
(165, 'Clemencia', 5),
(166, 'Córdoba', 5),
(167, 'El Carmen de Bolívar', 5),
(168, 'El Guamo', 5),
(169, 'El Peñón', 5),
(170, 'Hatillo de Loba', 5),
(171, 'Magangué', 5),
(172, 'Mahates', 5),
(173, 'Margarita', 5),
(174, 'María La Baja', 5),
(175, 'Mompós', 5),
(176, 'Montecristo', 5),
(177, 'Morales', 5),
(178, 'Norosí', 5),
(179, 'Pinillos', 5),
(180, 'Regidor', 5),
(181, 'Río Viejo', 5),
(182, 'San Cristóbal', 5),
(183, 'San Estanislao', 5),
(184, 'San Fernando', 5),
(185, 'San Jacinto del Cauca', 5),
(186, 'San Jacinto', 5),
(187, 'San Juan Nepomuceno', 5),
(188, 'San Martín de Loba', 5),
(189, 'San Pablo', 5),
(190, 'Santa Catalina', 5),
(191, 'Santa Rosa', 5),
(192, 'Santa Rosa del Sur', 5),
(193, 'Simití', 5),
(194, 'Soplaviento', 5),
(195, 'Talaigua Nuevo', 5),
(196, 'Tiquisio', 5),
(197, 'Turbaco', 5),
(198, 'Turbaná', 5),
(199, 'Villanueva', 5),
(200, 'Zambrano', 5),
(201, 'Tunja', 6),
(202, 'Almeida', 6),
(203, 'Aquitania', 6),
(204, 'Arcabuco', 6),
(205, 'Belén', 6),
(206, 'Berbeo', 6),
(207, 'Betéitiva', 6),
(208, 'Boavita', 6),
(209, 'Boyacá', 6),
(210, 'Briceño', 6),
(211, 'Buenavista', 6),
(212, 'Busbanzá', 6),
(213, 'Cabrera', 6),
(214, 'Caldas', 6),
(215, 'Campohermoso', 6),
(216, 'Cerinza', 6),
(217, 'Chíquiza', 6),
(218, 'Chiscas', 6),
(219, 'Chita', 6),
(220, 'Chivatá', 6),
(221, 'Ciénaga', 6),
(222, 'Cómbita', 6),
(223, 'Coper', 6),
(224, 'Corrales', 6),
(225, 'Covarachía', 6),
(226, 'Cubará', 6),
(227, 'Cucaita', 6),
(228, 'Cuitiva', 6),
(229, 'Duitama', 6),
(230, 'El Cocuy', 6),
(231, 'El Espino', 6),
(232, 'Firavitoba', 6),
(233, 'Floresta', 6),
(234, 'Gámeza', 6),
(235, 'Garagoa', 6),
(236, 'Guacamayas', 6),
(237, 'Guateque', 6),
(238, 'Guayatá', 6),
(239, 'Guicán', 6),
(240, 'Iza', 6),
(241, 'Jenesano', 6),
(242, 'Jericó', 6),
(243, 'Labranzagrande', 6),
(244, 'La Capilla', 6),
(245, 'La Victoria', 6),
(246, 'Macanal', 6),
(247, 'Maripí', 6),
(248, 'Miraflores', 6),
(249, 'Mongua', 6),
(250, 'Monguí', 6),
(251, 'Moniquirá', 6),
(252, 'Motavita', 6),
(253, 'Muzo', 6),
(254, 'Nobsa', 6),
(255, 'Nuevo Colón', 6),
(256, 'Oicatá', 6),
(257, 'Otanche', 6),
(258, 'Pachavita', 6),
(259, 'Páez', 6),
(260, 'Paipa', 6),
(261, 'Pajarito', 6),
(262, 'Panqueba', 6),
(263, 'Pauna', 6),
(264, 'Paya', 6),
(265, 'Paz de Río', 6),
(266, 'Pesca', 6),
(267, 'Pisba', 6),
(268, 'Puerto Boyacá', 6),
(269, 'Quípama', 6),
(270, 'Ramiriquí', 6),
(271, 'Ráquira', 6),
(272, 'Rondón', 6),
(273, 'Saboyá', 6),
(274, 'Sáchica', 6),
(275, 'Samacá', 6),
(276, 'San Eduardo', 6),
(277, 'San José de Pare', 6),
(278, 'San Luis de Gaceno', 6),
(279, 'San Mateo', 6),
(280, 'San Miguel de Sema', 6),
(281, 'San Pablo de Borbur', 6),
(282, 'Santana', 6),
(283, 'Santa María', 6),
(284, 'Santa Rosa de Viterbo', 6),
(285, 'Santa Sofía', 6),
(286, 'Sativanorte', 6),
(287, 'Sativasur', 6),
(288, 'Siachoque', 6),
(289, 'Soatá', 6),
(290, 'Socha', 6),
(291, 'Socotá', 6),
(292, 'Sogamoso', 6),
(293, 'Somondoco', 6),
(294, 'Sora', 6),
(295, 'Soracá', 6),
(296, 'Sotaquirá', 6),
(297, 'Susacón', 6),
(298, 'Sutamarchán', 6),
(299, 'Sutatenza', 6),
(300, 'Tasco', 6),
(301, 'Tenza', 6),
(302, 'Tibasosa', 6),
(303, 'Tinjacá', 6),
(304, 'Tipacoque', 6),
(305, 'Toca', 6),
(306, 'Togüí', 6),
(307, 'Tópaga', 6),
(308, 'Tota', 6),
(309, 'Tunja', 6),
(310, 'Tununguá', 6),
(311, 'Turmequé', 6),
(312, 'Tuta', 6),
(313, 'Tutazá', 6),
(314, 'Úmbita', 6),
(315, 'Ventaquemada', 6),
(316, 'Viracachá', 6),
(317, 'Zetaquira', 6),
(318, 'Bogotá D.C.', 15),
(319, 'Cali', 31),
(320, 'Alcalá', 31),
(321, 'Andalucía', 31),
(322, 'Ansermanuevo', 31),
(323, 'Argelia', 31),
(324, 'Bolívar', 31),
(325, 'Buenaventura', 31),
(326, 'Buga', 31),
(327, 'Bugalagrande', 31),
(328, 'Caicedonia', 31),
(329, 'Cali', 31),
(330, 'Calima', 31),
(331, 'Candelaria', 31),
(332, 'Cartago', 31),
(333, 'Dagua', 31),
(334, 'El Águila', 31),
(335, 'El Cairo', 31),
(336, 'El Cerrito', 31),
(337, 'El Dovio', 31),
(338, 'Florida', 31),
(339, 'Ginebra', 31),
(340, 'Guacarí', 31),
(341, 'Guadalajara de Buga', 31),
(342, 'Jamundí', 31),
(343, 'La Cumbre', 31),
(344, 'La Unión', 31),
(345, 'La Victoria', 31),
(346, 'Obando', 31),
(347, 'Palmira', 31),
(348, 'Pradera', 31),
(349, 'Restrepo', 31),
(350, 'Riofrío', 31),
(351, 'Roldanillo', 31),
(352, 'San Pedro', 31),
(353, 'Sevilla', 31),
(354, 'Toro', 31),
(355, 'Trujillo', 31),
(356, 'Tuluá', 31),
(357, 'Ulloa', 31),
(358, 'Versalles', 31),
(359, 'Vijes', 31),
(360, 'Yotoco', 31),
(361, 'Yumbo', 31),
(362, 'Zarzal', 31);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clase`
--

CREATE TABLE `clase` (
  `id` int(11) NOT NULL,
  `grado_id` int(11) DEFAULT NULL,
  `area_id` int(11) DEFAULT NULL,
  `nombre_clase` varchar(100) NOT NULL,
  `estandar` text DEFAULT NULL,
  `contenidos_generales` text DEFAULT NULL,
  `contenidos_especificos` text DEFAULT NULL,
  `dba` text DEFAULT NULL,
  `ods` text DEFAULT NULL,
  `aprendizajes` text DEFAULT NULL,
  `evidencias_aprendizaje` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `clase` ADD PRIMARY KEY (`id`);
ALTER TABLE `clase` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `colegio`
--

CREATE TABLE `colegio` (
  `id` int(11) NOT NULL,
  `nombre` varchar(200) NOT NULL,
  `id_Cin` varchar(50) DEFAULT NULL,
  `nit` varchar(50) DEFAULT NULL,
  `codigo_dane` varchar(50) DEFAULT NULL,
  `codigo_icfes` varchar(50) DEFAULT NULL,
  `rector` varchar(100) DEFAULT NULL,
  `secretaria` varchar(100) DEFAULT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `telefono` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `horario_atencion` varchar(100) DEFAULT NULL,
  `departamento_id` int(11) DEFAULT NULL,
  `ciudad_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `colegio` ADD PRIMARY KEY (`id`);
ALTER TABLE `colegio` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Volcado de datos para la tabla `colegio`
--

INSERT INTO `colegio` (`id`, `nombre`, `id_Cin`, `nit`, `codigo_dane`, `codigo_icfes`, `rector`, `secretaria`, `direccion`, `telefono`, `email`, `horario_atencion`, `departamento_id`, `ciudad_id`, `created_at`, `updated_at`) VALUES
(1, 'COLEGIO INTEGRAL DEL NORTE', '1', '9001970680', '313001013651', '151308', 'YOLEIDA DE JESUS BARRIOS GUARNIZO', 'NAYIBIS VIRGELINA BARRIOS GUARNIZO', 'BARRIO EL RECREO CALLE 5° #', '678260 - 6817211 - 69654', 'webmaster@cin.edu.co', 'Lunes a Viernes 7:00am - 6:00pm', 5, 155, '2025-10-27 13:25:57', '2025-11-03 22:24:38');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `componente`
--

CREATE TABLE `componente` (
  `id` int(11) NOT NULL,
  `nombre` varchar(200) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `area_id` int(11) NOT NULL,
  `estado` enum('Activa','Inactiva') DEFAULT 'Activa',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `componente`
--

INSERT INTO `componente` (`id`, `nombre`, `descripcion`, `area_id`, `estado`, `created_at`) VALUES
(1, 'Lectura', 'Tipos de texto (narrativo, expositivo, argumentativo, etc.) y comprensión literal, inferencial y crítica', 2, 'Activa', '2025-11-08 01:32:43'),
(2, 'Producción textual', 'Coherencia, cohesión, adecuación, estructura y propósito comunicativo', 2, 'Activa', '2025-11-08 01:32:43'),
(3, 'Medios y otros sistemas simbólicos', 'Interpretación de imágenes, afiches, memes, publicidad, etc.', 2, 'Activa', '2025-11-08 01:32:43'),
(4, 'Literatura', 'Apreciación de obras literarias y análisis de personajes, recursos y temas', 2, 'Activa', '2025-11-08 01:32:43'),
(5, 'Ética de la comunicación', 'Respeto, escucha, diálogo y valoración de la palabra', 2, 'Activa', '2025-11-08 01:32:43'),
(6, 'Reading comprehension', 'Skimming, scanning, inferencias, identificación de ideas', 9, 'Activa', '2025-11-08 01:32:43'),
(7, 'Vocabulary and grammar', 'Uso contextual de estructuras básicas (verbos, tiempos, modales, preposiciones)', 9, 'Activa', '2025-11-08 01:32:43'),
(8, 'Functional language', 'Expresiones comunes para funciones comunicativas (saludar, pedir, describir, opinar)', 9, 'Activa', '2025-11-08 01:32:43'),
(9, 'Cultural awareness', 'Reconocimiento de aspectos culturales del mundo angloparlante', 9, 'Activa', '2025-11-08 01:32:43'),
(10, 'Numérico-variacional', 'Operaciones, patrones, secuencias, proporcionalidad, álgebra', 1, 'Activa', '2025-11-08 01:32:44'),
(11, 'Geométrico-espacial', 'Figuras, medidas, ubicación, transformaciones, coordenadas', 1, 'Activa', '2025-11-08 01:32:44'),
(12, 'Métrico', 'Medición, unidades, perímetro, área, volumen', 1, 'Activa', '2025-11-08 01:32:44'),
(13, 'Aleatorio', 'Probabilidad y estadística (tablas, gráficos, promedios)', 1, 'Activa', '2025-11-08 01:32:44'),
(14, 'Variacional', 'Cambio, funciones, ecuaciones, gráficas', 1, 'Activa', '2025-11-08 01:32:44'),
(15, 'Ciencias de la vida (Biología)', 'Estructura y funciones de los seres vivos, ecosistemas, salud, genética', 3, 'Activa', '2025-11-08 01:32:44'),
(16, 'Ciencias físicas (Física)', 'Movimiento, fuerza, energía, materia, ondas, electricidad', 3, 'Activa', '2025-11-08 01:32:44'),
(17, 'Ciencias químicas (Química)', 'Cambios químicos, mezclas, átomos, reacciones, propiedades de la materia', 3, 'Activa', '2025-11-08 01:32:44'),
(18, 'Ciencias de la Tierra y el ambiente', 'Ciclos naturales, recursos, clima, sostenibilidad, impacto ambiental', 3, 'Activa', '2025-11-08 01:32:44'),
(19, 'Tecnología y sociedad', 'Aplicación de la ciencia en la vida cotidiana y desarrollo sostenible', 3, 'Activa', '2025-11-08 01:32:44'),
(20, 'Histórico-cultural', 'Procesos históricos, identidad, diversidad cultural, memoria', 4, 'Activa', '2025-11-08 01:32:44'),
(21, 'Geográfico-espacial', 'Espacio geográfico, mapas, territorios, relaciones ambiente-sociedad', 4, 'Activa', '2025-11-08 01:32:44'),
(22, 'Económico', 'Producción, distribución, consumo, trabajo y globalización', 4, 'Activa', '2025-11-08 01:32:44'),
(23, 'Político-jurídico', 'Democracia, derechos humanos, normas, Estado y participación ciudadana', 4, 'Activa', '2025-11-08 01:32:44'),
(24, 'Ético y ciudadano', 'Convivencia, respeto, resolución de conflictos y valores democráticos', 4, 'Activa', '2025-11-08 01:32:44');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `departamento`
--

CREATE TABLE `departamento` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `departamento`
--

INSERT INTO `departamento` (`id`, `nombre`) VALUES
(1, 'Amazonas'),
(2, 'Antioquia'),
(3, 'Arauca'),
(4, 'Atlántico'),
(5, 'Bolívar'),
(6, 'Boyacá'),
(7, 'Caldas'),
(8, 'Caquetá'),
(9, 'Casanare'),
(10, 'Cauca'),
(11, 'Cesar'),
(12, 'Chocó'),
(13, 'Córdoba'),
(14, 'Cundinamarca'),
(15, 'Distrito Capital de Bogotá'),
(16, 'Guainía'),
(17, 'Guaviare'),
(18, 'Huila'),
(19, 'La Guajira'),
(20, 'Magdalena'),
(21, 'Meta'),
(22, 'Nariño'),
(23, 'Norte de Santander'),
(24, 'Putumayo'),
(25, 'Quindío'),
(26, 'Risaralda'),
(27, 'San Andrés y Providencia'),
(28, 'Santander'),
(29, 'Sucre'),
(30, 'Tolima'),
(31, 'Valle del Cauca'),
(32, 'Vaupés'),
(33, 'Vichada');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `diario`
--

CREATE TABLE `diario` (
  `id` int(11) NOT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_entrega` datetime DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `grado_id` int(11) DEFAULT NULL,
  `area_id` int(11) DEFAULT NULL,
  `tema` text DEFAULT NULL,
  `tarea` text DEFAULT NULL,
  `es_visible_coordinador` tinyint(1) NOT NULL DEFAULT 0,
  `es_visible_estudiante` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `directores_grupo`
--

CREATE TABLE `directores_grupo` (
  `id` int(11) NOT NULL,
  `sede_id` int(11) NOT NULL,
  `jornada_id` int(11) NOT NULL,
  `grado_id` int(11) NOT NULL,
  `grupo_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `anio_academico` varchar(9) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `directores_grupo` ADD PRIMARY KEY (`id`);
ALTER TABLE `directores_grupo` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `docentes`
--

CREATE TABLE `docentes` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `tipo_id` varchar(50) NOT NULL,
  `identificacion` varchar(50) NOT NULL,
  `primer_apellido` varchar(100) NOT NULL,
  `segundo_apellido` varchar(100) DEFAULT NULL,
  `primer_nombre` varchar(100) NOT NULL,
  `segundo_nombre` varchar(100) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `barrio` varchar(100) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `celular` varchar(50) DEFAULT NULL,
  `tipo_sangre` varchar(10) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `email_institucional` varchar(100) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `lugar_nacimiento` varchar(100) DEFAULT NULL,
  `genero` enum('Masculino','Femenino','Otro') DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `sede_id` int(11) DEFAULT NULL,
  `jornada_id` int(11) DEFAULT NULL,
  `cargo` varchar(100) DEFAULT NULL,
  `escalafon` varchar(50) DEFAULT NULL,
  `horario_atencion` varchar(100) DEFAULT NULL,
  `fecha_ingreso` date DEFAULT NULL,
  `experiencia_laboral` int(11) DEFAULT 0,
  `tipo_vinculacion` varchar(50) DEFAULT NULL,
  `eps` varchar(100) DEFAULT NULL,
  `titulo_primaria` varchar(255) DEFAULT NULL,
  `institucion_primaria` varchar(255) DEFAULT NULL,
  `anio_primaria` year(4) DEFAULT NULL,
  `titulo_secundaria` varchar(255) DEFAULT NULL,
  `institucion_secundaria` varchar(255) DEFAULT NULL,
  `anio_secundaria` year(4) DEFAULT NULL,
  `titulo_pregrado` varchar(255) DEFAULT NULL,
  `institucion_pregrado` varchar(255) DEFAULT NULL,
  `anio_pregrado` year(4) DEFAULT NULL,
  `titulo_especializacion` varchar(255) DEFAULT NULL,
  `institucion_especializacion` varchar(255) DEFAULT NULL,
  `anio_especializacion` year(4) DEFAULT NULL,
  `titulo_maestria` varchar(255) DEFAULT NULL,
  `institucion_maestria` varchar(255) DEFAULT NULL,
  `anio_maestria` year(4) DEFAULT NULL,
  `titulo_doctorado` varchar(255) DEFAULT NULL,
  `institucion_doctorado` varchar(255) DEFAULT NULL,
  `anio_doctorado` year(4) DEFAULT NULL,
  `maximo_nivel` varchar(50) DEFAULT NULL,
  `formacion` text DEFAULT NULL,
  `capacitacion` text DEFAULT NULL,
  `habilidades` text DEFAULT NULL,
  `blog` varchar(255) DEFAULT NULL,
  `contacto1_nombre` varchar(255) DEFAULT NULL,
  `contacto1_celular` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ciudad_id` int(11) DEFAULT NULL,
  `ciudad_nacimiento_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `docentes`
--

INSERT INTO `docentes` (`id`, `usuario_id`, `tipo_id`, `identificacion`, `primer_apellido`, `segundo_apellido`, `primer_nombre`, `segundo_nombre`, `direccion`, `barrio`, `telefono`, `celular`, `tipo_sangre`, `email`, `email_institucional`, `fecha_nacimiento`, `lugar_nacimiento`, `genero`, `foto`, `sede_id`, `jornada_id`, `cargo`, `escalafon`, `horario_atencion`, `fecha_ingreso`, `experiencia_laboral`, `tipo_vinculacion`, `eps`, `titulo_primaria`, `institucion_primaria`, `anio_primaria`, `titulo_secundaria`, `institucion_secundaria`, `anio_secundaria`, `titulo_pregrado`, `institucion_pregrado`, `anio_pregrado`, `titulo_especializacion`, `institucion_especializacion`, `anio_especializacion`, `titulo_maestria`, `institucion_maestria`, `anio_maestria`, `titulo_doctorado`, `institucion_doctorado`, `anio_doctorado`, `maximo_nivel`, `formacion`, `capacitacion`, `habilidades`, `blog`, `contacto1_nombre`, `contacto1_celular`, `created_at`, `updated_at`, `ciudad_id`, `ciudad_nacimiento_id`) VALUES
(1, 2, 'CC', '1050958042', 'CAMARGO', 'PEREZ', 'LUZ', 'MARINA', 'CARRERA 102 # 39 A', 'SAN JOSE DE LOS', '3044648038', '3044648038', '', 'lcamargo@cin.edu.co', 'lcamargo@cin.edu.co', '1970-01-01', 'Cartagena', '', NULL, 2, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:17:33', 155, 155),
(2, 3, 'CC', '1049936076', 'CASSIANI', 'DIAZ', 'JOSE', 'LUIS', 'SAN FERNANDO CRA 80E', 'SAN FERNANDO', '3217272448', '3217272448', '', 'jcassiani@cin.edu.co', 'jcassiani@cin.edu.co', '1970-01-01', 'Cartagena', '', NULL, 2, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:18:29', 155, 155),
(3, 4, 'CC', '33337659', 'BARRIOS', 'GUARNIZO', 'MARLY', 'ZOLEY', 'm16 l3', 'la princesa', '3005484095', '3005484095', '', 'marlybarriosg@cin.edu.co', 'marlybarriosg@cin.edu.co', '1970-01-01', 'Cartagena', '', NULL, 1, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:15:39', 155, 155),
(4, 5, 'CC', '22799235', 'CARDENAS', 'MARTINEZ', 'JULIET', 'DEL CARMEN', 'Mz 2 Lt 18', 'Campestre', '6386465', '3005334536', '', 'julietcardenasm@cin.edu.co', 'julietcardenasm@cin.edu.co', '1970-01-01', 'Cartagena', '', NULL, 2, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:18:13', 155, 155),
(5, 6, 'CC', '1047396038', 'GALLEGO', 'CHIMA', 'LILIANA', 'MARGARITA', 'M54 L 9 Etapa 7', 'Nuevo Bosque', '3008189841', '3008189841', '', 'lilianagallegoch@cin.edu.co', 'lilianagallegoch@cin.edu.co', '1970-01-01', 'CARTAGENA', '', NULL, 2, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:18:57', 155, 155),
(6, 7, 'CC', '45592087', 'GONZALEZ', 'CAMPILLO', 'LINA', 'MARIA', 'BRR EL SOCORRO PLAN', 'SOCORRO', '6458711', '3046292647', '', 'linagonzalezc@cin.edu.co', 'linagonzalezc@cin.edu.co', '1970-01-01', 'Cartagena', '', NULL, 3, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:19:12', 155, 155),
(7, 8, 'CC', '73571768', 'MEJIA', 'ZUÑIGA', 'FRANCISCO', 'JULIO', 'MQ LOTE 7', 'URB SANTA CLARA', '3184244428', '3184244428', '', 'franciscomejiaz@cin.edu.co', 'franciscomejiaz@cin.edu.co', '1970-01-01', 'CARTAGENA', '', NULL, 3, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:19:37', 155, 155),
(8, 9, 'CC', '29113495', 'MORENO', 'ZUÑIGA', 'ANA', 'OFELIA', 'Conjunto la princesa', 'La princesa', '3157610312', '3157610312', '', 'anamorenoz@cin.edu.co', 'anamorenoz@cin.edu.co', '1970-01-01', 'Cartagena', '', NULL, 1, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:19:50', 155, 155),
(9, 10, 'CC', '45547989', 'VELASQUEZ', 'FERNANDEZ', 'SANDRA', 'MILENA', 'PORTALES DE SAN FERN', 'SOCORRO', '3006118768', '3006118768', '', 'sandravelasquezf@cin.edu.co', 'sandravelasquezf@cin.edu.co', '1983-04-17', 'CARTAGENA', '', NULL, 2, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:22:49', 155, 155),
(10, 11, 'CC', '45544107', 'VELASQUEZ', 'LONDOÑO', 'ROXANA', '', 'CALLE 11 DE NOVIEMBR', 'Zaragocilla', '6775678', '3135640362', '', 'roxanavelasquezl@cin.edu.co', 'roxanavelasquezl@cin.edu.co', '1982-12-21', 'Cartagena', '', NULL, 3, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:22:26', 155, 155),
(11, 12, 'CC', '104750345', 'CARAZO', 'TAMARA', 'ROSSANA', '', 'calle 47 #17-59', 'paseo bolivar', '647503945', '3146331706', '', 'rcarazo@cin.edu.co', 'rcarazo@cin.edu.co', '1970-01-01', 'Cartagena', '', NULL, 1, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:17:56', 155, 155),
(12, 13, 'CC', '73226996', 'BARRIOS', 'GUARNIZO', 'ISMAEL', 'ARNOLDO', 'CONJUNTO TERRAZAS DE CALICANTO T-11 APTO 501', 'LA CAROLINA', '3014776760', '3014776760', '', '', 'ismaelbarriosg@cin.edu.co', '1971-11-11', 'MAGANGUE', '', NULL, 3, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:15:25', 155, 155),
(13, 14, 'CC', '1007977849', 'TAPIAS', 'FLOREZ', 'MARIA', 'FERNANDA', 'DIAG 29C # 55-208', '', '3043947440', '3043947440', '', 'jmantilla@cin.edu.co', 'jmantilla@cin.edu.co', '1970-01-01', 'Cartagena', '', NULL, 3, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:22:13', 155, 155),
(14, 15, 'CC', '1049539181', 'BERDUGO', 'CERVANTES', 'NELIS', 'GISSETH', 'CONJ.RESIDENCIAL BAL', 'LA CAROLINA', '3042456867', '3042456867', '', 'nberdugo@cin.edu.co', 'nberdugo@cin.edu.co', '1998-11-26', 'Cartagena', '', NULL, 2, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:17:20', 155, 155),
(15, 16, 'CC', '1143372787', 'RICARDO', 'DE LA CRUZ', 'SANDY', 'CAROLINA', 'CRA 67 # 14-15', 'SAN PEDRO MARTI', '3007633835', '3007633835', '', 'sricardo@cin.edu.co', 'sricardo@cin.edu.co', '1994-02-16', 'Cartagena', '', NULL, 1, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:20:04', 155, 155),
(16, 17, 'CC', '1001979917', 'CHARRIZ', 'RICARDO', 'DARIENYS', '', 'LA CONSOLATA MZ.Ñ.L-', 'LA CONSOLATA', '3155693448', '3155693448', '', 'jennifervargas@cin.edu.co', 'jennifervargas@cin.edu.co', '1970-01-01', 'Cartagena', '', NULL, 2, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:18:43', 155, 155),
(17, 18, 'CC', '1143381402', 'ARGEL', 'LIÑAN', 'JAIR', 'JESUS', 'calle 2 mi l2', 'villacorelca', '3017332159', '3017332159', '', 'jargel@cin.edu.co', 'jargel@cin.edu.co', '1970-01-01', 'Cartagena', 'Masculino', NULL, 3, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:17:02', 155, 155),
(18, 19, 'CC', '1047424851', 'SIMANCAS', 'ALIES', 'CARLOS', 'WILLIAM', '', '', '3016779909', '3016779909', '', 'csimancas@cin.edu.co', 'csimancas@cin.edu.co', '1970-01-01', 'Cartagena', '', NULL, 3, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:20:25', 155, 155),
(19, 20, 'CC', '1143405630', 'CANTILLO', 'DIAZ', 'MARICELL', '', 'SAN JOSE DE LOS CAMP', '', '3202696291', '3202696291', '', 'mcantillo@cin.edu.co', 'mcantillo@cin.edu.co', '1970-01-01', 'Cartagena', '', NULL, 2, 1, 'DOCENTE', '', '', '0000-00-00', 0, '', '', NULL, NULL, NULL, NULL, NULL, NULL, '', '', NULL, '', '', NULL, '', '', NULL, '', '', NULL, NULL, '', '', '', NULL, '', '', '2025-12-06 20:06:08', '2025-12-06 20:17:45', 155, 155);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estudiantes`
--

CREATE TABLE `estudiantes` (
  `id` int(11) NOT NULL,
  `colegio_id` int(11) DEFAULT NULL,
  `fecha_matricula` date DEFAULT NULL,
  `codigo_estudiante` varchar(50) DEFAULT NULL,
  `estado` enum('Matriculado','Retirado','Desertor','Graduado') DEFAULT 'Matriculado',
  `clave_acceso_estudiante` varchar(255) DEFAULT NULL,
  `clave_acceso_acudiente` varchar(255) DEFAULT NULL,
  `acepta_politica_privacidad` tinyint(1) DEFAULT 0,
  `autorizacion_imagen_firmante` enum('Acudiente','El Padre','La Madre','Otro') DEFAULT NULL,
  `tipo_identificacion` varchar(50) DEFAULT NULL,
  `identificacion` varchar(50) NOT NULL,
  `ciudad_expedicion` varchar(50) DEFAULT NULL,
  `fecha_expedicion` date DEFAULT NULL,
  `primer_apellido` varchar(100) NOT NULL,
  `segundo_apellido` varchar(100) DEFAULT NULL,
  `primer_nombre` varchar(100) NOT NULL,
  `segundo_nombre` varchar(100) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `ciudad_nacimiento` varchar(50) DEFAULT NULL,
  `genero` enum('Masculino','Femenino','Otro') DEFAULT NULL,
  `foto_url` varchar(255) DEFAULT NULL,
  `sede_id` int(11) DEFAULT NULL,
  `nivel_id` int(11) DEFAULT NULL,
  `jornada_id` int(11) DEFAULT NULL,
  `grado_id` int(11) DEFAULT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `modalidad` varchar(100) DEFAULT NULL,
  `zona` enum('Urbana','Rural') DEFAULT NULL,
  `departamento_id` int(11) DEFAULT NULL,
  `ciudad_id` int(11) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `barrio` varchar(100) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `celular` varchar(50) DEFAULT NULL,
  `email_personal` varchar(100) DEFAULT NULL,
  `email_institucional` varchar(100) DEFAULT NULL,
  `tipo_matricula` enum('Nuevo','Antiguo','Repitente') DEFAULT NULL,
  `colegio_origen` varchar(100) DEFAULT NULL,
  `naturaleza_colegio_origen` enum('Oficial','Privado') DEFAULT NULL,
  `afiliacion_salud` varchar(100) DEFAULT NULL,
  `afiliacion_salud_detalle` varchar(100) DEFAULT NULL,
  `estrato` int(11) DEFAULT NULL,
  `tipo_sangre` varchar(10) DEFAULT NULL,
  `sisben` decimal(5,2) DEFAULT NULL,
  `carnet_sisben` varchar(50) DEFAULT NULL,
  `subsidiado` tinyint(1) DEFAULT 0,
  `proviene_bienestar` tinyint(1) DEFAULT 0,
  `srpa` tinyint(1) DEFAULT 0,
  `madre_cabeza_hogar` tinyint(1) DEFAULT 0,
  `hijo_desmovilizado` tinyint(1) DEFAULT 0,
  `desmovilizado` tinyint(1) DEFAULT 0,
  `discapacidad_transtorno` tinyint(1) DEFAULT 0,
  `discapacidad_detalle` text DEFAULT NULL,
  `capacidades_excepcionales` tinyint(1) DEFAULT 0,
  `capacidades_detalle` text DEFAULT NULL,
  `desplazado` tinyint(1) DEFAULT 0,
  `ciudad_expulsor` varchar(50) DEFAULT NULL,
  `afrocolombiano` tinyint(1) DEFAULT 0,
  `etnia` varchar(100) DEFAULT NULL,
  `etnia_detalle` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `estudiantes`
--

INSERT INTO `estudiantes` (`id`, `colegio_id`, `fecha_matricula`, `codigo_estudiante`, `estado`, `clave_acceso_estudiante`, `clave_acceso_acudiente`, `acepta_politica_privacidad`, `autorizacion_imagen_firmante`, `tipo_identificacion`, `identificacion`, `ciudad_expedicion`, `fecha_expedicion`, `primer_apellido`, `segundo_apellido`, `primer_nombre`, `segundo_nombre`, `fecha_nacimiento`, `ciudad_nacimiento`, `genero`, `foto_url`, `sede_id`, `nivel_id`, `jornada_id`, `grado_id`, `grupo_id`, `modalidad`, `zona`, `departamento_id`, `ciudad_id`, `direccion`, `barrio`, `telefono`, `celular`, `email_personal`, `email_institucional`, `tipo_matricula`, `colegio_origen`, `naturaleza_colegio_origen`, `afiliacion_salud`, `afiliacion_salud_detalle`, `estrato`, `tipo_sangre`, `sisben`, `carnet_sisben`, `subsidiado`, `proviene_bienestar`, `srpa`, `madre_cabeza_hogar`, `hijo_desmovilizado`, `desmovilizado`, `discapacidad_transtorno`, `discapacidad_detalle`, `capacidades_excepcionales`, `capacidades_detalle`, `desplazado`, `ciudad_expulsor`, `afrocolombiano`, `etnia`, `etnia_detalle`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 'EST-2025-001', 'Matriculado', '$2y$10$i5sR3xWqO8CR1yD7nA9V2hL8i0M2n3O4p5Q6r7S8t9U0v1wX2Y3z4A5', '$2y$10$j6tS4yXrP9DS2zE8oB0w3iM9j1N3o4P5q6R7s8T9u0V1wX2Y3z4A5B6', 0, NULL, NULL, '1001456789', NULL, NULL, 'López', 'Martínez', 'María', 'José', NULL, NULL, NULL, NULL, 1, NULL, 1, 5, 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, 0, NULL, 0, NULL, 0, NULL, 0, NULL, NULL, '2025-10-27 13:57:05', '2025-10-27 13:57:05'),
(2, 1, NULL, 'EST-2025-002', 'Matriculado', '$2y$10$k7uT5zYsQ0ET3zF9pC1x4jN0k2O4p5Q6r7S8t9u0V1wX2Y3z4A5B6C7', '$2y$10$l8vU6aZtR1FU4zG0qD2y5kO1l3P5q6R7s8T9u0V1wX2Y3z4A5B6C7D8', 0, NULL, NULL, '1001987654', NULL, NULL, 'Martínez', 'Sánchez', 'Pedro', 'Andrés', NULL, NULL, NULL, NULL, 1, NULL, 1, 1, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, 0, NULL, 0, NULL, 0, NULL, 0, NULL, NULL, '2025-10-27 13:57:05', '2025-10-27 13:57:05');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estudiante_acudiente`
--

CREATE TABLE `estudiante_acudiente` (
  `id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `acudiente_id` int(11) NOT NULL,
  `principal` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `estudiante_acudiente` ADD PRIMARY KEY (`id`);
ALTER TABLE `estudiante_acudiente` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_analisis_competencia`
--

CREATE TABLE `examview_analisis_competencia` (
  `id` int(11) NOT NULL,
  `resultado_examen_id` int(11) NOT NULL,
  `competencia_id` int(11) NOT NULL,
  `total_preguntas` int(11) NOT NULL DEFAULT 0,
  `preguntas_correctas` int(11) NOT NULL DEFAULT 0,
  `porcentaje_acierto` decimal(5,2) DEFAULT 0.00,
  `nivel_logro` enum('Insuficiente','Básico','Adecuado','Superior') DEFAULT 'Insuficiente',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_analisis_grupo`
--

CREATE TABLE `examview_analisis_grupo` (
  `id` int(11) NOT NULL,
  `programacion_id` int(11) NOT NULL,
  `competencia_id` int(11) NOT NULL,
  `total_estudiantes` int(11) NOT NULL DEFAULT 0,
  `promedio_grupo` decimal(5,2) DEFAULT 0.00,
  `desviacion_estandar` decimal(5,2) DEFAULT 0.00,
  `nota_maxima` decimal(5,2) DEFAULT 0.00,
  `nota_minima` decimal(5,2) DEFAULT 0.00,
  `porcentaje_superior` decimal(5,2) DEFAULT 0.00,
  `porcentaje_adecuado` decimal(5,2) DEFAULT 0.00,
  `porcentaje_basico` decimal(5,2) DEFAULT 0.00,
  `porcentaje_insuficiente` decimal(5,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_archivos_escaneados`
--

CREATE TABLE `examview_archivos_escaneados` (
  `id` int(11) NOT NULL,
  `programacion_id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `nombre_archivo` varchar(255) NOT NULL,
  `ruta_archivo` varchar(500) NOT NULL,
  `tipo_archivo` varchar(50) DEFAULT 'application/pdf',
  `tamano_archivo` int(11) DEFAULT NULL,
  `fecha_subida` datetime NOT NULL,
  `procesado` tinyint(1) DEFAULT 0,
  `resultado_procesamiento` text DEFAULT NULL,
  `subido_por` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_banco_preguntas`
--

CREATE TABLE `examview_banco_preguntas` (
  `id` int(11) NOT NULL,
  `area_id` int(11) NOT NULL,
  `competencia_id` int(11) NOT NULL,
  `componente_id` int(11) NOT NULL,
  `grado_id` int(11) NOT NULL,
  `enunciado` longtext NOT NULL,
  `opcion_a` longtext NOT NULL,
  `opcion_b` longtext NOT NULL,
  `opcion_c` longtext DEFAULT NULL,
  `opcion_d` longtext DEFAULT NULL,
  `respuesta_correcta` enum('A','B','C','D') NOT NULL,
  `dificultad` enum('Baja','Media','Alta') DEFAULT 'Media',
  `tipo_pregunta` enum('Selección Múltiple','Falso/Verdadero','Completar','Emparejamiento') DEFAULT 'Selección Múltiple',
  `justificacion` longtext DEFAULT NULL,
  `tema` varchar(200) DEFAULT NULL,
  `estado` enum('Activa','Inactiva','Revisión') DEFAULT 'Activa',
  `creado_por` int(11) DEFAULT NULL,
  `revisado_por` int(11) DEFAULT NULL,
  `fecha_revision` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_competencia`
--

CREATE TABLE `examview_competencia` (
  `id` int(11) NOT NULL,
  `area_id` int(11) NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `nombre` varchar(200) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `tipo_competencia` enum('Saber','Hacer','Ser') DEFAULT 'Saber',
  `estado` enum('Activa','Inactiva') DEFAULT 'Activa',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `examview_competencia`
--

INSERT INTO `examview_competencia` (`id`, `area_id`, `codigo`, `nombre`, `descripcion`, `tipo_competencia`, `estado`, `created_at`) VALUES
(1, 2, 'LEN_COMP_1', 'Comprensión e interpretación textual', 'Entiende, analiza e infiere información de diferentes tipos de texto', 'Saber', 'Activa', '2025-11-08 01:32:43'),
(2, 2, 'LEN_COMP_2', 'Uso del lenguaje', 'Emplea el lenguaje adecuadamente en contextos comunicativos y reconoce su estructura', 'Hacer', 'Activa', '2025-11-08 01:32:43'),
(3, 2, 'LEN_COMP_3', 'Reflexión sobre el contenido y la forma del texto', 'Analiza el propósito, la intención comunicativa y los recursos expresivos del autor', 'Ser', 'Activa', '2025-11-08 01:32:43'),
(4, 9, 'ING_COMP_1', 'Comprensión de lectura (Reading)', 'Comprende ideas principales y detalles en textos cortos', 'Saber', 'Activa', '2025-11-08 01:32:43'),
(5, 9, 'ING_COMP_2', 'Comprensión auditiva (Listening)', 'Reconoce información específica en mensajes orales', 'Saber', 'Activa', '2025-11-08 01:32:43'),
(6, 9, 'ING_COMP_3', 'Expresión escrita (Writing)', 'Produce frases y párrafos simples con sentido', 'Hacer', 'Activa', '2025-11-08 01:32:43'),
(7, 9, 'ING_COMP_4', 'Expresión oral (Speaking)', 'Interactúa en conversaciones sencillas sobre temas familiares', 'Hacer', 'Activa', '2025-11-08 01:32:43'),
(8, 9, 'ING_COMP_5', 'Uso del idioma (Use of English)', 'Aplica gramática y vocabulario en contexto', 'Ser', 'Activa', '2025-11-08 01:32:43'),
(9, 1, 'MAT_COMP_1', 'Razonamiento y argumentación', 'Formular conjeturas, justificar resultados y usar el pensamiento lógico', 'Saber', 'Activa', '2025-11-08 01:32:43'),
(10, 1, 'MAT_COMP_2', 'Planteamiento y resolución de problemas', 'Usar conceptos matemáticos para resolver situaciones reales o hipotéticas', 'Hacer', 'Activa', '2025-11-08 01:32:43'),
(11, 1, 'MAT_COMP_3', 'Comunicación, representación y modelación', 'Representar relaciones y comunicar ideas mediante lenguaje simbólico, gráfico o numérico', 'Ser', 'Activa', '2025-11-08 01:32:43'),
(12, 3, 'CN_COMP_1', 'Uso comprensivo del conocimiento científico', 'Aplica conceptos científicos para explicar fenómenos naturales', 'Saber', 'Activa', '2025-11-08 01:32:44'),
(13, 3, 'CN_COMP_2', 'Explicación de fenómenos', 'Propone explicaciones basadas en evidencia y modelos científicos', 'Hacer', 'Activa', '2025-11-08 01:32:44'),
(14, 3, 'CN_COMP_3', 'Indagación', 'Formula preguntas, interpreta datos y argumenta conclusiones científicas', 'Ser', 'Activa', '2025-11-08 01:32:44'),
(15, 4, 'CS_COMP_1', 'Pensamiento social', 'Comprende hechos sociales, históricos, geográficos y económicos desde su contexto', 'Saber', 'Activa', '2025-11-08 01:32:44'),
(16, 4, 'CS_COMP_2', 'Interpretación y análisis de perspectivas', 'Analiza distintas posturas, intereses y visiones de un hecho social', 'Hacer', 'Activa', '2025-11-08 01:32:44'),
(17, 4, 'CS_COMP_3', 'Pensamiento reflexivo y sistémico', 'Establece relaciones entre causas, consecuencias y dimensiones de los fenómenos sociales', 'Ser', 'Activa', '2025-11-08 01:32:44');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_examen`
--

CREATE TABLE `examview_examen` (
  `id` int(11) NOT NULL,
  `tipo_examen_id` int(11) DEFAULT NULL,
  `codigo_examen` varchar(50) NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `grado_id` int(11) NOT NULL,
  `area_id` int(11) NOT NULL,
  `fecha_aplicacion` date DEFAULT NULL,
  `duracion_minutos` int(11) DEFAULT 60,
  `numero_preguntas` int(11) DEFAULT 0,
  `puntaje_total` decimal(7,2) DEFAULT 100.00,
  `instrucciones` text DEFAULT NULL,
  `estado` enum('Borrador','Programado','Aplicado','Calificado') DEFAULT 'Borrador',
  `creado_por` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `modalidad` enum('Online','Físico','Mixto','Red Local') NOT NULL DEFAULT 'Online',
  `aleatorio_preguntas` tinyint(1) DEFAULT 0,
  `aleatorio_opciones` tinyint(1) DEFAULT 0,
  `mostrar_resultados` tinyint(1) DEFAULT 1,
  `permitir_retroceso` tinyint(1) DEFAULT 1,
  `periodo_id` int(11) DEFAULT NULL,
  `version_etiqueta` varchar(50) DEFAULT NULL,
  `version_padre_id` int(11) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  INDEX `idx_examen_periodo` (`periodo_id`),
  INDEX `idx_examen_version_padre` (`version_padre_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_examen_preguntas`
--

CREATE TABLE `examview_examen_preguntas` (
  `id` int(11) NOT NULL,
  `examen_id` int(11) NOT NULL,
  `pregunta_id` int(11) NOT NULL,
  `orden` int(11) DEFAULT 0,
  `puntaje` decimal(5,2) DEFAULT 1.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `examview_examen_preguntas` ADD PRIMARY KEY (`id`);
ALTER TABLE `examview_examen_preguntas` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_formato_escaner`
--

CREATE TABLE `examview_formato_escaner` (
  `id` int(11) NOT NULL,
  `examen_id` int(11) NOT NULL,
  `codigo_formato` varchar(50) NOT NULL,
  `configuracion` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`configuracion`)),
  `ruta_plantilla` varchar(255) DEFAULT NULL,
  `creado_por` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `examview_formato_escaner` ADD PRIMARY KEY (`id`);
ALTER TABLE `examview_formato_escaner` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_programacion`
--

CREATE TABLE `examview_programacion` (
  `id` int(11) NOT NULL,
  `examen_id` int(11) NOT NULL,
  `grado_id` int(11) NOT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `docente_id` int(11) NOT NULL,
  `fecha_programada` datetime NOT NULL,
  `duracion_minutos` int(11) NOT NULL,
  `salon` varchar(100) DEFAULT NULL,
  `instrucciones_adicionales` text DEFAULT NULL,
  `estado` enum('Programado','En Progreso','Finalizado','Cancelado') DEFAULT 'Programado',
  `codigo_acceso` varchar(50) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_respuesta_estudiante`
--

CREATE TABLE `examview_respuesta_estudiante` (
  `id` int(11) NOT NULL,
  `examen_id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `pregunta_id` int(11) NOT NULL,
  `respuesta_seleccionada` enum('A','B','C','D') DEFAULT NULL,
  `es_correcta` tinyint(1) DEFAULT 0,
  `puntaje_obtenido` decimal(5,2) DEFAULT 0.00,
  `tiempo_respuesta` int(11) DEFAULT 0,
  `fecha_respuesta` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `examview_respuesta_estudiante` ADD PRIMARY KEY (`id`);
ALTER TABLE `examview_respuesta_estudiante` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_resultado_examen`
--

CREATE TABLE `examview_resultado_examen` (
  `id` int(11) NOT NULL,
  `examen_id` int(11) NOT NULL,
  `programacion_id` int(11) DEFAULT NULL,
  `sesion_id` int(11) DEFAULT NULL,
  `estudiante_id` int(11) NOT NULL,
  `puntaje_total` decimal(7,2) DEFAULT 0.00,
  `porcentaje` decimal(5,2) DEFAULT 0.00,
  `preguntas_correctas` int(11) DEFAULT 0,
  `preguntas_incorrectas` int(11) DEFAULT 0,
  `preguntas_sin_responder` int(11) DEFAULT 0,
  `tiempo_empleado` int(11) DEFAULT 0,
  `fecha_finalizacion` timestamp NULL DEFAULT NULL,
  `nivel_desempeno` enum('Insuficiente','Satisfactorio','Excelente') DEFAULT 'Insuficiente',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `numero_intento` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_sesion`
--

CREATE TABLE `examview_sesion` (
  `id` int(11) NOT NULL,
  `programacion_id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime DEFAULT NULL,
  `tiempo_empleado` int(11) DEFAULT NULL,
  `estado` enum('Iniciado','En Progreso','Finalizado','Abandonado') DEFAULT 'Iniciado',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `numero_intento` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examview_tipo_examen`
--

CREATE TABLE `examview_tipo_examen` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `modalidad` enum('Online','Físico','Mixto','Red Local') NOT NULL DEFAULT 'Online',
  `requiere_escaneo` tinyint(1) DEFAULT 0,
  `requiere_supervision` tinyint(1) DEFAULT 0,
  `tiempo_maximo` int(11) DEFAULT NULL,
  `intentos_permitidos` int(11) DEFAULT 1,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `examview_tipo_examen`
--

INSERT INTO `examview_tipo_examen` (`id`, `nombre`, `descripcion`, `modalidad`, `requiere_escaneo`, `requiere_supervision`, `tiempo_maximo`, `intentos_permitidos`, `activo`, `created_at`) VALUES
(1, 'Examen Parcial', 'Evaluación de período académico', 'Online', 0, 1, NULL, 1, 1, '2025-11-07 14:30:22'),
(2, 'Examen Final', 'Evaluación final del período', 'Online', 0, 1, NULL, 1, 1, '2025-11-07 14:30:22'),
(3, 'Quiz Rápido', 'Evaluación corta y rápida', 'Online', 0, 0, NULL, 1, 1, '2025-11-07 14:30:22'),
(4, 'Taller', 'Evaluación práctica', 'Físico', 1, 0, NULL, 1, 1, '2025-11-07 14:30:22'),
(5, 'Proyecto', 'Trabajo de investigación', 'Mixto', 1, 0, NULL, 1, 1, '2025-11-07 14:30:22'),
(6, 'Examen Diagnóstico', 'Evaluación inicial de conocimientos', 'Online', 0, 0, 60, 1, 1, '2025-11-07 14:30:22'),
(7, 'Autoevaluación', 'Evaluación para práctica del estudiante', 'Online', 0, 0, 45, 3, 1, '2025-11-07 14:30:22'),
(8, 'Examen Sostenible', 'Evaluación con múltiples intentos', 'Online', 0, 0, 90, 2, 1, '2025-11-07 14:30:22'),
(9, 'Examen en Red Local', 'Evaluación aplicada en red local sin conexión a Internet. Requiere servidor local.', 'Red Local', 0, 1, 120, 1, 1, '2025-11-07 14:30:22'),
(10, 'Examen en Papel', 'Evaluación en papel con hoja de respuestas y calificación automática mediante escáner.', 'Físico', 1, 1, 90, 1, 1, '2025-11-07 14:30:22');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `grados`
--

CREATE TABLE `grados` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `nivel_id` int(11) DEFAULT NULL,
  `orden` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `grados`
--

INSERT INTO `grados` (`id`, `nombre`, `nivel_id`, `orden`) VALUES
(1, 'Pre Jardin', 1, 1),
(2, 'Jardín', 1, 2),
(3, 'Transición', 1, 3),
(4, 'Primero', 2, 1),
(5, 'Segundo', 2, 2),
(6, 'Tercero', 2, 3),
(7, 'Cuarto', 2, 4),
(8, 'Quinto', 2, 5),
(9, 'Sexto', 3, 1),
(10, 'Septimo', 3, 2),
(11, 'Octavo', 3, 3),
(12, 'Noveno', 3, 4),
(13, 'Decimo', 4, 1),
(14, 'Undecimo', 4, 2);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `grupos`
--

CREATE TABLE `grupos` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `sede_id` int(11) DEFAULT NULL,
  `jornada_id` int(11) DEFAULT NULL,
  `grado_id` int(11) DEFAULT NULL,
  `capacidad` int(11) DEFAULT 30
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `grupos`
--

INSERT INTO `grupos` (`id`, `nombre`, `sede_id`, `jornada_id`, `grado_id`, `capacidad`) VALUES
(1, 'PJ-01', 1, 1, 1, 20),
(2, 'JAR-01', 1, 1, 2, 20),
(3, 'TRAN-01', 1, 1, 3, 20),
(4, 'TRAN-02', 1, 1, 3, 20),
(5, '1-01', 2, 1, 4, 30),
(6, '1-02', 2, 1, 4, 30),
(7, '2-01', 2, 1, 5, 30),
(8, '2-02', 2, 1, 5, 30),
(9, '3-01', 2, 1, 6, 30),
(10, '3-02', 2, 1, 6, 30),
(11, '4-01', 2, 1, 7, 30),
(12, '5-01', 2, 1, 8, 30),
(13, '5-02', 2, 1, 8, 30),
(14, '6-01', 3, 1, 9, 37),
(15, '7-01', 3, 1, 10, 38),
(16, '8-01', 3, 1, 11, 38),
(17, '9-01', 3, 1, 12, 37),
(18, '10-01', 3, 1, 13, 30),
(19, '11-01', 3, 1, 14, 30);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horarios`
--

CREATE TABLE `horarios` (
  `id` int(11) NOT NULL,
  `carga_id` int(11) NOT NULL,
  `dia_semana` enum('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado') NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `salon_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `horarios` ADD PRIMARY KEY (`id`);
ALTER TABLE `horarios` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `jornada`
--

CREATE TABLE `jornada` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `jornada`
--

INSERT INTO `jornada` (`id`, `nombre`) VALUES
(1, 'Mañana'),
(2, 'Tarde');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `nivel`
--

CREATE TABLE `nivel` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `orden` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `nivel` ADD PRIMARY KEY (`id`);
ALTER TABLE `nivel` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Volcado de datos para la tabla `nivel`
--

INSERT INTO `nivel` (`id`, `nombre`, `orden`) VALUES
(1, 'Pre Escolar', 1),
(2, 'Primaria', 2),
(3, 'Secundaria', 3),
(4, 'Media', 4);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `nota_actividad`
--



-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `nota_periodo`
--



-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notification_queue`
--

CREATE TABLE `notification_queue` (
  `id` int(11) NOT NULL,
  `plantilla_id` int(11) DEFAULT NULL,
  `destinatario_usuario_id` int(11) DEFAULT NULL,
  `destinatario_email` varchar(255) DEFAULT NULL,
  `destinatario_celular` varchar(50) DEFAULT NULL,
  `canal` enum('email','sms','push') DEFAULT 'email',
  `asunto` varchar(255) DEFAULT NULL,
  `cuerpo` text DEFAULT NULL,
  `datos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`datos`)),
  `estado` enum('pendiente','enviado','error') DEFAULT 'pendiente',
  `intento` int(11) DEFAULT 0,
  `last_error` text DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `enviado_en` timestamp NULL DEFAULT NULL,
  `enviado_por` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `notification_queue` ADD PRIMARY KEY (`id`);
ALTER TABLE `notification_queue` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notification_template`
--

CREATE TABLE `notification_template` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `asunto` varchar(255) NOT NULL,
  `cuerpo` text NOT NULL,
  `canal` enum('email','sms','push') DEFAULT 'email',
  `creado_por` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `notification_template` ADD PRIMARY KEY (`id`);
ALTER TABLE `notification_template` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `parcelador`
--

CREATE TABLE `parcelador` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `grado_id` int(11) DEFAULT NULL,
  `area_id` int(11) DEFAULT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `periodo_id` int(11) DEFAULT NULL,
  `fecha_inicial` date DEFAULT NULL,
  `fecha_final` date DEFAULT NULL,
  `hora` time DEFAULT NULL,
  `clase_id` int(11) DEFAULT NULL,
  `actividades` text DEFAULT NULL,
  `recursos` text DEFAULT NULL,
  `actividades_evaluacion` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `ejecutada` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `parcelador` ADD PRIMARY KEY (`id`);
ALTER TABLE `parcelador` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `periodo`
--

CREATE TABLE `periodo` (
  `id` int(11) NOT NULL,
  `nombre` varchar(20) NOT NULL,
  `anio_id` int(11) NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `estado` enum('Activo','Inactivo') DEFAULT 'Activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `periodo` ADD PRIMARY KEY (`id`);
ALTER TABLE `periodo` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Volcado de datos para la tabla `periodo`
--

INSERT INTO `periodo` (`id`, `nombre`, `anio_id`, `fecha_inicio`, `fecha_fin`, `estado`, `created_at`) VALUES
(1, 'Primer Periodo', 1, '2025-01-20', '2025-04-10', 'Activo', '2025-10-27 13:34:06');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `periodo_configuracion`
--

CREATE TABLE `periodo_configuracion` (
  `id` int(11) NOT NULL,
  `periodo_id` int(11) NOT NULL,
  `siee_id` int(11) DEFAULT NULL,
  `docentes_habilitados` tinyint(1) DEFAULT 1,
  `mostrar_parciales_padres` tinyint(1) DEFAULT 1,
  `permitir_recuperacion` tinyint(1) DEFAULT 1,
  `reglas_recuperacion` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`reglas_recuperacion`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `periodo_configuracion` ADD PRIMARY KEY (`id`);
ALTER TABLE `periodo_configuracion` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `piar_anexo1`
--

CREATE TABLE `piar_anexo1` (
  `id` int(11) NOT NULL,
  `piar_id` int(11) NOT NULL,
  `institucion_educativa` varchar(255) DEFAULT NULL,
  `medio_transporte` varchar(100) DEFAULT NULL,
  `distancia_institucion` varchar(50) DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `ciudad` varchar(100) DEFAULT NULL,
  `departamento` varchar(100) DEFAULT NULL,
  `persona_diligencia` varchar(100) DEFAULT NULL,
  `rol_persona_diligencia` varchar(100) DEFAULT NULL,
  `bajo_proteccion` tinyint(1) DEFAULT 0,
  `lugar_proteccion` varchar(255) DEFAULT NULL,
  `pertenece_grupo_etnico` tinyint(1) DEFAULT 0,
  `grupo_etnico_detalle` varchar(100) DEFAULT NULL,
  `victima_conflicto_armado` tinyint(1) DEFAULT 0,
  `registro_victima_conflicto` enum('Sí','No','No aplica') DEFAULT NULL,
  `sistema_salud` varchar(100) DEFAULT NULL,
  `eps_nombre` varchar(100) DEFAULT NULL,
  `lugar_emergencia` varchar(255) DEFAULT NULL,
  `atencion_salud` tinyint(1) DEFAULT 0,
  `frecuencia_atencion` varchar(50) DEFAULT NULL,
  `diagnostico_medico` tinyint(1) DEFAULT 0,
  `diagnostico_descripcion` text DEFAULT NULL,
  `atendido_sector_salud` tinyint(1) DEFAULT 0,
  `asiste_terapias` tinyint(1) DEFAULT 0,
  `terapias_descripcion` text DEFAULT NULL,
  `tratamiento_medico` tinyint(1) DEFAULT 0,
  `tratamiento_descripcion` text DEFAULT NULL,
  `consume_medicamentos` tinyint(1) DEFAULT 0,
  `medicamentos_descripcion` text DEFAULT NULL,
  `frecuencia_horario` varchar(255) DEFAULT NULL,
  `usa_elementos_apoyo` tinyint(1) DEFAULT 0,
  `elementos_apoyo_detalle` text DEFAULT NULL,
  `nombre_madre` varchar(100) DEFAULT NULL,
  `ocupacion_madre` varchar(100) DEFAULT NULL,
  `telefono_madre` varchar(20) DEFAULT NULL,
  `nivel_educativo_madre` varchar(50) DEFAULT NULL,
  `nombre_padre` varchar(100) DEFAULT NULL,
  `ocupacion_padre` varchar(100) DEFAULT NULL,
  `telefono_padre` varchar(20) DEFAULT NULL,
  `nivel_educativo_padre` varchar(50) DEFAULT NULL,
  `cuidador_principal` varchar(100) DEFAULT NULL,
  `parentesco_cuidador` varchar(50) DEFAULT NULL,
  `nivel_educativo_cuidador` varchar(50) DEFAULT NULL,
  `telefono_cuidador` varchar(20) DEFAULT NULL,
  `email_cuidador` varchar(100) DEFAULT NULL,
  `numero_hermanos` int(11) DEFAULT 0,
  `personas_con_vive` text DEFAULT NULL,
  `apoyos_crianza` text DEFAULT NULL,
  `subsidio_familia` tinyint(1) DEFAULT 0,
  `subsidio_descripcion` text DEFAULT NULL,
  `trayectoria_educativa` text DEFAULT NULL,
  `vinculado_otra_ie` tinyint(1) DEFAULT 0,
  `otras_ie_detalle` text DEFAULT NULL,
  `ultimo_grado_cursado` varchar(50) DEFAULT NULL,
  `ultimo_grado_aprobado` tinyint(1) DEFAULT 0,
  `observaciones_escolares` text DEFAULT NULL,
  `recibe_informe_precedente` tinyint(1) DEFAULT 0,
  `institucion_procedencia` varchar(255) DEFAULT NULL,
  `programas_complementarios` tinyint(1) DEFAULT 0,
  `programas_descripcion` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `piar_anexo1` ADD PRIMARY KEY (`id`);
ALTER TABLE `piar_anexo1` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `piar_anexo2`
--

CREATE TABLE `piar_anexo2` (
  `id` int(11) NOT NULL,
  `piar_id` int(11) NOT NULL,
  `periodo_id` int(11) DEFAULT NULL,
  `institucion_educativa` varchar(255) DEFAULT NULL,
  `sede` varchar(255) DEFAULT NULL,
  `jornada` varchar(100) DEFAULT NULL,
  `docentes_elaboran` text DEFAULT NULL,
  `cargos_docentes` text DEFAULT NULL,
  `caracteristicas_estudiante` text DEFAULT NULL,
  `descripcion_habilidades` text DEFAULT NULL,
  `objetivos_propositos` text DEFAULT NULL,
  `barreras_contexto` text DEFAULT NULL,
  `ajustes_razonables` longtext DEFAULT NULL,
  `evaluacion_ajustes` text DEFAULT NULL,
  `convivencia` text DEFAULT NULL,
  `socializacion` text DEFAULT NULL,
  `participacion` text DEFAULT NULL,
  `autonomia` text DEFAULT NULL,
  `autocontrol` text DEFAULT NULL,
  `recomendaciones_mejoramiento` text DEFAULT NULL,
  `acciones_familia` text DEFAULT NULL,
  `estrategias_familia` text DEFAULT NULL,
  `acciones_docentes` text DEFAULT NULL,
  `estrategias_docentes` text DEFAULT NULL,
  `acciones_directivos` text DEFAULT NULL,
  `estrategias_directivos` text DEFAULT NULL,
  `acciones_administrativos` text DEFAULT NULL,
  `estrategias_administrativos` text DEFAULT NULL,
  `acciones_pares` text DEFAULT NULL,
  `estrategias_pares` text DEFAULT NULL,
  `observaciones_finales` text DEFAULT NULL,
  `estado` varchar(50) NOT NULL DEFAULT 'Activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `piar_anexo2` ADD PRIMARY KEY (`id`);
ALTER TABLE `piar_anexo2` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `piar_anexo3`
--

CREATE TABLE `piar_anexo3` (
  `id` int(11) NOT NULL,
  `piar_id` int(11) NOT NULL,
  `familiar1_nombre` varchar(100) DEFAULT NULL,
  `familiar1_parentesco` varchar(50) DEFAULT NULL,
  `familiar2_nombre` varchar(100) DEFAULT NULL,
  `familiar2_parentesco` varchar(50) DEFAULT NULL,
  `compromisos_familia` text DEFAULT NULL,
  `actividades_casa` text DEFAULT NULL,
  `actividad1_nombre` varchar(100) DEFAULT NULL,
  `actividad1_descripcion` text DEFAULT NULL,
  `actividad1_frecuencia` enum('Diaria','Semanal','Periódica') DEFAULT NULL,
  `actividad2_nombre` varchar(100) DEFAULT NULL,
  `actividad2_descripcion` text DEFAULT NULL,
  `actividad2_frecuencia` enum('Diaria','Semanal','Periódica') DEFAULT NULL,
  `actividad3_nombre` varchar(100) DEFAULT NULL,
  `actividad3_descripcion` text DEFAULT NULL,
  `actividad3_frecuencia` enum('Diaria','Semanal','Periódica') DEFAULT NULL,
  `actividad4_nombre` varchar(100) DEFAULT NULL,
  `actividad4_descripcion` text DEFAULT NULL,
  `actividad4_frecuencia` enum('Diaria','Semanal','Periódica') DEFAULT NULL,
  `actividad5_nombre` varchar(100) DEFAULT NULL,
  `actividad5_descripcion` text DEFAULT NULL,
  `actividad5_frecuencia` enum('Diaria','Semanal','Periódica') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `piar_docentes`
--

CREATE TABLE `piar_docentes` (
  `id` int(11) NOT NULL,
  `piar_id` int(11) NOT NULL,
  `docente_id` int(11) NOT NULL,
  `cargo_docente` varchar(100) DEFAULT NULL,
  `principal` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `piar_firmas`
--

CREATE TABLE `piar_firmas` (
  `id` int(11) NOT NULL,
  `piar_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `tipo_firma` varchar(50) NOT NULL COMMENT 'Estudiante, Acudiente, Docente, Directivo',
  `fecha_firma` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `piar_principal`
--

CREATE TABLE `piar_principal` (
  `id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `codigo_piar` int(10) UNSIGNED NOT NULL,
  `fecha_elaboracion` date NOT NULL,
  `estado` enum('En Proceso','Activo','Finalizado','Suspendido') DEFAULT 'En Proceso',
  `periodo_academico_id` int(11) NOT NULL,
  `docente_responsable_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `piar_principal`
--

INSERT INTO `piar_principal` (`id`, `estudiante_id`, `codigo_piar`, `fecha_elaboracion`, `estado`, `periodo_academico_id`, `docente_responsable_id`, `created_at`, `updated_at`) VALUES
(1, 2, 2025001, '2025-02-15', 'Activo', 1, 2, '2025-10-27 13:57:05', '2025-11-06 23:41:46');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `piar_seguimiento`
--

CREATE TABLE `piar_seguimiento` (
  `id` int(11) NOT NULL,
  `piar_id` int(11) NOT NULL,
  `fecha_seguimiento` date NOT NULL,
  `responsable_id` int(11) NOT NULL,
  `avances_logrados` text NOT NULL,
  `dificultades_presentadas` text DEFAULT NULL,
  `estrategias_ajustadas` text DEFAULT NULL,
  `evidencias` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`evidencias`)),
  `recomendaciones` text DEFAULT NULL,
  `proxima_revision` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `plan_estudios`
--

CREATE TABLE `plan_estudios` (
  `id` int(11) NOT NULL,
  `nivel_id` int(11) NOT NULL,
  `grado_id` int(11) NOT NULL,
  `area_id` int(11) NOT NULL,
  `intensidad_horaria` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `plan_estudios` ADD PRIMARY KEY (`id`);
ALTER TABLE `plan_estudios` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `plan_recuperacion`
--



-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `psicologia_agenda`
--

CREATE TABLE `psicologia_agenda` (
  `id` int(11) NOT NULL,
  `psicologo_id` int(11) NOT NULL,
  `estudiante_id` int(11) DEFAULT NULL,
  `fecha_cita` datetime NOT NULL,
  `tipo_actividad` enum('Sesión Individual','Sesión Grupal','Entrevista Familiar','Reunión Docentes','Otra Actividad') NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` enum('Programada','Realizada','Cancelada','Reprogramada') DEFAULT 'Programada',
  `observaciones` text DEFAULT NULL,
  `remision_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `psicologia_historia_clinica`
--

CREATE TABLE `psicologia_historia_clinica` (
  `id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `psicologo_asignado_id` int(11) NOT NULL,
  `remision_id` int(11) DEFAULT NULL,
  `fecha_apertura` date NOT NULL,
  `fecha_cierre` date DEFAULT NULL,
  `estado` enum('Activa','Inactiva','Cerrada') DEFAULT 'Activa',
  `motivo_consulta_principal` text DEFAULT NULL,
  `resumen_historial` text DEFAULT NULL,
  `evolucion_clinica` text DEFAULT NULL,
  `diagnosticos_principales` text DEFAULT NULL,
  `planes_tratamiento` text DEFAULT NULL,
  `documentos_clinicos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`documentos_clinicos`)),
  `documentos_adjuntos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`documentos_adjuntos`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `psicologia_informes_estudiante`
--

CREATE TABLE `psicologia_informes_estudiante` (
  `id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `psicologo_id` int(11) NOT NULL,
  `tipo_informe` enum('Inicial','Seguimiento','Final','Evaluación Externa') NOT NULL,
  `fecha_informe` date NOT NULL,
  `resumen_ejecutivo` text DEFAULT NULL,
  `antecedentes_relevantes` text DEFAULT NULL,
  `evaluaciones_realizadas` text DEFAULT NULL,
  `diagnosticos` text DEFAULT NULL,
  `plan_intervencion` text DEFAULT NULL,
  `recomendaciones` text DEFAULT NULL,
  `documentos_adjuntos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`documentos_adjuntos`)),
  `estado` enum('Borrador','Finalizado','Compartido') DEFAULT 'Borrador',
  `compartido_con` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`compartido_con`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `psicologia_info_confidencial`
--

CREATE TABLE `psicologia_info_confidencial` (
  `id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `psicologo_id` int(11) NOT NULL,
  `reporte_docente_id` int(11) DEFAULT NULL,
  `fecha_registro` date NOT NULL,
  `tipo_informacion` enum('Historia Familiar','Aspectos Emocionales','Evaluaciones Psicológicas','Diagnósticos','Otros') NOT NULL,
  `descripcion` text NOT NULL,
  `documentos_adjuntos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`documentos_adjuntos`)),
  `nivel_confidencialidad` enum('Alto','Muy Alto') DEFAULT 'Alto',
  `permisos_acceso` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`permisos_acceso`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `psicologia_remisiones`
--

CREATE TABLE `psicologia_remisiones` (
  `id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `docente_remitente_id` int(11) NOT NULL,
  `fecha_remision` date NOT NULL,
  `motivo_remision` enum('Problemas Conducta','Dificultades Aprendizaje','Problemas Emocionales','Situación Familiar','Relación con Pares','Otro') NOT NULL,
  `descripcion_situacion` text NOT NULL,
  `observaciones_docente` text DEFAULT NULL,
  `acciones_realizadas` text DEFAULT NULL,
  `urgencia` enum('Baja','Media','Alta') DEFAULT 'Media',
  `estado` enum('Pendiente','En Proceso','Atendida','Cerrada') DEFAULT 'Pendiente',
  `documentos_adjuntos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`documentos_adjuntos`)),
  `psicologo_asignado_id` int(11) DEFAULT NULL,
  `historia_clinica_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `psicologia_reportes_docentes`
--

CREATE TABLE `psicologia_reportes_docentes` (
  `id` int(11) NOT NULL,
  `seguimiento_id` int(11) NOT NULL,
  `docente_destinatario_id` int(11) NOT NULL,
  `fecha_reporte` date NOT NULL,
  `recomendaciones_generales` text NOT NULL,
  `estrategias_aula` text DEFAULT NULL,
  `observaciones_importantes` text DEFAULT NULL,
  `nivel_confidencialidad` enum('Básico','Medio','Alto') DEFAULT 'Básico',
  `estado` enum('Enviado','Leído') DEFAULT 'Enviado',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `psicologia_seguimiento`
--

CREATE TABLE `psicologia_seguimiento` (
  `id` int(11) NOT NULL,
  `remision_id` int(11) DEFAULT NULL,
  `estudiante_id` int(11) NOT NULL,
  `psicologo_id` int(11) NOT NULL,
  `fecha_sesion` date NOT NULL,
  `tipo_intervencion` enum('Evaluación','Orientación','Terapia Individual','Terapia Familiar','Intervención Grupal') NOT NULL,
  `objetivo_sesion` text DEFAULT NULL,
  `desarrollo_sesion` text DEFAULT NULL,
  `observaciones_conducta` text DEFAULT NULL,
  `avances_logrados` text DEFAULT NULL,
  `recomendaciones_sesion` text DEFAULT NULL,
  `proxima_sesion` date DEFAULT NULL,
  `documentos_evidencia` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`documentos_evidencia`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `recuperacion_periodo`
--



-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rol`
--

CREATE TABLE `rol` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `permisos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`permisos`)),
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `rol`
--

INSERT INTO `rol` (`id`, `nombre`, `permisos`, `descripcion`) VALUES
(1, 'Admin', '{\"piar_ver\": true, \"piar_editar\": true, \"psicologia_ver\": true, \"psicologia_editar\": true, \"parcelador_ver\": true, \"parcelador_editar\": true, \"examview_ver\": true, \"examview_editar\": true, \"evaluacion_ver\": true, \"evaluacion_editar\": true}', 'Administrador del sistema con acceso total.'),
(2, 'Docente', '{\"piar_ver\": true, \"piar_editar\": false, \"psicologia_ver\": false, \"psicologia_editar\": false, \"parcelador_ver\": true, \"parcelador_editar\": true, \"examview_ver\": true, \"examview_editar\": true, \"evaluacion_ver\": true, \"evaluacion_editar\": true}', 'Docente con acceso a sus clases y estudiantes.'),
(3, 'Coordinador', '{\"piar_ver\": true, \"piar_editar\": true, \"psicologia_ver\": true, \"psicologia_editar\": false, \"parcelador_ver\": true, \"parcelador_editar\": false, \"examview_ver\": true, \"examview_editar\": false, \"evaluacion_ver\": true, \"evaluacion_editar\": false}', 'Coordinador académico con acceso a gestión de docentes y estudiantes.'),
(4, 'Psicologo', '{\"piar_ver\": true, \"piar_editar\": true, \"psicologia_ver\": true, \"psicologia_editar\": true, \"parcelador_ver\": false, \"parcelador_editar\": false, \"examview_ver\": false, \"examview_editar\": false, \"evaluacion_ver\": false, \"evaluacion_editar\": false}', 'Psicólogo con acceso a módulos de orientación y seguimiento.'),
(5, 'Estudiante', '{\"piar_ver\": false, \"piar_editar\": false, \"psicologia_ver\": false, \"psicologia_editar\": false, \"parcelador_ver\": false, \"parcelador_editar\": false, \"examview_ver\": true, \"examview_editar\": false, \"evaluacion_ver\": true, \"evaluacion_editar\": false}', 'Estudiante con acceso a exámenes asignados, notas e informes propios.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sede`
--

CREATE TABLE `sede` (
  `id` int(11) NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `jornada_id` int(11) NOT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `sede`
--

INSERT INTO `sede` (`id`, `codigo`, `nombre`, `jornada_id`, `direccion`, `telefono`) VALUES
(1, 'SED-01', 'Pre-Escolar', 1, 'fff', '3176079039'),
(2, 'SED-PRI', 'Primaria', 1, 'dfgb', 'sdfsd'),
(3, 'SED-SEC', 'Secundaria', 1, 'dfgvb', 'sdfg');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `siee`
--



--
-- Volcado de datos para la tabla `siee`
--


-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `siee_criterio`
--



-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `siee_escala`
--



--
-- Volcado de datos para la tabla `siee_escala`
--


-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `slider_images`
--

CREATE TABLE `slider_images` (
  `id` int(11) NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE `slider_images` ADD PRIMARY KEY (`id`);
ALTER TABLE `slider_images` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) DEFAULT NULL,
  `usuario` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol_id` int(11) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `celular` varchar(20) DEFAULT NULL,
  `status` enum('Activo','Inactivo') DEFAULT 'Activo',
  `foto_perfil` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `estudiante_id` int(11) DEFAULT NULL,
  INDEX `idx_usuarios_estudiante` (`estudiante_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `apellido`, `usuario`, `password`, `rol_id`, `email`, `celular`, `status`, `foto_perfil`, `remember_token`, `email_verified_at`, `created_at`, `updated_at`, `last_login`) VALUES
(1, 'Administrador', 'Sistema', 'admin', '$2y$10$uBQM77fq4RJ1MGRt.ViQ.ug0xfmyMaMlk7.sjfOxt3JKjZw05o1BO', 1, 'webmaster@cin.edu.co', '3014776760', 'Activo', NULL, NULL, NULL, '2025-11-03 16:36:31', '2025-12-06 20:04:55', '2025-12-06 18:27:48'),
(2, 'LUZ MARINA', 'CAMARGO PEREZ', '1050958042', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3044648038', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:17:33', NULL),
(3, 'JOSE LUIS', 'CASSIANI DIAZ', '1049936076', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3217272448', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:18:29', NULL),
(4, 'MARLY ZOLEY', 'BARRIOS GUARNIZO', '33337659', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3005484095', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:15:39', NULL),
(5, 'JULIET DEL CARMEN', 'CARDENAS MARTINEZ', '22799235', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3005334536', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:18:13', NULL),
(6, 'LILIANA MARGARITA', 'GALLEGO CHIMA', '1047396038', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3008189841', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:18:57', NULL),
(7, 'LINA MARIA', 'GONZALEZ CAMPILLO', '45592087', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3046292647', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:19:12', NULL),
(8, 'FRANCISCO JULIO', 'MEJIA ZUÑIGA', '73571768', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3184244428', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:19:37', NULL),
(9, 'ANA OFELIA', 'MORENO ZUÑIGA', '29113495', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3157610312', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:19:50', NULL),
(10, 'SANDRA MILENA', 'VELASQUEZ FERNANDEZ', '45547989', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3006118768', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:22:49', NULL),
(11, 'ROXANA ', 'VELASQUEZ LONDOÑO', '45544107', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3135640362', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:22:26', NULL),
(12, 'ROSSANA ', 'CARAZO TAMARA', '104750345', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3146331706', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:17:56', NULL),
(13, 'ISMAEL ARNOLDO', 'BARRIOS GUARNIZO', '73226996', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3014776760', 'Activo', 'NA', NULL, '0000-00-00 00:00:00', '2025-12-06 19:41:02', '2025-12-06 20:15:02', NULL),
(14, 'MARIA FERNANDA', 'TAPIAS FLOREZ', '1007977849', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3043947440', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:22:13', NULL),
(15, 'NELIS GISSETH', 'BERDUGO CERVANTES', '1049539181', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3042456867', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:17:20', NULL),
(16, 'SANDY CAROLINA', 'RICARDO DE LA CRUZ', '1143372787', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3007633835', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:20:04', NULL),
(17, 'DARIENYS ', 'CHARRIZ RICARDO', '1001979917', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3155693448', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:18:43', NULL),
(18, 'JAIR JESUS', 'ARGEL LIÑAN', '1143381402', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3017332159', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:14:36', NULL),
(19, 'CARLOS WILLIAM', 'SIMANCAS ALIES', '1047424851', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3016779909', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:20:25', NULL),
(20, 'MARICELL ', 'CANTILLO DIAZ', '1143405630', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, '', '3202696291', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 20:17:45', NULL),
(21, 'JAIR', 'HUMBERTO', '79654123', '$2y$10$2SgZ4G47QOvC7HCJ9U85POOFZnACGpefcFxFnQCEkdbdxr4qvpCAS', 2, 'jgomez@cin.com', '3008874512', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 19:41:02', NULL);

-- --------------------------------------------------------

-- Usuarios demo para los roles Coordinador, Psicólogo y Estudiante
-- (estos no existían en la base de datos original)

INSERT INTO `usuarios` (`id`, `nombre`, `apellido`, `usuario`, `password`, `rol_id`, `email`, `celular`, `status`, `foto_perfil`, `remember_token`, `email_verified_at`, `created_at`, `updated_at`, `last_login`, `estudiante_id`) VALUES
(22, 'Carlos', 'Ramírez', 'coordemo', '$2y$10$VeAIk1ksJy2NiPqP8Ad/ZutxQkD5qZE9ByjRVWYHAbX/AVPOTHnHe', 3, 'coordinador@cin.com', '3010000001', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 19:41:02', NULL, NULL),
(23, 'Ana', 'Gómez', 'psicdemo', '$2y$10$ksHY0D66eEDvahYfSSlca.GxDiZsF6s/Mo3uQ2pB7kEv7bKTnOevC', 4, 'psicologo@cin.com', '3010000002', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 19:41:02', NULL, NULL),
(24, 'María José', 'López Martínez', 'estudemo', '$2y$10$3bbqGIkvp3GIPE/JxjwyMOIGwNSmkf.drKt6YDjl5TNzKzamRnKcC', 5, 'estudiante@cin.com', '3010000003', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 19:41:02', NULL, 1),
(25, 'Pedro Andrés', 'Martínez Sánchez', 'estudemo2', '$2y$10$3bbqGIkvp3GIPE/JxjwyMOIGwNSmkf.drKt6YDjl5TNzKzamRnKcC', 5, 'estudiante2@cin.com', '3010000004', 'Activo', NULL, NULL, NULL, '2025-12-06 19:41:02', '2025-12-06 19:41:02', NULL, 2);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_competencias_y_componentes`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_competencias_y_componentes` (
`id` int(11)
,`nombre` varchar(200)
,`descripcion` mediumtext
,`tipo_registro` varchar(11)
,`area_id` int(11)
,`area_nombre` varchar(100)
,`area_codigo` varchar(20)
,`area_color` varchar(10)
,`estado` varchar(8)
,`tipo_competencia` enum('Saber','Hacer','Ser')
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_informe_integral_psicologico`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_informe_integral_psicologico` (
`estudiante_id` int(11)
,`primer_nombre` varchar(100)
,`primer_apellido` varchar(100)
,`identificacion` varchar(50)
,`remision_id` int(11)
,`fecha_remision` date
,`motivo_remision` enum('Problemas Conducta','Dificultades Aprendizaje','Problemas Emocionales','Situación Familiar','Relación con Pares','Otro')
,`historia_clinica_id` int(11)
,`fecha_apertura` date
,`motivo_consulta_principal` text
,`seguimiento_id` int(11)
,`fecha_sesion` date
,`tipo_intervencion` enum('Evaluación','Orientación','Terapia Individual','Terapia Familiar','Intervención Grupal')
,`avances_logrados` text
,`info_confidencial_id` int(11)
,`tipo_informacion` enum('Historia Familiar','Aspectos Emocionales','Evaluaciones Psicológicas','Diagnósticos','Otros')
,`descripcion` text
,`informe_id` int(11)
,`tipo_informe` enum('Inicial','Seguimiento','Final','Evaluación Externa')
,`fecha_informe` date
,`estado` enum('Borrador','Finalizado','Compartido')
);

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_competencias_y_componentes`
--
DROP TABLE IF EXISTS `vista_competencias_y_componentes`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_competencias_y_componentes`  AS SELECT `ec`.`id` AS `id`, `ec`.`nombre` AS `nombre`, `ec`.`descripcion` AS `descripcion`, 'Competencia' AS `tipo_registro`, `ec`.`area_id` AS `area_id`, `a`.`nombre` AS `area_nombre`, `a`.`codigo` AS `area_codigo`, `a`.`color` AS `area_color`, `ec`.`estado` AS `estado`, `ec`.`tipo_competencia` AS `tipo_competencia` FROM (`examview_competencia` `ec` join `areas` `a` on(`ec`.`area_id` = `a`.`id`))union all select `c`.`id` AS `id`,`c`.`nombre` AS `nombre`,`c`.`descripcion` AS `descripcion`,'Componente' AS `tipo_registro`,`c`.`area_id` AS `area_id`,`a`.`nombre` AS `area_nombre`,`a`.`codigo` AS `area_codigo`,`a`.`color` AS `area_color`,`c`.`estado` AS `estado`,NULL AS `tipo_competencia` from (`componente` `c` join `areas` `a` on(`c`.`area_id` = `a`.`id`))  ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_informe_integral_psicologico`
--
DROP TABLE IF EXISTS `vista_informe_integral_psicologico`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_informe_integral_psicologico`  AS SELECT `e`.`id` AS `estudiante_id`, `e`.`primer_nombre` AS `primer_nombre`, `e`.`primer_apellido` AS `primer_apellido`, `e`.`identificacion` AS `identificacion`, `r`.`id` AS `remision_id`, `r`.`fecha_remision` AS `fecha_remision`, `r`.`motivo_remision` AS `motivo_remision`, `hc`.`id` AS `historia_clinica_id`, `hc`.`fecha_apertura` AS `fecha_apertura`, `hc`.`motivo_consulta_principal` AS `motivo_consulta_principal`, `s`.`id` AS `seguimiento_id`, `s`.`fecha_sesion` AS `fecha_sesion`, `s`.`tipo_intervencion` AS `tipo_intervencion`, `s`.`avances_logrados` AS `avances_logrados`, `ic`.`id` AS `info_confidencial_id`, `ic`.`tipo_informacion` AS `tipo_informacion`, `ic`.`descripcion` AS `descripcion`, `ie`.`id` AS `informe_id`, `ie`.`tipo_informe` AS `tipo_informe`, `ie`.`fecha_informe` AS `fecha_informe`, `ie`.`estado` AS `estado` FROM (((((`estudiantes` `e` left join `psicologia_remisiones` `r` on(`e`.`id` = `r`.`estudiante_id`)) left join `psicologia_historia_clinica` `hc` on(`e`.`id` = `hc`.`estudiante_id` or `r`.`historia_clinica_id` = `hc`.`id`)) left join `psicologia_seguimiento` `s` on(`e`.`id` = `s`.`estudiante_id`)) left join `psicologia_info_confidencial` `ic` on(`e`.`id` = `ic`.`estudiante_id`)) left join `psicologia_informes_estudiante` `ie` on(`e`.`id` = `ie`.`estudiante_id`)) ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `areas`
--
ALTER TABLE `areas`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `areas` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Indices de la tabla `auditoria_psicologia`
--
ALTER TABLE `auditoria_psicologia`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_usuario_id` (`usuario_id`),
  ADD KEY `idx_info_confidencial_id` (`info_confidencial_id`),
  ADD KEY `idx_fecha_acceso` (`fecha_acceso`);

--
-- Indices de la tabla `ciudad`
--
ALTER TABLE `ciudad`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `componente`
--
ALTER TABLE `componente`
  ADD PRIMARY KEY (`id`),
  ADD KEY `area_id` (`area_id`);

--
-- Indices de la tabla `departamento`
--
ALTER TABLE `departamento`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `diario`
--
ALTER TABLE `diario`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `docentes`
--
ALTER TABLE `docentes`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `estudiantes`
--
ALTER TABLE `estudiantes`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `examview_analisis_competencia`
--
ALTER TABLE `examview_analisis_competencia`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resultado_examen` (`resultado_examen_id`),
  ADD KEY `idx_competencia_id` (`competencia_id`);

--
-- Indices de la tabla `examview_analisis_grupo`
--
ALTER TABLE `examview_analisis_grupo`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_programacion_competencia` (`programacion_id`,`competencia_id`);

--
-- Indices de la tabla `examview_archivos_escaneados`
--
ALTER TABLE `examview_archivos_escaneados`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_programacion_estudiante` (`programacion_id`,`estudiante_id`),
  ADD KEY `idx_procesado` (`procesado`);

--
-- Indices de la tabla `examview_banco_preguntas`
--
ALTER TABLE `examview_banco_preguntas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `area_id` (`area_id`),
  ADD KEY `competencia_id` (`competencia_id`),
  ADD KEY `componente_id` (`componente_id`),
  ADD KEY `grado_id` (`grado_id`),
  ADD KEY `creado_por` (`creado_por`),
  ADD KEY `revisado_por` (`revisado_por`);

--
-- Indices de la tabla `examview_competencia`
--
ALTER TABLE `examview_competencia`
  ADD PRIMARY KEY (`id`),
  ADD KEY `area_id` (`area_id`);

--
-- Indices de la tabla `examview_examen`
--
ALTER TABLE `examview_examen`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tipo_examen_id` (`tipo_examen_id`);
ALTER TABLE `examview_examen` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Indices de la tabla `examview_programacion`
--
ALTER TABLE `examview_programacion`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_examen_id` (`examen_id`),
  ADD KEY `idx_grado_grupo` (`grado_id`,`grupo_id`),
  ADD KEY `idx_docente_id` (`docente_id`),
  ADD KEY `idx_fecha_programada` (`fecha_programada`);

--
-- Indices de la tabla `examview_resultado_examen`
--
ALTER TABLE `examview_resultado_examen`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_programacion_id` (`programacion_id`),
  ADD KEY `idx_sesion_id` (`sesion_id`);
ALTER TABLE `examview_resultado_examen` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Indices de la tabla `examview_sesion`
--
ALTER TABLE `examview_sesion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_estudiante_programacion` (`programacion_id`,`estudiante_id`,`numero_intento`),
  ADD KEY `idx_estudiante_id` (`estudiante_id`),
  ADD KEY `idx_estado` (`estado`);

--
-- Indices de la tabla `examview_tipo_examen`
--
ALTER TABLE `examview_tipo_examen`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `grados`
--
ALTER TABLE `grados`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `grupos`
--
ALTER TABLE `grupos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `jornada`
--
ALTER TABLE `jornada`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `piar_anexo3`
--
ALTER TABLE `piar_anexo3`
  ADD PRIMARY KEY (`id`),
  ADD KEY `piar_id` (`piar_id`);

--
-- Indices de la tabla `piar_docentes`
--
ALTER TABLE `piar_docentes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `piar_id` (`piar_id`),
  ADD KEY `docente_id` (`docente_id`);

--
-- Indices de la tabla `piar_firmas`
--
ALTER TABLE `piar_firmas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `piar_id` (`piar_id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `piar_principal`
--
ALTER TABLE `piar_principal`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `piar_seguimiento`
--
ALTER TABLE `piar_seguimiento`
  ADD PRIMARY KEY (`id`),
  ADD KEY `piar_id` (`piar_id`),
  ADD KEY `responsable_id` (`responsable_id`);

--
-- Indices de la tabla `psicologia_agenda`
--
ALTER TABLE `psicologia_agenda`
  ADD PRIMARY KEY (`id`),
  ADD KEY `psicologo_id` (`psicologo_id`),
  ADD KEY `estudiante_id` (`estudiante_id`),
  ADD KEY `remision_id` (`remision_id`);

--
-- Indices de la tabla `psicologia_historia_clinica`
--
ALTER TABLE `psicologia_historia_clinica`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `estudiante_id` (`estudiante_id`),
  ADD KEY `psicologo_asignado_id` (`psicologo_asignado_id`),
  ADD KEY `remision_id` (`remision_id`);

--
-- Indices de la tabla `psicologia_informes_estudiante`
--
ALTER TABLE `psicologia_informes_estudiante`
  ADD PRIMARY KEY (`id`),
  ADD KEY `estudiante_id` (`estudiante_id`),
  ADD KEY `psicologo_id` (`psicologo_id`);
ALTER TABLE `psicologia_informes_estudiante` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Indices de la tabla `psicologia_info_confidencial`
--
ALTER TABLE `psicologia_info_confidencial`
  ADD PRIMARY KEY (`id`),
  ADD KEY `estudiante_id` (`estudiante_id`),
  ADD KEY `psicologo_id` (`psicologo_id`),
  ADD KEY `reporte_docente_id` (`reporte_docente_id`);

--
-- Indices de la tabla `psicologia_remisiones`
--
ALTER TABLE `psicologia_remisiones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `estudiante_id` (`estudiante_id`),
  ADD KEY `docente_remitente_id` (`docente_remitente_id`),
  ADD KEY `psicologo_asignado_id` (`psicologo_asignado_id`),
  ADD KEY `historia_clinica_id` (`historia_clinica_id`);

--
-- Indices de la tabla `psicologia_reportes_docentes`
--
ALTER TABLE `psicologia_reportes_docentes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `seguimiento_id` (`seguimiento_id`),
  ADD KEY `docente_destinatario_id` (`docente_destinatario_id`);

--
-- Indices de la tabla `psicologia_seguimiento`
--
ALTER TABLE `psicologia_seguimiento`
  ADD PRIMARY KEY (`id`),
  ADD KEY `remision_id` (`remision_id`),
  ADD KEY `estudiante_id` (`estudiante_id`),
  ADD KEY `psicologo_id` (`psicologo_id`);

--
-- Indices de la tabla `rol`
--
ALTER TABLE `rol`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `sede`
--
ALTER TABLE `sede`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `auditoria_psicologia`
--
ALTER TABLE `auditoria_psicologia`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `ciudad`
--
ALTER TABLE `ciudad`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=363;

--
-- AUTO_INCREMENT de la tabla `componente`
--
ALTER TABLE `componente`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT de la tabla `departamento`
--
ALTER TABLE `departamento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT de la tabla `diario`
--
ALTER TABLE `diario`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `docentes`
--
ALTER TABLE `docentes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de la tabla `estudiantes`
--
ALTER TABLE `estudiantes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `examview_analisis_competencia`
--
ALTER TABLE `examview_analisis_competencia`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `examview_analisis_grupo`
--
ALTER TABLE `examview_analisis_grupo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `examview_archivos_escaneados`
--
ALTER TABLE `examview_archivos_escaneados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `examview_banco_preguntas`
--
ALTER TABLE `examview_banco_preguntas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `examview_competencia`
--
ALTER TABLE `examview_competencia`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT de la tabla `examview_programacion`
--
ALTER TABLE `examview_programacion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `examview_sesion`
--
ALTER TABLE `examview_sesion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `examview_tipo_examen`
--
ALTER TABLE `examview_tipo_examen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `grados`
--
ALTER TABLE `grados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de la tabla `grupos`
--
ALTER TABLE `grupos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de la tabla `jornada`
--
ALTER TABLE `jornada`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `piar_anexo3`
--
ALTER TABLE `piar_anexo3`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `piar_docentes`
--
ALTER TABLE `piar_docentes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `piar_firmas`
--
ALTER TABLE `piar_firmas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `piar_principal`
--
ALTER TABLE `piar_principal`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `piar_seguimiento`
--
ALTER TABLE `piar_seguimiento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `psicologia_agenda`
--
ALTER TABLE `psicologia_agenda`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `psicologia_historia_clinica`
--
ALTER TABLE `psicologia_historia_clinica`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `psicologia_info_confidencial`
--
ALTER TABLE `psicologia_info_confidencial`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `psicologia_remisiones`
--
ALTER TABLE `psicologia_remisiones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `psicologia_reportes_docentes`
--
ALTER TABLE `psicologia_reportes_docentes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `psicologia_seguimiento`
--
ALTER TABLE `psicologia_seguimiento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `rol`
--
ALTER TABLE `rol`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `sede`
--
ALTER TABLE `sede`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `componente`
--
ALTER TABLE `componente`
  ADD CONSTRAINT `componente_ibfk_1` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `examview_banco_preguntas`
--
ALTER TABLE `examview_banco_preguntas`
  ADD CONSTRAINT `examview_banco_preguntas_ibfk_1` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `examview_banco_preguntas_ibfk_2` FOREIGN KEY (`competencia_id`) REFERENCES `examview_competencia` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `examview_banco_preguntas_ibfk_3` FOREIGN KEY (`componente_id`) REFERENCES `componente` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `examview_banco_preguntas_ibfk_4` FOREIGN KEY (`grado_id`) REFERENCES `grados` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `examview_banco_preguntas_ibfk_5` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `examview_banco_preguntas_ibfk_6` FOREIGN KEY (`revisado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `examview_competencia`
--
ALTER TABLE `examview_competencia`
  ADD CONSTRAINT `examview_competencia_ibfk_1` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `piar_anexo3`
--
ALTER TABLE `piar_anexo3`
  ADD CONSTRAINT `piar_anexo3_ibfk_1` FOREIGN KEY (`piar_id`) REFERENCES `piar_principal` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `piar_docentes`
--
ALTER TABLE `piar_docentes`
  ADD CONSTRAINT `piar_docentes_ibfk_1` FOREIGN KEY (`piar_id`) REFERENCES `piar_principal` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `piar_docentes_ibfk_2` FOREIGN KEY (`docente_id`) REFERENCES `docentes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `piar_firmas`
--
ALTER TABLE `piar_firmas`
  ADD CONSTRAINT `piar_firmas_ibfk_1` FOREIGN KEY (`piar_id`) REFERENCES `piar_principal` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `piar_firmas_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `piar_seguimiento`
--
ALTER TABLE `piar_seguimiento`
  ADD CONSTRAINT `piar_seguimiento_ibfk_1` FOREIGN KEY (`piar_id`) REFERENCES `piar_principal` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `piar_seguimiento_ibfk_2` FOREIGN KEY (`responsable_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `psicologia_agenda`
--
ALTER TABLE `psicologia_agenda`
  ADD CONSTRAINT `psicologia_agenda_ibfk_1` FOREIGN KEY (`psicologo_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `psicologia_agenda_ibfk_2` FOREIGN KEY (`estudiante_id`) REFERENCES `estudiantes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `psicologia_agenda_ibfk_3` FOREIGN KEY (`remision_id`) REFERENCES `psicologia_remisiones` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `psicologia_historia_clinica`
--
ALTER TABLE `psicologia_historia_clinica`
  ADD CONSTRAINT `fk_historia_remision` FOREIGN KEY (`remision_id`) REFERENCES `psicologia_remisiones` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `psicologia_historia_clinica_ibfk_1` FOREIGN KEY (`estudiante_id`) REFERENCES `estudiantes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `psicologia_historia_clinica_ibfk_2` FOREIGN KEY (`psicologo_asignado_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `psicologia_info_confidencial`
--
ALTER TABLE `psicologia_info_confidencial`
  ADD CONSTRAINT `fk_info_confidencial_reporte` FOREIGN KEY (`reporte_docente_id`) REFERENCES `psicologia_reportes_docentes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `psicologia_info_confidencial_ibfk_1` FOREIGN KEY (`estudiante_id`) REFERENCES `estudiantes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `psicologia_info_confidencial_ibfk_2` FOREIGN KEY (`psicologo_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `psicologia_remisiones`
--
ALTER TABLE `psicologia_remisiones`
  ADD CONSTRAINT `fk_remision_historia_clinica` FOREIGN KEY (`historia_clinica_id`) REFERENCES `psicologia_historia_clinica` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `psicologia_remisiones_ibfk_1` FOREIGN KEY (`estudiante_id`) REFERENCES `estudiantes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `psicologia_remisiones_ibfk_2` FOREIGN KEY (`docente_remitente_id`) REFERENCES `docentes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `psicologia_remisiones_ibfk_3` FOREIGN KEY (`psicologo_asignado_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `psicologia_reportes_docentes`
--
ALTER TABLE `psicologia_reportes_docentes`
  ADD CONSTRAINT `psicologia_reportes_docentes_ibfk_1` FOREIGN KEY (`seguimiento_id`) REFERENCES `psicologia_seguimiento` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `psicologia_reportes_docentes_ibfk_2` FOREIGN KEY (`docente_destinatario_id`) REFERENCES `docentes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `psicologia_seguimiento`
--
ALTER TABLE `psicologia_seguimiento`
  ADD CONSTRAINT `psicologia_seguimiento_ibfk_1` FOREIGN KEY (`remision_id`) REFERENCES `psicologia_remisiones` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `psicologia_seguimiento_ibfk_2` FOREIGN KEY (`estudiante_id`) REFERENCES `estudiantes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `psicologia_seguimiento_ibfk_3` FOREIGN KEY (`psicologo_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

-- ============================================================================
-- NUEVAS TABLAS - MÓDULOS DE PLANEACIÓN PEDAGÓGICA Y COORDINACIÓN
-- ============================================================================

-- --------------------------------------------------------
-- Estructura de tabla para la tabla `parcelador_doc`
-- Planeación por docente / área / grado / asignatura / período
-- --------------------------------------------------------
CREATE TABLE `parcelador_doc` (
  `id` int(11) NOT NULL,
  `docente_id` int(11) NOT NULL,
  `area_id` int(11) DEFAULT NULL,
  `grado_id` int(11) DEFAULT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `asignatura` varchar(150) DEFAULT NULL,
  `periodo_id` int(11) DEFAULT NULL,
  `anio_id` int(11) DEFAULT NULL,
  `temas` text DEFAULT NULL,
  `objetivos` text DEFAULT NULL,
  `competencias` text DEFAULT NULL,
  `estandares` text DEFAULT NULL,
  `actividades` text DEFAULT NULL,
  `recursos` text DEFAULT NULL,
  `evidencias` text DEFAULT NULL,
  `evaluacion` text DEFAULT NULL,
  `fecha_entrega` date DEFAULT NULL,
  `fecha_revision` date DEFAULT NULL,
  `estado` enum('Pendiente','Entregado','Revisado','Requiere Ajustes') DEFAULT 'Pendiente',
  `observaciones_coordinacion` text DEFAULT NULL,
  `revisado_por` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `parcelador_doc` ADD PRIMARY KEY (`id`);
ALTER TABLE `parcelador_doc` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `parcelador_doc` ADD INDEX `idx_parcelador_doc_docente` (`docente_id`);

-- --------------------------------------------------------
-- Estructura de tabla para la tabla `citaciones_padres`
-- Citaciones y atención a padres de familia
-- --------------------------------------------------------
CREATE TABLE `citaciones_padres` (
  `id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `acudiente_id` int(11) DEFAULT NULL,
  `tipo_citacion` enum('Académico','Disciplinario','Convivencial','Otros') DEFAULT 'Académico',
  `motivo` text NOT NULL,
  `fecha_citacion` date NOT NULL,
  `hora_citacion` time DEFAULT NULL,
  `responsable_id` int(11) DEFAULT NULL,
  `medio_envio` enum('Llamada','Mensaje WhatsApp','Física','Correo','Otro') DEFAULT 'Física',
  `constancia_envio` tinyint(1) DEFAULT 0,
  `asistio` enum('Pendiente','Sí','No','Reagendada') DEFAULT 'Pendiente',
  `compromisos_acordados` text DEFAULT NULL,
  `fecha_seguimiento` date DEFAULT NULL,
  `estado_seguimiento` enum('Pendiente','Cumplido','Incumplido','En proceso') DEFAULT 'Pendiente',
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `citaciones_padres` ADD PRIMARY KEY (`id`);
ALTER TABLE `citaciones_padres` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `citaciones_padres` ADD INDEX `idx_citaciones_estudiante` (`estudiante_id`);

-- --------------------------------------------------------
-- Estructura de tabla para la tabla `actas_compromisos`
-- Acta de compromisos derivada de citación
-- --------------------------------------------------------
CREATE TABLE `actas_compromisos` (
  `id` int(11) NOT NULL,
  `citacion_id` int(11) DEFAULT NULL,
  `estudiante_id` int(11) NOT NULL,
  `acudiente_id` int(11) DEFAULT NULL,
  `fecha_acta` date NOT NULL,
  `lugar` varchar(150) DEFAULT NULL,
  `responsable_id` int(11) DEFAULT NULL,
  `compromisos` text NOT NULL,
  `plazos` text DEFAULT NULL,
  `firmas` text DEFAULT NULL,
  `estado` enum('Vigente','Cumplido','Incumplido','Anulado') DEFAULT 'Vigente',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `actas_compromisos` ADD PRIMARY KEY (`id`);
ALTER TABLE `actas_compromisos` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `actas_compromisos` ADD INDEX `idx_actas_compromisos_citacion` (`citacion_id`);

-- --------------------------------------------------------
-- Estructura de tabla para la tabla `planes_mejoramiento`
-- Planes de mejoramiento SIN notas
-- --------------------------------------------------------
CREATE TABLE `planes_mejoramiento` (
  `id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `area_id` int(11) DEFAULT NULL,
  `tipo` enum('Académico','Comportamental','Asistencia','Convivencial') DEFAULT 'Académico',
  `dificultades` text NOT NULL,
  `objetivo` text NOT NULL,
  `actividades` text DEFAULT NULL,
  `recursos` text DEFAULT NULL,
  `responsables` text DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_plazo` date DEFAULT NULL,
  `evidencias` text DEFAULT NULL,
  `acuerdos_acudiente` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('Formulado','En Ejecución','Cumplido','Requiere Seguimiento') DEFAULT 'Formulado',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `planes_mejoramiento` ADD PRIMARY KEY (`id`);
ALTER TABLE `planes_mejoramiento` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `planes_mejoramiento` ADD INDEX `idx_pm_estudiante` (`estudiante_id`);

-- --------------------------------------------------------
-- Estructura de tabla para la tabla `actas_visita`
-- Actas de visita y acompañamiento
-- --------------------------------------------------------
CREATE TABLE `actas_visita` (
  `id` int(11) NOT NULL,
  `docente_id` int(11) NOT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `grado_id` int(11) DEFAULT NULL,
  `asignatura` varchar(150) DEFAULT NULL,
  `tipo_visita` enum('Clase','Revisión Planeación','Acompañamiento Pedagógico','Otros') DEFAULT 'Clase',
  `fecha_visita` date NOT NULL,
  `proposito` text DEFAULT NULL,
  `aspectos_observados` text DEFAULT NULL,
  `fortalezas` text DEFAULT NULL,
  `oportunidades_mejora` text DEFAULT NULL,
  `recomendaciones` text DEFAULT NULL,
  `compromisos` text DEFAULT NULL,
  `responsable_compromisos` varchar(150) DEFAULT NULL,
  `fecha_proxima_revision` date DEFAULT NULL,
  `constancia_docente` tinyint(1) DEFAULT 0,
  `firmas` text DEFAULT NULL,
  `visitador_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `actas_visita` ADD PRIMARY KEY (`id`);
ALTER TABLE `actas_visita` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `actas_visita` ADD INDEX `idx_actas_visita_docente` (`docente_id`);

-- --------------------------------------------------------
-- Tabla auditoria (referenciada por log_action en bootstrap.php)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `auditoria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `accion` varchar(150) NOT NULL,
  `detalles` text DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  INDEX `idx_auditoria_usuario` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
