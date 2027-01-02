const store = document.querySelector('[data-remember-url]');
let waiting = {};
let timer;

function send() {
    clearTimeout(timer);
    if (!Object.keys(waiting).length) return;
    const body = JSON.stringify(waiting);
    waiting = {};
    // Goes through even when the page is on its way out. A choice that is not kept is no reason to disturb anyone.
    fetch(store.dataset.rememberUrl, {
        method: 'PATCH',
        keepalive: true,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': store.dataset.token },
        body,
    }).catch(() => {});
}

/** Keep a choice for next time. Does nothing on shared pages, where nobody is signed in. */
export function remember(choices) {
    if (!store) return;
    waiting = { ...waiting, ...choices, ...(choices.tabs && { tabs: [...(waiting.tabs ?? []), ...choices.tabs] }) };
    clearTimeout(timer);
    timer = setTimeout(send, 150);
}

export function mountRemember() {
    if (!store) return;
    if (store.dataset.address) history.replaceState(history.state, '', store.dataset.address + location.hash);
    // Only what is picked here is kept, not what a link from elsewhere happens to show.
    document.addEventListener('click', (event) => {
        const choice = event.target.closest('[data-remember]');
        if (!choice?.href) return;
        remember(JSON.parse(choice.dataset.remember));
        send();
    });
    document.querySelectorAll('[data-remember-dates]').forEach((form) => {
        form.addEventListener('submit', () => {
            remember({ from: form.elements.from.value, to: form.elements.to.value });
            send();
        });
    });
    addEventListener('pagehide', send);
}
