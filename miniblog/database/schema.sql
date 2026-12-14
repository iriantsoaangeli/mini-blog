-- miniblog : schéma SQLite
-- Usage : sqlite3 miniblog.sqlite < database/schema.sql
-- Rappel : SQLite n'applique les clés étrangères que si chaque connexion fait
--          PRAGMA foreign_keys = ON;  (à mettre dans services.php)
--
-- Écarts par rapport à doc/afaire/base/schema.png :
--   user.password   varchar(50) -> TEXT (un hash bcrypt fait 60 caractères)
--   user.email / user.username : UNIQUE
--   user.date_creation          : ajouté (tableau de bord)
--   user.date_derniere_connexion : ajouté (KPI « connectés dans les dernières 24 h »)
--   comment.user_id, comment.date_commentaire : ajoutés (auteur affiché sur la maquette)
--   user_activite.admin_id      : ajouté (journal : quel admin a suspendu / réactivé le compte)
--   publication.fichier         : ajouté (image jointe, optionnelle)
--   login_tentative             : nouvelle table, une ligne par couple (email, IP)
--                                 plus de 5 échecs en 1 minute -> bloqué 15 minutes

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS login_tentative;
DROP TABLE IF EXISTS comment_statut;
DROP TABLE IF EXISTS comment;
DROP TABLE IF EXISTS statut_publication;
DROP TABLE IF EXISTS publication;
DROP TABLE IF EXISTS user_activite;
DROP TABLE IF EXISTS historique_mail;
DROP TABLE IF EXISTS user_preference;
DROP TABLE IF EXISTS langues;
DROP TABLE IF EXISTS themes;
DROP TABLE IF EXISTS user;
DROP TABLE IF EXISTS statut;
DROP TABLE IF EXISTS activite;
DROP TABLE IF EXISTS role;

DROP TABLE IF EXISTS tokens;

-- ---------------------------------------------------------------------------
-- Référentiels
-- ---------------------------------------------------------------------------

CREATE TABLE role (
    id    INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL UNIQUE
);

-- Statut du compte : actif, suspendu
CREATE TABLE activite (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

-- Statut d'une publication ou d'un commentaire : publié, supprimé
CREATE TABLE statut (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

-- ---------------------------------------------------------------------------
-- Utilisateurs
-- ---------------------------------------------------------------------------

CREATE TABLE user (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT NOT NULL UNIQUE,
    password      TEXT NOT NULL,                       -- hash password_hash()
    email         TEXT NOT NULL UNIQUE COLLATE NOCASE,
    activite_id   INTEGER NOT NULL DEFAULT 1 REFERENCES activite(id),
    role_id       INTEGER NOT NULL DEFAULT 2 REFERENCES role(id),
    date_creation TEXT NOT NULL DEFAULT (datetime('now')),
    date_derniere_connexion TEXT                       -- NULL = jamais connecté
);

-- Historique des changements de statut du compte
CREATE TABLE user_activite (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    date_changement  TEXT NOT NULL DEFAULT (datetime('now')),
    user_id          INTEGER NOT NULL REFERENCES user(id) ON DELETE CASCADE,
    ancien_activite  INTEGER NOT NULL REFERENCES activite(id),
    admin_id         INTEGER REFERENCES user(id) ON DELETE SET NULL
);
CREATE INDEX idx_user_activite_user ON user_activite(user_id);

-- Limite des tentatives de connexion : une ligne par couple (email saisi, IP)
--   échec : si date_premiere_tentative a plus d'1 minute -> nb_tentatives = 1, sinon +1
--           si nb_tentatives > 5 -> bloque_jusqua = maintenant + tps parametrer
--   succès : la ligne est supprimée
CREATE TABLE login_tentative (
    email                   TEXT NOT NULL COLLATE NOCASE,
    ip                      TEXT NOT NULL,
    nb_tentatives           INTEGER NOT NULL DEFAULT 1,
    date_premiere_tentative TEXT NOT NULL DEFAULT (datetime('now')),
    bloque_jusqua           TEXT,
    PRIMARY KEY (email, ip)
);

-- ---------------------------------------------------------------------------
-- Publications
-- ---------------------------------------------------------------------------

CREATE TABLE publication (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id          INTEGER NOT NULL REFERENCES user(id),   -- compte suspendu = logique, pas de cascade
    texte            TEXT NOT NULL,
    date_publication TEXT NOT NULL DEFAULT (datetime('now')),
    status_id        INTEGER NOT NULL DEFAULT 1 REFERENCES statut(id),
    fichier          TEXT NULL   -- nom de l'image dans public/uploads/ (généré par le serveur)
);
CREATE INDEX idx_publication_date ON publication(status_id, date_publication);
CREATE INDEX idx_publication_user ON publication(user_id, date_publication);

-- Historique des statuts d'une publication
CREATE TABLE statut_publication (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    date_changement  TEXT NOT NULL DEFAULT (datetime('now')),
    publication_id   INTEGER NOT NULL REFERENCES publication(id) ON DELETE CASCADE,
    ancien_status    INTEGER NOT NULL REFERENCES statut(id),
    admin_id         INTEGER REFERENCES user(id) ON DELETE SET NULL  -- NULL = action de l'auteur
);
CREATE INDEX idx_statut_publication_pub ON statut_publication(publication_id);

-- ---------------------------------------------------------------------------
-- Commentaires
-- ---------------------------------------------------------------------------

CREATE TABLE comment (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    publication_id   INTEGER NOT NULL REFERENCES publication(id) ON DELETE CASCADE,
    user_id          INTEGER NOT NULL REFERENCES user(id),
    content          TEXT NOT NULL,
    date_commentaire TEXT NOT NULL DEFAULT (datetime('now')),
    status_id        INTEGER NOT NULL DEFAULT 1 REFERENCES statut(id)
);
CREATE INDEX idx_comment_publication ON comment(publication_id, status_id, date_commentaire);

-- Historique des statuts d'un commentaire
CREATE TABLE comment_statut (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    comment_id       INTEGER NOT NULL REFERENCES comment(id) ON DELETE CASCADE,
    date_changement  TEXT NOT NULL DEFAULT (datetime('now')),
    ancien_status    INTEGER NOT NULL REFERENCES statut(id),
    admin_id         INTEGER REFERENCES user(id) ON DELETE SET NULL
);
CREATE INDEX idx_comment_statut_comment ON comment_statut(comment_id);

-- Certification et token 

CREATE TABLE tokens(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES user(id) ,
    token TEXT NOT NULL UNIQUE,
    creation DATETIME NOT NULL DEFAULT (datetime('now')),
    expiration DATETIME NOT NULL,
    nouvel_email TEXT,             -- NULL = certification de l'email actuel ; rempli = changement d'email à confirmer
    -- 'certification' (email) ou 'reinitialisation' (mot de passe oublié) : chaque page n'accepte que son type
    type TEXT NOT NULL DEFAULT 'certification' CHECK (type IN ('certification', 'reinitialisation')),
    date_utilisation DATETIME      -- NULL = lien pas encore utilisé ; jamais supprimé (traçabilité)
);

CREATE INDEX idx_tokens_user ON tokens(user_id);

ALTER TABLE user ADD COLUMN email_certifie BOOLEAN NOT NULL DEFAULT 0;

-- Historique des changements d'email (trace seulement, aucun blocage)
CREATE TABLE historique_mail (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    date_changement  TEXT NOT NULL DEFAULT (datetime('now')),
    user_id          INTEGER NOT NULL REFERENCES user(id) ON DELETE CASCADE,
    ancien_email     TEXT NOT NULL,
    nouvel_email     TEXT NOT NULL
);
CREATE INDEX idx_historique_mail_user ON historique_mail(user_id);


CREATE TABLE themes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

CREATE TABLE langues (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,   -- fichier app/lang/<code>.php
    nom  TEXT NOT NULL           -- nom affiché, dans sa propre langue
);

-- Une ligne par user, créée à son premier choix ; pas de ligne = valeurs par défaut
CREATE TABLE user_preference (
    user_id   INTEGER PRIMARY KEY REFERENCES user(id) ON DELETE CASCADE,
    theme_id  INTEGER NOT NULL DEFAULT 1 REFERENCES themes(id),
    langue_id INTEGER NOT NULL DEFAULT 1 REFERENCES langues(id)
);

