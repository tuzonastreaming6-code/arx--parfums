-- =========================================================
-- ARX PARFUMS - Base de datos completa
-- Version 3 (sincronizada con el codigo real)
--
-- Cambios respecto a la v2:
--   + producto_variantes          (faltaba: el POS y el catalogo la usan)
--   + productos.imagen            (faltaba: inventario/editar.php la usa)
--   + cotizaciones                (faltaba: el modulo entero la usa)
--   + cotizacion_detalle          (faltaba)
--   + cuota_pagos                 (nueva: historial auditable de cobros)
--   + caja_movimientos.metodo_pago(nueva: separa efectivo de tarjeta/transf)
--   + venta_detalle.costo_unitario(nueva: congela el costo del momento)
--   + venta_detalle.variante_id   (nueva: saber que variante se vendio)
--   + movimientos_stock.variante_id
--   + cuentas_credito.anticipo    (nueva: entrega inicial)
--   + indices para reportes
--
-- IMPORTANTE: este archivo es para una instalacion NUEVA (base vacia).
-- Si ya tenes datos cargados, usa database/migracion_v3.sql en su lugar.
-- =========================================================

CREATE DATABASE IF NOT EXISTS arx_parfums
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE arx_parfums;

-- =========================================================
-- 1. USUARIOS Y ROLES
-- =========================================================

CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  nombre VARCHAR(60) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  usuario VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(120) NULL,
  password VARCHAR(255) NOT NULL,
  role_id INT NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  intentos_fallidos INT NOT NULL DEFAULT 0,
  bloqueado_hasta DATETIME NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

-- =========================================================
-- 2. PRODUCTOS, VARIANTES E INVENTARIO
-- =========================================================

CREATE TABLE categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  categoria_id INT NULL,
  codigo VARCHAR(50) NOT NULL UNIQUE,
  nombre VARCHAR(150) NOT NULL,
  descripcion VARCHAR(255) NULL,
  imagen VARCHAR(255) NULL,
  precio_costo DECIMAL(12,2) NOT NULL DEFAULT 0,
  precio_venta DECIMAL(12,2) NOT NULL DEFAULT 0,
  stock_actual INT NOT NULL DEFAULT 0,
  stock_minimo INT NOT NULL DEFAULT 3,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL,
  INDEX idx_prod_activo (activo)
) ENGINE=InnoDB;

-- Presentaciones de un mismo producto (30ml, 65ml, 100ml...)
CREATE TABLE producto_variantes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  precio_costo DECIMAL(12,2) NOT NULL DEFAULT 0,
  precio_venta DECIMAL(12,2) NOT NULL DEFAULT 0,
  stock_actual INT NOT NULL DEFAULT 0,
  stock_minimo INT NOT NULL DEFAULT 3,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
  INDEX idx_var_producto (producto_id, activo)
) ENGINE=InnoDB;

-- Kardex: todo movimiento de stock, venga de donde venga
CREATE TABLE movimientos_stock (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  variante_id INT NULL,
  tipo ENUM('entrada','salida') NOT NULL,
  cantidad INT NOT NULL,
  motivo VARCHAR(100) NOT NULL,
  referencia_id INT NULL,
  usuario_id INT NULL,
  stock_resultante INT NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
  FOREIGN KEY (variante_id) REFERENCES producto_variantes(id) ON DELETE SET NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX idx_kardex_prod (producto_id, creado_en)
) ENGINE=InnoDB;

-- =========================================================
-- 3. CLIENTES
-- =========================================================

CREATE TABLE clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  telefono VARCHAR(30) NULL,
  email VARCHAR(120) NULL,
  direccion VARCHAR(255) NULL,
  documento VARCHAR(40) NULL,
  notas VARCHAR(255) NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- 4. CAJA POR TURNOS
-- =========================================================

CREATE TABLE turnos_caja (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  saldo_inicial DECIMAL(12,2) NOT NULL DEFAULT 0,
  saldo_final_declarado DECIMAL(12,2) NULL,
  saldo_final_calculado DECIMAL(12,2) NULL,
  diferencia DECIMAL(12,2) NULL,
  estado ENUM('abierto','cerrado') NOT NULL DEFAULT 'abierto',
  abierto_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cerrado_en DATETIME NULL,
  notas_cierre VARCHAR(255) NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  INDEX idx_turno_estado (usuario_id, estado)
) ENGINE=InnoDB;

-- =========================================================
-- 5. VENTAS
-- =========================================================

CREATE TABLE ventas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero_factura VARCHAR(20) NOT NULL UNIQUE,
  cliente_id INT NULL,
  usuario_id INT NULL,
  turno_caja_id INT NOT NULL,
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  descuento DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  tipo_pago ENUM('efectivo','tarjeta','transferencia','credito') NOT NULL DEFAULT 'efectivo',
  estado ENUM('pagada','credito','anulada') NOT NULL DEFAULT 'pagada',
  notas VARCHAR(255) NULL,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  FOREIGN KEY (turno_caja_id) REFERENCES turnos_caja(id),
  INDEX idx_venta_fecha (fecha_hora),
  INDEX idx_venta_estado (estado)
) ENGINE=InnoDB;

CREATE TABLE venta_detalle (
  id INT AUTO_INCREMENT PRIMARY KEY,
  venta_id INT NOT NULL,
  producto_id INT NOT NULL,
  variante_id INT NULL,
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(12,2) NOT NULL,
  costo_unitario DECIMAL(12,2) NOT NULL DEFAULT 0,
  subtotal DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE RESTRICT,
  FOREIGN KEY (variante_id) REFERENCES producto_variantes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================================================
-- 6. MOVIMIENTOS DE CAJA
-- =========================================================

CREATE TABLE caja_movimientos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  turno_caja_id INT NOT NULL,
  tipo ENUM('ingreso','egreso') NOT NULL,
  metodo_pago ENUM('efectivo','tarjeta','transferencia','otro') NOT NULL DEFAULT 'efectivo',
  concepto VARCHAR(150) NOT NULL,
  categoria VARCHAR(60) NULL,
  monto DECIMAL(12,2) NOT NULL,
  venta_id INT NULL,
  usuario_id INT NULL,
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (turno_caja_id) REFERENCES turnos_caja(id),
  FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE SET NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX idx_caja_turno (turno_caja_id),
  INDEX idx_caja_fecha (fecha_hora)
) ENGINE=InnoDB;

-- =========================================================
-- 7. CREDITOS Y CUOTAS
-- =========================================================

CREATE TABLE cuentas_credito (
  id INT AUTO_INCREMENT PRIMARY KEY,
  venta_id INT NOT NULL,
  cliente_id INT NOT NULL,
  monto_total DECIMAL(12,2) NOT NULL,
  anticipo DECIMAL(12,2) NOT NULL DEFAULT 0,
  numero_cuotas INT NOT NULL DEFAULT 1,
  fecha_inicio DATE NOT NULL,
  estado ENUM('activa','pagada','vencida','anulada') NOT NULL DEFAULT 'activa',
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
  INDEX idx_credito_cliente (cliente_id, estado)
) ENGINE=InnoDB;

CREATE TABLE cuotas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cuenta_credito_id INT NOT NULL,
  numero_cuota INT NOT NULL,
  monto DECIMAL(12,2) NOT NULL,
  monto_pagado DECIMAL(12,2) NOT NULL DEFAULT 0,
  fecha_vencimiento DATE NOT NULL,
  fecha_pago DATETIME NULL,
  estado ENUM('pendiente','parcial','pagada','anulada') NOT NULL DEFAULT 'pendiente',
  FOREIGN KEY (cuenta_credito_id) REFERENCES cuentas_credito(id) ON DELETE CASCADE,
  INDEX idx_cuota_venc (fecha_vencimiento, estado)
) ENGINE=InnoDB;

-- Historial auditable de cobros de cuota.
-- El campo "vencida" ya NO se guarda en cuotas.estado: se calcula
-- comparando fecha_vencimiento con la fecha de hoy. Asi nunca pisa
-- el estado 'parcial' y no hace falta un UPDATE masivo cada vez.
CREATE TABLE cuota_pagos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cuota_id INT NOT NULL,
  monto DECIMAL(12,2) NOT NULL,
  metodo_pago ENUM('efectivo','tarjeta','transferencia','otro') NOT NULL DEFAULT 'efectivo',
  turno_caja_id INT NULL,
  caja_movimiento_id INT NULL,
  usuario_id INT NULL,
  nota VARCHAR(150) NULL,
  anulado TINYINT(1) NOT NULL DEFAULT 0,
  anulado_por INT NULL,
  anulado_en DATETIME NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cuota_id) REFERENCES cuotas(id) ON DELETE CASCADE,
  FOREIGN KEY (turno_caja_id) REFERENCES turnos_caja(id) ON DELETE SET NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  FOREIGN KEY (anulado_por) REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX idx_cpago_cuota (cuota_id, anulado)
) ENGINE=InnoDB;

-- =========================================================
-- 8. PROVEEDORES Y COMPRAS
-- =========================================================

CREATE TABLE proveedores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  telefono VARCHAR(30) NULL,
  email VARCHAR(120) NULL,
  direccion VARCHAR(255) NULL,
  notas VARCHAR(255) NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE compras (
  id INT AUTO_INCREMENT PRIMARY KEY,
  proveedor_id INT NOT NULL,
  usuario_id INT NULL,
  numero_comprobante VARCHAR(50) NULL,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  estado_pago ENUM('pagada','deuda','parcial') NOT NULL DEFAULT 'pagada',
  monto_pagado DECIMAL(12,2) NOT NULL DEFAULT 0,
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  notas VARCHAR(255) NULL,
  FOREIGN KEY (proveedor_id) REFERENCES proveedores(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE compra_detalle (
  id INT AUTO_INCREMENT PRIMARY KEY,
  compra_id INT NOT NULL,
  producto_id INT NOT NULL,
  cantidad INT NOT NULL,
  costo_unitario DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (compra_id) REFERENCES compras(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

CREATE TABLE pagos_proveedor (
  id INT AUTO_INCREMENT PRIMARY KEY,
  compra_id INT NOT NULL,
  monto DECIMAL(12,2) NOT NULL,
  usuario_id INT NULL,
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (compra_id) REFERENCES compras(id) ON DELETE CASCADE,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================================================
-- 9. COTIZACIONES
-- =========================================================

CREATE TABLE cotizaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero VARCHAR(20) NOT NULL UNIQUE,
  cliente_id INT NULL,
  cliente_nombre VARCHAR(150) NULL,
  usuario_id INT NULL,
  fecha DATE NOT NULL DEFAULT (CURRENT_DATE),
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  descuento DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  estado ENUM('pendiente','aceptada','rechazada','convertida') NOT NULL DEFAULT 'pendiente',
  notas VARCHAR(255) NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE cotizacion_detalle (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cotizacion_id INT NOT NULL,
  producto_id INT NOT NULL,
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

-- =========================================================


-- =========================================================
-- 11. CONTABILIDAD
-- =========================================================

CREATE TABLE gastos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  categoria VARCHAR(60) NOT NULL,
  monto DECIMAL(12,2) NOT NULL,
  descripcion VARCHAR(255) NULL,
  usuario_id INT NULL,
  fecha DATE NOT NULL DEFAULT (CURRENT_DATE),
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX idx_gasto_fecha (fecha)
) ENGINE=InnoDB;

CREATE TABLE ingresos_extra (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fuente VARCHAR(100) NOT NULL,
  monto DECIMAL(12,2) NOT NULL,
  descripcion VARCHAR(255) NULL,
  usuario_id INT NULL,
  fecha DATE NOT NULL DEFAULT (CURRENT_DATE),
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX idx_ing_fecha (fecha)
) ENGINE=InnoDB;

-- =========================================================
-- 12. AUDITORIA
-- =========================================================

CREATE TABLE logs_auditoria (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NULL,
  accion VARCHAR(60) NOT NULL,
  tabla_afectada VARCHAR(60) NOT NULL,
  registro_id INT NULL,
  detalle VARCHAR(500) NULL,
  ip VARCHAR(45) NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX idx_log_fecha (creado_en)
) ENGINE=InnoDB;

-- =========================================================
-- DATOS INICIALES
-- El usuario admin NO se crea aca: lo crea install.php con un
-- hash real generado por PHP (asi nunca queda un hash hardcodeado).
-- =========================================================

INSERT INTO roles (codigo, nombre) VALUES
('admin', 'Administrador'),
('supervisor', 'Supervisor'),
('cajero', 'Cajero');

INSERT INTO categorias (nombre) VALUES
('Perfumes hombre'), ('Perfumes mujer'), ('Esencias'), ('Accesorios');
