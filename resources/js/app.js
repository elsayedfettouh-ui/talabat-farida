// Mobile categories menu (docs/05-storefront.md, part 9).
const menu = document.getElementById('menu');
const cats = document.getElementById('cats');

menu?.addEventListener('click', () => {
    const open = cats.classList.toggle('open');
    menu.setAttribute('aria-expanded', String(open));
});

// Listing filters start open on desktop and folded on mobile.
document.querySelectorAll('details.fd').forEach((details) => {
    details.open = window.innerWidth > 760;
});

// Short message at the bottom of the page, sent by Livewire components.
const toast = document.getElementById('toast');
let toastTimer;
window.addEventListener('toast', (event) => {
    toast.textContent = event.detail.message;
    toast.classList.add('on');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('on'), 2000);
});
