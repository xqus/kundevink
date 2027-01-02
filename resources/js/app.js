import { mountChart } from './chart.js';
import { mountFilterBar } from './filter-bar.js';
import { mountFunnelForm } from './funnel-form.js';
import { mountList, mountListDialog } from './lists.js';
import { mountLiveMap } from './live-map.js';
import { mountRemember, remember } from './remember.js';
import { mountSavedView } from './saved-views.js';
import { mountToast } from './toasts.js';

mountRemember();
document.querySelectorAll('[data-chart]').forEach(mountChart);
document.querySelectorAll('[data-toast]').forEach(mountToast);

/* Our own login, registration and waiting list are counted by the server when they succeed, unless the browser stopped the tracking script. */
document.querySelectorAll('[data-counted]').forEach((input) => {
    input.form.addEventListener('submit', () => (input.value = window.siteEvent?.ready ? '1' : ''));
});

/* Suggest the time zone this computer uses. Some browsers still call it by an older name. */
document.querySelectorAll('[data-detect-timezone]').forEach((select) => {
    const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    const match = [...select.options].find((option) => option.value === zone || option.dataset.older === zone);
    if (match) match.selected = true;
});

/* On a phone the menu scrolls sideways: start with the current page in view. */
const nav = document.querySelector('.nav');
const current = nav?.querySelector('[aria-current]');
if (current) nav.scrollLeft = current.offsetLeft - nav.offsetLeft - (nav.clientWidth - current.offsetWidth) / 2;

/* Tabs: arrow keys move between them, as people using a keyboard expect. */
document.querySelectorAll('[role=tablist][data-panes]').forEach((list) => {
    const tabs = [...list.querySelectorAll('[role=tab]')];
    const select = (tab, focus) => {
        tabs.forEach((other) => {
            const active = other === tab;
            other.setAttribute('aria-selected', active);
            other.tabIndex = active ? 0 : -1;
            document.getElementById(other.getAttribute('aria-controls')).hidden = !active;
        });
        if ('rememberTab' in list.dataset) remember({ tabs: [tab.id.replace('tab-', '')] });
        if (focus) tab.focus();
    };
    list.addEventListener('click', (event) => {
        const tab = event.target.closest('[role=tab]');
        if (tab) select(tab);
    });
    list.addEventListener('keydown', (event) => {
        const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
        if (!step) return;
        event.preventDefault();
        select(tabs[(tabs.indexOf(document.activeElement) + step + tabs.length) % tabs.length], true);
    });
});

/* Menus close when you click elsewhere or press Escape. */
const menus = () => document.querySelectorAll('details.menu[open]');
document.addEventListener('click', (event) => {
    menus().forEach((menu) => menu.contains(event.target) || (menu.open = false));
});
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    menus().forEach((menu) => {
        menu.open = false;
        menu.querySelector('summary').focus();
    });
});

/* One key picks a period, as shown in the menu. Not while writing, in a dialog, or together with Ctrl and the like. */
document.querySelector('[data-live-shortcut]')?.addEventListener('click', () => {
    menus().forEach((menu) => (menu.open = false));
    document.querySelector('[data-open-map]')?.click();
});
document.addEventListener('keydown', (event) => {
    if (event.ctrlKey || event.metaKey || event.altKey || event.repeat || event.key.length !== 1) return;
    if (event.target.closest('input, select, textarea, [contenteditable]') || document.querySelector('dialog[open]')) return;
    const choice = [...document.querySelectorAll('[data-key]')].find((item) => item.dataset.key === event.key.toUpperCase());
    if (!choice) return;
    event.preventDefault();
    choice.click();
});

document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        const code = button.parentElement.querySelector('pre');
        try {
            await navigator.clipboard.writeText(code.textContent.trim());
            button.textContent = 'Kopiert';
        } catch {
            getSelection().selectAllChildren(code);
            button.textContent = 'Markert';
        }
        setTimeout(() => (button.textContent = 'Kopier'), 2000);
    });
});

document.querySelectorAll('[data-submit-on-change]').forEach((input) => {
    input.addEventListener('change', () => input.form.requestSubmit());
});

/* The number of people on the site right now. */
document.querySelectorAll('[data-live]').forEach((element) => {
    setInterval(async () => {
        if (document.hidden) return;
        try {
            const response = await fetch(element.dataset.live, { headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const { visitors } = await response.json();
            element.textContent = `${visitors} besøkende akkurat nå`;
        } catch {
            // Keep the last known number.
        }
    }, 30000);
});

/* Links from before the settings were split into pages. The part after # never reaches the server. */
const moved = document.querySelector('[data-moved-anchors]');
if (moved) {
    const address = JSON.parse(moved.dataset.movedAnchors)[location.hash.slice(1)];
    if (address) location.replace(address);
}

/* A dialog the server has opened: make the rest of the page wait for it. */
document.querySelectorAll('dialog[open][data-modal]').forEach((dialog) => {
    dialog.close();
    dialog.showModal();
});

document.querySelectorAll('[data-filter-bar]').forEach(mountFilterBar);
document.querySelectorAll('[data-saved-view]').forEach(mountSavedView);
document.querySelector('[data-start-filter]')?.addEventListener('click', (event) => {
    event.target.closest('details').open = false;
    document.querySelector('[data-open-filter]').click();
});
document.querySelectorAll('[data-list]').forEach(mountList);
document.querySelectorAll('[data-funnel-form]').forEach(mountFunnelForm);
const listDialog = document.querySelector('[data-list-dialog]');
if (listDialog) mountListDialog(listDialog);

const map = document.querySelector('[data-live-map]');
if (map) {
    const opener = document.querySelector('[data-open-map]');
    mountLiveMap(map, opener, opener.querySelector('[data-live]'));
}

/* Search in the list of sites. */
document.querySelectorAll('[data-search]').forEach((input) => {
    const rows = [...document.querySelectorAll(input.dataset.search)];
    const none = document.getElementById(input.dataset.none);
    input.addEventListener('input', () => {
        const words = input.value.trim().toLowerCase();
        rows.forEach((row) => (row.hidden = !row.dataset.words.includes(words)));
        none.hidden = rows.some((row) => !row.hidden);
    });
});
