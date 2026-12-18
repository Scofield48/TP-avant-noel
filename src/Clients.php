<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Clients
{
    public static function normaliser(string $email): string
    {
        return strtolower(trim($email));
    }

    public static function sejoursTermines(PDO $db, string $email, string $jour): int
    {
        $email = self::normaliser($email);
        if ($email === '') {
            return 0;
        }
        $requete = $db->prepare(
            "SELECT COUNT(*) FROM reservation
              WHERE LOWER(TRIM(email)) = :email
                AND statut = 'CONFIRMEE'
                AND depart <= :jour"
        );
        $requete->execute(['email' => $email, 'jour' => $jour]);
        return (int) $requete->fetchColumn();
    }
}
