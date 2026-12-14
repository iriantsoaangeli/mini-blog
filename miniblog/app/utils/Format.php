<?php
namespace app\utils;

class Format
{
    public static function date(?string $dateSql, LangDispenser $lang): string
    {
        if ($dateSql === null || $dateSql === '') {
            return '';
        }

        $date = new \DateTimeImmutable($dateSql, new \DateTimeZone('UTC'));
        $date = $date->setTimezone(new \DateTimeZone(date_default_timezone_get()));

        return $lang->get(
            'date.complete',
            $date->format('j'),
            $lang->liste('date.mois')[(int) $date->format('n') - 1],
            $date->format('Y')
        );
    }
}
