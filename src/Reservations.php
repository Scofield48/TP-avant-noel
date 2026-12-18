<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use PDOException;

final class Reservations
{
    public static function reserver(PDO $db, array $demande, string $jour): array
    {
        $occupation = self::ouvrirTransaction($db);
        if ($occupation !== null) {
            return ['ok' => false, 'erreurs' => [$occupation], 'id' => null, 'devis' => null];
        }
        $termine = false;
        try {
            $evaluation = Devis::evaluer($db, $demande, $jour);
            $erreurs = $evaluation['erreurs'];
            if ($erreurs === [] && ($demande['nom_client'] === '' || $demande['email'] === '')) {
                $erreurs[] = "Le nom du client et son adresse e-mail sont obligatoires.";
            }
            if ($erreurs !== []) {
                return ['ok' => false, 'erreurs' => $erreurs, 'id' => null, 'devis' => null];
            }
            $devis = $evaluation['devis'];
            $insertion = $db->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
                 VALUES
                    (:bungalow, :nom, :email, :arrivee, :depart, :adultes, :enfants, 'CONFIRMEE', :net, :taxe, :verse, :cree)"
            );
            $insertion->execute([
                'bungalow' => $demande['id_bungalow'],
                'nom' => $demande['nom_client'],
                'email' => $demande['email'],
                'arrivee' => $demande['arrivee'],
                'depart' => $demande['depart'],
                'adultes' => $demande['adultes'],
                'enfants' => $demande['enfants'],
                'net' => $devis['net'],
                'taxe' => $devis['taxe'],
                'verse' => $devis['acompte'],
                'cree' => $jour,
            ]);
            $id = (int) $db->lastInsertId();
            $db->exec('COMMIT');
            $termine = true;
            return ['ok' => true, 'erreurs' => [], 'id' => $id, 'devis' => $devis];
        } finally {
            if (!$termine) {
                self::annulerTransaction($db);
            }
        }
    }

    public static function annuler(PDO $db, int $id, string $jour): array
    {
        if (Dates::lire($jour) === null) {
            return self::refus("Date invalide (date du jour) : le format attendu est AAAA-MM-JJ et la date doit exister.");
        }
        $occupation = self::ouvrirTransaction($db);
        if ($occupation !== null) {
            return self::refus($occupation);
        }
        $termine = false;
        try {
            $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
            $requete->execute(['id' => $id]);
            $reservation = $requete->fetch();
            if ($reservation === false) {
                return self::refus('Réservation inconnue.');
            }
            if ($reservation['statut'] === 'ANNULEE') {
                return self::refus('Cette réservation est déjà annulée.');
            }
            if ($jour >= $reservation['depart']) {
                return self::refus(sprintf(
                    "Annulation impossible : le séjour est terminé (départ le %s, date d'annulation %s).",
                    $reservation['depart'],
                    $jour
                ));
            }
            $calcul = Annulation::calculer($reservation, $jour);
            $miseAJour = $db->prepare(
                "UPDATE reservation
                    SET statut = 'ANNULEE', penalite = :penalite, remboursement = :remboursement, annulee_le = :jour
                  WHERE id = :id AND statut = 'CONFIRMEE'"
            );
            $miseAJour->execute([
                'penalite' => $calcul['penalite'],
                'remboursement' => $calcul['remboursement'],
                'jour' => $jour,
                'id' => $id,
            ]);
            $db->exec('COMMIT');
            $termine = true;
            return ['ok' => true, 'erreurs' => [], 'id' => $id, 'jour' => $jour] + $calcul;
        } finally {
            if (!$termine) {
                self::annulerTransaction($db);
            }
        }
    }

    private static function ouvrirTransaction(PDO $db): ?string
    {
        try {
            $db->exec('BEGIN IMMEDIATE');
        } catch (PDOException $e) {
            $code = (int) ($e->errorInfo[1] ?? 0);
            if ($code === 5 || $code === 6) {
                return 'Le système est occupé par une autre opération en cours : veuillez réessayer dans un instant.';
            }
            throw $e;
        }
        return null;
    }

    private static function annulerTransaction(PDO $db): void
    {
        try {
            $db->exec('ROLLBACK');
        } catch (PDOException $e) {
            if (!str_contains($e->getMessage(), 'no transaction is active')) {
                throw $e;
            }
        }
    }

    private static function refus(string $texte): array
    {
        return ['ok' => false, 'erreurs' => [$texte], 'id' => null];
    }
}
