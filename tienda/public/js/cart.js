(() => {
    'use strict';

    const notice = document.querySelector('[data-cart-notice]');
    if (!notice || !window.fetch || !window.FormData) return;

    const rowStates = new Map();
    const selectionStates = new Map();
    const currency = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });
    let queue = Promise.resolve();
    let pending = 0;
    let noticeTimer;
    let requestVersion = 0;
    let appliedVersion = 0;
    let reconcileQueued = false;
    let reconcileNeeded = false;
    let reconcileScheduled = false;
    let unsynchronized = false;

    function notify(message, error = false) {
        clearTimeout(noticeTimer);
        notice.querySelector('[data-cart-notice-message]').textContent = message;
        notice.classList.toggle('is-error', error);
        notice.hidden = false;
        notice.querySelector('[data-cart-retry]').hidden = !unsynchronized;
        if (!unsynchronized) noticeTimer = setTimeout(() => { notice.hidden = true; }, error ? 10000 : 5000);
    }

    function row(id) {
        return document.querySelector(`[data-cart-row="${id}"]`);
    }

    function stateFor(input) {
        const id = input.form.dataset.productId;
        if (!rowStates.has(id)) {
            rowStates.set(id, { id, confirmed: Number(input.value), revision: 0, dirty: false, queued: false, removing: false, timer: null, inFlightQuantity: null, restorePending: false });
        }
        return rowStates.get(id);
    }

    function initialiseRows() {
        document.querySelectorAll('[data-cart-quantity]').forEach(stateFor);
        document.querySelectorAll('.quantity-picker input').forEach(updateStepper);
        document.querySelectorAll('[data-cart-add]').forEach(updateAddControls);
    }

    function selectionState(form) {
        if (!selectionStates.has(form)) {
            selectionStates.set(form, { confirmed: Number(form.dataset.cartConfirmedQuantity || 0), revision: 0, dirty: false, timer: null, queued: false, inFlightQuantity: null, restorePending: false });
        }
        return selectionStates.get(form);
    }

    function updateAddControls(form) {
        const input = form.querySelector('input[name="quantity"]');
        if (!input) return;
        const state = selectionState(form);
        const saving = state.queued;
        const button = form.querySelector('button[type="submit"]');
        if (button) button.disabled = saving || input.disabled || Number(input.value) === 0 || Boolean(quantityError(input));
        const label = form.querySelector('[data-cart-button-label]');
        if (label) label.textContent = saving ? 'Guardando…' : input.disabled ? 'Sin existencias' : state.confirmed > 0 ? 'Actualizar carrito' : 'Agregar al carrito';
        updateStepper(input);
    }

    function selectionFeedback(form, message, error = false) {
        const output = form.querySelector('[data-cart-feedback]');
        if (output) {
            output.textContent = message;
            output.classList.toggle('is-error', error);
        }
        const input = form.querySelector('input[name="quantity"]');
        if (input) {
            if (error) input.setAttribute('aria-invalid', 'true');
            else input.removeAttribute('aria-invalid');
            input.closest('.quantity-picker')?.classList?.toggle('is-invalid', error);
        }
    }

    function selectionPending() {
        return [...selectionStates.values()].some(state => state.timer !== null || state.queued);
    }

    function cartRowsPending() {
        return [...rowStates.values()].some(state => state.timer !== null || state.queued || state.removing);
    }

    function scheduleSelection(form, delay = 300) {
        const state = selectionState(form);
        const input = form.querySelector('input[name="quantity"]');
        clearTimeout(state.timer);
        state.timer = null;
        if (!input || input.disabled || !state.dirty || state.queued || unsynchronized || quantityError(input)) return;
        state.timer = setTimeout(() => {
            state.timer = null;
            saveSelection(form);
            updateBusy();
        }, delay);
    }

    function selectionChanged(form, commit = false) {
        const state = selectionState(form);
        const input = form.querySelector('input[name="quantity"]');
        state.revision += 1;
        clearTimeout(state.timer);
        state.timer = null;
        const error = quantityError(input);
        state.restorePending = false;
        if (error) {
            if (commit) {
                input.value = String(state.inFlightQuantity ?? state.confirmed);
                state.restorePending = state.inFlightQuantity !== null;
                state.dirty = false;
            } else state.dirty = input.value !== String(state.confirmed);
            selectionFeedback(form, error, true);
        } else {
            state.dirty = input.value !== String(state.confirmed);
            selectionFeedback(form, state.dirty ? 'Pendiente de guardar…' : state.confirmed > 0
                ? `${state.confirmed} ${state.confirmed === 1 ? 'unidad en tu carrito' : 'unidades en tu carrito'}` : 'Cambia la cantidad para agregarlo.');
            if (!error) scheduleSelection(form);
        }
        updateAddControls(form);
        updateBusy();
    }

    function syncSelections(data, context) {
        const lines = new Map(data.lines.map(line => [String(line.id), line]));
        document.querySelectorAll('[data-cart-add]').forEach(form => {
            const input = form.querySelector('input[name="quantity"]');
            if (!input) return;
            const state = selectionState(form);
            const line = lines.get(form.dataset.productId);
            state.confirmed = Number(line?.quantity || 0);
            form.dataset.cartConfirmedQuantity = String(state.confirmed);
            const previousMaximum = Number(input.max);
            const previouslyInvalid = Boolean(quantityError(input));
            if (line) {
                input.max = Number(line.max_quantity);
                // An unavailable item already in the cart can still be set to zero.
                input.disabled = false;
            }
            const mayReplaceValue = context.resetEdits || (context.selectionForm === form
                ? state.revision === context.selectionRevision || state.restorePending : !state.dirty && !state.queued);
            if (mayReplaceValue) input.value = String(state.confirmed);
            state.dirty = input.value !== String(state.confirmed);
            if (line && Number(input.max) < previousMaximum && state.dirty && input.value !== '' && quantityError(input) && !previouslyInvalid) {
                input.value = String(state.inFlightQuantity ?? state.confirmed);
                state.dirty = false;
                state.restorePending = state.inFlightQuantity !== null;
                clearTimeout(state.timer);
                state.timer = null;
                selectionFeedback(form, 'Las existencias cambiaron. Revisa la disponibilidad o elige 0 para retirar el producto.', true);
            } else if (state.dirty && quantityError(input)) {
                selectionFeedback(form, quantityError(input), true);
            }
            updateAddControls(form);
        });
    }

    function updateStepper(input) {
        const picker = input.closest('.quantity-picker');
        if (!picker) return;
        const value = Number(input.value);
        picker.querySelectorAll('[data-quantity-step]').forEach(button => {
            button.disabled = input.disabled || (Number(button.dataset.quantityStep) < 0 ? value <= Number(input.min || 1) : value >= Number(input.max || 999));
        });
    }

    function quantityError(input) {
        const minimum = Number(input.min || 1);
        const maximum = Number(input.max || 999);
        const value = Number(input.value);
        if (!/^\d+$/.test(input.value) || !Number.isSafeInteger(value) || value < minimum || value > maximum) {
            return `Elige una cantidad entera entre ${minimum} y ${maximum}.`;
        }
        return '';
    }

    function fieldError(input, message) {
        const output = input.form.querySelector('[data-cart-field-error]');
        input.toggleAttribute('aria-invalid', Boolean(message));
        if (message) input.setAttribute('aria-invalid', 'true');
        input.closest('.quantity-picker')?.classList?.toggle('is-invalid', Boolean(message));
        if (output) {
            output.textContent = message;
            output.hidden = !message;
        }
    }

    function rowStatus(id, message) {
        const output = row(id)?.querySelector('[data-cart-row-status]');
        if (output) output.textContent = message;
    }

    function updateBusy() {
        const busy = unsynchronized || pending > 0 || selectionPending() || cartRowsPending();
        document.querySelectorAll('[data-cart-checkout], [data-cart-link]').forEach(link => {
            link.classList.toggle('is-disabled', busy);
            link.setAttribute('aria-disabled', String(busy));
            if (busy) link.setAttribute('tabindex', '-1');
            else link.removeAttribute('tabindex');
        });
        const status = document.querySelector('[data-cart-sync-status]');
        if (status) {
            status.textContent = unsynchronized
                ? 'No pudimos comprobar tu carrito. Pulsa «Revisar carrito» en el aviso o recarga la página antes de continuar.'
                : busy ? 'Guardando los cambios antes de continuar…' : '';
            status.classList.toggle('is-pending', busy);
        }
        notice.querySelector('[data-cart-retry]').disabled = pending > 0;
        const units = Number(document.querySelector('[data-cart-count]')?.textContent || 0);
        document.querySelectorAll('[data-cart-floating-status]').forEach(status => {
            status.textContent = unsynchronized ? 'Revisar conexión' : busy ? 'Guardando…' : `${units} ${units === 1 ? 'unidad' : 'unidades'}`;
        });
        if (!busy && reconcileNeeded && !reconcileQueued && !reconcileScheduled) {
            reconcileScheduled = true;
            setTimeout(() => {
                reconcileScheduled = false;
                if (reconcileNeeded && !reconcileQueued && !pending && !selectionPending()
                    && !cartRowsPending()) reconcile();
            }, 0);
        }
    }

    // All writes share one queue. A second click cannot overwrite an earlier session write.
    function enqueue(task) {
        pending += 1;
        updateBusy();
        const operation = queue.then(task);
        queue = operation.catch(() => {}).finally(() => {
            pending -= 1;
            updateBusy();
        });
        return operation;
    }

    async function request(url, body = null) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 20000);
        const version = ++requestVersion;
        try {
            const response = await fetch(url, {
                method: body ? 'POST' : 'GET',
                body,
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal,
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });
            if (response.status === 419) {
                throw Object.assign(new Error('Tu sesión de seguridad venció. Recarga la página antes de volver a intentarlo.'), { status: 419 });
            }
            const isJson = response.headers.get('content-type')?.includes('application/json');
            const data = isJson ? await response.json() : null;
            if (response.redirected || response.status === 401 || response.status === 403) {
                throw Object.assign(new Error(data?.message || 'Tu sesión ha terminado o no tiene acceso. Vuelve a iniciar sesión para continuar.'), { status: response.status === 403 ? 403 : 401 });
            }
            if (!response.ok) {
                const message = response.status === 422
                    ? (data?.errors?.quantity?.[0] || data?.message || 'Revisa la cantidad y la disponibilidad del producto.')
                    : response.status === 429
                        ? 'Has hecho varios cambios seguidos. Espera unos segundos y vuelve a intentarlo.'
                        : 'No pudimos guardar el cambio. Revisa tu carrito antes de intentarlo otra vez.';
                throw Object.assign(new Error(message), { status: response.status, errors: data?.errors, uncertain: response.status >= 500 });
            }
            if (!data || !Array.isArray(data.lines)) {
                throw Object.assign(new Error('No pudimos confirmar el cambio. Recarga la página para revisar tu carrito.'), { uncertain: true });
            }
            return { data, version };
        } catch (error) {
            if (error.status || error.uncertain) throw error;
            throw Object.assign(new Error('Se interrumpió la conexión. Revisaremos tu carrito; no repitas la acción hasta comprobarlo.'), { uncertain: true });
        } finally {
            clearTimeout(timeout);
        }
    }

    function applyPayload(result, context = {}) {
        if (result.version < appliedVersion) return;
        appliedVersion = result.version;
        const data = result.data;
        const count = Number(data.unitCount ?? data.count ?? 0);
        document.querySelectorAll('[data-cart-count]').forEach(badge => { badge.textContent = count; });
        document.querySelectorAll('[data-cart-link]').forEach(link => { link.setAttribute('aria-label', `Carrito, ${count} ${count === 1 ? 'unidad' : 'unidades'}`); });
        syncSelections(data, context);

        const content = document.querySelector('[data-cart-content]');
        if (!content) return;
        const ids = new Set(data.lines.map(line => String(line.id)));
        const hasUnknownRows = data.lines.some(line => !row(String(line.id)));
        // Normal quantity updates preserve the input node, focus and any newer typed value.
        if ((data.lines.length === 0 || (hasUnknownRows && !content.querySelector('.cart-items'))) && typeof data.cart_html === 'string') {
            content.innerHTML = data.cart_html;
            for (const [id, state] of rowStates) {
                clearTimeout(state.timer);
                rowStates.delete(id);
            }
            initialiseRows();
        } else {
            if (hasUnknownRows && typeof data.cart_html === 'string') {
                const template = document.createElement('template');
                template.innerHTML = data.cart_html;
                const list = content.querySelector('.cart-items');
                for (const line of data.lines) {
                    if (row(String(line.id))) continue;
                    const newRow = template.content.querySelector(`[data-cart-row="${line.id}"]`);
                    if (newRow) list.insertBefore(newRow, list.querySelector('.cart-help'));
                }
                initialiseRows();
            }
            content.querySelectorAll('[data-cart-row]').forEach(element => {
                if (!ids.has(element.dataset.cartRow)) {
                    const state = rowStates.get(element.dataset.cartRow);
                    if (state) clearTimeout(state.timer);
                    rowStates.delete(element.dataset.cartRow);
                    element.remove();
                }
            });
            for (const line of data.lines) {
                const id = String(line.id);
                const element = row(id);
                const input = element?.querySelector('[data-cart-quantity]');
                if (!input) continue;
                const state = stateFor(input);
                const mayReplaceValue = context.resetEdits || (context.id === id
                    ? state.revision === context.revision || state.restorePending
                    : !state.dirty && !state.queued);
                state.confirmed = Number(line.quantity);
                input.max = Math.max(1, Number(line.max_quantity));
                input.disabled = state.removing;
                if (mayReplaceValue) {
                    input.value = line.quantity;
                    state.dirty = false;
                    fieldError(input, '');
                } else {
                    state.dirty = input.value !== String(state.confirmed);
                    if (quantityError(input)) fieldError(input, quantityError(input));
                }
                updateStepper(input);
                element.querySelector('[data-cart-line-price]').textContent = currency.format(line.line_cents / 100);
                element.querySelector('[data-cart-availability]').hidden = Boolean(line.available);
            }
            const summary = content.querySelector('[data-cart-summary]');
            if (summary && typeof data.summary_html === 'string') summary.outerHTML = data.summary_html;
        }
        updateBusy();
    }

    async function recoverState(context = {}) {
        try {
            const result = await request(notice.dataset.cartStateUrl);
            unsynchronized = false;
            applyPayload(result, context);
            return true;
        } catch {
            unsynchronized = true;
            updateBusy();
            return false;
        }
    }

    function announceChange() {
        try { localStorage.setItem('shop-cart-updated', String(Date.now())); } catch { /* Storage can be unavailable in private mode. */ }
    }

    function restoreQuantity(input, state, message, usePending = false) {
        input.value = String(usePending ? state.inFlightQuantity ?? state.confirmed : state.confirmed);
        state.restorePending = usePending && state.inFlightQuantity !== null;
        state.dirty = false;
        clearTimeout(state.timer);
        state.timer = null;
        fieldError(input, message);
        updateStepper(input);
        rowStatus(state.id, '');
        updateBusy();
    }

    function scheduleQuantity(input, delay = 300) {
        const state = stateFor(input);
        clearTimeout(state.timer);
        state.timer = null;
        if (state.removing || !state.dirty || quantityError(input)) return;
        state.timer = setTimeout(() => {
            state.timer = null;
            saveQuantity(input);
            updateBusy();
        }, delay);
    }

    function quantityChanged(input, commit = false) {
        const state = stateFor(input);
        state.revision += 1;
        state.restorePending = false;
        state.dirty = input.value !== String(state.confirmed);
        clearTimeout(state.timer);
        state.timer = null;
        const error = quantityError(input);
        if (error) {
            if (commit) restoreQuantity(input, state, error, true);
            else {
                fieldError(input, error);
                updateStepper(input);
                rowStatus(state.id, '');
                updateBusy();
            }
            return;
        }
        fieldError(input, '');
        updateStepper(input);
        rowStatus(state.id, state.dirty ? 'Pendiente de guardar…' : '');
        scheduleQuantity(input);
        updateBusy();
    }

    function saveQuantity(input) {
        const state = stateFor(input);
        if (unsynchronized || state.queued || state.removing || !state.dirty || !input.isConnected || quantityError(input)) return;
        state.queued = true;
        enqueue(async () => {
            let revision = null;
            let removalControls = [];
            try {
                if (unsynchronized || !input.isConnected || state.removing || quantityError(input)) return;
                const quantity = Number(input.value);
                if (quantity === state.confirmed) {
                    state.dirty = false;
                    return;
                }
                revision = state.revision;
                state.inFlightQuantity = quantity;
                const body = new FormData(input.form);
                body.set('quantity', quantity);
                if (quantity === 0) {
                    state.removing = true;
                    removalControls = [...row(state.id).querySelectorAll('input, button')].map(control => [control, control.disabled]);
                    removalControls.forEach(([control]) => { control.disabled = true; });
                }
                row(state.id)?.setAttribute('aria-busy', 'true');
                rowStatus(state.id, quantity === 0 ? 'Eliminando…' : 'Actualizando importes…');
                const result = await request(input.form.action, body);
                applyPayload(result, { id: state.id, revision });
                announceChange();
                if (state.revision === revision || state.restorePending) rowStatus(state.id, 'Guardado');
            } catch (error) {
                if (error.uncertain || error.status === 422 || error.status === 404) await recoverState({ id: state.id, revision });
                if (input.isConnected && (state.revision === revision || state.restorePending)) restoreQuantity(input, state, error.message);
                notify(error.message, true);
            } finally {
                state.queued = false;
                state.inFlightQuantity = null;
                state.restorePending = false;
                state.removing = false;
                removalControls.forEach(([control, disabled]) => { control.disabled = disabled; });
                if (input.isConnected) updateStepper(input);
                row(state.id)?.removeAttribute('aria-busy');
                if (revision !== null && state.revision !== revision && input.isConnected && state.dirty
                    && !quantityError(input) && !state.removing && !unsynchronized) scheduleQuantity(input, 0);
                updateBusy();
            }
        });
    }

    function saveSelection(form) {
        const state = selectionState(form);
        const input = form.querySelector('input[name="quantity"]');
        if (!input || !input.isConnected || input.disabled || unsynchronized || state.queued || !state.dirty || quantityError(input)) return;
        state.queued = true;
        enqueue(async () => {
            let selectionRevision = null;
            try {
                if (!input.isConnected || input.disabled || unsynchronized || quantityError(input)) return;
                const quantity = Number(input.value);
                if (quantity === state.confirmed) {
                    input.value = String(quantity);
                    state.dirty = false;
                    return;
                }
                selectionRevision = state.revision;
                state.inFlightQuantity = quantity;
                const body = new FormData(form);
                body.set('quantity', String(quantity));
                body.set('quantity_mode', 'total');
                form.dataset.cartPending = 'true';
                form.setAttribute('aria-busy', 'true');
                selectionFeedback(form, quantity === 0 ? 'Eliminando del carrito…' : 'Guardando cantidad…');
                updateAddControls(form);
                const result = await request(form.action, body);
                applyPayload(result, { selectionForm: form, selectionRevision });
                if (state.revision === selectionRevision || state.restorePending) {
                    selectionFeedback(form, state.confirmed === 0 ? 'Producto eliminado del carrito' : `${state.confirmed} ${state.confirmed === 1 ? 'unidad en tu carrito' : 'unidades en tu carrito'}`);
                }
                announceChange();
            } catch (error) {
                const recovered = (error.uncertain || error.status === 422 || error.status === 404)
                    && await recoverState({ selectionForm: form, selectionRevision });
                if (state.revision === selectionRevision || state.restorePending) {
                    input.value = String(state.confirmed);
                    state.dirty = false;
                }
                const message = recovered && error.uncertain ? 'Revisamos el carrito después del problema de conexión. Comprueba las cantidades guardadas.' : error.message;
                selectionFeedback(form, message, true);
                notify(message, true);
            } finally {
                state.queued = false;
                state.inFlightQuantity = null;
                state.restorePending = false;
                delete form.dataset.cartPending;
                form.removeAttribute('aria-busy');
                updateAddControls(form);
                // Save only a newer user edit; a failed request never retries itself.
                if (selectionRevision !== null && state.revision !== selectionRevision && state.dirty
                    && input.isConnected && !quantityError(input) && !unsynchronized) scheduleSelection(form, 0);
                updateBusy();
            }
        });
    }

    function removeProduct(form) {
        if (unsynchronized) { notify('Comprueba el carrito con «Revisar carrito» antes de eliminar productos.', true); return; }
        const input = row(form.dataset.productId)?.querySelector('[data-cart-quantity]');
        if (!input) return;
        const state = stateFor(input);
        if (state.removing) return;
        clearTimeout(state.timer);
        state.timer = null;
        state.removing = true;
        state.dirty = false;
        const body = new FormData(form);
        const controls = [...row(state.id).querySelectorAll('input, button')].map(control => [control, control.disabled]);
        controls.forEach(([control]) => { control.disabled = true; });
        row(state.id).setAttribute('aria-busy', 'true');
        rowStatus(state.id, 'Eliminando…');
        enqueue(async () => {
            try {
                if (unsynchronized) throw new Error('Comprueba el carrito con «Revisar carrito» antes de eliminar productos.');
                const result = await request(form.action, body);
                applyPayload(result);
                notify(result.data.message || 'Producto eliminado del carrito.');
                announceChange();
            } catch (error) {
                if (error.uncertain) await recoverState();
                notify(error.message, true);
            } finally {
                state.removing = false;
                controls.forEach(([control, disabled]) => { control.disabled = disabled; });
                if (input.isConnected) {
                    input.value = state.confirmed;
                    updateStepper(input);
                    rowStatus(state.id, '');
                }
                row(state.id)?.removeAttribute('aria-busy');
                updateBusy();
            }
        });
    }

    document.addEventListener('submit', event => {
        const form = event.target;
        if (form.matches('[data-cart-add]')) {
            event.preventDefault();
            selectionChanged(form, true);
            clearTimeout(selectionState(form).timer);
            selectionState(form).timer = null;
            saveSelection(form);
        }
        if (form.matches('[data-cart-update]')) {
            event.preventDefault();
            const input = form.querySelector('[data-cart-quantity]');
            quantityChanged(input, true);
            clearTimeout(stateFor(input).timer);
            stateFor(input).timer = null;
            saveQuantity(input);
        }
        if (form.matches('[data-cart-remove]')) { event.preventDefault(); removeProduct(form); }
    });

    document.addEventListener('input', event => {
        if (event.target.matches('[data-cart-quantity]')) quantityChanged(event.target);
        else if (event.target.matches('.quantity-picker input')) {
            const form = event.target.form;
            if (form?.matches('[data-cart-add]')) selectionChanged(form);
            else updateStepper(event.target);
        }
    });
    document.addEventListener('change', event => {
        if (event.target.matches('[data-cart-quantity]')) quantityChanged(event.target, true);
        else if (event.target.form?.matches('[data-cart-add]') && event.target.name === 'quantity') selectionChanged(event.target.form, true);
    });
    document.addEventListener('focusout', event => {
        if (event.target.matches('[data-cart-quantity]') && quantityError(event.target)) quantityChanged(event.target, true);
        else if (event.target.form?.matches('[data-cart-add]') && event.target.name === 'quantity' && quantityError(event.target)) selectionChanged(event.target.form, true);
    });
    document.addEventListener('click', event => {
        if (event.target.closest('[data-cart-notice-close]')) notice.hidden = true;
        if (event.target.closest('[data-cart-retry]')) { reconcile(true); return; }
        const checkout = event.target.closest('[data-cart-checkout]');
        const cartLink = event.target.closest('[data-cart-link]');
        if ((checkout || cartLink)?.getAttribute('aria-disabled') === 'true') {
            event.preventDefault();
            notify(unsynchronized
                ? 'Pulsa «Revisar carrito» para comprobar los cambios guardados antes de continuar.'
                : 'Estamos guardando tus productos y cantidades. Espera un momento y vuelve a pulsar para continuar.');
        }
        const button = event.target.closest('[data-quantity-step]');
        if (!button || button.disabled) return;
        const input = button.closest('.quantity-picker').querySelector('input');
        const current = Number(input.value);
        const minimum = Number(input.min || 0);
        const next = Math.max(minimum, Math.min(Number(input.max || 999), (Number.isFinite(current) ? current : minimum) + Number(button.dataset.quantityStep)));
        input.value = next;
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });

    function reconcile(force = false) {
        if (reconcileQueued) { reconcileNeeded = true; return; }
        if (pending || (!force && selectionPending()) || (!force && cartRowsPending())) {
            reconcileNeeded = true;
            return;
        }
        reconcileNeeded = false;
        reconcileQueued = true;
        enqueue(async () => {
            try {
                const recovered = await recoverState({ resetEdits: unsynchronized });
                if (!recovered) notify('No pudimos comprobar tu carrito. Revisa tu conexión y pulsa «Revisar carrito» para consultar los cambios guardados.', true);
                else if (force) { notify('Carrito revisado. Ya puedes continuar.'); announceChange(); }
            }
            finally { reconcileQueued = false; }
        });
    }
    // History may restore cached HTML and form values without using bfcache.
    // Refresh selectors on both kinds of return, including a normal catalog load.
    window.addEventListener('pageshow', event => {
        if (event.persisted || document.querySelector('[data-cart-add]')) reconcile();
    });
    window.addEventListener('storage', event => { if (event.key === 'shop-cart-updated') reconcile(); });
    initialiseRows();
    updateBusy();
})();
