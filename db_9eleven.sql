-- phpMyAdmin SQL Dump (versión corregida)
-- Proyecto: Sistema de Gestión de Inventario - Minimarket 9Eleven
-- Cambios respecto a la versión original:
--   1. Se agregó `stockMinimo` a `productos` (necesario para las alertas de stock)
--   2. Se separó `ventas` en `ventas` (encabezado) + `detalle_ventas` (productos por venta)
--   3. Se eliminó la tabla `reportes` (ahora se genera con consultas SQL, no se almacena)
--   4. Se eliminó la tabla `alerta_stock` (ahora se genera comparando stockActual vs stockMinimo)
--
-- Servidor: 127.0.0.1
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
-- Base de datos: `db_9eleven`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `administrador`
--

CREATE TABLE `administrador` (
  `ID_Administrador` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(120) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  PRIMARY KEY (`ID_Administrador`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `administrador`
--

INSERT INTO `administrador` (`ID_Administrador`, `email`, `contrasena`) VALUES
(1, 'gmaileleven3@gmail.com', '$2y$10$BP6CjLK5lJjj0SEGLow6cuCZPsL96B3lWqGnDu5mggg2//Dov7TnC'),
(2, 'miguel.lujan@correounivalle.edu.co', '$2y$10$VxKC8WqDfILwpFSmMhWbqeC0SqBEGkxJwEXwAQ26Pf5XPsjl71oK2'),
(3, 'brahian.alzate@correounivalle.edu.co', '$2y$10$wfIsXPzIJNAyKCS3nEs3WO3NZgVCWXFxYdYh6wbgqzEVUQOWhnrHa'),
(4, 'felnunav@gmail.com', '$2y$10$WJoJZKUWnbWKEqvusTbFceZV2VSJllrrD28XCJmsoc3nAHerkUfz2');
-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `ID_Categoria` int(11) NOT NULL AUTO_INCREMENT,
  `nombreCategoria` varchar(100) NOT NULL,
  PRIMARY KEY (`ID_Categoria`),
  UNIQUE KEY `nombreCategoria` (`nombreCategoria`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categorias`
--

INSERT INTO `categorias` (`ID_Categoria`, `nombreCategoria`) VALUES
(1, 'Bebidas'),
(2, 'Snacks'),
(3, 'Lácteos'),
(4, 'Aseo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `ID_Producto` int(11) NOT NULL AUTO_INCREMENT,
  `codigoProducto` varchar(50) NOT NULL,
  `nombreProducto` varchar(150) NOT NULL,
  `informacionGeneral` text DEFAULT NULL,
  `precioCompra` double NOT NULL DEFAULT 0,
  `precioVenta` double NOT NULL DEFAULT 0,
  `iva` double NOT NULL DEFAULT 0,
  `stockActual` int(11) NOT NULL DEFAULT 0,
  `stockMinimo` int(11) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `ID_Categoria` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID_Producto`),
  UNIQUE KEY `codigoProducto` (`codigoProducto`),
  KEY `fk_prod_cat` (`ID_Categoria`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`ID_Producto`, `codigoProducto`, `nombreProducto`, `informacionGeneral`, `precioCompra`, `precioVenta`, `iva`, `stockActual`, `stockMinimo`, `activo`, `ID_Categoria`) VALUES
(1, 'P001', 'Agua 600ml', NULL, 800, 1200, 0, 50, 20, 1, 1),
(2, 'P002', 'Papas fritas', NULL, 1200, 2000, 19, 30, 15, 1, 2),
(3, 'P003', 'Leche entera', NULL, 2500, 3200, 0, 20, 30, 1, 3);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedores`
--

CREATE TABLE `proveedores` (
  `ID_Proveedor` int(11) NOT NULL AUTO_INCREMENT,
  `nombreEmpresa` varchar(150) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `contacto` varchar(100) DEFAULT NULL,
  `ID_Categoria` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID_Proveedor`),
  KEY `fk_prov_cat` (`ID_Categoria`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `proveedores`
--

INSERT INTO `proveedores` (`ID_Proveedor`, `nombreEmpresa`, `telefono`, `contacto`, `ID_Categoria`) VALUES
(1, 'Distribuidora Norte', '3001234567', 'Carlos Pérez', 1),
(2, 'Snacks S.A.S', '3117654321', 'Laura Gómez', 2);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas` (encabezado)
--

CREATE TABLE `ventas` (
  `ID_Venta` int(11) NOT NULL AUTO_INCREMENT,
  `fechaVenta` date NOT NULL,
  `totalVenta` double NOT NULL DEFAULT 0,
  `ID_Administrador` int(11) NOT NULL,
  PRIMARY KEY (`ID_Venta`),
  KEY `fk_venta_admin` (`ID_Administrador`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`ID_Venta`, `fechaVenta`, `totalVenta`, `ID_Administrador`) VALUES
(1, '2026-06-16', 4400, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_ventas`
--

CREATE TABLE `detalle_ventas` (
  `ID_Detalle` int(11) NOT NULL AUTO_INCREMENT,
  `ID_Venta` int(11) NOT NULL,
  `ID_Producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `precioUnitario` double NOT NULL DEFAULT 0,
  `subtotal` double NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID_Detalle`),
  KEY `fk_detalle_venta` (`ID_Venta`),
  KEY `fk_detalle_prod` (`ID_Producto`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `detalle_ventas`
--

INSERT INTO `detalle_ventas` (`ID_Detalle`, `ID_Venta`, `ID_Producto`, `cantidad`, `precioUnitario`, `subtotal`) VALUES
(1, 1, 1, 2, 1200, 2400),
(2, 1, 2, 1, 2000, 2000);

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `productos`
--
ALTER TABLE `productos`
  ADD CONSTRAINT `fk_prod_cat` FOREIGN KEY (`ID_Categoria`) REFERENCES `categorias` (`ID_Categoria`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `proveedores`
--
ALTER TABLE `proveedores`
  ADD CONSTRAINT `fk_prov_cat` FOREIGN KEY (`ID_Categoria`) REFERENCES `categorias` (`ID_Categoria`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `fk_venta_admin` FOREIGN KEY (`ID_Administrador`) REFERENCES `administrador` (`ID_Administrador`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
  ADD CONSTRAINT `fk_detalle_venta` FOREIGN KEY (`ID_Venta`) REFERENCES `ventas` (`ID_Venta`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detalle_prod` FOREIGN KEY (`ID_Producto`) REFERENCES `productos` (`ID_Producto`) ON UPDATE CASCADE;

--
-- Estructura de tablas para `entradas` y `detalle_entradas` (issue #7)
--

CREATE TABLE IF NOT EXISTS `entradas` (
  `ID_Entrada` int(11) NOT NULL AUTO_INCREMENT,
  `fechaEntrada` date NOT NULL,
  `totalEntrada` double NOT NULL DEFAULT 0,
  `ID_Proveedor` int(11) DEFAULT NULL,
  `ID_Administrador` int(11) NOT NULL,
  PRIMARY KEY (`ID_Entrada`),
  KEY `fk_entrada_prov` (`ID_Proveedor`),
  KEY `fk_entrada_admin` (`ID_Administrador`),
  CONSTRAINT `fk_entrada_prov` FOREIGN KEY (`ID_Proveedor`) REFERENCES `proveedores` (`ID_Proveedor`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_entrada_admin` FOREIGN KEY (`ID_Administrador`) REFERENCES `administrador` (`ID_Administrador`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `detalle_entradas` (
  `ID_Detalle` int(11) NOT NULL AUTO_INCREMENT,
  `ID_Entrada` int(11) NOT NULL,
  `ID_Producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `precioUnitario` double NOT NULL DEFAULT 0,
  `subtotal` double NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID_Detalle`),
  KEY `fk_dentrada_entrada` (`ID_Entrada`),
  KEY `fk_dentrada_prod` (`ID_Producto`),
  CONSTRAINT `fk_dentrada_entrada` FOREIGN KEY (`ID_Entrada`) REFERENCES `entradas` (`ID_Entrada`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_dentrada_prod` FOREIGN KEY (`ID_Producto`) REFERENCES `productos` (`ID_Producto`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estructura para recuperar contraseñas (issue #13).
-- Solo se guarda el hash SHA-256 del token; el token original se envía por correo.
CREATE TABLE IF NOT EXISTS `recuperaciones_contrasena` (
  `ID_Recuperacion` int(11) NOT NULL AUTO_INCREMENT,
  `ID_Administrador` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expira_en` datetime NOT NULL,
  `usado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`ID_Recuperacion`),
  UNIQUE KEY `uq_recuperacion_token_hash` (`token_hash`),
  KEY `idx_recuperacion_admin` (`ID_Administrador`),
  CONSTRAINT `fk_recuperacion_admin` FOREIGN KEY (`ID_Administrador`)
    REFERENCES `administrador` (`ID_Administrador`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;