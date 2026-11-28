import assert from 'node:assert/strict';
import { spawn, spawnSync } from 'node:child_process';
import { createHash, randomBytes } from 'node:crypto';
import { mkdirSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { setTimeout as pause } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const phpBin = process.env.VET_PHP_BIN || (process.platform === 'win32' ? 'C:/xampp/php/php.exe' : 'php');
const mysqlBin = process.env.VET_MYSQL_BIN || (process.platform === 'win32' ? 'C:/xampp/mysql/bin/mysql.exe' : 'mysql');
const installer = path.join(root, 'tools/instalar_sistema.php');
const schemaPattern = /^garras_deploy_test_[0-9a-f]{16}$/;
const createdSchemas = new Set();
const activeProcesses = new Set();
const results = [];
let removedSchemas = 0;
let initialSchema = null;
let initialInstallationReady = false;

const clinicalTables = {
  roles: ['id_rol', 3],
  usuarios: ['id_usuario', 4],
  clientes: ['id_cliente', 42],
  mascotas: ['id_mascota', 68],
  citas: ['id_cita', 130],
  historial_clinico: ['id_historial', 74],
};

function safeMessage(value) {
  let message = String(value);
  for (const name of ['VET_DB_PASS', 'VET_SETUP_PASSWORD', 'MYSQL_PWD']) {
    const secret = process.env[name];
    if (secret) message = message.split(secret).join('[secreto omitido]');
  }
  return message.replace(/[a-f0-9]{64}/gi, '[token omitido]').slice(0, 1400);
}

function mysqlArgs(database = null) {
  const args = [
    '--no-defaults', '--protocol=tcp', '--batch', '--skip-column-names',
    '--default-character-set=utf8mb4', '--connect-timeout=5',
    '--host=' + (process.env.VET_DB_HOST || '127.0.0.1'),
    '--port=' + (process.env.VET_DB_PORT || '3306'),
    '--user=' + (process.env.VET_DB_USER || 'root'),
  ];
  if (database) {
    assert.match(database, schemaPattern, 'Solo se permiten las bases temporales de esta prueba');
    assert(createdSchemas.has(database), 'La base debe pertenecer a esta ejecución');
    args.push('--database=' + database);
  }
  return args;
}

function mysqlEnv() {
  return { ...process.env, MYSQL_PWD: process.env.VET_DB_PASS || '' };
}

function query(sql, database = null) {
  const command = spawnSync(mysqlBin, mysqlArgs(database), {
    cwd: root,
    input: sql,
    encoding: 'utf8',
    windowsHide: true,
    timeout: 20000,
    maxBuffer: 4 * 1024 * 1024,
    env: mysqlEnv(),
  });
  if (command.error || command.status !== 0) {
    throw new Error(safeMessage(command.error?.message || command.stderr.trim() || 'Falló el cliente MySQL'));
  }
  return command.stdout.trim();
}

function createSchema() {
  const schema = 'garras_deploy_test_' + randomBytes(8).toString('hex');
  assert.match(schema, schemaPattern);
  assert.equal(query("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='" + schema + "';"), '0');
  // Se registra antes del CREATE para limpiar incluso una creación cuyo cliente agotó su tiempo.
  createdSchemas.add(schema);
  query('CREATE DATABASE ' + schema + ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
  assert.equal(query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE();', schema), '0');
  return schema;
}

function runCommand(executable, args, env, input = '') {
  return new Promise(resolve => {
    const child = spawn(executable, args, {
      cwd: root,
      env,
      windowsHide: true,
      timeout: 30000,
      killSignal: 'SIGTERM',
      stdio: ['pipe', 'pipe', 'pipe'],
    });
    activeProcesses.add(child);
    let stdout = '';
    let stderr = '';
    let launchError = null;
    child.stdout.on('data', chunk => { stdout = (stdout + chunk).slice(-65536); });
    child.stderr.on('data', chunk => { stderr = (stderr + chunk).slice(-65536); });
    child.on('error', error => { launchError = safeMessage(error.message); });
    child.stdin.on('error', () => {});
    child.on('close', (code, signal) => {
      activeProcesses.delete(child);
      resolve({ code, signal, error: launchError, stdout, stderr });
    });
    child.stdin.end(input);
  });
}

function runInstaller(schema) {
  assert.match(schema, schemaPattern);
  assert(createdSchemas.has(schema));
  return runCommand(phpBin, [installer], { ...process.env, VET_DB_NAME: schema });
}

function assertCompleted(command) {
  assert.equal(command.error, null, command.error || 'Error al iniciar el proceso');
  assert.equal(command.signal, null, 'El proceso fue interrumpido o agotó el tiempo permitido');
  assert.notEqual(command.code, null, 'El proceso debe terminar con un código de salida');
}

function assertSuccess(command) {
  assertCompleted(command);
  assert.equal(command.code, 0, safeMessage(command.stderr || command.stdout || 'El instalador no terminó correctamente'));
}

function assertSeed(schema) {
  assert.equal(query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE();', schema), '10');
  for (const [table, [primaryKey, expected]] of Object.entries(clinicalTables)) {
    assert.equal(query('SELECT COUNT(*) FROM ' + table + ';', schema), String(expected), table);
    assert.equal(query('SELECT COUNT(DISTINCT ' + primaryKey + ') FROM ' + table + ';', schema), String(expected), table + ' sin IDs repetidos');
  }
  assert.equal(query("SELECT COUNT(*) FROM usuarios WHERE password_hash='';", schema), '4', 'Las cuentas de demostración no tienen contraseña utilizable');
  assert.equal(query('SELECT COUNT(*),COUNT(DISTINCT sku) FROM productos_comercio;', schema), '8\t8');
  assert.equal(query('SELECT COUNT(*),COUNT(DISTINCT nombre) FROM categorias_comercio;', schema), '2\t2');
  assert.equal(query('SELECT COUNT(*) FROM pedidos_comercio;', schema), '0');
  assert.equal(query('SELECT COUNT(*) FROM detalle_pedido_comercio;', schema), '0');
}

function tableFingerprint(schema, table, primaryKey) {
  return createHash('sha256').update(query('SELECT * FROM ' + table + ' ORDER BY ' + primaryKey + ';', schema)).digest('hex');
}

function clinicalFingerprint(schema) {
  return Object.fromEntries(Object.entries(clinicalTables).map(([table, [primaryKey]]) => [
    table, tableFingerprint(schema, table, primaryKey),
  ]));
}

async function test(id, title, action) {
  try {
    const details = await action();
    results.push({ id, prueba: title, estado: 'Cumple', resultado: details });
    console.log('OK ' + id + ' ' + title);
  } catch (error) {
    const details = safeMessage(error.message);
    results.push({ id, prueba: title, estado: 'No cumple', resultado: details });
    console.log('FAIL ' + id + ' ' + title + ' ' + details);
  }
}

async function stopProcesses() {
  await Promise.all([...activeProcesses].map(child => new Promise(resolve => {
    if (child.exitCode !== null || child.signalCode !== null) return resolve();
    const timer = setTimeout(resolve, 3000);
    child.once('close', () => { clearTimeout(timer); resolve(); });
    child.kill();
  })));
}

try {
  await test('D01', 'Inicializar el sistema completo en una base vacía', async () => {
    initialSchema = createSchema();
    assertSuccess(await runInstaller(initialSchema));
    assertSeed(initialSchema);
    initialInstallationReady = true;
    return 'Diez tablas. Clínica con 3 roles, 4 usuarios sin contraseña demo, 42 clientes, 68 mascotas, 130 citas y 74 historiales. Tienda con 8 productos y 2 categorías.';
  });

  await test('D02', 'Repetir la instalación conservando datos clínicos, stock y pedidos', async () => {
    assert(initialInstallationReady, 'La instalación inicial debe haber terminado correctamente');
    const token = randomBytes(32).toString('hex');
    const key = randomBytes(32).toString('hex');
    query(`
      UPDATE clientes SET nombre='Cliente de despliegue conservado' WHERE id_cliente=1;
      UPDATE productos_comercio SET stock=stock-2 WHERE id_producto=1;
      INSERT INTO pedidos_comercio
        (codigo,token_consulta,clave_confirmacion,contacto_nombre,contacto_email,contacto_telefono,subtotal,total)
      SELECT 'GH-DESPLIEGUE-PRUEBA','${token}','${key}','Contacto ficticio',
             'despliegue@example.invalid','0990000000',precio*2,precio*2
      FROM productos_comercio WHERE id_producto=1;
      SET @pedido_de_prueba=LAST_INSERT_ID();
      INSERT INTO detalle_pedido_comercio (id_pedido,id_producto,nombre,precio_unitario,cantidad)
      SELECT @pedido_de_prueba,id_producto,nombre,precio,2 FROM productos_comercio WHERE id_producto=1;
    `, initialSchema);
    const beforeClinic = clinicalFingerprint(initialSchema);
    const beforeStock = query('SELECT stock FROM productos_comercio WHERE id_producto=1;', initialSchema);
    const beforeOrders = tableFingerprint(initialSchema, 'pedidos_comercio', 'id_pedido');
    const beforeDetails = tableFingerprint(initialSchema, 'detalle_pedido_comercio', 'id_detalle');
    assertSuccess(await runInstaller(initialSchema));
    assert.deepEqual(clinicalFingerprint(initialSchema), beforeClinic, 'Todos los registros clínicos deben conservarse');
    assert.equal(query('SELECT stock FROM productos_comercio WHERE id_producto=1;', initialSchema), beforeStock);
    assert.equal(tableFingerprint(initialSchema, 'pedidos_comercio', 'id_pedido'), beforeOrders);
    assert.equal(tableFingerprint(initialSchema, 'detalle_pedido_comercio', 'id_detalle'), beforeDetails);
    assert.equal(query('SELECT COUNT(*) FROM pedidos_comercio;', initialSchema), '1');
    assert.equal(query('SELECT COUNT(*) FROM productos_comercio;', initialSchema), '8');
    return 'La segunda ejecución conservó íntegramente las seis tablas clínicas, el cliente modificado, el stock descontado y la cabecera y detalle del pedido ficticio.';
  });

  await test('D03', 'Rechazar una instalación clínica parcial sin alterar sus datos', async () => {
    const schema = createSchema();
    query(`
      CREATE TABLE roles (
        id_rol INT PRIMARY KEY,
        nombre VARCHAR(50) NOT NULL,
        descripcion VARCHAR(150) NOT NULL
      ) ENGINE=InnoDB;
      INSERT INTO roles VALUES (97,'Rol de prueba','Registro que debe conservarse');
    `, schema);
    const beforeDefinition = query('SHOW CREATE TABLE roles;', schema);
    const beforeRoles = tableFingerprint(schema, 'roles', 'id_rol');
    const command = await runInstaller(schema);
    assertCompleted(command);
    assert.notEqual(command.code, 0, 'La instalación incompleta debe rechazarse');
    assert.match(command.stderr, /incompleta/i);
    assert.equal(query('SELECT TABLE_NAME FROM information_schema.tables WHERE table_schema=DATABASE() ORDER BY TABLE_NAME;', schema), 'roles');
    assert.equal(query('SHOW CREATE TABLE roles;', schema), beforeDefinition);
    assert.equal(tableFingerprint(schema, 'roles', 'id_rol'), beforeRoles);
    return 'El CLI terminó con error controlado y conservó la única tabla roles, su definición y su registro. No creó tablas clínicas ni comerciales adicionales.';
  });

  await test('D04', 'Ejecutar dos instaladores simultáneos respetando el bloqueo de MySQL', async () => {
    const schema = createSchema();
    const lockName = 'garras-install-' + createHash('sha256').update(schema).digest('hex').slice(0, 40);
    const gate = runCommand(mysqlBin, mysqlArgs(schema), mysqlEnv(),
      "SELECT GET_LOCK('" + lockName + "',0); SELECT SLEEP(4); SELECT RELEASE_LOCK('" + lockName + "');");
    let locked = false;
    for (let attempt = 0; attempt < 20; attempt++) {
      locked = query("SELECT IS_USED_LOCK('" + lockName + "') IS NOT NULL;", schema) === '1';
      if (locked) break;
      await pause(50);
    }
    assert(locked, 'La conexión de control debe mantener el bloqueo de instalación');
    let completed = 0;
    const first = runInstaller(schema).then(command => { completed++; return command; });
    const second = runInstaller(schema).then(command => { completed++; return command; });
    await pause(200);
    assert.equal(completed, 0, 'Ambos instaladores deben esperar al bloqueo');
    const [firstResult, secondResult, gateResult] = await Promise.all([first, second, gate]);
    assertSuccess(gateResult);
    assert.equal(gateResult.stdout.trim().split(/\r?\n/)[0], '1', 'La conexión de control adquirió GET_LOCK');
    assertSuccess(firstResult);
    assertSuccess(secondResult);
    assertSeed(schema);
    return 'Los dos CLI esperaron al mismo GET_LOCK, terminaron con código 0 y dejaron una sola semilla íntegra, sin duplicar IDs, productos ni categorías.';
  });
} finally {
  await stopProcesses();
  for (const schema of createdSchemas) {
    try {
      assert.match(schema, schemaPattern);
      assert(createdSchemas.has(schema));
      query('DROP DATABASE IF EXISTS ' + schema + ';');
      assert.equal(query("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='" + schema + "';"), '0');
      removedSchemas++;
    } catch (error) {
      results.push({ id: 'LIMPIEZA', prueba: 'Eliminar una base temporal creada por esta ejecución', estado: 'No cumple', resultado: safeMessage(error.message) });
    }
  }
  const directory = path.join(root, 'docs/unidad2');
  mkdirSync(directory, { recursive: true });
  writeFileSync(path.join(directory, 'resultados_despliegue.json'), JSON.stringify({
    fecha: new Date().toISOString(),
    entorno: 'Instalador CLI PHP y MySQL/MariaDB, bases temporales aisladas',
    total: results.length,
    correctas: results.filter(result => result.estado === 'Cumple').length,
    pruebas: results,
    limpieza: { bases_temporales_creadas: createdSchemas.size, bases_temporales_eliminadas: removedSchemas },
  }, null, 2));
  console.log('Bases temporales eliminadas ' + removedSchemas + '/' + createdSchemas.size);
}

process.exitCode = results.some(result => result.estado !== 'Cumple') ? 1 : 0;
