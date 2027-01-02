/**
 * A message in the corner. It closes with its button, and a confirmation also closes by itself
 * once there has been time to read it. The clock waits while someone points at it, has focus in it
 * or looks at another tab.
 */
export function mountToast(toast) {
    const text = toast.querySelector('p');
    let timer;

    const stop = () => clearTimeout(timer);
    const close = () => {
        stop();
        if (toast.contains(document.activeElement)) document.getElementById('content')?.focus({ preventScroll: true });
        toast.classList.add('closing');
        Promise.allSettled(toast.getAnimations().map((animation) => animation.finished)).then(() => toast.remove());
    };
    const start = () => {
        stop();
        if (toast.dataset.toast !== 'status' || document.hidden || toast.matches(':hover, :focus-within')) return;
        timer = setTimeout(close, (toast.querySelector('form') ? 10000 : 5000) + text.textContent.length * 60);
    };

    toast.querySelector('.toast-close').addEventListener('click', close);
    toast.addEventListener('pointerenter', stop);
    toast.addEventListener('pointerleave', start);
    toast.addEventListener('focusin', stop);
    toast.addEventListener('focusout', () => setTimeout(start));
    document.addEventListener('visibilitychange', start);
    start();

    // Screen readers often skip a message that was there when the page opened, so it is written once more.
    setTimeout(() => (text.textContent = text.textContent), 300);
}
