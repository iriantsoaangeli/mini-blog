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
