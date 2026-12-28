-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost
-- Tiempo de generación: 28-12-2026 a las 12:37:05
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
-- Estructura de tabla para la tabla `sw_escala_detalle`
--

CREATE TABLE `sw_escala_detalle` (
  `id_escala_detalle` int(11) NOT NULL,
  `id_escala` int(11) NOT NULL,
  `ec_cualitativa` varchar(64) NOT NULL,
  `ec_cuantitativa` varchar(16) NOT NULL,
  `ec_equivalencia` varchar(4) NOT NULL,
  `ec_nota_minima` decimal(4,2) NOT NULL,
  `ec_nota_maxima` decimal(4,2) NOT NULL,
  `ec_color` varchar(16) NOT NULL,
  `ec_orden` tinyint(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `sw_escala_detalle`
--
ALTER TABLE `sw_escala_detalle`
  ADD PRIMARY KEY (`id_escala_detalle`),
  ADD KEY `idx_detalle_escala` (`id_escala`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `sw_escala_detalle`
--
ALTER TABLE `sw_escala_detalle`
  MODIFY `id_escala_detalle` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `sw_escala_detalle`
--
ALTER TABLE `sw_escala_detalle`
  ADD CONSTRAINT `fk_detalle_escala` FOREIGN KEY (`id_escala`) REFERENCES `sw_escala_cabecera` (`id_escala`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
