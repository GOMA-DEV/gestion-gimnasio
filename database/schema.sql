-- Esquema de la base de datos del gimnasio (MySQL 8 o MariaDB 10.6 en adelante).
-- Se puede ejecutar varias veces: solo crea lo que falta.

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS planes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(60) NOT NULL,
  duracion_dias SMALLINT UNSIGNED NOT NULL,
  precio DECIMAL(10,2) NOT NULL,
  descripcion VARCHAR(160) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT chk_planes_duracion CHECK (duracion_dias BETWEEN 1 AND 730),
  CONSTRAINT chk_planes_precio CHECK (precio >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS socios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  documento VARCHAR(20) NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  apellido VARCHAR(60) NOT NULL,
  telefono VARCHAR(20) NULL,
  email VARCHAR(120) NULL,
  fecha_nacimiento DATE NULL,
  notas VARCHAR(255) NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_socios_documento (documento),
  KEY idx_socios_apellido_nombre (apellido, nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cada pago cubre un periodo. La membresía de un socio vence el último día
-- del periodo más lejano que haya pagado.
CREATE TABLE IF NOT EXISTS pagos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  socio_id INT UNSIGNED NOT NULL,
  plan_id INT UNSIGNED NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  metodo VARCHAR(20) NOT NULL,
  fecha_pago DATE NOT NULL,
  periodo_inicio DATE NOT NULL,
  periodo_fin DATE NOT NULL,
  registrado_por INT UNSIGNED NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pagos_fecha (fecha_pago),
  KEY idx_pagos_socio_fin (socio_id, periodo_fin),
  CONSTRAINT fk_pagos_socio FOREIGN KEY (socio_id) REFERENCES socios (id) ON DELETE RESTRICT,
  CONSTRAINT fk_pagos_plan FOREIGN KEY (plan_id) REFERENCES planes (id) ON DELETE RESTRICT,
  CONSTRAINT fk_pagos_usuario FOREIGN KEY (registrado_por) REFERENCES usuarios (id) ON DELETE SET NULL,
  CONSTRAINT chk_pagos_monto CHECK (monto > 0),
  CONSTRAINT chk_pagos_metodo CHECK (metodo IN ('efectivo', 'tarjeta', 'transferencia', 'billetera')),
  CONSTRAINT chk_pagos_periodo CHECK (periodo_fin >= periodo_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asistencias (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  socio_id INT UNSIGNED NOT NULL,
  entrada DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_asistencias_entrada (entrada),
  KEY idx_asistencias_socio (socio_id, entrada),
  CONSTRAINT fk_asistencias_socio FOREIGN KEY (socio_id) REFERENCES socios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vencimiento vigente de cada socio con al menos un pago.
CREATE OR REPLACE VIEW vista_membresias AS
SELECT socio_id, MAX(periodo_fin) AS vence, COUNT(*) AS pagos
FROM pagos
GROUP BY socio_id;
