import landUrl from './map.json?url';

/* The map over visitors right now. The land is our own file, so nothing is fetched from others. */

// The drawing is 36000 wide, in the Mercator projection.
const x = (lon) => (lon + 180) * 100;
const y = (lat) => 18000 - (Math.log(Math.tan(Math.PI / 4 + (Math.max(-58, Math.min(83.6, lat)) * Math.PI) / 360)) * 18000) / Math.PI;

// West, south, east, north.
const VIEWS = { norge: [3, 57.6, 32, 71.4], europa: [-25, 34, 45, 71.5], verden: [-170, -56, 180, 78] };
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
    const [area, land, markers, places, log, count, problem, sound] = ['area', 'land', 'markers', 'places', 'log', 'count', 'problem', 'sound'].map(find);
    const views = [...dialog.querySelectorAll('[data-view]')];
    let shown = [];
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
        const name = chosen ?? (['norge', 'europa'].find((view) => placed.every((place) => inside(VIEWS[view], place))) ?? 'verden');
        const [west, south, east, north] = VIEWS[name];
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
        views.forEach((button) => button.setAttribute('aria-pressed', button.dataset.view === name));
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
        const edge = area.getBoundingClientRect().right;
        const taken = [];
        shown.filter((place) => place.lat !== null).forEach((place) => {
            const node = element('div', 'spot');
            node.style.setProperty('--size', `${Math.min(34, 12 + 4 * Math.sqrt(place.visitors - 1))}px`);
            const label = element('span', '', place.visitors > 1 ? `${place.name} ${place.visitors}` : place.name);
            node.append(label);
            if (!put(node, place)) return;
            if (label.getBoundingClientRect().right > edge) node.classList.add('left');
            // The busiest places come first. A name that would cover another is only in the list.
            const mine = label.getBoundingClientRect();
            if (taken.some((other) => mine.left < other.right && mine.right > other.left && mine.top < other.bottom && mine.bottom > other.top)) label.remove();
            else taken.push(mine);
        });
    }

    function drawPlaces() {
        places.replaceChildren(...shown.map((place) => {
            const row = element('li');
            row.dataset.key = place.key;
            row.append(element('span', place.lat === null ? 'muted' : '', place.name), element('strong', '', place.visitors));
            return row;
        }));
        if (!shown.length) places.append(element('li', 'muted', 'Ingen er innom akkurat nå. Kartet oppdaterer seg selv.'));
    }

    /* One hit: a ring on the map, or only in the list when the place is unknown */
    function ping(hit) {
        if (hit.lat !== null) {
            const ring = element('div', `ping${hit.kundevink ? ' warm' : ''}`);
            if (put(ring, hit)) setTimeout(() => ring.remove(), still.matches ? 1500 : 2400);
        }
        const row = places.querySelector(`[data-key="${CSS.escape(hit.key)}"]`);
        if (row) {
            row.classList.remove('hit');
            void row.offsetWidth; // Start the highlight again when hits come close together.
            row.classList.add('hit');
        }
        log.querySelector('[data-empty]')?.remove();
        const line = element('li');
        line.append(element('span', 'muted', hit.time), element('span', hit.kundevink ? 'tag' : '', hit.text), element('span', 'muted', hit.name));
        log.prepend(line);
        while (log.children.length > 6) log.lastChild.remove();
        if (audio) play(hit.kundevink);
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
                const address = dialog.dataset.liveMap + (cursor === null ? '' : `?etter=${cursor}`);
                const response = await fetch(address, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error(response.status);
                const data = await response.json();
                if (mine !== round) return;
                problem.hidden = true;
                cursor = data.cursor;
                shown = data.places;
                count.textContent = `${data.visitors} besøkende akkurat nå`;
                number.textContent = count.textContent;
                drawPlaces();
                fit();
                // Hits are processed in groups. Play them with the pauses they really had.
                const first = data.hits[0]?.at;
                data.hits.forEach((hit, i) => waiting.push(setTimeout(() => ping(hit), Math.min(9000, (hit.at - first) * 1000 + i * 150))));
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
        chosen = button.dataset.view;
        markers.replaceChildren(); // Rings belong to the old view.
        fit();
    }));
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
