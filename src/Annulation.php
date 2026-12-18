<?php
declare(strict_types=1);

namespace Bungalows;

final class Annulation
{
    public static function seuils(bool $hauteSaison): array
    {
        return $hauteSaison ? [28, 14, 4] : [14, 7, 2];
    }

    public static function pourcentage(int $jours, bool $hauteSaison): int
    {
        [$gratuit, $tardif, $dernier] = self::seuils($hauteSaison);
        if ($jours >= $gratuit) {
            return 0;
        }
        if ($jours >= $tardif) {
            return 30;
        }
        if ($jours >= $dernier) {
            return 70;
        }
        return 100;
    }

    public static function calculer(array $reservation, string $jour): array
    {
        $jours = Dates::ecartJours($jour, $reservation['arrivee']);
        $hauteSaison = Saison::estHaute($reservation['arrivee']);
        $pourcentage = self::pourcentage($jours, $hauteSaison);
        $penalite = Arrondi::pourcentage((int) $reservation['net'], $pourcentage);
        $verse = (int) $reservation['verse'];
        return [
            'jours' => $jours,
            'haute_saison' => $hauteSaison,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }
}
