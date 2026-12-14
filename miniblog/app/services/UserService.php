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

    /** Thème du user ; THEME_DEFAUT s'il n'en a pas ou si le fichier <nom>.css n'existe pas */
    public function getTheme(int $id): string
    {
        $theme = $this->userModel->getTheme($id);
        if ($theme === null || !$this->fichierExiste($theme)) {
            return self::THEME_DEFAUT;
        }
        return $theme;
    }

    /** La session garde le thème pour les pages suivantes, la vue l'applique à la page en cours */
    public function setTheme(string $theme): void
    {
        $_SESSION['theme'] = $theme;
        Flight::view()->set('theme', $theme);
    }

    /** Thèmes de la base dont le fichier CSS existe : les seuls qu'on peut choisir */
    public function getThemesDisponibles(): array
    {
        return array_values(array_filter(
            $this->themeModel->getAll(),
            fn(array $theme): bool => $this->fichierExiste($theme['nom'])
        ));
    }

    /** Enregistre le thème et l'applique tout de suite ; false si ce thème n'est pas disponible */
    public function changeTheme(int $userId, int $themeId): bool
    {
        foreach ($this->getThemesDisponibles() as $theme) {
            if ((int) $theme['id'] === $themeId) {
                $this->userModel->modifierTheme($userId, $themeId);
                $this->setTheme($theme['nom']);
                return true;
            }
        }
        return false;
    }

    private function fichierExiste(string $theme): bool
    {
        return is_file(self::DOSSIER_THEMES . $theme . '.css');
    }
}
