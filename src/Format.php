<?php
declare(strict_types=1);

namespace Bungalows;

final class Format
{
    public static function ariary(int $montant): string
    {
        return number_format($montant, 0, ',', ' ') . ' Ar';
    }

    public static function pluriel(int $nombre, string $singulier, string $pluriel): string
    {
        return $nombre . ' ' . ($nombre > 1 ? $pluriel : $singulier);
    }
}
