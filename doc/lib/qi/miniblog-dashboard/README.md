# Tableau de bord miniblog — « Original »

Ordre de la page : **titre + filtre de période**, puis **4 cartes de chiffres** (valeur, mini-courbe, variation), puis le **calendrier des publications** (26 semaines), puis **« À quelle heure écrit-on ? »**.
PHP pour les données, TypeScript sans dépendance pour les graphiques.

## Arborescence
```
public/
  admin/dashboard.php        ← page d'exemple à adapter (connexion PDO + vue)
  dashboard/
    dashboard.css            ← styles (classes préfixées db-)
    dashboard.js             ← compilé depuis src/dashboard.ts
    exemple.php              ← démo qui marche vraiment (base SQLite en mémoire)
src/
  DashboardPeriod.php        ← le filtre : calcule la période à partir de l'URL
  DashboardRepository.php    ← requêtes SQL (MySQL/MariaDB, PostgreSQL ou SQLite)
  dashboard.ts               ← source TypeScript
views/
  dashboard.php              ← la vue HTML (à inclure dans ta page)
tsconfig.json
```

## Voir l'exemple
```bash
php -S localhost:8000 -t public
```
puis ouvre http://localhost:8000/dashboard/exemple.php. Le filtre fonctionne : les données d'exemple couvrent l'année écoulée jusqu'à maintenant. Ajoute `&titre=centre` à l'URL pour voir le titre centré.
(Il faut l'extension `pdo_sqlite`, présente dans la plupart des installations PHP.)

## Le filtre de période
Tout passe par l'URL, sans JavaScript : chaque bouton est un lien, donc l'URL peut être mise en favori et le bouton « précédent » du navigateur marche.

| Paramètre | Valeurs | Sens |
|---|---|---|
| `periode` | `jour`, `semaine` (défaut), `mois` | la durée |
| `mode` | `glissant` (défaut) | jusqu'à maintenant : 24 dernières heures, 7 derniers jours, 30 derniers jours |
|  | `calendaire` | depuis le début : depuis minuit, depuis lundi, depuis le 1er du mois |
| `decalage` | `0` (défaut), `-1`, `-2`… | 0 = période actuelle ; -1 = la précédente, etc. |

- **Le futur est bloqué** : `decalage` n'est jamais positif, et la flèche « suivante » est désactivée sur la période actuelle. Une période en cours s'arrête à maintenant.
- **Le passé est libre**, jusqu'à 520 périodes en arrière. S'il n'y a pas encore de données, les graphiques le disent.
- **Variations justes** : la période précédente a toujours la même durée écoulée. Par exemple, « décembre jusqu'au 11 » est comparé à « novembre jusqu'au 11 », et pas à tout novembre.
- Ce que le filtre change :
  - les 4 cartes (valeur à la fin de la période et variation) ;
  - les mini-courbes (par heure pour un jour, par jour sinon) ;
  - le graphique des heures ;
  - le calendrier : il se termine à la période choisie, et les jours hors période sont pâles.
- Valeurs invalides dans l'URL → valeurs par défaut.

## Brancher sur ta base
1. Ouvre `src/DashboardRepository.php` et adapte les constantes en haut (noms des tables `users` / `posts`, des colonnes `created_at`, `last_login_at`, `status`, et la valeur `suspended`).
2. Si tu as une colonne qui date la suspension (ex. `suspended_at`), mets-la dans `U_SUSPENDED_AT` : la carte « Suspendus » aura alors sa variation et sa mini-courbe.
3. Adapte la connexion PDO dans `public/admin/dashboard.php`, puis ouvre `/admin/dashboard.php` (ou `/admin/dashboard.php?periode=mois&mode=calendaire`).

La base (MySQL ou PostgreSQL) est détectée automatiquement par PDO.

## Titre à gauche ou au centre
`$dashboard['titleAlign'] = 'left';` ou `'center'`. Conseil : **à gauche**. Sur un tableau de bord, l'œil part du coin haut-gauche, et le titre s'aligne avec la première carte et les graphiques. Le centre convient mieux à une page de présentation.

## Format des données (si tu veux les produire autrement)
La vue attend :
```php
$dashboard = [
  'period' => DashboardPeriod::fromQuery($_GET),
  'range' => ['start' => '2026-12-04 09:15:00', 'end' => '2026-12-11 09:15:00'],
  'today' => '2026-12-11',
  'generatedAt' => '11/12/2026 09:15',
  'titleAlign' => 'left',
  'weeks' => 26,
  'kpis' => [
    ['label' => 'Utilisateurs', 'value' => '103', 'delta' => '+6', 'note' => 'ce mois', 'trend' => 'up', 'series' => [91, 92, 94, 103]],
    // trend : 'up' (vert), 'down' (rouge), 'flat' (gris) ; series : 2 points minimum, sinon pas de courbe
  ],
  'calendar' => ['end' => '2026-12-11', 'days' => ['2026-12-08' => 13, '2026-12-09' => 9]],  // jours absents = 0
  'hours' => [/* 24 entiers, index = heure */],
];
```

## Modifier le TypeScript
```bash
npm i -D typescript   # une fois
npx tsc               # recompile src/dashboard.ts → public/dashboard/dashboard.js
```

## Bon à savoir
- **Base vide** : les cartes affichent 0, le calendrier reste en cases claires et les légendes affichent « Aucune publication… ».
- **Couleurs du calendrier** : les niveaux sont calculés par rapport au jour le plus actif de la période. Un petit blog a donc lui aussi des cases foncées.
- **« Connectés »** : la base ne garde que la *dernière* connexion de chaque compte. La valeur est donc exacte pour la période en cours, mais pour une période passée, un membre revenu depuis n'est plus compté. Pour un historique exact, il faut une table de connexions (`user_id`, `logged_at`) : remplace alors la colonne dans `kpiConnected()`.
- **« Suspendus »** : sans colonne qui date la suspension, la carte affiche le total actuel quelle que soit la période.
- **Fuseau horaire** : les dates viennent de PHP (`date_default_timezone_set('Indian/Antananarivo')` si besoin) et de la base. Garde les deux sur le même fuseau.
- Toutes les couleurs sont des variables CSS en haut de `dashboard.css` (`--db-gold`, `--db-l0` à `--db-l4`…).
