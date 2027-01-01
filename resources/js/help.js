/* The help section: search as you type, the menu on a phone, and the list of what is on the page. */

/** Folds case and accents that people leave out, so "sok" finds "søk" and "a" finds "å". */
const fold = (text) => text.toLowerCase().replace(/ø/g, 'o').replace(/æ/g, 'ae').replace(/å/g, 'a').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
const escapeHtml = (text) => text.replace(/[&<>"']/g, (sign) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[sign]);

/** Where the word begins a word in the text, from a position on. "søk" finds "søkefelt", but not "besøk". */
function at0(text, word, from) {
    for (let at = text.indexOf(word, from); at >= 0; at = text.indexOf(word, at + 1)) {
        if (at === 0 || !/[a-z0-9]/.test(text[at - 1])) return at;
    }
    return -1;
}
const has = (text, word) => at0(text, word, 0) >= 0;
function count(text, word) {
    let found = 0;
    for (let at = at0(text, word, 0); at >= 0 && found < 4; at = at0(text, word, at + word.length)) found++;
    return found;
}

/** Marks the words in the text. Works on the folded text, which can be longer than the original ("æ" becomes "ae"). */
function mark(text, words) {
    let out = '';
    let at = 0;
    const lower = [...text].map((sign) => fold(sign));
    const starts = [];
    let joined = '';
    lower.forEach((part, i) => {
        for (let n = 0; n < part.length; n++) starts.push(i);
        joined += part;
    });
    const spans = [];
    words.forEach((word) => {
        for (let from = at0(joined, word, 0); from >= 0; from = at0(joined, word, from + word.length)) {
            spans.push([starts[from], starts[from + word.length - 1] + 1]);
        }
    });
    spans.sort((a, b) => a[0] - b[0]);
    const signs = [...text];
    spans.forEach(([from, to]) => {
        if (from < at) return;
        out += escapeHtml(signs.slice(at, from).join('')) + '<mark>' + escapeHtml(signs.slice(from, to).join('')) + '</mark>';
        at = to;
    });
    return out + escapeHtml(signs.slice(at).join(''));
}

let loading = null;
function loadIndex(url) {
    loading ??= fetch(url, { headers: { Accept: 'application/json' } })
        .then((response) => response.json())
        .then((entries) => entries.map((entry) => ({
            ...entry,
            title: fold(entry.t),
            summary: fold(entry.d),
            headings: entry.h.map((heading) => ({ ...heading, folded: fold(heading.text) })),
            body: fold(entry.x),
        })))
        .catch(() => (loading = null));
    return loading;
}

/** Every word must be found. A word in the title counts most, then headings, then the text. */
function search(entries, query) {
    const words = fold(query).split(/\s+/).filter(Boolean);
    if (!words.length) return { words, hits: [] };
    const hits = [];
    entries.forEach((entry) => {
        let score = 0;
        let heading = null;
        for (const word of words) {
            const inHeading = entry.headings.find((candidate) => has(candidate.folded, word));
            let points = 0;
            if (has(entry.title, word)) points += entry.title.startsWith(word) ? 16 : 12;
            if (has(entry.summary, word)) points += 4;
            if (inHeading) points += 5;
            points += count(entry.body, word);
            if (!points) return;
            score += points;
            heading ??= inHeading && !has(entry.title, word) ? inHeading : null;
        }
        // A piece of the text around the first word that is not already in the title.
        const word = words.find((candidate) => !has(entry.title, candidate) && has(entry.body, candidate));
        let bit = entry.d;
        if (word) {
            // The folded text can be a little longer than the original ("æ" becomes "ae"), so the place is close, not exact.
            const at = Math.min(entry.x.length, at0(entry.body, word, 0));
            const from = Math.max(0, entry.x.lastIndexOf(' ', Math.max(0, at - 60)) + 1);
            bit = (from > 0 ? '… ' : '') + entry.x.slice(from, from + 170).trim() + ' …';
        }
        hits.push({ entry, score, heading, bit });
    });
    hits.sort((a, b) => b.score - a.score);
    return { words, hits };
}

document.querySelectorAll('[data-help-search]').forEach((form) => {
    const input = form.querySelector('input[type=search]');
    const list = form.querySelector('[role=listbox]');
    let selected = -1;

    const close = () => {
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        selected = -1;
    };
    const select = (index) => {
        const options = [...list.querySelectorAll('[role=option]')];
        if (!options.length) return;
        selected = (index + options.length) % options.length;
        options.forEach((option, i) => option.setAttribute('aria-selected', i === selected));
        input.setAttribute('aria-activedescendant', options[selected].id);
        options[selected].scrollIntoView({ block: 'nearest' });
    };
    const show = async () => {
        const query = input.value.trim();
        if (!query) return close();
        const entries = await loadIndex(form.dataset.helpSearch);
        if (!entries || query !== input.value.trim()) return;
        const { words, hits } = search(entries, query);
        list.innerHTML = hits.length
            ? hits.slice(0, 8).map(({ entry, heading, bit }, i) => `<a role="option" id="${list.id}-${i}" aria-selected="false" href="${entry.u}${heading ? '#' + heading.id : ''}">`
                + `<span class="where">${escapeHtml(entry.s)}${heading ? ' · ' + mark(heading.text, words) : ''}</span>`
                + `<strong>${mark(entry.t, words)}</strong><span class="bit">${mark(bit, words)}</span></a>`).join('')
                + (hits.length > 8 ? `<span class="more">Trykk Enter for å se alle ${hits.length} treffene</span>` : '')
            : `<p>Ingen treff på «${escapeHtml(query)}». Prøv færre ord, eller et annet ord for det samme.</p>`;
        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        selected = -1;
    };

    input.addEventListener('focus', () => {
        loadIndex(form.dataset.helpSearch);
        if (input.value.trim()) show();
    });
    input.addEventListener('input', show);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (list.hidden) return;
            event.preventDefault();
            select(selected + (event.key === 'ArrowDown' ? 1 : selected < 0 ? 0 : -1));
        } else if (event.key === 'Enter' && selected >= 0) {
            event.preventDefault();
            list.querySelectorAll('[role=option]')[selected].click();
        } else if (event.key === 'Escape') {
            if (list.hidden) input.blur();
            else close();
        }
    });
    document.addEventListener('click', (event) => form.contains(event.target) || close());
});

/* "/" or Ctrl+K moves to the search field from anywhere on the page. */
document.addEventListener('keydown', (event) => {
    const typing = event.target.closest?.('input, textarea, select, [contenteditable]');
    const shortcut = (event.key === '/' && !typing && !event.ctrlKey && !event.metaKey && !event.altKey) || (event.key.toLowerCase() === 'k' && (event.ctrlKey || event.metaKey));
    if (!shortcut) return;
    const input = document.querySelector('[data-help-search] input[type=search]');
    if (!input) return;
    event.preventDefault();
    input.focus();
    input.select();
});

/* On a phone the list of sections is behind a button. */
document.querySelectorAll('[data-help-menu]').forEach((button) => {
    const side = button.parentElement;
    button.hidden = false;
    side.classList.add('ready');
    button.addEventListener('click', () => button.setAttribute('aria-expanded', side.classList.toggle('open')));
});

/* Keep the current article in view in the menu to the left. */
const here = document.querySelector('.help-side a[aria-current]');
const side = here?.closest('.help-side');
if (side && side.scrollHeight > side.clientHeight) side.scrollTop = here.offsetTop - side.clientHeight / 2;

/* Show which part of the article is on screen. */
document.querySelectorAll('[data-help-toc]').forEach((toc) => {
    const links = [...toc.querySelectorAll('a')];
    const headings = links.map((link) => document.getElementById(decodeURIComponent(link.hash.slice(1)))).filter(Boolean);
    let waiting = false;
    const update = () => {
        waiting = false;
        const atEnd = innerHeight + scrollY >= document.documentElement.scrollHeight - 4;
        let current = headings.findLast((heading) => heading.getBoundingClientRect().top < 140) || null;
        if (atEnd) current = headings.at(-1);
        links.forEach((link, i) => (headings[i] === current ? link.setAttribute('aria-current', 'true') : link.removeAttribute('aria-current')));
    };
    addEventListener('scroll', () => {
        if (!waiting) requestAnimationFrame(update);
        waiting = true;
    }, { passive: true });
    update();
});
