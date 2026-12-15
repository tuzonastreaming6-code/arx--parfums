-- =========================================================
-- ARX PARFUMS - MIGRACION v2 -> v3
--
-- USAR ESTE ARCHIVO SI YA TENES DATOS CARGADOS.
-- No borra nada: solo agrega las tablas y columnas que faltan.
--
-- COMO EJECUTARLO:
--   1. HACE UN BACKUP PRIMERO (tools/backup.php o exportar desde phpMyAdmin)
--   2. phpMyAdmin -> base "arx_parfums" -> pestaña SQL
--   3. Pega TODO este archivo y dale a "Continuar"
--
-- Es seguro correrlo dos veces: todo usa IF NOT EXISTS.
-- =========================================================

USE arx_parfums;

-- ---------------------------------------------------------
-- 1. PRODUCTOS: columna de imagen
-- ---------------------------------------------------------
ALTER TABLE productos
  ADD COLUMN IF NOT EXISTS imagen VARCHAR(255) NULL AFTER descripcion;

ALTER TABLE productos
  ADD INDEX IF NOT EXISTS idx_prod_activo (activo);

-- ---------------------------------------------------------
-- 2. VARIANTES DE PRODUCTO (la tabla nunca estuvo en el .sql)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS producto_variantes (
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

-- ---------------------------------------------------------
-- 3. COTIZACIONES (el modulo existe pero las tablas no)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS cotizaciones (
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

CREATE TABLE IF NOT EXISTS cotizacion_detalle (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cotizacion_id INT NOT NULL,
  producto_id INT NOT NULL,
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- 4. KARDEX: saber si el movimiento fue de una variante
-- ---------------------------------------------------------
ALTER TABLE movimientos_stock
  ADD COLUMN IF NOT EXISTS variante_id INT NULL AFTER producto_id;

ALTER TABLE movimientos_stock
  ADD INDEX IF NOT EXISTS idx_kardex_prod (producto_id, creado_en);

-- ---------------------------------------------------------
-- 5. VENTA_DETALLE: congelar el costo y guardar la variante
--    (sin esto, la ganancia de meses pasados cambia sola
--     cada vez que actualizas el precio de costo)
-- ---------------------------------------------------------
ALTER TABLE venta_detalle
  ADD COLUMN IF NOT EXISTS variante_id INT NULL AFTER producto_id,
  ADD COLUMN IF NOT EXISTS costo_unitario DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER precio_unitario;

-- Rellenar el costo historico de las ventas que ya existen,
-- usando el costo actual del producto (es lo mejor que tenemos)
UPDATE venta_detalle vd
JOIN productos p ON p.id = vd.producto_id
SET vd.costo_unitario = p.precio_costo
WHERE vd.costo_unitario = 0;

-- ---------------------------------------------------------
-- 6. CAJA: separar efectivo de tarjeta/transferencia
--    ESTE ES EL ARREGLO CLAVE DEL ARQUEO
-- ---------------------------------------------------------
ALTER TABLE caja_movimientos
  ADD COLUMN IF NOT EXISTS metodo_pago
    ENUM('efectivo','tarjeta','transferencia','otro') NOT NULL DEFAULT 'efectivo' AFTER tipo;

-- Corregir los movimientos ya cargados: si la venta fue con
-- tarjeta o transferencia, ese dinero NO estaba en el cajon.
UPDATE caja_movimientos cm
JOIN ventas v ON v.id = cm.venta_id
SET cm.metodo_pago = v.tipo_pago
WHERE v.tipo_pago IN ('tarjeta','transferencia');

ALTER TABLE caja_movimientos
  ADD INDEX IF NOT EXISTS idx_caja_turno (turno_caja_id),
  ADD INDEX IF NOT EXISTS idx_caja_fecha (fecha_hora);

-- ---------------------------------------------------------
-- 7. CREDITOS: entrega inicial (anticipo)
-- ---------------------------------------------------------
ALTER TABLE cuentas_credito
  ADD COLUMN IF NOT EXISTS anticipo DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER monto_total;

ALTER TABLE cuentas_credito
  MODIFY COLUMN estado ENUM('activa','pagada','vencida','anulada') NOT NULL DEFAULT 'activa';

ALTER TABLE cuentas_credito
  ADD INDEX IF NOT EXISTS idx_credito_cliente (cliente_id, estado);

-- ---------------------------------------------------------
-- 8. CUOTAS: sacar 'vencida' del estado guardado
--    "Vencida" pasa a calcularse comparando la fecha, asi
--    nunca mas pisa el estado 'parcial'.
-- ---------------------------------------------------------

-- Primero devolvemos a su estado real las que hoy figuran como 'vencida'
UPDATE cuotas SET estado = 'parcial'
  WHERE estado = 'vencida' AND monto_pagado > 0;
UPDATE cuotas SET estado = 'pendiente'
  WHERE estado = 'vencida' AND monto_pagado = 0;

ALTER TABLE cuotas
  MODIFY COLUMN estado ENUM('pendiente','parcial','pagada','anulada') NOT NULL DEFAULT 'pendiente';

ALTER TABLE cuotas
  ADD INDEX IF NOT EXISTS idx_cuota_venc (fecha_vencimiento, estado);

-- ---------------------------------------------------------
-- 9. HISTORIAL DE COBROS DE CUOTA (no existia)
--    Sin esto no se puede auditar ni anular un cobro.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS cuota_pagos (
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

-- Reconstruir el historial de los cobros que ya se hicieron.
-- No sabemos la fecha exacta de cada pago parcial, asi que
-- creamos un unico registro por cuota con el total ya pagado.
INSERT INTO cuota_pagos (cuota_id, monto, metodo_pago, nota, creado_en)
SELECT c.id, c.monto_pagado, 'efectivo',
       'Pago migrado desde la version anterior del sistema',
       COALESCE(c.fecha_pago, NOW())
FROM cuotas c
WHERE c.monto_pagado > 0
  AND NOT EXISTS (SELECT 1 FROM cuota_pagos cp WHERE cp.cuota_id = c.id);

-- ---------------------------------------------------------


-- ---------------------------------------------------------
-- 11. USUARIOS: bloqueo por intentos fallidos de login
-- ---------------------------------------------------------
ALTER TABLE usuarios
  ADD COLUMN IF NOT EXISTS intentos_fallidos INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS bloqueado_hasta DATETIME NULL;

-- ---------------------------------------------------------
-- 12. INDICES para que los reportes no se arrastren
-- ---------------------------------------------------------
ALTER TABLE ventas
  ADD INDEX IF NOT EXISTS idx_venta_fecha (fecha_hora),
  ADD INDEX IF NOT EXISTS idx_venta_estado (estado);

ALTER TABLE gastos     ADD INDEX IF NOT EXISTS idx_gasto_fecha (fecha);
ALTER TABLE ingresos_extra ADD INDEX IF NOT EXISTS idx_ing_fecha (fecha);
ALTER TABLE logs_auditoria ADD INDEX IF NOT EXISTS idx_log_fecha (creado_en);
ALTER TABLE turnos_caja    ADD INDEX IF NOT EXISTS idx_turno_estado (usuario_id, estado);

-- =========================================================
-- LISTO. Verificacion rapida (deberia devolver 5 filas):
-- =========================================================
SELECT 'producto_variantes' AS tabla, COUNT(*) AS filas FROM producto_variantes
UNION ALL SELECT 'cotizaciones', COUNT(*) FROM cotizaciones
UNION ALL SELECT 'cotizacion_detalle', COUNT(*) FROM cotizacion_detalle
UNION ALL SELECT 'cuota_pagos', COUNT(*) FROM cuota_pagos
UNION ALL SELECT 'ventas', COUNT(*) FROM ventas;
