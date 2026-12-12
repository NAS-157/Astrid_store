-- =====================================================================
-- Store Astrid - Esquema para HOSTING (sin datos de prueba)
-- Basado en el modelo relacional del informe, Avance N°2 (4.2 Diseño Físico)
-- Convenciones: tablas en singular y minúsculas, claves foráneas = tabla_id,
-- montos en pesos chilenos como entero, borrado lógico en producto.
-- =====================================================================

-- IMPORTANTE: primero selecciona (o crea) la base de datos en phpMyAdmin y luego importa este archivo.
SET NAMES utf8mb4; -- evita que tildes y ñ se guarden mal, se importe como se importe

-- ---------------------------------------------------------------------
-- GRUPO A: tablas sin dependencias
-- ---------------------------------------------------------------------

CREATE TABLE rol (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE categoria (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE,
  slug VARCHAR(100) NOT NULL UNIQUE,
  activa TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE producto (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  slug VARCHAR(170) NOT NULL UNIQUE,
  descripcion TEXT NULL,
  precio INT UNSIGNED NOT NULL DEFAULT 0,          -- CLP, sin decimales
  modalidad ENUM('compra','cotizacion','ambas') NOT NULL DEFAULT 'compra', -- compra=carrito, cotizacion=WhatsApp
  activo TINYINT(1) NOT NULL DEFAULT 0,            -- 1 = publicado, 0 = borrador
  destacado TINYINT(1) NOT NULL DEFAULT 0,         -- aparece en "Recomendados"
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at TIMESTAMP NULL DEFAULT NULL           -- borrado lógico
) ENGINE=InnoDB;

CREATE TABLE estado_pedido (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE metodo_envio (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  requiere_direccion TINYINT(1) NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE metodo_pago (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  es_pasarela TINYINT(1) NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE configuracion (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  clave VARCHAR(60) NOT NULL UNIQUE,
  valor VARCHAR(255) NULL,
  descripcion VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- GRUPO B: dependen del grupo A
-- ---------------------------------------------------------------------

CREATE TABLE usuario (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  rol_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  telefono VARCHAR(20) NULL,
  password VARCHAR(255) NOT NULL,                  -- hash (password_hash), nunca texto plano
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (rol_id) REFERENCES rol(id)
) ENGINE=InnoDB;

CREATE TABLE producto_categoria (
  producto_id INT UNSIGNED NOT NULL,
  categoria_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (producto_id, categoria_id),
  FOREIGN KEY (producto_id) REFERENCES producto(id) ON DELETE CASCADE,
  FOREIGN KEY (categoria_id) REFERENCES categoria(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE imagen_producto (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  producto_id INT UNSIGNED NOT NULL,
  url VARCHAR(255) NOT NULL,
  es_principal TINYINT(1) NOT NULL DEFAULT 0,
  orden INT UNSIGNED NOT NULL DEFAULT 1,
  FOREIGN KEY (producto_id) REFERENCES producto(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- GRUPO C: pedidos
-- usuario_id es NULL cuando el cliente compra como invitado
-- ---------------------------------------------------------------------

CREATE TABLE pedido (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL UNIQUE,              -- ej. SA-2026-0001
  usuario_id INT UNSIGNED NULL,
  estado_pedido_id INT UNSIGNED NOT NULL,
  metodo_envio_id INT UNSIGNED NOT NULL,
  nombre_contacto VARCHAR(100) NOT NULL,
  email_contacto VARCHAR(150) NOT NULL,
  telefono_contacto VARCHAR(20) NOT NULL,
  direccion_envio VARCHAR(255) NULL,
  comuna VARCHAR(80) NULL,
  total INT UNSIGNED NOT NULL,                     -- lo calcula el servidor
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE SET NULL,
  FOREIGN KEY (estado_pedido_id) REFERENCES estado_pedido(id),
  FOREIGN KEY (metodo_envio_id) REFERENCES metodo_envio(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- GRUPO D: detalle y pagos
-- ---------------------------------------------------------------------

CREATE TABLE detalle_pedido (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT UNSIGNED NOT NULL,
  producto_id INT UNSIGNED NOT NULL,
  cantidad INT UNSIGNED NOT NULL DEFAULT 1,
  precio_unitario INT UNSIGNED NOT NULL,           -- precio al momento de la compra
  FOREIGN KEY (pedido_id) REFERENCES pedido(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES producto(id)
) ENGINE=InnoDB;

CREATE TABLE pago (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT UNSIGNED NOT NULL,
  metodo_pago_id INT UNSIGNED NOT NULL,
  revisado_por INT UNSIGNED NULL,                  -- quien confirma una transferencia
  monto INT UNSIGNED NOT NULL,
  estado ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'pendiente',
  id_externo VARCHAR(100) NULL,                    -- token / orden de Webpay
  fecha_pago TIMESTAMP NULL DEFAULT NULL,
  codigo_autorizacion VARCHAR(20) NULL,            -- Webpay: código de autorización
  tarjeta_ultimos CHAR(4) NULL,                    -- Webpay: últimos 4 dígitos (nunca el número completo)
  tipo_pago VARCHAR(10) NULL,                      -- Webpay: VD (débito), VN/VC/SI... (crédito)
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pedido_id) REFERENCES pedido(id),
  FOREIGN KEY (metodo_pago_id) REFERENCES metodo_pago(id),
  FOREIGN KEY (revisado_por) REFERENCES usuario(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- DATOS INICIALES
-- =====================================================================

INSERT INTO rol (nombre) VALUES ('administrador'), ('ayudante'), ('comprador');

INSERT INTO estado_pedido (nombre) VALUES
  ('pendiente_pago'), ('pagado'), ('en_produccion'),
  ('enviado'), ('entregado'), ('anulado');

INSERT INTO metodo_envio (nombre, requiere_direccion) VALUES
  ('Retiro en persona', 0),
  ('Despacho a domicilio', 1);

INSERT INTO metodo_pago (nombre, es_pasarela) VALUES
  ('Webpay Plus', 1),  -- se activa (activo=1) cuando esté construido el pago
  ('Transferencia', 0);
UPDATE metodo_pago SET activo = 0 WHERE nombre = 'Webpay Plus';

INSERT INTO configuracion (clave, valor, descripcion) VALUES
  ('whatsapp_url', 'https://wa.me/56900000000', 'PLACEHOLDER: enlace de WhatsApp de Astrid, formato https://wa.me/569XXXXXXXX'),
  ('instagram_url', 'https://www.instagram.com/store.astrd', 'Enlace al Instagram de la tienda'),
  ('transferencia_datos', 'PLACEHOLDER: banco, tipo de cuenta, número, RUT y correo para transferencias', 'Texto que ve el cliente al elegir pagar por transferencia');

INSERT INTO categoria (nombre, slug) VALUES
  ('Cuadernos', 'cuadernos'),
  ('Mini cuadernos', 'mini-cuadernos'),
  ('Libretas', 'libretas'),
  ('Agendas', 'agendas'),
  ('Lápices', 'lapices'),
  ('Tazas', 'tazas'),
  ('Botellas y vasos', 'botellas-y-vasos'),
  ('Encendedores', 'encendedores');

-- (Sin productos de prueba: Astrid los carga desde el panel de administración.)

-- El usuario administrador (Astrid) NO se crea aquí: la contraseña debe guardarse
-- como hash generado con password_hash() de PHP. Se crea con un script aparte.
