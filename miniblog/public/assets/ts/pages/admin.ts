// Textes dans la langue du user : app/lang/<code>.php, clés « graphique.* », « publication.* » et « date.* »
interface Textes {
    semaines_vides: string;
    calendrier: string;
    calendrier_aria: string;
    jour: string;
    heures_vides: string;
    pic: string;
    heure_detail: string;
    heure: string;
    heures_aria: string;
    heures_aria_vide: string;
    un: string;
    plusieurs: string;
    mois: string[];
    moisCourts: string[];
    jours: string[];
    joursCourts: string[];
}

interface DonneesTableauDeBord {
    aujourdhui: string;
    debut: string;
    fin: string;
    courbes: number[][];
    calendrier: { fin: string; semaines: number; jours: Record<string, number> };
    heures: number[];
    textes: Textes;
}

const SVG = 'http://www.w3.org/2000/svg';
const MOIS_COURT = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const MOIS_LONG = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const JOURS = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

function element<K extends keyof HTMLElementTagNameMap>(balise: K, classe = '', texte?: string): HTMLElementTagNameMap[K] {
    const e = document.createElement(balise);
    if (classe) e.className = classe;
    if (texte !== undefined) e.textContent = texte;
    return e;
}

function svg(balise: string, attributs: Record<string, string | number>): SVGElement {
    const e = document.createElementNS(SVG, balise);
    for (const [nom, valeur] of Object.entries(attributs)) e.setAttribute(nom, String(valeur));
    return e;
}

// « 2026-12-11 » ou « 2026-12-11 14:05:00 » → Date en heure du navigateur
function lireDate(texte: string): Date {
    const [jour, heure = '00:00:00'] = texte.split(' ');
    const [a, m, j] = jour.split('-').map(Number);
    const [h, mi, s] = heure.split(':').map(Number);
    return new Date(a, m - 1, j, h || 0, mi || 0, s || 0);
}

function cle(d: Date): string {
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

// Remplace les %s et %d du texte, dans l'ordre
function remplir(texte: string, ...valeurs: (string | number)[]): string {
    let i = 0;
    return texte.replace(/%[sd]/g, () => String(valeurs[i++]));
}

// « 1 publication », « 3 publications » : la règle du pluriel dépend de la langue de la page
function compter(n: number, textes: Textes): string {
    const regle = new Intl.PluralRules(document.documentElement.lang);
    return remplir(regle.select(n) === 'one' ? textes.un : textes.plusieurs, n);
}

function dessinerCourbes(courbes: number[][]): void {
    document.querySelectorAll<SVGSVGElement>('[data-courbe]').forEach((boite) => {
        const serie = courbes[Number(boite.dataset.courbe)] ?? [];
        boite.replaceChildren();
        if (serie.length < 2) return;

        const max = Math.max(...serie);
        const min = Math.min(...serie);
        const points = serie.map((v, i) => [2 + (i * 92) / (serie.length - 1), 28 - (24 * (v - min)) / (max - min || 1)]);
        const dernier = points[points.length - 1];

        boite.append(
            svg('path', { d: points.map((p, i) => `${i ? 'L' : 'M'}${p[0].toFixed(1)} ${p[1].toFixed(1)}`).join(' ') }),
            svg('circle', { cx: dernier[0], cy: dernier[1], r: 2.5 }),
        );
    });
}

function dessinerCalendrier(donnees: DonneesTableauDeBord): void {
    const grille = document.querySelector<HTMLElement>('[data-calendrier]');
    const legende = document.querySelector<HTMLElement>('[data-calendrier-legende]');
    if (!grille) return;

    const { semaines, jours: parJour } = donnees.calendrier;
    const aujourdhui = lireDate(donnees.aujourdhui);
    const debut = lireDate(donnees.debut);
    const fin = lireDate(donnees.fin);

    // Le calendrier finit avec la semaine du dernier jour de la période
    const dernier = lireDate(donnees.calendrier.fin);
    const premier = new Date(dernier);
    premier.setDate(dernier.getDate() - ((dernier.getDay() + 6) % 7) - (semaines - 1) * 7);

    const cases: { date: Date; nb: number | null; dansPeriode: boolean }[] = [];
    for (let i = 0; i < semaines * 7; i++) {
        const date = new Date(premier);
        date.setDate(premier.getDate() + i);
        const lendemain = new Date(date);
        lendemain.setDate(date.getDate() + 1);
        cases.push({
            date,
            nb: date > aujourdhui ? null : (parJour[cle(date)] ?? 0),
            dansPeriode: date < fin && lendemain > debut,
        });
    }

    const max = Math.max(0, ...cases.map((c) => c.nb ?? 0));
    const total = cases.filter((c) => c.dansPeriode).reduce((somme, c) => somme + (c.nb ?? 0), 0);
    // Niveaux relatifs au jour le plus actif : un petit blog a aussi des cases foncées
    const niveau = (nb: number): number => (nb === 0 || max === 0 ? 0 : Math.min(4, Math.ceil((nb / max) * 4)));
    const texteParDefaut = max === 0
        ? 'Aucune publication sur ces semaines.'
        : `${pluriel(total, 'publication')} sur la période. Survolez une case pour le détail du jour.`;
    const dire = (texte: string): void => { if (legende) legende.textContent = texte; };

    grille.style.setProperty('--semaines', String(semaines));
    grille.replaceChildren(element('span'));
    for (let s = 0; s < semaines; s++) {
        const mois = cases[s * 7].date.getMonth();
        const moisPrecedent = s ? cases[(s - 1) * 7].date.getMonth() : -1;
        grille.append(element('span', 'calendrier__mois', mois !== moisPrecedent ? MOIS_COURT[mois] : ''));
    }

    const libellesLignes = ['Lun.', '', 'Mer.', '', 'Ven.', '', 'Dim.'];
    for (let ligne = 0; ligne < 7; ligne++) {
        grille.append(element('span', 'calendrier__jour', libellesLignes[ligne]));
        for (let s = 0; s < semaines; s++) {
            const c = cases[s * 7 + ligne];
            const div = element('div', 'calendrier__case');
            if (c.nb === null) {
                div.classList.add('est-futur');
            } else {
                const texte = `${JOURS[ligne]} ${c.date.getDate()} ${MOIS_LONG[c.date.getMonth()]} : ${pluriel(c.nb, 'publication')}`;
                div.dataset.niveau = String(niveau(c.nb));
                div.title = texte;
                if (!c.dansPeriode) div.classList.add('est-hors');
                div.addEventListener('mouseenter', () => dire(texte));
            }
            grille.append(div);
        }
    }

    grille.addEventListener('mouseleave', () => dire(texteParDefaut));
    grille.setAttribute('role', 'img');
    grille.setAttribute('aria-label', `Calendrier des publications sur ${semaines} semaines : ${pluriel(total, 'publication')} sur la période.`);
    dire(texteParDefaut);

    // Sur petit écran, on montre d'abord la fin (la période choisie)
    const defilement = grille.parentElement;
    if (defilement && defilement.scrollWidth > defilement.clientWidth) defilement.scrollLeft = defilement.scrollWidth;
}

// Barre aux coins du haut arrondis, posée sur la ligne de base
function cheminBarre(x: number, largeur: number, haut: number, base: number, r = 3): string {
    const rr = Math.min(r, base - haut, largeur / 2);
    return `M${x} ${base} L${x} ${haut + rr} Q${x} ${haut} ${x + rr} ${haut} `
        + `L${x + largeur - rr} ${haut} Q${x + largeur} ${haut} ${x + largeur} ${haut + rr} L${x + largeur} ${base} Z`;
}

function dessinerHeures(heures: number[]): void {
    const boite = document.querySelector<SVGSVGElement>('[data-heures]');
    const legende = document.querySelector<HTMLElement>('[data-heures-legende]');
    if (!boite) return;

    // viewBox 640 × 200 (16.1) : à peu près la largeur affichée, le texte reste à 12px
    const GAUCHE = 32, DROITE = 636, HAUT = 10, BASE = 172;
    const valeurs = Array.from({ length: 24 }, (_, i) => heures[i] ?? 0);
    const pic = Math.max(...valeurs);
    const heurePic = valeurs.indexOf(pic);
    const pas = pic <= 4 ? 1 : pic <= 10 ? 2 : pic <= 25 ? 5 : pic <= 50 ? 10 : Math.ceil(pic / 50) * 10;
    const max = Math.max(pas, Math.ceil(pic / pas) * pas);
    const y = (v: number): number => BASE - ((BASE - HAUT) * v) / max;
    const colonne = (DROITE - GAUCHE) / 24;
    const largeur = colonne - 4;

    const texteParDefaut = pic === 0
        ? 'Aucune publication sur cette période.'
        : `Le pic se situe à ${heurePic} h (${pluriel(pic, 'publication')}). Survolez une barre pour le détail.`;
    const dire = (texte: string): void => { if (legende) legende.textContent = texte; };

    boite.replaceChildren();
    for (let v = 0; v <= max; v += pas) {
        boite.append(svg('line', { class: 'heures__grille', x1: GAUCHE, x2: DROITE, y1: y(v), y2: y(v) }));
        const graduation = svg('text', { x: GAUCHE - 6, y: y(v) + 4, 'text-anchor': 'end' });
        graduation.textContent = String(v);
        boite.append(graduation);
    }

    valeurs.forEach((v, h) => {
        const x = GAUCHE + h * colonne + 2;
        const barre = svg('path', {
            class: `heures__barre${h === heurePic && v > 0 ? ' est-pic' : ''}`,
            d: v ? cheminBarre(x, largeur, y(v), BASE) : '',
        });
        const zone = svg('rect', { x: GAUCHE + h * colonne, y: HAUT, width: colonne, height: BASE - HAUT + 24, fill: 'transparent' });
        zone.addEventListener('mouseenter', () => {
            barre.classList.add('est-active');
            dire(`Entre ${h} h et ${h + 1} h : ${pluriel(v, 'publication')}`);
        });
        zone.addEventListener('mouseleave', () => {
            barre.classList.remove('est-active');
            dire(texteParDefaut);
        });
        boite.append(barre);
        if (h % 3 === 0) {
            const libelle = svg('text', { x: x + largeur / 2, y: BASE + 20, 'text-anchor': 'middle' });
            libelle.textContent = `${h} h`;
            boite.append(libelle);
        }
        boite.append(zone);
    });

    boite.setAttribute('aria-label', pic === 0 ? 'Aucune publication par heure' : `Publications par heure, pic à ${heurePic} h`);
    dire(texteParDefaut);
}

const brut = document.getElementById('donnees-tableau-de-bord')?.textContent;
if (brut) {
    const donnees = JSON.parse(brut) as DonneesTableauDeBord;
    dessinerCourbes(donnees.courbes);
    dessinerCalendrier(donnees);
    dessinerHeures(donnees.heures);
}
