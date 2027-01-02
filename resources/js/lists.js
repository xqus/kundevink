/* The whole list behind a card: sorting, search, and what was sent along with each row. */
const toggleIcon = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';

export function mountList(list) {
    const table = list.querySelector('table');
    if (!table) return;
    const body = table.tBodies[0];
    const rows = [...body.rows];
    const extras = new Map(); // Row => the row under it, when it has been opened.
    const columns = [...table.tHead.rows[0].cells];

    const value = (row, column) => (column === 0 ? row.dataset.name : Number(row.cells[column].dataset.n));
    columns.forEach((heading, column) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.append(...heading.childNodes);
        heading.append(button);
        button.addEventListener('click', () => {
            // Names start at A, numbers with the largest, unless the smallest is the best.
            const first = column === 0 || 'lowFirst' in heading.dataset ? 'ascending' : 'descending';
            const order = heading.getAttribute('aria-sort') !== first ? first : first === 'ascending' ? 'descending' : 'ascending';
            columns.forEach((other) => other.removeAttribute('aria-sort'));
            heading.setAttribute('aria-sort', order);
            const sign = order === 'ascending' ? 1 : -1;
            rows.sort((a, b) => {
                const [one, two] = [value(a, column), value(b, column)];
                return sign * (column === 0 ? one.localeCompare(two, 'nb', { numeric: true }) : one - two);
            });
            body.append(...rows.flatMap((row) => (extras.has(row) ? [row, extras.get(row)] : [row])));
        });
    });
    columns[1].setAttribute('aria-sort', 'descending');

    const find = list.querySelector('[data-find]');
    if (find) {
        find.hidden = false;
        find.querySelector('input').addEventListener('input', (event) => {
            const words = event.target.value.trim().toLocaleLowerCase('nb');
            rows.forEach((row) => {
                row.hidden = !row.dataset.name.toLocaleLowerCase('nb').includes(words);
                const extra = extras.get(row);
                if (extra) extra.hidden = row.hidden || !open(row);
            });
            list.querySelector('[data-none]').hidden = rows.some((row) => !row.hidden);
        });
    }

    // The small charts show the number for the bar under the pointer.
    body.addEventListener('pointerover', (event) => {
        const chart = event.target.closest('.mini');
        if (!chart) return;
        const text = chart.querySelector('[data-tip-text]');
        text.dataset.first ??= text.textContent;
        text.textContent = event.target.closest('[data-tip]')?.dataset.tip || text.dataset.first;
    });

    const open = (row) => row.querySelector('.toggle button').getAttribute('aria-expanded') === 'true';
    if (!rows.some((row) => row.dataset.meta)) return;
    const corner = document.createElement('th');
    corner.className = 'toggle';
    corner.scope = 'col';
    corner.innerHTML = '<span class="sr-only">Mer</span>';
    table.tHead.rows[0].append(corner);
    rows.forEach((row) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn plain';
        button.innerHTML = toggleIcon;
        button.title = 'Vis mer';
        button.setAttribute('aria-label', `Vis mer om ${row.dataset.name}`);
        button.setAttribute('aria-expanded', 'false');
        const cell = row.insertCell();
        cell.className = 'toggle';
        cell.append(button);
        row.querySelector('[data-open-row]')?.addEventListener('click', (event) => {
            if (event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            button.click();
        });
        button.addEventListener('click', async () => {
            const show = !open(row);
            button.setAttribute('aria-expanded', show);
            button.title = show ? 'Vis mindre' : 'Vis mer';
            if (extras.has(row)) {
                extras.get(row).hidden = !show;
                return;
            }
            const extra = document.createElement('tr');
            extra.className = 'extra';
            const content = extra.insertCell();
            // A phone leaves out some columns. Counting them would squeeze the others.
            content.colSpan = [...row.cells].filter((cell) => cell.getClientRects().length).length;
            content.innerHTML = '<p class="muted" role="status">Henter …</p>';
            row.after(extra);
            extras.set(row, extra);
            try {
                const response = await fetch(row.dataset.meta);
                if (!response.ok || response.redirected) throw new Error(response.status);
                content.innerHTML = await response.text();
                if ('open' in row.dataset) row.scrollIntoView({ block: 'nearest' });
            } catch {
                content.innerHTML = '<p class="muted" role="status">Fikk ikke hentet dette. Lukk raden og prøv igjen.</p>';
                // Try again the next time the row is opened.
                button.addEventListener('click', () => {
                    extra.remove();
                    extras.delete(row);
                }, { once: true, capture: true });
            }
        });
        if ('open' in row.dataset) button.click();
    });
}

export function mountListDialog(dialog) {
    const title = dialog.querySelector('h2');
    const body = dialog.querySelector('[data-body]');
    let round = 0;

    document.querySelectorAll('[data-full-list]').forEach((link) => {
        link.addEventListener('click', async (event) => {
            if (event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const mine = ++round;
            title.textContent = link.dataset.title ?? link.getAttribute('aria-label').split(': ').slice(1).join(': ');
            body.innerHTML = '<p class="muted" role="status">Henter …</p>';
            dialog.showModal();
            try {
                const response = await fetch(link.href);
                const list = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('[data-list]');
                if (mine !== round) return;
                body.replaceChildren(document.adoptNode(list));
                mountList(list);
            } catch {
                // The same list has a page of its own.
                if (mine === round) location.href = link.href;
            }
        });
    });
    dialog.addEventListener('close', () => round++);
    dialog.addEventListener('mousedown', (event) => {
        const { left, right, top, bottom } = dialog.getBoundingClientRect();
        if (event.target === dialog && (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom)) dialog.close();
    });

    // Bring out the icon when a name is cut, in the tab that is open.
    const check = () => document.querySelectorAll('[data-full-list][hidden]').forEach((link) => {
        const names = [...link.parentElement.querySelectorAll('tbody th')];
        if (names.some((name) => name.scrollWidth > name.clientWidth)) link.hidden = false;
    });
    new ResizeObserver(check).observe(document.querySelector('.panels'));
    document.addEventListener('click', (event) => event.target.closest('[role=tab]') && check());
}
