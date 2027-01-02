import { remember } from './remember.js';

const HEIGHT = 300;
const DOT_STEP = 15;
const MAX_DOTS = 5;

/** The smallest round number at or above the value that divides into four whole steps. */
function niceMax(value) {
    if (value <= 4) return 4;
    const size = 10 ** Math.floor(Math.log10(value));
    for (const step of [1, 1.2, 1.6, 2, 2.4, 3, 4, 5, 6, 8, 10]) {
        const max = step * size;
        if (max >= value && Number.isInteger(max / 4)) return max;
    }
    return 4 * Math.ceil(value / 4);
}

const element = (name, className, style = {}, text) => {
    const node = document.createElement(name);
    node.className = className;
    Object.assign(node.style, style);
    if (text !== undefined) node.textContent = text;
    return node;
};

const duration = (seconds) => (seconds >= 60 ? `${+(seconds / 60).toFixed(1)} min`.replace('.', ',') : `${seconds} s`);
const axis = { share: (value) => `${String(+value.toFixed(1)).replace('.', ',')} %`, time: duration };

export function mountChart(card) {
    const { points, compare } = JSON.parse(card.querySelector('[data-points]').textContent);
    const plot = card.querySelector('.plot');
    const chart = card.querySelector('.chart');
    const tabs = [...card.querySelectorAll('[role=tab]')];
    const legend = card.querySelector('[data-legend-now]');
    const dotLegend = card.querySelector('[data-legend-dots]');
    const announcer = card.querySelector('[data-announce]');

    let metric = card.dataset.metric;
    let bars = card.dataset.chartStyle === 'bars';
    let scale = null;
    let active = null;
    // A line goes from edge to edge. Bars need half a day of room on each side.
    const edges = () => !bars && points.length > 1;
    const x = (index) => (edges() ? index / (points.length - 1) : (index + 0.5) / points.length) * 100;

    function draw() {
        const values = points.map((point) => point.values[metric]);
        const showDots = metric === 'leads';
        let max = niceMax(Math.max(0, ...values.flatMap((value) => [value.now ?? 0, value.before ?? 0])));
        // Leave room for the dots above the highest days.
        if (showDots) {
            const fits = () => points.every((point, index) => {
                const stack = Math.min(point.leads, MAX_DOTS);
                return HEIGHT * (1 - (values[index].now ?? 0) / max) >= stack * DOT_STEP + (stack ? 4 : 0);
            });
            while (!fits()) max = niceMax(max * 1.01 + 1);
        }
        scale = (value) => HEIGHT * (1 - value / max);

        const line = (key) => {
            const known = values.map((value, index) => [index, value[key]]).filter(([, value]) => value !== null);
            return known.map(([index, value], i) => `${i ? 'L' : 'M'}${x(index) * 10} ${scale(value)}`).join(' ');
        };
        const known = values.map((value, index) => (value.now === null ? -1 : index)).filter((index) => index >= 0);
        const grid = [0, 1, 2, 3, 4].map((step) => `<line x1="0" x2="1000" y1="${(step * HEIGHT) / 4}" y2="${(step * HEIGHT) / 4}" stroke="var(--line)" vector-effect="non-scaling-stroke"/>`).join('');
        const width = Math.min(1000 / points.length * 0.62, 60);
        const now = bars
            ? values.map((value, index) => (value.now ? `<rect x="${x(index) * 10 - width / 2}" width="${width}" y="${scale(value.now)}" height="${HEIGHT - scale(value.now)}" fill="var(--chart)"/>` : '')).join('')
            : `<path d="${line('now')} L${x(known.at(-1) ?? 0) * 10} ${HEIGHT} L${x(0) * 10} ${HEIGHT}Z" fill="var(--chart)" opacity=".13"/>
               <path d="${line('now')}" fill="none" stroke="var(--chart)" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>`;
        const before = compare ? `<path d="${line('before')}" fill="none" stroke="var(--chart-before)" stroke-width="1.5" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>` : '';

        plot.replaceChildren();
        plot.insertAdjacentHTML('beforeend', `<svg viewBox="0 0 1000 ${HEIGHT}" preserveAspectRatio="none" aria-hidden="true">${grid}${bars ? now + before : before + now}</svg>`);

        const format = axis[metric] ?? ((value) => value.toLocaleString('nb-NO'));
        for (let step = 0; step <= 4; step++) {
            plot.append(element('span', 'y', { top: `${(step * HEIGHT) / 4}px` }, format((max * (4 - step)) / 4)));
        }
        const room = Math.max(2, Math.floor(plot.clientWidth / 110));
        const every = Math.max(1, Math.ceil(points.length / room));
        points.forEach((point, index) => {
            if (index % every === 0) plot.append(element('span', 'x', { left: `${x(index)}%` }, point.short));
        });

        if (showDots) {
            points.forEach((point, index) => {
                const top = scale(values[index].now ?? 0);
                if (point.leads > MAX_DOTS) {
                    plot.append(element('span', 'lead-dot many', { left: `${x(index)}%`, top: `${top - 18}px` }, point.leads));
                    return;
                }
                for (let dot = 0; dot < point.leads; dot++) {
                    plot.append(element('span', 'lead-dot', { left: `${x(index)}%`, top: `${top - 14 - dot * DOT_STEP}px` }));
                }
            });
        }

        legend.textContent = showDots ? 'Besøkende' : tabs.find((tab) => tab.dataset.metric === metric).dataset.label;
        dotLegend.hidden = !showDots;
        if (active !== null) point(active);
    }

    function point(index, announce = false) {
        active = index;
        plot.querySelectorAll('.cross, .focus, .bubble').forEach((node) => node.remove());
        if (index === null) return;
        const { label, detail, leads, values } = points[index];
        const value = values[metric];
        const left = `${x(index)}%`;

        plot.append(element('div', 'cross', { left }));
        if (value.now !== null) plot.append(element('span', 'focus', { left, top: `${scale(value.now)}px` }));

        const bubble = element('div', 'bubble', x(index) < 55 ? { left: `calc(${left} + 14px)` } : { right: `calc(${100 - x(index)}% + 14px)` });
        const row = (name, number) => {
            const line = element('div', '');
            line.append(element('span', '', {}, name), element('strong', '', {}, number));
            return line;
        };
        bubble.append(element('b', '', {}, label), row(legend.textContent, value.nowText));
        if (compare && value.beforeText !== null) bubble.append(row(compare, value.beforeText));
        // A public page can leave out leads.
        if (leads !== undefined) bubble.append(row('Kundevink', leads), element('p', '', {}, detail));
        plot.append(bubble);
        if (plot.clientWidth < 520) Object.assign(bubble.style, { left: x(index) < 50 ? 'auto' : '0', right: x(index) < 50 ? '0' : 'auto' });
        if (announce) announcer.textContent = `${label}: ${legend.textContent} ${value.nowText}.${leads === undefined ? '' : ` Kundevink ${leads}. ${detail}.`}`;
    }

    plot.addEventListener('pointermove', (event) => {
        const box = plot.getBoundingClientRect();
        const share = (event.clientX - box.left) / box.width;
        const index = Math.min(points.length - 1, Math.max(0, edges() ? Math.round(share * (points.length - 1)) : Math.floor(share * points.length)));
        if (index !== active) point(index);
    });
    plot.addEventListener('pointerleave', () => point(null));
    chart.addEventListener('blur', () => point(null));
    chart.addEventListener('keydown', (event) => {
        const next = { ArrowRight: (active ?? -1) + 1, ArrowLeft: (active ?? points.length) - 1, Home: 0, End: points.length - 1 }[event.key];
        if (next === undefined) return;
        event.preventDefault();
        point(Math.min(points.length - 1, Math.max(0, next)), true);
    });

    const select = (tab, focus) => {
        metric = tab.dataset.metric;
        tabs.forEach((other) => {
            other.setAttribute('aria-selected', other === tab);
            other.tabIndex = other === tab ? 0 : -1;
        });
        // Keep the choice when the page is reloaded or shared.
        const url = new URL(location);
        url.searchParams.set('metric', metric);
        history.replaceState(null, '', url);
        remember({ metric });
        draw();
        if (focus) tab.focus();
    };
    tabs.forEach((tab) => {
        tab.addEventListener('click', () => select(tab));
        tab.addEventListener('keydown', (event) => {
            const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
            if (step) select(tabs[(tabs.indexOf(tab) + step + tabs.length) % tabs.length], true);
        });
    });
    card.querySelectorAll('[data-style]').forEach((button, _, all) => {
        button.addEventListener('click', () => {
            bars = button.dataset.style === 'bars';
            remember({ style: button.dataset.style });
            all.forEach((other) => other.setAttribute('aria-pressed', other === button));
            draw();
        });
    });

    new ResizeObserver(draw).observe(chart);
}
