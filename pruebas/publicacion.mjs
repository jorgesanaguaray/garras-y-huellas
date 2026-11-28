import assert from 'node:assert/strict';
import { mkdirSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const requestedUrl = process.env.VET_PUBLIC_URL;
const results = [];
const contact = {
  nombre: 'Comprador de prueba',
  correo: 'comprador@example.invalid',
  telefono: '0990000000',
};
let destination = null;
let orderToken = null;

function safeMessage(value) {
  let message = String(value).replace(/[a-f0-9]{64}/gi, '[token omitido]');
  for (const value of Object.values(contact)) message = message.split(value).join('[contacto omitido]');
  return message.slice(0, 1200);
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

class Session {
  constructor(base) {
    this.base = base;
    this.cookies = new Map();
    this.csrf = '';
  }

  async request(route, form) {
    const url = new URL(route, this.base);
    assert.equal(url.origin, this.base.origin, 'La prueba debe permanecer en el mismo origen');
    assert.equal(url.protocol, 'https:', 'Todas las solicitudes deben usar HTTPS');
    const init = {
      redirect: 'manual',
      headers: {},
      signal: AbortSignal.timeout(20000),
    };
    if (this.cookies.size) {
      init.headers.cookie = [...this.cookies].map(([name, value]) => name + '=' + value).join('; ');
    }
    if (form) {
      init.method = 'POST';
      init.body = new URLSearchParams(form);
    }
    const response = await fetch(url, init);
    const setCookies = response.headers.getSetCookie();
    for (const header of setCookies) {
      const pair = header.split(';')[0];
      const separator = pair.indexOf('=');
      if (separator > 0) this.cookies.set(pair.slice(0, separator), pair.slice(separator + 1));
    }
    const body = await response.text();
    const csrf = body.match(/name="csrf"\s+value="([a-f0-9]{64})"/)?.[1];
    if (csrf) this.csrf = csrf;
    return { status: response.status, location: response.headers.get('location'), body, setCookies };
  }

  get(page, fields = {}) {
    return this.request('index.php?' + new URLSearchParams({ page, ...fields }));
  }

  async post(action, fields) {
    assert(this.csrf, 'La página debe proporcionar un token CSRF');
    const response = await this.request('index.php', { csrf: this.csrf, action, ...fields });
    assert.equal(response.status, 303, 'La operación debe devolver una redirección 303');
    assert(response.location, 'La operación debe indicar su página de destino');
    const page = await this.request(response.location);
    assert.equal(page.status, 200, 'La página de destino debe responder correctamente');
    return { ...page, location: response.location };
  }
}

function cartIds(html) {
  return [...new Set([...html.matchAll(/name="id_producto"\s+value="([0-9]+)"/g)].map(match => Number(match[1])))];
}

function assertQuantity(html, id, quantity) {
  const pattern = new RegExp('id="cantidad-carrito-' + id + '"[^>]*\\bvalue="' + quantity + '"');
  assert(pattern.test(html), 'La cantidad del producto debe coincidir con la solicitada');
}

function assertTotal(html, amount) {
  const value = html.match(/class="summary-total"[^>]*>[\s\S]*?<dd>([\s\S]*?)<\/dd>/)?.[1];
  assert(value, 'La página debe mostrar el total del pedido');
  assert.equal(value.replace(/<[^>]+>/g, '').trim(), amount, 'El total debe corresponder a los productos del carrito');
}

async function main() {
  try {
    destination = new URL(requestedUrl);
    assert.equal(destination.protocol, 'https:', 'VET_PUBLIC_URL debe utilizar HTTPS');
    assert(!destination.username && !destination.password, 'La URL pública debe estar libre de credenciales');
    assert(!destination.search && !destination.hash, 'Indica la URL base sin consultas ni fragmentos');
    if (!destination.pathname.endsWith('/') && !destination.pathname.endsWith('/index.php')) {
      destination.pathname += '/';
    }

    const visitor = new Session(destination);
    let catalog = null;

    await test('PUB01', 'Consultar catálogo HTTPS de ocho productos y dos categorías', async () => {
      catalog = await visitor.get('catalogo');
      assert.equal(catalog.status, 200, 'El catálogo público debe responder 200');
      assert.equal(cartIds(catalog.body).length, 8, 'El catálogo debe presentar ocho productos');
      const categoryIds = new Set([...catalog.body.matchAll(/\bcategoria=([0-9]+)/g)].map(match => match[1]));
      assert.equal(categoryIds.size, 2, 'El catálogo debe permitir consultar dos categorías');
      assert(catalog.body.includes('Alimentos') && catalog.body.includes('Accesorios'), 'Las categorías deben estar identificadas');
      assert(catalog.body.includes('Pago SIMULADO'), 'El entorno académico debe identificar el pago simulado');
      return 'Catálogo accesible mediante HTTPS con ocho productos, dos categorías y aviso de pago simulado.';
    });

    await test('PUB02', 'Proteger la cookie de sesión del alojamiento público', async () => {
      assert(catalog, 'El catálogo debe haberse consultado');
      const cookie = catalog.setCookies.find(value => /^PHPSESSID=/i.test(value));
      assert(cookie, 'El servidor debe establecer su cookie de sesión');
      assert(/;\s*secure(?:;|$)/i.test(cookie), 'La cookie de sesión debe tener Secure');
      assert(/;\s*httponly(?:;|$)/i.test(cookie), 'La cookie de sesión debe tener HttpOnly');
      assert(/;\s*samesite=lax(?:;|$)/i.test(cookie), 'La cookie de sesión debe tener SameSite=Lax');
      return 'Cookie de sesión con Secure, HttpOnly y SameSite=Lax.';
    });

    await test('PUB03', 'Agregar un comedero al carrito público', async () => {
      const page = await visitor.post('carrito_agregar', { id_producto: '7', cantidad: '1' });
      assert.deepEqual(cartIds(page.body), [7], 'El carrito de prueba debe contener únicamente el comedero');
      assertQuantity(page.body, 7, 1);
      assertTotal(page.body, '$8.50');
      return 'Un comedero agregado. Total USD 8.50.';
    });

    await test('PUB04', 'Actualizar la cantidad del comedero y recalcular', async () => {
      const page = await visitor.post('carrito_actualizar', { id_producto: '7', cantidad: '2' });
      assertQuantity(page.body, 7, 2);
      assertTotal(page.body, '$17.00');
      return 'Dos comederos en el carrito. Total USD 17.00.';
    });

    await test('PUB05', 'Eliminar el comedero y recuperar el carrito vacío', async () => {
      const page = await visitor.post('carrito_eliminar', { id_producto: '7' });
      assert.deepEqual(cartIds(page.body), []);
      assert(page.body.includes('Tu carrito está esperando'), 'El carrito vacío debe tener un mensaje comprensible');
      return 'Artículo retirado y estado vacío visible.';
    });

    await test('PUB06', 'Confirmar un único pedido simulado desde el alojamiento', async () => {
      const emptyCart = await visitor.get('carrito');
      assert.equal(emptyCart.status, 200);
      assert.deepEqual(cartIds(emptyCart.body), [], 'El carrito debe estar vacío antes del pedido de prueba');
      const cart = await visitor.post('carrito_agregar', { id_producto: '8', cantidad: '1' });
      assert.deepEqual(cartIds(cart.body), [8], 'El pedido de prueba debe contener únicamente la pelota');
      assertQuantity(cart.body, 8, 1);
      assertTotal(cart.body, '$5.75');
      const checkout = await visitor.get('confirmar');
      assert.equal(checkout.status, 200);
      const key = checkout.body.match(/name="clave_confirmacion"[^>]*value="([a-f0-9]{64})"/)?.[1];
      assert(key, 'El checkout debe proporcionar una clave de confirmación');
      const order = await visitor.post('pedido_confirmar', { ...contact, clave_confirmacion: key });
      orderToken = new URL(order.location, destination).searchParams.get('token');
      assert(orderToken && /^[a-f0-9]{64}$/.test(orderToken), 'La confirmación debe devolver un enlace de consulta');
      assert(order.body.includes('Pago SIMULADO'), 'El pedido debe identificar el pago simulado');
      assert(order.body.includes('CONSTANCIA DE PEDIDO'), 'La respuesta debe mostrar la constancia persistida');
      assertTotal(order.body, '$5.75');
      return 'Se registró un pedido simulado de una pelota, por USD 5.75. Identificador privado omitido.';
    });

    await test('PUB07', 'Consultar el pedido persistido desde una nueva sesión', async () => {
      assert(orderToken, 'Debe existir el pedido de prueba confirmado');
      const independent = new Session(destination);
      const order = await independent.get('pedido', { token: orderToken });
      assert.equal(order.status, 200);
      assert(order.body.includes('CONSTANCIA DE PEDIDO'), 'El enlace debe permitir recuperar el registro');
      assert(order.body.includes('Pago SIMULADO'), 'La constancia debe conservar el estado de simulación');
      assertTotal(order.body, '$5.75');
      const history = await new Session(destination).get('pedido');
      assert.equal(history.status, 200);
      for (const value of Object.values(contact)) assert(!history.body.includes(value), 'Una sesión ajena no debe mostrar el contacto del pedido');
      return 'La consulta independiente recuperó el pedido y su importe. La lista de una sesión ajena no expuso el contacto.';
    });

    await test('PUB08', 'Rechazar un enlace de pedido incorrecto sin revelar datos', async () => {
      const page = await new Session(destination).get('pedido', { token: '0'.repeat(64) });
      assert.equal(page.status, 404, 'El pedido inexistente debe responder 404');
      for (const value of Object.values(contact)) assert(!page.body.includes(value), 'El enlace incorrecto no debe revelar datos del contacto');
      assert(!page.body.includes('CONSTANCIA DE PEDIDO'), 'El enlace incorrecto no debe mostrar un pedido');
      return 'Enlace incorrecto rechazado con 404, sin datos de contacto ni constancia.';
    });

    await test('PUB09', 'Bloquear una operación de carrito sin token CSRF', async () => {
      const page = await visitor.request('index.php', { action: 'carrito_agregar', id_producto: '7', cantidad: '1' });
      assert.equal(page.status, 403, 'El servidor debe rechazar la solicitud sin CSRF');
      const cart = await visitor.get('carrito');
      assert.equal(cart.status, 200);
      assert.deepEqual(cartIds(cart.body), [], 'La solicitud rechazada debe conservar el carrito vacío');
      return 'Solicitud sin CSRF bloqueada con 403 y carrito sin cambios.';
    });

    await test('PUB10', 'Bloquear SQL, metadatos Git y herramientas de configuración', async () => {
      const statuses = [];
      for (const route of ['sql/', '.git/config', 'tools/crear_usuario.php']) {
        const response = await new Session(destination).request(route);
        assert([403, 404].includes(response.status), 'El recurso interno debe responder 403 o 404');
        statuses.push(response.status);
      }
      return 'Directorio SQL, configuración Git y herramienta CLI protegidos. Estados HTTP ' + statuses.join(', ') + '.';
    });
  } catch (error) {
    const details = safeMessage(error.message);
    results.push({ id: 'ENTORNO', prueba: 'Configurar la prueba remota explícita', estado: 'No cumple', resultado: details });
    console.log('FAIL ENTORNO ' + details);
  } finally {
    const directory = path.join(root, 'docs/unidad2');
    mkdirSync(directory, { recursive: true });
    writeFileSync(path.join(directory, 'resultados_publicacion.json'), JSON.stringify({
      fecha: new Date().toISOString(),
      entorno: 'Sitio público HTTPS, pruebas HTTP con Node.js y datos ficticios',
      sitio: destination?.protocol === 'https:' && !destination.username && !destination.password
        ? destination.origin + destination.pathname : null,
      total: results.length,
      correctas: results.filter(result => result.estado === 'Cumple').length,
      pruebas: results,
    }, null, 2));
  }
  process.exitCode = results.some(result => result.estado !== 'Cumple') ? 1 : 0;
}

if (requestedUrl) {
  await main();
} else {
  console.error('Define VET_PUBLIC_URL con la URL HTTPS para ejecutar explícitamente la prueba remota.');
  process.exitCode = 2;
}
