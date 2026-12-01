-- Revisión del catálogo según las fotografías proporcionadas el 01/12/2026.
-- Solo sustituye descripciones originales de la semilla. Conserva personalizaciones,
-- nombres, precios, existencias, identificadores y todos los pedidos ya registrados.

UPDATE productos_comercio
SET descripcion='Pro-can Adultos, receta original de pollo para razas medianas y grandes. Presentación de 2 kg.'
WHERE sku='ALI-PERRO-ADULTO' AND nombre='Alimento para perro adulto 2 kg'
  AND descripcion='Alimento seco para la alimentación diaria de perros adultos.';

UPDATE productos_comercio
SET descripcion='Master Cat para gatos adultos, sabor carne. Venta por 1 kg; imagen referencial de un empaque de 20 kg.'
WHERE sku='ALI-GATO-ADULTO' AND nombre='Alimento para gato adulto 1 kg'
  AND descripcion='Alimento seco para gatos adultos, en presentación de un kilogramo.';

UPDATE productos_comercio
SET descripcion='Purina Dog Chow Extra Life para cachorros medianos y grandes. Venta por 1 kg.'
WHERE sku='ALI-CACHORRO' AND nombre='Alimento para cachorro 1 kg'
  AND descripcion='Alimento seco para cachorros durante su etapa de crecimiento.';

UPDATE productos_comercio
SET descripcion='Duke''s Jerky de hígado de res para perros. Bolsa de 150 g para usar como premio durante el juego o el entrenamiento.'
WHERE sku='ALI-PREMIOS' AND nombre='Premios para perro 150 g'
  AND descripcion='Bocaditos para premiar a tu perro durante el juego y el entrenamiento.';

UPDATE productos_comercio
SET descripcion='Collar rosado ajustable para perros, con argolla metálica para sujetar la correa. Venta por un collar.'
WHERE sku='ACC-COLLAR' AND nombre='Collar ajustable'
  AND descripcion='Collar de nylon ajustable para paseos diarios, talla mediana.';

UPDATE productos_comercio
SET descripcion='Correa roja tipo cuerda con asa de agarre y mosquetón para paseos con perros. Venta por una correa.'
WHERE sku='ACC-CORREA' AND nombre='Correa de paseo'
  AND descripcion='Correa de nylon con mosquetón metálico y asa cómoda.';

UPDATE productos_comercio
SET descripcion='Comedero de acero inoxidable con base negra, para servir agua o alimento. Venta por un comedero.'
WHERE sku='ACC-COMEDERO' AND nombre='Comedero de acero inoxidable'
  AND descripcion='Recipiente reutilizable de acero inoxidable para agua o alimento.';

UPDATE productos_comercio
SET descripcion='Pelota azul con relieve hexagonal para juegos con perros. Venta por una pelota; imagen referencial.'
WHERE sku='ACC-JUGUETE' AND nombre='Pelota de juego'
  AND descripcion='Pelota de goma para acompañar las sesiones de juego de tu perro.';
