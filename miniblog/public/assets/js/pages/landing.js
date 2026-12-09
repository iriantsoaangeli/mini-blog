"use strict";
const carte = document.querySelector('[data-auth]');
/**
 * Affiche une face. La face cachée et son panneau ne sont plus atteignables au clavier.
 * Si .auth porte data-url-login / data-url-signup, l'adresse suit
 * (un rafraîchissement rouvre la bonne face).
 */
function montrer(cote, focus = false) {
    if (!carte)
        return;
    carte.dataset.cote = cote;
    const autre = cote === 'login' ? 'signup' : 'login';
    carte.querySelector(`[data-face="${cote}"]`).inert = false;
    carte.querySelector(`[data-face="${autre}"]`).inert = true;
    carte.querySelector(`[data-panneau="vers-${autre}"]`).inert = false;
    carte.querySelector(`[data-panneau="vers-${cote}"]`).inert = true;
    const url = carte.dataset[cote === 'login' ? 'urlLogin' : 'urlSignup'];
    if (url && location.pathname !== url)
        history.replaceState(null, '', url);
    document.querySelectorAll('.entete__lien[data-montrer]').forEach((lien) => {
        if (lien.dataset.montrer === cote)
            lien.setAttribute('aria-current', 'page');
        else
            lien.removeAttribute('aria-current');
    });
    if (focus) {
        carte.querySelector(`[data-face="${cote}"] input:not([type="hidden"])`)
            ?.focus({ preventScroll: true });
    }
}
if (carte) {
    montrer(carte.dataset.cote === 'signup' ? 'signup' : 'login');
    // Boutons / liens qui changent de face (sans JS, un lien <a href="/signup"> marche quand même)
    document.querySelectorAll('[data-montrer]').forEach((bouton) => {
        bouton.addEventListener('click', (event) => {
            event.preventDefault();
            montrer(bouton.dataset.montrer === 'signup' ? 'signup' : 'login', true);
            if (!carte.contains(bouton))
                carte.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });
}
// Afficher / masquer le mot de passe : partials/voir-mdp.php (<button data-voir-mdp aria-controls="id">)
document.querySelectorAll('[data-voir-mdp]').forEach((bouton) => {
    const champ = document.getElementById(bouton.getAttribute('aria-controls') ?? '');
    if (!champ)
        return;
    bouton.addEventListener('click', () => {
        const visible = champ.type === 'text';
        champ.type = visible ? 'password' : 'text';
        // On ne touche pas au contenu (l'icône SVG) : seulement l'état et le libellé
        const libelle = visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe';
        bouton.setAttribute('aria-pressed', String(!visible));
        bouton.setAttribute('aria-label', libelle);
        bouton.title = libelle;
    });
});
// Comptes de test : <button data-remplir data-email="..." data-password="...">
document.querySelectorAll('[data-remplir]').forEach((bouton) => {
    bouton.addEventListener('click', () => {
        const face = carte?.querySelector('[data-face="login"]');
        if (!face)
            return;
        montrer('login');
        face.querySelector('input[name="email"]').value = bouton.dataset.email ?? '';
        face.querySelector('input[name="password"]').value = bouton.dataset.password ?? '';
        face.querySelector('button[type="submit"]')?.focus({ preventScroll: true });
        carte.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
});
