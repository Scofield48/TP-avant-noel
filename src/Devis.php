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
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $minimum = Saison::sejourMinimal($nuits);
        if (count($nuits) < $minimum) {
            $erreurs[] = sprintf(
                'Séjour minimal non respecté : %s minimum pour ces dates (%s demandée%s).',
                Format::pluriel($minimum, 'nuit', 'nuits'),
                Format::pluriel(count($nuits), 'nuit', 'nuits'),
                count($nuits) > 1 ? 's' : ''
            );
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
        $termines = Clients::sejoursTermines($db, $demande['email'], $jour);
        return ['erreurs' => [], 'devis' => Tarif::calculer($bungalow, $demande, $termines, $jour)];
    }
}
