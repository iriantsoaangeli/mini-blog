-- miniblog : schéma SQLite
-- Usage : sqlite3 miniblog.sqlite < database/schema.sql
-- Rappel : SQLite n'applique les clés étrangères que si chaque connexion fait
--          PRAGMA foreign_keys = ON;  (à mettre dans services.php)
--
-- Écarts par rapport à doc/afaire/base/schema.png :
--   user.password   varchar(50) -> TEXT (un hash bcrypt fait 60 caractères)
--   user.email / user.username : UNIQUE
--   user.date_creation          : ajouté (tableau de bord)
--   comment.user_id, comment.date_commentaire : ajoutés (auteur affiché sur la maquette)
--   user_activite.admin_id      : ajouté (journal : quel admin a supprimé le compte)
--   login_tentative             : nouvelle table (limite des tentatives de connexion)

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS login_tentative;
DROP TABLE IF EXISTS comment_statut;
DROP TABLE IF EXISTS comment;
DROP TABLE IF EXISTS statut_publication;
DROP TABLE IF EXISTS publication;
DROP TABLE IF EXISTS user_activite;
DROP TABLE IF EXISTS user;
DROP TABLE IF EXISTS statut;
DROP TABLE IF EXISTS activite;
DROP TABLE IF EXISTS role;

-- ---------------------------------------------------------------------------
-- Référentiels
-- ---------------------------------------------------------------------------

CREATE TABLE role (
    id    INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL UNIQUE CHECK (length(label) <= 50)
);

-- Statut du compte : actif, supprimé
CREATE TABLE activite (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE CHECK (length(libelle) <= 50)
);

-- Statut d'une publication ou d'un commentaire : publié, supprimé
CREATE TABLE statut (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE CHECK (length(libelle) <= 50)
);

-- ---------------------------------------------------------------------------
-- Utilisateurs
-- ---------------------------------------------------------------------------

CREATE TABLE user (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT NOT NULL UNIQUE CHECK (length(username) BETWEEN 3 AND 50),
    password      TEXT NOT NULL,                       -- hash password_hash()
    email         TEXT NOT NULL UNIQUE COLLATE NOCASE CHECK (length(email) <= 255),
    activite_id   INTEGER NOT NULL DEFAULT 1 REFERENCES activite(id),
    role_id       INTEGER NOT NULL DEFAULT 2 REFERENCES role(id),
    date_creation TEXT NOT NULL DEFAULT (datetime('now'))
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

-- Limite des tentatives de connexion (par email saisi et par IP)
CREATE TABLE login_tentative (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    email          TEXT NOT NULL COLLATE NOCASE,
    ip             TEXT NOT NULL,
    date_tentative TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_login_tentative ON login_tentative(email, date_tentative);

-- ---------------------------------------------------------------------------
-- Publications
-- ---------------------------------------------------------------------------

CREATE TABLE publication (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id          INTEGER NOT NULL REFERENCES user(id),   -- compte supprimé = logique, pas de cascade
    texte            TEXT NOT NULL CHECK (length(trim(texte)) BETWEEN 1 AND 1000),
    date_publication TEXT NOT NULL DEFAULT (datetime('now')),
    status_id        INTEGER NOT NULL DEFAULT 1 REFERENCES statut(id)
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
    content          TEXT NOT NULL CHECK (length(trim(content)) BETWEEN 1 AND 500),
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
