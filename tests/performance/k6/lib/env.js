// Where the load may go. The live store is refused here, in k6's own blockHostnames, and in run-stage.sh.
import encoding from 'k6/encoding';

const LIVE = ['talabat-farida.com', 'www.talabat-farida.com'];
// Staging lives on the live store's own hosting plan: same CPU, PHP workers and MySQL connection limit.
const SHARED = ['staging.talabat-farida.com'];
const LOCAL = ['127.0.0.1', 'localhost', 'talabat-farida.test'];

export const BASE = (__ENV.BASE_URL || '').replace(/\/+$/, '');
export const HOST = (BASE.match(/^https?:\/\/([^/:@]+)(:\d+)?$/) || [])[1] || '';

export const blockHostnames = LIVE;

export function guard(users) {
    if (!HOST) throw new Error('BASE_URL is missing or not a plain https://host address.');
    if (LIVE.includes(HOST)) throw new Error(`${HOST} is the live store. No load is ever sent to it.`);
    if (SHARED.includes(HOST)) {
        const max = Number(__ENV.APPROVED_MAX_USERS || 0);
        if (!max) throw new Error(`${HOST} shares its hosting with the live store. Set APPROVED_MAX_USERS only after the owner's written approval.`);
        if (users > max) throw new Error(`${users} users is above the approved ${max} on ${HOST}.`);
        if (max > 100) throw new Error(`${HOST} cannot be approved above 100 users: the plan's connection limit is shared with the live store.`);
    } else if (!LOCAL.includes(HOST) && __ENV.ISOLATED_HOST !== HOST) {
        throw new Error(`${HOST} is unknown. Set ISOLATED_HOST=${HOST} once it is confirmed to share nothing with the live store.`);
    }
}

export const isLocal = LOCAL.includes(HOST);

/** Staging's site password, from the environment only. */
export function auth() {
    const { STAGING_USER: user, STAGING_PASS: pass } = __ENV;

    return user && pass ? { Authorization: `Basic ${encoding.b64encode(`${user}:${pass}`)}` } : {};
}
