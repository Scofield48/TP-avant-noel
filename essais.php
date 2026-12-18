<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Annulation;
use Bungalows\Base;
use Bungalows\Clients;
use Bungalows\Devis;
use Bungalows\Disponibilite;
use Bungalows\Recherche;
use Bungalows\Reservations;
use Bungalows\Saison;

$total = 0;
$echecs = 0;

function verifier(string $libelle, bool $condition): void
{
    global $total, $echecs;
    $total++;
    if (!$condition) {
        $echecs++;
        echo 'ECHEC : ' . $libelle . PHP_EOL;
    }
}

function baseNeuve(): PDO
{
    $db = Base::enMemoire();
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
    return $db;
}

function transactionOuverte(PDO $db): bool
{
    try {
        $db->exec('BEGIN IMMEDIATE');
    } catch (PDOException $e) {
        return str_contains($e->getMessage(), 'within a transaction');
    }
    $db->exec('ROLLBACK');
    return false;
}

function sejour(int $bungalow, string $arrivee, string $depart, int $adultes = 2, int $enfants = 0, string $email = 'inconnu@exemple.mg'): array
{
    return [
        'id_bungalow' => $bungalow,
        'nom_client' => 'Client Inconnu',
        'email' => $email,
        'arrivee' => $arrivee,
        'depart' => $depart,
        'adultes' => $adultes,
        'enfants' => $enfants,
    ];
}

function refuse(array $evaluation, string $fragment): bool
{
    return $evaluation['devis'] === null && str_contains(implode(' | ', $evaluation['erreurs']), $fragment);
}

function accepte(array $evaluation): bool
{
    return $evaluation['erreurs'] === [] && $evaluation['devis'] !== null;
}

$jour = '2026-12-18';
$db = baseNeuve();

$chevauchements = [
    ['2027-01-10', '2027-01-14', '2027-01-14', '2027-01-16', true],
    ['2027-01-10', '2027-01-14', '2027-01-13', '2027-01-15', false],
    ['2027-01-10', '2027-01-20', '2027-01-12', '2027-01-13', false],
    ['2027-01-10', '2027-01-12', '2027-01-10', '2027-01-12', false],
];
foreach ($chevauchements as $i => [$a1, $d1, $a2, $d2, $libre]) {
    $essai = baseNeuve();
    $essai->prepare("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES (2, 'X', 'x@exemple.mg', :a, :d, 2, 0, 'CONFIRMEE', 1, 1, 1, '2026-12-01')")->execute(['a' => $a1, 'd' => $d1]);
    verifier('chevauchement ' . ($i + 1), Disponibilite::estLibre($essai, 2, $a2, $d2) === $libre);
}

verifier('N1 Ylang 2/1 capacité', refuse(Devis::evaluer($db, sejour(1, '2027-02-10', '2027-02-13', 2, 1), $jour), 'Capacité dépassée'));
verifier('N1 Vanille 2/4 accepté', accepte(Devis::evaluer($db, sejour(2, '2027-02-10', '2027-02-13', 2, 4), $jour)));
verifier('N1 Vanille 2/5 capacité', refuse(Devis::evaluer($db, sejour(2, '2027-02-10', '2027-02-13', 2, 5), $jour), 'Capacité dépassée'));
$adulte = Devis::evaluer($db, sejour(2, '2027-02-10', '2027-02-13', 0, 1), $jour);
verifier('N1 Vanille 0/1 adulte', refuse($adulte, 'au moins un adulte') && count($adulte['erreurs']) === 1);
$invalide = Devis::evaluer($db, sejour(2, '2027-02-30', '2027-03-04'), $jour);
verifier('N1 date invalide seule', refuse($invalide, 'Date invalide') && count($invalide['erreurs']) === 1);
verifier('N1 date au format incorrect', refuse(Devis::evaluer($db, sejour(2, '2027-2-5', '2027-02-08'), $jour), 'Date invalide'));
verifier('N1 départ pas après arrivée', refuse(Devis::evaluer($db, sejour(2, '2027-02-10', '2027-02-10'), $jour), 'strictement après'));
verifier('N1 plus de 30 nuits', refuse(Devis::evaluer($db, sejour(2, '2027-02-10', '2027-03-13'), $jour), 'dépasse 30 nuits'));
verifier('N1 30 nuits accepté', accepte(Devis::evaluer($db, sejour(3, '2027-03-10', '2027-04-09'), $jour)));
verifier('N1 arrivée dans le passé', refuse(Devis::evaluer($db, sejour(1, '2026-12-10', '2026-12-12'), $jour), 'dans le passé'));
verifier('N1 arrivée le jour même permise', !refuse(Devis::evaluer($db, sejour(3, '2026-12-18', '2026-12-23'), $jour), 'dans le passé'));
verifier('N1 Ylang 14→16 occupé', refuse(Devis::evaluer($db, sejour(1, '2027-01-14', '2027-01-16'), $jour), 'réservation confirmée'));
verifier('N1 Ylang 13→15 occupé', refuse(Devis::evaluer($db, sejour(1, '2027-01-13', '2027-01-15'), $jour), 'réservation confirmée'));
verifier('N1 Ylang 12→16 occupé', refuse(Devis::evaluer($db, sejour(1, '2027-01-12', '2027-01-16'), $jour), 'réservation confirmée'));
verifier('N1 Ylang 16→18 accepté', accepte(Devis::evaluer($db, sejour(1, '2027-01-16', '2027-01-18'), $jour)));
verifier('N1 Vanille 2→4 mars fermeture', refuse(Devis::evaluer($db, sejour(2, '2027-03-02', '2027-03-04'), $jour), 'fermeture'));
verifier('N1 Vanille 27 fév→1er mars accepté', accepte(Devis::evaluer($db, sejour(2, '2027-02-27', '2027-03-01'), $jour)));
verifier('N1 Vanille 8→10 mars accepté', accepte(Devis::evaluer($db, sejour(2, '2027-03-08', '2027-03-10'), $jour)));
verifier('N1 bungalow inexistant', refuse(Devis::evaluer($db, sejour(9, '2027-02-10', '2027-02-13'), $jour), 'Bungalow inexistant'));
verifier('N1 date du jour invalide', refuse(Devis::evaluer($db, sejour(2, '2027-02-10', '2027-02-13'), '2026-13-40'), 'Date invalide'));
$cumul = Devis::evaluer($db, sejour(1, '2027-01-10', '2027-01-30', 3, 0), $jour);
verifier('N1 refus cumulés (capacité)', refuse($cumul, 'Capacité dépassée'));
$cumul = Devis::evaluer($db, sejour(1, '2026-12-10', '2026-12-09', 0, 5), $jour);
verifier('N1 refus cumulés (passé, départ, adulte, capacité)', count($cumul['erreurs']) === 4);

verifier('prix jeudi 4 février', Saison::prixNuit(180000, '2027-02-04') === 180000);
verifier('prix vendredi 5 février', Saison::prixNuit(180000, '2027-02-05') === 216000);
verifier('prix vendredi 16 juillet', Saison::prixNuit(180000, '2027-07-16') === 324000);

$saisons = [
    '2027-01-05' => 150, '2027-01-06' => 100, '2027-04-30' => 100, '2027-05-01' => 120, '2027-07-14' => 120,
    '2027-07-15' => 150, '2027-09-15' => 150, '2027-09-16' => 120, '2027-11-30' => 120, '2027-12-01' => 100,
    '2027-12-14' => 100, '2027-12-15' => 150, '2027-12-31' => 150, '2027-01-01' => 150,
];
foreach ($saisons as $nuit => $coefficient) {
    verifier('saison ' . $nuit, Saison::coefficient($nuit) === $coefficient);
}

$cas = [
    'A' => [sejour(2, '2027-02-04', '2027-02-07'), $jour, 3, 612000, null, 0, 612000, 12000, 184000],
    'B' => [sejour(2, '2027-02-08', '2027-02-15'), $jour, 7, 1332000, 'LONGUE_DUREE', 133200, 1198800, 28000, 360000],
    'C' => [sejour(2, '2027-02-08', '2027-02-15', 2, 0, 'faly@exemple.mg'), $jour, 7, 1332000, 'LONGUE_DUREE', 133200, 1198800, 28000, 360000],
    'D' => [sejour(2, '2027-02-08', '2027-02-13', 3, 1, 'faly@exemple.mg'), $jour, 5, 936000, 'FIDELITE', 74880, 861120, 30000, 259000],
    'D2' => [sejour(2, '2027-02-08', '2027-02-13', 2, 0, 'rakoto@exemple.mg'), $jour, 5, 936000, 'FIDELITE', 46800, 889200, 20000, 267000],
    'E' => [sejour(2, '2027-07-13', '2027-07-18', 2, 0, 'faly@exemple.mg'), $jour, 5, 1350000, null, 0, 1350000, 20000, 405000],
    'F' => [sejour(3, '2027-03-01', '2027-03-15'), $jour, 14, 3700000, 'LONGUE_DUREE', 555000, 3145000, 28000, 944000],
    'G' => [sejour(3, '2027-03-01', '2027-03-11'), '2027-02-26', 10, 2600000, 'LONGUE_DUREE', 260000, 2340000, 28000, 2340000],
    'H' => [sejour(2, '2027-12-28', '2028-01-03', 2, 2), $jour, 6, 1728000, null, 0, 1728000, 24000, 519000],
];
foreach ($cas as $nom => [$demande, $date, $nuits, $sousTotal, $type, $remise, $net, $taxe, $acompte]) {
    $evaluation = Devis::evaluer($db, $demande, $date);
    $devis = $evaluation['devis'];
    verifier('devis ' . $nom . ' accepté', accepte($evaluation));
    if ($devis === null) {
        continue;
    }
    verifier('devis ' . $nom . ' nuits', $devis['nuits'] === $nuits);
    verifier('devis ' . $nom . ' sous-total', $devis['sous_total'] === $sousTotal);
    verifier('devis ' . $nom . ' type de remise', $devis['remise_type'] === $type);
    verifier('devis ' . $nom . ' remise', $devis['remise'] === $remise);
    verifier('devis ' . $nom . ' net', $devis['net'] === $net);
    verifier('devis ' . $nom . ' taxe', $devis['taxe'] === $taxe);
    verifier('devis ' . $nom . ' total', $devis['total'] === $net + $taxe);
    verifier('devis ' . $nom . ' acompte', $devis['acompte'] === $acompte);
}
verifier('séjours terminés Faly', Clients::sejoursTermines($db, 'faly@exemple.mg', $jour) === 5);
verifier('séjours terminés Rakoto', Clients::sejoursTermines($db, 'rakoto@exemple.mg', $jour) === 2);
verifier('séjours terminés courriel normalisé', Clients::sejoursTermines($db, '  RAKOTO@Exemple.MG ', $jour) === 2);
verifier('séjours terminés inconnu', Clients::sejoursTermines($db, 'quelconque@exemple.mg', $jour) === 0);
verifier('séjours terminés date de départ égale au jour', Clients::sejoursTermines($db, 'rakoto@exemple.mg', '2026-03-05') === 1);

verifier('minimum 24→27 décembre', refuse(Devis::evaluer($db, sejour(2, '2027-12-24', '2027-12-27'), $jour), 'Séjour minimal non respecté : 5 nuits'));
verifier('minimum 14→16 juillet', refuse(Devis::evaluer($db, sejour(2, '2027-07-14', '2027-07-16'), $jour), 'Séjour minimal non respecté : 3 nuits'));
verifier('minimum 20→23 décembre', accepte(Devis::evaluer($db, sejour(2, '2027-12-20', '2027-12-23'), $jour)));
verifier('minimum 1er janvier', refuse(Devis::evaluer($db, sejour(2, '2027-12-31', '2028-01-02'), $jour), 'Séjour minimal non respecté : 5 nuits'));
verifier('minimum 1 nuit en basse saison', accepte(Devis::evaluer($db, sejour(2, '2027-02-10', '2027-02-11'), $jour)));
$deux = Devis::evaluer($db, sejour(1, '2027-01-14', '2027-01-16'), $jour);
verifier('minimum et indisponibilité cumulés', count(Devis::evaluer($db, sejour(2, '2027-07-15', '2027-07-16'), $jour)['erreurs']) === 1 && count($deux['erreurs']) === 1);
$base = baseNeuve();
$base->exec("UPDATE reservation SET arrivee = '2027-07-14', depart = '2027-07-16' WHERE id = 4");
verifier('minimum et indisponibilité affichés ensemble', count(Devis::evaluer($base, sejour(1, '2027-07-15', '2027-07-16'), $jour)['erreurs']) === 2);

function reserver(PDO $db, array $demande, string $jour): array
{
    return Reservations::reserver($db, $demande, $jour);
}

$db = baseNeuve();
$premiere = reserver($db, sejour(2, '2027-08-10', '2027-08-15'), $jour);
verifier('réservation haute saison acceptée', $premiere['ok'] === true && $premiere['id'] === 11);
$ligne = $db->query('SELECT * FROM reservation WHERE id = 11')->fetch();
verifier('réservation enregistrée : net', (int) $ligne['net'] === 1458000);
verifier('réservation enregistrée : taxe', (int) $ligne['taxe'] === 20000);
verifier('réservation enregistrée : versé', (int) $ligne['verse'] === 438000);
verifier('réservation enregistrée : statut', $ligne['statut'] === 'CONFIRMEE');
verifier('réservation enregistrée : date de création', $ligne['cree_le'] === $jour);
verifier('transaction fermée après succès', !transactionOuverte($db));
$seconde = reserver($db, sejour(2, '2027-08-10', '2027-08-15'), $jour);
verifier('même séjour refusé', $seconde['ok'] === false && str_contains($seconde['erreurs'][0], 'indisponible'));
verifier('transaction fermée après refus', !transactionOuverte($db));
verifier('aucune ligne ajoutée au refus', (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn() === 11);
$sansNom = reserver($db, ['nom_client' => ''] + sejour(2, '2027-09-20', '2027-09-22'), $jour);
verifier('nom obligatoire', $sansNom['ok'] === false && !transactionOuverte($db));
$invalide = reserver($db, sejour(2, '2027-02-30', '2027-03-04'), $jour);
verifier('réservation date invalide', $invalide['ok'] === false && count($invalide['erreurs']) === 1);

$annulations = [
    [3, '2026-12-27', 14, 0, 137000, 0],
    [3, '2027-01-03', 7, 136800, 200, 0],
    [3, '2027-01-05', 5, 319200, 0, 182200],
    [3, '2027-01-09', 1, 456000, 0, 319000],
    [3, '2027-01-12', -2, 456000, 0, 319000],
];
foreach ($annulations as [$id, $date, $jours, $penalite, $remboursement, $resteDu]) {
    $essai = baseNeuve();
    $resultat = Reservations::annuler($essai, $id, $date);
    verifier('annulation ' . $date . ' ok', $resultat['ok'] === true);
    verifier('annulation ' . $date . ' jours', ($resultat['jours'] ?? null) === $jours);
    verifier('annulation ' . $date . ' pénalité', ($resultat['penalite'] ?? null) === $penalite);
    verifier('annulation ' . $date . ' remboursement', ($resultat['remboursement'] ?? null) === $remboursement);
    verifier('annulation ' . $date . ' reste dû', ($resultat['reste_du'] ?? null) === $resteDu);
    $ligne = $essai->query('SELECT * FROM reservation WHERE id = 3')->fetch();
    verifier('annulation ' . $date . ' suppression logique', $ligne['statut'] === 'ANNULEE' && (int) $ligne['penalite'] === $penalite && (int) $ligne['remboursement'] === $remboursement && $ligne['annulee_le'] === $date);
    verifier('annulation ' . $date . ' transaction fermée', !transactionOuverte($essai));
}

$hautes = [
    ['2027-07-13', 28, 0, 438000, 0, false],
    ['2027-07-28', 13, 1020600, 0, 582600, false],
    ['2027-08-06', 4, 1020600, 0, 582600, false],
    ['2027-08-07', 3, 1458000, 0, 1020000, false],
];
foreach ($hautes as [$date, $jours, $penalite, $remboursement, $resteDu]) {
    $essai = baseNeuve();
    reserver($essai, sejour(2, '2027-08-10', '2027-08-15'), $jour);
    $resultat = Reservations::annuler($essai, 11, $date);
    verifier('haute saison ' . $date . ' jours', ($resultat['jours'] ?? null) === $jours);
    verifier('haute saison ' . $date . ' pénalité', ($resultat['penalite'] ?? null) === $penalite);
    verifier('haute saison ' . $date . ' remboursement', ($resultat['remboursement'] ?? null) === $remboursement);
    verifier('haute saison ' . $date . ' reste dû', ($resultat['reste_du'] ?? null) === $resteDu);
}

verifier('seuil 14 juillet moyenne : 30 %', Annulation::pourcentage(13, Saison::estHaute('2027-07-14')) === 30);
verifier('seuil 15 juillet haute : 70 %', Annulation::pourcentage(13, Saison::estHaute('2027-07-15')) === 70);
$paliers = [
    [false, array_merge(array_fill(0, 2, 100), array_fill(2, 5, 70), array_fill(7, 7, 30), [0, 0])],
    [true, array_merge(array_fill(0, 4, 100), array_fill(4, 10, 70), array_fill(14, 14, 30), [0, 0])],
];
foreach ($paliers as [$haute, $attendus]) {
    foreach ($attendus as $jours => $pourcentage) {
        verifier('palier ' . ($haute ? 'haute' : 'normal') . ' ' . $jours . ' jours', Annulation::pourcentage($jours, $haute) === $pourcentage);
    }
}

$sept = Devis::evaluer($db, sejour(3, '2027-03-01', '2027-03-04'), '2027-02-22');
$six = Devis::evaluer($db, sejour(3, '2027-03-01', '2027-03-04'), '2027-02-23');
verifier('acompte à 7 jours : 30 % du net', accepte($sept) && $sept['devis']['acompte'] < $sept['devis']['net'] && !$sept['devis']['acompte_integral']);
verifier('acompte à 6 jours : net entier', accepte($six) && $six['devis']['acompte'] === $six['devis']['net'] && $six['devis']['acompte_integral']);
$essai = baseNeuve();
reserver($essai, sejour(2, '2027-07-14', '2027-07-20'), $jour);
$resultat = Reservations::annuler($essai, 11, '2027-07-01');
verifier('R14 seule la nuit d\'arrivée compte', ($resultat['haute_saison'] ?? null) === false && ($resultat['pourcentage'] ?? null) === 30);

$essai = baseNeuve();
Reservations::annuler($essai, 3, '2026-12-27');
$deuxieme = Reservations::annuler($essai, 3, '2026-12-28');
verifier('déjà annulée refusée', $deuxieme['ok'] === false && str_contains($deuxieme['erreurs'][0], 'déjà annulée'));
verifier('annulation inconnue refusée', Reservations::annuler($essai, 999, '2026-12-27')['ok'] === false);
verifier('annulation à la date du départ refusée', Reservations::annuler($essai, 4, '2027-01-16')['ok'] === false);
verifier('annulation après le départ refusée', Reservations::annuler($essai, 4, '2027-02-01')['ok'] === false);
verifier('annulation date invalide refusée', Reservations::annuler($essai, 4, '2027-02-30')['ok'] === false);
verifier('annulation transaction fermée après refus', !transactionOuverte($essai));
$recreation = reserver($essai, sejour(1, '2027-01-10', '2027-01-14', 2, 0, 'rakoto@exemple.mg'), $jour);
verifier('recréation après annulation acceptée', $recreation['ok'] === true);
verifier('séjour annulé ne bloque plus', Disponibilite::estLibre($essai, 1, '2027-01-10', '2027-01-12') === false && $recreation['ok']);

$essai = baseNeuve();
Reservations::annuler($essai, 1, '2026-03-01');
verifier('séjour annulé ne compte pas comme terminé', Clients::sejoursTermines($essai, 'rakoto@exemple.mg', $jour) === 1);
verifier('séjour futur ne compte pas comme terminé', Clients::sejoursTermines($essai, 'rasoa@exemple.mg', $jour) === 0);

$essai = baseNeuve();
$essai->exec("CREATE TRIGGER echec BEFORE INSERT ON reservation BEGIN SELECT RAISE(ABORT, 'ECHEC'); END");
$exception = false;
try {
    reserver($essai, sejour(2, '2027-09-20', '2027-09-22'), $jour);
} catch (PDOException $e) {
    $exception = true;
}
verifier('exception propagée', $exception);
verifier('transaction fermée après exception', !transactionOuverte($essai));

$essai = baseNeuve();
verifier('prochaine arrivée Ylang 2 nuits', Recherche::prochaineArrivee($essai, 1, 2, '2027-01-10') === '2027-01-16');
verifier('prochaine arrivée Vanille 3 nuits', Recherche::prochaineArrivee($essai, 2, 3, '2027-02-27') === '2027-03-08');
verifier('prochaine arrivée immédiate', Recherche::prochaineArrivee($essai, 3, 2, '2027-03-01') === '2027-03-01');
$essai->exec("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES (3, 'X', 'x@exemple.mg', '2027-03-01', '2028-03-15', 2, 0, 'CONFIRMEE', 1, 1, 1, '2026-12-01')");
verifier('prochaine arrivée aucune dans l\'année', Recherche::prochaineArrivee($essai, 3, 2, '2027-03-01') === null);
verifier('recherche message ok', Recherche::executer($essai, 1, 2, '2027-01-10')['type'] === 'ok');
verifier('recherche message aucune', Recherche::executer($essai, 3, 2, '2027-03-01')['type'] === 'erreur');
verifier('recherche nuits invalides', Recherche::executer($essai, 1, 0, '2027-01-10')['type'] === 'erreur');
verifier('recherche date invalide', Recherche::executer($essai, 1, 2, '2027-02-30')['type'] === 'erreur');

$essai = baseNeuve();
$essai->exec(file_get_contents(__DIR__ . '/bonus-declencheur.sql'));
$message = '';
try {
    $essai->exec("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES (1, 'Y', 'y@exemple.mg', '2027-01-12', '2027-01-15', 2, 0, 'CONFIRMEE', 1, 1, 1, '2026-12-01')");
} catch (PDOException $e) {
    $message = $e->getMessage();
}
verifier('déclencheur : chevauchement refusé', str_contains($message, 'CHEVAUCHEMENT'));
$essai->exec("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES (1, 'Y', 'y@exemple.mg', '2027-01-16', '2027-01-18', 2, 0, 'CONFIRMEE', 1, 1, 1, '2026-12-01')");
verifier('déclencheur : séjour contigu accepté', (int) $essai->query('SELECT COUNT(*) FROM reservation WHERE id_bungalow = 1')->fetchColumn() === 5);
$essai->exec("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES (1, 'Z', 'z@exemple.mg', '2027-01-12', '2027-01-15', 2, 0, 'ANNULEE', 1, 1, 1, '2026-12-01')");
verifier('déclencheur : séjour annulé non contrôlé', (int) $essai->query('SELECT COUNT(*) FROM reservation WHERE id_bungalow = 1')->fetchColumn() === 6);
$message = '';
try {
    $essai->exec("UPDATE reservation SET statut = 'CONFIRMEE' WHERE nom_client = 'Z'");
} catch (PDOException $e) {
    $message = $e->getMessage();
}
verifier('déclencheur : modification refusée', str_contains($message, 'CHEVAUCHEMENT'));

echo $total . ' vérifications, ' . $echecs . ' échec(s)' . PHP_EOL;
exit($echecs === 0 ? 0 : 1);
