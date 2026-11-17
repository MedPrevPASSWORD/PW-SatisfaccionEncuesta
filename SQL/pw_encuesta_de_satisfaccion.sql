-- phpMyAdmin SQL Dump
-- version 4.9.5deb2
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 02-10-2025 a las 17:49:24
-- Versión del servidor: 8.0.42-0ubuntu0.20.04.1
-- Versión de PHP: 7.4.3-4ubuntu2.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `pw-encuesta-satisfaccion`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pw_encuesta_de_satisfaccion`
--

CREATE TABLE `pw_encuesta_de_satisfaccion` (
  `id` int NOT NULL,
  `fecha` datetime DEFAULT NULL,
  `p1_area_atencion` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `p2_experiencia` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `p3_puntualidad` tinyint(1) DEFAULT NULL,
  `p4_recomendacion` tinyint(1) DEFAULT NULL,
  `p5_entrenador` tinyint(1) DEFAULT NULL,
  `p6_plataforma` tinyint(1) DEFAULT NULL,
  `comentarios` text COLLATE utf8mb4_general_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `pw_encuesta_de_satisfaccion`
--

-- Índices para tablas volcadas
--

--
-- Indices de la tabla `pw_encuesta_de_satisfaccion`
--
ALTER TABLE `pw_encuesta_de_satisfaccion`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_survey_fecha_id` (`fecha`, `id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `pw_encuesta_de_satisfaccion`
--
ALTER TABLE `pw_encuesta_de_satisfaccion`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
