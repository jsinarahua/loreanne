-- =====================================================================
-- Sistema web interno para la gestión y control de pedidos y despachos
-- Empresa: Loreanne · Curso: Gestión de Proyectos
-- Base de datos: MySQL / MariaDB (XAMPP)  ·  Importar desde phpMyAdmin
-- =====================================================================
CREATE DATABASE IF NOT EXISTS sistema_loreanne CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistema_loreanne;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS historial;
DROP TABLE IF EXISTS pagos;
DROP TABLE IF EXISTS pedido_items;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS despachos;
DROP TABLE IF EXISTS motorizados;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  usuario VARCHAR(40) NOT NULL UNIQUE,
  clave_hash VARCHAR(255) NOT NULL,
  rol VARCHAR(20) NOT NULL,          -- admin | atencion | logistica
  activo TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  telefono VARCHAR(20) NOT NULL UNIQUE,
  direccion VARCHAR(200) NOT NULL DEFAULT '',
  zona VARCHAR(40) NOT NULL,
  notas VARCHAR(200) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE motorizados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  telefono VARCHAR(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE despachos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL UNIQUE,
  zona VARCHAR(40) NOT NULL,
  motorizado_id INT NULL,
  fecha DATE NOT NULL,
  costo DECIMAL(10,2) NOT NULL DEFAULT 0,
  estado VARCHAR(20) NOT NULL DEFAULT 'Programado',   -- Programado | En ruta | Completado
  creado_en DATETIME NOT NULL,
  FOREIGN KEY (motorizado_id) REFERENCES motorizados(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pedidos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL UNIQUE,
  cliente_id INT NOT NULL,
  origen VARCHAR(20) NOT NULL,
  zona VARCHAR(40) NOT NULL,
  direccion VARCHAR(200) NOT NULL,
  observaciones VARCHAR(200) NOT NULL DEFAULT '',
  total DECIMAL(10,2) NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'Pendiente de pago',
  despacho_id INT NULL,
  creado_en DATETIME NOT NULL,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  FOREIGN KEY (despacho_id) REFERENCES despachos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pedido_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL,
  descripcion VARCHAR(150) NOT NULL,
  cantidad INT NOT NULL,
  precio DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pagos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  medio VARCHAR(30) NOT NULL,
  referencia VARCHAR(60) NOT NULL DEFAULT '',
  estado VARCHAR(20) NOT NULL,       -- En verificación | Confirmado | Observado
  registrado_por VARCHAR(100) NOT NULL,
  creado_en DATETIME NOT NULL,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE historial (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL,
  texto VARCHAR(200) NOT NULL,
  usuario VARCHAR(100) NOT NULL,
  creado_en DATETIME NOT NULL,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------- Datos de ejemplo ----------------------
-- Contraseñas de prueba: admin123 · atencion123 · logistica123

INSERT INTO usuarios (id,nombre,usuario,clave_hash,rol,activo) VALUES
(1,'Administración Loreanne','admin','$2y$10$pk61qS/OZwJRBpOL4vBTke8y6iMvCoET2Ynha9VThCtXLObD2XzF2','admin',1),
(2,'Atención de pedidos','atencion','$2y$10$mp2RuHgmP/Z3avMruMUhzuj5BHSBhUmlXGNkaewP2PJaQ31kVNJ1e','atencion',1),
(3,'Logística y despacho','logistica','$2y$10$UyvVeV/UZ/uAqkzweZPEo.tez2CQ4Iqe5zlw73hN.f5xyzEQ/lkti','logistica',1);

INSERT INTO clientes (id,nombre,telefono,direccion,zona,notas) VALUES
(1,'Rosa Quispe Huamán','987654321','Av. Universitaria 1520','Los Olivos','Cliente frecuente de los lives'),
(2,'Camila Torres Rojas','954112330','Jr. Los Cedros 245','Comas',''),
(3,'Lucía Ramos Vega','933478190','Av. Naranjal 890','San Martín de Porres',''),
(4,'Diana Paredes León','921003774','Av. Tomás Valle 410','Los Olivos','Entregar por la tarde'),
(5,'Valeria Chávez Soto','968220541','Jr. Huancavelica 77','Callao',''),
(6,'Mariela Campos Díaz','945667802','Av. Túpac Amaru 3300','Independencia',''),
(7,'Karen Salazar Ruiz','976310255','Av. Carlos Izaguirre 1200','Los Olivos','');

INSERT INTO motorizados (id,nombre,telefono) VALUES (1,'Jorge Medina','955000111'),(2,'Luis Cárdenas','944000222');

INSERT INTO despachos (id,codigo,zona,motorizado_id,fecha,costo,estado,creado_en) VALUES
(1,'DSP-001','Los Olivos',1,'2026-11-21',8.00,'Completado','2026-11-20 10:15:00'),
(2,'DSP-002','Los Olivos',1,'2026-11-25',10.00,'En ruta','2026-11-24 10:15:00');

INSERT INTO pedidos (id,codigo,cliente_id,origen,zona,direccion,observaciones,total,estado,despacho_id,creado_en) VALUES
(1,'LOR-0001',1,'TikTok Live','Los Olivos','Av. Universitaria 1520','',89.90,'Entregado',1,'2026-11-20 10:15:00'),
(2,'LOR-0002',4,'TikTok Live','Los Olivos','Av. Tomás Valle 410','',169.00,'En despacho',2,'2026-11-24 10:15:00'),
(3,'LOR-0003',7,'WhatsApp','Los Olivos','Av. Carlos Izaguirre 1200','',129.80,'En preparación',NULL,'2026-11-25 10:15:00'),
(4,'LOR-0004',2,'TikTok Live','Comas','Jr. Los Cedros 245','',135.00,'Confirmado',NULL,'2026-11-25 10:15:00'),
(5,'LOR-0005',3,'TikTok Live','San Martín de Porres','Av. Naranjal 890','',114.90,'Pendiente de pago',NULL,'2026-11-26 10:15:00'),
(6,'LOR-0006',5,'WhatsApp','Callao','Jr. Huancavelica 77','',119.00,'Pendiente de pago',NULL,'2026-11-26 10:15:00'),
(7,'LOR-0007',6,'TikTok Live','Independencia','Av. Túpac Amaru 3300','',64.90,'Pendiente de pago',NULL,'2026-11-26 10:15:00'),
(8,'LOR-0008',1,'WhatsApp','Los Olivos','Av. Universitaria 1520','',90.00,'Cancelado',NULL,'2026-11-23 10:15:00');

INSERT INTO pedido_items (pedido_id,descripcion,cantidad,precio) VALUES
(1,'Bolso bandolera',1,89.90),
(2,'Set de aretes',2,25.00),
(2,'Conjunto deportivo',1,119.00),
(3,'Blusa satinada talla M',2,64.90),
(4,'Polo oversize',3,45.00),
(5,'Bolso bandolera',1,89.90),
(5,'Set de aretes',1,25.00),
(6,'Conjunto deportivo',1,119.00),
(7,'Blusa satinada talla M',1,64.90),
(8,'Polo oversize',2,45.00);

INSERT INTO pagos (pedido_id,monto,medio,referencia,estado,registrado_por,creado_en) VALUES
(1,89.90,'Yape','OP-48211','Confirmado','Atención de pedidos','2026-11-20 12:15:00'),
(2,169.00,'Plin','OP-77310','Confirmado','Atención de pedidos','2026-11-24 12:15:00'),
(3,129.80,'Yape','OP-90455','Confirmado','Atención de pedidos','2026-11-25 12:15:00'),
(4,135.00,'Transferencia bancaria','TRF-20931','Confirmado','Atención de pedidos','2026-11-25 12:15:00'),
(5,114.90,'Yape','OP-93102','En verificación','Atención de pedidos','2026-11-26 12:15:00'),
(7,50.00,'Plin','OP-55120','Observado','Atención de pedidos','2026-11-26 12:15:00');

INSERT INTO historial (pedido_id,texto,usuario,creado_en) VALUES
(1,'Pedido registrado','Sistema','2026-11-20 11:15:00'),
(1,'Pago de S/ 89.90 confirmado','Sistema','2026-11-20 11:15:00'),
(1,'Pedido entregado','Sistema','2026-11-21 11:15:00'),
(2,'Pedido registrado','Sistema','2026-11-24 11:15:00'),
(2,'Pago de S/ 169.00 confirmado','Sistema','2026-11-24 11:15:00'),
(2,'En despacho (DSP-002)','Sistema','2026-11-25 11:15:00'),
(3,'Pedido registrado','Sistema','2026-11-25 11:15:00'),
(3,'Pago de S/ 129.80 confirmado','Sistema','2026-11-25 11:15:00'),
(3,'Estado: En preparación','Sistema','2026-11-26 11:15:00'),
(4,'Pedido registrado','Sistema','2026-11-25 11:15:00'),
(4,'Pago de S/ 135.00 confirmado','Sistema','2026-11-25 11:15:00'),
(5,'Pedido registrado','Sistema','2026-11-26 11:15:00'),
(6,'Pedido registrado','Sistema','2026-11-26 11:15:00'),
(7,'Pedido registrado','Sistema','2026-11-26 11:15:00'),
(7,'Pago de S/ 50.00 observado','Sistema','2026-11-26 11:15:00'),
(8,'Pedido registrado','Sistema','2026-11-23 11:15:00'),
(8,'Pedido cancelado','Sistema','2026-11-23 11:15:00');
