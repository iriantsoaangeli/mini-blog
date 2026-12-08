// Fil d'Ariane : construit depuis l'URL et inséré en haut de <main class="page">.
// Le dernier maillon reprend le <h1> de la page (le serveur l'a déjà rendu).
// Pages absentes de la liste (accueil, landing) : pas de fil.

type Page = { motif: RegExp; libelle: (titre: string) => string };

const PAGES: Page[] = [
    { motif: /^\/publication\/\d+$/, libelle: (titre) => `Publication de ${titre}` },
    { motif: /^\/user\/\d+$/,        libelle: (titre) => titre },
    { motif: /^\/password\/forgot$/, libelle: () => 'Mot de passe oublié' },
    { motif: /^\/profil$/,           libelle: () => 'Profil' },
    { motif: /^\/admin$/,            libelle: () => 'Tableau de bord' },
    { motif: /^\/admin\/corbeille$/, libelle: () => 'Corbeille' },
];

// Lien « Accueil » : si on vient du fil, on garde ses filtres (?filtre=…&tri=…)
function lienAccueil(): string {
    try {
        const precedente = new URL(document.referrer);
        if (precedente.origin === location.origin && precedente.pathname === '/') {
            return '/' + precedente.search;
        }
    } catch {
        // pas de page précédente
    }
    return '/';
}

function maillon(libelle: string, href?: string): HTMLLIElement {
    const li = document.createElement('li');
    const element = document.createElement(href ? 'a' : 'span');
    element.textContent = libelle;
    if (href) {
        (element as HTMLAnchorElement).href = href;
    } else {
        element.setAttribute('aria-current', 'page');
    }
    li.append(element);
    return li;
}

export function initFilAriane(): void {
    const main = document.querySelector<HTMLElement>('main.page');
    const chemin = location.pathname.replace(/\/+$/, '') || '/';
    const page = PAGES.find((p) => p.motif.test(chemin));
    if (!main || !page) return;

    const titre = main.querySelector('h1')?.textContent?.trim() ?? '';

    const nav = document.createElement('nav');
    nav.className = 'fil-ariane capitales';
    nav.setAttribute('aria-label', "Fil d'Ariane");

    const liste = document.createElement('ol');
    liste.append(maillon('Accueil', lienAccueil()), maillon(page.libelle(titre)));
    nav.append(liste);

    main.prepend(nav);
}
