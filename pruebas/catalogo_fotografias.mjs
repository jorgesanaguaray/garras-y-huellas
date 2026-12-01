import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { createHash, randomBytes } from 'node:crypto';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const phpBin = process.env.VET_PHP_BIN || (process.platform === 'win32' ? 'C:/xampp/php/php.exe' : 'php');
const mysqlBin = process.env.VET_MYSQL_BIN || (process.platform === 'win32' ? 'C:/xampp/mysql/bin/mysql.exe' : 'mysql');
const schemaPattern = /^garras_catalog_test_[0-9a-f]{16}$/;
const createdSchemas = new Set();
const results = [];
const customDescription = 'Descripción personalizada de la tienda para la pelota de juego.';
const expectedDescriptions = new Map([
  ['ALI-PERRO-ADULTO', /Pro[-\s]?can/i],
  ['ALI-GATO-ADULTO', /Master\s+Cat/i],
  ['ALI-CACHORRO', /Purina\s+Dog\s+Chow/i],
  ['ALI-PREMIOS', /Duke['’]s/i],
  ['ACC-COLLAR', /rosad[oa]/i],
  ['ACC-CORREA', /cuerda/i],
  ['ACC-COMEDERO', /acero/i],
]);
let schema = null;
let baselineReady = false;
let updateReady = false;
let removedSchemas = 0;
let originalDescriptions = new Map();

function safeMessage(value) {
  let message = String(value);
  for (const name of ['VET_DB_PASS', 'VET_SETUP_PASSWORD', 'MYSQL_PWD']) {
    const secret = process.env[name];
    if (secret) message = message.split(secret).join('[secreto omitido]');
  }
  return message.replace(/[a-f0-9]{64}/gi, '[token omitido]').slice(0, 1400);
}

function query(sql, database = null) {
  const args = [
    '--no-defaults', '--protocol=tcp', '--batch', '--skip-column-names',
    '--default-character-set=utf8mb4', '--connect-timeout=5',
    '--host=' + (process.env.VET_DB_HOST || '127.0.0.1'),
    '--port=' + (process.env.VET_DB_PORT || '3306'),
    '--user=' + (process.env.VET_DB_USER || 'root'),
  ];
  if (database) {
    assert.match(database, schemaPattern, 'Solo se permite una base temporal de esta prueba');
    assert(createdSchemas.has(database), 'La base debe pertenecer a esta ejecución');
    args.push('--database=' + database);
  }
  const command = spawnSync(mysqlBin, args, {
    cwd: root,
    input: sql,
    encoding: 'utf8',
    windowsHide: true,
    timeout: 20000,
    maxBuffer: 4 * 1024 * 1024,
    env: { ...process.env, MYSQL_PWD: process.env.VET_DB_PASS || '' },
  });
  if (command.error || command.status !== 0) {
    throw new Error(safeMessage(command.error?.message || command.stderr.trim() || 'Falló el cliente MySQL'));
  }
  return command.stdout.trim();
}

function createSchema() {
  const name = 'garras_catalog_test_' + randomBytes(8).toString('hex');
  assert.match(name, schemaPattern);
  assert.equal(query("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='" + name + "';"), '0');
  // El registro previo permite limpiar incluso si CREATE agota su tiempo de espera.
  createdSchemas.add(name);
  query('CREATE DATABASE ' + name + ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
  return name;
}

function runInstaller(database) {
  assert.match(database, schemaPattern);
  assert(createdSchemas.has(database));
  const command = spawnSync(phpBin, [path.join(root, 'tools/instalar_comercio.php')], {
    cwd: root,
    env: { ...process.env, VET_DB_NAME: database },
    encoding: 'utf8',
    windowsHide: true,
    timeout: 30000,
    maxBuffer: 1024 * 1024,
  });
  assert(!command.error, safeMessage(command.error?.message || 'No se pudo iniciar PHP'));
  assert.equal(command.signal, null, 'El instalador agotó el tiempo o fue interrumpido');
  assert.equal(command.status, 0, safeMessage(command.stderr || command.stdout || 'El instalador debe terminar correctamente'));
}

function fingerprint(sql) {
  return createHash('sha256').update(query(sql, schema)).digest('hex');
}

function preservedData() {
  return {
    productos: fingerprint('SELECT id_producto,id_categoria,sku,nombre,precio,stock,activo FROM productos_comercio ORDER BY id_producto;'),
    categorias: fingerprint('SELECT * FROM categorias_comercio ORDER BY id_categoria;'),
    pedidos: fingerprint('SELECT * FROM pedidos_comercio ORDER BY id_pedido;'),
    detalles: fingerprint('SELECT * FROM detalle_pedido_comercio ORDER BY id_detalle;'),
  };
}

function descriptions() {
  return new Map(query('SELECT sku,descripcion FROM productos_comercio ORDER BY id_producto;', schema)
    .split(/\r?\n/).map(line => line.split('\t')));
}

function test(id, title, action) {
  try {
    const details = action();
    results.push({ id, prueba: title, estado: 'Cumple', resultado: details });
    console.log('OK ' + id + ' ' + title);
  } catch (error) {
    const details = safeMessage(error.message);
    results.push({ id, prueba: title, estado: 'No cumple', resultado: details });
    console.log('FAIL ' + id + ' ' + title + ' ' + details);
  }
}

try {
  test('CF01', 'Preparar el catálogo anterior en una base temporal vacía', () => {
    schema = createSchema();
    const baseline = readFileSync(path.join(root, 'sql/comercio.sql'), 'utf8');
    assert(!/^\s*(?:USE|DROP|CREATE DATABASE)\b/im.test(baseline), 'La semilla debe ejecutarse únicamente en la base temporal seleccionada');
    query(baseline, schema);
    assert.equal(query('SELECT COUNT(*),COUNT(DISTINCT sku) FROM productos_comercio;', schema), '8\t8');
    assert.equal(query('SELECT COUNT(*) FROM categorias_comercio;', schema), '2');
    assert.equal(query('SELECT GROUP_CONCAT(id_producto ORDER BY id_producto) FROM productos_comercio;', schema), '1,2,3,4,5,6,7,8');
    assert.equal(query('SELECT COUNT(*) FROM pedidos_comercio;', schema), '0');
    originalDescriptions = descriptions();
    assert.equal(originalDescriptions.size, 8);
    baselineReady = true;
    return 'Ocho productos con sus IDs originales y dos categorías, importados desde la semilla anterior.';
  });

  test('CF02', 'Actualizar descripciones de semilla y conservar datos personalizados y pedidos', () => {
    assert(baselineReady, 'La semilla anterior debe estar preparada');
    const token = randomBytes(32).toString('hex');
    const key = randomBytes(32).toString('hex');
    query(`
      UPDATE productos_comercio SET precio=23.45,stock=17 WHERE id_producto=1;
      UPDATE productos_comercio SET descripcion='${customDescription}' WHERE id_producto=8;
      INSERT INTO pedidos_comercio
        (codigo,token_consulta,clave_confirmacion,contacto_nombre,contacto_email,contacto_telefono,subtotal,total)
      SELECT 'GH-CATALOGO-PRUEBA','${token}','${key}','Contacto ficticio',
             'catalogo@example.invalid','0990000000',precio*2,precio*2
      FROM productos_comercio WHERE id_producto=1;
      SET @pedido_de_prueba=LAST_INSERT_ID();
      INSERT INTO detalle_pedido_comercio (id_pedido,id_producto,nombre,precio_unitario,cantidad)
      SELECT @pedido_de_prueba,id_producto,nombre,precio,2
      FROM productos_comercio WHERE id_producto=1;
    `, schema);
    const before = preservedData();
    runInstaller(schema);
    const currentDescriptions = descriptions();
    for (const [sku, expected] of expectedDescriptions) {
      assert.notEqual(currentDescriptions.get(sku), originalDescriptions.get(sku), 'Debe actualizarse la descripción anterior de ' + sku);
      assert.match(currentDescriptions.get(sku), expected, 'La descripción debe corresponder a la fotografía de ' + sku);
    }
    assert.equal(currentDescriptions.get('ACC-JUGUETE'), customDescription, 'La descripción personalizada debe conservarse');
    assert.deepEqual(preservedData(), before, 'IDs, SKU, nombres, categorías, precios, stock, estado, pedidos y detalles deben conservarse');
    assert.equal(query('SELECT precio,stock FROM productos_comercio WHERE id_producto=1;', schema), '23.45\t17');
    assert.equal(query('SELECT COUNT(*) FROM productos_comercio;', schema), '8');
    assert.equal(query('SELECT COUNT(*) FROM pedidos_comercio;', schema), '1');
    assert.equal(query('SELECT COUNT(*) FROM detalle_pedido_comercio;', schema), '1');
    updateReady = true;
    return 'Siete descripciones de semilla actualizadas. La descripción personalizada de pelota, los ocho IDs y nombres, el precio y stock modificados y la cabecera y detalle del pedido permanecieron intactos.';
  });

  test('CF03', 'Repetir la instalación sin cambios adicionales en el catálogo ni en los pedidos', () => {
    assert(updateReady, 'La primera actualización debe estar comprobada');
    const before = preservedData();
    const beforeProducts = fingerprint('SELECT * FROM productos_comercio ORDER BY id_producto;');
    runInstaller(schema);
    assert.deepEqual(preservedData(), before);
    assert.equal(fingerprint('SELECT * FROM productos_comercio ORDER BY id_producto;'), beforeProducts);
    assert.equal(descriptions().get('ACC-JUGUETE'), customDescription);
    return 'La segunda ejecución fue idempotente y conservó el catálogo completo, la personalización y el pedido de prueba.';
  });
} finally {
  for (const name of createdSchemas) {
    try {
      assert.match(name, schemaPattern);
      assert(createdSchemas.has(name));
      query('DROP DATABASE IF EXISTS ' + name + ';');
      assert.equal(query("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='" + name + "';"), '0');
      removedSchemas++;
    } catch (error) {
      results.push({ id: 'LIMPIEZA', prueba: 'Eliminar la base temporal de esta ejecución', estado: 'No cumple', resultado: safeMessage(error.message) });
    }
  }
  const directory = path.join(root, 'docs/unidad2');
  mkdirSync(directory, { recursive: true });
  writeFileSync(path.join(directory, 'resultados_catalogo_fotografias.json'), JSON.stringify({
    fecha: new Date().toISOString(),
    entorno: 'Instalador comercial PHP y MySQL/MariaDB, base temporal aislada',
    total: results.length,
    correctas: results.filter(result => result.estado === 'Cumple').length,
    pruebas: results,
    limpieza: { bases_temporales_creadas: createdSchemas.size, bases_temporales_eliminadas: removedSchemas },
  }, null, 2));
  console.log('Bases temporales eliminadas ' + removedSchemas + '/' + createdSchemas.size);
}

process.exitCode = results.some(result => result.estado !== 'Cumple') ? 1 : 0;
