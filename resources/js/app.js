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
