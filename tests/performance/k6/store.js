// Load on the store by concurrent users. Read ../README.md first: which site, which limits, and when to stop.
//   BASE_URL=http://127.0.0.1:8130 USERS=5 k6 run k6/store.js
import http from 'k6/http';
import exec from 'k6/execution';
import { BASE, HOST, auth, blockHostnames as LIVE, guard, isLocal } from './lib/env.js';
import { profile } from './lib/profiles.js';
import { addToCart, any, open, think } from './lib/shop.js';

const USERS = Number(__ENV.USERS || 5);
guard(USERS);
const plan = profile(USERS);
const CART = __ENV.CART === '1';

export const options = {
    blockHostnames: LIVE,
    scenarios: { buyers: { executor: 'ramping-vus', startVUs: 0, stages: plan.stages, gracefulRampDown: '20s', gracefulStop: '20s' } },
    summaryTrendStats: ['avg', 'med', 'p(95)', 'p(99)', 'max'],
    userAgent: 'TalabatFarida-LoadTest/1.0 (k6)',
    thresholds: {
        // Accepted
        'http_req_duration{kind:page}': ['p(95)<1000', 'p(99)<2500', { threshold: 'p(95)<3000', abortOnFail: true, delayAbortEval: '20s' }],
        failed_steps: ['rate<0.01', { threshold: 'rate<0.02', abortOnFail: true, delayAbortEval: '10s' }],
        checks: ['rate>0.99'],
        // The time that is not the server's: when it grows, the network or this machine is the limit.
        outside_server: ['p(95)<1000'],
    },
};

/** Real addresses of the tested site, from its own sitemap. */
export function setup() {
    const res = http.get(`${BASE}/sitemap.xml`, { headers: auth() });
    if (res.status !== 200) exec.test.abort(`sitemap.xml answered ${res.status}; nothing was sent after it.`);
    const paths = [...res.body.matchAll(/<loc>https?:\/\/[^/<]+([^<]*)<\/loc>/g)].map((m) => m[1] || '/');
    const products = paths.filter((p) => p.startsWith('/products/'));
    const categories = paths.filter((p) => p.startsWith('/c/'));
    if (!products.length || !categories.length) exec.test.abort('No products or categories in the sitemap.');

    return { products, categories };
}

export default function ({ products, categories }) {
    const kind = Math.random();
    if (kind < 0.45) { // looks around
        open('/', 'home'); think();
        open(any(categories), 'category'); think();
        open(any(products), 'product'); think();
        open(any(products), 'product'); think();
    } else if (kind < 0.7) { // searches
        open('/products', 'all-products'); think();
        open(`/search?q=${encodeURIComponent(any(['خلاط', 'غلاية', 'قدر', 'مروحة', 'مكواة']))}`, 'search'); think();
        open(any(products), 'product'); think();
    } else if (kind < 0.9) { // near buying, never past the cart
        const html = open(any(products), 'product'); think();
        if (CART && html) { addToCart(html); think(); }
        open('/cart', 'cart'); think();
    } else { // comes from an ad and leaves
        open(any(products), 'product'); think();
    }
}

const ms = (v) => (v === undefined || v === null ? '—' : `${Math.round(v)} ms`);
const pct = (v) => (v === undefined ? '—' : `${(v * 100).toFixed(2)}%`);

export function handleSummary(data) {
    const m = (name) => (data.metrics[name] || { values: {} }).values;
    const page = m('http_req_duration{kind:page}');
    const inside = m('server_time');
    const out = m('outside_server');
    const failedLimits = Object.entries(data.metrics).flatMap(([name, x]) => Object.entries(x.thresholds || {}).filter(([, t]) => !t.ok).map(([t]) => `${name}: ${t}`));
    const when = new Date().toISOString().replace(/[:.]/g, '-').slice(0, 19);
    const lines = [
        `# ${USERS} concurrent users on ${HOST}`,
        '',
        `- Time (UTC): ${when}. Climb ${plan.climb}s, hold ${plan.hold}s, pause between steps ×${__ENV.THINK || 1} (1 = 5 to 15 s).`,
        `- Cart writes: ${CART ? 'on (own session only)' : 'off'}.`,
        isLocal ? '- **Local machine: tries the script only. These numbers say nothing about the hosting.**' : '',
        '',
        '| Measure | Value |',
        '|---|---|',
        `| Concurrent users, highest | ${m('vus_max').max ?? m('vus').max ?? '—'} |`,
        `| Requests per second, whole run average | ${(m('http_reqs').rate || 0).toFixed(2)} |`,
        `| Requests, total | ${m('http_reqs').count || 0} |`,
        `| Pages, total | ${m('pages').count || 0} |`,
        `| Page time p50 / p95 / p99 | ${ms(page.med)} / ${ms(page['p(95)'])} / ${ms(page['p(99)'])} |`,
        `| Inside the server p95 / p99 | ${ms(inside['p(95)'])} / ${ms(inside['p(99)'])} |`,
        `| Outside the server p95 | ${ms(out['p(95)'])} |`,
        `| Failed steps | ${pct(m('failed_steps').rate)} |`,
        `| Interrupted visits | ${m('dropped_iterations').count || 0} |`,
        '',
        failedLimits.length ? `**Not accepted.** Broken limits: ${failedLimits.map((x) => `\`${x}\``).join(', ')}` : '**Accepted.** Every limit held.',
        '',
    ].filter((l, i, a) => l !== '' || a[i - 1] !== '');
    const text = lines.join('\n');
    const file = `${__ENV.REPORTS || 'reports'}/${HOST}-${String(USERS).padStart(5, '0')}-${when}`;

    return { stdout: `\n${text}\n`, [`${file}.md`]: text, [`${file}.json`]: JSON.stringify(data) };
}
