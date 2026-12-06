<?php

namespace app\services\utils;

use app\services\exceptions\SessionException;
use Exception;

class ToucheurDeSession
{
    public static function start()
    {
        try {
            session_start();
        } catch (Exception $e) {
            throw new SessionException("");
        }
    }

    public static function destroy()
    {
        try {
            self::start();
            session_destroy();
        } catch (Exception $e) {
            throw new SessionException("");
        }
    }
}
