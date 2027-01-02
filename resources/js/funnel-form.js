/* The steps of a funnel: show the ones in use, and add, move and remove them. Without this script every step is there. */
const FEWEST = 2;

export function mountFunnelForm(form) {
    const list = form.querySelector('[data-steps]');
    const add = form.querySelector('[data-add]');
    const steps = () => [...list.children];
    const inUse = () => steps().filter((step) => !step.hidden);
    const fields = (step) => [...step.querySelectorAll('select, input')];
    const isEmpty = (step) => fields(step).every((field) => field.name.endsWith('[type]') || field.value === '');

    const refresh = () => {
        const used = inUse();
        steps().forEach((step, i) => {
            step.querySelector('[data-number]').textContent = i + 1;
            fields(step).forEach((field) => (field.name = field.name.replace(/^steps\[\d+\]/, `steps[${i}]`)));
            step.querySelector('[data-up]').disabled = i === 0;
            step.querySelector('[data-remove]').disabled = used.length <= FEWEST;
        });
        add.hidden = used.length === steps().length;
    };

    steps().forEach((step, i) => {
        step.hidden = isEmpty(step) && i >= FEWEST;
        step.querySelector('[data-tools]').hidden = false;
    });

    list.addEventListener('click', (event) => {
        const step = event.target.closest('[data-step]');
        if (event.target.closest('[data-up]')) {
            step.previousElementSibling?.before(step);
            refresh();
            const up = step.querySelector('[data-up]');
            (up.disabled ? step.querySelector('select') : up).focus();
        } else if (event.target.closest('[data-remove]')) {
            const next = step.nextElementSibling?.hidden === false ? step.nextElementSibling : step.previousElementSibling;
            fields(step).forEach((field) => (field.tagName === 'SELECT' ? (field.selectedIndex = 0) : (field.value = '')));
            step.querySelectorAll('.error').forEach((error) => error.remove());
            step.hidden = true;
            list.append(step);
            refresh();
            next.querySelector('select').focus();
        }
    });
    add.querySelector('button').addEventListener('click', () => {
        const step = steps().find((other) => other.hidden);
        step.hidden = false;
        refresh();
        step.querySelector('select').focus();
    });
    refresh();
}
