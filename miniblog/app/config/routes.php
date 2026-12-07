<?php

use app\controllers\AuthController;
use app\controllers\CommentController;
use app\controllers\PublicationController;
use app\controllers\UserController;
use app\models\UserModel;
use app\services\AuthService;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */
$publication = new PublicationController($app);
$comment = new CommentController($app);
$user = new UserController($app);
$users = new UserModel($app->db());
$auth = new AuthController($app, $users, new AuthService($users));

$router->get('/', [$publication, 'accueil']);
$router->post('/publication', [$publication, 'publier']);
$router->get('/publication/@id:[0-9]+', [$publication, 'detail']);
$router->post('/publication/@id:[0-9]+/supprimer', [$publication, 'supprimer']);
$router->get('/publication/@id:[0-9]+/modifier', [$publication, 'formModifier']);
$router->post('/publication/@id:[0-9]+/modifier', [$publication, 'modifier']);

$router->post('/publication/@id:[0-9]+/commentaire', [$comment, 'commenter']);
$router->post('/commentaire/@id:[0-9]+/supprimer', [$comment, 'supprimer']);

$router->get('/user/@id:[0-9]+', [$user, 'espace']);

$router->get('/login', [$auth, 'formLogin']);
$router->post('/login', [$auth, 'login']);
$router->get('/signup', [$auth, 'formInscription']);
$router->post('/signup', [$auth, 'inscrire']);
$router->post('/logout', [$auth, 'logout']);
$router->get('/password/forgot', [$auth, 'motDePasseOublie']);

// Page 404 -> adresse inconnue
$app->map('notFound', function () use ($app) {
    $app->response()->status(404);
    $app->view()->set('userConnecte', $_SESSION['user'] ?? null);
    $app->view()->set('csrf', $_SESSION['csrf'] ?? '');
    $app->render('errors/erreur', ['code' => 404, 'message' => 'Cette page n\'existe pas.'], 'contenu');
    $app->render('common/layout', ['titre' => 'Page introuvable', 'css' => [], 'ts' => [], 'classePage' => 'erreur']);
});
