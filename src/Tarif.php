<?php
declare(strict_types=1);

namespace Bungalows;

final class Tarif
{
    public const TAXE_ADULTE_NUIT = 2000;
    public const NUITS_TAXEES = 7;
    public const JOURS_ACOMPTE_INTEGRAL = 7;

    public static function remise(int $nuits, int $sejoursTermines, bool $hauteSaison): array
    {
        $duree = $nuits >= 14 ? 15 : ($nuits >= 7 ? 10 : 0);
        $fidelite = 0;
        if (!$hauteSaison) {
            $fidelite = $sejoursTermines >= 5 ? 8 : ($sejoursTermines >= 2 ? 5 : 0);
        }
        if ($duree === 0 && $fidelite === 0) {
            return ['type' => null, 'pourcentage' => 0];
        }
        if ($duree >= $fidelite) {
            return ['type' => 'LONGUE_DUREE', 'pourcentage' => $duree];
        }
        return ['type' => 'FIDELITE', 'pourcentage' => $fidelite];
    }

    public static function calculer(array $bungalow, array $demande, int $sejoursTermines, string $jour): array
    {
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $detail = [];
        $sousTotal = 0;
        $hauteSaison = false;
        foreach ($nuits as $nuit) {
            $prix = Saison::prixNuit((int) $bungalow['prix_base'], $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
            $hauteSaison = $hauteSaison || Saison::estHaute($nuit);
        }
        $nombre = count($nuits);
        $remise = self::remise($nombre, $sejoursTermines, $hauteSaison);
        $montantRemise = Arrondi::pourcentage($sousTotal, $remise['pourcentage']);
        $net = $sousTotal - $montantRemise;
        $taxe = self::TAXE_ADULTE_NUIT * $demande['adultes'] * min($nombre, self::NUITS_TAXEES);
        $integral = Dates::ecartJours($jour, $demande['arrivee']) < self::JOURS_ACOMPTE_INTEGRAL;
        $acompte = $integral ? $net : min($net, Arrondi::trentePourCentAuMille($net));
        return [
            'nuits' => $nombre,
            'detail' => $detail,
            'sous_total' => $sousTotal,
            'remise_type' => $remise['type'],
            'remise_pourcentage' => $remise['pourcentage'],
            'remise' => $montantRemise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $net + $taxe,
            'acompte' => $acompte,
            'acompte_integral' => $integral,
            'sejours_termines' => $sejoursTermines,
            'haute_saison' => $hauteSaison,
        ];
    }
}
