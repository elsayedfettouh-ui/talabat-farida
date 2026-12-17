// The confirm box (docs/15-pre-launch.md, part 32, D-468): a click on anything with data-confirm stops here,
// in the capture phase so it runs before Livewire's wire:click or the form's submit, and goes on only after "yes".
// Pressing Enter in a form clicks its submit button, so forms are asked too.
const box = document.getElementById('cbox');

if (box) {
    const question = box.querySelector('#cbox-q');
    const yes = box.querySelector('#cbox-yes');
    let pending = null;

    document.addEventListener('click', (event) => {
        const el = event.target.closest('[data-confirm]');
        if (!el || el.dataset.confirmed === '1' || el.disabled) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        pending = el;
        question.textContent = el.dataset.confirm;
        yes.textContent = el.dataset.confirmYes || box.dataset.yes;
        yes.classList.toggle('danger', el.hasAttribute('data-confirm-danger'));
        box.returnValue = '';
        box.showModal();
    }, true);

    box.addEventListener('close', () => {
        const el = pending;
        pending = null;
        if (!el) return;
        if (box.returnValue === 'yes' && el.isConnected) {
            el.dataset.confirmed = '1';
            el.click();
            delete el.dataset.confirmed;
        }
        if (el.isConnected) el.focus({ preventScroll: true });
    });

    // A click on the dim area outside the box is "no".
    box.addEventListener('click', (event) => {
        if (event.target === box) box.close('no');
    });
}
