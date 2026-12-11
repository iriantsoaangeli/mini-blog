<?php

use flight\debug\tracy\TracyExtensionLoader;
use Tracy\Debugger;

// Set the default timezone
date_default_timezone_set('Indian/Antananarivo');   // dates SQLite en UTC, affichées à l'heure de Madagascar

// Set the error reporting level
error_reporting(E_ALL);

// Set the default character encoding
if(function_exists('mb_internal_encoding') === true) {
	mb_internal_encoding('UTF-8');
}

// Set the default locale
if(function_exists('setlocale') === true) {
	setlocale(LC_ALL, 'en_US.UTF-8');
}

// Get the $app var to use below
if(empty($app)) {
	$app = Flight::app();
}

// if you want to load classes that have underscores in them, comment out the following line
// Loader::setV2ClassLoading(false);

// This autoloads your code in the app directory so you don't have to require_once everything
$app->path(__DIR__ . $ds . '..' . $ds . '..');

// This is where you can set some flight config variables. 
$app->set('flight.base_url', '/'); // if this is in a subdirectory, you'll need to change this
$app->set('flight.case_sensitive', false); // if you want case sensitive routes, set this to true
$app->set('flight.log_errors', true); // if you want to log errors, set this to true
// flight.handle_errors : réglé plus bas, après Debugger::enable() (dépend du mode local / production)
$app->set('flight.views.path', __DIR__ . $ds . '..' . $ds . 'views'); // set the path to your view/template/ui files
$app->set('flight.views.extension', '.php'); // set the file extension for your view/template/ui files
$app->set('flight.content_length', true); // if flight should send a content length header
$app->set('miniblog.comptes_test', false); // if you want to enable test accounts, set this to true
$app->set('miniblog.url', 'http://localhost:8000'); // adresse du site, sans / final (sert aux liens des mails)
$app->set('mail.expediteur', 'ton-adresse@gmail.com'); // compte Gmail qui envoie les mails (aussi login SMTP)
$app->set('smtp.host', 'smtp.gmail.com'); // serveur SMTP
$app->set('smtp.pass', 'ton-mot-de-passe-application'); // mot de passe d'application Gmail, jamais le vrai mot de passe du compte

/* 
 * Get Tracy up and running
 * 
 * There lots of setup options for Tracy! Logs, emails, clicking to
 * open in your editor and a lot more!
 * Check out the docs here:
 * https://tracy.nette.org/
 */
Debugger::enable(); // auto tries to figure out your environment
// Debugger::enable(Debugger::DEVELOPMENT) // sometimes you have to be explicit (also Debugger::PRODUCTION)
// Debugger::enable('23.75.345.200'); // you can also provide an array of IP addresses
Debugger::$logDirectory = __DIR__ . $ds . '..' . $ds . 'log';
// local : Tracy affiche la page rouge (pile d'appels) ; production : Flight attrape, Tracy logue dans app/log/
$app->set('flight.handle_errors', Debugger::$productionMode);
Debugger::$strictMode = !Debugger::$productionMode;
// Debugger::$strictMode = E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED; // all errors except deprecated notices
// local seulement : le loader remet flight.handle_errors à false (sinon pas de page 500 en production)
if (!Debugger::$productionMode && Debugger::$showBar && php_sapi_name() !== 'cli') {
    $app->set('flight.content_length', false); // if Debugger bar is visible, then content-length can not be set by Flight
	(new TracyExtensionLoader($app));
}

/* 
 * This is where you will store database credentials, api credentials
 * and other sensitive information. This file will not be tracked by git
 * as you shouldn't be pushing sensitive information to a public or private
 * repository.
 * 
 * What you store here is totally up to you.
 * 
 * P.S. When you require a php file and that file returns an array, the array
 * will be returned by the require statement where you can assign it to a var.
 * Ex: $config = require('config.php');
 */
return [
	'database' => [
		// uncomment the below 4 lines for mysql
		// 'host' => 'localhost',
		// 'dbname' => 'dbname',
		// 'user' => 'user',
		// 'password' => 'password'

		// SQLite : base dans miniblog/db/
		'file_path' => __DIR__ . $ds . '..' . $ds . '..' . $ds . 'db' . $ds . 'miniblog.sqlite'
	],

	// this is just here for an example
	// 'google_oauth' => [
	// 	'client_id' => 'client_id',
	// 	'client_secret' => 'client_secret',
	// 	'redirect_uri' => 'redirect_uri'
	// ],
];
