// Meta Pixel and Google Analytics after the buyer agrees (docs/15-pre-launch.md, part 22).
import './tracking';
// Confirm before saving, adding, deleting or signing out (docs/15-pre-launch.md, part 32).
import './confirm';

// Mobile categories menu (docs/05-storefront.md, part 9).
const menu = document.getElementById('menu');
const cats = document.getElementById('cats');

menu?.addEventListener('click', () => {
    const open = cats.classList.toggle('open');
    menu.setAttribute('aria-expanded', String(open));
});

// Listing filters and the checkout summary start open on desktop and folded on mobile.
document.querySelectorAll('details.fd, details.sd').forEach((details) => {
    details.open = window.innerWidth > 760;
});

// Short message at the bottom of the page, sent by Livewire components.
const toast = document.getElementById('toast');
let toastTimer;
const showToast = (message) => {
    toast.textContent = message;
    toast.classList.add('on');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('on'), 2000);
};
window.addEventListener('toast', (event) => showToast(event.detail.message));
// A message carried over a redirect, e.g. after signing in or out.
if (toast?.dataset.flash) showToast(toast.dataset.flash);

// Checkout: after a step change, go to the top and focus the step heading.
window.addEventListener('step-changed', () => {
    requestAnimationFrame(() => {
        window.scrollTo({ top: 0, behavior: 'instant' });
        (document.querySelector('#coform h2, #coform legend') ?? document.querySelector('#coform input'))?.focus({ preventScroll: true });
    });
});

// Checkout details: after the server checks the form, focus the first wrong field.
window.addEventListener('form-checked', () => {
    requestAnimationFrame(() => document.querySelector('#coform [aria-invalid="true"]')?.focus());
});

// Panel menu drawer up to 1024px (docs/19-panels-redesign-2.md, part 4.2, D-374): opens from the menu button,
// closes on its close button, the backdrop, Escape or a link. Delegated, so it survives wire:navigate.
const drawer = {
    side: () => document.getElementById('pside'),
    button: () => document.querySelector('[data-drawer-open]'),
    isOpen: () => document.body.classList.contains('drawer-open'),
    open() {
        document.body.classList.add('drawer-open');
        this.button()?.setAttribute('aria-expanded', 'true');
        document.querySelector('.pcol')?.setAttribute('inert', ''); // the page behind stays out of Tab
        const side = this.side();
        (side?.querySelector('a[aria-current]') ?? side?.querySelector('a'))?.focus({ preventScroll: true });
    },
    close(returnFocus = true) {
        if (!this.isOpen()) return;
        document.body.classList.remove('drawer-open');
        document.querySelector('.pcol')?.removeAttribute('inert');
        this.button()?.setAttribute('aria-expanded', 'false');
        if (returnFocus) this.button()?.focus({ preventScroll: true });
    },
};
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-drawer-open]')) return drawer.isOpen() ? drawer.close() : drawer.open();
    if (event.target.closest('[data-drawer-close]')) return drawer.close();
    if (drawer.isOpen() && event.target.closest('#pside a')) drawer.close(false);
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && drawer.isOpen()) drawer.close();
});
// Back to a computer width: the menu is no longer a drawer.
window.matchMedia('(min-width: 1025px)').addEventListener('change', (event) => event.matches && drawer.close(false));

// The home banner's products take turns (docs/15-pre-launch.md, part 37, D-486 to D-489): every few
// seconds, never while the pointer or the keyboard is on it or the tab is hidden, and never on its own
// under reduced motion. The pause button stops it for good, until pressed again.
const startHero = (root) => {
    if (root.dataset.ready) return;
    root.dataset.ready = '1';
    const tags = [...root.querySelectorAll('.ch-tags .tag')];
    const photos = [...root.querySelectorAll('.ch-slide')];
    const dots = [...root.querySelectorAll('[data-go]')];
    const toggle = root.querySelector('[data-hero-toggle]');
    const live = root.querySelector('.ch-tags');
    const ms = (Number(root.dataset.seconds) || 6) * 1000;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
    const hover = window.matchMedia('(hover: hover) and (pointer: fine)');
    let at = 0;
    let timer = null;
    let stopped = reduce.matches;
    let held = false;

    const show = (n) => {
        at = (n + tags.length) % tags.length;
        tags.forEach((tag, i) => { tag.classList.toggle('is-on', i === at); tag.inert = i !== at; });
        photos.forEach((photo, i) => photo.classList.toggle('is-on', i === at));
        dots.forEach((dot, i) => dot.setAttribute('aria-current', i === at ? 'true' : 'false'));
    };
    const run = () => {
        clearInterval(timer);
        timer = !stopped && !held && !document.hidden ? setInterval(() => show(at + 1), ms) : null;
    };
    const stop = (value) => {
        stopped = value;
        if (toggle) {
            toggle.dataset.state = value ? 'stopped' : 'running';
            toggle.setAttribute('aria-label', value ? toggle.dataset.play : toggle.dataset.pause);
            toggle.hidden = reduce.matches;
        }
        // Read the new product aloud only when it changes because the buyer asked.
        live?.setAttribute('aria-live', value ? 'polite' : 'off');
        run();
    };

    dots.forEach((dot, i) => dot.addEventListener('click', () => { show(i); run(); }));
    toggle?.addEventListener('click', () => stop(!stopped));
    root.addEventListener('mouseenter', () => { if (hover.matches) { held = true; run(); } });
    root.addEventListener('mouseleave', () => { held = false; run(); });
    root.addEventListener('focusin', () => { held = true; run(); });
    root.addEventListener('focusout', (event) => { if (!root.contains(event.relatedTarget)) { held = false; run(); } });
    document.addEventListener('visibilitychange', run);
    reduce.addEventListener('change', (event) => stop(event.matches));
    stop(stopped);
};
const startHeroes = () => document.querySelectorAll('[data-hero]').forEach(startHero);
startHeroes();
document.addEventListener('livewire:navigated', startHeroes);
