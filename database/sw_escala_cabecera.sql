-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost
-- Tiempo de generación: 28-12-2026 a las 12:34:00
-- Versión del servidor: 11.4.14-MariaDB-cll-lve
-- Versión de PHP: 8.4.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `colegion_1`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sw_escala_cabecera`
--

CREATE TABLE `sw_escala_cabecera` (
  `id_escala` int(11) NOT NULL,
  `id_periodo_lectivo` int(11) NOT NULL,
  `subnivel_id` int(11) DEFAULT NULL,
  `es_nombre` varchar(64) NOT NULL,
  `es_tipo` enum('CUANTITATIVA','CUALITATIVA') NOT NULL DEFAULT 'CUANTITATIVA',
  `es_activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `sw_escala_cabecera`
--
ALTER TABLE `sw_escala_cabecera`
  ADD PRIMARY KEY (`id_escala`),
  ADD KEY `idx_escala_periodo` (`id_periodo_lectivo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `sw_escala_cabecera`
--
ALTER TABLE `sw_escala_cabecera`
  MODIFY `id_escala` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `sw_escala_cabecera`
--
ALTER TABLE `sw_escala_cabecera`
  ADD CONSTRAINT `fk_escala_periodo` FOREIGN KEY (`id_periodo_lectivo`) REFERENCES `sw_periodo_lectivo` (`id_periodo_lectivo`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
