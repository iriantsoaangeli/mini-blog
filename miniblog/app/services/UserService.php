<?php

namespace app\services;

use Flight;
use flight\database\SimplePdo;
use app\models\LangueModel;
use app\models\ThemeModel;
use app\models\UserActiviteModel;
use app\models\UserModel;
use app\models\UserPreferenceModel;
use app\utils\LangDispenser;

class UserService
{
    public const PREFERENCE_DEFAUT = ['theme' => 'clair', 'langue' => 'fr'];
    private const DOSSIER_THEMES = __DIR__ . '/../../public/assets/css/theme/';

    private UserModel $userModel;
    private UserActiviteModel $activiteModel;
    private UserPreferenceModel $preferenceModel;
    private ThemeModel $themeModel;
    private LangueModel $langueModel;

    public function  __construct(
        UserModel $model,
        UserActiviteModel $activite,
        UserPreferenceModel $preferences,
        ThemeModel $themes,
        LangueModel $langues
    )
    {
        $this->userModel = $model;
        $this->activiteModel = $activite;
        $this->preferenceModel = $preferences;
        $this->themeModel = $themes;
        $this->langueModel = $langues;
    }

    public function changerActivite(int $user_id, int $nouvelle_activite_id, $admin_id): void
    {
        $this->userModel->modifierActivite($user_id, $nouvelle_activite_id, $admin_id);
    }

    public function creerUser(string $username, string $email, string $password)
    {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $this->userModel->creer($username, $email, $hash);
    }

    public function getUsers(): array
    {
        return $this->userModel->getAllUsers();
    }


   public function historiqueActivite(int $userId): array
    {
        return $this->activiteModel->listerParUser($userId);
    }

    /** Préférences du user ; valeur par défaut pour ce qu'il n'a pas choisi ou dont le fichier n'existe pas */
    public function getPreferences(int $idUser): array
    {
        $preference = $this->preferenceModel->getPreferences($idUser) ?? self::PREFERENCE_DEFAUT;
        if (!$this->themeExiste($preference['theme'])) {
            $preference['theme'] = self::PREFERENCE_DEFAUT['theme'];
        }
        if (!LangDispenser::existe($preference['langue'])) {
            $preference['langue'] = self::PREFERENCE_DEFAUT['langue'];
        }
        return $preference;
    }

    /** La session garde les préférences pour les pages suivantes */
    public function setPreferences(array $preference): void
    {
        $_SESSION['preference'] = $preference;
        $this->appliquerPreferences($preference);
    }

    /** Donne $preference et $lang aux vues de la page en cours */
    public function appliquerPreferences(array $preference): void
    {
        Flight::view()->set('preference', $preference);
        Flight::view()->set('lang', new LangDispenser($preference['langue']));
    }

    /** Thèmes de la base dont le fichier CSS existe : les seuls qu'on peut choisir */
    public function getThemesDisponibles(): array
    {
        return array_values(array_filter(
            $this->themeModel->getAll(),
            fn(array $theme): bool => $this->themeExiste($theme['nom'])
        ));
    }

    /** Langues de la base dont le fichier de textes existe : les seules qu'on peut choisir */
    public function getLanguesDisponibles(): array
    {
        return array_values(array_filter(
            $this->langueModel->getAll(),
            fn(array $langue): bool => LangDispenser::existe($langue['code'])
        ));
    }

    /** Enregistre le thème et l'applique tout de suite ; false si ce thème n'est pas disponible */
    public function changeTheme(int $idUser, int $themeId): bool
    {
        if (!in_array($themeId, array_column($this->getThemesDisponibles(), 'id'))) {
            return false;
        }
        $this->preferenceModel->modifierTheme($idUser, $themeId);
        $this->setPreferences($this->getPreferences($idUser));
        return true;
    }

    /** Enregistre la langue et l'applique tout de suite ; false si cette langue n'est pas disponible */
    public function changeLangue(int $idUser, int $langueId): bool
    {
        if (!in_array($langueId, array_column($this->getLanguesDisponibles(), 'id'))) {
            return false;
        }
        $this->preferenceModel->modifierLangue($idUser, $langueId);
        $this->setPreferences($this->getPreferences($idUser));
        return true;
    }

    private function themeExiste(string $theme): bool
    {
        return is_file(self::DOSSIER_THEMES . $theme . '.css');
    }
}
