<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/seed.sql'));
$db->exec(file_get_contents(__DIR__ . '/bonus-declencheur.sql'));

$requete = "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
            VALUES (1, '%s', '%s', '%s', '%s', 2, 0, 'CONFIRMEE', 1000, 0, 0, '2026-12-18')";

$essais = [
    ['Premier client', 'premier@exemple.mg', '2027-04-10', '2027-04-14'],
    ['Second client', 'second@exemple.mg', '2027-04-12', '2027-04-16'],
];

foreach ($essais as [$nom, $email, $arrivee, $depart]) {
    echo 'INSERT ' . $nom . ' (Ylang, ' . $arrivee . ' -> ' . $depart . ') : ';
    try {
        $db->exec(sprintf($requete, $nom, $email, $arrivee, $depart));
        echo 'accepté' . PHP_EOL;
    } catch (PDOException $e) {
        echo 'refusé par la base - ' . $e->getMessage() . PHP_EOL;
    }
}
