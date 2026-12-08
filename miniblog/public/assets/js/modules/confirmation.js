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
            form.setAttribute('aria-busy', 'true'); // affiche le cercle de chargement (global.css)
            form.querySelectorAll('button[type="submit"], button:not([type])')
                .forEach((bouton) => {
                bouton.disabled = true;
            });
        }, 0);
    });
    // Retour arrière du navigateur : la page revient du cache avec les boutons encore désactivés
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted)
            return;
        document.querySelectorAll('form[aria-busy="true"]').forEach((form) => {
            form.removeAttribute('aria-busy');
            form.querySelectorAll('button').forEach((bouton) => { bouton.disabled = false; });
        });
    });
}
