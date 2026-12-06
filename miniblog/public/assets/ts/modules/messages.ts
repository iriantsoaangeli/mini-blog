export function initMessages(): void {
    document.addEventListener('click', (event: MouseEvent) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const bouton = event.target.closest('.message__fermer');
        bouton?.closest('.message')?.remove();
    })
}