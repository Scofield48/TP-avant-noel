<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Recherche
{
    public const HORIZON_JOURS = 365;

    public static function prochaineArrivee(PDO $db, int $idBungalow, int $nuits, string $debut): ?string
    {
        for ($i = 0; $i <= self::HORIZON_JOURS; $i++) {
            $arrivee = Dates::ajouter($debut, $i);
            if (Disponibilite::estLibre($db, $idBungalow, $arrivee, Dates::ajouter($arrivee, $nuits))) {
                return $arrivee;
            }
        }
        return null;
    }

    public static function executer(PDO $db, int $idBungalow, int $nuits, string $debut): array
    {
        $bungalow = Devis::bungalow($db, $idBungalow);
        if ($bungalow === null) {
            return ['type' => 'erreur', 'texte' => 'Bungalow inexistant.'];
        }
        if (Dates::lire($debut) === null) {
            return ['type' => 'erreur', 'texte' => 'Date de début invalide : le format attendu est AAAA-MM-JJ et la date doit exister.'];
        }
        if ($nuits < 1 || $nuits > Verification::NUITS_MAX) {
            return ['type' => 'erreur', 'texte' => sprintf('Le nombre de nuits doit être compris entre 1 et %d.', Verification::NUITS_MAX)];
        }
        $arrivee = self::prochaineArrivee($db, $idBungalow, $nuits, $debut);
        if ($arrivee === null) {
            return ['type' => 'erreur', 'texte' => sprintf(
                'Aucune arrivée possible pour %s dans le bungalow %s pendant un an à partir du %s.',
                Format::pluriel($nuits, 'nuit', 'nuits'),
                $bungalow['nom'],
                $debut
            )];
        }
        return ['type' => 'ok', 'texte' => sprintf(
            'Première arrivée possible pour %s dans le bungalow %s : le %s (départ le %s).',
            Format::pluriel($nuits, 'nuit', 'nuits'),
            $bungalow['nom'],
            $arrivee,
            Dates::ajouter($arrivee, $nuits)
        )];
    }
}
