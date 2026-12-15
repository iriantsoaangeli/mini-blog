<?php

namespace app\utils;

use app\services\exceptions\HttpException;
use flight\Engine;
use Throwable;

/** Toutes les réponses JSON de l'API (format v1) */
class Reponse
{
    public const MESSAGES = [
        400 => 'Requête invalide',
        401 => 'Authentification requise',
        403 => 'Accès refusé',
        404 => 'Ressource introuvable',
        405 => 'Méthode non autorisée',
        409 => 'Conflit',
        500 => 'Erreur interne du serveur',
    ];

    public function __construct(private Engine $app) {}

    /** Vrai pour toute URL de l'API : on répond alors en JSON */
    public function estApi(): bool
    {
        return str_starts_with($this->app->request()->url, '/api/');
    }

    /** Succès v1 : les données seules, sans enveloppe */
    public function ok(mixed $donnees, int $code = 200): void
    {
        $this->app->jsonHalt($donnees, $code, true, 'utf-8', JSON_UNESCAPED_UNICODE);
    }

    public function cree(array $donnees, string $location): void
    {
        $this->app->response()->setHeader('Location', $location);
        $this->ok($donnees, 201);
    }

    public function vide(): void
    {
        $this->app->halt(204);
    }

    /** Erreur v1 : {"erreur": {"code", "message", "details"?}} */
    public function erreur(int $code, ?string $message = null, array $details = []): void
    {
        $erreur = ['code' => $code, 'message' => $message ?? self::MESSAGES[$code] ?? 'Erreur'];
        if ($details) {
            $erreur['details'] = $details;
        }
        $this->ok(['erreur' => $erreur], $code);
    }

    /** $details : ['champ' => 'message'] */
    public function validation(array $details): void
    {
        $this->erreur(400, 'Données invalides', $details);
    }

    /** HttpException → son code ; toute autre exception → 500 sans détail */
    public function depuisException(Throwable $e): void
    {
        $code = $e->getCode();
        if ($e instanceof HttpException && $code >= 400 && $code <= 599) {
            $this->erreur($code, $e->getMessage() ?: null, $e->getDetails());
            return;
        }
        $this->erreur(500);
    }

    /** Partie 8 du TP : en-têtes qui annoncent la fin de la v1 */
    public function deprecier(string $dateFin, string $remplacement): void
    {
        $this->app->response()
            ->setHeader('Deprecation', 'true')
            ->setHeader('Sunset', $dateFin)
            ->setHeader('Link', '<' . $remplacement . '>; rel="successor-version"');
    }
}
