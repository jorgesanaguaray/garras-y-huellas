(() => {
    'use strict';

    document.querySelectorAll('[data-print-order]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });

    const form = document.getElementById('checkout-form');
    const quoteData = document.getElementById('checkout-quotes');
    const method = document.getElementById('shipping-method');
    if (!form || !quoteData || !method) return;

    const quotes = JSON.parse(quoteData.textContent);
    const money = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });
    const formatMoney = (cents) => money.format(cents / 100);
    const fingerprint = document.getElementById('quote-fingerprint');
    const addressFields = document.getElementById('delivery-address-fields');
    const pickup = document.getElementById('pickup-instructions');
    const estimate = document.getElementById('delivery-estimate');
    const submit = form.querySelector('[type="submit"], .checkout-submit');
    let submitting = false;

    const update = () => {
        const quote = quotes[method.value];
        if (!quote) {
            if (submit) submit.disabled = true;
            return;
        }
        fingerprint.value = quote.fingerprint;
        document.querySelectorAll('[data-checkout-total]').forEach((element) => {
            element.textContent = formatMoney(quote.total_cents);
        });
        document.querySelectorAll('[data-shipping-label]').forEach((element) => {
            element.textContent = quote.shipping_label;
        });
        document.querySelectorAll('[data-shipping-price]').forEach((element) => {
            element.textContent = quote.shipping_cents === 0 ? 'Gratis' : formatMoney(quote.shipping_cents);
        });
        const isPickup = method.value === 'pickup';
        addressFields.hidden = isPickup;
        pickup.hidden = !isPickup;
        addressFields.querySelectorAll('[data-delivery-required]').forEach((input) => {
            input.required = !isPickup;
            input.disabled = isPickup;
        });
        estimate.textContent = quote.delivery_estimate;
        document.querySelectorAll('[data-free-shipping-note]').forEach((element) => {
            const remaining = quote.free_shipping_remaining_cents;
            element.hidden = !quote.free_shipping_applied && !(remaining > 0);
            element.textContent = quote.free_shipping_applied
                ? 'Envío gratis aplicado a tu pedido.'
                : (remaining > 0 ? `Te faltan ${formatMoney(remaining)} en productos sin IVA para el envío gratis.` : '');
        });
        if (submit && !submitting) submit.disabled = false;
    };

    method.addEventListener('change', update);
    form.addEventListener('submit', (event) => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        if (submit) {
            submit.disabled = true;
            submit.setAttribute('aria-busy', 'true');
        }
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        if (submit) submit.removeAttribute('aria-busy');
        update();
    });
    update();
})();
