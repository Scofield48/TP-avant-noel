<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Devis
{
    public static function bungalow(PDO $db, int $id): ?array
    {
        $requete = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();
        return $ligne === false ? null : $ligne;
    }

    public static function evaluer(PDO $db, array $demande, string $jour): array
    {
        $dateInvalide = Verification::dates($demande, $jour);
        if ($dateInvalide !== null) {
            return ['erreurs' => [$dateInvalide], 'devis' => null];
        }
        $bungalow = self::bungalow($db, $demande['id_bungalow']);
        $erreurs = Verification::demande($demande, $bungalow, $jour);
        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'devis' => null];
        }
        $conflits = Disponibilite::conflits($db, $demande['id_bungalow'], $demande['arrivee'], $demande['depart']);
        if ($conflits['reservations'] > 0) {
            $erreurs[] = 'Bungalow indisponible : une réservation confirmée occupe au moins une nuit de cette période.';
        }
        if ($conflits['fermetures'] > 0) {
            $erreurs[] = 'Bungalow indisponible : une période de fermeture couvre au moins une nuit de cette période.';
        }
        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'devis' => null];
        }
        return ['erreurs' => [], 'devis' => null];
    }
}
