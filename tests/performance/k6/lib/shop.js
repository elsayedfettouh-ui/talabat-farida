// One buyer's steps. Reading only, except the session cart when CART=1: it lives in the visitor's own session row,
// which the store deletes by itself after two hours. No sign-in, no checkout, no order, no message, no deletion.
import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Rate, Trend } from 'k6/metrics';
import { BASE, auth } from './env.js';

export const serverTime = new Trend('server_time', true); // time inside the hosting, when its CDN tells
export const outside = new Trend('outside_server', true); // the rest of the wait: network, CDN or this machine
export const failed = new Rate('failed_steps');
export const pages = new Counter('pages');
export const cartAdds = new Counter('cart_adds');

const ERROR_TEXT = 'حدث خطأ لدينا';
const THINK = Number(__ENV.THINK || 1); // 1 = real pauses; smaller only for trying the script locally

/** 5 to 15 seconds, 10 on average: reading a page. */
export const think = () => sleep((5 + Math.random() * 10) * THINK);

export const any = (list) => list[Math.floor(Math.random() * list.length)];

function measure(res, step, ok) {
    const inside = Number.parseFloat(res.headers['X-Hcdn-Upstream-Rt'] || '');
    if (inside > 0) {
        serverTime.add(inside * 1000, { step });
        outside.add(Math.max(0, res.timings.waiting - inside * 1000), { step });
    }
    failed.add(!ok, { step });

    return ok;
}

export function open(path, step) {
    const res = http.get(BASE + path, { headers: { ...auth(), 'Accept-Language': 'ar', 'Accept-Encoding': 'gzip, br' }, tags: { step, kind: 'page', name: step }, timeout: '20s' });
    const body = typeof res.body === 'string' ? res.body : '';
    const ok = check(res, {
        'page opens': (r) => r.status === 200,
        'no error page': () => !body.includes(ERROR_TEXT),
        'stays on the tested site': (r) => r.url.startsWith(BASE),
    }, { step });
    pages.add(1, { step });
    measure(res, step, ok);

    return ok ? body : null;
}

const unescape = (text) => text.replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');

/** Presses "add to cart" the way the page does. Quietly skips a product that is out of stock or has choices only. */
export function addToCart(html) {
    const uri = (html.match(/data-update-uri="([^"]+)"/) || [])[1];
    const token = (html.match(/data-csrf="([^"]+)"/) || [])[1];
    const snapshot = [...html.matchAll(/wire:snapshot="([^"]+)"/g)].map((m) => unescape(m[1])).find((s) => s.includes('"name":"add-to-cart"') && s.includes('"stepper":true'));
    if (!uri || !token || !snapshot || !uri.startsWith(BASE)) return;

    const res = http.post(uri, JSON.stringify({ _token: token, components: [{ snapshot, updates: {}, calls: [{ method: 'add', params: [1], metadata: {} }] }] }), {
        headers: { ...auth(), 'Content-Type': 'application/json', 'X-Livewire': '1' }, tags: { step: 'cart-add', kind: 'action', name: 'cart-add' }, timeout: '20s',
    });
    const ok = check(res, { 'item reaches the cart': (r) => r.status === 200 && r.body.includes('cart-updated') }, { step: 'cart-add' });
    cartAdds.add(1);
    measure(res, 'cart-add', ok);
}
