export function initFiltres(): void {
    document.addEventListener('change', (event: Event) => {
        const champ = event.target;
        if (!(champ instanceof HTMLInputElement || champ instanceof HTMLSelectElement)) {
            return;
        }

        const form = champ.form;
        if (form && form.hasAttribute('data-auto-submit')) {
            form.requestSubmit();
        }
    })
}