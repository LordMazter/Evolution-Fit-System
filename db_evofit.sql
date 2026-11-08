-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 04, 2026 at 05:53 PM
-- Server version: 8.4.3
-- PHP Version: 8.5.9

DROP DATABASE IF EXISTS `db_evofit`;
CREATE DATABASE `db_evofit` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_evofit`;

SET foreign_key_checks = 0;
SET autocommit = 0;
START TRANSACTION;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_evofit`
--

-- --------------------------------------------------------

--
-- Table structure for table `asistencia`
--

CREATE TABLE `asistencia` (
  `id_asist` int NOT NULL,
  `id_cliente` int NOT NULL,
  `id_usuario` int NOT NULL,
  `fecha_asist` date NOT NULL,
  `hora_entrada` time NOT NULL,
  `hora_salida` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `asistencia`
--

INSERT INTO `asistencia` (`id_asist`, `id_cliente`, `id_usuario`, `fecha_asist`, `hora_entrada`, `hora_salida`) VALUES
(1, 4, 2, '2026-07-07', '09:53:13', '09:55:06'),
(2, 2, 2, '2026-07-07', '11:47:44', '12:10:27'),
(3, 2, 2, '2026-07-16', '02:34:33', NULL),
(4, 2, 1, '2026-10-27', '18:38:05', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `cliente`
--

CREATE TABLE `cliente` (
  `id_cliente` int NOT NULL,
  `cedula_cliente` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_coach` int DEFAULT NULL,
  `id_usuario` int DEFAULT NULL,
  `nombre_cliente` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_cliente` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono_cliente` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correo_cliente` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cliente`
--

INSERT INTO `cliente` (`id_cliente`, `cedula_cliente`, `id_coach`, `id_usuario`, `nombre_cliente`, `apellido_cliente`, `telefono_cliente`, `correo_cliente`, `fecha_nacimiento`, `activo`) VALUES
(1, '10000000', NULL, 2, 'Manuel', 'Perez', '04145555555', 'manuelperez@gmail.com', '2000-03-04', 1),
(2, '20000000', 2, 2, 'Tito', 'Salas', '04125555555', NULL, '2005-06-07', 1),
(3, '30000000', NULL, 3, 'Yuri', 'Pavlopsky', NULL, 'yuri@email.com', '2008-09-10', 1),
(4, '40000000', NULL, 3, 'Maximo', 'Delirio', NULL, NULL, '1955-09-28', 1),
(9, '50000000', 1, 2, 'Ana', 'Silva', NULL, NULL, '2026-07-06', 1),
(10, '1231231', 1, 1, 'z', 'z', '12313123', '123123@gmail.com', '2025-12-22', 1);

-- --------------------------------------------------------

--
-- Table structure for table `disponibilidad_entrenador`
--

CREATE TABLE `disponibilidad_entrenador` (
  `id_disponibilidad` int NOT NULL,
  `id_coach` int NOT NULL,
  `dia_semana` tinyint UNSIGNED NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `disponibilidad_entrenador`
--

INSERT INTO `disponibilidad_entrenador` (`id_disponibilidad`, `id_coach`, `dia_semana`, `hora_inicio`, `hora_fin`) VALUES
(6, 1, 1, '12:36:00', '18:36:00'),
(7, 1, 2, '12:36:00', '18:36:00'),
(8, 1, 3, '14:40:00', '17:40:00'),
(11, 2, 5, '14:41:00', '16:41:00'),
(12, 2, 6, '12:41:00', '15:41:00');

-- --------------------------------------------------------

--
-- Table structure for table `entrenador`
--

CREATE TABLE `entrenador` (
  `id_coach` int NOT NULL,
  `id_usuario` int DEFAULT NULL,
  `nombre_coach` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_coach` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono_coach` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correo_coach` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `entrenador`
--

INSERT INTO `entrenador` (`id_coach`, `id_usuario`, `nombre_coach`, `apellido_coach`, `telefono_coach`, `correo_coach`, `fecha_nacimiento`) VALUES
(1, 6, 'Albert', '', NULL, NULL, NULL),
(2, 4, 'Daniel', 'Orozco', NULL, NULL, NULL),
(3, 8, 'Jaime', '', NULL, NULL, NULL),
(4, 7, 'Joshua', '', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `inscripcion`
--

CREATE TABLE `inscripcion` (
  `id_inscripcion` int NOT NULL,
  `id_cliente` int NOT NULL,
  `id_plan` int NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inscripcion`
--

INSERT INTO `inscripcion` (`id_inscripcion`, `id_cliente`, `id_plan`, `fecha_inicio`, `fecha_fin`) VALUES
(4, 4, 1, '2026-07-07', '2026-07-08'),
(5, 2, 2, '2026-10-27', '2026-11-03');

-- --------------------------------------------------------

--
-- Table structure for table `metodo_pago`
--

CREATE TABLE `metodo_pago` (
  `id_metodo` int NOT NULL,
  `nombre_metodo` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `metodo_pago`
--

INSERT INTO `metodo_pago` (`id_metodo`, `nombre_metodo`) VALUES
(1, 'Efectivo'),
(3, 'Pago Móvil'),
(2, 'Punto de Venta'),
(4, 'Transferencia');

-- --------------------------------------------------------

--
-- Table structure for table `pago`
--

CREATE TABLE `pago` (
  `id_pago` int NOT NULL,
  `id_cliente` int NOT NULL,
  `id_plan` int NOT NULL,
  `id_metodo` int NOT NULL,
  `id_usuario` int NOT NULL,
  `monto_pago` decimal(8,2) NOT NULL,
  `concepto_pago` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referencia_pago` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_pago` date NOT NULL,
  `estatus` tinyint NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pago`
--

INSERT INTO `pago` (`id_pago`, `id_cliente`, `id_plan`, `id_metodo`, `id_usuario`, `monto_pago`, `concepto_pago`, `referencia_pago`, `fecha_pago`, `estatus`) VALUES
(3, 1, 1, 3, 2, 5.00, 'Primer Pago Commit', '123456789', '2026-07-07', 0),
(4, 2, 2, 1, 2, 10.00, 'Pago en efectivo', NULL, '2026-07-07', 0),
(5, 3, 3, 1, 2, 30.00, NULL, NULL, '2026-07-07', 0),
(6, 4, 1, 1, 2, 5.00, NULL, NULL, '2026-07-07', 2),
(7, 2, 2, 3, 2, 10.00, NULL, '987654321', '2026-07-07', 2),
(8, 2, 2, 1, 2, 10.00, 'Pago anticipado', NULL, '2026-07-07', 2);

-- --------------------------------------------------------

--
-- Table structure for table `plan`
--

CREATE TABLE `plan` (
  `id_plan` int NOT NULL,
  `nombre_plan` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `precio_plan` decimal(10,2) NOT NULL,
  `duracion_plan` int NOT NULL,
  `descripcion_plan` text COLLATE utf8mb4_unicode_ci,
  `activo` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plan`
--

INSERT INTO `plan` (`id_plan`, `nombre_plan`, `precio_plan`, `duracion_plan`, `descripcion_plan`, `activo`) VALUES
(1, 'Plan Diario', 5.00, 1, 'Pago por acceso al gimnasio un unico dia', 1),
(2, 'Plan Semanal', 10.00, 7, 'Acceso libre a máquinas semanalmente', 1),
(3, 'Plan Mensual', 30.00, 30, 'Acceso a los equimos del gimnasio por 30 dias', 1),
(4, 'Plan 2', 99.00, 6, 'Nuevo Plan', 1),
(5, 'Plan 1', 99.00, 6, 'Nuevo plan', 1);

-- --------------------------------------------------------

--
-- Table structure for table `rol`
--

CREATE TABLE `rol` (
  `id_rol` int NOT NULL,
  `nombre_rol` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rol`
--

INSERT INTO `rol` (`id_rol`, `nombre_rol`) VALUES
(1, 'administrador'),
(3, 'entrenador'),
(2, 'recepcionista');

-- --------------------------------------------------------

--
-- Table structure for table `rutina_entrenamiento`
--

CREATE TABLE `rutina_entrenamiento` (
  `id_rutina` int NOT NULL,
  `id_cliente` int NOT NULL,
  `id_coach` int DEFAULT NULL,
  `nombre_rutina` varchar(120) NOT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rutina_entrenamiento`
--

INSERT INTO `rutina_entrenamiento` (`id_rutina`, `id_cliente`, `id_coach`, `nombre_rutina`, `activa`) VALUES
(1, 10, 1, 'Pierna', 1),
(2, 10, 1, 'Maquina de vicicleta', 1);

-- --------------------------------------------------------

--
-- Table structure for table `sesion_entrenamiento`
--

CREATE TABLE `sesion_entrenamiento` (
  `id_sesion` int NOT NULL,
  `id_cliente` int NOT NULL,
  `id_coach` int DEFAULT NULL,
  `id_asist` int DEFAULT NULL,
  `fecha_entrenamiento` date NOT NULL,
  `estado` enum('pendiente','entrenamiento','sin_entrenamiento','cancelado') NOT NULL DEFAULT 'pendiente',
  `id_rutina_agendada` int DEFAULT NULL,
  `id_rutina_realizada` int DEFAULT NULL,
  `nota` varchar(1000) DEFAULT NULL,
  `id_usuario_marcado` int DEFAULT NULL,
  `fecha_marcado` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `solicitud_entrenador`
--

CREATE TABLE `solicitud_entrenador` (
  `id_solicitud` int NOT NULL,
  `id_cliente` int NOT NULL,
  `estado` enum('pendiente','asignada','cancelada') NOT NULL DEFAULT 'pendiente',
  `fecha_solicitud` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `solicitud_entrenador`
--

INSERT INTO `solicitud_entrenador` (`id_solicitud`, `id_cliente`, `estado`, `fecha_solicitud`) VALUES
(1, 10, 'asignada', '2026-11-04 00:36:59'),
(3, 9, 'asignada', '2026-11-04 00:47:37'),
(5, 2, 'asignada', '2026-11-04 02:42:21');

-- --------------------------------------------------------

--
-- Table structure for table `solicitud_entrenador_horario`
--

CREATE TABLE `solicitud_entrenador_horario` (
  `id_horario` int NOT NULL,
  `id_solicitud` int NOT NULL,
  `dia_semana` tinyint UNSIGNED NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `solicitud_entrenador_horario`
--

INSERT INTO `solicitud_entrenador_horario` (`id_horario`, `id_solicitud`, `dia_semana`, `hora_inicio`, `hora_fin`) VALUES
(2, 1, 1, '17:10:00', '18:10:00'),
(4, 3, 2, '13:38:00', '14:38:00'),
(5, 5, 6, '13:00:00', '14:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `usuario`
--

CREATE TABLE `usuario` (
  `id_usuario` int NOT NULL,
  `id_rol` int NOT NULL,
  `nombre_usuario` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `usuario` varchar(11) COLLATE utf8mb4_unicode_ci NOT NULL,
  `clave_usuario` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `usuario`
--

INSERT INTO `usuario` (`id_usuario`, `id_rol`, `nombre_usuario`, `usuario`, `clave_usuario`, `activo`) VALUES
(1, 1, 'Antonio', '12345', '$2y$12$26TIol7ewY3pQXdtxQ7T2uxsdm2nbNAnAVV4YZWYqzw8R2gGPDkx.', 1),
(2, 2, 'Marianna', '54321', '$2y$12$26TIol7ewY3pQXdtxQ7T2uxsdm2nbNAnAVV4YZWYqzw8R2gGPDkx.', 1),
(3, 1, 'Isaac', '31272198', '$2y$12$GJBO1haZbyHKec0gDHOit.wOJ16QNGED2r/xyVxSzoUaMte8pIwRK', 1),
(4, 3, 'Daniel Orozco', '12346', '$2y$12$Mz7zAUw9w6dBPVaZvy.JdOmAux/eSFx6JusQzuPbJE0KGWAH9riQa', 1),
(5, 1, 'Angélica', '654321', '$2y$12$pLVuP2hmuY0JQlKaoB1MnuF4ZTJAucZ0guOTVW0SWkmO8HK0/Iv8K', 1),
(6, 3, 'Albert', '707070', '$2y$12$S/qU/.7a2isxOmXF17jm1OiYCm4IqPcTOLTYAUg42f2v6gQQq4IAu', 1),
(7, 3, 'Joshua', '3232323', '$2y$12$83sD20atRVvMGyJO8/neQep8KkPzm7gHJsrIGCPRTaWnPf6jFB.j.', 1),
(8, 3, 'Jaime', '7070707', '$2y$12$vf4fucL8iYmmPXC.ToBHu.L1ZnM8Wq2Gk2x21LPZ/gr6DtINUtsfG', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `asistencia`
--
ALTER TABLE `asistencia`
  ADD PRIMARY KEY (`id_asist`),
  ADD KEY `fk_asistencia_cliente` (`id_cliente`),
  ADD KEY `fk_asistencia_usuario` (`id_usuario`);

--
-- Indexes for table `cliente`
--
ALTER TABLE `cliente`
  ADD PRIMARY KEY (`id_cliente`),
  ADD UNIQUE KEY `uq_cedula_cliente` (`cedula_cliente`),
  ADD KEY `fk_cliente_coach` (`id_coach`),
  ADD KEY `fk_cliente_usuario` (`id_usuario`);

--
-- Indexes for table `disponibilidad_entrenador`
--
ALTER TABLE `disponibilidad_entrenador`
  ADD PRIMARY KEY (`id_disponibilidad`),
  ADD UNIQUE KEY `uq_disponibilidad_coach_dia` (`id_coach`,`dia_semana`);

--
-- Indexes for table `entrenador`
--
ALTER TABLE `entrenador`
  ADD PRIMARY KEY (`id_coach`),
  ADD UNIQUE KEY `uq_entrenador_usuario` (`id_usuario`);

--
-- Indexes for table `inscripcion`
--
ALTER TABLE `inscripcion`
  ADD PRIMARY KEY (`id_inscripcion`),
  ADD UNIQUE KEY `uq_incripcion_cliente` (`id_cliente`),
  ADD KEY `fk_inscripcion_plan` (`id_plan`);

--
-- Indexes for table `metodo_pago`
--
ALTER TABLE `metodo_pago`
  ADD PRIMARY KEY (`id_metodo`),
  ADD UNIQUE KEY `uq_nombre_metodo` (`nombre_metodo`);

--
-- Indexes for table `pago`
--
ALTER TABLE `pago`
  ADD PRIMARY KEY (`id_pago`),
  ADD KEY `fk_pago_cliente` (`id_cliente`),
  ADD KEY `fk_pago_plan` (`id_plan`),
  ADD KEY `fk_pago_metodo` (`id_metodo`),
  ADD KEY `fk_pago_usuario` (`id_usuario`);

--
-- Indexes for table `plan`
--
ALTER TABLE `plan`
  ADD PRIMARY KEY (`id_plan`);

--
-- Indexes for table `rol`
--
ALTER TABLE `rol`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `uk_nombre_rol` (`nombre_rol`);

--
-- Indexes for table `rutina_entrenamiento`
--
ALTER TABLE `rutina_entrenamiento`
  ADD PRIMARY KEY (`id_rutina`),
  ADD KEY `idx_rutina_cliente_activa` (`id_cliente`,`activa`),
  ADD KEY `idx_rutina_coach` (`id_coach`);

--
-- Indexes for table `sesion_entrenamiento`
--
ALTER TABLE `sesion_entrenamiento`
  ADD PRIMARY KEY (`id_sesion`),
  ADD UNIQUE KEY `uq_sesion_asistencia` (`id_asist`),
  ADD KEY `idx_sesion_cliente_fecha` (`id_cliente`,`fecha_entrenamiento`),
  ADD KEY `idx_sesion_coach` (`id_coach`),
  ADD KEY `fk_sesion_rutina_agendada` (`id_rutina_agendada`),
  ADD KEY `fk_sesion_rutina_realizada` (`id_rutina_realizada`),
  ADD KEY `fk_sesion_usuario_marcado` (`id_usuario_marcado`);

--
-- Indexes for table `solicitud_entrenador`
--
ALTER TABLE `solicitud_entrenador`
  ADD PRIMARY KEY (`id_solicitud`),
  ADD UNIQUE KEY `uq_solicitud_cliente` (`id_cliente`),
  ADD KEY `idx_solicitud_estado_fecha` (`estado`,`fecha_solicitud`);

--
-- Indexes for table `solicitud_entrenador_horario`
--
ALTER TABLE `solicitud_entrenador_horario`
  ADD PRIMARY KEY (`id_horario`),
  ADD UNIQUE KEY `uq_solicitud_horario_dia` (`id_solicitud`,`dia_semana`);

--
-- Indexes for table `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `user` (`usuario`),
  ADD KEY `fk_usuario_rol` (`id_rol`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `asistencia`
--
ALTER TABLE `asistencia`
  MODIFY `id_asist` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `cliente`
--
ALTER TABLE `cliente`
  MODIFY `id_cliente` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `disponibilidad_entrenador`
--
ALTER TABLE `disponibilidad_entrenador`
  MODIFY `id_disponibilidad` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `entrenador`
--
ALTER TABLE `entrenador`
  MODIFY `id_coach` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `inscripcion`
--
ALTER TABLE `inscripcion`
  MODIFY `id_inscripcion` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `metodo_pago`
--
ALTER TABLE `metodo_pago`
  MODIFY `id_metodo` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pago`
--
ALTER TABLE `pago`
  MODIFY `id_pago` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `plan`
--
ALTER TABLE `plan`
  MODIFY `id_plan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `rol`
--
ALTER TABLE `rol`
  MODIFY `id_rol` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rutina_entrenamiento`
--
ALTER TABLE `rutina_entrenamiento`
  MODIFY `id_rutina` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `sesion_entrenamiento`
--
ALTER TABLE `sesion_entrenamiento`
  MODIFY `id_sesion` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `solicitud_entrenador`
--
ALTER TABLE `solicitud_entrenador`
  MODIFY `id_solicitud` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `solicitud_entrenador_horario`
--
ALTER TABLE `solicitud_entrenador_horario`
  MODIFY `id_horario` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id_usuario` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `asistencia`
--
ALTER TABLE `asistencia`
  ADD CONSTRAINT `fk_asistencia_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_asistencia_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Constraints for table `cliente`
--
ALTER TABLE `cliente`
  ADD CONSTRAINT `fk_cliente_coach` FOREIGN KEY (`id_coach`) REFERENCES `entrenador` (`id_coach`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_cliente_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Constraints for table `disponibilidad_entrenador`
--
ALTER TABLE `disponibilidad_entrenador`
  ADD CONSTRAINT `fk_disponibilidad_entrenador` FOREIGN KEY (`id_coach`) REFERENCES `entrenador` (`id_coach`) ON DELETE CASCADE;

--
-- Constraints for table `entrenador`
--
ALTER TABLE `entrenador`
  ADD CONSTRAINT `fk_entrenador_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL;

--
-- Constraints for table `inscripcion`
--
ALTER TABLE `inscripcion`
  ADD CONSTRAINT `fk_inscripcion_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_inscripcion_plan` FOREIGN KEY (`id_plan`) REFERENCES `plan` (`id_plan`);

--
-- Constraints for table `pago`
--
ALTER TABLE `pago`
  ADD CONSTRAINT `fk_pago_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`),
  ADD CONSTRAINT `fk_pago_metodo` FOREIGN KEY (`id_metodo`) REFERENCES `metodo_pago` (`id_metodo`),
  ADD CONSTRAINT `fk_pago_plan` FOREIGN KEY (`id_plan`) REFERENCES `plan` (`id_plan`),
  ADD CONSTRAINT `fk_pago_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Constraints for table `rutina_entrenamiento`
--
ALTER TABLE `rutina_entrenamiento`
  ADD CONSTRAINT `fk_rutina_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rutina_entrenador` FOREIGN KEY (`id_coach`) REFERENCES `entrenador` (`id_coach`) ON DELETE SET NULL;

--
-- Constraints for table `sesion_entrenamiento`
--
ALTER TABLE `sesion_entrenamiento`
  ADD CONSTRAINT `fk_sesion_asistencia` FOREIGN KEY (`id_asist`) REFERENCES `asistencia` (`id_asist`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sesion_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sesion_entrenador` FOREIGN KEY (`id_coach`) REFERENCES `entrenador` (`id_coach`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sesion_rutina_agendada` FOREIGN KEY (`id_rutina_agendada`) REFERENCES `rutina_entrenamiento` (`id_rutina`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sesion_rutina_realizada` FOREIGN KEY (`id_rutina_realizada`) REFERENCES `rutina_entrenamiento` (`id_rutina`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sesion_usuario_marcado` FOREIGN KEY (`id_usuario_marcado`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL;

--
-- Constraints for table `solicitud_entrenador`
--
ALTER TABLE `solicitud_entrenador`
  ADD CONSTRAINT `fk_solicitud_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`) ON DELETE CASCADE;

--
-- Constraints for table `solicitud_entrenador_horario`
--
ALTER TABLE `solicitud_entrenador_horario`
  ADD CONSTRAINT `fk_horario_solicitud` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitud_entrenador` (`id_solicitud`) ON DELETE CASCADE;

--
-- Constraints for table `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
SET foreign_key_checks = 1;