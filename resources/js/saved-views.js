/* A new name is written where the old one stands. */
export function mountSavedView(view) {
    const row = view.querySelector('.saved-view-row');
    const form = view.querySelector('.saved-view-name');
    if (!form) return;
    const input = form.querySelector('input[name=name]');
    const opener = view.querySelector('[data-rename]');

    const write = (writing) => {
        row.hidden = writing;
        form.hidden = !writing;
        input.value = input.defaultValue;
        if (writing) input.select();
        else opener.focus();
    };
    opener.addEventListener('click', () => write(true));
    form.querySelector('[data-cancel]').addEventListener('click', () => write(false));
    form.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        // Only the name is given up. The menu stays open.
        event.stopPropagation();
        write(false);
    });
}
