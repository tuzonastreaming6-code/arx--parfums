/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.14-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: arx_parfums
-- ------------------------------------------------------
-- Server version	10.11.14-MariaDB-0ubuntu0.24.04.1

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `arx_parfums`
--

/*!40000 DROP DATABASE IF EXISTS `arx_parfums`*/;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `arx_parfums` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `arx_parfums`;

--
-- Table structure for table `caja_movimientos`
--

DROP TABLE IF EXISTS `caja_movimientos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `caja_movimientos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `turno_caja_id` int(11) NOT NULL,
  `tipo` enum('ingreso','egreso') NOT NULL,
  `metodo_pago` enum('efectivo','tarjeta','transferencia','otro') NOT NULL DEFAULT 'efectivo',
  `concepto` varchar(150) NOT NULL,
  `categoria` varchar(60) DEFAULT NULL,
  `monto` decimal(12,2) NOT NULL,
  `venta_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `venta_id` (`venta_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_caja_turno` (`turno_caja_id`),
  KEY `idx_caja_fecha` (`fecha_hora`),
  CONSTRAINT `caja_movimientos_ibfk_1` FOREIGN KEY (`turno_caja_id`) REFERENCES `turnos_caja` (`id`),
  CONSTRAINT `caja_movimientos_ibfk_2` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `caja_movimientos_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `caja_movimientos`
--

LOCK TABLES `caja_movimientos` WRITE;
/*!40000 ALTER TABLE `caja_movimientos` DISABLE KEYS */;
INSERT INTO `caja_movimientos` VALUES
(22,11,'ingreso','efectivo','Entrega inicial · venta 0001-0000001','venta',125000.00,55,4,'2026-12-01 12:34:33'),
(23,11,'ingreso','efectivo','Entrega inicial · venta 0001-0000002','venta',100000.00,56,4,'2026-12-02 10:52:35'),
(24,11,'ingreso','efectivo','Venta 0001-0000003','venta',350000.00,57,4,'2026-12-02 10:53:54'),
(25,11,'ingreso','efectivo','Entrega inicial · venta 0001-0000004','venta',100000.00,58,4,'2026-12-02 11:12:51'),
(26,11,'ingreso','efectivo','Entrega inicial · venta 0001-0000005','venta',120000.00,59,4,'2026-12-04 19:12:05');
/*!40000 ALTER TABLE `caja_movimientos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categorias`
--

DROP TABLE IF EXISTS `categorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categorias`
--

LOCK TABLES `categorias` WRITE;
/*!40000 ALTER TABLE `categorias` DISABLE KEYS */;
INSERT INTO `categorias` VALUES
(8,'Accesorios'),
(7,'Esencias'),
(5,'Perfumes hombre'),
(6,'Perfumes mujer');
/*!40000 ALTER TABLE `categorias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clientes`
--

DROP TABLE IF EXISTS `clientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `clientes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `documento` varchar(40) DEFAULT NULL,
  `notas` varchar(255) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clientes`
--

LOCK TABLES `clientes` WRITE;
/*!40000 ALTER TABLE `clientes` DISABLE KEYS */;
INSERT INTO `clientes` VALUES
(13,'Alan Cabrera',NULL,NULL,NULL,NULL,NULL,'2026-08-30 13:42:56'),
(14,'Francisca Notario',NULL,NULL,NULL,NULL,NULL,'2026-09-02 12:34:33'),
(15,'Magdalena',NULL,NULL,NULL,NULL,NULL,'2026-09-03 10:52:35'),
(16,'MARIELA SOSA',NULL,NULL,NULL,NULL,NULL,'2026-09-03 11:12:51'),
(17,'ENZO LUGO',NULL,NULL,NULL,NULL,NULL,'2026-09-05 19:12:05'),
(18,'Javier Medina',NULL,NULL,NULL,NULL,NULL,'2026-09-16 14:23:47');
/*!40000 ALTER TABLE `clientes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `compra_detalle`
--

DROP TABLE IF EXISTS `compra_detalle`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `compra_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `compra_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `costo_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `compra_id` (`compra_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `compra_detalle_ibfk_1` FOREIGN KEY (`compra_id`) REFERENCES `compras` (`id`) ON DELETE CASCADE,
  CONSTRAINT `compra_detalle_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `compra_detalle`
--

LOCK TABLES `compra_detalle` WRITE;
/*!40000 ALTER TABLE `compra_detalle` DISABLE KEYS */;
/*!40000 ALTER TABLE `compra_detalle` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `compras`
--

DROP TABLE IF EXISTS `compras`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `compras` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `proveedor_id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `numero_comprobante` varchar(50) DEFAULT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado_pago` enum('pagada','deuda','parcial') NOT NULL DEFAULT 'pagada',
  `monto_pagado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp(),
  `notas` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `proveedor_id` (`proveedor_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `compras_ibfk_1` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`),
  CONSTRAINT `compras_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `compras`
--

LOCK TABLES `compras` WRITE;
/*!40000 ALTER TABLE `compras` DISABLE KEYS */;
/*!40000 ALTER TABLE `compras` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cotizacion_detalle`
--

DROP TABLE IF EXISTS `cotizacion_detalle`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cotizacion_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cotizacion_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `cotizacion_id` (`cotizacion_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `cotizacion_detalle_ibfk_1` FOREIGN KEY (`cotizacion_id`) REFERENCES `cotizaciones` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cotizacion_detalle_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cotizacion_detalle`
--

LOCK TABLES `cotizacion_detalle` WRITE;
/*!40000 ALTER TABLE `cotizacion_detalle` DISABLE KEYS */;
/*!40000 ALTER TABLE `cotizacion_detalle` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cotizaciones`
--

DROP TABLE IF EXISTS `cotizaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cotizaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` varchar(20) NOT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `cliente_nombre` varchar(150) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notas` varchar(255) DEFAULT NULL,
  `estado` enum('pendiente','aceptada','rechazada','convertida') NOT NULL DEFAULT 'pendiente',
  `fecha` date NOT NULL DEFAULT curdate(),
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`),
  KEY `cliente_id` (`cliente_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `cotizaciones_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cotizaciones_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cotizaciones`
--

LOCK TABLES `cotizaciones` WRITE;
/*!40000 ALTER TABLE `cotizaciones` DISABLE KEYS */;
/*!40000 ALTER TABLE `cotizaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuentas_credito`
--

DROP TABLE IF EXISTS `cuentas_credito`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cuentas_credito` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `venta_id` int(11) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `monto_total` decimal(12,2) NOT NULL,
  `anticipo` decimal(12,2) NOT NULL DEFAULT 0.00,
  `numero_cuotas` int(11) NOT NULL DEFAULT 1,
  `fecha_inicio` date NOT NULL,
  `estado` enum('activa','pagada','vencida','anulada') NOT NULL DEFAULT 'activa',
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `venta_id` (`venta_id`),
  KEY `idx_credito_cliente` (`cliente_id`,`estado`),
  CONSTRAINT `cuentas_credito_ibfk_1` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cuentas_credito_ibfk_2` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuentas_credito`
--

LOCK TABLES `cuentas_credito` WRITE;
/*!40000 ALTER TABLE `cuentas_credito` DISABLE KEYS */;
INSERT INTO `cuentas_credito` VALUES
(18,55,14,250000.00,125000.00,1,'2026-12-01','activa','2026-12-01 12:34:33'),
(19,56,15,220000.00,100000.00,1,'2026-12-02','activa','2026-12-02 10:52:35'),
(20,58,16,300000.00,100000.00,2,'2026-12-02','activa','2026-12-02 11:12:51'),
(21,59,17,280000.00,120000.00,2,'2026-12-04','activa','2026-12-04 19:12:05'),
(22,60,18,250000.00,0.00,2,'2026-12-15','activa','2026-12-15 14:23:47');
/*!40000 ALTER TABLE `cuentas_credito` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuota_pagos`
--

DROP TABLE IF EXISTS `cuota_pagos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cuota_pagos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cuota_id` int(11) NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `metodo_pago` enum('efectivo','tarjeta','transferencia','otro') NOT NULL DEFAULT 'efectivo',
  `turno_caja_id` int(11) DEFAULT NULL,
  `caja_movimiento_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `nota` varchar(150) DEFAULT NULL,
  `anulado` tinyint(1) NOT NULL DEFAULT 0,
  `anulado_por` int(11) DEFAULT NULL,
  `anulado_en` datetime DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `turno_caja_id` (`turno_caja_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `anulado_por` (`anulado_por`),
  KEY `idx_cpago_cuota` (`cuota_id`,`anulado`),
  CONSTRAINT `cuota_pagos_ibfk_1` FOREIGN KEY (`cuota_id`) REFERENCES `cuotas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cuota_pagos_ibfk_2` FOREIGN KEY (`turno_caja_id`) REFERENCES `turnos_caja` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cuota_pagos_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cuota_pagos_ibfk_4` FOREIGN KEY (`anulado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuota_pagos`
--

LOCK TABLES `cuota_pagos` WRITE;
/*!40000 ALTER TABLE `cuota_pagos` DISABLE KEYS */;
/*!40000 ALTER TABLE `cuota_pagos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuotas`
--

DROP TABLE IF EXISTS `cuotas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cuotas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cuenta_credito_id` int(11) NOT NULL,
  `numero_cuota` int(11) NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `monto_pagado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fecha_vencimiento` date NOT NULL,
  `fecha_pago` datetime DEFAULT NULL,
  `estado` enum('pendiente','parcial','pagada','anulada') NOT NULL DEFAULT 'pendiente',
  PRIMARY KEY (`id`),
  KEY `cuenta_credito_id` (`cuenta_credito_id`),
  KEY `idx_cuota_venc` (`fecha_vencimiento`,`estado`),
  CONSTRAINT `cuotas_ibfk_1` FOREIGN KEY (`cuenta_credito_id`) REFERENCES `cuentas_credito` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuotas`
--

LOCK TABLES `cuotas` WRITE;
/*!40000 ALTER TABLE `cuotas` DISABLE KEYS */;
INSERT INTO `cuotas` VALUES
(63,18,1,125000.00,0.00,'2026-12-31',NULL,'pendiente'),
(64,19,1,120000.00,0.00,'2027-01-01',NULL,'pendiente'),
(65,20,1,100000.00,0.00,'2027-01-01',NULL,'pendiente'),
(66,20,2,100000.00,0.00,'2027-01-31',NULL,'pendiente'),
(67,21,1,80000.00,0.00,'2027-01-03',NULL,'pendiente'),
(68,21,2,80000.00,0.00,'2027-02-02',NULL,'pendiente'),
(69,22,1,125000.00,0.00,'2027-01-14',NULL,'pendiente'),
(70,22,2,125000.00,0.00,'2027-02-13',NULL,'pendiente');
/*!40000 ALTER TABLE `cuotas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gastos`
--

DROP TABLE IF EXISTS `gastos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `gastos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `categoria` varchar(60) NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `metodo_pago` enum('efectivo','tarjeta','transferencia','otro') NOT NULL DEFAULT 'efectivo',
  `descripcion` varchar(255) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `caja_movimiento_id` int(11) DEFAULT NULL,
  `fecha` date NOT NULL DEFAULT curdate(),
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_gasto_fecha` (`fecha`),
  CONSTRAINT `gastos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gastos`
--

LOCK TABLES `gastos` WRITE;
/*!40000 ALTER TABLE `gastos` DISABLE KEYS */;
/*!40000 ALTER TABLE `gastos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ingresos_extra`
--

DROP TABLE IF EXISTS `ingresos_extra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ingresos_extra` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fuente` varchar(100) NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `metodo_pago` enum('efectivo','tarjeta','transferencia','otro') NOT NULL DEFAULT 'efectivo',
  `descripcion` varchar(255) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `caja_movimiento_id` int(11) DEFAULT NULL,
  `fecha` date NOT NULL DEFAULT curdate(),
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_ing_fecha` (`fecha`),
  CONSTRAINT `ingresos_extra_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ingresos_extra`
--

LOCK TABLES `ingresos_extra` WRITE;
/*!40000 ALTER TABLE `ingresos_extra` DISABLE KEYS */;
/*!40000 ALTER TABLE `ingresos_extra` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `logs_auditoria`
--

DROP TABLE IF EXISTS `logs_auditoria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `logs_auditoria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `accion` varchar(60) NOT NULL,
  `tabla_afectada` varchar(60) NOT NULL,
  `registro_id` int(11) DEFAULT NULL,
  `detalle` varchar(500) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_log_fecha` (`creado_en`),
  CONSTRAINT `logs_auditoria_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=446 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs_auditoria`
--

LOCK TABLES `logs_auditoria` WRITE;
/*!40000 ALTER TABLE `logs_auditoria` DISABLE KEYS */;
INSERT INTO `logs_auditoria` VALUES
(258,1,'login','usuarios',1,'Inicio de sesion','127.0.0.1','2026-10-30 15:43:50'),
(259,1,'login','usuarios',1,'Inicio de sesion','127.0.0.1','2026-11-09 18:09:04'),
(260,1,'crear','productos',53,'Producto creado: loli','127.0.0.1','2026-11-09 22:55:14'),
(261,1,'eliminar','productos',53,'Producto desactivado','127.0.0.1','2026-11-09 22:56:01'),
(262,1,'editar','productos',33,'Producto editado: Hayaati','127.0.0.1','2026-11-09 23:19:02'),
(263,1,'editar','productos',19,'Producto editado: Hayaati Blanco','127.0.0.1','2026-11-09 23:19:40'),
(264,1,'editar','productos',20,'Producto editado: Hayaati Florence','127.0.0.1','2026-11-09 23:19:54'),
(265,1,'editar','productos',41,'Producto editado: 9pm Afnan','127.0.0.1','2026-11-09 23:25:51'),
(266,1,'editar','productos',41,'Producto editado: 9pm Afnan','127.0.0.1','2026-11-09 23:25:55'),
(267,1,'editar','productos',42,'Producto editado: CDN Intense Man','127.0.0.1','2026-11-09 23:27:02'),
(268,1,'editar','productos',46,'Producto editado: Odyssey Go Mango','127.0.0.1','2026-11-09 23:27:26'),
(269,1,'editar','productos',45,'Producto editado: Odyssey Mega','127.0.0.1','2026-11-09 23:27:53'),
(270,1,'editar','productos',49,'Producto editado: Fakhar Platin','127.0.0.1','2026-11-09 23:28:43'),
(271,1,'editar','productos',33,'Producto editado: Hayaati','127.0.0.1','2026-11-09 23:30:31'),
(272,1,'editar','productos',37,'Producto editado: Al Fursan Untamed','127.0.0.1','2026-11-09 23:30:59'),
(273,1,'editar','productos',38,'Producto editado: The Kingdom','127.0.0.1','2026-11-09 23:31:24'),
(274,1,'editar','productos',47,'Producto editado: Hawas Ice','127.0.0.1','2026-11-09 23:31:40'),
(275,1,'editar','productos',50,'Producto editado: Shaheen Gold','127.0.0.1','2026-11-09 23:32:04'),
(276,1,'editar','productos',52,'Producto editado: Salvo Elixir','127.0.0.1','2026-11-09 23:32:27'),
(277,1,'editar','productos',51,'Producto editado: Salvo EDP','127.0.0.1','2026-11-09 23:32:45'),
(278,1,'editar','productos',29,'Producto editado: Bade\'e Amethyst','127.0.0.1','2026-11-09 23:33:22'),
(279,1,'editar','productos',19,'Producto editado: Hayaati Blanco','127.0.0.1','2026-11-09 23:34:14'),
(280,1,'editar','productos',30,'Producto editado: Bade\'e Honor y Glory','127.0.0.1','2026-11-09 23:34:31'),
(281,1,'editar','productos',24,'Producto editado: Yara Moi','127.0.0.1','2026-11-09 23:35:09'),
(282,1,'editar','productos',32,'Producto editado: Mayar Cherry','127.0.0.1','2026-11-09 23:35:27'),
(283,1,'editar','productos',25,'Producto editado: Yara Candy','127.0.0.1','2026-11-09 23:35:49'),
(284,1,'editar','productos',26,'Producto editado: Al Fursan Unlimited (Mujer)','127.0.0.1','2026-11-09 23:40:22'),
(285,1,'editar','productos',36,'Producto editado: Al Fursan Unlimited','127.0.0.1','2026-11-09 23:40:28'),
(286,1,'editar','productos',41,'Producto editado: 9pm Afnan','127.0.0.1','2026-11-10 22:20:59'),
(287,1,'editar','productos',41,'Producto editado: 9pm Afnan','127.0.0.1','2026-11-10 22:21:12'),
(288,1,'editar','productos',41,'Producto editado: 9pm Afnan','127.0.0.1','2026-11-10 22:21:20'),
(289,1,'editar','productos',36,'Producto editado: Al Fursan Unlimited','127.0.0.1','2026-11-10 22:21:31'),
(290,1,'editar','productos',26,'Producto editado: Al Fursan Unlimited (Mujer)','127.0.0.1','2026-11-10 22:21:49'),
(291,1,'editar','productos',37,'Producto editado: Al Fursan Untamed','127.0.0.1','2026-11-10 22:21:55'),
(292,1,'editar','productos',29,'Producto editado: Bade\'e Amethyst','127.0.0.1','2026-11-10 22:21:59'),
(293,1,'editar','productos',30,'Producto editado: Bade\'e Honor y Glory','127.0.0.1','2026-11-10 22:22:04'),
(294,1,'editar','productos',42,'Producto editado: CDN Intense Man','127.0.0.1','2026-11-10 22:22:08'),
(295,1,'editar','productos',49,'Producto editado: Fakhar Platin','127.0.0.1','2026-11-10 22:22:15'),
(296,1,'editar','productos',47,'Producto editado: Hawas Ice','127.0.0.1','2026-11-10 22:22:21'),
(297,1,'editar','productos',33,'Producto editado: Hayaati','127.0.0.1','2026-11-10 22:22:26'),
(298,1,'editar','productos',19,'Producto editado: Hayaati Blanco','127.0.0.1','2026-11-10 22:22:31'),
(299,1,'editar','productos',20,'Producto editado: Hayaati Florence','127.0.0.1','2026-11-10 22:22:37'),
(300,1,'editar','productos',45,'Producto editado: Odyssey Mega','127.0.0.1','2026-11-10 22:22:43'),
(301,1,'editar','productos',46,'Producto editado: Odyssey Go Mango','127.0.0.1','2026-11-10 22:22:48'),
(302,1,'editar','productos',38,'Producto editado: The Kingdom','127.0.0.1','2026-11-10 22:22:53'),
(303,1,'editar','productos',32,'Producto editado: Mayar Cherry','127.0.0.1','2026-11-10 22:23:02'),
(304,1,'editar','productos',25,'Producto editado: Yara Candy','127.0.0.1','2026-11-10 22:23:10'),
(305,1,'editar','productos',51,'Producto editado: Salvo EDP','127.0.0.1','2026-11-10 22:23:17'),
(306,1,'editar','productos',52,'Producto editado: Salvo Elixir','127.0.0.1','2026-11-10 22:23:25'),
(307,1,'editar','productos',24,'Producto editado: Yara Moi','127.0.0.1','2026-11-10 22:23:30'),
(308,1,'editar','productos',50,'Producto editado: Shaheen Gold','127.0.0.1','2026-11-10 22:23:34'),
(309,1,'crear','producto_variantes',8,'Variante \"decants de  5ml\" para producto #41','127.0.0.1','2026-11-10 22:38:52'),
(310,1,'eliminar','producto_variantes',8,'Variante eliminada','127.0.0.1','2026-11-10 22:39:32'),
(311,1,'crear','producto_variantes',9,'Variante \"decants de  5ml\" para producto #41','127.0.0.1','2026-11-10 22:43:51'),
(312,1,'crear','producto_variantes',10,'Variante \"10 ml\" para producto #41','127.0.0.1','2026-11-10 22:44:21'),
(313,1,'crear','producto_variantes',11,'Variante \"5ml\" para producto #36','127.0.0.1','2026-11-10 22:51:52'),
(314,1,'editar','productos',51,'Producto editado: Salvo Intense EDP','127.0.0.1','2026-11-15 16:07:08'),
(315,1,'editar','productos',48,'Producto editado: Odyssey Home','127.0.0.1','2026-11-15 16:28:01'),
(316,1,'editar','productos',44,'Producto editado: Khamrah','127.0.0.1','2026-11-15 16:40:32'),
(317,1,'editar','productos',43,'Producto editado: Hawas Fire','127.0.0.1','2026-11-15 16:42:41'),
(318,1,'editar','productos',40,'Producto editado: Daring Blue','127.0.0.1','2026-11-15 16:43:00'),
(319,1,'editar','productos',39,'Producto editado: Kingsman','127.0.0.1','2026-11-15 16:43:30'),
(320,1,'editar','productos',34,'Producto editado: Odyssey Mandarin Sky','127.0.0.1','2026-11-15 16:43:54'),
(321,1,'editar','productos',25,'Producto editado: Yara Candy','127.0.0.1','2026-11-15 16:44:25'),
(322,1,'editar','productos',31,'Producto editado: Vulcan Baie','127.0.0.1','2026-11-15 16:44:38'),
(323,1,'editar','productos',28,'Producto editado: Her Confession','127.0.0.1','2026-11-15 16:44:53'),
(324,1,'editar','productos',27,'Producto editado: Qimmah For Women','127.0.0.1','2026-11-15 16:45:19'),
(325,1,'editar','productos',36,'Producto editado: Al Fursan Unlimited','127.0.0.1','2026-11-15 16:45:39'),
(326,1,'editar','productos',23,'Producto editado: Habik','127.0.0.1','2026-11-15 16:45:54'),
(327,1,'editar','productos',22,'Producto editado: Ameerat Al Arab','127.0.0.1','2026-11-15 16:46:09'),
(328,1,'editar','productos',21,'Producto editado: Eclaire','127.0.0.1','2026-11-15 16:46:34'),
(329,1,'editar','productos',20,'Producto editado: Hayaati Florence','127.0.0.1','2026-11-15 16:46:53'),
(330,1,'editar','productos',35,'Producto editado: Qaed Al Fursan','127.0.0.1','2026-11-15 16:49:41'),
(331,1,'editar','productos',26,'Producto editado: Al Fursan Unlimited (Mujer)','127.0.0.1','2026-11-15 16:54:08'),
(332,1,'crear','clientes',12,'Cliente creado desde el POS: Alan','127.0.0.1','2026-11-25 10:55:35'),
(333,1,'crear','ventas',53,'Venta 0001-0000001 por 490000 (credito)','127.0.0.1','2026-11-25 10:55:35'),
(334,1,'anular','ventas',53,'Venta 0001-0000001 anulada, stock repuesto','127.0.0.1','2026-11-25 10:56:20'),
(335,1,'eliminar','ventas',53,'Venta 0001-0000001 eliminada del sistema','127.0.0.1','2026-11-25 10:57:03'),
(336,1,'logout','usuarios',1,'Cierre de sesion','127.0.0.1','2026-11-27 15:44:06'),
(337,1,'login','usuarios',1,'Inicio de sesion','127.0.0.1','2026-11-27 15:44:25'),
(338,1,'crear','usuarios',4,'Usuario creado: Barberia','127.0.0.1','2026-11-27 15:45:31'),
(339,1,'eliminar','producto_variantes',9,'Variante eliminada','127.0.0.1','2026-11-27 15:45:55'),
(340,1,'eliminar','producto_variantes',10,'Variante eliminada','127.0.0.1','2026-11-27 15:45:56'),
(341,1,'eliminar','producto_variantes',11,'Variante eliminada','127.0.0.1','2026-11-27 15:46:02'),
(342,1,'login','usuarios',1,'Inicio de sesion','181.127.111.88','2026-11-27 22:18:42'),
(343,1,'editar','usuarios',4,'Usuario editado: Alexis Cañete','181.127.111.88','2026-11-27 22:19:12'),
(344,1,'login','usuarios',1,'Inicio de sesion','181.127.111.88','2026-11-27 22:20:51'),
(345,1,'logout','usuarios',1,'Cierre de sesion','181.127.111.88','2026-11-27 22:29:56'),
(346,1,'login','usuarios',1,'Inicio de sesion','181.120.218.59','2026-11-28 09:03:48'),
(347,1,'login','usuarios',1,'Inicio de sesion','181.120.218.59','2026-11-28 09:05:14'),
(348,1,'logout','usuarios',1,'Cierre de sesion','181.120.218.59','2026-11-28 09:08:24'),
(349,1,'login','usuarios',1,'Inicio de sesion','181.120.218.59','2026-11-28 09:08:36'),
(350,1,'editar','usuarios',1,'Usuario editado: Administrador','181.120.218.59','2026-11-28 09:12:07'),
(351,1,'logout','usuarios',1,'Cierre de sesion','181.120.218.59','2026-11-28 09:12:13'),
(352,1,'login','usuarios',1,'Inicio de sesion','181.120.218.59','2026-11-28 09:12:22'),
(353,1,'logout','usuarios',1,'Cierre de sesion','181.120.218.59','2026-11-28 09:22:48'),
(354,4,'login','usuarios',4,'Inicio de sesion','181.120.218.59','2026-11-28 09:27:51'),
(355,4,'logout','usuarios',4,'Cierre de sesion','181.120.218.59','2026-11-28 09:31:13'),
(356,4,'login','usuarios',4,'Inicio de sesion','181.120.218.59','2026-11-28 09:31:27'),
(357,4,'logout','usuarios',4,'Cierre de sesion','181.120.218.59','2026-11-28 09:31:31'),
(358,4,'login','usuarios',4,'Inicio de sesion','181.120.218.59','2026-11-28 09:35:01'),
(359,4,'logout','usuarios',4,'Cierre de sesion','181.120.218.59','2026-11-28 09:35:03'),
(360,4,'login','usuarios',4,'Inicio de sesion','181.120.218.59','2026-11-28 09:39:38'),
(361,4,'editar','usuarios',1,'Usuario editado: Administrador','181.120.218.59','2026-11-28 09:40:32'),
(362,4,'logout','usuarios',4,'Cierre de sesion','181.120.218.59','2026-11-28 09:40:43'),
(363,4,'login','usuarios',4,'Inicio de sesion','181.120.218.59','2026-11-28 09:41:07'),
(364,4,'crear','usuarios',5,'Usuario creado: Soporte','181.120.218.59','2026-11-28 09:46:53'),
(365,4,'logout','usuarios',4,'Cierre de sesion','181.120.218.59','2026-11-28 09:58:42'),
(366,5,'login','usuarios',5,'Inicio de sesion','181.120.218.59','2026-11-28 09:58:52'),
(367,5,'logout','usuarios',5,'Cierre de sesion','181.120.218.59','2026-11-28 10:00:18'),
(368,5,'login','usuarios',5,'Inicio de sesion','181.120.218.59','2026-11-28 10:03:24'),
(369,5,'login','usuarios',5,'Inicio de sesion','181.120.218.59','2026-11-28 13:18:28'),
(370,5,'login','usuarios',5,'Inicio de sesion','181.120.218.59','2026-11-28 13:41:52'),
(371,5,'crear','clientes',13,'Cliente creado desde el POS: Alan Cabrera','181.120.218.59','2026-11-28 13:42:56'),
(372,5,'crear','ventas',54,'Venta 0001-0000001 por 280000 (efectivo)','181.120.218.59','2026-11-28 13:42:56'),
(373,5,'anular','ventas',54,'Venta 0001-0000001 anulada, stock repuesto','181.120.218.59','2026-11-28 13:44:00'),
(374,5,'eliminar','ventas',54,'Venta 0001-0000001 eliminada del sistema','181.120.218.59','2026-11-28 13:44:13'),
(375,5,'login','usuarios',5,'Inicio de sesion','181.120.218.59','2026-11-28 15:33:16'),
(376,5,'logout','usuarios',5,'Cierre de sesion','181.120.218.59','2026-11-28 15:35:05'),
(377,5,'login','usuarios',5,'Inicio de sesion','181.120.218.59','2026-11-28 15:35:07'),
(378,4,'login','usuarios',4,'Inicio de sesion','181.120.218.59','2026-11-28 18:59:03'),
(379,4,'logout','usuarios',4,'Cierre de sesion','181.120.218.59','2026-11-28 18:59:12'),
(380,5,'login','usuarios',5,'Inicio de sesion','181.120.218.59','2026-11-28 18:59:15'),
(381,4,'login','usuarios',4,'Inicio de sesion','181.120.218.59','2026-11-29 09:08:11'),
(382,4,'crear','usuarios',6,'Usuario creado: lola','181.120.218.59','2026-11-29 09:11:29'),
(383,4,'logout','usuarios',4,'Cierre de sesion','181.120.218.59','2026-11-29 09:11:35'),
(384,NULL,'login','usuarios',6,'Inicio de sesion','181.120.218.59','2026-11-29 09:11:54'),
(385,NULL,'logout','usuarios',6,'Cierre de sesion','181.120.218.59','2026-11-29 09:12:06'),
(386,4,'login','usuarios',4,'Inicio de sesion','181.120.218.59','2026-11-29 09:12:09'),
(387,4,'eliminar','usuarios',6,'Usuario eliminado: lola','181.120.218.59','2026-11-29 09:12:14'),
(388,4,'login','usuarios',4,'Inicio de sesion','148.222.129.135','2026-11-29 10:21:24'),
(389,5,'login','usuarios',5,'Inicio de sesion','181.120.218.59','2026-11-29 10:49:09'),
(390,5,'login','usuarios',5,'Inicio de sesion','181.127.111.88','2026-11-30 12:42:19'),
(391,4,'login','usuarios',4,'Inicio de sesion','172.225.222.99','2026-11-30 12:44:22'),
(392,4,'login','usuarios',4,'Inicio de sesion','181.123.16.181','2026-12-01 12:32:07'),
(393,4,'crear','clientes',14,'Cliente creado desde el POS: Francisca Notario','181.123.16.181','2026-12-01 12:34:33'),
(394,4,'crear','ventas',55,'Venta 0001-0000001 por 250000 (credito)','181.123.16.181','2026-12-01 12:34:33'),
(395,5,'login','usuarios',5,'Inicio de sesion','181.120.9.224','2026-12-01 17:10:17'),
(396,5,'logout','usuarios',5,'Cierre de sesion','181.120.9.224','2026-12-01 17:13:32'),
(397,4,'login','usuarios',4,'Inicio de sesion','148.222.129.253','2026-12-02 10:51:29'),
(398,4,'crear','clientes',15,'Cliente creado desde el POS: Magdalena','148.222.129.24','2026-12-02 10:52:35'),
(399,4,'crear','ventas',56,'Venta 0001-0000002 por 220000 (credito)','148.222.129.24','2026-12-02 10:52:35'),
(400,4,'crear','ventas',57,'Venta 0001-0000003 por 350000 (efectivo)','148.222.129.253','2026-12-02 10:53:54'),
(401,5,'login','usuarios',5,'Inicio de sesion','181.124.135.1','2026-12-02 11:11:21'),
(402,5,'logout','usuarios',5,'Cierre de sesion','181.124.135.1','2026-12-02 11:12:10'),
(403,4,'crear','clientes',16,'Cliente creado desde el POS: MARIELA SOSA','148.222.129.230','2026-12-02 11:12:51'),
(404,4,'crear','ventas',58,'Venta 0001-0000004 por 300000 (credito)','148.222.129.230','2026-12-02 11:12:51'),
(405,5,'login','usuarios',5,'Inicio de sesion','181.120.9.224','2026-12-03 19:28:08'),
(406,5,'logout','usuarios',5,'Cierre de sesion','181.120.9.224','2026-12-03 19:28:34'),
(407,4,'login','usuarios',4,'Inicio de sesion','181.123.16.181','2026-12-03 19:47:29'),
(408,4,'crear','producto_variantes',12,'Variante \"10ml\" para producto #34','181.123.16.181','2026-12-03 19:51:56'),
(409,4,'editar','producto_variantes',12,'Variante editada','181.123.16.181','2026-12-03 19:52:45'),
(410,4,'editar','producto_variantes',12,'Variante editada','181.123.16.181','2026-12-03 19:52:53'),
(411,4,'editar','producto_variantes',12,'Variante editada','181.123.16.181','2026-12-03 19:53:08'),
(412,4,'editar','producto_variantes',12,'Variante editada','181.123.16.181','2026-12-03 19:53:21'),
(413,4,'editar','producto_variantes',12,'Variante editada','181.123.16.181','2026-12-03 19:53:39'),
(414,4,'editar','producto_variantes',12,'Variante editada','181.123.16.181','2026-12-03 19:54:12'),
(415,4,'login','usuarios',4,'Inicio de sesion','181.123.16.181','2026-12-04 08:28:23'),
(416,5,'login','usuarios',5,'Inicio de sesion','181.127.111.88','2026-12-04 14:14:18'),
(417,5,'logout','usuarios',5,'Cierre de sesion','181.127.111.88','2026-12-04 14:15:14'),
(418,4,'login','usuarios',4,'Inicio de sesion','181.123.16.181','2026-12-04 16:11:49'),
(419,4,'login','usuarios',4,'Inicio de sesion','181.123.16.181','2026-12-04 19:07:27'),
(420,4,'crear','clientes',17,'Cliente creado desde el POS: ENZO LUGO','181.123.16.181','2026-12-04 19:12:05'),
(421,4,'crear','ventas',59,'Venta 0001-0000005 por 280000 (credito)','181.123.16.181','2026-12-04 19:12:05'),
(422,5,'login','usuarios',5,'Inicio de sesion','181.127.111.88','2026-12-05 21:03:17'),
(423,5,'login','usuarios',5,'Inicio de sesion','181.124.131.234','2026-12-06 08:17:24'),
(424,5,'login','usuarios',5,'Inicio de sesion','181.124.131.234','2026-12-06 08:19:06'),
(425,5,'login','usuarios',5,'Inicio de sesion','181.120.9.224','2026-12-07 15:49:46'),
(426,5,'login','usuarios',5,'Inicio de sesion','181.120.9.224','2026-12-07 16:21:41'),
(427,5,'login','usuarios',5,'Inicio de sesion','181.120.9.224','2026-12-07 17:52:28'),
(428,5,'login','usuarios',5,'Inicio de sesion','181.124.138.152','2026-12-08 07:43:15'),
(429,5,'login','usuarios',5,'Inicio de sesion','181.124.145.92','2026-12-08 10:06:51'),
(430,5,'login','usuarios',5,'Inicio de sesion','181.124.137.122','2026-12-09 08:35:07'),
(431,5,'login','usuarios',5,'Inicio de sesion','181.127.111.88','2026-12-12 21:32:56'),
(432,5,'login','usuarios',5,'Inicio de sesion','181.124.147.63','2026-12-13 07:52:16'),
(433,4,'login','usuarios',4,'Inicio de sesion','181.123.16.181','2026-12-15 14:22:46'),
(434,4,'crear','clientes',18,'Cliente creado desde el POS: Javier Medina','181.123.16.181','2026-12-15 14:23:47'),
(435,4,'crear','ventas',60,'Venta 0001-0000006 por 250000 (credito)','181.123.16.181','2026-12-15 14:23:47'),
(436,5,'login','usuarios',5,'Inicio de sesion','181.120.9.224','2026-12-15 17:14:26'),
(437,5,'login','usuarios',5,'Inicio de sesion','181.120.9.224','2026-12-16 16:22:27'),
(438,5,'login','usuarios',5,'Inicio de sesion','181.120.9.224','2026-12-16 19:05:06'),
(439,5,'logout','usuarios',5,'Cierre de sesion','181.120.9.224','2026-12-16 19:05:15'),
(440,4,'login','usuarios',4,'Inicio de sesion','148.222.129.7','2026-12-16 22:11:40'),
(441,5,'login','usuarios',5,'Inicio de sesion','181.120.9.224','2026-12-19 09:00:13'),
(442,1,'login','usuarios',1,'Inicio de sesion','127.0.0.1','2027-03-15 08:58:41'),
(443,1,'login','usuarios',1,'Inicio de sesion','127.0.0.1','2027-03-15 09:00:18'),
(444,1,'login','usuarios',1,'Inicio de sesion','127.0.0.1','2026-12-15 09:02:27'),
(445,1,'login','usuarios',1,'Inicio de sesion','127.0.0.1','2026-12-15 09:10:14');
/*!40000 ALTER TABLE `logs_auditoria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `movimientos_stock`
--

DROP TABLE IF EXISTS `movimientos_stock`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `movimientos_stock` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) NOT NULL,
  `variante_id` int(11) DEFAULT NULL,
  `tipo` enum('entrada','salida') NOT NULL,
  `cantidad` int(11) NOT NULL,
  `motivo` varchar(100) NOT NULL,
  `referencia_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `stock_resultante` int(11) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_kardex_prod` (`producto_id`,`creado_en`),
  CONSTRAINT `movimientos_stock_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `movimientos_stock_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=185 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `movimientos_stock`
--

LOCK TABLES `movimientos_stock` WRITE;
/*!40000 ALTER TABLE `movimientos_stock` DISABLE KEYS */;
INSERT INTO `movimientos_stock` VALUES
(129,53,NULL,'entrada',3,'ajuste',NULL,1,3,'2026-11-09 22:55:14'),
(130,33,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:19:02'),
(131,19,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:19:40'),
(132,20,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:19:54'),
(133,41,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:25:51'),
(134,42,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:27:02'),
(135,46,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:27:26'),
(136,45,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:27:53'),
(137,49,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:28:43'),
(138,37,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:30:59'),
(139,38,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:31:24'),
(140,47,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:31:40'),
(141,50,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:32:04'),
(142,52,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:32:27'),
(143,51,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:32:45'),
(144,29,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:33:22'),
(145,30,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:34:31'),
(146,24,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:35:09'),
(147,32,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:35:27'),
(148,25,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:35:49'),
(149,26,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:40:22'),
(150,36,NULL,'salida',1,'ajuste',NULL,1,0,'2026-11-09 23:40:28'),
(151,41,NULL,'entrada',6,'ajuste',NULL,1,6,'2026-11-10 22:20:59'),
(152,41,NULL,'salida',5,'ajuste',NULL,1,1,'2026-11-10 22:21:20'),
(153,36,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:21:31'),
(154,26,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:21:49'),
(155,37,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:21:55'),
(156,29,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:21:59'),
(157,30,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:22:04'),
(158,42,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:22:08'),
(159,49,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:22:15'),
(160,47,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:22:21'),
(161,33,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:22:26'),
(162,19,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:22:31'),
(163,20,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:22:37'),
(164,45,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:22:43'),
(165,46,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:22:48'),
(166,38,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:22:53'),
(167,32,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:23:02'),
(168,25,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:23:10'),
(169,51,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:23:17'),
(170,52,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:23:25'),
(171,24,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:23:30'),
(172,50,NULL,'entrada',1,'ajuste',NULL,1,1,'2026-11-10 22:23:34'),
(173,41,NULL,'salida',1,'venta',53,1,0,'2026-11-25 10:55:35'),
(174,36,NULL,'salida',1,'venta',53,1,0,'2026-11-25 10:55:35'),
(175,41,NULL,'entrada',1,'devolucion',53,1,1,'2026-11-25 10:56:20'),
(176,36,NULL,'entrada',1,'devolucion',53,1,1,'2026-11-25 10:56:20'),
(177,34,NULL,'salida',1,'venta',54,5,1,'2026-11-28 13:42:56'),
(178,34,NULL,'entrada',1,'devolucion',54,5,2,'2026-11-28 13:44:00'),
(179,29,NULL,'salida',1,'venta',55,4,0,'2026-12-01 12:34:33'),
(180,23,NULL,'salida',1,'venta',56,4,0,'2026-12-02 10:52:35'),
(181,47,NULL,'salida',1,'venta',57,4,0,'2026-12-02 10:53:54'),
(182,28,NULL,'salida',1,'venta',58,4,0,'2026-12-02 11:12:51'),
(183,34,NULL,'salida',1,'venta',59,4,1,'2026-12-04 19:12:05'),
(184,30,NULL,'salida',1,'venta',60,4,0,'2026-12-15 14:23:47');
/*!40000 ALTER TABLE `movimientos_stock` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pagos_proveedor`
--

DROP TABLE IF EXISTS `pagos_proveedor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pagos_proveedor` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `compra_id` int(11) NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `metodo_pago` enum('efectivo','tarjeta','transferencia','otro') NOT NULL DEFAULT 'efectivo',
  `usuario_id` int(11) DEFAULT NULL,
  `caja_movimiento_id` int(11) DEFAULT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `compra_id` (`compra_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `pagos_proveedor_ibfk_1` FOREIGN KEY (`compra_id`) REFERENCES `compras` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pagos_proveedor_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pagos_proveedor`
--

LOCK TABLES `pagos_proveedor` WRITE;
/*!40000 ALTER TABLE `pagos_proveedor` DISABLE KEYS */;
/*!40000 ALTER TABLE `pagos_proveedor` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `producto_variantes`
--

DROP TABLE IF EXISTS `producto_variantes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `producto_variantes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `precio_costo` decimal(12,2) NOT NULL DEFAULT 0.00,
  `precio_venta` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stock_actual` int(11) NOT NULL DEFAULT 0,
  `stock_minimo` int(11) NOT NULL DEFAULT 3,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `producto_variantes_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `producto_variantes`
--

LOCK TABLES `producto_variantes` WRITE;
/*!40000 ALTER TABLE `producto_variantes` DISABLE KEYS */;
INSERT INTO `producto_variantes` VALUES
(12,34,'OMSKY 10ML',1.00,60000.00,0,8,1,'2026-09-04 19:51:56');
/*!40000 ALTER TABLE `producto_variantes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `productos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `categoria_id` int(11) DEFAULT NULL,
  `codigo` varchar(50) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `precio_costo` decimal(12,2) NOT NULL DEFAULT 0.00,
  `precio_venta` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stock_actual` int(11) NOT NULL DEFAULT 0,
  `stock_minimo` int(11) NOT NULL DEFAULT 3,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `categoria_id` (`categoria_id`),
  KEY `idx_prod_activo` (`activo`),
  CONSTRAINT `productos_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES
(19,6,'PERF-M001','Hayaati Blanco','','prod_19_1786502054.jpeg',105000.00,200000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:22:31'),
(20,6,'PERF-M002','Hayaati Florence','','prod_20_1786996013.jpeg',105000.00,200000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:46:53'),
(21,6,'PERF-M003','Eclaire','','prod_21_1786995994.jpeg',180000.00,280000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:46:34'),
(22,6,'PERF-M004','Ameerat Al Arab','','prod_22_1786995969.jpeg',130000.00,220000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:46:09'),
(23,6,'PERF-M005','Habik','','prod_23_1786995954.jpeg',130000.00,220000.00,0,3,1,'2026-08-11 21:45:47','2026-09-03 10:52:35'),
(24,6,'PERF-M006','Yara Moi','','prod_24_1786502109.jpeg',135000.00,250000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:23:30'),
(25,6,'PERF-M007','Yara Candy','','prod_25_1786502149.jpeg',135000.00,250000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:23:10'),
(26,6,'PERF-M008','Al Fursan Unlimited (Mujer)','','prod_26_1786996448.jpeg',135000.00,200000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:54:08'),
(27,6,'PERF-M009','Qimmah For Women','','prod_27_1786995919.jpeg',105000.00,200000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:45:19'),
(28,6,'PERF-M010','Her Confession','','prod_28_1786995893.jpeg',175000.00,300000.00,0,3,1,'2026-08-11 21:45:47','2026-09-03 11:12:51'),
(29,6,'PERF-M011','Bade\'e Amethyst','','prod_29_1786502002.jpeg',120000.00,250000.00,0,3,1,'2026-08-11 21:45:47','2026-09-02 12:34:33'),
(30,6,'PERF-M012','Bade\'e Honor y Glory','','prod_30_1786502071.jpeg',120000.00,250000.00,0,3,1,'2026-08-11 21:45:47','2026-09-16 14:23:47'),
(31,6,'PERF-M013','Vulcan Baie','','prod_31_1786995878.jpeg',195000.00,340000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:44:38'),
(32,6,'PERF-M014','Mayar Cherry','','prod_32_1786502127.jpeg',160000.00,230000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:23:02'),
(33,5,'PERF-H001','Hayaati','','prod_33_1786501831.jpeg',120000.00,200000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:22:26'),
(34,5,'PERF-H002','Odyssey Mandarin Sky','','prod_34_1786995834.jpeg',184000.00,280000.00,1,3,1,'2026-08-11 21:45:47','2026-09-05 19:12:05'),
(35,5,'PERF-H003','Qaed Al Fursan','','prod_35_1786996181.jpeg',135000.00,200000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:49:41'),
(36,5,'PERF-H004','Al Fursan Unlimited','','prod_36_1786995939.jpeg',135000.00,200000.00,1,3,1,'2026-08-11 21:45:47','2026-08-27 10:56:20'),
(37,5,'PERF-H005','Al Fursan Untamed','','prod_37_1786501859.jpeg',135000.00,200000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:21:55'),
(38,5,'PERF-H006','The Kingdom','','prod_38_1786501884.jpeg',177000.00,295000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:22:53'),
(39,5,'PERF-H007','Kingsman','','prod_39_1786995810.jpeg',120000.00,200000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:43:30'),
(40,5,'PERF-H008','Daring Blue','','prod_40_1786995780.jpeg',110000.00,200000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:43:00'),
(41,5,'PERF-H009','9pm Afnan','','prod_41_1786501551.jpeg',160000.00,290000.00,1,3,1,'2026-08-11 21:45:47','2026-08-27 10:56:20'),
(42,5,'PERF-H010','CDN Intense Man','','prod_42_1786501622.jpeg',200000.00,300000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:22:08'),
(43,5,'PERF-H011','Hawas Fire','','prod_43_1786995761.jpeg',225000.00,320000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:42:41'),
(44,5,'PERF-H012','Khamrah','','prod_44_1786995632.jpeg',155000.00,250000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:40:32'),
(45,5,'PERF-H013','Odyssey Mega','','prod_45_1786501673.jpeg',150000.00,270000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:22:43'),
(46,5,'PERF-H014','Odyssey Go Mango','','prod_46_1786501646.jpeg',240000.00,350000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:22:48'),
(47,5,'PERF-H015','Hawas Ice','','prod_47_1786501900.jpeg',230000.00,350000.00,0,3,1,'2026-08-11 21:45:47','2026-09-03 10:53:54'),
(48,5,'PERF-H016','Odyssey Home','','prod_48_1786994881.jpeg',140000.00,240000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:28:01'),
(49,5,'PERF-H017','Fakhar Platin','','prod_49_1786501723.jpeg',150000.00,250000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:22:15'),
(50,5,'PERF-H018','Shaheen Gold','','prod_50_1786501924.jpeg',150000.00,250000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:23:34'),
(51,5,'PERF-H019','Salvo Intense EDP','','prod_51_1786501965.jpeg',140000.00,240000.00,1,3,1,'2026-08-11 21:45:47','2026-08-17 16:07:08'),
(52,5,'PERF-H020','Salvo Elixir','','prod_52_1786501947.jpeg',140000.00,240000.00,1,3,1,'2026-08-11 21:45:47','2026-08-12 22:23:25'),
(53,7,'skdsbds-02','loli','25k',NULL,50000.00,150000.00,3,3,0,'2026-08-11 22:55:14','2026-08-11 22:56:01');
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proveedores`
--

DROP TABLE IF EXISTS `proveedores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `proveedores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `notas` varchar(255) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proveedores`
--

LOCK TABLES `proveedores` WRITE;
/*!40000 ALTER TABLE `proveedores` DISABLE KEYS */;
/*!40000 ALTER TABLE `proveedores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(30) NOT NULL,
  `nombre` varchar(60) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES
(1,'admin','Administrador'),
(2,'supervisor','Supervisor'),
(3,'cajero','Cajero');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `turnos_caja`
--

DROP TABLE IF EXISTS `turnos_caja`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `turnos_caja` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `saldo_inicial` decimal(12,2) NOT NULL DEFAULT 0.00,
  `saldo_final_declarado` decimal(12,2) DEFAULT NULL,
  `saldo_final_calculado` decimal(12,2) DEFAULT NULL,
  `diferencia` decimal(12,2) DEFAULT NULL,
  `estado` enum('abierto','cerrado') NOT NULL DEFAULT 'abierto',
  `abierto_en` datetime NOT NULL DEFAULT current_timestamp(),
  `cerrado_en` datetime DEFAULT NULL,
  `notas_cierre` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_turno_estado` (`usuario_id`,`estado`),
  CONSTRAINT `turnos_caja_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `turnos_caja`
--

LOCK TABLES `turnos_caja` WRITE;
/*!40000 ALTER TABLE `turnos_caja` DISABLE KEYS */;
INSERT INTO `turnos_caja` VALUES
(10,1,0.00,NULL,NULL,NULL,'abierto','2026-10-27 22:05:57',NULL,NULL),
(11,4,0.00,NULL,NULL,NULL,'abierto','2026-11-28 09:27:51',NULL,NULL),
(12,5,0.00,NULL,NULL,NULL,'abierto','2026-11-28 09:58:52',NULL,NULL);
/*!40000 ALTER TABLE `turnos_caja` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `email` varchar(120) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `intentos_fallidos` int(11) NOT NULL DEFAULT 0,
  `bloqueado_hasta` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES
(1,'Administrador','admin','admin@arxparfums.com','$2y$10$cvYfMu6puwIAJAoOA81byemV7IHfVKC4XMLSg4q0GPc4ISZvsj/lm',1,1,'2026-06-30 21:41:33',0,NULL),
(4,'Alexis Cañete','Barberia','lazonavip8@gmail.com','$2y$10$cvYfMu6puwIAJAoOA81byemV7IHfVKC4XMLSg4q0GPc4ISZvsj/lm',1,1,'2026-08-29 15:45:31',0,NULL),
(5,'Alan Cabrera','Soporte',NULL,'$2y$10$cvYfMu6puwIAJAoOA81byemV7IHfVKC4XMLSg4q0GPc4ISZvsj/lm',1,1,'2026-08-30 09:46:53',0,NULL);
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `venta_detalle`
--

DROP TABLE IF EXISTS `venta_detalle`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `venta_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `venta_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `variante_id` int(11) DEFAULT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(12,2) NOT NULL,
  `costo_unitario` decimal(12,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `venta_id` (`venta_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `venta_detalle_ibfk_1` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `venta_detalle_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `venta_detalle`
--

LOCK TABLES `venta_detalle` WRITE;
/*!40000 ALTER TABLE `venta_detalle` DISABLE KEYS */;
INSERT INTO `venta_detalle` VALUES
(73,55,29,NULL,1,250000.00,120000.00,250000.00),
(74,56,23,NULL,1,220000.00,130000.00,220000.00),
(75,57,47,NULL,1,350000.00,230000.00,350000.00),
(76,58,28,NULL,1,300000.00,175000.00,300000.00),
(77,59,34,NULL,1,280000.00,184000.00,280000.00),
(78,60,30,NULL,1,250000.00,120000.00,250000.00);
/*!40000 ALTER TABLE `venta_detalle` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ventas`
--

DROP TABLE IF EXISTS `ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ventas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero_factura` varchar(20) NOT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `turno_caja_id` int(11) NOT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp(),
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tipo_pago` enum('efectivo','tarjeta','transferencia','credito') NOT NULL DEFAULT 'efectivo',
  `estado` enum('pagada','credito','anulada') NOT NULL DEFAULT 'pagada',
  `notas` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_factura` (`numero_factura`),
  KEY `cliente_id` (`cliente_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `turno_caja_id` (`turno_caja_id`),
  KEY `idx_venta_fecha` (`fecha_hora`),
  KEY `idx_venta_estado` (`estado`),
  CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ventas_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ventas_ibfk_3` FOREIGN KEY (`turno_caja_id`) REFERENCES `turnos_caja` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ventas`
--

LOCK TABLES `ventas` WRITE;
/*!40000 ALTER TABLE `ventas` DISABLE KEYS */;
INSERT INTO `ventas` VALUES
(55,'0001-0000001',14,4,11,'2026-12-01 12:34:33',250000.00,0.00,250000.00,'credito','credito',NULL),
(56,'0001-0000002',15,4,11,'2026-12-02 10:52:35',220000.00,0.00,220000.00,'credito','credito',NULL),
(57,'0001-0000003',NULL,4,11,'2026-12-02 10:53:54',350000.00,0.00,350000.00,'efectivo','pagada',NULL),
(58,'0001-0000004',16,4,11,'2026-12-02 11:12:51',300000.00,0.00,300000.00,'credito','credito',NULL),
(59,'0001-0000005',17,4,11,'2026-12-04 19:12:05',280000.00,0.00,280000.00,'credito','credito',NULL),
(60,'0001-0000006',18,4,11,'2026-12-15 14:23:47',250000.00,0.00,250000.00,'credito','credito',NULL);
/*!40000 ALTER TABLE `ventas` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-15  9:12:33
