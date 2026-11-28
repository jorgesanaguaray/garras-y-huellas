-- Extensión de tienda para la base de datos configurada de Garras y Huellas.
-- Migración aditiva. Repetirla conserva los pedidos, precios y existencias actuales.

CREATE TABLE IF NOT EXISTS categorias_comercio (
    id_categoria INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS productos_comercio (
    id_producto INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_categoria INT UNSIGNED NOT NULL,
    sku VARCHAR(40) NOT NULL UNIQUE,
    nombre VARCHAR(120) NOT NULL,
    descripcion TEXT NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_comercio_producto_categoria FOREIGN KEY (id_categoria) REFERENCES categorias_comercio(id_categoria),
    CONSTRAINT ck_comercio_precio CHECK (precio >= 0),
    INDEX idx_comercio_producto_categoria (id_categoria,activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pedidos_comercio (
    id_pedido BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL UNIQUE,
    token_consulta CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    clave_confirmacion CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    contacto_nombre VARCHAR(120) NOT NULL,
    contacto_email VARCHAR(150) NOT NULL,
    contacto_telefono VARCHAR(30) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    estado VARCHAR(30) NOT NULL DEFAULT 'Confirmado',
    pago VARCHAR(20) NOT NULL DEFAULT 'SIMULADO',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_comercio_pedido_subtotal CHECK (subtotal >= 0),
    CONSTRAINT ck_comercio_pedido_total CHECK (total >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS detalle_pedido_comercio (
    id_detalle BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_pedido BIGINT UNSIGNED NOT NULL,
    id_producto INT UNSIGNED NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    cantidad INT UNSIGNED NOT NULL,
    CONSTRAINT fk_comercio_detalle_pedido FOREIGN KEY (id_pedido) REFERENCES pedidos_comercio(id_pedido),
    CONSTRAINT fk_comercio_detalle_producto FOREIGN KEY (id_producto) REFERENCES productos_comercio(id_producto),
    CONSTRAINT ck_comercio_detalle_precio CHECK (precio_unitario >= 0),
    CONSTRAINT ck_comercio_detalle_cantidad CHECK (cantidad > 0),
    UNIQUE KEY uq_comercio_detalle_producto (id_pedido,id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categorias_comercio (nombre) VALUES ('Alimentos'),('Accesorios')
ON DUPLICATE KEY UPDATE nombre=VALUES(nombre);

INSERT INTO productos_comercio (id_categoria,sku,nombre,descripcion,precio,stock)
SELECT id_categoria,'ALI-PERRO-ADULTO','Alimento para perro adulto 2 kg',
       'Alimento seco para la alimentación diaria de perros adultos.',18.50,24
FROM categorias_comercio WHERE nombre='Alimentos'
ON DUPLICATE KEY UPDATE sku=VALUES(sku);

INSERT INTO productos_comercio (id_categoria,sku,nombre,descripcion,precio,stock)
SELECT id_categoria,'ALI-GATO-ADULTO','Alimento para gato adulto 1 kg',
       'Alimento seco para gatos adultos, en presentación de un kilogramo.',12.75,30
FROM categorias_comercio WHERE nombre='Alimentos'
ON DUPLICATE KEY UPDATE sku=VALUES(sku);

INSERT INTO productos_comercio (id_categoria,sku,nombre,descripcion,precio,stock)
SELECT id_categoria,'ALI-CACHORRO','Alimento para cachorro 1 kg',
       'Alimento seco para cachorros durante su etapa de crecimiento.',11.90,18
FROM categorias_comercio WHERE nombre='Alimentos'
ON DUPLICATE KEY UPDATE sku=VALUES(sku);

INSERT INTO productos_comercio (id_categoria,sku,nombre,descripcion,precio,stock)
SELECT id_categoria,'ALI-PREMIOS','Premios para perro 150 g',
       'Bocaditos para premiar a tu perro durante el juego y el entrenamiento.',4.50,40
FROM categorias_comercio WHERE nombre='Alimentos'
ON DUPLICATE KEY UPDATE sku=VALUES(sku);

INSERT INTO productos_comercio (id_categoria,sku,nombre,descripcion,precio,stock)
SELECT id_categoria,'ACC-COLLAR','Collar ajustable',
       'Collar de nylon ajustable para paseos diarios, talla mediana.',7.25,25
FROM categorias_comercio WHERE nombre='Accesorios'
ON DUPLICATE KEY UPDATE sku=VALUES(sku);

INSERT INTO productos_comercio (id_categoria,sku,nombre,descripcion,precio,stock)
SELECT id_categoria,'ACC-CORREA','Correa de paseo',
       'Correa de nylon con mosquetón metálico y asa cómoda.',9.90,20
FROM categorias_comercio WHERE nombre='Accesorios'
ON DUPLICATE KEY UPDATE sku=VALUES(sku);

INSERT INTO productos_comercio (id_categoria,sku,nombre,descripcion,precio,stock)
SELECT id_categoria,'ACC-COMEDERO','Comedero de acero inoxidable',
       'Recipiente reutilizable de acero inoxidable para agua o alimento.',8.50,22
FROM categorias_comercio WHERE nombre='Accesorios'
ON DUPLICATE KEY UPDATE sku=VALUES(sku);

INSERT INTO productos_comercio (id_categoria,sku,nombre,descripcion,precio,stock)
SELECT id_categoria,'ACC-JUGUETE','Pelota de juego',
       'Pelota de goma para acompañar las sesiones de juego de tu perro.',5.75,35
FROM categorias_comercio WHERE nombre='Accesorios'
ON DUPLICATE KEY UPDATE sku=VALUES(sku);
