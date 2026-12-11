# miniblog — Dictionnaire des données

Base SQLite (`miniblog/database/schema.sql`). Les dates sont stockées en **UTC** (`datetime('now')`)
et affichées à l'heure de Madagascar. Les clés étrangères sont actives (`PRAGMA foreign_keys = ON` à chaque connexion).

Légende : **PK** clé primaire · **FK** clé étrangère · **U** unique · Oblig. = `NOT NULL`.

## Référentiels

### `role`

| Colonne | Type | Oblig. | Contrainte | Description |
|---|---|---|---|---|
| id | INTEGER | oui | PK | 1 = admin, 2 = user |
| label | TEXT | oui | U | Nom du rôle |

### `activite` — état d'un compte

| Colonne | Type | Oblig. | Contrainte | Description |
|---|---|---|---|---|
| id | INTEGER | oui | PK | 1 = actif, 2 = suspendu |
| libelle | TEXT | oui | U | Nom de l'état |

### `statut` — état d'une publication ou d'un commentaire

| Colonne | Type | Oblig. | Contrainte | Description |
|---|---|---|---|---|
| id | INTEGER | oui | PK | 1 = publié, 2 = supprimé (suppression logique) |
| libelle | TEXT | oui | U | Nom de l'état |

## Utilisateurs

### `user`

| Colonne | Type | Oblig. | Contrainte | Description |
|---|---|---|---|---|
| id | INTEGER | oui | PK | Identifiant |
| username | TEXT | oui | U | Pseudo affiché sur les publications (1 à 50 caractères) |
| password | TEXT | oui | | Hash bcrypt (`password_hash`), jamais le mot de passe en clair |
| email | TEXT | oui | U, insensible à la casse | Identifiant de connexion |
| activite_id | INTEGER | oui | FK `activite`, défaut 1 | Compte actif ou suspendu |
| role_id | INTEGER | oui | FK `role`, défaut 2 | Admin ou user ; jamais modifiable depuis le profil |
| date_creation | TEXT | oui | défaut maintenant | Date d'inscription |
| date_derniere_connexion | TEXT | non | | Dernière connexion réussie ; NULL = jamais connecté (KPI « connectés 24 h ») |
| email_certifie | BOOLEAN | oui | défaut 0 | Passe à 1 quand le user ouvre à temps le lien reçu par mail |

### `user_activite` — historique des changements d'état d'un compte

| Colonne | Type | Oblig. | Contrainte | Description |
|---|---|---|---|---|
| id | INTEGER | oui | PK | Identifiant |
| date_changement | TEXT | oui | défaut maintenant | Date du changement |
| user_id | INTEGER | oui | FK `user`, cascade | Compte concerné |
| ancien_activite | INTEGER | oui | FK `activite` | État **avant** le changement |
| admin_id | INTEGER | non | FK `user`, mis à NULL si l'admin disparaît | Admin qui a suspendu / réactivé |

### `login_tentative` — limite des tentatives de connexion

| Colonne | Type | Oblig. | Contrainte | Description |
|---|---|---|---|---|
| email | TEXT | oui | PK (avec ip), insensible à la casse | Email saisi (existant ou non) |
| ip | TEXT | oui | PK (avec email) | Adresse IP du visiteur |
| nb_tentatives | INTEGER | oui | défaut 1 | Échecs depuis `date_premiere_tentative` |
| date_premiere_tentative | TEXT | oui | défaut maintenant | Début de la fenêtre d'1 minute |
| bloque_jusqua | TEXT | non | | Fin du blocage ; NULL = pas bloqué |

Règle : plus de 5 échecs en 1 minute → bloqué 15 minutes ; une connexion réussie supprime la ligne.

### `tokens` — liens de certification de l'e-mail

| Colonne | Type | Oblig. | Contrainte | Description |
|---|---|---|---|---|
| id | INTEGER | oui | PK | Identifiant |
| user_id | INTEGER | oui | FK `user` | Compte à certifier |
| token | TEXT | oui | U | Empreinte SHA-256 de l'UUID v4 envoyé dans le lien (l'UUID lui-même n'est jamais stocké) |
| creation | DATETIME | oui | défaut maintenant | Date de création du lien |
| expiration | DATETIME | oui | | Après cette date, le lien est refusé |

Règle : un lien n'est valable que pour son user et avant `expiration`. Une fois l'e-mail certifié, tout autre lien est refusé.

## Publications et commentaires

### `publication`

| Colonne | Type | Oblig. | Contrainte | Description |
|---|---|---|---|---|
| id | INTEGER | oui | PK | Identifiant |
| user_id | INTEGER | oui | FK `user` (sans cascade) | Auteur |
| texte | TEXT | oui | | Contenu, 1 à 1000 caractères |
| date_publication | TEXT | oui | défaut maintenant | Date de publication |
| status_id | INTEGER | oui | FK `statut`, défaut 1 | Publié ou supprimé (corbeille) |
| fichier | TEXT | non | | Nom de l'image jointe dans `public/uploads/` (généré par le serveur) |

### `statut_publication` — historique des statuts d'une publication

| Colonne | Type | Oblig. | Contrainte | Description |
|---|---|---|---|---|
| id | INTEGER | oui | PK | Identifiant |
| date_changement | TEXT | oui | défaut maintenant | Date du changement |
| publication_id | INTEGER | oui | FK `publication`, cascade | Publication concernée |
| ancien_status | INTEGER | oui | FK `statut` | Statut **avant** le changement |
| admin_id | INTEGER | non | FK `user`, mis à NULL | Admin qui a agi ; NULL = action de l'auteur |

### `comment`

| Colonne | Type | Oblig. | Contrainte | Description |
|---|---|---|---|---|
| id | INTEGER | oui | PK | Identifiant |
| publication_id | INTEGER | oui | FK `publication`, cascade | Publication commentée |
| user_id | INTEGER | oui | FK `user` | Auteur du commentaire |
| content | TEXT | oui | | Contenu, 1 à 500 caractères |
| date_commentaire | TEXT | oui | défaut maintenant | Date du commentaire |
| status_id | INTEGER | oui | FK `statut`, défaut 1 | Publié ou supprimé |

### `comment_statut` — historique des statuts d'un commentaire

| Colonne | Type | Oblig. | Contrainte | Description |
|---|---|---|---|---|
| id | INTEGER | oui | PK | Identifiant |
| comment_id | INTEGER | oui | FK `comment`, cascade | Commentaire concerné |
| date_changement | TEXT | oui | défaut maintenant | Date du changement |
| ancien_status | INTEGER | oui | FK `statut` | Statut **avant** le changement |
| admin_id | INTEGER | non | FK `user`, mis à NULL | Admin qui a agi ; NULL = action de l'auteur |

## Index

| Index | Colonnes | Sert à |
|---|---|---|
| idx_publication_date | publication(status_id, date_publication) | Fil, tableau de bord, graphique par jour |
| idx_publication_user | publication(user_id, date_publication) | Espace d'un utilisateur |
| idx_comment_publication | comment(publication_id, status_id, date_commentaire) | Commentaires d'une publication |
| idx_user_activite_user | user_activite(user_id) | Historique d'un compte |
| idx_statut_publication_pub | statut_publication(publication_id) | Historique d'une publication, corbeille |
| idx_comment_statut_comment | comment_statut(comment_id) | Historique d'un commentaire |
| idx_tokens_user | tokens(user_id) | Tokens d'un user (vérification d'un lien de certification) |
