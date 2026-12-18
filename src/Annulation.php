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
    $dateArrivee = $reservation['arrivee'];
    $joursRestants = Dates::ecartJours($jour, $dateArrivee);

    $estHauteSaison = Saison::estHaute($dateArrivee);
    $tauxPenalite = self::pourcentage($joursRestants, $estHauteSaison);

    $montantNet = (int) $reservation['net'];
    $montantVerse = (int) $reservation['verse'];

    $montantPenalite = Arrondi::pourcentage($montantNet, $tauxPenalite);

    $montantRembourse = max(0, $montantVerse - $montantPenalite);
    $montantRestant = max(0, $montantPenalite - $montantVerse);

    return [
        'jours' => $joursRestants,
        'haute_saison' => $estHauteSaison,
        'pourcentage' => $tauxPenalite,
        'penalite' => $montantPenalite,
        'remboursement' => $montantRembourse,
        'reste_du' => $montantRestant,
    ];
}
}