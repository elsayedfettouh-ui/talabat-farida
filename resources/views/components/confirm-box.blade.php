{{--
    The one confirm box of the panels and the store (docs/15-pre-launch.md, part 32, D-468). Any button or link
    with data-confirm="the question" asks here first; data-confirm-yes names the button, data-confirm-danger
    makes it red. resources/js/confirm.js runs it.
--}}
<dialog class="cbox" id="cbox" aria-labelledby="cbox-q" data-yes="{{ __('confirm.yes') }}">
    <form method="dialog">
        <p id="cbox-q"></p>
        <div class="cbox-acts">
            <button class="btn" type="submit" value="yes" id="cbox-yes">{{ __('confirm.yes') }}</button>
            <button class="btn line" type="submit" value="no" autofocus>{{ __('confirm.no') }}</button>
        </div>
    </form>
</dialog>
