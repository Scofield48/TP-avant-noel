<?php
declare(strict_types=1);

namespace Bungalows;

final class Arrondi
{
    public static function pourcentage(int $valeur, int $pourcentage): int
    {
        return intdiv($valeur * $pourcentage + 50, 100);
    }

    public static function trentePourCentAuMille(int $valeur): int
    {
        return intdiv($valeur * 30 + 99999, 100000) * 1000;
    }
}
