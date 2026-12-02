<style>
/* Shared interaction and accessibility rules for the profile tabs. */
[data-profile-settings]{
    --ps-ink:#0d3728;
    --ps-muted:#4a6558;
    --ps-green:#185b43;
    --ps-mint:#e6f4ed;
    --ps-paper:#ffffff;
    --ps-line:#d0e3d7;
    --ps-input:#b6cfc0;
    color:var(--ps-ink);
}
[data-profile-settings] [hidden]{display:none!important}
[data-profile-settings] [data-settings-panel]{scroll-margin-block:1rem}
[data-profile-settings] :is(button,a,select,label:has(input[type=checkbox])){cursor:pointer;-webkit-tap-highlight-color:transparent}
[data-profile-settings] :is(button,input,select,textarea,a):focus-visible{outline:2px solid var(--ps-green);outline-offset:3px}
[data-profile-settings] :is(button,input,select):disabled{cursor:not-allowed;opacity:.65}
[data-profile-settings] p{max-width:72ch;text-wrap:pretty}
[data-profile-settings] :is(h1,h2,h3){text-wrap:balance}
@media(prefers-reduced-motion:reduce){
    [data-profile-settings] *{scroll-behavior:auto!important;animation:none!important;transition:none!important}
}
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-profile-settings]').forEach(root => {
        const panels = [...root.querySelectorAll('[data-settings-panel]')];
        const tabs = [...root.querySelectorAll('.profile-settings-navigation [role="tab"]')];
        if (!panels.length || !tabs.length) return;

        const select = (panelId, focus = false) => {
            const panel = panels.find(item => item.id === panelId) || panels[0];
            panels.forEach(item => { item.hidden = item !== panel; });
            tabs.forEach(tab => {
                const selected = tab.getAttribute('aria-controls') === panel.id;
                tab.setAttribute('aria-selected', String(selected));
                tab.tabIndex = selected ? 0 : -1;
            });
            root.querySelectorAll('[data-profile-edit-only]').forEach(item => {
                item.hidden = !['account-personal', 'account-guidance'].includes(panel.id);
            });
            if (focus) {
                const tab = tabs.find(item => item.getAttribute('aria-controls') === panel.id);
                tab?.focus({preventScroll:true});
                tab?.scrollIntoView({block:'nearest', inline:'nearest'});
            }
        };

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => select(tab.getAttribute('aria-controls'), true));
            tab.addEventListener('keydown', event => {
                let next = index;
                if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
                else if (event.key === 'ArrowLeft') next = (index - 1 + tabs.length) % tabs.length;
                else if (event.key === 'Home') next = 0;
                else if (event.key === 'End') next = tabs.length - 1;
                else return;
                event.preventDefault();
                select(tabs[next].getAttribute('aria-controls'), true);
            });
        });

        root.addEventListener('invalid', event => {
            const panel = event.target.closest('[data-settings-panel]');
            if (panel) select(panel.id);
        }, true);

        const error = root.querySelector('[aria-invalid="true"], .account-profile__field .account-profile__error, .ap__field-error');
        const returned = @json(array_keys($errors->messages()));
        const invalid = [...root.querySelectorAll('[name]')].find(field => returned.includes(field.name.replace(/\[([^\]]+)\]/g, '.$1')));
        const initiallySelected = tabs.find(tab => tab.getAttribute('aria-selected') === 'true');
        select(invalid?.closest('[data-settings-panel]')?.id || error?.closest('[data-settings-panel]')?.id || initiallySelected?.getAttribute('aria-controls'));
    });
});
</script>
