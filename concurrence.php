<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\Reservations;

const ARRIVEE = '2027-03-10';
const DEPART = '2027-03-13';
const JOUR = '2026-12-18';

function fichierNeuf(): string
{
    $chemin = tempnam(sys_get_temp_dir(), 'bungalows');
    $db = Base::fichier($chemin, 0);
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
    return $chemin;
}

function demandeClient(string $nom): array
{
    return [
        'id_bungalow' => 1,
        'nom_client' => $nom,
        'email' => strtolower($nom) . '@exemple.mg',
        'arrivee' => ARRIVEE,
        'depart' => DEPART,
        'adultes' => 2,
        'enfants' => 0,
    ];
}

function inserer(PDO $db, string $nom): void
{
    $db->prepare(
        "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
         VALUES (1, :nom, :email, :arrivee, :depart, 2, 0, 'CONFIRMEE', 360000, 12000, 108000, :jour)"
    )->execute([
        'nom' => $nom,
        'email' => strtolower($nom) . '@exemple.mg',
        'arrivee' => ARRIVEE,
        'depart' => DEPART,
        'jour' => JOUR,
    ]);
}

function compter(PDO $db): int
{
    $requete = $db->prepare("SELECT COUNT(*) FROM reservation WHERE id_bungalow = 1 AND statut = 'CONFIRMEE' AND arrivee < :depart AND depart > :arrivee");
    $requete->execute(['arrivee' => ARRIVEE, 'depart' => DEPART]);
    return (int) $requete->fetchColumn();
}

echo "=== (a) Vérification puis insertion SANS verrou ===" . PHP_EOL;
$chemin = fichierNeuf();
$a = Base::fichier($chemin, 0);
$b = Base::fichier($chemin, 0);
$libreA = Disponibilite::estLibre($a, 1, ARRIVEE, DEPART);
$libreB = Disponibilite::estLibre($b, 1, ARRIVEE, DEPART);
echo 'Client A : bungalow libre ? ' . ($libreA ? 'oui' : 'non') . PHP_EOL;
echo 'Client B : bungalow libre ? ' . ($libreB ? 'oui' : 'non') . PHP_EOL;
if ($libreA) {
    inserer($a, 'Rakoto');
    echo 'Client A : réservation insérée' . PHP_EOL;
}
if ($libreB) {
    inserer($b, 'Rasoa');
    echo 'Client B : réservation insérée' . PHP_EOL;
}
$nombre = compter($a);
echo 'Réservations confirmées sur la même période : ' . $nombre . ($nombre > 1 ? '  => DOUBLE RÉSERVATION' : '') . PHP_EOL;
unset($a, $b);
unlink($chemin);

echo PHP_EOL . "=== (b) Réservation protégée par BEGIN IMMEDIATE ===" . PHP_EOL;
$chemin = fichierNeuf();
$a = Base::fichier($chemin, 0);
$b = Base::fichier($chemin, 0);
$a->exec('BEGIN IMMEDIATE');
echo 'Client A : transaction BEGIN IMMEDIATE ouverte' . PHP_EOL;
echo 'Client A : bungalow libre ? ' . (Disponibilite::estLibre($a, 1, ARRIVEE, DEPART) ? 'oui' : 'non') . PHP_EOL;
$essai = Reservations::reserver($b, demandeClient('Rasoa'), JOUR);
echo 'Client B pendant la transaction de A : ' . ($essai['ok'] ? 'réservation acceptée' : 'REFUSÉ - ' . $essai['erreurs'][0]) . PHP_EOL;
inserer($a, 'Rakoto');
$a->exec('COMMIT');
echo 'Client A : réservation insérée et transaction validée (COMMIT)' . PHP_EOL;
$essai = Reservations::reserver($b, demandeClient('Rasoa'), JOUR);
echo 'Client B après le COMMIT de A : ' . ($essai['ok'] ? 'réservation acceptée' : 'REFUSÉ - ' . $essai['erreurs'][0]) . PHP_EOL;
$nombre = compter($a);
echo 'Réservations confirmées sur la même période : ' . $nombre . ($nombre === 1 ? '  => une seule réservation, aucun doublon' : '  => ANOMALIE') . PHP_EOL;
unset($a, $b);
unlink($chemin);
