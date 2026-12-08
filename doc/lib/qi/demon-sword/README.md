# Demon Sword UI

Thème sombre **Bloodshot Demon King** / thème clair **Blue Moon Sword Master**, avec boutons, icônes liées au thème, interrupteur animé, et deux styles globaux activables : **neumorphisme** et **glassmorphisme** (`false` par défaut).

## Fichiers
- `demon-sword.css` : thèmes, boutons, cartes, pastilles d'icônes, interrupteur, styles néo/verre
- `demon-sword.js` : API + web components `<ds-theme-toggle>` et `<ds-icon>`
- `demo.html` : page d'exemple (ouvre-la via un serveur local, ex. `npx serve`)

## Intégration

### HTML / PHP (CodeIgniter, FlightPHP…)
```html
<link rel="stylesheet" href="/demon-sword/demon-sword.css">
<script type="module" src="/demon-sword/demon-sword.js"></script>

<ds-theme-toggle></ds-theme-toggle>
<button class="ds-btn ds-btn--primary"><ds-icon name="aura"></ds-icon> Invoquer</button>
```

### Vue (Vite / Ionic Vue)
```js
// main.js
import './demon-sword/demon-sword.css';
import { initTheme } from './demon-sword/demon-sword.js';
initTheme({ neumorphism: false, glassmorphism: true });
```
```js
// vite.config.js : déclarer les balises ds-* comme web components
vue({ template: { compilerOptions: { isCustomElement: tag => tag.startsWith('ds-') } } })
```

### React
```jsx
import './demon-sword/demon-sword.css';
import { toggleTheme, setStyle } from './demon-sword/demon-sword.js';

<ds-theme-toggle />
<button className="ds-btn ds-btn--primary" onClick={() => setStyle({ glassmorphism: true })}>Verre</button>
```

## Styles globaux : neumorphisme / glassmorphisme
Ces options changent l'apparence de **tous** les composants (cartes, boutons, pastilles, interrupteur). Elles valent `false` par défaut.

**Par HTML** (sans JS) :
```html
<html data-theme="demon" data-neu="false" data-glass="true">
```

**Par JS** :
```js
setStyle({ neumorphism: true });                       // active le néo
setStyle({ glassmorphism: true, neumorphism: false }); // verre seul
getStyle();  // { neumorphism: false, glassmorphism: true }
```
Les deux peuvent être actifs ensemble (verre + ombres douces).
Pour bien voir le verre, il faut quelque chose derrière : mets la classe `ds-backdrop` sur `<body>` ou sur un conteneur.

## API complète
```js
import {
  THEMES, initTheme, setTheme, toggleTheme, getTheme,
  setStyle, getStyle, onThemeChange, icon, icons, themedIcons
} from './demon-sword.js';

initTheme({ defaultTheme: 'demon', neumorphism: false, glassmorphism: false });
setTheme('sword');           // 'demon' | 'sword'
toggleTheme();               // renvoie le nouveau thème
const off = onThemeChange(({ theme, neumorphism, glassmorphism }) => { /* ... */ });
el.innerHTML = icon('emblem');  // SVG en chaîne (suit le thème actuel)
```
Le choix du thème et des styles est enregistré dans le navigateur. Priorité au démarrage : options de `initTheme` > attributs `data-*` du `<html>` > choix enregistré > défaut.

## Composants
| Classe | Rôle |
|---|---|
| `ds-btn` | base des boutons |
| `ds-btn--primary` / `--accent` / `--ghost` / `--soft` | variantes |
| `ds-btn--icon` | bouton carré/rond pour une seule icône |
| `ds-btn--sm` / `--lg` | tailles |
| `ds-card` | carte / conteneur |
| `ds-badge` / `ds-badge--lg` | pastille d'icône (hexagone côté démon, cercle côté épée) |
| `ds-backdrop` | fond décoratif (utile pour le verre) |

Position de l'icône dans un bouton : mets `<ds-icon>` **avant** le texte pour une icône en tête, **après** pour une icône en fin (elle glisse au survol, idéal pour `arrow`).

## Icônes
**Liées au thème** (changent toutes seules) :

| Nom | Demon King | Sword Master |
|---|---|---|
| `emblem` | demon-crown | sword |
| `celestial` | blood-moon | blue-moon |
| `aura` | hellfire | slash |
| `guard` | fang-skull | moon-shield |
| `sigil` | bloodshot-eye | crossed-swords |

**Fixes** : `demon-crown`, `bloodshot-eye`, `blood-moon`, `hellfire`, `fang-skull`, `sword`, `crossed-swords`, `blue-moon`, `moon-shield`, `slash`, `sparkle`, `arrow`, `check`, `close`, `plus`.

Taille personnalisée : `<ds-icon name="sword" size="2rem"></ds-icon>`.

## Éviter le flash au chargement
À mettre dans le `<head>`, avant le CSS :
```html
<script>try{var d=document.documentElement,s=JSON.parse(localStorage.getItem('ds-style')||'{}');d.dataset.theme=localStorage.getItem('ds-theme')||(matchMedia('(prefers-color-scheme: light)').matches?'sword':'demon');d.dataset.neu=!!s.neumorphism;d.dataset.glass=!!s.glassmorphism}catch(e){}</script>
```

## Personnaliser
- Couleurs, dégradés, `--ds-radius`, `--ds-font` : variables `--ds-*` en haut du CSS.
- Vitesse de l'interrupteur : `--_dur` dans `.ds-toggle` (1.1s par défaut).
