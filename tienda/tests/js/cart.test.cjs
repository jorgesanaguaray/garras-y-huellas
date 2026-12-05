const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const cartScript = fs.readFileSync(process.env.CART_SCRIPT_PATH || path.resolve(__dirname, '../../public/js/cart.js'), 'utf8');
const pause = milliseconds => new Promise(resolve => setTimeout(resolve, milliseconds));

function response() {
    return {
        ok: true,
        status: 200,
        redirected: false,
        headers: { get: name => name === 'content-type' ? 'application/json' : null },
        json: async () => ({ lines: [], unitCount: 0 }),
    };
}

function loadCart(t, fetchResult = async () => response()) {
    const handlers = new Map();
    const timers = new Set();
    const calls = [];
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
        return fetchResult(calls.length);
    };
    const addEventListener = (type, handler) => {
        if (!handlers.has(type)) handlers.set(type, []);
        handlers.get(type).push(handler);
    };
    const FormData = class {};
    const sandbox = {
        document: {
            querySelector: selector => selector === '[data-cart-notice]' ? notice : null,
            querySelectorAll: () => [],
            addEventListener,
        },
        window: { fetch, FormData, addEventListener },
        fetch,
        FormData,
        AbortController,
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
        emitStorage(key = 'shop-cart-updated') {
            for (const handler of handlers.get('storage') || []) handler({ key });
        },
    };
}

async function waitFor(check) {
    for (let attempt = 0; attempt < 100; attempt += 1) {
        if (check()) return;
        await pause(2);
    }
    assert.fail('No comenzó la consulta de reconciliación del carrito.');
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
