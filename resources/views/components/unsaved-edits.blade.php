{{--
    Unsaved edits in a form marked data-edit (docs/15-pre-launch.md, part 46, D-528). "تجاهل" (data-discard), "رجوع"
    (data-back) and the side menu ask in the confirm box first, only when something was typed and not saved.
    Inline and before the module scripts on purpose: it has to hear a click before resources/js/confirm.js does.
    A component that saves without leaving the page dispatches "form-saved".
--}}
<script data-navigate-once>
(() => {
    const ask = @js(['discard' => [__('confirm.discard'), __('confirm.discard_yes')], 'leave' => [__('confirm.leave'), __('confirm.leave_yes')]]);
    let edited = false;
    const mark = (event) => { if (event.target.closest?.('[data-edit]')) edited = true; };
    document.addEventListener('input', mark, true);
    document.addEventListener('change', mark, true);
    document.addEventListener('click', (event) => {
        const el = event.target.closest('[data-discard], [data-back], .pside a');
        if (el) {
            const [question, yes] = el.matches('[data-discard]') ? ask.discard : ask.leave;
            const newTab = event.ctrlKey || event.metaKey || event.shiftKey;
            el.toggleAttribute('data-confirm-danger', edited);
            if (edited && !newTab) Object.assign(el.dataset, { confirm: question, confirmYes: yes });
            else delete el.dataset.confirm;
        } else if (event.target.closest('[data-edit] button[wire\\:click]') && !event.target.closest('.pactions')) {
            edited = true; // a photo, an option or a line added, moved or removed
        }
    }, true);
    // Reached only after "yes": the page opens again with what is saved.
    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-discard]')) location.assign(location.pathname + location.search);
    });
    window.addEventListener('form-saved', () => { edited = false; });
    document.addEventListener('livewire:navigated', () => { edited = false; });
})();
</script>
