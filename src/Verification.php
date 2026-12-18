<?php
declare(strict_types=1);

namespace Bungalows;

final class Verification
{
    public const NUITS_MAX = 30;

    public static function dates(array $demande, string $jour): ?string
    {
        $invalides = [];
        if (Dates::lire($demande['arrivee']) === null) {
            $invalides[] = 'arrivée';
        }
        if (Dates::lire($demande['depart']) === null) {
            $invalides[] = 'départ';
        }
        if (Dates::lire($jour) === null) {
            $invalides[] = 'date du jour';
        }
        if ($invalides === []) {
            return null;
        }
        return 'Date invalide (' . implode(', ', $invalides) . ") : le format attendu est AAAA-MM-JJ et la date doit exister.";
    }

    public static function demande(array $demande, ?array $bungalow, string $jour): array
    {
        $erreurs = [];
        if ($bungalow === null) {
            $erreurs[] = 'Bungalow inexistant.';
        }
        if ($demande['arrivee'] < $jour) {
            $erreurs[] = sprintf("L'arrivée (%s) est dans le passé : la date du jour est le %s.", $demande['arrivee'], $jour);
        }
        if ($demande['depart'] <= $demande['arrivee']) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        } else {
            $nuits = Dates::ecartJours($demande['arrivee'], $demande['depart']);
            if ($nuits > self::NUITS_MAX) {
                $erreurs[] = sprintf('Le séjour dépasse %d nuits (%d nuits demandées).', self::NUITS_MAX, $nuits);
            }
        }
        if ($demande['adultes'] < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ($demande['enfants'] < 0) {
            $erreurs[] = "Le nombre d'enfants ne peut pas être négatif.";
        }
        if ($bungalow !== null) {
            $places = max(0, $demande['adultes']) + intdiv(max(0, $demande['enfants']) + 1, 2);
            if ($places > (int) $bungalow['capacite']) {
                $erreurs[] = sprintf(
                    'Capacité dépassée : %d places nécessaires (adultes + enfants/2 arrondi au supérieur), le bungalow %s en offre %d.',
                    $places,
                    $bungalow['nom'],
                    (int) $bungalow['capacite']
                );
            }
        }
        return $erreurs;
    }
}
