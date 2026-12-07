const zone = document.querySelector<HTMLTextAreaElement>('.partage textarea');

function ajusterHauteur(textarea: HTMLTextAreaElement): void {
    textarea.style.height = 'auto';
    textarea.style.height = `${textarea.scrollHeight}px`;
}

if (zone) {
    ajusterHauteur(zone);
    zone.addEventListener('input', () => ajusterHauteur(zone));
}
// « Joindre une image » : affiche le nom du fichier choisi à côté du bouton
const champFichier = document.querySelector<HTMLInputElement>('.partage__fichier');
const nomFichier = document.querySelector<HTMLElement>('[data-fichier-nom]');

if (champFichier && nomFichier) {
    champFichier.addEventListener('change', () => {
        nomFichier.textContent = champFichier.files?.[0]?.name ?? '';
    });
}
