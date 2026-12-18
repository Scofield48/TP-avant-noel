<?php
declare(strict_types=1);

namespace Bungalows;

final class Saison
{
    public const HAUTE = 150;
    public const MOYENNE = 120;
    public const BASSE = 100;
    public const WEEKEND = 120;

    public static function coefficient(string $nuit): int
    {
        $jourMois = substr($nuit, 5);
        if (($jourMois >= '07-15' && $jourMois <= '09-15') || $jourMois >= '12-15' || $jourMois <= '01-05') {
            return self::HAUTE;
        }
        if ($jourMois >= '05-01' && $jourMois <= '11-30') {
            return self::MOYENNE;
        }
        return self::BASSE;
    }

    public static function estHaute(string $nuit): bool
    {
        return self::coefficient($nuit) === self::HAUTE;
    }

    public static function estNoel(string $nuit): bool
    {
        $jourMois = substr($nuit, 5);
        return $jourMois >= '12-24' || $jourMois === '01-01';
    }

    public static function majorationWeekend(string $nuit): int
    {
        $jour = (int) Dates::lire($nuit)->format('N');
        return $jour === 5 || $jour === 6 ? self::WEEKEND : 100;
    }

    public static function prixNuit(int $prixBase, string $nuit): int
    {
        return intdiv($prixBase * self::coefficient($nuit) * self::majorationWeekend($nuit) + 5000, 10000);
    }

    public static function sejourMinimal(array $nuits): int
    {
        $minimum = 1;
        foreach ($nuits as $nuit) {
            if (self::estNoel($nuit)) {
                return 5;
            }
            if (self::estHaute($nuit)) {
                $minimum = 3;
            }
        }
        return $minimum;
    }
}
