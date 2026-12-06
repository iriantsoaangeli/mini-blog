<?php
namespace app\utils;

class Format
{
    public static function date(?string $dateSql): string
    {
        if ($dateSql === null || $dateSql === '') {
            return '';
        }

        $date = new \DateTimeImmutable($dateSql, new \DateTimeZone('UTC'));
        $date = $date->setTimezone(new \DateTimeZone(date_default_timezone_get()));

        return strtolower($date->format('j F Y'));
    }
}
