<?php
namespace app\utils;

class Format
{
    private const MOIS = [
        1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
        'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
    ];

    public static function date(?string $dateSql): string
    {
        if ($dateSql === null || $dateSql === '') {
            return '';
        }

        $date = new \DateTimeImmutable($dateSql, new \DateTimeZone('UTC'));
        $date = $date->setTimezone(new \DateTimeZone(date_default_timezone_get()));

        return $date->format('j') . ' ' . self::MOIS[(int) $date->format('n')] . ' ' . $date->format('Y');
    }
}
