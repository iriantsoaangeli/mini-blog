<?php

/*
 * This is the file called bootstrap who's job is to make sure that all the
 * required services, plugins, connections, etc. are loaded and ready to go
 * for every request made to the application.
 */
$ds = DIRECTORY_SEPARATOR;
require(__DIR__ . $ds . '..' . $ds . '..' . $ds . 'vendor' . $ds . 'autoload.php');
if(file_exists(__DIR__. $ds . 'config.php') === false) {
	Flight::halt(500, 'Config file not found. Please create a config.php file in the app/config directory to get started.');
}

// It is better practice to not use static methods for everything. It makes your
// app much more difficult to unit test easily.
// This is important as it connects any static calls to the same $app object
// Session PHP : nécessaire pour l'utilisateur connecté et le jeton CSRF
ini_set('session.use_strict_mode', '1');   // refuse un id de session inventé par le visiteur
ini_set('session.gc_maxlifetime', '7200');
session_set_cookie_params([
    'lifetime' => 0,                        // cookie supprimé à la fermeture du navigateur
    'path'     => '/',
    'httponly' => true,                     // illisible en JS (vol par XSS impossible)
    'samesite' => 'Lax',                    // pas envoyé par un formulaire posté depuis un autre site
    'secure'   => isset($_SERVER['HTTPS']),
]);
session_start();

// 2 h sans activité → session vidée (déconnecté)
if (isset($_SESSION['derniere_activite']) && time() - $_SESSION['derniere_activite'] > 7200) {
    session_unset();
    session_destroy();
    session_start();
}
$_SESSION['derniere_activite'] = time();

$app = Flight::app();

/*
 * Load the config file
 * P.S. When you require a php file and that file returns an array, the array
 * will be returned by the require statement where you can assign it to a var.
 */
$config = require('config.php');

// Whip out the ol' router and we'll pass that to the routes file
$router = $app->router();

/*
 * Load the routes file. the $router variable above is passed into the routes.php
 * file below so that you can define routes in that file.
 * A route is really just a URL, but saying route makes you sound cooler.
 * When someone hits that URL, you point them to a function or method 
 * that will handle the request.
 */
// routes.php est chargé plus bas, après services.php (les contrôleurs utilisent $app->db())
/*
 * You additionally could just define the routes in this file. It's up to you.
 * Example:
	$router->get('/', function() {
		echo 'Hello World!';
	});
*/

/*
 * Load the services file.
 * A "service" is basically something special that you want to use in your app.
 * For instance, need a database connection? You can set up a database service.
 * Need caching? You can setup a Redis service
 * Need to send email? You can setup a mailgun/sendgrid/whatever service to send emails.
 * Need to send SMS? You can setup a Twilio service.
 * 
 * All the services and how they are configured are setup in the services file.
 * In many cases, services are all attached to something called a "services container"
 * or more simply, a "container". The container manages if you should share the same
 * service, or if you should create a new instance of the service every time you need it.
 * That's a discussion for another day. Suffice to say, that Flight has a basic concept
 * of a services container by registering classes to the Engine class.
 */ 
require('services.php');
require('routes.php');

// At this point, your app should have all the instructions it needs and it'll
// "start" processing everything. This is where the magic happens.
$app->start();
/*
 .----..---.  .--.  .----.  .---.     .---. .-. .-.  .--.  .---.    .----. .-. .-..----. .----..-.  .-.
{ {__ {_   _}/ {} \ | {}  }{_   _}   {_   _}| {_} | / {} \{_   _}   | {}  }| { } || {}  }| {}  }\ \/ / 
.-._} } | | /  /\  \| .-. \  | |       | |  | { } |/  /\  \ | |     | .--' | {_} || .--' | .--'  }  {  
`----'  `-' `-'  `-'`-' `-'  `-'       `-'  `-' `-'`-'  `-' `-'     `-'    `-----'`-'    `-'     `--'  
*/