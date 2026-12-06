export function initConfirmation() {
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        const message = form.dataset.confirm;
        if (message && !confirm(message)) {
            event.preventDefault();
            return;
        }
        window.setTimeout(() => {
            form.querySelectorAll('button[type="submit"], button:not([type])')
                .forEach((bouton) => {
                bouton.disabled = true;
            });
        }, 0);
    });
}
