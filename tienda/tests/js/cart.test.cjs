const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const cartScript = fs.readFileSync(process.env.CART_SCRIPT_PATH || path.resolve(__dirname, '../../public/js/cart.js'), 'utf8');
const pause = milliseconds => new Promise(resolve => setTimeout(resolve, milliseconds));

function response(data = { lines: [], unitCount: 0 }) {
    return {
        ok: true,
        status: 200,
        redirected: false,
        headers: { get: name => name === 'content-type' ? 'application/json' : null },
        json: async () => data,
    };
}

function loadCart(t, fetchResult = async () => response(), options = {}) {
    const handlers = new Map();
    const timers = new Set();
    const calls = [];
    const bodies = [];
    const forms = options.forms || [];
    const badge = { textContent: String(forms.reduce((count, form) => count + Number(form.dataset.cartConfirmedQuantity || 0), 0)) };
    const message = { textContent: '' };
    const retry = { disabled: false, hidden: true };
    const notice = {
        dataset: { cartStateUrl: '/carrito/estado' },
        hidden: true,
        classList: { toggle() {} },
        querySelector: selector => selector === '[data-cart-notice-message]' ? message
            : selector === '[data-cart-retry]' ? retry : null,
    };
    const fetch = async (url, options) => {
        calls.push({ url, method: options.method });
        bodies.push(options.body);
        return fetchResult(calls.length);
    };
    const addEventListener = (type, handler) => {
        if (!handlers.has(type)) handlers.set(type, []);
        handlers.get(type).push(handler);
    };
    const emit = (type, target, extra = {}) => {
        for (const handler of handlers.get(type) || []) handler({ target, preventDefault() {}, ...extra });
    };
    for (const form of forms) form.input.dispatchEvent = event => emit(event.type, form.input);
    const FormData = class {
        constructor(form) {
            this.values = new Map(form ? [['quantity', form.input.value], ['quantity_mode', 'total']] : []);
        }
        get(name) { return this.values.get(name); }
        set(name, value) { this.values.set(name, String(value)); }
    };
    const sandbox = {
        document: {
            querySelector: selector => selector === '[data-cart-notice]' ? notice
                : selector === '[data-cart-add]' ? forms[0] || null : null,
            querySelectorAll: selector => selector === '[data-cart-add]' ? forms
                : selector === '.quantity-picker input' || selector === '[data-cart-add] input[name="quantity"]' ? forms.map(form => form.input)
                : selector === '[data-cart-count]' ? [badge] : [],
            addEventListener,
        },
        window: { fetch, FormData, addEventListener },
        fetch,
        FormData,
        AbortController,
        Event: class { constructor(type) { this.type = type; } },
        localStorage: { setItem() {} },
        setTimeout(callback, milliseconds, ...args) {
            const timer = setTimeout(() => {
                timers.delete(timer);
                callback(...args);
            }, milliseconds);
            timers.add(timer);
            return timer;
        },
        clearTimeout(timer) {
            timers.delete(timer);
            clearTimeout(timer);
        },
    };
    t.after(() => { for (const timer of timers) clearTimeout(timer); });
    vm.runInNewContext(cartScript, sandbox, { filename: 'public/js/cart.js' });
    return {
        calls,
        bodies,
        badge,
        emit,
        emitStorage(key = 'shop-cart-updated') {
            for (const handler of handlers.get('storage') || []) handler({ key });
        },
    };
}

function addForm({ id = '12', quantity = '0', confirmed = quantity, stock = '8', disabled = false } = {}) {
    const attributes = new Map();
    const form = {
        dataset: { productId: id, cartConfirmedQuantity: confirmed },
        action: '/carrito/agregar/'+id,
        classList: { toggle() {}, add() {}, remove() {} },
        matches: selector => selector === '[data-cart-add]',
        reportValidity: () => /^\d+$/.test(form.input.value) && Number(form.input.value) >= 0 && Number(form.input.value) <= Number(stock),
        setAttribute: (name, value) => attributes.set(name, value),
        getAttribute: name => attributes.get(name) ?? null,
        removeAttribute: name => attributes.delete(name),
    };
    const picker = {
        querySelector: selector => selector === 'input' ? form.input : null,
        querySelectorAll: selector => selector === '[data-quantity-step]' ? [form.minus, form.plus] : [],
    };
    form.input = {
        value: quantity, min: '0', max: stock, step: '1', disabled, form, isConnected: true, dataset: {},
        closest: selector => selector === '.quantity-picker' ? picker : selector === '[data-cart-add]' ? form : null,
        matches: selector => selector === '.quantity-picker input' || selector === '[data-cart-add] input[name="quantity"]',
        setAttribute() {}, removeAttribute() {}, toggleAttribute() {},
    };
    const step = value => {
        const button = {
            dataset: { quantityStep: String(value) }, disabled: false,
            closest: selector => selector === '[data-quantity-step]' ? button : selector === '.quantity-picker' ? picker : null,
        };
        return button;
    };
    form.minus = step(-1);
    form.plus = step(1);
    form.submit = { disabled: false };
    form.label = { textContent: Number(confirmed) ? 'Actualizar carrito' : 'Agregar al carrito' };
    form.feedback = { textContent: '', classList: { toggle() {}, add() {}, remove() {} } };
    form.querySelector = selector => selector === 'button[type="submit"]' ? form.submit
        : selector === '[data-cart-button-label]' ? form.label
        : selector === '[data-cart-feedback]' ? form.feedback
        : selector.includes('input') || selector.includes('[name="quantity"]') ? form.input : null;
    return form;
}

async function waitFor(check) {
    for (let attempt = 0; attempt < 200; attempt += 1) {
        if (check()) return;
        await pause(5);
    }
    assert.fail('No comenzó la operación esperada del carrito.');
}

test('un cambio del carrito en otra pestaña consulta una sola vez y vuelve a quedar inactivo', { timeout: 2000 }, async t => {
    const cart = loadCart(t);
    cart.emitStorage();
    await pause(60);
    assert.deepEqual(cart.calls, [{ url: '/carrito/estado', method: 'GET' }]);
    await pause(60);
    assert.equal(cart.calls.length, 1, 'La reconciliación finalizada no debe generar consultas adicionales.');
});

test('un aviso recibido durante una consulta pendiente se revisa una vez más sin iniciar un bucle', { timeout: 2000 }, async t => {
    let finishFirstRequest;
    const firstRequest = new Promise(resolve => { finishFirstRequest = resolve; });
    const cart = loadCart(t, number => number === 1 ? firstRequest : response());
    cart.emitStorage();
    await waitFor(() => cart.calls.length === 1);
    cart.emitStorage();
    assert.equal(cart.calls.length, 1, 'El segundo aviso debe esperar a la consulta en curso.');
    finishFirstRequest(response());
    await pause(80);
    assert.equal(cart.calls.length, 2, 'Los dos avisos solo necesitan dos consultas del estado.');
    await pause(60);
    assert.equal(cart.calls.length, 2, 'Después de revisar los cambios no debe continuar consultando el servidor.');
    assert.ok(cart.calls.every(call => call.method === 'GET' && call.url === '/carrito/estado'));
});

test('los cambios de almacenamiento ajenos al carrito no consultan el servidor', { timeout: 2000 }, async t => {
    const cart = loadCart(t);
    cart.emitStorage('preferencias-de-la-tienda');
    cart.emitStorage(null);
    await pause(40);
    assert.equal(cart.calls.length, 0);
});

test('el selector del catálogo permite cero y deshabilita agregar hasta elegir una cantidad positiva', async t => {
    const form = addForm();
    const cart = loadCart(t, undefined, { forms: [form] });
    assert.equal(form.input.value, '0');
    assert.equal(form.submit.disabled, true);
    assert.equal(form.minus.disabled, true);

    cart.emit('click', form.plus);
    assert.equal(String(form.input.value), '1');
    assert.equal(form.submit.disabled, false);
    assert.equal(form.minus.disabled, false);

    cart.emit('click', form.minus);
    assert.equal(String(form.input.value), '0');
    assert.equal(form.submit.disabled, true);
    cart.emit('submit', form);
    await pause(5);
    assert.equal(cart.calls.length, 0, 'Un producto que nunca se añadió no necesita una eliminación al enviar cero.');

    form.input.value = '-1';
    cart.emit('input', form.input);
    assert.equal(form.submit.disabled, true, 'Las cantidades inválidas también deben mantener deshabilitado el botón.');
});

test('la sincronización conserva la cantidad guardada y actualiza el selector tras eliminar el producto', async t => {
    const form = addForm({ quantity: '3' });
    const cart = loadCart(t, number => response(number === 1
        ? { lines: [{ id: 12, quantity: 3, max_quantity: 8 }], unitCount: 3 }
        : { lines: [], unitCount: 0 }), { forms: [form] });
    assert.equal(form.input.value, '3');
    assert.equal(form.submit.disabled, false);
    cart.emitStorage();
    await waitFor(() => cart.calls.length === 1);
    await pause(5);
    assert.equal(String(form.input.value), '3');

    cart.emitStorage();
    await waitFor(() => cart.calls.length === 2);
    await pause(5);
    assert.equal(String(form.input.value), '0');
    assert.equal(form.submit.disabled, true);
    assert.equal(form.label.textContent, 'Agregar al carrito');
});

test('la respuesta de agregar no sobrescribe una cantidad editada mientras se guardaba', async t => {
    let finishRequest;
    const request = new Promise(resolve => { finishRequest = resolve; });
    const form = addForm({ quantity: '3' });
    const cart = loadCart(t, () => request, { forms: [form] });
    form.input.value = '4';
    cart.emit('input', form.input);
    cart.emit('submit', form);
    await waitFor(() => cart.calls.length === 1);
    assert.equal(cart.bodies[0].get('quantity'), '4');
    assert.equal(cart.bodies[0].get('quantity_mode'), 'total');
    assert.equal(form.submit.disabled, true);

    form.input.value = '5';
    cart.emit('input', form.input);
    finishRequest(response({ lines: [{ id: 12, quantity: 4, max_quantity: 8 }], unitCount: 4 }));
    await pause(15);
    assert.equal(String(form.input.value), '5');
    assert.equal(form.submit.disabled, false);
    assert.equal(form.dataset.cartConfirmedQuantity, '4');
    assert.equal(form.label.textContent, 'Actualizar carrito');
    assert.equal(cart.calls.length, 1, 'Editar el catálogo no debe hacer un segundo envío automático.');
});

test('volver al catálogo con el botón atrás recupera la cantidad del carrito en una página conservada', async t => {
    const form = addForm();
    const cart = loadCart(t, () => response({ lines: [{ id: 12, quantity: 3, max_quantity: 8 }], unitCount: 3 }), { forms: [form] });
    assert.equal(form.input.value, '0');
    cart.emit('pageshow', null, { persisted: true });
    await waitFor(() => cart.calls.length === 1);
    await pause(5);
    assert.equal(String(form.input.value), '3');
    assert.equal(form.submit.disabled, false);
    assert.equal(form.label.textContent, 'Actualizar carrito');
});

test('volver atrás sin bfcache corrige una cantidad antigua restaurada por el navegador', async t => {
    const form = addForm({ quantity: '3', confirmed: '0' });
    const cart = loadCart(t, () => response({ lines: [{ id: 12, quantity: 5, max_quantity: 8 }], unitCount: 5 }), { forms: [form] });
    assert.equal(form.input.value, '3', 'El navegador puede restaurar un campo antiguo sobre HTML almacenado.');
    cart.emit('pageshow', null, { persisted: false });
    await waitFor(() => cart.calls.length === 1);
    await pause(5);
    assert.equal(String(form.input.value), '5');
    assert.equal(form.dataset.cartConfirmedQuantity, '5');
    assert.equal(form.submit.disabled, false);
    assert.equal(form.label.textContent, 'Actualizar carrito');
    assert.deepEqual(cart.calls, [{ url: '/carrito/estado', method: 'GET' }]);
});

test('bajar a cero un producto guardado lo elimina automáticamente sin pulsar actualizar', { timeout: 3000 }, async t => {
    const form = addForm({ quantity: '3' });
    const cart = loadCart(t, () => response(), { forms: [form] });

    form.input.value = '0';
    cart.emit('input', form.input);
    assert.equal(form.submit.disabled, true, 'El botón sigue deshabilitado mientras la eliminación se guarda automáticamente.');
    await waitFor(() => cart.calls.length === 1);
    await pause(20);

    assert.deepEqual(cart.calls, [{ url: '/carrito/agregar/12', method: 'POST' }]);
    assert.equal(cart.bodies[0].get('quantity'), '0');
    assert.equal(cart.bodies[0].get('quantity_mode'), 'total');
    assert.equal(form.dataset.cartConfirmedQuantity, '0');
    assert.equal(String(form.input.value), '0');
    assert.equal(String(cart.badge.textContent), '0');
    assert.equal(form.submit.disabled, true);
    assert.equal(form.label.textContent, 'Agregar al carrito');
});

test('volver a cero una selección que todavía no se agregó no envía una eliminación', { timeout: 3000 }, async t => {
    const form = addForm();
    const cart = loadCart(t, undefined, { forms: [form] });
    form.input.value = '2';
    cart.emit('input', form.input);
    form.input.value = '0';
    cart.emit('input', form.input);
    await pause(400);

    assert.equal(cart.calls.length, 0);
    assert.equal(form.dataset.cartConfirmedQuantity, '0');
    assert.equal(form.submit.disabled, true);
});

test('vaciar temporalmente el campo para escribir otra cantidad no elimina el producto', { timeout: 3000 }, async t => {
    const form = addForm({ quantity: '3' });
    const cart = loadCart(t, undefined, { forms: [form] });
    form.input.value = '';
    cart.emit('input', form.input);
    cart.emit('change', form.input);
    cart.emit('focusout', form.input);
    await pause(400);

    assert.equal(cart.calls.length, 0, 'Un campo vacío no representa una elección explícita de cero.');
    assert.equal(form.dataset.cartConfirmedQuantity, '3');
});

test('cambiar de cero a una cantidad positiva antes del guardado cancela la eliminación', { timeout: 3000 }, async t => {
    const form = addForm({ quantity: '3' });
    const cart = loadCart(t, undefined, { forms: [form] });
    form.input.value = '0';
    cart.emit('input', form.input);
    await pause(40);
    form.input.value = '2';
    cart.emit('input', form.input);
    await pause(400);

    assert.equal(cart.calls.length, 0);
    assert.equal(form.dataset.cartConfirmedQuantity, '3');
    assert.equal(String(form.input.value), '2');
    assert.equal(form.submit.disabled, false);
});

test('poner cero mientras se agrega un producto espera al agregado y después elimina sin recuperar unidades', { timeout: 4000 }, async t => {
    let finishFirstRequest;
    const firstRequest = new Promise(resolve => { finishFirstRequest = resolve; });
    const form = addForm({ quantity: '3', confirmed: '0' });
    const cart = loadCart(t, number => number === 1 ? firstRequest : response(), { forms: [form] });
    cart.emit('input', form.input);
    cart.emit('submit', form);
    await waitFor(() => cart.calls.length === 1);
    assert.equal(cart.bodies[0].get('quantity'), '3');

    form.input.value = '0';
    cart.emit('input', form.input);
    await pause(350);
    assert.equal(cart.calls.length, 1, 'La eliminación debe esperar a que termine la escritura anterior.');

    finishFirstRequest(response({ lines: [{ id: 12, quantity: 3, max_quantity: 8 }], unitCount: 3 }));
    await waitFor(() => cart.calls.length === 2);
    await pause(30);
    assert.deepEqual(cart.bodies.map(body => body.get('quantity')), ['3', '0']);
    assert.ok(cart.bodies.every(body => body.get('quantity_mode') === 'total'));
    assert.equal(form.dataset.cartConfirmedQuantity, '0');
    assert.equal(String(form.input.value), '0');
    assert.equal(String(cart.badge.textContent), '0');
    assert.equal(form.submit.disabled, true);
});

test('la respuesta de eliminar por cero conserva una cantidad nueva escrita durante la petición', { timeout: 3000 }, async t => {
    let finishRequest;
    const request = new Promise(resolve => { finishRequest = resolve; });
    const form = addForm({ quantity: '3' });
    const cart = loadCart(t, () => request, { forms: [form] });
    form.input.value = '0';
    cart.emit('input', form.input);
    await waitFor(() => cart.calls.length === 1);
    assert.equal(cart.bodies[0].get('quantity'), '0');

    form.input.value = '2';
    cart.emit('input', form.input);
    finishRequest(response());
    await pause(30);

    assert.equal(cart.calls.length, 1, 'La nueva selección positiva requiere su propio clic de agregar.');
    assert.equal(form.dataset.cartConfirmedQuantity, '0');
    assert.equal(String(form.input.value), '2');
    assert.equal(form.submit.disabled, false);
    assert.equal(form.label.textContent, 'Agregar al carrito');
    assert.equal(String(cart.badge.textContent), '0');
});
