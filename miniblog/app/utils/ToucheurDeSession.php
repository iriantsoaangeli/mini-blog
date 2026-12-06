<?php

namespace app\utils;

use app\services\exceptions\SessionException;
use Exception;

class ToucheurDeSession
{
    public static function start()
    {
        try {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
        } catch (Exception $e) {
            throw new SessionException("La session n'a pas peu etre demaree");
        }
    }

    public static function destroy()
    {
        try {
            self::start();
            session_destroy();
        } catch (Exception $e) {
            throw new SessionException("La session n'a pas pu etre detruite");
        }
        catch(SessionException $s){
            throw $s ;
        }
    }
}
