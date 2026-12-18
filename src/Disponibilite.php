<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public static function conflits(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): array
    {
        $requete = $db->prepare(
            "SELECT
                (SELECT COUNT(*) FROM reservation
                  WHERE id_bungalow = :bungalow
                    AND statut = 'CONFIRMEE'
                    AND arrivee < :depart
                    AND depart > :arrivee
                    AND (:ignorer IS NULL OR id <> :ignorer)) AS reservations,
                (SELECT COUNT(*) FROM fermeture
                  WHERE id_bungalow = :bungalow
                    AND debut < :depart
                    AND fin > :arrivee) AS fermetures"
        );
        $requete->execute([
            'bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
            'ignorer' => $ignorer,
        ]);
        $ligne = $requete->fetch();
        return ['reservations' => (int) $ligne['reservations'], 'fermetures' => (int) $ligne['fermetures']];
    }

    public static function estLibre(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): bool
    {
        $conflits = self::conflits($db, $idBungalow, $arrivee, $depart, $ignorer);
        return $conflits['reservations'] + $conflits['fermetures'] === 0;
    }
}
