<?php
namespace app\utils;

class Upload
{
    public const TAILLE_MAX = 2 * 1024 * 1024;   // 2 Mo

    /** Types acceptés (type réel du contenu) => extension enregistrée */
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Enregistre l'image envoyée dans $dossier et renvoie le nom généré.
     * null : aucun fichier choisi.
     * \RuntimeException : fichier refusé (le message est une clé de app/lang/).
     */
    public static function image(?array $fichier, string $dossier): ?string
    {
        $erreur = $fichier['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($erreur === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        // un tableau ici = plusieurs fichiers envoyés (name="fichier[]") : refusé
        if (!is_int($erreur) || !is_string($fichier['tmp_name'] ?? null)) {
            throw new \RuntimeException('erreur.image_echec');
        }
        if ($erreur === UPLOAD_ERR_INI_SIZE || $erreur === UPLOAD_ERR_FORM_SIZE
            || (int) $fichier['size'] > self::TAILLE_MAX) {
            throw new \RuntimeException('erreur.image_lourde');
        }
        if ($erreur !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])) {
            throw new \RuntimeException('erreur.image_echec');
        }

        // le type réel, lu dans le contenu ; jamais le type ni le nom envoyés par le navigateur
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
        if (!isset(self::TYPES[$type])) {
            throw new \RuntimeException('erreur.image_type');
        }

        $nom = bin2hex(random_bytes(16)) . '.' . self::TYPES[$type];
        if (!is_dir($dossier) && !mkdir($dossier, 0755, true)) {
            throw new \RuntimeException('erreur.image_echec');
        }
        if (!move_uploaded_file($fichier['tmp_name'], $dossier . '/' . $nom)) {
            throw new \RuntimeException('erreur.image_echec');
        }
        return $nom;
    }
}
