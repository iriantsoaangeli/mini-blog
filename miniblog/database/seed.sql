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

-- ===========================================================================
-- ===========================================================================
--  DONNÉES DE VOLUME (tests de pagination)
--  100 utilisateurs (ids 5 à 104) + 100 publications (ids 7 à 106)
--  Tous les comptes : user001@miniblog.local ... user100@miniblog.local / user123
-- ===========================================================================
-- ===========================================================================

-- ---------------------------------------------------------------------------
-- 100 utilisateurs : role user, actifs (un sur dix suspendu)
-- ---------------------------------------------------------------------------
WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM n WHERE i < 100)
INSERT INTO user (id, username, password, email, activite_id, role_id, date_creation, date_derniere_connexion)
SELECT
    4 + i,
    printf('user%03d', i),
    '$2y$10$5JQchqn3WJ2STzfyCtod8.CndgrmtorikFzl4D2mC6Qrsmq/DSO5K',   -- user123
    printf('user%03d@miniblog.local', i),
    CASE WHEN i % 10 = 0 THEN 2 ELSE 1 END,
    2,
    datetime('2025-04-01 08:00:00', '+' || (i * 2) || ' days'),
    CASE WHEN i % 4 = 0 THEN NULL ELSE datetime('now', '-' || (i * 3) || ' hours') END
FROM n;

-- Comptes suspendus (user010, user020, ...) : historique, suspendus par l'admin
WITH RECURSIVE n(i) AS (SELECT 10 UNION ALL SELECT i + 10 FROM n WHERE i < 100)
INSERT INTO user_activite (date_changement, user_id, ancien_activite, admin_id)
SELECT '2026-11-25 10:00:00', 4 + i, 1, 1 FROM n;

-- ---------------------------------------------------------------------------
-- 100 publications : une par nouvel utilisateur, dates étalées sur 100 jours
-- ---------------------------------------------------------------------------
WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM n WHERE i < 100)
INSERT INTO publication (id, user_id, texte, date_publication, status_id)
SELECT
    6 + i,
    4 + i,
    printf('Publication de test n°%d : %s', i,
        CASE i % 5
            WHEN 0 THEN 'petit retour sur ma journée.'
            WHEN 1 THEN 'quelqu''un a une bonne recette de romazava ?'
            WHEN 2 THEN 'le miniblog avance bien, la pagination arrive.'
            WHEN 3 THEN 'il pleut encore à Tana aujourd''hui.'
            ELSE        'je teste juste si ça s''affiche correctement.'
        END),
    datetime('2026-08-01 08:00:00', '+' || i || ' days', '+' || (i % 12) || ' hours'),
    1
FROM n;

-- ===========================================================================
-- ===========================================================================
--  DONNÉES DE TABLEAU DE BORD (activité, heures de pointe, calendrier, évolution)
--  Toutes les dates sont RELATIVES à « maintenant » : relancer le seed rafraîchit
--  les courbes. Dates stockées en UTC ; les heures de pointe sont pensées en
--  heure de Madagascar (UTC+3) puis ramenées en UTC (-3 hours).
--  Pseudo-aléatoire déterministe (modulos) : même résultat à chaque seed.
--  60 comptes actifs : actif001@miniblog.local ... actif060@miniblog.local / user123
-- ===========================================================================
-- ===========================================================================

-- ---------------------------------------------------------------------------
-- 60 utilisateurs actifs (ids 105 à 164)
--   i = 1..30  : inscrits étalés sur l'année (du plus ancien au plus récent)
--   i = 31..60 : un inscrit par jour sur les 30 derniers jours (évolution quotidienne)
--   dernière connexion : étalée sur les 7 derniers jours (~1/3 dans les 24 h),
--   jamais avant l'inscription
-- ---------------------------------------------------------------------------
WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM n WHERE i < 60),
u AS (
    SELECT i,
        MIN(datetime('now', 'start of day',
                     '-' || CASE WHEN i <= 30 THEN 365 - (i - 1) * 11 ELSE 60 - i END || ' days',
                     '+' || ((i * 7 + 9) % 24) || ' hours', '-3 hours'),
            datetime('now', '-1 hours'))                                AS inscrit,   -- jamais dans le futur
        datetime('now', '-' || CASE WHEN i % 3 = 0 THEN (i * 5) % 24 ELSE 24 + (i * 13) % 144 END || ' hours',
                        '-' || ((i * 17) % 60) || ' minutes')           AS connexion
    FROM n
)
INSERT INTO user (id, username, password, email, activite_id, role_id, date_creation, date_derniere_connexion)
SELECT
    104 + i,
    printf('actif%03d', i),
    '$2y$10$5JQchqn3WJ2STzfyCtod8.CndgrmtorikFzl4D2mC6Qrsmq/DSO5K',   -- user123
    printf('actif%03d@miniblog.local', i),
    1,
    2,
    inscrit,
    CASE WHEN connexion > inscrit THEN connexion                        -- connexion après l'inscription
         ELSE MIN(datetime(inscrit, '+30 minutes'), datetime('now')) END
FROM u;

-- ---------------------------------------------------------------------------
-- Publications des 26 dernières semaines (+ marge) : calendrier et heures de pointe
--   volume : tendance à la hausse vers aujourd'hui, + le week-end, quelques jours vides
--   heures (Madagascar) : pics 12-13 h et 19-22 h, creux la nuit
--   auteurs : comptes actifs créés en 2025 (rakoto, Jared67, user001..user100 sauf suspendus)
-- ---------------------------------------------------------------------------
WITH RECURSIVE
jours(d) AS (SELECT 0 UNION ALL SELECT d + 1 FROM jours WHERE d < 189),
k(k) AS (SELECT 0 UNION ALL SELECT k + 1 FROM k WHERE k < 19),
-- table de tirage pondérée : plus une heure apparaît, plus elle est fréquente
poids(h, w) AS (VALUES
    (0,1),(1,1),(2,0),(3,0),(4,0),(5,1),(6,2),(7,4),(8,4),(9,3),(10,3),(11,4),
    (12,8),(13,7),(14,3),(15,3),(16,3),(17,4),(18,6),(19,8),(20,10),(21,9),(22,6),(23,3)),
slots(slot, h) AS (
    SELECT (SELECT COALESCE(SUM(w), 0) FROM poids p2 WHERE p2.h < p.h) + r.r, p.h
    FROM poids p
    JOIN (WITH RECURSIVE r(r) AS (SELECT 0 UNION ALL SELECT r + 1 FROM r WHERE r < 9) SELECT r FROM r) r
      ON r.r < p.w
),
total(t) AS (SELECT COUNT(*) FROM slots),
volume(d, nb) AS (
    SELECT d,
        CASE
            WHEN (d * 13 + 5) % 17 = 0 THEN 0                                  -- jour sans publication
            ELSE 1 + (189 - d) / 24                                            -- tendance : 1 -> 8
                   + (d * 37 + 11) % 5                                         -- bruit 0..4
                   + CASE strftime('%w', 'now', '-' || d || ' days') WHEN '0' THEN 3 WHEN '6' THEN 2 ELSE 0 END
        END
    FROM jours
),
tirage AS (
    SELECT v.d, k.k,
        ((v.d * 7919 + k.k * 104729 + v.d * k.k * 31) % 1000003) % (SELECT t FROM total) AS slot,
        (v.d * 7 + k.k * 23) % 60 AS minute,
        (v.d * 11 + k.k * 29) % 80 AS a
    FROM volume v JOIN k ON k.k < v.nb
)
INSERT INTO publication (user_id, texte, date_publication, status_id)
SELECT
    CASE (t.a % 82)
        WHEN 0 THEN 2
        WHEN 1 THEN 3
        ELSE 4 + ((t.a * 9 + t.d) % 100) + CASE WHEN ((t.a * 9 + t.d) % 100) % 10 = 9 THEN 0 ELSE 1 END
    END,
    printf('[dash] %s', CASE (t.d + t.k) % 8
        WHEN 0 THEN 'café et code ce matin.'
        WHEN 1 THEN 'quelqu''un pour un match ce soir ?'
        WHEN 2 THEN 'nouvelle recette testée, validée.'
        WHEN 3 THEN 'embouteillage monstre à Analakely.'
        WHEN 4 THEN 'petite pause, il fait beau.'
        WHEN 5 THEN 'je relis mes notes de cours.'
        WHEN 6 THEN 'le tableau de bord prend forme.'
        ELSE        'bonne nuit tout le monde.'
    END),
    datetime('now', 'start of day', '-' || t.d || ' days', '+' || s.h || ' hours', '+' || t.minute || ' minutes', '-3 hours'),
    CASE WHEN (t.d * 3 + t.k) % 29 = 0 THEN 2 ELSE 1 END                   -- quelques supprimées
FROM tirage t
JOIN slots s ON s.slot = t.slot
WHERE datetime('now', 'start of day', '-' || t.d || ' days', '+' || s.h || ' hours', '+' || t.minute || ' minutes', '-3 hours')
      <= datetime('now');                                                   -- jamais dans le futur

-- Historique des publications [dash] supprimées (par leur auteur)
INSERT INTO statut_publication (date_changement, publication_id, ancien_status, admin_id)
SELECT MIN(datetime(date_publication, '+2 hours'), datetime('now')), id, 1, NULL
FROM publication WHERE status_id = 2 AND texte LIKE '[dash]%';

-- ---------------------------------------------------------------------------
-- Commentaires d'activité : sur les publications [dash] des 60 derniers jours,
-- 0 à 2 commentaires, 20 min à 5 h après la publication, par les nouveaux actifs
-- ---------------------------------------------------------------------------
WITH RECURSIVE c(c) AS (SELECT 0 UNION ALL SELECT c + 1 FROM c WHERE c < 1)
INSERT INTO comment (publication_id, user_id, content, date_commentaire, status_id)
SELECT
    p.id,
    104 + 1 + ((p.id * 7 + c.c * 13) % 60),
    CASE (p.id + c.c) % 5
        WHEN 0 THEN 'Grave !'
        WHEN 1 THEN 'Pareil ici.'
        WHEN 2 THEN 'Haha, bien vu.'
        WHEN 3 THEN 'Tu as une source ?'
        ELSE        'Merci du partage.'
    END,
    datetime(p.date_publication, '+' || (20 + (p.id * 37 + c.c * 90) % 280) || ' minutes'),
    1
FROM publication p
JOIN c ON c.c < (p.id % 3)
WHERE p.status_id = 1
  AND p.texte LIKE '[dash]%'
  AND p.date_publication >= datetime('now', '-60 days')
  AND datetime(p.date_publication, '+' || (20 + (p.id * 37 + c.c * 90) % 280) || ' minutes') <= datetime('now');


INSERT INTO themes (id, nom) VALUES
    (1, 'clair'),
    (2, 'sombre') ,
    (3, 'bleu'),
    (4,'vert');

INSERT INTO langues (id, code, nom) VALUES
    (1, 'fr', 'Français'),
    (2, 'en', 'English'),
    (3, 'de', 'Deutsch');

-- Préférences par défaut (clair, français) pour tous les comptes ci-dessus
INSERT INTO user_preference (user_id) SELECT id FROM user;
