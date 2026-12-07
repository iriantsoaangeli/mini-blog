// L'ordre compte : on fixe le thème avant de charger la librairie
import '../modules/demon-sword-init.js';
import '../../lib/demon-sword/demon-sword.js'; // balise <ds-icon>
const duel = document.querySelector('[data-duel]');
/**
 * Affiche une face. La face cachée et son panneau ne sont plus atteignables au clavier.
 * Si .duel porte data-url-login / data-url-signup, l'adresse suit
 * (un rafraîchissement rouvre la bonne face).
 */
function montrer(cote, focus = false) {
    if (!duel)
        return;
    duel.dataset.cote = cote;
    const autre = cote === 'login' ? 'signup' : 'login';
    duel.querySelector(`[data-face="${cote}"]`).inert = false;
    duel.querySelector(`[data-face="${autre}"]`).inert = true;
    duel.querySelector(`[data-panneau="vers-${autre}"]`).inert = false;
    duel.querySelector(`[data-panneau="vers-${cote}"]`).inert = true;
    const url = duel.dataset[cote === 'login' ? 'urlLogin' : 'urlSignup'];
    if (url && location.pathname !== url)
        history.replaceState(null, '', url);
    if (focus) {
        duel.querySelector(`[data-face="${cote}"] input:not([type="hidden"])`)
            ?.focus({ preventScroll: true });
    }
}
if (duel) {
    montrer(duel.dataset.cote === 'signup' ? 'signup' : 'login');
    // Boutons / liens qui changent de face (sans JS, un lien <a href="/signup"> marche quand même)
    document.querySelectorAll('[data-montrer]').forEach((bouton) => {
        bouton.addEventListener('click', (event) => {
            event.preventDefault();
            montrer(bouton.dataset.montrer === 'signup' ? 'signup' : 'login', true);
            if (!duel.contains(bouton))
                duel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });
}
// Afficher / masquer le mot de passe : <button data-voir-mdp aria-controls="id-du-champ">
document.querySelectorAll('[data-voir-mdp]').forEach((bouton) => {
    const champ = document.getElementById(bouton.getAttribute('aria-controls') ?? '');
    if (!champ)
        return;
    bouton.addEventListener('click', () => {
        const visible = champ.type === 'text';
        champ.type = visible ? 'password' : 'text';
        bouton.textContent = visible ? 'Afficher' : 'Masquer';
        bouton.setAttribute('aria-pressed', String(!visible));
    });
});
// Comptes de test : <button data-remplir data-email="..." data-password="...">
document.querySelectorAll('[data-remplir]').forEach((bouton) => {
    bouton.addEventListener('click', () => {
        const face = duel?.querySelector('[data-face="login"]');
        if (!face)
            return;
        montrer('login');
        face.querySelector('input[name="email"]').value = bouton.dataset.email ?? '';
        face.querySelector('input[name="password"]').value = bouton.dataset.password ?? '';
        face.querySelector('button[type="submit"]')?.focus({ preventScroll: true });
        duel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
});
// Lien « Compte de test » du haut : ouvre le <details> du bas et y descend
const blocTests = document.querySelector('#comptes-test');
document.querySelectorAll('[data-ouvrir-tests]').forEach((lien) => {
    lien.addEventListener('click', (event) => {
        if (!blocTests)
            return;
        event.preventDefault();
        blocTests.open = true;
        blocTests.scrollIntoView({ behavior: 'smooth', block: 'start' });
        blocTests.querySelector('.compte-test')?.focus({ preventScroll: true });
    });
});
