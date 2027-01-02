/*
 * The bar with the filters. Write to add one, or press one to change it. Every filter is in the
 * address as filter[page]=/prices, or filter[page][not]=/prices, and a change opens the new address.
 */
const WORDS = { is: 'er', contains: 'inneholder' };
const PER_DIMENSION = 4;
const MOST = 50;

/** The same page with one filter changed, and back at the first page of any list. */
function address(dimension, operator, value) {
    const url = new URL(location.href);
    url.searchParams.delete('page');
    [...url.searchParams.keys()]
        .filter((key) => key === `filter[${dimension}]` || key.startsWith(`filter[${dimension}][`))
        .forEach((key) => url.searchParams.delete(key));
    url.searchParams.set(operator === 'is' ? `filter[${dimension}]` : `filter[${dimension}][${operator}]`, value);
    return url;
}

const lower = (text) => text.toLocaleLowerCase('nb');

export function mountFilterBar(bar) {
    const input = bar.querySelector('[data-filter-input]');
    const draft = bar.querySelector('[data-draft]');
    const list = bar.querySelector('#filter-options');
    const opener = document.querySelector('[data-open-filter]');
    const dimensions = JSON.parse(bar.dataset.dimensions);
    const startsEmpty = bar.hidden;
    const placeholder = input.placeholder;
    let chosen = null;
    let options = [];
    let active = -1;
    let values = null;
    let failed = false;
    let loading = null;

    /** The values the site has had in the period, asked for once. Without them people can still write their own. */
    function load() {
        loading ??= fetch(bar.dataset.values, { headers: { Accept: 'application/json' } })
            .then((response) => (response.ok ? response.json() : Promise.reject(response.status)))
            .then((found) => (values = found))
            .catch(() => {
                failed = true;
                loading = null;
            });
        return loading;
    }

    const go = (dimension, operator, value) => location.assign(address(dimension, operator, value));
    const pick = (dimension, { value, text, count }) => ({ label: dimension.label, word: WORDS.is, text, count, run: () => go(dimension.key, 'is', value) });
    const part = (dimension, text) => ({ label: dimension.label, word: WORDS.contains, text, run: () => go(dimension.key, 'contains', text) });
    const open = (dimension) => ({ label: dimension.label, run: () => choose(dimension) });

    function find() {
        const text = input.value.trim();
        const words = lower(text);
        if (chosen) {
            const all = values?.[chosen.key] ?? [];
            const hits = all.filter((item) => lower(item.text).includes(words));
            const exact = text === '' ? [] : hits.filter((item) => lower(item.text) === words);
            return [
                ...exact.map((item) => pick(chosen, item)),
                ...(chosen.part && text ? [part(chosen, text)] : []),
                ...hits.filter((item) => !exact.includes(item)).slice(0, MOST).map((item) => pick(chosen, item)),
                ...(chosen.part && text && !exact.length ? [pick(chosen, { value: text, text })] : []),
            ];
        }
        if (!text) return dimensions.map(open);
        const page = dimensions.find(({ key }) => key === 'page');
        return [
            ...dimensions.filter(({ label }) => lower(label).startsWith(words)).map(open),
            ...(text.startsWith('/') ? [part(page, text)] : []),
            ...dimensions.flatMap((dimension) => (values?.[dimension.key] ?? []).filter((item) => lower(item.text).includes(words)).slice(0, PER_DIMENSION).map((item) => pick(dimension, item))),
            ...(text.startsWith('/') ? [] : [part(page, text)]),
        ];
    }

    function note() {
        const text = document.createElement('p');
        if (!values && !failed) text.textContent = 'Henter forslag …';
        else if (failed) text.textContent = 'Vi fikk ikke hentet forslag. Prøv igjen om litt.';
        else if (chosen && !options.length) text.textContent = input.value.trim() ? 'Ingen treff i perioden.' : 'Ingen verdier i perioden.';
        else return [];
        return [text];
    }

    function mark(index) {
        active = index;
        [...list.querySelectorAll('[role=option]')].forEach((option, i) => {
            option.setAttribute('aria-selected', i === active);
            if (i === active) option.scrollIntoView({ block: 'nearest' });
        });
        if (active < 0) input.removeAttribute('aria-activedescendant');
        else input.setAttribute('aria-activedescendant', `filter-option-${active}`);
    }

    function show() {
        options = find();
        const needsValues = chosen || input.value.trim();
        list.replaceChildren(
            ...options.map(({ label, word, text, count }, index) => {
                const option = document.createElement('div');
                option.id = `filter-option-${index}`;
                option.setAttribute('role', 'option');
                option.append(label);
                if (word) {
                    const value = document.createElement('strong');
                    value.textContent = text;
                    option.append(` ${word} `, value);
                }
                if (count !== undefined) {
                    const number = document.createElement('span');
                    number.className = 'count';
                    number.textContent = count.toLocaleString('nb-NO');
                    option.append(number);
                }
                option.addEventListener('click', () => options[index].run());
                option.addEventListener('pointermove', () => active === index || mark(index));
                return option;
            }),
            ...(needsValues ? note() : []),
        );
        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        mark(needsValues && options.length ? 0 : -1);
        if (!needsValues) list.scrollTop = 0;
    }

    function close() {
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        mark(-1);
    }

    function choose(dimension) {
        chosen = dimension;
        draft.hidden = !dimension;
        draft.textContent = dimension?.label ?? '';
        input.placeholder = dimension ? 'Velg eller skriv en verdi' : placeholder;
        input.value = '';
        show();
    }

    function leave() {
        close();
        if (!startsEmpty || input.value || chosen) return;
        bar.hidden = true;
        opener?.setAttribute('aria-expanded', 'false');
    }

    function start() {
        load().then(() => document.activeElement === input && !list.hidden && show());
        if (list.hidden) show();
    }

    input.addEventListener('focus', start);
    input.addEventListener('click', start);
    input.addEventListener('input', show);
    input.addEventListener('blur', leave);
    // The field keeps its focus when something in the list is pressed.
    list.addEventListener('mousedown', (event) => event.preventDefault());
    input.addEventListener('keydown', (event) => {
        if (event.isComposing) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (list.hidden) return show();
            if (options.length) mark(event.key === 'ArrowDown' ? (active + 1) % options.length : (active <= 0 ? options.length : active) - 1);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            // A quick typist can be here before the suggestions are.
            const ready = values || failed || (options[active] ? !options[active].word : !input.value.trim());
            if (!ready) load().then(() => (show(), options[active]?.run()));
            else options[active]?.run();
        } else if (event.key === 'Backspace' && !input.value && chosen) {
            event.preventDefault();
            choose(null);
        } else if (event.key === 'Escape') {
            if (chosen || input.value) {
                choose(null);
            } else if (startsEmpty) {
                (opener ?? input).focus();
                input.blur();
            } else {
                close();
            }
        }
    });

    bar.addEventListener('click', (event) => event.target.closest('.filter, .filter-tools, .drop') || input.focus());
    // Pressing the button would otherwise take the focus away, and hide the bar before the click.
    opener?.addEventListener('mousedown', (event) => event.preventDefault());
    opener?.addEventListener('click', () => {
        if (startsEmpty && !bar.hidden) return input.blur();
        bar.hidden = false;
        opener.setAttribute('aria-expanded', 'true');
        input.focus();
    });

    bar.querySelectorAll('[data-filter]').forEach((menu) => {
        const { filter: dimension, operator, value, text } = menu.dataset;
        const field = menu.querySelector('input');
        const key = dimension === 'meta' ? value.slice(0, value.indexOf('=') + 1) : '';
        const stored = async (next, written) => {
            if (written === text) return next === 'is' || next === 'not' ? value : key + written;
            if (next === 'is' || next === 'not') {
                // What people read is not always what is stored: "E-post" is "email".
                await load();
                const found = values?.[dimension]?.find((item) => lower(item.text) === lower(written) && item.value.startsWith(key));
                if (found) return found.value;
            }
            return key + written;
        };
        // The value field is as it was: a contains with the stored word would not be what people see.
        const apply = async (next) => go(dimension, next, await stored(next, field ? field.value.trim() : text));

        menu.parentElement.addEventListener('toggle', async () => {
            if (!menu.parentElement.open) return;
            menu.classList.remove('from-right');
            menu.classList.toggle('from-right', menu.getBoundingClientRect().right > document.documentElement.clientWidth);
            if (!field) return;
            await load();
            const list = menu.querySelector('datalist');
            if (list.children.length || dimension === 'meta') return;
            list.append(...(values?.[dimension] ?? []).slice(0, MOST).map((item) => new Option(item.text, item.text)));
        });
        menu.querySelectorAll('[data-set-operator]').forEach((link) => {
            link.addEventListener('click', (event) => {
                if (!field || !field.value.trim() || event.ctrlKey || event.metaKey || event.shiftKey) return;
                event.preventDefault();
                apply(link.dataset.setOperator);
            });
        });
        menu.querySelector('form')?.addEventListener('submit', (event) => {
            event.preventDefault();
            if (field.value.trim()) apply(operator);
        });
    });

    const save = bar.querySelector('[data-save-view]');
    save?.addEventListener('toggle', () => save.open && save.querySelector('input[name=name]').select());
}
