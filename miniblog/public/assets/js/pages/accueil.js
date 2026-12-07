"use strict";
const zone = document.querySelector('.partage textarea');
function ajusterHauteur(textarea) {
    textarea.style.height = 'auto';
    textarea.style.height = `${textarea.scrollHeight}px`;
}
if (zone) {
    ajusterHauteur(zone);
    zone.addEventListener('input', () => ajusterHauteur(zone));
}
// « Joindre une image » : affiche le nom du fichier choisi à côté du bouton
const champFichier = document.querySelector('.partage__fichier');
const nomFichier = document.querySelector('[data-fichier-nom]');
if (champFichier && nomFichier) {
    champFichier.addEventListener('change', () => {
        nomFichier.textContent = champFichier.files?.[0]?.name ?? '';
    });
}
