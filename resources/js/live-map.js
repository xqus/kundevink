import landUrl from './map.json?url';

/* The map over visitors right now. The land is our own file, so nothing is fetched from others. */

// The drawing is 36000 wide, in the Mercator projection.
const x = (lon) => (lon + 180) * 100;
const y = (lat) => 18000 - (Math.log(Math.tan(Math.PI / 4 + (Math.max(-58, Math.min(83.6, lat)) * Math.PI) / 360)) * 18000) / Math.PI;

const POLL = 5000;
const still = matchMedia('(prefers-reduced-motion: reduce)');
const element = (tag, className, text) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
};
const inside = ([west, south, east, north], place) => place.lon >= west && place.lon <= east && place.lat >= south && place.lat <= north;

export function mountLiveMap(dialog, opener, number) {
    const find = (name) => dialog.querySelector(`[data-${name}]`);
    const [area, land, markers, list, heading, total, all, log, count, problem, sound] = ['area', 'land', 'markers', 'sessions', 'heading', 'total', 'all', 'log', 'count', 'problem', 'sound'].map(find);
    // From the closest view to the whole world. Each is west, south, east, north.
    const views = [...dialog.querySelectorAll('[data-view]')];
    const bounds = (button) => button.dataset.view.split(',').map(Number);
    let shown = [];
    let sessions = [];
    let only = null; // The place whose sessions are listed, when one is chosen on the map.
    let drawn = '';
    let cursor = null;
    let chosen = null;
    let box = null;
    let timer = null;
    let round = 0;
    let waiting = [];
    let audio = null;

    /* Which part of the world */
    function fit() {
        const placed = shown.filter((place) => place.lat !== null);
        const view = chosen ?? views.find((button) => placed.every((place) => inside(bounds(button), place))) ?? views.at(-1);
        const [west, south, east, north] = bounds(view);
        let [left, top, width, height] = [x(west), y(north), x(east) - x(west), y(south) - y(north)];
        const shape = area.clientWidth / area.clientHeight;
        if (width / height < shape) {
            left -= (height * shape - width) / 2;
            width = height * shape;
        } else {
            top -= (width / shape - height) / 2;
            height = width / shape;
        }
        box = { left, top, width, height };
        land.setAttribute('viewBox', `${left} ${top} ${width} ${height}`);
        views.forEach((button) => button.setAttribute('aria-pressed', button === view));
        drawMarkers();
    }

    function put(node, place) {
        const [left, top] = [(x(place.lon) - box.left) / box.width, (y(place.lat) - box.top) / box.height];
        if (left < 0 || left > 1 || top < 0 || top > 1) return false;
        node.style.left = `${left * 100}%`;
        node.style.top = `${top * 100}%`;
        markers.append(node);
        return true;
    }

    function drawMarkers() {
        markers.querySelectorAll('.spot').forEach((node) => node.remove());
        const { left, right } = area.getBoundingClientRect();
        const taken = [];
        shown.filter((place) => place.lat !== null).forEach((place) => {
            // One session opens at once. Several are shown in the list first.
            const single = place.sessions === 1 && sessions.find((session) => session.key === place.key);
            const node = element(single ? 'a' : 'button', 'spot');
            const text = `${place.name}, ${single ? single.title : `${place.sessions} økter`}`;
            if (single) {
                node.href = single.url;
            } else {
                node.type = 'button';
                node.addEventListener('click', () => choose(place));
            }
            node.dataset.focus = `spot ${place.key}`;
            node.title = text;
            node.setAttribute('aria-label', text);
            node.style.setProperty('--size', `${Math.min(34, 12 + 4 * Math.sqrt(place.visitors - 1))}px`);
            const label = element('span', '', text);
            node.append(label);
            if (!put(node, place)) return;
            // The busiest places come first. A name goes to the left when there is no room to the right,
            // and is only in the list when neither side is free.
            const fits = () => {
                const mine = label.getBoundingClientRect();
                return mine.right <= right && mine.left >= left
                    && !taken.some((other) => mine.left < other.right && mine.right > other.left && mine.top < other.bottom && mine.bottom > other.top);
            };
            const free = fits() || (node.classList.add('left'), fits());
            if (free) taken.push(label.getBoundingClientRect());
            else label.remove();
        });
    }

    function link(session) {
        const node = element('a', '', session.title);
        node.href = session.url;
        return node;
    }

    /* The flag, browser and system, or only the flag. The name of the place is in the list of sessions, and in the flag's own text. */
    function from(session, place = '', onlyFlag = false) {
        const node = element('span', 'muted device');
        const symbols = element('span', 'symbols');
        symbols.append(...session.symbols.filter(({ flag }) => flag || !onlyFlag).map(({ url, name, flag }) => {
            const picture = element('img', flag ? 'symbol flag' : 'symbol');
            picture.src = url;
            picture.alt = picture.title = name;
            return picture;
        }));
        node.append(symbols, place);
        return node;
    }

    /* "Er på Forsiden": a few small words, and then the name of the page. The address shows on hover. */
    function page(words, title, path) {
        const node = element('span', 'on-page');
        node.append(element('small', 'muted', words), ` ${title}`);
        if (title !== path) node.title = path;
        return node;
    }

    function choose(place) {
        only = place?.key ?? null;
        drawSessions();
        (place ? list.querySelector('a') : count)?.focus();
    }

    function drawSessions() {
        const rows = only === null ? sessions : sessions.filter((session) => session.key === only);
        // Everyone at the chosen place has left.
        if (only !== null && !rows.length) {
            only = null;
            drawSessions();
            return;
        }
        heading.textContent = only === null ? 'Økter akkurat nå' : `Økter fra ${rows[0].name}`;
        all.hidden = only === null;
        total.textContent = rows.length;
        total.hidden = !rows.length;
        list.replaceChildren(...rows.map((session) => {
            const row = element('li');
            row.dataset.session = session.session;
            const open = link(session);
            open.dataset.focus = `session ${session.session}`;
            row.append(open, page('Er på', session.page_title, session.page), from(session, session.name));
            return row;
        }));
        if (!rows.length) list.append(element('li', 'muted', 'Ingen er innom akkurat nå. Kartet oppdaterer seg selv.'));
    }

    /* Draws only what has changed, and keeps the keyboard where it was. */
    function draw() {
        const now = JSON.stringify([shown, sessions]);
        if (now === drawn) return;
        drawn = now;
        const focused = document.activeElement?.dataset.focus;
        drawSessions();
        fit();
        if (focused) dialog.querySelector(`[data-focus="${CSS.escape(focused)}"]`)?.focus();
    }

    /* One hit: a ring on the map, or only in the list when the place is unknown */
    function ping(hit) {
        if (hit.lat !== null) {
            const ring = element('div', `ping${hit.lead ? ' warm' : ''}`);
            if (put(ring, hit)) setTimeout(() => ring.remove(), still.matches ? 1500 : 2400);
        }
        const row = list.querySelector(`[data-session="${hit.session}"]`);
        if (row) {
            row.classList.remove('hit');
            void row.offsetWidth; // Start the highlight again when hits come close together.
            row.classList.add('hit');
        }
        tell(hit);
        if (audio) play(hit.lead);
    }

    /* One line for each session, with what it did last. A lead keeps a line of its own. */
    function tell(hit) {
        log.querySelector('[data-empty]')?.remove();
        const line = element('li');
        let text = hit.page_title === null ? element('span', 'on-page', hit.text) : page('Så på', hit.page_title, hit.text);
        if (hit.lead) {
            line.className = 'lead';
            text = element('a', 'tag', hit.text);
            text.href = hit.lead;
        } else {
            log.querySelector(`[data-latest="${hit.session}"]`)?.remove();
            line.dataset.latest = hit.session;
        }
        const who = from(hit, '', true);
        who.append(link(hit));
        line.append(element('span', 'muted time', hit.time), text, who);
        log.prepend(line);
        // Make room by dropping the oldest page view first.
        while (log.children.length > 12) ([...log.querySelectorAll('[data-latest]')].at(-1) ?? log.lastChild).remove();
    }

    function play(high) {
        const start = audio.currentTime;
        const tone = audio.createOscillator();
        const volume = audio.createGain();
        tone.frequency.setValueAtTime(high ? 1320 : 880, start);
        volume.gain.setValueAtTime(0.0001, start);
        volume.gain.exponentialRampToValueAtTime(0.12, start + 0.01);
        volume.gain.exponentialRampToValueAtTime(0.0001, start + (high ? 1.1 : 0.6));
        tone.connect(volume).connect(audio.destination);
        tone.start(start);
        tone.stop(start + 1.2);
    }

    async function update() {
        const mine = round;
        try {
            if (!document.hidden) {
                const address = dialog.dataset.liveMap + (cursor === null ? '' : `?after=${cursor}`);
                const response = await fetch(address, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error(response.status);
                const data = await response.json();
                if (mine !== round) return;
                problem.hidden = true;
                const starting = cursor === null;
                cursor = data.cursor;
                shown = data.places;
                count.textContent = `${data.visitors} besøkende akkurat nå`;
                number.textContent = count.textContent;
                sessions = data.sessions;
                draw();
                // Hits are processed in groups. Play them with the pauses they really had.
                const first = data.hits[0]?.at;
                if (starting) {
                    if (data.hits.length) log.replaceChildren();
                    data.hits.forEach(tell);
                } else data.hits.forEach((hit, i) => waiting.push(setTimeout(() => ping(hit), Math.min(9000, (hit.at - first) * 1000 + i * 150))));
            }
        } catch {
            if (mine !== round) return;
            problem.hidden = false;
        }
        if (mine === round) timer = setTimeout(update, POLL);
    }

    async function loadLand() {
        if (land.childElementCount) return;
        try {
            const shapes = await (await fetch(landUrl)).json();
            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('d', shapes.join(''));
            land.replaceChildren(path);
        } catch {
            // The markers and the list still work without the land.
        }
    }

    opener.addEventListener('click', () => {
        dialog.showModal();
        round++;
        cursor = null;
        only = null;
        drawn = '';
        fit();
        loadLand();
        update();
    });
    dialog.addEventListener('close', () => {
        round++;
        clearTimeout(timer);
        waiting.forEach(clearTimeout);
        waiting = [];
        markers.replaceChildren();
    });
    // A press on the dimmed page outside closes it.
    dialog.addEventListener('mousedown', (event) => {
        const { left, right, top, bottom } = dialog.getBoundingClientRect();
        if (event.target === dialog && (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom)) dialog.close();
    });
    views.forEach((button) => button.addEventListener('click', () => {
        chosen = button;
        markers.replaceChildren(); // Rings belong to the old view.
        fit();
    }));
    all.addEventListener('click', () => choose(null));
    sound.addEventListener('click', () => {
        const on = !audio;
        if (on) {
            audio = new AudioContext();
            play(false);
        } else {
            audio.close();
            audio = null;
        }
        sound.setAttribute('aria-pressed', on);
        sound.title = on ? 'Slå av lyden' : 'Slå på lyden';
    });
    new ResizeObserver(() => dialog.open && fit()).observe(area);
}
