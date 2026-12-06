export function initMessages() {
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }
        const bouton = event.target.closest('.message__fermer');
        bouton?.closest('.message')?.remove();
    });
}
