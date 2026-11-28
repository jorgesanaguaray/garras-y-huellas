import assert from 'node:assert/strict';
import { spawn, spawnSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { createServer } from 'node:net';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import { setTimeout as pause } from 'node:timers/promises';

const root = fileURLToPath(new URL('../', import.meta.url));
const phpBin = process.env.VET_PHP_BIN || 'C:/xampp/php/php.exe';
const mysqlBin = process.env.VET_MYSQL_BIN || 'C:/xampp/mysql/bin/mysql.exe';
const schema = 'garras_test_' + randomBytes(8).toString('hex');
const results = [];
const processes = [];
let schemaCreated = false;
let metrics = null;

function query(sql, database = schema) {
  const args = ['--no-defaults', '--protocol=tcp', '--batch', '--skip-column-names',
    '--default-character-set=utf8mb4', '--connect-timeout=5',
    '--host=' + (process.env.VET_DB_HOST || '127.0.0.1'),
    '--port=' + (process.env.VET_DB_PORT || '3306'),
    '--user=' + (process.env.VET_DB_USER || 'root')];
  if (database) args.push('--database=' + database);
  const command = spawnSync(mysqlBin, args, {
    input: sql, encoding: 'utf8', windowsHide: true, timeout: 20000,
    env: { ...process.env, MYSQL_PWD: process.env.VET_DB_PASS || '' },
  });
  if (command.error || command.status !== 0) {
    throw new Error(command.error?.message || command.stderr.trim());
  }
  return command.stdout.trim();
}

async function test(id, title, action) {
  try {
    const details = await action();
    results.push({ id, prueba: title, estado: 'Cumple', resultado: details || 'Comprobaciones correctas' });
    console.log('OK ' + id + ' ' + title);
  } catch (error) {
    results.push({ id, prueba: title, estado: 'No cumple', resultado: error.message });
    console.log('FAIL ' + id + ' ' + title + ' ' + error.message);
  }
}

class Session {
  constructor(base) { this.base = base; this.cookie = ''; this.csrf = ''; }

  async request(route, form) {
    const init = { redirect: 'manual', headers: {}, signal: AbortSignal.timeout(12000) };
    if (this.cookie) init.headers.cookie = this.cookie;
    if (form) { init.method = 'POST'; init.body = new URLSearchParams(form); }
    const response = await fetch(new URL(route, this.base), init);
    const cookie = response.headers.getSetCookie().at(-1);
    if (cookie) this.cookie = cookie.split(';')[0];
    const body = await response.text();
    const token = body.match(/name="csrf" value="([a-f0-9]+)"/)?.[1];
    if (token) this.csrf = token;
    return { status: response.status, location: response.headers.get('location'), body };
  }

  async get(page, extra = {}) {
    return this.request('index.php?' + new URLSearchParams({ page, ...extra }));
  }

  async post(action, fields = {}) {
    const response = await this.request('index.php', { csrf: this.csrf, action, ...fields });
    assert.equal(response.status, 303, action + ' debe redirigir');
    const page = await this.request(response.location);
    assert.equal(page.status, 200, 'Página destino ' + response.location);
    return { ...page, location: response.location };
  }

  async checkout() {
    const page = await this.get('confirmar');
    assert.equal(page.status, 200);
    const key = page.body.match(/name="clave_confirmacion"[^>]*value="([a-f0-9]+)"/)?.[1];
    assert(key, 'Clave de confirmación ausente');
    return key;
  }
}

async function startServer() {
  const socket = createServer();
  await new Promise(resolve => socket.listen(0, '127.0.0.1', resolve));
  const port = socket.address().port;
  await new Promise(resolve => socket.close(resolve));
  const child = spawn(phpBin, ['-S', '127.0.0.1:' + port, '-t', root], {
    env: { ...process.env, VET_DB_NAME: schema }, windowsHide: true,
    stdio: ['ignore', 'ignore', 'pipe'],
  });
  processes.push(child);
  let serverError = '';
  child.stderr.on('data', chunk => { serverError = (serverError + chunk).slice(-1000); });
  const base = 'http://127.0.0.1:' + port + '/';
  for (let i = 0; i < 40; i++) {
    try { if ((await new Session(base).get('catalogo')).status === 200) return base; } catch {}
    await pause(100);
  }
  throw new Error('No inició PHP ' + serverError);
}

const orderCount = () => Number(query('SELECT COUNT(*) FROM pedidos_comercio;'));
const stock = id => Number(query('SELECT stock FROM productos_comercio WHERE id_producto=' + id + ';'));
const contact = { nombre: 'Comprador de prueba', correo: 'comprador@example.invalid', telefono: '0990000000' };

try {
  assert.match(schema, /^garras_test_[0-9a-f]{16}$/);
  query('CREATE DATABASE ' + schema + ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;', null);
  schemaCreated = true;
  const migration = readFileSync(path.join(root, 'sql/comercio.sql'), 'utf8');
  assert(!/^\s*(?:USE|DROP|CREATE DATABASE)\b/im.test(migration));
  query(migration);
  const base = await startServer();
  const session = new Session(base);
  await session.get('catalogo');
  let confirmedKey, confirmedToken;

  await test('RF01', 'Catálogo de ocho productos y dos categorías', async () => {
    assert.equal(query('SELECT COUNT(*) FROM productos_comercio;'), '8');
    assert.equal(query('SELECT COUNT(*) FROM categorias_comercio;'), '2');
    const page = await session.get('catalogo');
    assert.match(page.body, /Alimentos/);
    assert.match(page.body, /Accesorios/);
    return '8 productos y 2 categorías consultables como visitante';
  });
  await test('P01', 'Agregar dos artículos diferentes', async () => {
    await session.post('carrito_agregar', { id_producto: 1, cantidad: 1 });
    const cart = await session.post('carrito_agregar', { id_producto: 5, cantidad: 1 });
    assert.match(cart.body, new RegExp(query('SELECT nombre FROM productos_comercio WHERE id_producto=1;')));
    assert.match(cart.body, new RegExp(query('SELECT nombre FROM productos_comercio WHERE id_producto=5;')));
    return 'Se incorporaron los productos 1 y 5 con una unidad cada uno';
  });
  await test('P02', 'Modificar cantidad y recalcular', async () => {
    const cart = await session.post('carrito_actualizar', { id_producto: 1, cantidad: 3 });
    assert.match(cart.body, /value="3"/);
    const cents = Number(query('SELECT CAST(precio*100 AS UNSIGNED) FROM productos_comercio WHERE id_producto=1;')) * 3
      + Number(query('SELECT CAST(precio*100 AS UNSIGNED) FROM productos_comercio WHERE id_producto=5;'));
    assert(cart.body.includes((cents / 100).toFixed(2)), 'Total recalculado ausente');
    return 'Tres unidades del producto 1 más una del producto 5. Total USD ' + (cents / 100).toFixed(2);
  });
  await test('P03', 'Eliminar artículo y disminuir el total', async () => {
    const cart = await session.post('carrito_eliminar', { id_producto: 5 });
    assert(!cart.body.includes('name="id_producto" value="5"'));
    const total = query('SELECT CAST(precio*3 AS DECIMAL(10,2)) FROM productos_comercio WHERE id_producto=1;');
    assert(cart.body.includes(total));
    return 'El producto 5 se retiró. Total USD ' + total;
  });
  await test('P04', 'Bloquear solicitudes superiores al stock', async () => {
    const before = stock(1);
    const response = await session.post('carrito_actualizar', { id_producto: 1, cantidad: before + 1 });
    assert.match(response.body, /disponib|stock/i);
    assert.equal(stock(1), before);
    assert.equal(orderCount(), 0);
    const cart = await session.get('carrito');
    assert.match(cart.body, /value="3"/);
    return 'Se rechazó la cantidad ' + (before + 1) + '. Stock y pedidos conservaron sus valores';
  });
  await test('P05', 'Confirmar pedido y consultar registro persistente', async () => {
    const before = stock(1);
    confirmedKey = await session.checkout();
    const response = await session.post('pedido_confirmar', { ...contact, clave_confirmacion: confirmedKey, precio: '0.01', total: '0' });
    confirmedToken = new URL(response.location, base).searchParams.get('token');
    assert(confirmedToken);
    assert.match(response.body, /SIMULADO/);
    assert.equal(orderCount(), 1);
    assert.equal(stock(1), before - 3);
    assert.equal(query('SELECT total=CAST((SELECT precio FROM productos_comercio WHERE id_producto=1)*3 AS DECIMAL(12,2)) FROM pedidos_comercio LIMIT 1;'), '1');
    const independent = await new Session(base).get('pedido', { token: confirmedToken });
    assert.match(independent.body, /SIMULADO/);
    return 'Pedido persistente con tres unidades, importe calculado por servidor y consulta independiente';
  });
  await test('P06', 'Rechazar contacto obligatorio ausente', async () => {
    await session.post('carrito_agregar', { id_producto: 5, cantidad: 1 });
    const key = await session.checkout();
    const before = orderCount();
    const response = await session.post('pedido_confirmar', { ...contact, nombre: '', clave_confirmacion: key });
    assert.match(response.body, /nombre|obligatorio/i);
    assert.equal(orderCount(), before);
    assert.match((await session.get('carrito')).body, /name="id_producto" value="5"/);
    return 'Nombre vacío rechazado y carrito conservado, sin crear otro pedido';
  });
  await test('T07', 'Reintento de confirmación sin duplicar pedido', async () => {
    assert(confirmedKey && confirmedToken);
    const before = stock(1);
    const beforeOrders = orderCount();
    const response = await session.post('pedido_confirmar', { ...contact, clave_confirmacion: confirmedKey });
    assert.equal(new URL(response.location, base).searchParams.get('token'), confirmedToken);
    assert.equal(orderCount(), beforeOrders);
    assert.equal(stock(1), before);
    assert.match((await session.get('carrito')).body, /name="id_producto" value="5"/);
    return 'El reintento recupera el pedido original y conserva el carrito nuevo';
  });
  await test('T08', 'Cantidades negativas cero decimales y malformadas', async () => {
    for (const cantidad of ['0', '-1', '1.5', '1e2', '999999999999999999999999', 'texto']) {
      await session.post('carrito_agregar', { id_producto: 2, cantidad });
      assert(!(await session.get('carrito')).body.includes('name="id_producto" value="2"'));
    }
    return 'Se rechazaron seis cantidades inválidas en el servidor';
  });
  await test('T09', 'Protección CSRF y consulta no autorizada', async () => {
    assert.equal((await session.request('index.php', { action: 'carrito_agregar', id_producto: 1, cantidad: 1 })).status, 403);
    const lookup = await new Session(base).get('pedido', { token: 'a'.repeat(64) });
    assert([200, 404].includes(lookup.status));
    assert(!lookup.body.includes(contact.correo));
    assert(!(await new Session(base).get('pedido')).body.includes(contact.correo));
    return 'CSRF bloqueado y pedidos ajenos ausentes sin enlace de consulta';
  });
  await test('T10', 'Dos compradores compiten por la última unidad', async () => {
    query('UPDATE productos_comercio SET stock=1 WHERE id_producto=8;');
    const otherBase = await startServer();
    const first = new Session(base);
    const second = new Session(otherBase);
    const keys = [];
    for (const visitor of [first, second]) {
      await visitor.get('catalogo');
      await visitor.post('carrito_agregar', { id_producto: 8, cantidad: 1 });
      keys.push(await visitor.checkout());
    }
    const before = orderCount();
    const responses = await Promise.all([
      first.post('pedido_confirmar', { ...contact, clave_confirmacion: keys[0] }),
      second.post('pedido_confirmar', { ...contact, clave_confirmacion: keys[1] }),
    ]);
    assert.equal(responses.filter(response => response.location.includes('token=')).length, 1);
    assert.equal(stock(8), 0);
    assert.equal(orderCount(), before + 1);
    return 'Un pedido confirmado y un rechazo controlado. Stock final 0';
  });
  await test('T11', 'Migración repetible sin reiniciar stock ni pedidos', async () => {
    const before = stock(8);
    const beforeOrders = orderCount();
    query(migration);
    assert.equal(stock(8), before);
    assert.equal(orderCount(), beforeOrders);
    assert.equal(query('SELECT COUNT(*) FROM productos_comercio;'), '8');
    return 'Segunda ejecución mantiene ocho productos, pedidos y stock';
  });
  await test('T12', 'Configurar personal y conservar los módulos de la Unidad 1', async () => {
    const clinicSql = readFileSync(path.join(root, 'sql/garras_huellas.sql'), 'utf8');
    const clinicalTables = clinicSql.slice(clinicSql.indexOf('CREATE TABLE roles'));
    assert(!/^\s*(?:USE|DROP|CREATE DATABASE)\b/im.test(clinicalTables));
    query(clinicalTables);
    const password = randomBytes(20).toString('hex');
    const setup = spawnSync(phpBin, [path.join(root, 'tools/crear_usuario.php')], {
      env: { ...process.env, VET_DB_NAME: schema, VET_SETUP_EMAIL: 'personal@example.invalid',
        VET_SETUP_NAME: 'Personal de prueba', VET_SETUP_PASSWORD: password, VET_SETUP_ROLE: 'Administrador' },
      encoding: 'utf8', windowsHide: true, timeout: 10000,
    });
    assert.equal(setup.status, 0, setup.stderr);
    const staff = new Session(base);
    await staff.get('login');
    const signedIn = await staff.post('login', { correo: 'personal@example.invalid', password });
    assert.match(signedIn.body, /Panel general/);
    for (const page of ['clientes', 'mascotas', 'citas', 'historial', 'usuarios']) {
      assert.equal((await staff.get(page)).status, 200, page);
    }
    assert.match((await staff.get('dashboard')).body, /Tienda y pedidos/);
    return 'Cuenta configurada por CLI y cinco módulos clínicos accesibles con su sesión';
  });
  const values = query('SELECT COUNT(*),COALESCE(SUM(total),0),COALESCE(ROUND(AVG(total),2),0) FROM pedidos_comercio;').split('\t');
  metrics = { pedidos: Number(values[0]), importe_simulado_usd: values[1], ticket_promedio_usd: values[2] };
} catch (error) {
  results.push({ id: 'ENTORNO', prueba: 'Preparación de las pruebas', estado: 'No cumple', resultado: error.message });
  console.log('FAIL ENTORNO ' + error.message);
} finally {
  for (const child of processes) if (child.exitCode === null) child.kill();
  if (schemaCreated) {
    query('DROP DATABASE ' + schema + ';', null);
    assert.equal(query("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='" + schema + "';", null), '0');
    console.log('Base temporal eliminada');
  }
  const directory = path.join(root, 'docs/unidad2');
  mkdirSync(directory, { recursive: true });
  writeFileSync(path.join(directory, 'resultados_pruebas.json'), JSON.stringify({
    fecha: new Date().toISOString(), entorno: 'PHP 8 y MariaDB local, base temporal',
    total: results.length, correctas: results.filter(result => result.estado === 'Cumple').length, pruebas: results,
    metricas: metrics,
  }, null, 2));
}
process.exitCode = results.some(result => result.estado !== 'Cumple') ? 1 : 0;
