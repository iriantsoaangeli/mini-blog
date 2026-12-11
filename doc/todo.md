# TODO — miniblog

Stack : Flight PHP + SQLite + session PHP. Site local uniquement (pas d'envoi d'e-mail).
Sources : `sujet.md`, `afaire/` (maquettes, schéma, metier.md).
Légende : `[ ]` à faire · `[x]` fait · `(?)` à confirmer.

## Décisions prises

| Sujet                             | Décision                                                                                             |
| --------------------------------- | ---------------------------------------------------------------------------------------------------- |
| Commentaires                      | Gardés                                                                                               |
| Pièce jointe                      | Oui : une image par publication (JPEG, PNG, WebP, 2 Mo max), voir guide §9.5                         |
| Maquettes                         | Figées : on ne les modifie plus, les écrans manquants sont codés directement                         |
| Statuts publication / commentaire | `publié`, `supprimé` (pas de modération a priori)                                                    |
| Activité utilisateur              | = statut du compte (`actif`, `suspendu`) ; « supprimer un user » = le suspendre                      |
| Filtre des listes                 | Par date ou par utilisateur, tri asc/desc                                                            |
| Admin                             | Supprime n'importe quel user (et publication), accède aux espaces perso de tous                      |
| E-mails                           | Aucun envoi (site local)                                                                             |
| Tableau de bord                   | Liste des users + liste des publications                                                             |
| Authentification                  | Session PHP                                                                                          |
| Modification d'une publication    | Oui : texte seulement, par l'auteur seulement (pas l'admin), voir guide §9.6                         |
| Mot de passe oublié               | Bouton présent, mène à une page « To be continued »                                                  |
| Vérification d'e-mail             | Non (impossible en local) → justifiée dans le rapport                                                |
| Limite de tentatives              | Couple (email, IP) en clé primaire ; plus de 5 tentatives en 1 minute → bloqué 15 minutes            |
| Recherche                         | Zone de recherche sur les publications, au choix par utilisateur ou par contenu                      |
| Comptes suspendus                 | L'admin les voit dans sa liste et peut les réactiver (aussi depuis l'espace du user)                 |
| KPI tableau de bord               | Nb users · nb users connectés dans les dernières 24 h · nb users suspendus                           |
| Alerte tableau de bord            | Tous les users sont suspendus                                                                        |
| Préférences / notifications       | Non → justifiées dans le rapport                                                                     |
| Publication supprimée             | 404 pour tous, sauf l'admin qui la voit encore                                                       |
| User suspendu                     | Ses publications et commentaires sont masqués (sauf pour l'admin) ; réapparaissent à la réactivation |
| Rendu                             | Rien à rendre : pas de MCD Merise obligatoire, pas de date                                           |
| Graphique (Besoin 8)              | Publications par jour sur 7 jours, en barres CSS (sans librairie)                                    |
| Raccourcis (Besoin 8)             | Lien vers la corbeille + lien vers l'espace de chaque user + Suspendre/Réactiver dans la liste       |
| Langue (Besoin 9)                 | Français seulement → justifiée dans le rapport (textes écrits en dur dans les vues)                  |
| Publications par page             | 10 (`PublicationModel::PAR_PAGE`)                                                                    |
| Mot de passe                      | 8 caractères minimum (inscription et profil)                                                         |
| Après l'inscription               | Connexion automatique + message « Compte créé. Bienvenue ! »                                         |
| Clic sur un auteur                | User : fil filtré sur cet auteur ; son propre nom ou admin : l'espace                                |
| `checkUser`                       | Reste dans `UserModel` (lecture + `password_verify`), appelé par `AuthService::login`                |

---

## 0. Mise en place

- [x] `file_path` SQLite dans `config.php` (et `config_sample.php`) → `db/miniblog.sqlite`
- [x] Script `database/schema.sql` : `role`, `activite`, `statut`, `user`, `user_activite`, `publication`, `statut_publication`, `comment`, `comment_statut`
- [x] Script `database/seed.sql` : rôles (`admin`, `user`), statuts (`publié`, `supprimé`), activités (`actif`, `suspendu`), un admin de test
- [x] `PRAGMA foreign_keys = ON` à la connexion (`services.php`)
- [x] Charger `schema.sql` + `seed.sql` dans `db/miniblog.sqlite`
- [x] `PdoWrapper` (déprécié depuis Flight 3.18) → `SimplePdo` dans `services.php` et les modèles
- [x] Config session (cookie `httponly`, durée de vie, `session_regenerate_id` au login) ; secrets hors du code (`config.php` non versionné)
- [x] Supprimer `ApiExampleController`, la route `/hello-world` et `welcome.php`
- [x] Layout commun : header « miniblog » + menu selon le rôle (invité : Login, Sign up · user : Accueil, Mon espace, Profil, Logout · admin : + Tableau de bord, Corbeille)
- [x] Fil d'Ariane (`modules/fil-ariane.ts`, chargé par `global.ts`) : « Accueil › page », lien Accueil qui garde les filtres du fil ; une page en plus = une ligne dans `PAGES`

### Transversal (toutes les pages)
- [x] `AuthMiddleware` (connecté) et `AdminMiddleware` (admin) ; droits vérifiés côté serveur, rôle lu en session/base
- [x] Jeton CSRF sur tous les formulaires POST + bouton désactivé à l'envoi
- [x] Validation serveur, erreur précise sous chaque champ, saisie conservée après erreur
- [x] Confirmation avant toute suppression
- [x] Messages flash succès / erreur (affichés une fois, fermables), icône + texte
- [x] Tracy désactivé hors dev : jamais d'erreur technique brute

### Corrections du schéma (schema.png)
- [x] `user.password` : `varchar(50)` → `varchar(255)` (hash bcrypt = 60 caractères)
- [x] `user.email` et `user.username` : `UNIQUE`
- [x] `comment` : ajouter `user_id` (auteur affiché sur la maquette) et `date_commentaire`
- [x] `user` : ajouter `date_creation` (utile pour le tableau de bord)
- [x] `login_tentative` : clé primaire (`email`, `ip`) + `nb_tentatives` + `date_premiere_tentative` + `bloque_jusqua`
- [x] `user` : ajouter `date_derniere_connexion` (KPI « connectés dans les dernières 24 h »)

---

## 1. Écrans (maquettes existantes)

### `index` — `/` (fil d'actualité)
- [x] Formulaire « Share your thoughts » (connecté seulement) : textarea + send
- [x] Liste des publications `publié` d'auteurs `actif` en cartes : auteur, texte, date
- [x] « IT'S YOU !!! » à la place du nom sur ses propres publications
- [x] « delete? » visible pour l'auteur ou l'admin
- [x] Filtre : par date (période) ou par utilisateur + tri asc/desc
- [x] Zone de recherche : champ texte + choix « utilisateur » ou « contenu » ; lancée au clic (pas à chaque frappe) ; dans l'URL (`?q=...&dans=contenu`) ; combinable avec filtre, tri et pagination
- [x] Pagination :
  - [x] 10 publications par page — `LIMIT/OFFSET` en SQL, jamais tout charger
  - [x] Numéro de page dans l'URL (`?page=2`), cumulé avec filtre et tri
  - [x] Liens « Précédent » / « Suivant » + numéros de page + « page X sur Y »
  - [x] « Précédent » désactivé sur la page 1, « Suivant » sur la dernière
  - [x] Nombre total compté avec les mêmes filtres que la liste (`PublicationModel.compter`)
  - [x] Page invalide (`?page=0`, `?page=abc`, page trop grande) → ramenée à une page valide
  - [x] Changer de filtre, de recherche ou de tri revient à la page 1
- [x] Message « Aucune publication » si liste vide
- [x] Filtre/recherche/tri/page dans l'URL (`?filtre=periode-7&tri=desc&q=...&dans=user&page=2`) ; période au lieu de `du`/`au` (voir « Décisions prises »)
- [x] Clic sur une carte → détail ; clic sur un auteur → son espace (soi-même, admin) ou fil filtré (autres)

### `detailPost` — `/publication/@id`
- [x] Auteur, texte, date
- [x] Commentaires `publié` d'auteurs `actif` (auteur + contenu + date)
- [x] Formulaire d'ajout de commentaire (connecté seulement)
- [x] « delete? » sur un commentaire pour son auteur ou l'admin
- [x] Retour vers la liste (en gardant les filtres) → lien « Accueil » du fil d'Ariane
- [x] 404 si id inexistant, publication supprimée ou auteur suspendu ; l'admin la voit quand même (avec la mention « supprimée » ou « auteur suspendu »)
- [x] Une seule requête avec jointures (pas de N+1)

### `userspace` — `/user/@id` (ou `/mon-espace` pour soi)
- [x] Titre « {username}'s space »
- [x] Ses publications + filtre par date + tri asc/desc + pagination
- [x] « delete? » avec confirmation
- [x] Accès : le propriétaire **ou l'admin** ; sinon 403
- [x] Historique d'activité du compte (visible admin)
- [x] Admin : bouton « Suspendre » / « Réactiver » le compte selon son état

---

## 2. Écrans sans maquette (codés directement)

### `login` — `/login` (GET affiche, POST envoie)
- [x] Champs : email (`type="email"`), mot de passe (`type="password"`)
- [x] Bouton « Se connecter » + lien vers l'inscription + lien « Mot de passe oublié ? »
- [x] Vérification serveur : `trouverParEmail` + `password_verify`
- [x] Refus si le compte est `suspendu`
- [x] Message générique « Email ou mot de passe incorrect » (jamais « email inconnu »)
- [x] Email conservé dans le champ après une erreur (pas le mot de passe)
- [x] Tentative ratée : incrémenter `nb_tentatives` du couple (email, IP) ; remise à zéro si la première tentative date de plus d'1 minute
- [x] Plus de 5 tentatives en 1 minute → `bloque_jusqua` = maintenant + 15 minutes ; tant que bloqué, connexion refusée avec « Trop de tentatives, réessayez dans 15 minutes »
- [x] Succès : supprimer la ligne du couple (email, IP) et mettre à jour `date_derniere_connexion`
- [x] Succès : `session_regenerate_id`, user en session, redirection vers `/` + message « Connecté »
- [x] Déjà connecté → redirection vers `/`
- [x] Jeton CSRF + bouton désactivé à l'envoi

### `inscription` — `/signup` (GET affiche, POST envoie)
- [x] Champs : username, email, mot de passe, confirmation du mot de passe
- [x] Bouton « S'inscrire » + lien vers la connexion
- [x] Validation serveur : champs obligatoires, email valide, username et email non déjà pris, mot de passe ≥ 8 caractères, confirmation identique
- [x] Erreur précise sous chaque champ ; username et email conservés après une erreur
- [x] Rôle forcé à `user` et activité à `actif` côté serveur (jamais lus depuis le formulaire)
- [x] Mot de passe hashé avec `password_hash`
- [x] Succès : connexion automatique + message « Compte créé »
- [x] Déjà connecté → redirection vers `/`
- [x] Jeton CSRF + bouton désactivé à l'envoi

### Autres écrans
- [x] Profil et paramètres `/profil` : username, email, changement de mot de passe (ancien exigé), changement d'e-mail (mot de passe exigé), rôle non modifiable
- [x] Tableau de bord admin `/admin` :
  - [x] KPI : nombre de users · users connectés dans les dernières 24 h · users suspendus (avec la date du calcul)
  - [x] Alerte visible si tous les users sont suspendus
  - [x] Liste des users, suspendus compris (username, email, date, statut, nb publications, lien vers son espace) + bouton « Suspendre » ou « Réactiver »
  - [x] Liste des publications (auteur, extrait, date, statut, supprimer)
  - [x] Filtre par période
- [x] Mot de passe oublié `/password/forgot` : page « To be continued » + lien retour vers la connexion
- [x] Corbeille `/admin/corbeille` : publications supprimées, restaurer ou supprimer définitivement
- [x] Page 404 (et 403)

---

## 3. Couche Model (`app/models/`) — d'après metier.md

Noms de tables et colonnes alignés sur `schema.sql`, toutes les méthodes existantes testées sur une base de test.

- [x] `ReferentielModel` : listerRoles, listerActivites, listerStatuts
- [ ] `UserModel`
  - [x] trouverParId, trouverParEmail, creer (`roleId` = 2 par défaut), modifierActivite
  - [ ] lister (paginé, suspendus compris), majDerniereConnexion, compter, compterConnectesDepuis(24 h), compterParActivite — tout fait **sauf** la pagination de la liste des users (`listerPourAdmin`)
- [x] `LoginTentativeModel` : trouver(email, ip), enregistrerEchec, bloquer, supprimer
- [x] `UserActiviteModel`
  - [x] ajouter, listerParUser
  - [x] `ajouter` : remplir `admin_id` (quel admin a suspendu / réactivé)
- [x] `PublicationModel`
  - [x] trouverParId, lister (sans filtre), listerParUser, creer, modifierStatut
  - [x] Renommer `modiferStatut` → `modifierStatut` (faute de frappe)
  - [x] lister : filtre date/user, recherche user ou contenu, tri, pagination, masquer `supprimé` et auteurs `suspendu`
  - [x] compter, supprimerDefinitivement
- [x] `StatutPublicationModel` : ajouter, listerParPublication
- [x] `CommentModel` : trouverParId, listerParPublication, creer (avec `userId`), modifierStatut
  - [x] listerParPublication : jointure auteur + masquer `supprimé` et auteurs `suspendu`
- [x] `StatutCommentModel` (nommé `CommentStatutModel` dans metier.md) : ajouter, listerParComment
- [x] Requêtes préparées partout

### Corrections de metier.md
- [x] `UserModel.checkUser` : corrigé dans le code (`trouverParEmail` + `password_verify`, bcrypt est salé). Le garder ou le déplacer dans `AuthService.login` (?)
- [x] `UserService.creerUser` : une seule signature (PHP ne surcharge pas), reçoit le mot de passe en clair et le hashe
- [x] `CommentModel.creer` : paramètre `userId` ajouté
- [x] `CommentService.commenter` : ajouter le paramètre `userId`
- [x] Transactions dans les services (changement de statut + historique = atomique)

---

## 4. Couche Service (`app/services/`)

- [x] `AuthService` : register, login (refusé si compte suspendu), logout, limite de tentatives (5 / minute par couple email-IP)
- [ ] `UserService` : creerUser, changerActivite (+ historique), historiqueActivite, suspendreUser / reactiverUser (réservé admin, + historique), changerMotDePasse (ancien exigé)
- [x] `DashboardService` : kpi(), alerteTousSuspendus()
- [ ] `PublicationService` : publier, changerStatut (+ historique), historiqueStatut, supprimer, restaurer, supprimerDefinitivement
- [x] `CommentService` : commenter, changerStatut (+ historique), historiqueStatut
- [x] Publications et commentaires d'un user suspendu : masqués par filtre SQL sur `user.activite_id` (aucune donnée modifiée, tout revient à la réactivation)

---

## 5. Exigences du sujet non remplies

### Encore à trancher
- [x] Besoin 8 — Graphiques. Options : a) publications par jour · b) justifier
- [x] Besoin 8 — Raccourcis vers les actions. Options : a) liens vers corbeille / espace d'un user · b) suffisant tel quel
- [x] Besoin 9 — Langue (choisir la langue d'affichage du site, ex. FR/EN). Options : a) FR/EN en base · b) justifier → **b)**

### À justifier dans le rapport
- [ ] Besoin 1 — Mot de passe oublié : seulement le bouton et une page « To be continued »
- [ ] Besoin 1 — Vérification de l'adresse e-mail : impossible en local, pas d'envoi d'e-mail
- [ ] Besoin 9 — Piège « e-mail modifié sans vérification » : même raison, seul le mot de passe est exigé
- [ ] Besoin 9 — Préférences et notifications : non retenues (thème possible en bonus, guide §13.2)
- [ ] Besoin 9 — Langue : français seulement, textes écrits en dur dans les vues
- [ ] Besoin 10 — Notifications : non retenues
- [ ] Démarche — Maquettes de tous les écrans : 3 maquettes figées

---

## 6. Livrables

- [x] Maquettes (3 écrans, figées)
- [ ] Cette todo, rattachée aux écrans
- [x] Dictionnaire des données (`doc/livrables/dictionnaire-donnees.md`)
- [ ] MCD (facultatif)
- [x] Diagramme de classes + découpage en modules (`doc/livrables/diagramme-classes.md`)
- [x] Code source (dépôt GitHub)
- [ ] Rapport : 10 questions de réflexion + conclusion + cases cochées + justification des éléments hors périmètre
- [x] README a partir duquel on peut lancer le projet .


## Changement
- [ ] refaire le design qui est moche 
- [ ] Ajouter pagination sur la liste des users dans le dashboard 
- [ ] Afficher la page landing au lieu de login quand l'user n'est pas co

## Tests a faire 
- [x] Ajouter 100 users 
- [x] Ajouter 100 posts 
- [ ] tester le timeout avec un script python
  

## Dashboard 
- [x] Changer le design
- [x] changement corbeille :
  - [x] fonction:
    - [x] compteSupprimees: compter le nombre de compte avec un status = 2
    - [x] listeSupprimees: ajouter un offset
  - [x] design:
    - [x] couleur lien discret
      - [x] changer
      - [x] alignement de la table
- [x] pagination:
  - [x] fenetre la pagination dans partials
  - [x] applique changement dans:
    - [x] accueil
    - [x] dashboard

## Design
- [x] amelioration accueil:
  - [x] pagination assorti
  - [x] mise d'ancre (retour pagination clean)
- [x] modification css pour la version mobile
- [x]

## fuseau horaire
- [x] probleme constate:
  - [x] fuseau horaire de comparaison entre base et php, pas la meme fuseau horaire ?

## livrables
- [x] finitions des livrables
  - [x] dictionnaire des classes
    - [x] tableau des classes en vues
  - [x] dictionnaire des donnees
    - [x] tableau des tables en modele conceptuelle

## Verification par mail :
- [ ] Verifier mail 
- [ ] Mot de passe oublie
- [ ] Changement de mail 