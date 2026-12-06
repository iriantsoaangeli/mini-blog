-- miniblog : données de départ
-- Usage : sqlite3 miniblog.sqlite < database/seed.sql   (après schema.sql)
--
-- Comptes de test (site local uniquement) :
--   admin@miniblog.local  / admin123   (admin)
--   rakoto@miniblog.local / user123    (user)
--   jared@miniblog.local  / user123    (user)
--   juan@miniblog.local   / user123    (user, compte suspendu)

PRAGMA foreign_keys = ON;

-- Référentiels : ids fixes, utilisés comme constantes dans le code
INSERT INTO role (id, label) VALUES
    (1, 'admin'),
    (2, 'user');

INSERT INTO activite (id, libelle) VALUES
    (1, 'actif'),
    (2, 'suspendu');

INSERT INTO statut (id, libelle) VALUES
    (1, 'publié'),
    (2, 'supprimé');

-- Utilisateurs
INSERT INTO user (id, username, password, email, activite_id, role_id, date_creation, date_derniere_connexion) VALUES
    (1, 'admin',   '$2y$10$bxTG9ziJNQ9PJkrUrhvYhO9e6z6UILIiek.OcN7qwRtvmnwnBMQJ2', 'admin@miniblog.local',  1, 1, '2025-01-01 08:00:00', datetime('now', '-2 hours')),
    (2, 'rakoto',  '$2y$10$5JQchqn3WJ2STzfyCtod8.CndgrmtorikFzl4D2mC6Qrsmq/DSO5K', 'rakoto@miniblog.local', 1, 2, '2025-01-01 09:00:00', datetime('now', '-30 hours')),
    (3, 'Jared67', '$2y$10$5JQchqn3WJ2STzfyCtod8.CndgrmtorikFzl4D2mC6Qrsmq/DSO5K', 'jared@miniblog.local',  1, 2, '2025-02-10 10:00:00', datetime('now', '-5 hours')),
    (4, 'Juuan69', '$2y$10$5JQchqn3WJ2STzfyCtod8.CndgrmtorikFzl4D2mC6Qrsmq/DSO5K', 'juan@miniblog.local',   2, 2, '2025-03-05 11:00:00', NULL);

-- Juuan69 a été suspendu par l'admin
INSERT INTO user_activite (date_changement, user_id, ancien_activite, admin_id) VALUES
    ('2026-11-20 14:00:00', 4, 1, 1);

-- Publications
INSERT INTO publication (id, user_id, texte, date_publication, status_id) VALUES
    (1, 2, 'Un paragraphe de texte descriptif.',                 '2025-01-01 10:00:00', 1),
    (2, 3, 'Le lait au chocolat vient des vaches marron.',       '2025-02-14 12:30:00', 1),
    (3, 2, 'bonjour',                                            '2025-07-22 09:15:00', 1),
    (4, 3, 'Premier essai de miniblog, ça marche !',             '2026-03-22 18:00:00', 1),
    (5, 2, 'Publication supprimée par son auteur (corbeille).',  '2026-10-01 08:00:00', 2),
    (6, 4, 'Publication d''un compte suspendu.',                 '2025-04-01 16:45:00', 1);

-- Publication 5 supprimée par son auteur (admin_id NULL)
INSERT INTO statut_publication (date_changement, publication_id, ancien_status, admin_id) VALUES
    ('2026-10-02 09:00:00', 5, 1, NULL);

-- Commentaires
INSERT INTO comment (id, publication_id, user_id, content, date_commentaire, status_id) VALUES
    (1, 2, 4, 'eee no',                    '2025-02-14 13:00:00', 1),
    (2, 2, 2, 'Source ?',                  '2025-02-15 08:20:00', 1),
    (3, 1, 3, 'Très descriptif en effet.', '2025-01-02 11:00:00', 1),
    (4, 1, 3, 'Commentaire supprimé.',     '2025-01-03 11:00:00', 2);

INSERT INTO comment_statut (comment_id, date_changement, ancien_status, admin_id) VALUES
    (4, '2025-01-04 10:00:00', 1, 1);
