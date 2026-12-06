export function initFiltres() {
    document.addEventListener('change', (event) => {
        const champ = event.target;
        if (!(champ instanceof HTMLInputElement || champ instanceof HTMLSelectElement)) {
            return;
        }
        const form = champ.form;
        if (form && form.hasAttribute('data-auto-submit')) {
            form.requestSubmit();
        }
    });
}
