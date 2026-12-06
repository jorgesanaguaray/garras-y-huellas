const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const cartScript = fs.readFileSync(process.env.CART_SCRIPT_PATH || path.resolve(__dirname, '../../public/js/cart.js'), 'utf8');
const pause = milliseconds => new Promise(resolve => setTimeout(resolve, milliseconds));

function response(data = { lines: [], unitCount: 0 }, status = 200) {
    return {
        ok: status >= 200 && status < 300, status, redirected: false,
        headers: { get: name => name === 'content-type' ? 'application/json' : null },
        json: async () => data,
    };
}

function element() {
    const attributes = new Map();
    const classes = new Set();
    return {
        textContent: '', hidden: false, disabled: false, dataset: {}, isConnected: true,
        classList: {
            toggle(name, enabled) { if (enabled) classes.add(name); else classes.delete(name); },
            add(name) { classes.add(name); }, remove(name) { classes.delete(name); },
            contains(name) { return classes.has(name); },
        },
        setAttribute: (name, value) => attributes.set(name, String(value)),
        getAttribute: name => attributes.get(name) ?? null,
        removeAttribute: name => attributes.delete(name),
        toggleAttribute(name, enabled) { if (enabled) attributes.set(name, ''); else attributes.delete(name); },
    };
}

function addForm({ id = '12', quantity = '0', confirmed = quantity, stock = '8', disabled = false } = {}) {
    const form = Object.assign(element(), {
        dataset: { productId: id, cartConfirmedQuantity: confirmed },
        action: '/carrito/agregar/'+id,
        matches: selector => selector === '[data-cart-add]',
        reportValidity: () => /^\d+$/.test(String(form.input.value)) && Number(form.input.value) >= 0 && Number(form.input.value) <= Number(stock),
    });
    const picker = Object.assign(element(), {
        querySelector: selector => selector === 'input' ? form.input : null,
        querySelectorAll: selector => selector === '[data-quantity-step]' ? [form.minus, form.plus] : [],
    });
    form.input = Object.assign(element(), {
        name: 'quantity', value: quantity, min: '0', max: stock, step: '1', disabled, form,
        closest: selector => selector === '.quantity-picker' ? picker : selector === '[data-cart-add]' ? form : null,
        matches: selector => selector === '.quantity-picker input' || selector === '[data-cart-add] input[name="quantity"]',
    });
    let inputValue = String(quantity);
    Object.defineProperty(form.input, 'value', { get: () => inputValue, set: value => { inputValue = String(value); } });
    let inputMaximum = String(stock);
    Object.defineProperty(form.input, 'max', { get: () => inputMaximum, set: value => { inputMaximum = String(value); } });
    const step = value => {
        const button = Object.assign(element(), { dataset: { quantityStep: String(value) } });
        button.closest = selector => selector === '[data-quantity-step]' ? button : selector === '.quantity-picker' ? picker : null;
        return button;
    };
    form.minus = step(-1);
    form.plus = step(1);
    form.feedback = element();
    // There is no interactive submit button in the automatic catalog UI.
    form.querySelector = selector => selector === 'button[type="submit"]' || selector === '[data-cart-button-label]' ? null
        : selector === '[data-cart-feedback]' ? form.feedback
        : selector.includes('input') || selector.includes('[name="quantity"]') ? form.input : null;
    return form;
}

function cartRow(options = {}) {
    const form = addForm(options);
    form.action = '/carrito/'+form.dataset.productId;
    form.matches = selector => selector === '[data-cart-update]';
    form.input.matches = selector => selector === '[data-cart-quantity]' || selector === '.quantity-picker input';
    form.error = Object.assign(element(), { hidden: true });
    const originalQuery = form.querySelector;
    form.querySelector = selector => selector === '[data-cart-field-error]' ? form.error : originalQuery(selector);
    const row = Object.assign(element(), { dataset: { cartRow: form.dataset.productId }, form });
    row.status = element();
    row.price = Object.assign(element(), { textContent: '$'+Number(form.input.value).toFixed(2) });
    row.availability = Object.assign(element(), { hidden: true });
    row.querySelector = selector => selector === '[data-cart-quantity]' ? form.input
        : selector === '[data-cart-row-status]' ? row.status
        : selector === '[data-cart-line-price]' ? row.price
        : selector === '[data-cart-availability]' ? row.availability : null;
    row.querySelectorAll = selector => selector === 'input, button' ? [form.input, form.minus, form.plus] : [];
    row.remove = () => { row.removed = true; form.input.isConnected = false; };
    return row;
}

function loadCart(t, fetchResult = async () => response(), options = {}) {
    const handlers = new Map();
    const timers = new Set();
    const calls = [];
    const bodies = [];
    const forms = options.forms || [];
    const rows = options.rows || [];
    const badge = Object.assign(element(), { textContent: String([...forms, ...rows.map(row => row.form)].reduce((count, form) => count + Number(form.dataset.cartConfirmedQuantity || 0), 0)) });
    const message = element();
    const retry = Object.assign(element(), { hidden: true });
    const floatingStatus = element();
    const floating = Object.assign(element(), { closest: selector => selector === '[data-cart-link]' ? floating : null });
    const checkout = Object.assign(element(), { closest: selector => selector === '[data-cart-checkout]' ? checkout : null });
    const syncStatus = element();
    const summary = element();
    const cartContent = {
        querySelector: selector => selector === '.cart-items' ? cartContent : selector === '[data-cart-summary]' ? summary : null,
        querySelectorAll: selector => selector === '[data-cart-row]' ? rows.filter(row => !row.removed) : [],
    };
    Object.defineProperty(cartContent, 'innerHTML', { set() { for (const row of rows) row.remove(); } });
    const notice = Object.assign(element(), {
        dataset: { cartStateUrl: '/carrito/estado' }, hidden: true,
        querySelector: selector => selector === '[data-cart-notice-message]' ? message : selector === '[data-cart-retry]' ? retry : null,
    });
    const fetch = async (url, requestOptions) => {
        calls.push({ url, method: requestOptions.method });
        bodies.push(requestOptions.body);
        return fetchResult(calls.length, { url, ...requestOptions });
    };
    const addEventListener = (type, handler) => {
        if (!handlers.has(type)) handlers.set(type, []);
        handlers.get(type).push(handler);
    };
    const emit = (type, target, extra = {}) => {
        const event = { target, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; }, ...extra };
        for (const handler of handlers.get(type) || []) handler(event);
        return event;
    };
    for (const form of [...forms, ...rows.map(row => row.form)]) form.input.dispatchEvent = event => emit(event.type, form.input);
    const FormData = class {
        constructor(form) { this.values = new Map(form ? [['quantity', String(form.input.value)], ['quantity_mode', 'total']] : []); }
        get(name) { return this.values.get(name); }
        set(name, value) { this.values.set(name, String(value)); }
    };
    const sandbox = {
        document: {
            querySelector: selector => selector === '[data-cart-notice]' ? notice
                : selector === '[data-cart-add]' ? forms[0] || null
                : selector === '[data-cart-floating-status]' ? floatingStatus
                : selector === '[data-cart-count]' ? badge
                : selector === '[data-cart-content]' ? rows.length ? cartContent : null
                : selector === '[data-cart-sync-status]' ? rows.length ? syncStatus : null
                : selector.startsWith('[data-cart-row="') ? rows.find(row => !row.removed && selector === '[data-cart-row="'+row.dataset.cartRow+'"]') || null : null,
            querySelectorAll: selector => selector === '[data-cart-add]' ? forms
                : selector === '[data-cart-quantity]' ? rows.filter(row => !row.removed).map(row => row.form.input)
                : selector === '.quantity-picker input' ? [...forms.map(form => form.input), ...rows.filter(row => !row.removed).map(row => row.form.input)]
                : selector === '[data-cart-add] input[name="quantity"]' ? forms.map(form => form.input)
                : selector === '[data-cart-count]' ? [badge]
                : selector === '[data-cart-link]' ? [floating]
                : selector === '[data-cart-checkout], [data-cart-link]' ? rows.length ? [checkout, floating] : [floating]
                : selector === '[data-cart-floating-status]' ? [floatingStatus] : [],
            addEventListener,
        },
        window: { fetch, FormData, addEventListener }, fetch, FormData, AbortController,
        Event: class { constructor(type) { this.type = type; } },
        localStorage: { setItem() {} },
        setTimeout(callback, milliseconds, ...args) {
            const timer = setTimeout(() => { timers.delete(timer); callback(...args); }, milliseconds);
            timers.add(timer);
            return timer;
        },
        clearTimeout(timer) { timers.delete(timer); clearTimeout(timer); },
    };
    t.after(() => { for (const timer of timers) clearTimeout(timer); });
    vm.runInNewContext(cartScript, sandbox, { filename: 'public/js/cart.js' });
    return {
        calls, bodies, badge, floating, floatingStatus, checkout, syncStatus, message, retry, emit,
        change(form, value) { form.input.value = String(value); emit('input', form.input); },
        changeRow(row, value) { row.form.input.value = String(value); emit('input', row.form.input); },
        emitStorage(key = 'shop-cart-updated') { emit('storage', null, { key }); },
    };
}

function memoryServer(initial = []) {
    const quantities = new Map(initial.map(([id, quantity]) => [String(id), quantity]));
    return async (_number, request) => {
        if (request.body) {
            const id = request.url.split('/').at(-1);
            const quantity = Number(request.body.get('quantity'));
            if (quantity === 0) quantities.delete(id); else quantities.set(id, quantity);
        }
        const lines = [...quantities].map(([id, quantity]) => ({ id: Number(id), quantity, max_quantity: 8, line_cents: quantity * 100, available: true }));
        return response({ lines, unitCount: lines.reduce((count, line) => count + line.quantity, 0) });
    };
}

async function waitFor(check) {
    for (let attempt = 0; attempt < 300; attempt += 1) {
        if (check()) return;
        await pause(5);
    }
    assert.fail('No terminó la operación esperada del carrito.');
}

const idle = cart => cart.floating.getAttribute('aria-disabled') === 'false';

test('un aviso de otra pestaña consulta una vez y vuelve a quedar inactivo', { timeout: 2000 }, async t => {
    const cart = loadCart(t);
    cart.emitStorage();
    await pause(60);
    assert.deepEqual(cart.calls, [{ url: '/carrito/estado', method: 'GET' }]);
    await pause(60);
    assert.equal(cart.calls.length, 1);
    assert.ok(idle(cart));
});

test('un aviso durante una consulta pendiente se revisa una sola vez más', { timeout: 2000 }, async t => {
    let finishFirst;
    const first = new Promise(resolve => { finishFirst = resolve; });
    const cart = loadCart(t, number => number === 1 ? first : response());
    cart.emitStorage();
    await waitFor(() => cart.calls.length === 1);
    cart.emitStorage();
    finishFirst(response());
    await pause(140);
    assert.equal(cart.calls.length, 2);
    assert.ok(cart.calls.every(call => call.method === 'GET'));
    assert.ok(idle(cart));
});

test('los eventos de almacenamiento ajenos no consultan el carrito', async t => {
    const cart = loadCart(t);
    cart.emitStorage('preferencias-de-la-tienda');
    cart.emitStorage(null);
    await pause(40);
    assert.equal(cart.calls.length, 0);
});

test('la cantidad cero inicial no envía peticiones y no necesita botón de agregar', async t => {
    const form = addForm();
    const cart = loadCart(t, memoryServer(), { forms: [form] });
    assert.equal(form.querySelector('button[type="submit"]'), null);
    assert.equal(form.input.value, '0');
    assert.equal(form.minus.disabled, true);
    await pause(380);
    assert.equal(cart.calls.length, 0);
    assert.equal(String(cart.badge.textContent), '0');
    assert.ok(idle(cart));
});

test('los controles más y menos agregan y eliminan sin pulsar ningún botón de guardar', { timeout: 4000 }, async t => {
    const form = addForm();
    const cart = loadCart(t, memoryServer(), { forms: [form] });
    cart.emit('click', form.plus);
    assert.equal(String(form.input.value), '1');
    assert.equal(cart.floating.getAttribute('aria-disabled'), 'true');
    assert.equal(cart.emit('click', cart.floating).defaultPrevented, true);
    await waitFor(() => String(cart.badge.textContent) === '1' && idle(cart));
    assert.equal(cart.floating.getAttribute('aria-label'), 'Carrito, 1 unidad');
    assert.equal(cart.bodies[0].get('quantity'), '1');
    assert.equal(cart.bodies[0].get('quantity_mode'), 'total');
    cart.emit('click', form.minus);
    await waitFor(() => String(cart.badge.textContent) === '0' && idle(cart));
    assert.deepEqual(cart.bodies.map(body => body.get('quantity')), ['1', '0']);
    assert.equal(form.dataset.cartConfirmedQuantity, '0');
    assert.equal(cart.floating.getAttribute('aria-label'), 'Carrito, 0 unidades');
});

test('escribir varias cantidades seguidas guarda solamente el último total', { timeout: 3000 }, async t => {
    const form = addForm();
    const cart = loadCart(t, memoryServer(), { forms: [form] });
    cart.change(form, '3');
    cart.change(form, '4');
    cart.change(form, '5');
    await waitFor(() => String(cart.badge.textContent) === '5' && idle(cart));
    await pause(50);
    assert.equal(cart.calls.length, 1);
    assert.equal(cart.bodies[0].get('quantity'), '5');
    assert.equal(String(form.input.value), '5');
});

test('los cambios rápidos de productos distintos conservan ambos y suman sus unidades', { timeout: 3000 }, async t => {
    const first = addForm({ id: '12' });
    const second = addForm({ id: '13' });
    const cart = loadCart(t, memoryServer(), { forms: [first, second] });
    cart.change(first, '2');
    cart.change(second, '3');
    await waitFor(() => String(cart.badge.textContent) === '5' && idle(cart));
    assert.equal(cart.calls.length, 2);
    assert.equal(first.dataset.cartConfirmedQuantity, '2');
    assert.equal(second.dataset.cartConfirmedQuantity, '3');
    assert.deepEqual(cart.bodies.map(body => body.get('quantity')), ['2', '3']);
});

test('una cantidad nueva escrita durante el guardado se envía después sin sobrescribirse', { timeout: 4000 }, async t => {
    let finishFirst;
    const first = new Promise(resolve => { finishFirst = resolve; });
    const form = addForm();
    const server = memoryServer();
    const cart = loadCart(t, (number, request) => number === 1 ? first : server(number, request), { forms: [form] });
    cart.change(form, '3');
    await waitFor(() => cart.calls.length === 1);
    cart.change(form, '5');
    finishFirst(response({ lines: [{ id: 12, quantity: 3, max_quantity: 8 }], unitCount: 3 }));
    await pause(20);
    assert.equal(String(form.input.value), '5');
    await waitFor(() => String(cart.badge.textContent) === '5' && idle(cart));
    assert.deepEqual(cart.bodies.map(body => body.get('quantity')), ['3', '5']);
    assert.equal(form.dataset.cartConfirmedQuantity, '5');
});

test('poner cero mientras se guarda un agregado espera y termina sin ese producto', { timeout: 4000 }, async t => {
    let finishFirst;
    const first = new Promise(resolve => { finishFirst = resolve; });
    const form = addForm();
    const cart = loadCart(t, number => number === 1 ? first : response(), { forms: [form] });
    cart.change(form, '3');
    await waitFor(() => cart.calls.length === 1);
    cart.change(form, '0');
    await pause(350);
    assert.equal(cart.calls.length, 1);
    finishFirst(response({ lines: [{ id: 12, quantity: 3, max_quantity: 8 }], unitCount: 3 }));
    await waitFor(() => cart.calls.length === 2 && idle(cart));
    assert.deepEqual(cart.bodies.map(body => body.get('quantity')), ['3', '0']);
    assert.equal(String(cart.badge.textContent), '0');
    assert.equal(form.dataset.cartConfirmedQuantity, '0');
});

test('cambiar de cero a una cantidad positiva antes de guardarse conserva únicamente la última elección', { timeout: 3000 }, async t => {
    const form = addForm({ quantity: '3' });
    const cart = loadCart(t, memoryServer([['12', 3]]), { forms: [form] });
    cart.change(form, '0');
    await pause(40);
    cart.change(form, '2');
    await waitFor(() => String(cart.badge.textContent) === '2' && idle(cart));
    assert.deepEqual(cart.bodies.map(body => body.get('quantity')), ['2']);
});

test('un campo temporalmente vacío no elimina artículos ni envía una petición', { timeout: 3000 }, async t => {
    const form = addForm({ quantity: '3' });
    const cart = loadCart(t, memoryServer([['12', 3]]), { forms: [form] });
    cart.change(form, '');
    await pause(380);
    assert.equal(cart.calls.length, 0);
    assert.equal(String(cart.badge.textContent), '3');
    cart.emit('focusout', form.input);
    assert.equal(String(form.input.value), '3');
    assert.ok(idle(cart));
});

test('las cantidades negativas o mayores al stock no se envían y se restauran al salir del campo', { timeout: 3000 }, async t => {
    const form = addForm({ quantity: '3' });
    const cart = loadCart(t, memoryServer([['12', 3]]), { forms: [form] });
    for (const value of ['-1', '9', '1.5']) {
        cart.change(form, value);
        await pause(350);
        cart.emit('focusout', form.input);
        assert.equal(String(form.input.value), '3');
    }
    assert.equal(cart.calls.length, 0);
    assert.equal(String(cart.badge.textContent), '3');
    assert.ok(idle(cart));
});

test('un rechazo de stock restaura la cantidad confirmada sin repetir la escritura', { timeout: 3000 }, async t => {
    const form = addForm({ quantity: '2' });
    const cart = loadCart(t, (_number, request) => request.method === 'POST'
        ? response({ errors: { quantity: ['No hay suficientes existencias.'] } }, 422)
        : response({ lines: [{ id: 12, quantity: 2, max_quantity: 2 }], unitCount: 2 }), { forms: [form] });
    cart.change(form, '3');
    await waitFor(() => cart.calls.length >= 1);
    await pause(100);
    assert.equal(String(form.input.value), '2');
    assert.match(form.feedback.textContent, /existencias|disponib|cantidad/i);
    assert.equal(cart.calls.filter(call => call.method === 'POST').length, 1);
    assert.equal(String(cart.badge.textContent), '2');
    assert.ok(idle(cart));
});

test('una respuesta perdida consulta el estado y no repite un agregado automáticamente', { timeout: 3000 }, async t => {
    const form = addForm();
    const cart = loadCart(t, (_number, request) => {
        if (request.method === 'POST') throw new Error('Conexión perdida después de guardar.');
        return response({ lines: [{ id: 12, quantity: 3, max_quantity: 8 }], unitCount: 3 });
    }, { forms: [form] });
    cart.change(form, '3');
    await waitFor(() => cart.calls.length === 2 && idle(cart));
    await pause(380);
    assert.deepEqual(cart.calls.map(call => call.method), ['POST', 'GET']);
    assert.equal(String(cart.badge.textContent), '3');
    assert.equal(String(form.input.value), '3');
});

test('si falla también la recuperación se bloquea el carrito hasta revisar el estado', { timeout: 3000 }, async t => {
    const form = addForm();
    const cart = loadCart(t, () => { throw new Error('Sin conexión'); }, { forms: [form] });
    cart.change(form, '3');
    await waitFor(() => cart.calls.length === 2);
    await pause(380);
    assert.equal(cart.floating.getAttribute('aria-disabled'), 'true');
    assert.equal(cart.retry.hidden, false);
    assert.equal(cart.calls.filter(call => call.method === 'POST').length, 1);
});

for (const status of [401, 419]) {
    test(`una sesión vencida (${status}) muestra el error sin repetir la escritura`, { timeout: 3000 }, async t => {
        const form = addForm({ quantity: '2' });
        const cart = loadCart(t, () => response({ message: 'Tu sesión ha terminado.' }, status), { forms: [form] });
        cart.change(form, '3');
        await waitFor(() => cart.calls.length === 1);
        await pause(380);
        assert.equal(cart.calls.length, 1);
        assert.equal(String(form.input.value), '2');
        assert.equal(String(cart.badge.textContent), '2');
        assert.match(cart.message.textContent, /sesión|seguridad/i);
    });
}

for (const persisted of [true, false]) {
    test(`volver al catálogo recupera el total guardado con pageshow.persisted=${persisted}`, async t => {
        const form = addForm({ quantity: '3', confirmed: '0' });
        const cart = loadCart(t, () => response({ lines: [{ id: 12, quantity: 5, max_quantity: 8 }], unitCount: 5 }), { forms: [form] });
        cart.emit('pageshow', null, { persisted });
        await waitFor(() => cart.calls.length === 1 && idle(cart));
        assert.equal(String(form.input.value), '5');
        assert.equal(form.dataset.cartConfirmedQuantity, '5');
        assert.equal(String(cart.badge.textContent), '5');
        assert.deepEqual(cart.calls, [{ url: '/carrito/estado', method: 'GET' }]);
    });
}

test('salir de un campo vacío durante el primer agregado conserva lo enviado y no inventa una eliminación', { timeout: 4000 }, async t => {
    let finishRequest;
    const request = new Promise(resolve => { finishRequest = resolve; });
    const form = addForm();
    const cart = loadCart(t, () => request, { forms: [form] });
    cart.change(form, '3');
    await waitFor(() => cart.calls.length === 1);

    cart.change(form, '');
    cart.emit('focusout', form.input);
    assert.equal(String(form.input.value), '3', 'Mientras se guarda, salir de un campo inválido debe recuperar la cantidad enviada.');
    finishRequest(response({ lines: [{ id: 12, quantity: 3, max_quantity: 8 }], unitCount: 3 }));
    await waitFor(() => idle(cart));
    await pause(380);

    assert.equal(cart.calls.length, 1, 'La restauración del campo no es una nueva intención de poner cero.');
    assert.deepEqual(cart.bodies.map(body => body.get('quantity')), ['3']);
    assert.equal(form.dataset.cartConfirmedQuantity, '3');
    assert.equal(String(form.input.value), '3');
    assert.equal(String(cart.badge.textContent), '3');
});

test('el rechazo del agregado tras salir de un campo vacío restaura cero sin reintentar el agregado', { timeout: 4000 }, async t => {
    let finishRequest;
    const request = new Promise(resolve => { finishRequest = resolve; });
    const form = addForm();
    const cart = loadCart(t, number => number === 1 ? request : response(), { forms: [form] });
    cart.change(form, '3');
    await waitFor(() => cart.calls.length === 1);
    cart.change(form, '');
    cart.emit('focusout', form.input);
    assert.equal(String(form.input.value), '3');

    finishRequest(response({ errors: { quantity: ['No hay suficientes existencias.'] } }, 422));
    await waitFor(() => cart.calls.length === 2 && idle(cart));
    await pause(380);

    assert.deepEqual(cart.calls.map(call => call.method), ['POST', 'GET']);
    assert.deepEqual(cart.bodies.filter(Boolean).map(body => body.get('quantity')), ['3']);
    assert.equal(form.dataset.cartConfirmedQuantity, '0');
    assert.equal(String(form.input.value), '0');
    assert.equal(String(cart.badge.textContent), '0');
    assert.match(form.feedback.textContent, /existencias|disponib|cantidad/i);
});

test('un cambio de stock a cero cancela un borrador imposible y mantiene disponible retirar el producto', { timeout: 4000 }, async t => {
    let finishFirst;
    const firstRequest = new Promise(resolve => { finishFirst = resolve; });
    const unavailable = addForm({ id: '12', quantity: '3' });
    const other = addForm({ id: '13' });
    const cart = loadCart(t, number => number === 1 ? firstRequest
        : response({ lines: [{ id: 13, quantity: 1, max_quantity: 8 }], unitCount: 1 }), { forms: [unavailable, other] });

    cart.change(other, '1');
    await waitFor(() => cart.calls.length === 1);
    cart.change(unavailable, '5');
    finishFirst(response({ lines: [
        { id: 12, quantity: 3, max_quantity: 0 },
        { id: 13, quantity: 1, max_quantity: 8 },
    ], unitCount: 4 }));
    await waitFor(() => idle(cart));
    await pause(380);

    assert.equal(cart.calls.length, 1, 'El borrador que supera las nuevas existencias no debe producir peticiones repetidas.');
    assert.equal(String(unavailable.input.value), '3');
    assert.equal(Number(unavailable.input.max), 0);
    assert.equal(unavailable.input.disabled, false, 'El artículo sin existencias todavía debe poder ponerse a cero.');
    assert.match(unavailable.feedback.textContent, /existencias|disponib/i);
    assert.equal(String(cart.badge.textContent), '4');

    cart.change(unavailable, '0');
    await waitFor(() => cart.calls.length === 2 && idle(cart));
    assert.equal(cart.calls[1].url, '/carrito/agregar/12');
    assert.equal(cart.bodies[1].get('quantity'), '0');
    assert.equal(String(unavailable.input.value), '0');
    assert.equal(String(cart.badge.textContent), '1');
});

test('una cantidad superior al stock muestra el error inmediatamente sin bloquear el carrito ni enviar cambios', { timeout: 3000 }, async t => {
    const form = addForm({ quantity: '2', stock: '5' });
    const cart = loadCart(t, memoryServer([['12', 2]]), { forms: [form] });

    cart.change(form, '99');

    assert.equal(form.input.value, '99', 'El usuario debe poder corregir lo escrito sin perder el foco.');
    assert.equal(form.input.getAttribute('aria-invalid'), 'true');
    assert.equal(form.feedback.classList.contains('is-error'), true);
    assert.match(form.feedback.textContent, /5/);
    assert.ok(idle(cart), 'Un borrador inválido no es un guardado pendiente.');
    assert.doesNotMatch(cart.floatingStatus.textContent, /guardando/i);
    assert.equal(cart.emit('click', cart.floating).defaultPrevented, false);
    await pause(380);
    assert.equal(cart.calls.length, 0);
    assert.equal(String(cart.badge.textContent), '2');
});

test('corregir una cantidad inválida limpia el error y guarda el nuevo total sin salir del campo', { timeout: 3000 }, async t => {
    const form = addForm({ quantity: '1', stock: '5' });
    const cart = loadCart(t, memoryServer([['12', 1]]), { forms: [form] });
    cart.change(form, '99');
    assert.equal(form.input.getAttribute('aria-invalid'), 'true');

    cart.change(form, '2');
    assert.equal(form.input.getAttribute('aria-invalid'), null);
    assert.equal(form.feedback.classList.contains('is-error'), false);
    assert.equal(cart.floating.getAttribute('aria-disabled'), 'true', 'El cambio válido sí debe esperar a guardarse.');
    await waitFor(() => String(cart.badge.textContent) === '2' && idle(cart));
    assert.deepEqual(cart.bodies.map(body => body.get('quantity')), ['2']);
    assert.equal(form.input.value, '2');
});

test('un borrador inválido durante un guardado deja libre el carrito al terminar la petición real', { timeout: 4000 }, async t => {
    let finishRequest;
    const request = new Promise(resolve => { finishRequest = resolve; });
    const form = addForm({ stock: '5' });
    const cart = loadCart(t, () => request, { forms: [form] });
    cart.change(form, '3');
    await waitFor(() => cart.calls.length === 1);
    cart.change(form, '99');
    assert.equal(form.input.getAttribute('aria-invalid'), 'true');
    assert.match(form.feedback.textContent, /5/);
    assert.equal(cart.floating.getAttribute('aria-disabled'), 'true', 'La petición en curso todavía debe estar protegida.');

    finishRequest(response({ lines: [{ id: 12, quantity: 3, max_quantity: 5 }], unitCount: 3 }));
    await waitFor(() => idle(cart));
    await pause(380);
    assert.equal(cart.calls.length, 1);
    assert.equal(String(cart.badge.textContent), '3');
    assert.equal(form.input.value, '99');
    assert.equal(form.input.getAttribute('aria-invalid'), 'true');
    assert.doesNotMatch(cart.floatingStatus.textContent, /guardando/i);
});

test('un producto inválido no impide guardar otro producto ni sobrescribe el borrador local', { timeout: 3000 }, async t => {
    const invalid = addForm({ id: '12', quantity: '2', stock: '5' });
    const other = addForm({ id: '13' });
    const cart = loadCart(t, () => response({ lines: [
        { id: 12, quantity: 2, max_quantity: 5 },
        { id: 13, quantity: 3, max_quantity: 8 },
    ], unitCount: 5 }), { forms: [invalid, other] });
    cart.change(invalid, '99');
    cart.change(other, '3');
    await waitFor(() => String(cart.badge.textContent) === '5' && idle(cart));
    assert.equal(cart.calls.length, 1);
    assert.equal(cart.calls[0].url, '/carrito/agregar/13');
    assert.equal(invalid.input.value, '99');
    assert.equal(invalid.input.getAttribute('aria-invalid'), 'true');
    assert.match(invalid.feedback.textContent, /5/);
});

test('el mensaje de un borrador inválido se actualiza con nuevas existencias sin esperar a perder el foco', { timeout: 3000 }, async t => {
    const form = addForm({ quantity: '2', stock: '8' });
    const cart = loadCart(t, () => response({ lines: [{ id: 12, quantity: 2, max_quantity: 3 }], unitCount: 2 }), { forms: [form] });
    cart.change(form, '99');
    assert.match(form.feedback.textContent, /8/);
    cart.emitStorage();
    await waitFor(() => cart.calls.length === 1 && idle(cart));
    assert.equal(form.input.value, '99');
    assert.match(form.feedback.textContent, /3/);
    assert.equal(form.input.getAttribute('aria-invalid'), 'true');
    assert.ok(cart.calls.every(call => call.method === 'GET'));
});

test('en el carrito una cantidad inválida muestra el error inmediatamente y conserva importes y navegación', { timeout: 4000 }, async t => {
    const row = cartRow({ id: '41', quantity: '2', stock: '5' });
    const cart = loadCart(t, memoryServer([['41', 2]]), { rows: [row] });
    cart.changeRow(row, '99');

    assert.equal(row.form.error.hidden, false);
    assert.match(row.form.error.textContent, /5/);
    assert.equal(row.form.input.getAttribute('aria-invalid'), 'true');
    assert.ok(idle(cart));
    assert.equal(cart.checkout.getAttribute('aria-disabled'), 'false');
    assert.doesNotMatch(cart.syncStatus.textContent, /guardando/i);
    await pause(380);
    assert.equal(cart.calls.length, 0);
    assert.equal(row.price.textContent, '$2.00');
    assert.equal(String(cart.badge.textContent), '2');

    cart.changeRow(row, '4');
    assert.equal(row.form.error.hidden, true);
    assert.equal(row.form.input.getAttribute('aria-invalid'), null);
    await waitFor(() => String(cart.badge.textContent) === '4' && idle(cart));
    assert.deepEqual(cart.bodies.map(body => body.get('quantity')), ['4']);
    assert.equal(row.price.textContent, '$4.00');
});

test('el carrito conserva el borrador inválido y actualiza su error cuando cambian las existencias', { timeout: 3000 }, async t => {
    const row = cartRow({ id: '41', quantity: '2', stock: '8' });
    const cart = loadCart(t, () => response({ lines: [
        { id: 41, quantity: 2, max_quantity: 3, line_cents: 200, available: true },
    ], unitCount: 2 }), { rows: [row] });
    cart.changeRow(row, '99');
    assert.match(row.form.error.textContent, /8/);
    cart.emitStorage();
    await waitFor(() => cart.calls.length === 1 && idle(cart));

    assert.equal(row.form.input.value, '99');
    assert.equal(row.form.input.getAttribute('aria-invalid'), 'true');
    assert.equal(row.form.error.hidden, false);
    assert.match(row.form.error.textContent, /3/);
    assert.equal(row.price.textContent, '$2.00');
    assert.equal(cart.checkout.getAttribute('aria-disabled'), 'false');
    assert.ok(cart.calls.every(call => call.method === 'GET'));
});

test('salir de una cantidad inválida mientras se actualiza el carrito conserva la cantidad enviada', { timeout: 4000 }, async t => {
    let finishRequest;
    const request = new Promise(resolve => { finishRequest = resolve; });
    const row = cartRow({ id: '41', quantity: '2', stock: '5' });
    const cart = loadCart(t, () => request, { rows: [row] });
    cart.changeRow(row, '3');
    await waitFor(() => cart.calls.length === 1);
    cart.changeRow(row, '99');
    assert.equal(row.form.input.getAttribute('aria-invalid'), 'true');
    cart.emit('focusout', row.form.input);
    assert.equal(row.form.input.value, '3');

    finishRequest(response({ lines: [{ id: 41, quantity: 3, max_quantity: 5, line_cents: 300, available: true }], unitCount: 3 }));
    await waitFor(() => idle(cart));
    await pause(380);
    assert.equal(cart.calls.length, 1, 'La restauración no debe deshacer ni repetir una petición que estaba en curso.');
    assert.equal(row.form.input.value, '3');
    assert.equal(String(cart.badge.textContent), '3');
});
