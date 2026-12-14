<?php

use app\controllers\AuthController;
use app\controllers\CertifierController;
use app\controllers\CommentController;
use app\controllers\DashboardController;
use app\controllers\MotDePasseController;
use app\controllers\PublicationController;
use app\controllers\UserController;
use app\middlewares\AdminMiddleware;
use app\middlewares\AuthMiddleware;
use app\models\LangueModel;
use app\models\LoginTentativeModel;
use app\models\ThemeModel;
use app\models\UserActiviteModel;
use app\models\UserModel;
use app\models\UserPreferenceModel;
use app\services\AuthService;
use app\services\UserService;
use flight\Engine;
use flight\net\Router;
use Tracy\Debugger;

/**
 * @var Router $router
 * @var Engine $app
 */
$users = new UserModel($app->db());
$userService = new UserService(
    $users,
    new UserActiviteModel($app->db()),
    new UserPreferenceModel($app->db()),
    new ThemeModel($app->db()),
    new LangueModel($app->db())
);
// thème et langue de toutes les pages, erreurs comprises : posés en session au login, par défaut pour un visiteur
$userService->appliquerPreferences($_SESSION['preference'] ?? UserService::PREFERENCE_DEFAUT);
// choix des menus « Thème » et « Langue » (header), réservés aux connectés
$app->view()->set('themes', isset($_SESSION['user']) ? $userService->getThemesDisponibles() : []);
$app->view()->set('langues', isset($_SESSION['user']) ? $userService->getLanguesDisponibles() : []);

$publication = new PublicationController($app);
$comment = new CommentController($app);
$user = new UserController($app, $userService);
$dashboard = new DashboardController($app);
$auth = new AuthController($app, $users, new AuthService($users, new LoginTentativeModel($app->db()), $userService));

$certifier = new CertifierController($app);
$motDePasse = new MotDePasseController($app);

$connecte = new AuthMiddleware($app);
$admin = new AdminMiddleware($app);
// visiteur : landing ; connecté : le fil
$router->get('/', [$publication, 'accueil']);

$router->group('', function (Router $router) use ($publication, $user, $comment, $certifier) {
    $router->post('/publication', [$publication, 'publier']);
    $router->get('/publication/@id:[0-9]+', [$publication, 'detail']);
    $router->post('/publication/@id:[0-9]+/supprimer', [$publication, 'supprimer']);
    $router->get('/publication/@id:[0-9]+/modifier', [$publication, 'formModifier']);
    $router->post('/publication/@id:[0-9]+/modifier', [$publication, 'modifier']);

    $router->post('/publication/@id:[0-9]+/commentaire', [$comment, 'commenter']);
    $router->post('/commentaire/@id:[0-9]+/supprimer', [$comment, 'supprimer']);

    $router->get('/user/@id:[0-9]+', [$user, 'espace']);

    $router->post('/changeTheme/@id:[0-9]+', [$user, 'changeTheme']);
    $router->post('/changeLangue/@id:[0-9]+', [$user, 'changeLangue']);

    $router->get('/profil', [$user, 'profil']);
    $router->post('/profil/mot-de-passe', [$user, 'changerMotDePasse']);
    $router->post('/profil/email', [$user, 'changerEmail']);
    // Verification par token 

    // envoie le mail ; le lien du mail mène à /certifier/<uuid>
    $router->get('/certifier/envoyer', [$certifier, 'sendEmail']);
    $router->get('/certifier/@token:[0-9a-f-]{36}', [$certifier, 'certifierEmail']);
}, [$connecte]);

$router->group('', function (Router $router) use ($user, $dashboard) {
    $router->post('/user/@id:[0-9]+/suspendre', [$user, 'suspendre']);
    $router->post('/user/@id:[0-9]+/reactiver', [$user, 'reactiver']);

    $router->get('/admin', [$dashboard, 'index']);
    $router->get('/admin/corbeille', [$dashboard, 'corbeille']);
    $router->post('/admin/corbeille/@id:[0-9]+/restaurer', [$dashboard, 'restaurer']);
    $router->post('/admin/corbeille/@id:[0-9]+/supprimer', [$dashboard, 'supprimerDefinitivement']);
}, [$admin]);

$router->get('/login', [$auth, 'formLogin']);
$router->post('/login', [$auth, 'login']);
$router->get('/signup', [$auth, 'formInscription']);
$router->post('/signup', [$auth, 'inscrire']);
$router->post('/logout', [$auth, 'logout']);
// mot de passe oublié : demande du lien, puis choix du nouveau mot de passe via le lien du mail
$router->get('/password/forgot', [$motDePasse, 'formOubli']);
$router->post('/password/forgot', [$motDePasse, 'envoyerLien']);
$router->get('/password/reset/@token:[0-9a-f-]{36}', [$motDePasse, 'formReinitialisation']);
$router->post('/password/reset/@token:[0-9a-f-]{36}', [$motDePasse, 'reinitialiser']);

// Pages d'erreur : même layout que le site ; halt() envoie la page et arrête le script
$app->map('pageErreur', function (int $code, string $cle) use ($app): void {
    $vue = $app->view();
    $vue->set('userConnecte', $_SESSION['user'] ?? null);
    $vue->set('csrf', $_SESSION['csrf'] ?? '');
    $contenu = $vue->fetch('errors/erreur', ['code' => $code, 'message' => $vue->get('lang')->get($cle)]);
    $app->halt($code, $vue->fetch('common/layout', [
        'titre' => (string) $code,
        'css' => [],
        'ts' => [],
        'classePage' => 'erreur',
        'contenu' => $contenu,
    ]));
});

$app->map('notFound', fn() => $app->pageErreur(404, "Cette page n'existe pas."));
$app->map('methodNotFound', function ($route) use ($app): void {
    $app->response()->setHeader('Allow', implode(', ', $route->methods));
    $app->pageErreur(405, "Cette action n'est pas possible depuis cette adresse.");
});
// si production
$app->map('error', function (Throwable $e) use ($app): void {
    Debugger::log($e, Debugger::EXCEPTION);
    $app->pageErreur(500, 'Une erreur est survenue. Réessaie plus tard.');
});
