// Traffic measurement (docs/15-pre-launch.md, part 22; D-401 to D-404). Meta Pixel and Google Analytics 4
// load only after the buyer says yes on the consent bar, and never before. The page gives the ids and its
// events in #tf-tracking; "add to cart" comes as a "track" browser event from Livewire. No event carries the
// buyer's name, phone, email or address, or a merchant's name, and Meta's advanced matching stays off.
const source = document.getElementById('tf-tracking');
const config = (() => {
    try {
        return source ? JSON.parse(source.textContent) : null;
    } catch {
        return null;
    }
})();

if (config) {
    const COOKIE = 'tf_consent';
    const DAYS = 180;
    const bar = document.getElementById('consent');
    let loaded = false;

    const remember = (value) => {
        const secure = location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `${COOKIE}=${value}; max-age=${DAYS * 86400}; path=/; SameSite=Lax${secure}`;
    };

    // The WhatsApp button and the footer's last link stay above the bar while it shows (part 22.3).
    const fit = () => document.documentElement.style.setProperty('--consent-h', `${bar.offsetHeight}px`);
    const showBar = (open) => {
        bar.hidden = !open;
        document.body.classList.toggle('consent-open', open);
        if (open) fit();
    };

    const number = (value) => Number(value ?? 0);

    const send = (event) => {
        if (!loaded || !event?.name) return;
        const items = event.items ?? [];
        const value = number(event.value);
        const currency = config.currency;
        if (config.meta && window.fbq) {
            const data = {
                value,
                currency,
                content_type: 'product',
                content_ids: items.map((i) => i.id),
                contents: items.map((i) => ({ id: i.id, quantity: i.qty, item_price: number(i.price) })),
            };
            const count = items.reduce((n, i) => n + i.qty, 0);
            if (event.name === 'view_item') window.fbq('track', 'ViewContent', { ...data, content_name: items[0]?.name });
            if (event.name === 'add_to_cart') window.fbq('track', 'AddToCart', { ...data, content_name: items[0]?.name });
            if (event.name === 'begin_checkout') window.fbq('track', 'InitiateCheckout', { ...data, num_items: count });
            // The order number as the event id, so Meta counts a purchase once.
            if (event.name === 'purchase') window.fbq('track', 'Purchase', { ...data, num_items: count }, { eventID: event.id });
        }
        if (config.ga && window.gtag) {
            const data = {
                currency,
                value,
                items: items.map((i) => ({ item_id: i.id, item_name: i.name, price: number(i.price), quantity: i.qty })),
            };
            if (event.name === 'purchase') Object.assign(data, { transaction_id: event.id, shipping: number(event.shipping) });
            window.gtag('event', event.name, data);
        }
    };

    const load = () => {
        if (loaded) return;
        loaded = true;
        if (config.meta) {
            // Meta's own loader: a queue now, the library when it arrives.
            const fbq = function (...args) {
                fbq.callMethod ? fbq.callMethod(...args) : fbq.queue.push(args);
            };
            Object.assign(fbq, { push: fbq, loaded: true, version: '2.0', queue: [] });
            window.fbq = window._fbq = fbq;
            const script = document.createElement('script');
            script.async = true;
            script.src = 'https://connect.facebook.net/en_US/fbevents.js';
            document.head.append(script);
            // No automatic events and no automatic matching: Meta reads nothing from the page's form fields.
            window.fbq('set', 'autoConfig', false, config.meta);
            window.fbq('init', config.meta);
            window.fbq('track', 'PageView');
        }
        if (config.ga) {
            const script = document.createElement('script');
            script.async = true;
            script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(config.ga)}`;
            document.head.append(script);
            window.dataLayer = window.dataLayer || [];
            window.gtag = function () {
                window.dataLayer.push(arguments);
            };
            window.gtag('js', new Date());
            window.gtag('config', config.ga);
        }
        (config.events ?? []).forEach(send);
    };

    // A "no" after a "yes": the tools' own cookies go, on this host and its parent domains.
    const forget = () => {
        const names = document.cookie.split('; ').map((c) => c.split('=')[0])
            .filter((n) => ['_fbp', '_fbc', '_ga', '_gid'].includes(n) || n.startsWith('_ga_'));
        const parts = location.hostname.split('.');
        const domains = ['', ...parts.map((_, i) => '.' + parts.slice(i).join('.'))];
        names.forEach((name) => domains.forEach((d) => {
            document.cookie = `${name}=; max-age=0; path=/${d ? '; domain=' + d : ''}`;
        }));
    };

    document.addEventListener('click', (event) => {
        const choice = event.target.closest('[data-consent]');
        if (choice) {
            remember(choice.dataset.consent);
            showBar(false);
            choice.dataset.consent === 'yes' ? load() : forget();
            return;
        }
        if (event.target.closest('[data-consent-open]')) {
            showBar(true);
            bar.querySelector('[data-consent="yes"]')?.focus();
        }
    });
    window.addEventListener('track', (event) => send(event.detail));
    window.addEventListener('resize', () => !bar.hidden && fit());

    showBar(!bar.hidden);
    if (document.cookie.split('; ').includes(`${COOKIE}=yes`)) load();
}
