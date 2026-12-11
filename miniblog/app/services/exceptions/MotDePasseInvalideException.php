<?php

namespace app\services\exceptions;

use Exception;

/** Nouveau mot de passe refusé (trop court, confirmation différente) ; le message est affiché tel quel */
class MotDePasseInvalideException extends Exception
{
}
