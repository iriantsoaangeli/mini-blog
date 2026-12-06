export function initConfirmation(): void {
    document.addEventListener('submit', (event: SubmitEvent) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const message = form.dataset.confirm;
        if (message && !confirm(message)) {
            event.preventDefault();
            return;
        }

        window.setTimeout( () => {
            form.querySelectorAll<HTMLButtonElement>('button[type="submit"], button:not([type])')
            .forEach( (bouton) => {
                bouton.disabled = true;
            });
        }, 0);
    });
}