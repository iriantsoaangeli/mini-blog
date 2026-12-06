const zone = document.querySelector<HTMLTextAreaElement>('.partage textarea');

function ajusterHauteur(textarea: HTMLTextAreaElement): void {
    textarea.style.height = 'auto';
    textarea.style.height = `${textarea.scrollHeight}px`;
}

if (zone) {
    ajusterHauteur(zone);
    zone.addEventListener('input', () => ajusterHauteur(zone));
}