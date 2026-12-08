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
            form.setAttribute('aria-busy', 'true');   // affiche le cercle de chargement (global.css)
            form.querySelectorAll<HTMLButtonElement>('button[type="submit"], button:not([type])')
            .forEach( (bouton) => {
                bouton.disabled = true;
            });
        }, 0);
    });

    // Retour arrière du navigateur : la page revient du cache avec les boutons encore désactivés
    window.addEventListener('pageshow', (event: PageTransitionEvent) => {
        if (!event.persisted) return;
        document.querySelectorAll<HTMLFormElement>('form[aria-busy="true"]').forEach((form) => {
            form.removeAttribute('aria-busy');
            form.querySelectorAll<HTMLButtonElement>('button').forEach((bouton) => { bouton.disabled = false; });
        });
    });
}
